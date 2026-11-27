<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsignacionRequest;
use App\Http\Requests\ProyectoRequest;
use App\Http\Requests\TransicionRequest;
use App\Http\Resources\ProyectoResource;
use App\Http\Responses\ApiResponse;
use App\Models\Postulacion;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\GeneradorPdf;
use App\Services\Notificador;
use App\Services\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;

class ProyectoController extends Controller
{
    const RELACIONES = ['departamento', 'carrera', 'carreras', 'organismo', 'docenteAsesor'];
    const DETALLE = ['departamento', 'carrera', 'carreras', 'organismo', 'docenteAsesor', 'historial', 'documentos'];

    public function index(Request $request)
    {
        $filtros = $request->only(['q', 'periodo', 'estado', 'tipo', 'departamento_id', 'carrera_id',
            'organismo_id', 'area', 'modalidad', 'perfil', 'disponibles']);

        $proyectos = Proyecto::with(self::RELACIONES)
            ->conPlazas()
            ->conGuardado($request->user())
            ->visiblePara($request->user())
            ->filtrar($filtros)
            ->latest('id')
            ->paginate((int) $request->input('per_page', 15));

        return ApiResponse::paginado('Listado de proyectos', $proyectos, ProyectoResource::class);
    }

    public function store(ProyectoRequest $request)
    {
        $proyecto = DB::transaction(function () use ($request) {
            $datos = $request->validated();
            $proyecto = Proyecto::create(Arr::except($datos, ['carreras']));
            $proyecto->carreras()->sync($datos['carreras']);
            $proyecto->forceFill(['creado_por' => $request->user()->id])->saveQuietly();
            $proyecto->registrarHistorial(null, Proyecto::REGISTRADO, $this->responsable($request), 'Propuesta registrada');

            return $proyecto;
        });
        Notificador::propuestaRegistrada($proyecto);

        return ApiResponse::success("Propuesta registrada con el folio {$proyecto->folio}", 201,
            new ProyectoResource($proyecto->refresh()->load(self::DETALLE)));
    }

    public function show(Request $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeVer($request->user(), $proyecto)) {
            return ApiResponse::error('No tiene permiso para ver este proyecto', 403);
        }

        $proyecto->setAttribute('guardado', $request->user()->guardados()->whereKey($proyecto->id)->exists());

        return ApiResponse::success('Información del proyecto', 200,
            new ProyectoResource($proyecto->loadCount('postulaciones')->load(self::DETALLE)));
    }

    public function update(ProyectoRequest $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeEditar($request->user(), $proyecto)) {
            return ApiResponse::error('Solo el autor corrige su propuesta, y solo mientras está registrada', 403);
        }
        $datos = $request->validated();
        $proyecto->fill(Arr::except($datos, ['carreras']));
        $cambios = array_keys($proyecto->getDirty());
        if (isset($datos['carreras'])) {
            $resultado = $proyecto->carreras()->sync($datos['carreras']);
            if ($resultado['attached'] || $resultado['detached']) {
                $cambios[] = 'carreras';
            }
        }
        if (! $cambios) {
            return ApiResponse::success('No hubo cambios que guardar', 200, new ProyectoResource($proyecto->load(self::DETALLE)));
        }
        $proyecto->save();
        // El historial guarda qué campos se modificaron, con su nombre en español.
        $campos = collect($cambios)
            ->map(fn ($campo) => Lang::has("validation.attributes.{$campo}") ? __("validation.attributes.{$campo}") : $campo)
            ->implode(', ');
        $proyecto->registrarHistorial($proyecto->estado, $proyecto->estado, $this->responsable($request),
            "Propuesta actualizada. Campos modificados: {$campos}.");

        return ApiResponse::success('Propuesta actualizada', 200, new ProyectoResource($proyecto->refresh()->load(self::DETALLE)));
    }

    public function destroy(Request $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeEditar($request->user(), $proyecto) || $proyecto->postulaciones()->exists()) {
            return ApiResponse::error('Solo el autor elimina su propuesta, mientras esté registrada y sin postulaciones', 403);
        }
        foreach ($proyecto->documentos as $documento) {
            Storage::delete($documento->ruta);
        }
        $proyecto->delete();

        return ApiResponse::success('Propuesta eliminada', 200);
    }

    public function transicion(TransicionRequest $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeMover($request->user(), $proyecto)) {
            return ApiResponse::error('Su rol no puede cambiar el estado de este proyecto', 403);
        }
        $datos = $request->validated();
        $anterior = $proyecto->estado;

        DB::transaction(function () use ($proyecto, $datos, $anterior) {
            $proyecto->forceFill(['estado' => $datos['estado']])->save();
            $proyecto->registrarHistorial($anterior, $datos['estado'], $datos['responsable'],
                $datos['observaciones'] ?? null, $datos['fecha_reunion'] ?? null);

            if ($datos['estado'] === Proyecto::RECHAZADO) {
                $proyecto->postulaciones()->where('estado', Postulacion::EN_REVISION)
                    ->update(['estado' => Postulacion::RECHAZADA, 'observaciones' => 'El proyecto no fue aprobado']);
            }
        });
        Notificador::cambioDeEstado($proyecto, $anterior, $datos['observaciones'] ?? null);

        $etiqueta = Proyecto::ESTADOS[$proyecto->estado];

        return ApiResponse::success("El proyecto pasó a: {$etiqueta}", 200,
            new ProyectoResource($proyecto->refresh()->load(self::DETALLE)));
    }

    public function asignacion(AsignacionRequest $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeMover($request->user(), $proyecto)) {
            return ApiResponse::error('Solo el jefe de la carrera del proyecto formaliza la asignación', 403);
        }
        if ($proyecto->estado !== Proyecto::APROBADO) {
            return ApiResponse::error('Solo se asignan proyectos aprobados en reunión de academia', 409);
        }
        $datos = $request->validated();

        $elegidos = Postulacion::whereIn('id', $datos['postulaciones'])->pluck('estudiante_id');
        $ocupados = Postulacion::whereIn('estudiante_id', $elegidos)
            ->where('estado', Postulacion::ACEPTADA)
            ->where('proyecto_id', '!=', $proyecto->id)
            ->exists();
        if ($ocupados) {
            return ApiResponse::error('Uno de los estudiantes elegidos ya está asignado a otro proyecto', 409);
        }

        DB::transaction(function () use ($proyecto, $datos) {
            $proyecto->postulaciones()->whereIn('id', $datos['postulaciones'])
                ->update(['estado' => Postulacion::ACEPTADA, 'observaciones' => $datos['observaciones'] ?? null]);
            $proyecto->postulaciones()->whereNotIn('id', $datos['postulaciones'])
                ->update(['estado' => Postulacion::RECHAZADA, 'observaciones' => 'No seleccionado en reunión de academia']);
            $proyecto->forceFill(['docente_asesor_id' => $datos['docente_asesor_id'], 'estado' => Proyecto::ASIGNADO])->save();
            $proyecto->registrarHistorial(Proyecto::APROBADO, Proyecto::ASIGNADO, $datos['responsable'],
                $datos['observaciones'] ?? null, $datos['fecha_reunion'] ?? null);
        });

        $proyecto->load('docenteAsesor');
        foreach ($proyecto->postulaciones()->with(['estudiante', 'proyecto.docenteAsesor'])->get() as $postulacion) {
            Notificador::resultadoDePostulacion($postulacion);
        }
        Notificador::enviar($proyecto->docenteAsesor?->correo, 'Asignación de asesoría',
            "Fuiste asignado como asesor del proyecto {$proyecto->folio} «{$proyecto->titulo}».");

        return ApiResponse::success('Asignación registrada', 200, new ProyectoResource($proyecto->refresh()->load(self::DETALLE)));
    }

    public function pdf(Request $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeVer($request->user(), $proyecto)) {
            return ApiResponse::error('No tiene permiso para ver este proyecto', 403);
        }
        $proyecto->load(['departamento', 'carrera', 'carreras', 'organismo', 'docenteAsesor', 'historial']);
        $url = config('app.frontend_url').'/verificar/'.$proyecto->token_verificacion;

        $pdf = GeneradorPdf::desdeVista('pdf.proyecto', [
            'proyecto' => $proyecto,
            'qr' => GeneradorPdf::qr($url),
            'url' => $url,
        ]);
        $disposicion = $request->boolean('descargar') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposicion}; filename=\"{$proyecto->folio}.pdf\"",
        ]);
    }

    /** Proyectos guardados por el alumno. */
    public function guardados(Request $request)
    {
        $proyectos = $request->user()->guardados()
            ->with(self::RELACIONES)
            ->conPlazas()
            ->conGuardado($request->user())
            ->visiblePara($request->user())
            ->orderByPivot('created_at', 'desc')
            ->get();

        return ApiResponse::success('Proyectos guardados', 200, ProyectoResource::collection($proyectos));
    }

    public function guardar(Request $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeVer($request->user(), $proyecto)) {
            return ApiResponse::error('No tiene permiso para ver este proyecto', 403);
        }
        $request->user()->guardados()->syncWithoutDetaching([$proyecto->id => ['created_at' => now()]]);

        return ApiResponse::success('Proyecto guardado', 200);
    }

    public function quitarGuardado(Request $request, Proyecto $proyecto)
    {
        $request->user()->guardados()->detach($proyecto->id);

        return ApiResponse::success('Proyecto quitado de guardados', 200);
    }

    /** Nombre y rol del usuario, para el historial. */
    private function responsable(Request $request): string
    {
        $usuario = $request->user();

        return $usuario->name.' ('.User::ROLES[$usuario->rol].')';
    }
}
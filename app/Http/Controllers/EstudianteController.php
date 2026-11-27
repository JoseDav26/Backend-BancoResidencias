<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstudianteRequest;
use App\Http\Resources\EstudianteResource;
use App\Http\Resources\PostulacionResource;
use App\Http\Resources\ProyectoResource;
use App\Http\Responses\ApiResponse;
use App\Models\Estudiante;
use App\Models\User;
use App\Services\Recomendador;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    public function index(Request $request)
    {
        $estudiantes = Estudiante::with('carrera')
            ->when($request->input('q'), fn ($c, $q) => $c->where(fn ($w) => $w
                ->where('nombre', 'like', "%{$q}%")->orWhere('numero_control', 'like', "%{$q}%")))
            ->when($request->input('carrera_id'), fn ($c, $id) => $c->where('carrera_id', $id))
            // La jefatura solo ve a los alumnos de sus carreras.
            ->when($request->user()->es(User::JEFE_CARRERA), fn ($c) => $c->whereIn('carrera_id', $request->user()->carreraIds()))
            ->orderBy('nombre')
            ->paginate((int) $request->input('per_page', 15));

        return ApiResponse::paginado('Listado de estudiantes', $estudiantes, EstudianteResource::class);
    }

    public function store(EstudianteRequest $request)
    {
        $estudiante = Estudiante::create($request->validated());

        return ApiResponse::success('Estudiante registrado', 201, new EstudianteResource($estudiante->load('carrera')));
    }

    public function show(Estudiante $estudiante)
    {
        return ApiResponse::success('Información del estudiante', 200, new EstudianteResource($estudiante->load('carrera')));
    }

    public function update(EstudianteRequest $request, Estudiante $estudiante)
    {
        $estudiante->update($request->validated());

        return ApiResponse::success('Estudiante actualizado', 200, new EstudianteResource($estudiante->refresh()->load('carrera')));
    }

    public function destroy(Estudiante $estudiante)
    {
        if ($estudiante->postulaciones()->exists()) {
            return ApiResponse::error('No se puede eliminar un estudiante con postulaciones registradas', 409);
        }
        $estudiante->delete();

        return ApiResponse::success('Estudiante eliminado', 200);
    }

    public function postulaciones(Request $request, Estudiante $estudiante)
    {
        if ($error = $this->soloPropio($request, $estudiante)) {
            return $error;
        }
        $postulaciones = $estudiante->postulaciones()->with('proyecto')->latest('id')->get();

        return ApiResponse::success('Postulaciones del estudiante', 200, PostulacionResource::collection($postulaciones));
    }

    public function recomendaciones(Request $request, Estudiante $estudiante)
    {
        if ($error = $this->soloPropio($request, $estudiante)) {
            return $error;
        }
        $recomendaciones = collect(Recomendador::recomendar($estudiante->load('carrera')))
            ->map(fn ($r) => [
                'proyecto' => new ProyectoResource($r['proyecto']),
                'afinidad' => $r['afinidad'],
                'nivel' => $r['nivel'],
                'razones' => $r['razones'],
            ]);

        return ApiResponse::success('Proyectos recomendados', 200, $recomendaciones);
    }

    private function soloPropio(Request $request, Estudiante $estudiante)
    {
        $usuario = $request->user();
        if ($usuario->es(User::ALUMNO) && $usuario->estudiante_id != $estudiante->id) {
            return ApiResponse::error('Solo puede consultar su propia información', 403);
        }

        return null;
    }
}
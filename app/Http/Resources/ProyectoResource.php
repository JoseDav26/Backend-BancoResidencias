<?php

namespace App\Http\Resources;

use App\Models\Proyecto;
use App\Services\Permisos;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProyectoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'periodo' => $this->periodo,
            'tipo' => $this->tipo,
            'estado' => $this->estado,
            'estado_label' => Proyecto::ESTADOS[$this->estado] ?? $this->estado,
            'titulo' => $this->titulo,
            'departamento_id' => $this->departamento_id,
            'departamento' => $this->whenLoaded('departamento', fn () => $this->departamento->nombre),
            'carrera_id' => $this->carrera_id,
            'carrera' => $this->whenLoaded('carrera', fn () => $this->carrera->nombre),
            'carreras' => $this->whenLoaded('carreras', fn () => $this->carreras->map(fn ($c) => ['id' => $c->id, 'clave' => $c->clave, 'nombre' => $c->nombre])),
            'carreras_nombres' => $this->whenLoaded('carreras', fn () => $this->carreras->pluck('nombre')->implode(', ')),
            'organismo_id' => $this->organismo_id,
            'organismo' => $this->whenLoaded('organismo', fn () => $this->organismo?->nombre),
            'docente_asesor_id' => $this->docente_asesor_id,
            'docente_asesor' => $this->whenLoaded('docenteAsesor', fn () => $this->docenteAsesor?->nombre),
            'clasificacion' => $this->clasificacion,
            'clasificacion_label' => Proyecto::CLASIFICACIONES[$this->clasificacion] ?? $this->clasificacion,
            'colaboradores' => $this->colaboradores,
            'area_conocimiento' => $this->area_conocimiento,
            'area_otra' => $this->area_otra,
            'area_nombre' => $this->area_nombre,
            'perfil_requerido' => $this->perfil_requerido,
            'num_estudiantes' => $this->num_estudiantes,
            'modalidad' => $this->modalidad,
            'modalidad_label' => Proyecto::MODALIDADES[$this->modalidad] ?? $this->modalidad,
            'ubicacion' => $this->ubicacion,
            'plazas_ocupadas' => $this->plazas_ocupadas,
            'plazas_disponibles' => $this->plazas_disponibles,
            'postulaciones_count' => $this->whenCounted('postulaciones'),
            'objetivo' => $this->objetivo,
            'planteamiento' => $this->planteamiento,
            'justificacion' => $this->justificacion,
            'alcances' => $this->alcances,
            'limitaciones' => $this->limitaciones,
            'actividades' => $this->actividades,
            'resultados_esperados' => $this->resultados_esperados,
            'observaciones' => $this->observaciones,
            'transiciones' => $request->user() && Permisos::puedeMover($request->user(), $this->resource)
                ? $this->transicionesPermitidas() : [],
            'editable' => $request->user() !== null && Permisos::puedeEditar($request->user(), $this->resource),
            'puede_asignar' => $this->estado === Proyecto::APROBADO
                && $request->user() !== null && Permisos::puedeMover($request->user(), $this->resource),
            'guardado' => $this->when(array_key_exists('guardado', $this->resource->getAttributes()), fn () => (bool) $this->guardado),
            'url_verificacion' => config('app.frontend_url').'/verificar/'.$this->token_verificacion,
            'historial' => HistorialResource::collection($this->whenLoaded('historial')),
            'documentos' => DocumentoResource::collection($this->whenLoaded('documentos')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
<?php

namespace App\Http\Resources;

use App\Models\Proyecto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostulacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proyecto_id' => $this->proyecto_id,
            'estudiante_id' => $this->estudiante_id,
            'motivacion' => $this->motivacion,
            'afinidad' => $this->afinidad,
            'estado' => $this->estado,
            'estado_label' => match ($this->estado) {
                'aceptada' => 'Aceptada',
                'rechazada' => 'No seleccionada',
                default => 'En revisión',
            },
            'observaciones' => $this->observaciones,
            'proyecto' => $this->whenLoaded('proyecto', fn () => [
                'id' => $this->proyecto->id,
                'folio' => $this->proyecto->folio,
                'titulo' => $this->proyecto->titulo,
                'estado' => $this->proyecto->estado,
                'estado_label' => Proyecto::ESTADOS[$this->proyecto->estado] ?? $this->proyecto->estado,
            ]),
            'estudiante' => $this->whenLoaded('estudiante', fn () => [
                'id' => $this->estudiante->id,
                'numero_control' => $this->estudiante->numero_control,
                'nombre' => $this->estudiante->nombre,
                'carrera' => $this->estudiante->carrera?->nombre,
                'semestre' => $this->estudiante->semestre,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
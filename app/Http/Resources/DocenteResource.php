<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $carreras = $this->relationLoaded('usuario') ? ($this->usuario?->carreras ?? collect()) : null;

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'correo' => $this->correo,
            'telefono' => $this->telefono,
            'departamento_id' => $this->departamento_id,
            'departamento' => $this->whenLoaded('departamento', fn () => $this->departamento->nombre),
            // Un docente tiene una sola carrera.
            'carrera_id' => $this->when($carreras !== null, fn () => $carreras->first()?->id),
            'carrera' => $this->when($carreras !== null, fn () => $carreras->first()?->nombre),
            'activo' => $this->when($this->relationLoaded('usuario'), fn () => (bool) $this->usuario?->activo),
        ];
    }
}
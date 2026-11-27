<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstudianteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_control' => $this->numero_control,
            'nombre' => $this->nombre,
            'correo' => $this->correo,
            'telefono' => $this->telefono,
            'carrera_id' => $this->carrera_id,
            'carrera' => $this->whenLoaded('carrera', fn () => $this->carrera->nombre),
            'semestre' => $this->semestre,
            'conocimientos' => $this->conocimientos,
            'intereses' => $this->intereses,
        ];
    }
}
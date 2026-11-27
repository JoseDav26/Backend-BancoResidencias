<?php

namespace App\Http\Resources;

use App\Models\Proyecto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HistorialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estado_anterior' => $this->estado_anterior,
            'estado_nuevo' => $this->estado_nuevo,
            'estado_label' => Proyecto::ESTADOS[$this->estado_nuevo] ?? $this->estado_nuevo,
            'responsable' => $this->responsable,
            'observaciones' => $this->observaciones,
            'fecha_reunion' => $this->fecha_reunion,
            'created_at' => $this->created_at,
        ];
    }
}
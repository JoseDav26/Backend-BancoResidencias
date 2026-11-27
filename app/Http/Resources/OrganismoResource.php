<?php

namespace App\Http\Resources;

use App\Models\Organismo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganismoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'nombre_comercial' => $this->nombre_comercial,
            'rfc' => $this->rfc,
            'sector' => $this->sector,
            'giro' => $this->giro,
            'giro_label' => Organismo::GIROS[$this->giro] ?? null,
            'direccion' => $this->direccion,
            'municipio' => $this->municipio,
            'estado_republica' => $this->estado_republica,
            'contacto' => $this->contacto,
            'cargo_contacto' => $this->cargo_contacto,
            'correo' => $this->correo,
            'telefono' => $this->telefono,
            'descripcion' => $this->descripcion,
            'validado' => $this->validado,
            'proyectos_count' => $this->whenCounted('proyectos'),
            'created_at' => $this->created_at,
        ];
    }
}
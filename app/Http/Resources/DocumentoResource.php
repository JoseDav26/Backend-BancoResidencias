<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre_original' => $this->nombre_original,
            'tamano' => $this->tamano,
            'url' => url("/api/documento/{$this->id}"),
            'created_at' => $this->created_at,
        ];
    }
}
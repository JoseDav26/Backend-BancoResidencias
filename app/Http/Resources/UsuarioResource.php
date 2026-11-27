<?php

namespace App\Http\Resources;

use App\Models\Carrera;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'rol' => $this->rol,
            'rol_label' => User::ROLES[$this->rol] ?? $this->rol,
            'activo' => $this->activo,
            'estudiante_id' => $this->estudiante_id,
            'docente_id' => $this->docente_id,
            'organismo_id' => $this->organismo_id,
            'perfil_completo' => $this->resource->perfilCompleto(),
            'microsoft_vinculado' => $this->microsoft_id !== null,
            'estudiante' => $this->whenLoaded('estudiante', fn () => $this->estudiante ? new EstudianteResource($this->estudiante) : null),
            'carreras' => $this->whenLoaded('carreras', fn () => $this->carreras->pluck('id')),
            'carreras_nombres' => $this->whenLoaded('carreras', fn () => $this->carreras->pluck('nombre')->implode(', ')),
            // Carreras con las que el servidor filtra lo que ve: la app las muestra como chip fijo.
            'carreras_filtro' => $this->when($this->resource->es(User::ALUMNO, User::DOCENTE, User::JEFE_CARRERA),
                fn () => Carrera::whereIn('id', $this->resource->carreraIds())->orderBy('nombre')->get(['id', 'clave', 'nombre'])),
        ];
    }
}
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsignacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $proyecto = $this->route('proyecto');

        return [
            'docente_asesor_id' => 'required|integer|exists:docentes,id',
            'postulaciones' => 'required|array|min:1|max:'.$proyecto->num_estudiantes,
            'postulaciones.*' => ['integer', 'distinct', Rule::exists('postulaciones', 'id')->where('proyecto_id', $proyecto->id)],
            'responsable' => 'required|string|min:3|max:150',
            'observaciones' => 'nullable|string|max:2000',
            'fecha_reunion' => 'nullable|date_format:Y-m-d',
        ];
    }

    public function messages(): array
    {
        return [
            'postulaciones.max' => 'El proyecto solicita como máximo :max estudiantes.',
            'postulaciones.*.exists' => 'La postulación seleccionada no pertenece a este proyecto.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($usuario = $this->user()) {
            $this->merge(['responsable' => $usuario->name.' ('.User::ROLES[$usuario->rol].')']);
        }
    }
}
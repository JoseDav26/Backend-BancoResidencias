<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regla = $this->isMethod('POST') ? 'required' : 'sometimes|required';
        $id = $this->route('estudiante');

        return [
            'numero_control' => [$regla, 'string', 'max:20', Rule::unique('estudiantes', 'numero_control')->ignore($id)],
            'nombre' => $regla.'|string|min:3|max:150',
            'correo' => [$regla, 'email', 'max:150', Rule::unique('estudiantes', 'correo')->ignore($id)],
            'telefono' => 'nullable|string|max:20',
            'carrera_id' => $regla.'|integer|exists:carreras,id',
            'semestre' => $regla.'|integer|between:1,14',
            'conocimientos' => 'nullable|string|max:2000',
            'intereses' => 'nullable|string|max:2000',
        ];
    }
}
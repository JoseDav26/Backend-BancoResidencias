<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regla = $this->isMethod('POST') ? 'required' : 'sometimes|required';

        return [
            'nombre' => $regla.'|string|min:3|max:150',
            // Con este correo el docente inicia sesión en Microsoft.
            'correo' => [$regla, 'email', 'max:150',
                Rule::unique('docentes', 'correo')->ignore($this->route('docente')),
                Rule::unique('users', 'email')->ignore($this->route('docente')?->id, 'docente_id')],
            'telefono' => 'nullable|string|max:20',
            'departamento_id' => $regla.'|integer|exists:departamentos,id',
            // Carrera del docente: una sola. Con ella se filtra su banco de proyectos.
            'carrera_id' => $regla.'|integer|exists:carreras,id',
        ];
    }

    public function messages(): array
    {
        return [
            'correo.unique' => 'Ese correo ya pertenece a otra cuenta de la plataforma.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('correo')) {
            $this->merge(['correo' => mb_strtolower(trim($this->input('correo')))]);
        }
    }
}
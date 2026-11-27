<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransicionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in($this->route('proyecto')->transicionesPermitidas())],
            'responsable' => 'required|string|min:3|max:150',
            'observaciones' => 'nullable|required_if:estado,rechazado,registrado|string|max:2000',
            'fecha_reunion' => 'nullable|date_format:Y-m-d',
        ];
    }

    public function messages(): array
    {
        return [
            'estado.in' => 'El proyecto no puede pasar a ese estado desde su estado actual.',
            'observaciones.required_if' => 'Escriba las observaciones para devolver o rechazar la propuesta.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($usuario = $this->user()) {
            $this->merge(['responsable' => $usuario->name.' ('.User::ROLES[$usuario->rol].')']);
        }
    }
}
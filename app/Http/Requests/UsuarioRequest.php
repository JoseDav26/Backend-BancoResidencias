<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $crear = $this->isMethod('POST');
        $regla = $crear ? 'required' : 'sometimes|required';

        return [
            'name' => $regla.'|string|min:3|max:150',
            'email' => [$regla, 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'rol' => [$regla, Rule::in(User::ROLES_PERSONAL)],
            // Solo el administrador usa contraseña; el resto del personal entra con Microsoft.
            'password' => [$crear ? 'required_if:rol,'.User::ADMIN : 'nullable', 'nullable', 'string', 'min:8'],
            'activo' => 'sometimes|boolean',
            'carreras' => 'nullable|array',
            'carreras.*' => 'integer|distinct|exists:carreras,id',
        ];
    }
}
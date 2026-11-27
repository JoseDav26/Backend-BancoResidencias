<?php

namespace App\Http\Requests;

use App\Models\Organismo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganismoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regla = $this->isMethod('POST') ? 'required' : 'sometimes|required';

        return [
            'nombre' => $regla.'|string|min:3|max:200',
            'nombre_comercial' => 'nullable|string|max:200',
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/'],
            'sector' => [$regla, Rule::in(Organismo::SECTORES)],
            'giro' => ['nullable', Rule::in(array_keys(Organismo::GIROS))],
            'direccion' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:100',
            'estado_republica' => ['nullable', Rule::in(Organismo::ESTADOS_REPUBLICA)],
            'contacto' => $regla.'|string|min:3|max:150',
            'cargo_contacto' => 'nullable|string|max:100',
            // Con este correo la empresa inicia sesión en Microsoft.
            'correo' => [$regla, 'email', 'max:150',
                Rule::unique('organismos', 'correo')->ignore($this->route('organismo')),
                Rule::unique('users', 'email')->ignore($this->route('organismo')?->id, 'organismo_id')],
            'telefono' => 'nullable|string|max:20',
            'descripcion' => 'nullable|string|max:2000',
            'validado' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'rfc.regex' => 'El RFC debe tener 12 o 13 caracteres, por ejemplo ABC123456XY9.',
            'correo.unique' => 'Ese correo ya pertenece a otra cuenta de la plataforma.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('rfc')) {
            $this->merge(['rfc' => mb_strtoupper(trim($this->input('rfc')))]);
        }
        if ($this->filled('correo')) {
            $this->merge(['correo' => mb_strtolower(trim($this->input('correo')))]);
        }
    }
}
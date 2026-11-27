<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estudiante_id' => [
                'required', 'integer', 'exists:estudiantes,id',
                Rule::unique('postulaciones', 'estudiante_id')->where('proyecto_id', $this->route('proyecto')->id),
            ],
            'motivacion' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'estudiante_id.unique' => 'El estudiante ya se postuló a este proyecto.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->user()?->es(User::ALUMNO)) {
            $this->merge(['estudiante_id' => $this->user()->estudiante_id]);
        }
    }
}
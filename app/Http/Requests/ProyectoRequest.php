<?php

namespace App\Http\Requests;

use App\Models\Carrera;
use App\Models\Docente;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProyectoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regla = $this->isMethod('POST') ? 'required' : 'sometimes|required';
        $texto = $regla.'|string|min:20|max:3000';

        return [
            'periodo' => [$regla, 'regex:/^\d{4}-[12]$/'],
            'tipo' => $regla.'|in:interno,externo',
            'titulo' => $regla.'|string|min:10|max:255',
            'departamento_id' => $regla.'|integer|exists:departamentos,id',
            // Varias carreras; la primera es la carrera principal (carrera_id).
            'carreras' => $regla.'|array|min:1',
            'carreras.*' => 'integer|distinct|exists:carreras,id',
            'carrera_id' => $regla.'|integer|exists:carreras,id',
            'organismo_id' => 'nullable|required_if:tipo,externo|integer|exists:organismos,id',
            'docente_asesor_id' => 'nullable|required_if:tipo,interno|integer|exists:docentes,id',
            'clasificacion' => [$regla, Rule::in(array_keys(Proyecto::CLASIFICACIONES))],
            'colaboradores' => 'nullable|string|max:500',
            'area_conocimiento' => [$regla, Rule::in(array_keys(Proyecto::AREAS))],
            'area_otra' => 'nullable|required_if:area_conocimiento,otra|string|max:100',
            'perfil_requerido' => $regla.'|string|min:10|max:1000',
            'num_estudiantes' => $regla.'|integer|between:1,5',
            'modalidad' => ['sometimes', Rule::in(array_keys(Proyecto::MODALIDADES))],
            'ubicacion' => 'nullable|string|max:150',
            'objetivo' => $texto,
            'planteamiento' => $texto,
            'justificacion' => $texto,
            'alcances' => $texto,
            'limitaciones' => $texto,
            // Actividades y resultados no están en el formato oficial: son opcionales.
            'actividades' => 'nullable|string|max:3000',
            'resultados_esperados' => 'nullable|string|max:3000',
            'observaciones' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'periodo.regex' => 'El periodo debe tener la forma AAAA-1 o AAAA-2, por ejemplo 2027-1.',
            'carreras.min' => 'Elija al menos una carrera.',
            'num_estudiantes.between' => 'El proyecto puede solicitar de 1 a 5 alumnos.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $usuario = $this->user();
        if ($usuario?->es(User::DOCENTE)) {
            $this->merge(['tipo' => 'interno', 'docente_asesor_id' => $usuario->docente_id, 'organismo_id' => null]);
        }
        if ($usuario?->es(User::EMPRESA)) {
            $this->merge(['tipo' => 'externo', 'organismo_id' => $usuario->organismo_id]);
        }

        // Carrera principal = la primera elegida. El departamento sale del docente o de esa carrera.
        if (is_array($this->input('carreras')) && $this->input('carreras')) {
            $principal = (int) $this->input('carreras')[0];
            $this->merge(['carrera_id' => $principal]);
            if (! $this->filled('departamento_id')) {
                $departamento = $usuario?->es(User::DOCENTE)
                    ? Docente::whereKey($usuario->docente_id)->value('departamento_id')
                    : Carrera::whereKey($principal)->value('departamento_id');
                $this->merge(['departamento_id' => $departamento]);
            }
        }

        // El docente escribe el área libremente: si coincide con un área oficial se guarda esa;
        // si no, se guarda como «Otra» con el texto que escribió.
        if ($this->filled('area_texto')) {
            $texto = trim($this->input('area_texto'));
            $normal = fn ($v) => Str::of($v)->ascii()->lower()->squish()->value();
            $clave = collect(Proyecto::AREAS)->search(fn ($nombre) => $normal($nombre) === $normal($texto));
            $this->merge($clave && $clave !== 'otra'
                ? ['area_conocimiento' => $clave, 'area_otra' => null]
                : ['area_conocimiento' => 'otra', 'area_otra' => Str::limit($texto, 100, '')]);
        }
    }
}
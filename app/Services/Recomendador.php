<?php

namespace App\Services;

use App\Models\Estudiante;
use App\Models\Proyecto;
use Illuminate\Support\Str;

class Recomendador
{
    /** Palabras sin significado técnico que no cuentan como coincidencia. */
    const VACIAS = ['para', 'con', 'los', 'las', 'del', 'que', 'una', 'uno', 'por', 'como', 'sus', 'desde',
        'sobre', 'entre', 'este', 'esta', 'manejo', 'proyecto', 'sistema', 'desarrollar', 'area'];

    /** Convierte un texto en palabras clave: minúsculas, sin acentos, de 3 letras o más. */
    public static function palabras(?string $texto): array
    {
        $texto = Str::lower(Str::ascii((string) $texto));
        $partes = preg_split('/[^a-z0-9#+]+/', $texto, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter(
            $partes,
            fn ($palabra) => strlen($palabra) >= 3 && ! in_array($palabra, self::VACIAS, true)
        )));
    }

    public static function evaluar(Estudiante $estudiante, Proyecto $proyecto): array
    {
        $puntos = 0;
        $razones = [];

        $carrerasDelProyecto = $proyecto->relationLoaded('carreras')
            ? $proyecto->carreras->pluck('id')->all()
            : $proyecto->carreras()->pluck('carreras.id')->all();

        if (in_array($estudiante->carrera_id, $carrerasDelProyecto)) {
            $puntos += 40;
            $razones[] = 'El proyecto solicita tu carrera.';
        } elseif ($estudiante->carrera?->departamento_id == $proyecto->departamento_id) {
            $puntos += 20;
            $razones[] = 'El proyecto pertenece al departamento de tu carrera.';
        }

        $delEstudiante = self::palabras($estudiante->conocimientos.' '.$estudiante->intereses);
        $delProyecto = self::palabras("{$proyecto->perfil_requerido} {$proyecto->area_nombre} {$proyecto->titulo} {$proyecto->objetivo}");
        $comunes = array_values(array_intersect($delEstudiante, $delProyecto));
        if ($comunes) {
            $puntos += min(50, count($comunes) * 10);
            $razones[] = 'Coincide con tu perfil en: '.implode(', ', array_slice($comunes, 0, 6)).'.';
        }

        if ($proyecto->plazas_disponibles > 0) {
            $puntos += 10;
            $razones[] = "Quedan {$proyecto->plazas_disponibles} de {$proyecto->num_estudiantes} plazas.";
        }

        $afinidad = min(100, $puntos);
        $nivel = $afinidad >= 70 ? 'alta' : ($afinidad >= 40 ? 'media' : 'baja');

        return ['afinidad' => $afinidad, 'nivel' => $nivel, 'razones' => $razones];
    }

    /** Proyectos abiertos a los que el estudiante aún no se postula, del más afín al menos afín. */
    public static function recomendar(Estudiante $estudiante, int $limite = 10): array
    {
        $yaPostulado = $estudiante->postulaciones()->pluck('proyecto_id');

        // Solo proyectos abiertos que solicitan alumnos de su carrera.
        return Proyecto::with(['departamento', 'carrera', 'carreras', 'organismo', 'docenteAsesor'])
            ->conPlazas()
            ->whereIn('estado', Proyecto::ABIERTOS)
            ->deCarreras([$estudiante->carrera_id])
            ->whereNotIn('id', $yaPostulado)
            ->get()
            ->map(fn (Proyecto $proyecto) => ['proyecto' => $proyecto] + self::evaluar($estudiante, $proyecto))
            ->filter(fn ($r) => $r['afinidad'] > 10)
            ->sortByDesc('afinidad')
            ->take($limite)
            ->values()
            ->all();
    }
}
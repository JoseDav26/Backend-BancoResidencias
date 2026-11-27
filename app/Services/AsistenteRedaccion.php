<?php

namespace App\Services;

use Illuminate\Support\Str;

class AsistenteRedaccion
{
    /** Campo => [nombre en el formato, longitud mínima recomendada]. */
    const CAMPOS = [
        'titulo' => ['Título', 10],
        'perfil_requerido' => ['Perfil profesional requerido', 10],
        'objetivo' => ['Objetivo', 40],
        'planteamiento' => ['Planteamiento del proyecto', 80],
        'justificacion' => ['Justificación', 80],
        'alcances' => ['Alcances', 40],
        'limitaciones' => ['Limitaciones y/o restricciones', 30],
        'actividades' => ['Actividades', 60],
        'resultados_esperados' => ['Resultados esperados', 40],
    ];

    /** Campos que no están en el formato oficial: se revisan solo si se capturaron. */
    const OPCIONALES = ['actividades', 'resultados_esperados'];

    public static function revisar(array $propuesta): array
    {
        $faltantes = [];
        $sugerencias = [];
        $completos = 0;

        foreach (self::CAMPOS as $campo => [$nombre, $minimo]) {
            $texto = trim((string) ($propuesta[$campo] ?? ''));
            if ($texto === '') {
                if (in_array($campo, self::OPCIONALES, true)) {
                    $completos++;
                    continue;
                }
                $faltantes[] = "Falta el campo «{$nombre}».";
            } elseif (mb_strlen($texto) < $minimo) {
                $sugerencias[] = "«{$nombre}» es muy breve: desarróllelo con al menos {$minimo} caracteres.";
            } else {
                $completos++;
            }
        }

        $objetivo = Str::lower(Str::ascii(trim((string) ($propuesta['objetivo'] ?? ''))));
        $primeraPalabra = (string) strtok($objetivo, ' ');
        if ($objetivo !== '' && ! preg_match('/(ar|er|ir)$/', $primeraPalabra)) {
            $sugerencias[] = 'Inicie el objetivo con un verbo en infinitivo, por ejemplo: Desarrollar, Implementar o Analizar.';
        }

        $actividades = preg_split('/\R/', trim((string) ($propuesta['actividades'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        if ($actividades && count($actividades) < 3) {
            $sugerencias[] = 'Enumere al menos tres actividades, una por renglón, en orden cronológico.';
        }
        $estudiantes = (int) ($propuesta['num_estudiantes'] ?? 0);
        if ($estudiantes > 1 && $actividades && count($actividades) < 2 * $estudiantes) {
            $sugerencias[] = "Para {$estudiantes} estudiantes conviene describir al menos ".(2 * $estudiantes).' actividades y repartirlas.';
        }

        $resultados = Str::lower(Str::ascii((string) ($propuesta['resultados_esperados'] ?? '')));
        if ($resultados !== '' && ! Str::contains($resultados, ['informe', 'prototipo', 'manual', 'sistema', 'reporte', 'propuesta', 'documento', 'aplicacion'])) {
            $sugerencias[] = 'Indique entregables concretos en los resultados esperados: prototipo, informe técnico, manual.';
        }

        $justificacion = Str::lower(Str::ascii((string) ($propuesta['justificacion'] ?? '')));
        if ($justificacion !== '' && ! Str::contains($justificacion, ['benefici', 'reduc', 'mejor', 'ahorr', 'impact', 'optimiz'])) {
            $sugerencias[] = 'En la justificación explique el beneficio o impacto esperado, de preferencia medible.';
        }

        $alcances = Str::lower(trim((string) ($propuesta['alcances'] ?? '')));
        if ($alcances !== '' && $alcances === Str::lower(trim((string) ($propuesta['limitaciones'] ?? '')))) {
            $sugerencias[] = 'Los alcances y las limitaciones dicen lo mismo: distinga lo que sí y lo que no incluye el proyecto.';
        }

        $puntuacion = (int) round($completos / count(self::CAMPOS) * 100) - 5 * count($sugerencias);

        return [
            'puntuacion' => max(0, min(100, $puntuacion)),
            'faltantes' => $faltantes,
            'sugerencias' => $sugerencias,
        ];
    }

    public static function sugerir(string $campo, array $propuesta): string
    {
        $titulo = trim((string) ($propuesta['titulo'] ?? '')) ?: 'el proyecto';
        $tema = Str::lcfirst($titulo);
        $area = trim((string) ($propuesta['area_otra'] ?? ''))
            ?: (\App\Models\Proyecto::AREAS[$propuesta['area_conocimiento'] ?? ''] ?? 'el área del proyecto');
        $perfil = trim((string) ($propuesta['perfil_requerido'] ?? '')) ?: 'los conocimientos de la carrera';

        return match ($campo) {
            'objetivo' => "Desarrollar {$tema} aplicando {$perfil}, para mejorar el proceso actual del área solicitante durante el periodo de residencia.",
            'planteamiento' => "Actualmente el proceso relacionado con {$tema} se realiza de forma manual o con herramientas aisladas, lo que provoca retrasos, errores y falta de información confiable para la toma de decisiones.",
            'justificacion' => "La realización de {$tema} permitirá reducir tiempos y errores, mejorar el control de la información y ofrecer al residente experiencia práctica en {$area}.",
            'alcances' => "Diagnóstico del proceso actual, diseño de la solución, desarrollo de un prototipo funcional, pruebas con usuarios del área y documentación técnica.",
            'limitaciones' => 'El proyecto se desarrolla con la infraestructura disponible del área, no incluye la adquisición de equipo y su implantación definitiva depende de la autorización del área.',
            'actividades' => "1. Analizar el proceso actual\n2. Levantar y validar requerimientos\n3. Diseñar la solución\n4. Desarrollar el prototipo\n5. Realizar pruebas con usuarios\n6. Elaborar el informe técnico",
            'resultados_esperados' => 'Prototipo funcional validado por el área, manual de usuario e informe técnico de residencia profesional.',
            'perfil_requerido' => "Estudiante con conocimientos en {$area}, capacidad de análisis y trabajo en equipo.",
            default => '',
        };
    }
}
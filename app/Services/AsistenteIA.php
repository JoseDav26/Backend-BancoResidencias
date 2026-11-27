<?php

namespace App\Services;

use App\Models\Proyecto;
use Illuminate\Support\Str;

class AsistenteIA
{
    const SISTEMA = 'Eres asesor académico del Instituto Tecnológico de Salina Cruz (TecNM). Ayudas a docentes y '
        .'empresas a redactar propuestas para el banco de proyectos de residencia profesional, con el formato '
        .'institucional: título, departamento, perfil profesional, número de alumnos, área del conocimiento, tipo de '
        .'proyecto (básico, aplicado o desarrollo tecnológico), objetivo, planteamiento, justificación, alcances y '
        .'limitaciones. Escribe en español formal y claro, en texto plano sin Markdown. No inventes cifras, nombres '
        .'ni datos que no estén en la propuesta.';

    public static function sugerir(string $campo, array $propuesta): string
    {
        $nombre = AsistenteRedaccion::CAMPOS[$campo][0] ?? $campo;
        $forma = match ($campo) {
            'objetivo' => 'Un solo párrafo que empiece con un verbo en infinitivo, de máximo 60 palabras.',
            'actividades' => 'Una lista numerada de 5 a 8 actividades, una por renglón, en orden cronológico.',
            'titulo', 'perfil_requerido' => 'Una sola oración.',
            default => 'Uno o dos párrafos, de máximo 150 palabras en total.',
        };
        $instruccion = "Redacta el campo «{$nombre}» de esta propuesta. {$forma} "
            .'Responde solo con el texto del campo, sin títulos ni comentarios.';

        return ClienteIA::texto(ClienteIA::enviar(self::SISTEMA, [
            ['role' => 'user', 'content' => $instruccion."\n\nPropuesta:\n".self::resumen($propuesta)],
        ], [], 800));
    }

    /** Observaciones de academia: inconsistencias y mejoras concretas. */
    public static function revisar(array $propuesta): array
    {
        $instruccion = 'Revisa esta propuesta como lo haría la academia del departamento. Señala inconsistencias '
            .'entre objetivo, alcances, limitaciones y número de alumnos, y propón mejoras concretas de redacción. '
            .'Responde solo con un arreglo JSON de 3 a 6 cadenas, sin texto adicional.';
        $texto = ClienteIA::texto(ClienteIA::enviar(self::SISTEMA, [
            ['role' => 'user', 'content' => $instruccion."\n\nPropuesta:\n".self::resumen($propuesta)],
        ], [], 800));

        // Quita un posible bloque ```json ... ``` alrededor de la lista.
        $texto = trim(preg_replace('/^```(json)?|```$/m', '', $texto));
        $lista = json_decode($texto, true);

        return is_array($lista) ? array_values(array_filter($lista, 'is_string')) : [$texto];
    }

    /** Solo los campos del formato, sin datos personales. */
    private static function resumen(array $p): string
    {
        $lineas = [];
        foreach (['titulo', 'perfil_requerido', 'num_estudiantes', 'area_conocimiento', 'area_otra', 'clasificacion',
            'objetivo', 'planteamiento', 'justificacion', 'alcances', 'limitaciones', 'actividades',
            'resultados_esperados'] as $campo) {
            $valor = $p[$campo] ?? null;
            if ($campo === 'area_conocimiento' && $valor) {
                $valor = Proyecto::AREAS[$valor] ?? $valor;
            }
            if (filled($valor)) {
                $lineas[] = $campo.': '.Str::limit((string) $valor, 1500);
            }
        }

        return $lineas ? implode("\n", $lineas) : '(la propuesta aún está vacía)';
    }
}
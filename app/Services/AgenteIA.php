<?php

namespace App\Services;

use App\Models\User;
use Throwable;

class AgenteIA
{
    const MAX_VUELTAS = 5;

    /**
     * @param  array  $historial  [['role' => 'user'|'assistant', 'content' => 'texto'], ...] terminando en user
     * @return array{respuesta: string, herramientas: string[]}
     */
    public static function responder(User $usuario, array $historial): array
    {
        $mensajes = $historial;
        $usadas = [];

        for ($vuelta = 0; $vuelta < self::MAX_VUELTAS; $vuelta++) {
            $respuesta = ClienteIA::enviar(self::sistema($usuario), $mensajes, HerramientasAgente::definiciones($usuario));

            // La respuesta del modelo se agrega tal cual a la conversación.
            $contenido = array_map(
                fn ($b) => ($b['type'] ?? '') === 'tool_use' ? [...$b, 'input' => (object) ($b['input'] ?? [])] : $b,
                $respuesta['content'] ?? [],
            );
            $mensajes[] = ['role' => 'assistant', 'content' => $contenido];

            if (($respuesta['stop_reason'] ?? '') !== 'tool_use') {
                return ['respuesta' => ClienteIA::texto($respuesta), 'herramientas' => array_values(array_unique($usadas))];
            }

            $resultados = [];
            foreach ($respuesta['content'] as $bloque) {
                if (($bloque['type'] ?? '') !== 'tool_use') {
                    continue;
                }
                $usadas[] = $bloque['name'];
                try {
                    $datos = HerramientasAgente::ejecutar($usuario, $bloque['name'], (array) ($bloque['input'] ?? []));
                } catch (Throwable $e) {
                    report($e);
                    $datos = ['error' => 'La consulta a la base de datos falló'];
                }
                $resultados[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $bloque['id'],
                    'content' => json_encode($datos, JSON_UNESCAPED_UNICODE),
                    'is_error' => isset($datos['error']),
                ];
            }
            $mensajes[] = ['role' => 'user', 'content' => $resultados];
        }

        return [
            'respuesta' => 'No pude completar la consulta. Intenta con una pregunta más específica.',
            'herramientas' => array_values(array_unique($usadas)),
        ];
    }

    private static function sistema(User $usuario): string
    {
        $rol = User::ROLES[$usuario->rol];
        $tarea = match (true) {
            $usuario->es(User::ALUMNO) => 'Ayudas al alumno a encontrar proyectos acordes a su perfil y a seguir sus postulaciones.',
            $usuario->es(User::DOCENTE, User::EMPRESA) => 'Ayudas a mejorar sus propuestas y a conocer en qué etapa están.',
            default => 'Ayudas a revisar y dar seguimiento a los proyectos a su cargo.',
        };

        return "Eres el asistente del Banco de Proyectos de Residencia Profesional del Instituto Tecnológico de Salina Cruz. "
            ."Hablas con {$usuario->name}, cuyo rol es {$rol}. {$tarea}\n\n"
            ."Reglas:\n"
            ."- Responde en español, breve y claro, en texto plano sin Markdown; usa guiones para las listas.\n"
            ."- Usa las herramientas para cualquier dato del banco. Nunca inventes proyectos, folios, plazas ni estados.\n"
            ."- Si una herramienta no devuelve resultados o devuelve un error, dilo con claridad.\n"
            ."- Cita los proyectos por folio y título.\n"
            ."- No puedes postular, aprobar, rechazar, asignar ni canalizar. Si el usuario quiere hacerlo, indícale la pantalla y el botón de la aplicación. Las decisiones son de las personas responsables.\n"
            ."- Si preguntan algo ajeno al banco de proyectos de residencia, responde que solo atiendes ese tema.";
    }
}
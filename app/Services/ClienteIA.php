<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Cliente único de IA. El resto del sistema (AgenteIA, AsistenteIA) siempre habla en el formato
 * de mensajes de Claude; si el proveedor es otro, esta clase traduce la ida y la vuelta.
 *
 * IA_PROVEEDOR=groq       gratuito, en la nube (console.groq.com)
 * IA_PROVEEDOR=ollama     gratuito, en la propia computadora (ollama.com)
 * IA_PROVEEDOR=anthropic  Claude, de pago
 */
class ClienteIA
{
    const URL_ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    /** Dirección compatible con OpenAI de cada proveedor gratuito. */
    const URLS = [
        'groq' => 'https://api.groq.com/openai/v1/chat/completions',
        'ollama' => 'http://localhost:11434/v1/chat/completions',
    ];

    public static function proveedor(): string
    {
        return config('services.ia.proveedor', 'groq');
    }

    /** Hay IA configurada: si no, se usan las reglas del Tema 10. Ollama no necesita clave. */
    public static function disponible(): bool
    {
        return match (self::proveedor()) {
            'anthropic' => filled(config('services.anthropic.key')),
            'ollama' => filled(config('services.ia.modelo')),
            default => filled(config('services.ia.key')),
        };
    }

    /**
     * Envía una conversación y devuelve la respuesta en el formato de Claude:
     * ['content' => [bloques text y tool_use], 'stop_reason' => 'tool_use'|'end_turn'].
     *
     * @param  array  $mensajes  [['role' => 'user', 'content' => '...'], ...]
     * @param  array  $herramientas  definiciones con name, description e input_schema
     */
    public static function enviar(string $sistema, array $mensajes, array $herramientas = [], int $maxTokens = 1024): array
    {
        return self::proveedor() === 'anthropic'
            ? self::enviarAnthropic($sistema, $mensajes, $herramientas, $maxTokens)
            : self::enviarCompatible($sistema, $mensajes, $herramientas, $maxTokens);
    }

    /** Junta los bloques de texto de una respuesta. */
    public static function texto(array $respuesta): string
    {
        return trim(collect($respuesta['content'] ?? [])->where('type', 'text')->pluck('text')->implode("\n"));
    }

    private static function enviarAnthropic(string $sistema, array $mensajes, array $herramientas, int $maxTokens): array
    {
        $cuerpo = [
            'model' => config('services.anthropic.model'),
            'max_tokens' => $maxTokens,
            'system' => $sistema,
            'messages' => $mensajes,
        ];
        if ($herramientas) {
            $cuerpo['tools'] = $herramientas;
        }

        return Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->acceptJson()
            ->timeout((int) config('services.anthropic.timeout', 60))
            ->post(self::URL_ANTHROPIC, $cuerpo)
            ->throw()
            ->json();
    }

    /** Groq, Ollama o cualquier servicio con la API de chat de OpenAI. */
    private static function enviarCompatible(string $sistema, array $mensajes, array $herramientas, int $maxTokens): array
    {
        $cuerpo = [
            'model' => config('services.ia.modelo'),
            'max_tokens' => $maxTokens,
            'temperature' => 0.3,
            'messages' => [['role' => 'system', 'content' => $sistema], ...self::aOpenAI($mensajes)],
        ];
        if ($herramientas) {
            $cuerpo['tools'] = array_map(fn ($h) => [
                'type' => 'function',
                'function' => [
                    'name' => $h['name'],
                    'description' => $h['description'] ?? '',
                    'parameters' => $h['input_schema'] ?? ['type' => 'object', 'properties' => new \stdClass],
                ],
            ], $herramientas);
            $cuerpo['tool_choice'] = 'auto';
        }

        $url = config('services.ia.url') ?: (self::URLS[self::proveedor()] ?? self::URLS['groq']);
        $peticion = Http::acceptJson()->timeout((int) config('services.ia.timeout', 60));
        if (filled(config('services.ia.key'))) {
            $peticion = $peticion->withToken(config('services.ia.key'));
        }

        $respuesta = $peticion->post($url, $cuerpo)->throw()->json();

        return self::deOpenAI($respuesta['choices'][0] ?? []);
    }

    /** Mensajes de Claude → mensajes de OpenAI (tool_use → tool_calls, tool_result → role tool). */
    private static function aOpenAI(array $mensajes): array
    {
        $salida = [];
        foreach ($mensajes as $m) {
            if (is_string($m['content'])) {
                $salida[] = ['role' => $m['role'], 'content' => $m['content']];
                continue;
            }

            $textos = [];
            $llamadas = [];
            foreach ($m['content'] as $b) {
                $b = (array) $b;
                match ($b['type'] ?? '') {
                    'text' => $textos[] = $b['text'],
                    'tool_use' => $llamadas[] = [
                        'id' => $b['id'],
                        'type' => 'function',
                        'function' => ['name' => $b['name'], 'arguments' => json_encode($b['input'] ?? new \stdClass, JSON_UNESCAPED_UNICODE)],
                    ],
                    'tool_result' => $salida[] = [
                        'role' => 'tool',
                        'tool_call_id' => $b['tool_use_id'],
                        'content' => is_string($b['content']) ? $b['content'] : json_encode($b['content'], JSON_UNESCAPED_UNICODE),
                    ],
                    default => null,
                };
            }

            if ($m['role'] === 'assistant') {
                $mensaje = ['role' => 'assistant', 'content' => $textos ? implode("\n", $textos) : null];
                if ($llamadas) {
                    $mensaje['tool_calls'] = $llamadas;
                }
                $salida[] = $mensaje;
            } elseif ($textos) {
                $salida[] = ['role' => 'user', 'content' => implode("\n", $textos)];
            }
        }

        return $salida;
    }

    /** Respuesta de OpenAI → respuesta con bloques de Claude. */
    private static function deOpenAI(array $opcion): array
    {
        $mensaje = $opcion['message'] ?? [];
        $bloques = [];

        if (filled($mensaje['content'] ?? null)) {
            $bloques[] = ['type' => 'text', 'text' => $mensaje['content']];
        }
        foreach ($mensaje['tool_calls'] ?? [] as $llamada) {
            $bloques[] = [
                'type' => 'tool_use',
                'id' => $llamada['id'],
                'name' => $llamada['function']['name'],
                'input' => json_decode($llamada['function']['arguments'] ?? '{}', true) ?: [],
            ];
        }

        return [
            'content' => $bloques,
            'stop_reason' => ! empty($mensaje['tool_calls']) ? 'tool_use' : 'end_turn',
        ];
    }
}
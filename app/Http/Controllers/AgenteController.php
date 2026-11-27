<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\AgenteIA;
use App\Services\ClienteIA;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AgenteController extends Controller
{
    public function chat(Request $request)
    {
        if (! ClienteIA::disponible()) {
            return ApiResponse::error('El asistente de IA no está configurado en el servidor', 503);
        }
        $datos = $request->validate([
            'mensajes' => 'required|array|min:1|max:20',
            'mensajes.*.role' => 'required|in:user,assistant',
            'mensajes.*.content' => 'required|string|max:2000',
        ]);
        $historial = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $datos['mensajes']);
        if ($historial[0]['role'] !== 'user' || end($historial)['role'] !== 'user') {
            return ApiResponse::error('La conversación debe empezar y terminar con un mensaje del usuario', 422);
        }

        try {
            $resultado = AgenteIA::responder($request->user(), $historial);
        } catch (RequestException|ConnectionException $e) {
            Log::warning('Agente IA no disponible', ['error' => $e->getMessage()]);

            return ApiResponse::error('El asistente no está disponible en este momento. Intente más tarde.', 502);
        }

        return ApiResponse::success('Respuesta del asistente', 200, $resultado);
    }
}
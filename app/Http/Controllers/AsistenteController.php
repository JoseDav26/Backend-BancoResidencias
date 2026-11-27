<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\AsistenteIA;
use App\Services\AsistenteRedaccion;
use App\Services\ClienteIA;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AsistenteController extends Controller
{
    public function revisar(Request $request)
    {
        $resultado = AsistenteRedaccion::revisar($request->all());
        $resultado['ia'] = false;

        if (ClienteIA::disponible()) {
            try {
                $resultado['sugerencias'] = array_merge($resultado['sugerencias'], AsistenteIA::revisar($request->all()));
                $resultado['ia'] = true;
            } catch (Throwable $e) {
                Log::warning('Asistente IA no disponible', ['error' => $e->getMessage()]);
            }
        }

        return ApiResponse::success('Revisión de la propuesta', 200, $resultado);
    }

    public function sugerir(Request $request)
    {
        $datos = $request->validate([
            'campo' => 'required|in:'.implode(',', array_keys(AsistenteRedaccion::CAMPOS)),
        ]);
        $texto = '';
        $ia = false;

        if (ClienteIA::disponible()) {
            try {
                $texto = AsistenteIA::sugerir($datos['campo'], $request->all());
                $ia = $texto !== '';
            } catch (Throwable $e) {
                Log::warning('Asistente IA no disponible', ['error' => $e->getMessage()]);
            }
        }
        if ($texto === '') {
            $texto = AsistenteRedaccion::sugerir($datos['campo'], $request->all());
        }

        return ApiResponse::success('Sugerencia de redacción', 200, [
            'campo' => $datos['campo'],
            'texto' => $texto,
            'ia' => $ia,
        ]);
    }
}
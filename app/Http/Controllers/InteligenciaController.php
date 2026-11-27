<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\AsignadorInteligente;
use App\Services\Tendencias;
use Illuminate\Http\Request;

class InteligenciaController extends Controller
{
    /** Propuesta de asignación de residentes para los proyectos del jefe de carrera. */
    public function asignacionSugerida(Request $request)
    {
        $request->validate(['periodo' => ['nullable', 'regex:/^\d{4}-[12]$/']]);

        return ApiResponse::success('Propuesta de asignación', 200,
            AsignadorInteligente::proponer($request->user(), $request->input('periodo')));
    }

    /** Tendencias de demanda y proyección del siguiente periodo. */
    public function tendencias(Request $request)
    {
        return ApiResponse::success('Tendencias y proyección', 200, Tendencias::calcular($request->user()));
    }
}
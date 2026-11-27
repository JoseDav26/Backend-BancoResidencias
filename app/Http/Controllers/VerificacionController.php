<?php

namespace App\Http\Controllers;

use App\Http\Resources\HistorialResource;
use App\Http\Responses\ApiResponse;
use App\Models\Postulacion;
use App\Models\Proyecto;

class VerificacionController extends Controller
{
    public function show(string $token)
    {
        $proyecto = Proyecto::with(['departamento', 'carrera', 'carreras', 'organismo', 'docenteAsesor', 'historial'])
            ->where('token_verificacion', $token)
            ->first();
        if (! $proyecto) {
            return ApiResponse::error('El código no corresponde a ningún proyecto registrado', 404);
        }

        return ApiResponse::success('Proyecto verificado', 200, [
            'folio' => $proyecto->folio,
            'titulo' => $proyecto->titulo,
            'periodo' => $proyecto->periodo,
            'tipo' => $proyecto->tipo,
            'estado' => $proyecto->estado,
            'estado_label' => Proyecto::ESTADOS[$proyecto->estado],
            'vigente' => $proyecto->estado !== Proyecto::RECHAZADO,
            'departamento' => $proyecto->departamento->nombre,
            'carrera' => $proyecto->carrera->nombre,
            'carreras' => $proyecto->carreras_nombres,
            'organismo' => $proyecto->organismo?->nombre,
            'docente_asesor' => $proyecto->docenteAsesor?->nombre,
            'num_estudiantes' => $proyecto->num_estudiantes,
            'estudiantes_asignados' => $proyecto->postulaciones()->where('estado', Postulacion::ACEPTADA)->count(),
            'historial' => HistorialResource::collection($proyecto->historial),
        ]);
    }
}
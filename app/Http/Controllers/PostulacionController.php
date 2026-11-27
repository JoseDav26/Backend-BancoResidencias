<?php

namespace App\Http\Controllers;

use App\Http\Requests\PostulacionRequest;
use App\Http\Resources\PostulacionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Estudiante;
use App\Models\Postulacion;
use App\Models\Proyecto;
use App\Services\Notificador;
use App\Services\Recomendador;
use Illuminate\Http\Request;

class PostulacionController extends Controller
{
    public function index(Proyecto $proyecto)
    {
        $postulaciones = $proyecto->postulaciones()
            ->with('estudiante.carrera')
            ->orderByDesc('afinidad')
            ->get();

        return ApiResponse::success('Postulaciones del proyecto', 200, PostulacionResource::collection($postulaciones));
    }

    public function store(PostulacionRequest $request, Proyecto $proyecto)
    {
        if (! $proyecto->estaAbierto()) {
            return ApiResponse::error('El proyecto no está abierto a postulaciones', 409);
        }
        $estudiante = Estudiante::with('carrera')->findOrFail($request->validated('estudiante_id'));
        if (! $proyecto->solicitaAlgunaDe([$estudiante->carrera_id])) {
            return ApiResponse::error('Este proyecto no solicita alumnos de tu carrera', 409);
        }
        $asignado = $estudiante->postulaciones()->where('estado', Postulacion::ACEPTADA)->exists();
        if ($asignado) {
            return ApiResponse::error('El estudiante ya tiene un proyecto asignado', 409);
        }

        $evaluacion = Recomendador::evaluar($estudiante, $proyecto);
        $postulacion = Postulacion::create([
            'proyecto_id' => $proyecto->id,
            'estudiante_id' => $estudiante->id,
            'motivacion' => $request->validated('motivacion'),
            'afinidad' => $evaluacion['afinidad'],
        ]);
        $postulacion->load(['proyecto', 'estudiante.carrera']);
        Notificador::postulacionRecibida($postulacion);

        return ApiResponse::success('Postulación registrada', 201, new PostulacionResource($postulacion));
    }

    public function destroy(Request $request, Postulacion $postulacion)
    {
        $usuario = $request->user();
        if (! $usuario->esAdmin() && $postulacion->estudiante_id != $usuario->estudiante_id) {
            return ApiResponse::error('Solo puede cancelar sus propias postulaciones', 403);
        }
        if ($postulacion->estado !== Postulacion::EN_REVISION) {
            return ApiResponse::error('Solo se cancela una postulación que sigue en revisión', 409);
        }
        $postulacion->delete();

        return ApiResponse::success('Postulación cancelada', 200);
    }
}
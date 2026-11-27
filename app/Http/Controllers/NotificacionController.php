<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificacionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function index(Request $request)
    {
        $notificaciones = Notificacion::where('correo', $request->user()->email)->latest('id')->limit(50)->get();

        return ApiResponse::success('Notificaciones', 200, [
            'no_leidas' => $notificaciones->where('leida', false)->count(),
            'items' => NotificacionResource::collection($notificaciones),
        ]);
    }

    public function leer(Request $request, Notificacion $notificacion)
    {
        if (strcasecmp($notificacion->correo, $request->user()->email) !== 0) {
            return ApiResponse::error('Esta notificación no es suya', 403);
        }
        $notificacion->update(['leida' => true]);

        return ApiResponse::success('Notificación leída', 200, new NotificacionResource($notificacion));
    }
}
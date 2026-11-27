<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentoRequest;
use App\Http\Resources\DocumentoResource;
use App\Http\Responses\ApiResponse;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Permisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentoController extends Controller
{
    public function store(DocumentoRequest $request, Proyecto $proyecto)
    {
        if (! Permisos::puedeEditar($request->user(), $proyecto)) {
            return ApiResponse::error('Solo el autor adjunta documentos, y solo mientras la propuesta está registrada', 403);
        }
        $archivo = $request->file('archivo');
        $documento = $proyecto->documentos()->create([
            'nombre_original' => $archivo->getClientOriginalName(),
            'ruta' => $archivo->store("documentos/{$proyecto->id}"),
            'tamano' => $archivo->getSize(),
        ]);
        $proyecto->registrarHistorial($proyecto->estado, $proyecto->estado, $this->responsable($request),
            "Documento adjuntado: {$documento->nombre_original}.");

        return ApiResponse::success('Documento adjuntado', 201, new DocumentoResource($documento));
    }

    public function show(Request $request, Documento $documento)
    {
        if (! Permisos::puedeVer($request->user(), $documento->proyecto)) {
            return ApiResponse::error('No tiene permiso para ver este documento', 403);
        }

        return Storage::download($documento->ruta, $documento->nombre_original);
    }

    public function destroy(Request $request, Documento $documento)
    {
        $proyecto = $documento->proyecto;
        if (! Permisos::puedeEditar($request->user(), $proyecto)) {
            return ApiResponse::error('Solo el autor elimina documentos, y solo mientras la propuesta está registrada', 403);
        }
        Storage::delete($documento->ruta);
        $documento->delete();
        $proyecto->registrarHistorial($proyecto->estado, $proyecto->estado, $this->responsable($request),
            "Documento eliminado: {$documento->nombre_original}.");

        return ApiResponse::success('Documento eliminado', 200);
    }

    /** Nombre y rol del usuario, para el historial. */
    private function responsable(Request $request): string
    {
        $usuario = $request->user();

        return $usuario->name.' ('.User::ROLES[$usuario->rol].')';
    }
}
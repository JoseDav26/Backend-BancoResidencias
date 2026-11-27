<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\Carrera;
use App\Models\Departamento;
use App\Models\Docente;
use App\Models\Organismo;
use App\Models\Proyecto;
use App\Models\User;

class CatalogoController extends Controller
{
    public function index()
    {
        $claveNombre = fn (array $lista) => collect($lista)
            ->map(fn ($nombre, $clave) => ['clave' => $clave, 'nombre' => $nombre])->values();

        return ApiResponse::success('Catálogos', 200, [
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'clave', 'nombre']),
            'carreras' => Carrera::orderBy('nombre')->get(['id', 'clave', 'nombre', 'departamento_id']),
            'docentes' => Docente::orderBy('nombre')->get(['id', 'nombre', 'departamento_id']),
            'organismos' => Organismo::orderBy('nombre')->get(['id', 'nombre']),
            // Periodos con proyectos (para filtrar) y los dos siguientes (para registrar).
            'periodos' => Proyecto::query()->distinct()->orderByDesc('periodo')->pluck('periodo'),
            'periodos_registro' => $this->periodosSiguientes(),
            'areas' => $claveNombre(Proyecto::AREAS),
            'clasificaciones' => $claveNombre(Proyecto::CLASIFICACIONES),
            'modalidades' => $claveNombre(Proyecto::MODALIDADES),
            'estados' => $claveNombre(Proyecto::ESTADOS),
            'sectores' => Organismo::SECTORES,
            'giros' => $claveNombre(Organismo::GIROS),
            'estados_republica' => Organismo::ESTADOS_REPUBLICA,
            'num_estudiantes' => range(1, 5),
            'roles' => $claveNombre(User::ROLES),
        ]);
    }

    /** Enero-junio es el periodo 1 y agosto-diciembre el 2. En noviembre de 2026: 2027-1 y 2027-2. */
    private function periodosSiguientes(): array
    {
        $anio = (int) now()->format('Y');

        return now()->month <= 6
            ? ["{$anio}-2", ($anio + 1).'-1']
            : [($anio + 1).'-1', ($anio + 1).'-2'];
    }
}
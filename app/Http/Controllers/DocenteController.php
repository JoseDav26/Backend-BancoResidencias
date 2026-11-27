<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocenteRequest;
use App\Http\Resources\DocenteResource;
use App\Http\Responses\ApiResponse;
use App\Models\Docente;
use App\Models\User;
use App\Services\Cuentas;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DocenteController extends Controller
{
    const RELACIONES = ['departamento', 'usuario.carreras'];

    public function index(Request $request)
    {
        $docentes = Docente::with(self::RELACIONES)
            ->when($request->input('q'), fn ($c, $q) => $c->where('nombre', 'like', "%{$q}%"))
            ->when($request->input('departamento_id'), fn ($c, $id) => $c->where('departamento_id', $id))
            ->when($request->input('carrera_id'), fn ($c, $id) => $c->whereHas('usuario.carreras', fn ($w) => $w->where('carreras.id', $id)))
            ->orderBy('nombre')
            ->paginate(15);

        return ApiResponse::paginado('Listado de docentes', $docentes, DocenteResource::class);
    }

    public function store(DocenteRequest $request)
    {
        $datos = $request->validated();
        $docente = DB::transaction(function () use ($datos) {
            $docente = Docente::create(Arr::except($datos, ['carrera_id']));
            Cuentas::sincronizar(['docente_id' => $docente->id], $docente->nombre, $docente->correo, User::DOCENTE, [$datos['carrera_id']]);

            return $docente;
        });

        return ApiResponse::success('Docente registrado. Ya puede entrar con su cuenta Microsoft.', 201,
            new DocenteResource($docente->load(self::RELACIONES)));
    }

    public function show(Docente $docente)
    {
        return ApiResponse::success('Información del docente', 200, new DocenteResource($docente->load(self::RELACIONES)));
    }

    public function update(DocenteRequest $request, Docente $docente)
    {
        $datos = $request->validated();
        DB::transaction(function () use ($docente, $datos) {
            $docente->update(Arr::except($datos, ['carrera_id']));
            $carrera = isset($datos['carrera_id']) ? [$datos['carrera_id']] : null;
            Cuentas::sincronizar(['docente_id' => $docente->id], $docente->nombre, $docente->correo, User::DOCENTE, $carrera);
        });

        return ApiResponse::success('Docente actualizado', 200, new DocenteResource($docente->refresh()->load(self::RELACIONES)));
    }

    public function destroy(Docente $docente)
    {
        if ($docente->proyectos()->exists()) {
            return ApiResponse::error('No se puede eliminar un docente con proyectos registrados', 409);
        }
        User::where('docente_id', $docente->id)->update(['activo' => false]);
        $docente->delete();

        return ApiResponse::success('Docente eliminado', 200);
    }
}
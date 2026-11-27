<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganismoRequest;
use App\Http\Resources\OrganismoResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organismo;
use App\Models\User;
use App\Services\Cuentas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganismoController extends Controller
{
    public function index(Request $request)
    {
        $organismos = Organismo::query()
            ->withCount('proyectos')
            ->when($request->input('q'), fn ($c, $q) => $c->where(fn ($w) => $w
                ->where('nombre', 'like', "%{$q}%")->orWhere('nombre_comercial', 'like', "%{$q}%")
                ->orWhere('rfc', 'like', "%{$q}%")))
            ->when($request->input('giro'), fn ($c, $v) => $c->where('giro', $v))
            ->when($request->input('sector'), fn ($c, $v) => $c->where('sector', $v))
            ->when($request->input('estado_republica'), fn ($c, $v) => $c->where('estado_republica', $v))
            ->when($request->filled('validado'), fn ($c) => $c->where('validado', $request->boolean('validado')))
            ->orderBy('nombre')
            ->paginate(15);

        return ApiResponse::paginado('Listado de organismos', $organismos, OrganismoResource::class);
    }

    public function store(OrganismoRequest $request)
    {
        $organismo = DB::transaction(function () use ($request) {
            $organismo = Organismo::create($request->validated())->refresh();
            $this->sincronizarCuenta($organismo);

            return $organismo;
        });

        return ApiResponse::success('Empresa registrada. Puede entrar con la cuenta Microsoft de su correo.', 201,
            new OrganismoResource($organismo->loadCount('proyectos')));
    }

    public function show(Request $request, Organismo $organismo)
    {
        // La empresa solo consulta sus propios datos.
        $usuario = $request->user();
        if ($usuario->es(User::EMPRESA) && $usuario->organismo_id != $organismo->id) {
            return ApiResponse::error('Solo puede consultar los datos de su empresa', 403);
        }

        return ApiResponse::success('Información del organismo', 200, new OrganismoResource($organismo->loadCount('proyectos')));
    }

    public function update(OrganismoRequest $request, Organismo $organismo)
    {
        DB::transaction(function () use ($request, $organismo) {
            $organismo->update($request->validated());
            $this->sincronizarCuenta($organismo->refresh());
        });

        return ApiResponse::success('Organismo actualizado', 200, new OrganismoResource($organismo->loadCount('proyectos')));
    }

    public function destroy(Organismo $organismo)
    {
        if ($organismo->proyectos()->exists()) {
            return ApiResponse::error('No se puede eliminar un organismo con proyectos registrados', 409);
        }
        User::where('organismo_id', $organismo->id)->update(['activo' => false]);
        $organismo->delete();

        return ApiResponse::success('Organismo eliminado', 200);
    }

    /** La cuenta de la empresa está activa mientras Vinculación la tenga como activa. */
    private function sincronizarCuenta(Organismo $organismo): void
    {
        Cuentas::sincronizar(['organismo_id' => $organismo->id], $organismo->nombre, $organismo->correo,
            User::EMPRESA, null, (bool) $organismo->validado);
    }
}
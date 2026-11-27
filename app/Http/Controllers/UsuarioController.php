<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $usuarios = User::with('carreras')
            ->whereIn('rol', User::ROLES_PERSONAL)
            ->when($request->input('q'), fn ($c, $q) => $c->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('name')
            ->paginate(15);

        return ApiResponse::paginado('Listado de usuarios', $usuarios, UsuarioResource::class);
    }

    public function store(UsuarioRequest $request)
    {
        $datos = $request->validated();
        $usuario = User::create(Arr::except($datos, ['carreras']));
        $usuario->forceFill(['email_verified_at' => now()])->save();
        $this->asignarCarreras($usuario, $datos);

        return ApiResponse::success('Usuario creado', 201, new UsuarioResource($usuario->load('carreras')));
    }

    public function show(User $usuario)
    {
        return ApiResponse::success('Información del usuario', 200, new UsuarioResource($usuario->load('carreras')));
    }

    public function update(UsuarioRequest $request, User $usuario)
    {
        $datos = $request->validated();
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $usuario->update(Arr::except($datos, ['carreras']));
        $this->asignarCarreras($usuario, $datos);

        return ApiResponse::success('Usuario actualizado', 200, new UsuarioResource($usuario->refresh()->load('carreras')));
    }

    public function destroy(Request $request, User $usuario)
    {
        if ($usuario->id === $request->user()->id) {
            return ApiResponse::error('No puede desactivar su propia cuenta', 409);
        }
        $usuario->update(['activo' => false]);
        $usuario->tokens()->delete();

        return ApiResponse::success('Cuenta desactivada', 200);
    }

    /** Solo los jefes de carrera tienen carreras a su cargo. */
    private function asignarCarreras(User $usuario, array $datos): void
    {
        if ($usuario->rol !== User::JEFE_CARRERA) {
            $usuario->carreras()->sync([]);
        } elseif (array_key_exists('carreras', $datos)) {
            $usuario->carreras()->sync($datos['carreras'] ?? []);
        }
    }
}
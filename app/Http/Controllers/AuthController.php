<?php

namespace App\Http\Controllers;

use App\Http\Resources\UsuarioResource;
use App\Http\Responses\ApiResponse;
use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    const RELACIONES = ['estudiante.carrera', 'carreras'];

    /**
     * Acceso con correo y contraseña: solo para el administrador.
     * Los demás roles entran con Microsoft (MicrosoftController). En la computadora de desarrollo,
     * LOGIN_CON_CONTRASENA=true permite probar cualquier rol con las cuentas de prueba.
     */
    public function login(Request $request)
    {
        $datos = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $usuario = User::where('email', mb_strtolower($datos['email']))->first();

        if (! $usuario || ! $usuario->password || ! Hash::check($datos['password'], $usuario->password)) {
            return ApiResponse::error('Correo o contraseña incorrectos', 401);
        }
        if (! $usuario->esAdmin() && ! config('app.login_con_contrasena')) {
            return ApiResponse::error('Inicia sesión con tu cuenta Microsoft.', 403);
        }
        if (! $usuario->activo) {
            return ApiResponse::error('Su cuenta está desactivada. Acuda con el administrador.', 403);
        }

        return ApiResponse::success('Sesión iniciada', 200, [
            'token' => $usuario->createToken('app')->plainTextToken,
            'usuario' => new UsuarioResource($usuario->load(self::RELACIONES)),
        ]);
    }

    public function yo(Request $request)
    {
        return ApiResponse::success('Usuario actual', 200, new UsuarioResource($request->user()->load(self::RELACIONES)));
    }

    public function salir(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success('Sesión cerrada', 200);
    }

    /**
     * Primer ingreso del alumno: crea su ficha con el número de control de su correo.
     * La carrera se elige una sola vez; después solo el administrador la cambia.
     */
    public function completarPerfil(Request $request)
    {
        $usuario = $request->user();
        if (! $usuario->es(User::ALUMNO)) {
            return ApiResponse::error('Solo los alumnos completan su perfil académico', 403);
        }
        if ($usuario->estudiante_id) {
            return ApiResponse::error('Su perfil ya está completo', 409);
        }
        if (! preg_match(User::PATRON_ALUMNO, $usuario->email, $partes)) {
            return ApiResponse::error('Su correo no es un correo institucional de alumno', 422);
        }
        $datos = $request->validate([
            'nombre' => 'required|string|min:3|max:150',
            'carrera_id' => 'required|integer|exists:carreras,id',
            'semestre' => 'required|integer|between:1,14',
            'telefono' => 'nullable|string|max:20',
            'conocimientos' => 'nullable|string|max:2000',
            'intereses' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($usuario, $datos, $partes) {
            // Si el administrador ya había registrado al alumno, se usa su ficha y su carrera.
            $estudiante = Estudiante::firstOrCreate(['numero_control' => $partes[1]], $datos + ['correo' => $usuario->email]);
            if (! $estudiante->wasRecentlyCreated) {
                $estudiante->update(collect($datos)->only(['telefono', 'conocimientos', 'intereses'])->filter()->all());
            }
            $usuario->update(['name' => $estudiante->nombre, 'estudiante_id' => $estudiante->id]);
        });

        return ApiResponse::success('Perfil completo', 200, new UsuarioResource($usuario->refresh()->load(self::RELACIONES)));
    }

    /** El alumno actualiza los datos que usa el recomendador. La carrera no se cambia aquí. */
    public function perfil(Request $request)
    {
        $usuario = $request->user();
        if (! $usuario->estudiante) {
            return ApiResponse::error('Solo los alumnos tienen perfil académico', 403);
        }
        $datos = $request->validate([
            'telefono' => 'nullable|string|max:20',
            'semestre' => 'sometimes|integer|between:1,14',
            'conocimientos' => 'nullable|string|max:2000',
            'intereses' => 'nullable|string|max:2000',
        ]);
        $usuario->estudiante->update($datos);

        return ApiResponse::success('Perfil actualizado', 200, new UsuarioResource($usuario->load(self::RELACIONES)));
    }
}
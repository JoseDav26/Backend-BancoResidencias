<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

/**
 * Inicio de sesión con cuenta Microsoft (Outlook, Hotmail o Microsoft 365) para todos los roles
 * excepto el administrador. La API nunca ve la contraseña: la valida Microsoft.
 */
class MicrosoftController extends Controller
{
    /** La aplicación abre esta ruta; Microsoft muestra su pantalla de inicio de sesión. */
    public function redireccionar()
    {
        if (self::simulado()) {
            return view('microsoft-simulado');
        }

        return $this->proveedor()->scopes(['User.Read'])->redirect();
    }

    /** Microsoft regresa aquí. Se busca la cuenta y se devuelve un token a la aplicación. */
    public function callback(Request $request)
    {
        // Modo de desarrollo: el formulario del simulador envía el correo y el nombre.
        if (self::simulado()) {
            $datos = $request->validate([
                'email' => 'required|email|max:255',
                'nombre' => 'nullable|string|max:255',
            ]);
            $correo = mb_strtolower($datos['email']);

            // Sin identificador de Microsoft: la cuenta no queda ligada y después puede entrar con Microsoft real.
            return $this->entrar(null, $correo, $datos['nombre'] ?? null);
        }

        try {
                        $cuenta = $this->proveedor()->user();
        } catch (\Throwable $e) {
            Log::warning('Inicio de sesión con Microsoft fallido: '.$e->getMessage());

            return $this->volver(error: 'No se pudo iniciar sesión con Microsoft. Intenta de nuevo.');
        }

        return $this->entrar((string) $cuenta->getId(), mb_strtolower((string) $cuenta->getEmail()), $cuenta->getName());
    }

    /**
     * Simulador solo para desarrollo: MICROSOFT_SIMULADO=true y APP_ENV=local.
     * En cualquier otro ambiente se usa Microsoft de verdad.
     */
    public static function simulado(): bool
    {
        return (bool) config('app.microsoft_simulado') && app()->environment('local');
    }

    /** Mismas reglas para Microsoft real y simulado: busca o crea la cuenta y devuelve el token. */
    private function entrar(?string $microsoftId, string $correo, ?string $nombre)
    {
        if ($correo === '') {
            return $this->volver(error: 'Tu cuenta Microsoft no tiene un correo asociado.');
        }

        $usuario = ($microsoftId ? User::where('microsoft_id', $microsoftId)->first() : null)
            ?? User::where('email', $correo)->first();

        // Primer ingreso de un alumno: la cuenta se crea con su correo institucional.
        if (! $usuario && preg_match(User::PATRON_ALUMNO, $correo)) {
            $usuario = User::create(['name' => $nombre ?: $correo, 'email' => $correo, 'rol' => User::ALUMNO]);
        }

        if (! $usuario) {
            return $this->volver(error: 'Tu cuenta no está registrada en la plataforma. Docentes: acude a la Jefatura de tu carrera. Empresas: comunícate con Vinculación.');
        }
        if ($usuario->esAdmin()) {
            return $this->volver(error: 'El administrador entra con correo y contraseña.');
        }
        if (! $usuario->activo) {
            return $this->volver(error: 'Tu cuenta está desactivada. Acude con el administrador.');
        }
        if ($microsoftId && $usuario->microsoft_id && $usuario->microsoft_id !== $microsoftId) {
            return $this->volver(error: 'Este correo ya está ligado a otra cuenta Microsoft. Acude con el administrador.');
        }

        $usuario->forceFill([
            'microsoft_id' => $microsoftId ?? $usuario->microsoft_id,
            'email_verified_at' => $usuario->email_verified_at ?? now(),
        ])->save();

        return $this->volver(token: $usuario->createToken('microsoft')->plainTextToken);
    }
        /** Driver de Microsoft sin sesión (la API usa tokens, no cookies). */
    private function proveedor(): \Laravel\Socialite\Two\AbstractProvider
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('microsoft');

        return $driver->stateless();
    }
    /** Regresa a la aplicación con el token o el error en el fragmento (#), que no llega a los registros del servidor. */
    private function volver(?string $token = null, ?string $error = null)
    {
        $fragmento = http_build_query(array_filter(['token' => $token, 'error' => $error]));

        return redirect(config('app.frontend_url').'/auth/microsoft#'.$fragmento);
    }
}
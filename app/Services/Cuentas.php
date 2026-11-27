<?php

namespace App\Services;

use App\Models\User;

class Cuentas
{
    /**
     * Crea o actualiza la cuenta ligada a un docente u organismo.
     * La cuenta no tiene contraseña: la persona entra con su cuenta Microsoft de ese correo.
     *
     * @param  array  $vinculo  ['docente_id' => 3] o ['organismo_id' => 1]
     * @param  array|null  $carreras  Carrera del docente, en un arreglo de un elemento; null la deja igual.
     */
    public static function sincronizar(array $vinculo, string $nombre, string $correo, string $rol, ?array $carreras = null, bool $activo = true): User
    {
        $usuario = User::where($vinculo)->first() ?? new User($vinculo);
        $usuario->fill(['name' => $nombre, 'email' => mb_strtolower($correo), 'rol' => $rol, 'activo' => $activo]);
        if (! $usuario->email_verified_at) {
            $usuario->email_verified_at = now();
        }
        $usuario->save();

        if ($carreras !== null) {
            $usuario->carreras()->sync($carreras);
        }

        return $usuario;
    }
}
<?php

namespace App\Services;

use App\Models\Proyecto;
use App\Models\User;

class Permisos
{
    public static function esDueno(User $usuario, Proyecto $proyecto): bool
    {
        return $proyecto->creado_por !== null && $proyecto->creado_por == $usuario->id;
    }

    /** El jefe revisa un proyecto si solicita alumnos de alguna de sus carreras. */
    public static function esJefeDe(User $usuario, Proyecto $proyecto): bool
    {
        return $usuario->es(User::JEFE_CARRERA) && $proyecto->solicitaAlgunaDe($usuario->carreraIds());
    }

    /** Ver el detalle de un proyecto. */
    public static function puedeVer(User $usuario, Proyecto $proyecto): bool
    {
        $abiertoEnSuCarrera = $proyecto->estaAbierto() && $proyecto->solicitaAlgunaDe($usuario->carreraIds());

        return match (true) {
            $usuario->es(User::ADMIN, User::VINCULACION, User::DIVISION) => true,
            $usuario->es(User::JEFE_CARRERA) => self::esJefeDe($usuario, $proyecto),
            $usuario->es(User::DOCENTE) => self::esDueno($usuario, $proyecto) || $abiertoEnSuCarrera,
            $usuario->es(User::EMPRESA) => self::esDueno($usuario, $proyecto),
            default => $abiertoEnSuCarrera
                || $proyecto->postulaciones()->where('estudiante_id', $usuario->estudiante_id)->exists(),
        };
    }

    /** Corregir o eliminar la propuesta: solo su dueño y solo mientras está registrada. */
    public static function puedeEditar(User $usuario, Proyecto $proyecto): bool
    {
        return $proyecto->esEditable() && ($usuario->esAdmin() || self::esDueno($usuario, $proyecto));
    }

    /** Cambiar el estado del proyecto: depende del estado actual. */
    public static function puedeMover(User $usuario, Proyecto $proyecto): bool
    {
        if ($usuario->esAdmin()) {
            return true;
        }

        return match ($proyecto->estado) {
            Proyecto::REGISTRADO => self::esDueno($usuario, $proyecto),
            Proyecto::EN_REVISION_VINCULACION => $usuario->es(User::VINCULACION),
            Proyecto::EN_VALIDACION_DIVISION => $usuario->es(User::DIVISION),
            Proyecto::PUBLICADO, Proyecto::EN_REVISION_ACADEMICA, Proyecto::APROBADO, Proyecto::ASIGNADO
                => self::esJefeDe($usuario, $proyecto),
            default => false,
        };
    }
}
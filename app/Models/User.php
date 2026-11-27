<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    const ADMIN = 'admin';
    const ALUMNO = 'alumno';
    const DOCENTE = 'docente';
    const EMPRESA = 'empresa';
    const VINCULACION = 'vinculacion';
    const DIVISION = 'division';
    const JEFE_CARRERA = 'jefe_carrera';

    const ROLES = [
        self::ADMIN => 'Administrador',
        self::ALUMNO => 'Alumno',
        self::DOCENTE => 'Docente',
        self::EMPRESA => 'Empresa externa',
        self::VINCULACION => 'Gestión Tecnológica y Vinculación',
        self::DIVISION => 'División de Estudios Profesionales',
        self::JEFE_CARRERA => 'Jefe de carrera',
    ];

    /** Roles cuyas cuentas crea el Administrador desde el módulo de usuarios. */
    const ROLES_PERSONAL = [self::ADMIN, self::JEFE_CARRERA, self::VINCULACION, self::DIVISION];

    /** Dominio del correo institucional de los alumnos. */
    const DOMINIO_ALUMNOS = 'salinacruz.tecnm.mx';

    /** Expresión del correo institucional del alumno: L + número de control. */
    const PATRON_ALUMNO = '/^l(\d{8,10})@salinacruz\.tecnm\.mx$/i';

    protected $fillable = ['name', 'email', 'microsoft_id', 'password', 'rol', 'activo', 'estudiante_id', 'docente_id', 'organismo_id'];

    protected $hidden = ['password', 'remember_token', 'microsoft_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    public function organismo()
    {
        return $this->belongsTo(Organismo::class);
    }

    /** Carreras asignadas: las que tiene a cargo un jefe (una o varias) o la del docente (una). */
    public function carreras()
    {
        return $this->belongsToMany(Carrera::class);
    }

    /** Proyectos que el alumno guardó. */
    public function guardados()
    {
        return $this->belongsToMany(Proyecto::class, 'proyecto_guardado')->withPivot('created_at');
    }

    public function es(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ADMIN;
    }

    /**
     * Carreras con las que se filtra lo que ve el usuario.
     * El alumno tiene la de su ficha y el docente la que le asignó el administrador (una sola);
     * solo el jefe de carrera puede tener varias.
     */
    public function carreraIds(): array
    {
        if ($this->rol === self::ALUMNO) {
            return array_filter([$this->estudiante?->carrera_id]);
        }

        return $this->carreras()->pluck('carreras.id')->all();
    }

    /** El alumno debe completar su perfil académico antes de usar el banco. */
    public function perfilCompleto(): bool
    {
        return $this->rol !== self::ALUMNO || $this->estudiante_id !== null;
    }
}
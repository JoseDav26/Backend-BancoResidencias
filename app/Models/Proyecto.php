<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Proyecto extends Model
{
    const INTERNO = 'interno';
    const EXTERNO = 'externo';

    const REGISTRADO = 'registrado';
    const EN_REVISION_VINCULACION = 'en_revision_vinculacion';
    const EN_VALIDACION_DIVISION = 'en_validacion_division';
    const PUBLICADO = 'publicado';
    const EN_REVISION_ACADEMICA = 'en_revision_academica';
    const APROBADO = 'aprobado';
    const ASIGNADO = 'asignado';
    const CANALIZADO = 'canalizado';
    const RECHAZADO = 'rechazado';

    /** Nombre de cada estado para mostrarlo en pantalla y en los reportes. */
    const ESTADOS = [
        self::REGISTRADO => 'Registrado',
        self::EN_REVISION_VINCULACION => 'En revisión de Vinculación',
        self::EN_VALIDACION_DIVISION => 'En validación de División',
        self::PUBLICADO => 'Publicado',
        self::EN_REVISION_ACADEMICA => 'En revisión académica',
        self::APROBADO => 'Aprobado',
        self::ASIGNADO => 'Asignado',
        self::CANALIZADO => 'Canalizado a Vinculación',
        self::RECHAZADO => 'Rechazado',
    ];

    /** Estados en los que el proyecto está en el catálogo y acepta postulaciones. */
    const ABIERTOS = [self::PUBLICADO, self::EN_REVISION_ACADEMICA];

    /** Áreas del conocimiento del formato institucional de registro. */
    const AREAS = [
        'ciencias_naturales' => 'Ciencias naturales',
        'quimico_biologicas' => 'Ciencias químico-biológicas',
        'ciencias_tierra' => 'Ciencias de la tierra',
        'ingenieria_tecnologia' => 'Ingeniería y Tecnología',
        'agronomicas' => 'Ciencias agronómicas',
        'ciencias_mar' => 'Ciencias del mar',
        'economico_administrativas' => 'Ciencias económico-administrativas',
        'otra' => 'Otra',
    ];

    /** Modalidad en la que el residente trabajará. */
    const MODALIDADES = [
        'presencial' => 'Presencial',
        'virtual' => 'Virtual',
        'hibrida' => 'Híbrida',
    ];

    /** Tipo de proyecto del formato institucional. */
    const CLASIFICACIONES = [
        'basico' => 'Básico',
        'aplicado' => 'Aplicado',
        'desarrollo_tecnologico' => 'Desarrollo Tecnológico',
    ];

    protected $fillable = [
        'periodo', 'tipo', 'titulo', 'departamento_id', 'carrera_id', 'organismo_id',
        'docente_asesor_id', 'clasificacion', 'colaboradores', 'area_conocimiento', 'area_otra',
        'perfil_requerido', 'num_estudiantes', 'modalidad', 'ubicacion',
        'objetivo', 'planteamiento', 'justificacion', 'alcances', 'limitaciones',
        'actividades', 'resultados_esperados', 'observaciones',
    ];

    protected static function booted(): void
    {
        // Antes de guardar por primera vez: token del QR y estado inicial.
        static::creating(function (Proyecto $proyecto) {
            $proyecto->token_verificacion = (string) Str::uuid();
            if (empty($proyecto->estado)) {
                $proyecto->estado = self::REGISTRADO;
            }
        });
        // Después de guardar: el folio usa el id, que ya es único. Ejemplo: BPR-2027-1-0007.
        static::created(function (Proyecto $proyecto) {
            $proyecto->folio = sprintf('BPR-%s-%04d', $proyecto->periodo, $proyecto->id);
            $proyecto->saveQuietly();
            // La carrera principal siempre forma parte de las carreras solicitadas.
            if ($proyecto->carrera_id) {
                $proyecto->carreras()->syncWithoutDetaching([$proyecto->carrera_id]);
            }
        });
    }

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }

    /** Carrera principal: la primera que se eligió. Se usa en el formato PDF y en los reportes. */
    public function carrera()
    {
        return $this->belongsTo(Carrera::class);
    }

    /** Todas las carreras de las que el proyecto solicita alumnos. */
    public function carreras()
    {
        return $this->belongsToMany(Carrera::class);
    }

    /** Usuarios que guardaron el proyecto. */
    public function guardadoPor()
    {
        return $this->belongsToMany(User::class, 'proyecto_guardado')->withPivot('created_at');
    }

    public function organismo()
    {
        return $this->belongsTo(Organismo::class);
    }

    public function docenteAsesor()
    {
        return $this->belongsTo(Docente::class, 'docente_asesor_id');
    }

    public function postulaciones()
    {
        return $this->hasMany(Postulacion::class);
    }

    public function historial()
    {
        return $this->hasMany(HistorialProyecto::class)->orderBy('id');
    }

    public function documentos()
    {
        return $this->hasMany(Documento::class);
    }

    /** Estados a los que puede pasar el proyecto desde su estado actual. */
    public function transicionesPermitidas(): array
    {
        return match ($this->estado) {
            self::REGISTRADO => $this->tipo === self::INTERNO ? [self::PUBLICADO] : [self::EN_REVISION_VINCULACION],
            self::EN_REVISION_VINCULACION => [self::EN_VALIDACION_DIVISION, self::REGISTRADO, self::RECHAZADO],
            self::EN_VALIDACION_DIVISION => [self::PUBLICADO, self::REGISTRADO, self::RECHAZADO],
            self::PUBLICADO => [self::EN_REVISION_ACADEMICA, self::RECHAZADO],
            self::EN_REVISION_ACADEMICA => [self::APROBADO, self::PUBLICADO, self::RECHAZADO],
            self::ASIGNADO => [self::CANALIZADO],
            default => [],
        };
    }

    public function estaAbierto(): bool
    {
        return in_array($this->estado, self::ABIERTOS, true);
    }

    /** Solo se edita o elimina mientras el autor puede corregirlo. */
    public function esEditable(): bool
    {
        return $this->estado === self::REGISTRADO;
    }

    public function getPlazasOcupadasAttribute(): int
    {
        // aceptadas_count existe cuando la consulta usa withCount; si no, se cuenta aquí.
        return $this->aceptadas_count
            ?? $this->postulaciones()->where('estado', Postulacion::ACEPTADA)->count();
    }

    public function getPlazasDisponiblesAttribute(): int
    {
        return max(0, $this->num_estudiantes - $this->plazas_ocupadas);
    }

    /** Nombre del área para mostrar: el de la lista o el que se especificó en «Otra». */
    public function getAreaNombreAttribute(): string
    {
        return $this->area_conocimiento === 'otra' && $this->area_otra
            ? $this->area_otra
            : (self::AREAS[$this->area_conocimiento] ?? $this->area_conocimiento);
    }

    /** Nombres de todas las carreras solicitadas, separados por coma. */
    public function getCarrerasNombresAttribute(): string
    {
        return $this->carreras->pluck('nombre')->implode(', ');
    }

    /** ¿El proyecto solicita alumnos de alguna de estas carreras? */
    public function solicitaAlgunaDe(array $carreraIds): bool
    {
        return $this->carreras()->whereIn('carreras.id', $carreraIds)->exists();
    }

    /** Correo de quien registró la propuesta: el docente (interno) o el organismo (externo). */
    public function correoResponsable(): ?string
    {
        return $this->tipo === self::EXTERNO ? $this->organismo?->correo : $this->docenteAsesor?->correo;
    }

    public function registrarHistorial(?string $anterior, string $nuevo, string $responsable, ?string $observaciones = null, ?string $fechaReunion = null): void
    {
        $this->historial()->create([
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'responsable' => $responsable,
            'observaciones' => $observaciones,
            'fecha_reunion' => $fechaReunion,
        ]);
    }

    /** Cuenta las postulaciones aceptadas en la misma consulta, para calcular plazas sin consultas extra. */
    public function scopeConPlazas(Builder $consulta): Builder
    {
        return $consulta->withCount([
            'postulaciones',
            'postulaciones as aceptadas_count' => fn ($q) => $q->where('estado', Postulacion::ACEPTADA),
        ]);
    }

    /** Filtros del catálogo: texto, periodo, estado, tipo, departamento, carrera, organismo, área y perfil. */
    public function scopeFiltrar(Builder $consulta, array $f): Builder
    {
        return $consulta
            ->when($f['q'] ?? null, fn ($c, $texto) => $c->where(fn ($w) => $w
                ->where('titulo', 'like', "%{$texto}%")
                ->orWhere('folio', 'like', "%{$texto}%")
                ->orWhere('objetivo', 'like', "%{$texto}%")))
            ->when($f['periodo'] ?? null, fn ($c, $v) => $c->where('periodo', $v))
            ->when($f['estado'] ?? null, fn ($c, $v) => $c->where('estado', $v))
            ->when($f['tipo'] ?? null, fn ($c, $v) => $c->where('tipo', $v))
            ->when($f['departamento_id'] ?? null, fn ($c, $v) => $c->where('departamento_id', $v))
            ->when($f['carrera_id'] ?? null, fn ($c, $v) => $c->deCarreras([$v]))
            ->when($f['organismo_id'] ?? null, fn ($c, $v) => $c->where('organismo_id', $v))
            ->when($f['area'] ?? null, fn ($c, $v) => $c->where('area_conocimiento', $v))
            ->when($f['modalidad'] ?? null, fn ($c, $v) => $c->where('modalidad', $v))
            ->when($f['perfil'] ?? null, fn ($c, $v) => $c->where('perfil_requerido', 'like', "%{$v}%"))
            ->when(! empty($f['disponibles']), fn ($c) => $c->whereIn('estado', self::ABIERTOS));
    }

    /** Agrega el campo «guardado»: si este usuario guardó el proyecto. */
    public function scopeConGuardado(Builder $consulta, User $usuario): Builder
    {
        return $consulta->withExists(['guardadoPor as guardado' => fn ($q) => $q->where('users.id', $usuario->id)]);
    }

    /** Proyectos que solicitan alumnos de alguna de estas carreras. */
    public function scopeDeCarreras(Builder $consulta, array $carreraIds): Builder
    {
        return $consulta->whereHas('carreras', fn ($c) => $c->whereIn('carreras.id', $carreraIds));
    }

    /**
     * Lo que cada rol puede ver en los listados. Este filtro lo aplica siempre el servidor:
     * la aplicación no puede quitarlo.
     */
    public function scopeVisiblePara(Builder $consulta, User $usuario): Builder
    {
        return match (true) {
            $usuario->es(User::ADMIN, User::VINCULACION, User::DIVISION) => $consulta,
            // Jefatura: todos los proyectos de sus carreras, en cualquier estado.
            $usuario->es(User::JEFE_CARRERA) => $consulta->deCarreras($usuario->carreraIds()),
            // Docente: sus propuestas y, en el banco, los proyectos abiertos de su carrera.
            $usuario->es(User::DOCENTE) => $consulta->where(fn ($w) => $w
                ->where('creado_por', $usuario->id)
                ->orWhere(fn ($banco) => $banco->whereIn('estado', self::ABIERTOS)->deCarreras($usuario->carreraIds()))),
            // Empresa: solo sus propuestas.
            $usuario->es(User::EMPRESA) => $consulta->where('creado_por', $usuario->id),
            // Alumno: solo los proyectos abiertos de su carrera.
            default => $consulta->whereIn('estado', self::ABIERTOS)->deCarreras($usuario->carreraIds()),
        };
    }
}

<?php

namespace App\Services;

use App\Models\Estudiante;
use App\Models\Notificacion;
use App\Models\Postulacion;
use App\Models\Proyecto;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class Notificador
{
    public static function enviar(?string $correo, string $titulo, string $mensaje): void
    {
        if (! $correo) {
            return;
        }
        Notificacion::create(['correo' => $correo, 'titulo' => $titulo, 'mensaje' => $mensaje]);
        try {
            Mail::raw($mensaje, fn ($correoSaliente) => $correoSaliente->to($correo)->subject($titulo));
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el correo', ['correo' => $correo, 'error' => $e->getMessage()]);
        }
    }

    public static function propuestaRegistrada(Proyecto $proyecto): void
    {
        self::enviar($proyecto->correoResponsable(), "Propuesta registrada {$proyecto->folio}",
            "Tu propuesta «{$proyecto->titulo}» quedó registrada con el folio {$proyecto->folio}.");
    }

    public static function cambioDeEstado(Proyecto $proyecto, string $anterior, ?string $observaciones): void
    {
        $estado = Proyecto::ESTADOS[$proyecto->estado];
        $mensaje = "Tu propuesta {$proyecto->folio} «{$proyecto->titulo}» cambió a: {$estado}."
            .($observaciones ? "\nObservaciones: {$observaciones}" : '');
        self::enviar($proyecto->correoResponsable(), "Proyecto {$proyecto->folio}: {$estado}", $mensaje);

        // Nueva oportunidad: solo la primera vez que se publica, no al regresar de revisión.
        if ($proyecto->estado === Proyecto::PUBLICADO && $anterior !== Proyecto::EN_REVISION_ACADEMICA) {
            foreach (Estudiante::where('carrera_id', $proyecto->carrera_id)->pluck('correo') as $correo) {
                self::enviar($correo, 'Nueva oportunidad de residencia',
                    "Se publicó el proyecto {$proyecto->folio} «{$proyecto->titulo}». Consulta el banco de proyectos para postularte.");
            }
        }

        if ($proyecto->estado === Proyecto::RECHAZADO) {
            foreach ($proyecto->postulaciones()->with('estudiante')->get() as $postulacion) {
                self::enviar($postulacion->estudiante->correo, 'Proyecto no aprobado',
                    "El proyecto {$proyecto->folio} «{$proyecto->titulo}» no fue aprobado. Te invitamos a revisar otras opciones.");
            }
        }

        if ($proyecto->estado === Proyecto::CANALIZADO) {
            self::enviar(config('app.correo_vinculacion'), "Proyecto canalizado {$proyecto->folio}",
                "La jefatura canalizó el proyecto {$proyecto->folio} «{$proyecto->titulo}» para su trámite en Gestión Tecnológica y Vinculación.");
        }
    }

    public static function postulacionRecibida(Postulacion $postulacion): void
    {
        $proyecto = $postulacion->proyecto;
        self::enviar($postulacion->estudiante->correo, 'Postulación registrada',
            "Tu postulación al proyecto {$proyecto->folio} «{$proyecto->titulo}» está en revisión.");
        self::enviar($proyecto->correoResponsable(), 'Nueva postulación',
            "{$postulacion->estudiante->nombre} se postuló al proyecto {$proyecto->folio}.");
    }

    public static function resultadoDePostulacion(Postulacion $postulacion): void
    {
        $proyecto = $postulacion->proyecto;
        $mensaje = $postulacion->estado === Postulacion::ACEPTADA
            ? "Fuiste asignado al proyecto {$proyecto->folio} «{$proyecto->titulo}». Tu asesor es {$proyecto->docenteAsesor?->nombre}."
            : "No fuiste seleccionado para el proyecto {$proyecto->folio}. Puedes postularte a otros proyectos disponibles.";
        self::enviar($postulacion->estudiante->correo, 'Resultado de tu postulación', $mensaje);
    }
}
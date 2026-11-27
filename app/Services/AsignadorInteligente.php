<?php

namespace App\Services;

use App\Models\Postulacion;
use App\Models\Proyecto;
use App\Models\User;

/**
 * Propone a la vez la asignación de residentes de varios proyectos.
 * Busca la mayor afinidad total con tres reglas: cada estudiante queda en un solo proyecto,
 * ningún proyecto recibe más estudiantes de los que pidió y no se propone a quien ya está asignado.
 * Es solo una propuesta: el jefe de carrera la formaliza con POST /proyecto/{id}/asignacion.
 */
class AsignadorInteligente
{
    /** Estados en los que un proyecto ya recibe o revisa postulaciones. */
    const ESTADOS = [Proyecto::PUBLICADO, Proyecto::EN_REVISION_ACADEMICA, Proyecto::APROBADO];

    public static function proponer(User $usuario, ?string $periodo = null): array
    {
        $proyectos = Proyecto::with(['carrera', 'postulaciones.estudiante.carrera'])
            ->conPlazas()
            ->visiblePara($usuario)
            ->whereIn('estado', self::ESTADOS)
            ->when($periodo, fn ($c) => $c->where('periodo', $periodo))
            ->get();

        // Disponibilidad: quien ya tiene un proyecto aceptado no entra en la propuesta.
        $yaAsignados = Postulacion::where('estado', Postulacion::ACEPTADA)->pluck('estudiante_id')->flip();

        $candidatos = [];
        foreach ($proyectos as $proyecto) {
            foreach ($proyecto->postulaciones as $postulacion) {
                if ($postulacion->estado !== Postulacion::EN_REVISION || isset($yaAsignados[$postulacion->estudiante_id])) {
                    continue;
                }
                $evaluacion = Recomendador::evaluar($postulacion->estudiante, $proyecto);
                $candidatos[] = [
                    'proyecto_id' => $proyecto->id,
                    'postulacion' => $postulacion,
                    'afinidad' => $evaluacion['afinidad'],
                    'razones' => $evaluacion['razones'],
                ];
            }
        }

        // Primero la mayor afinidad; a igual afinidad, el estudiante con menos opciones,
        // para que quien se postuló a un solo proyecto no se quede sin lugar.
        $opciones = collect($candidatos)->countBy(fn ($c) => $c['postulacion']->estudiante_id)->all();
        usort($candidatos, fn ($a, $b) => [$b['afinidad'], $opciones[$a['postulacion']->estudiante_id], $a['postulacion']->id]
            <=> [$a['afinidad'], $opciones[$b['postulacion']->estudiante_id], $b['postulacion']->id]);

        $plazas = $proyectos->mapWithKeys(fn ($p) => [$p->id => $p->plazas_disponibles])->all();
        $colocados = [];
        $propuestos = [];
        foreach ($candidatos as $c) {
            $estudianteId = $c['postulacion']->estudiante_id;
            if (isset($colocados[$estudianteId]) || $plazas[$c['proyecto_id']] <= 0) {
                continue;
            }
            $colocados[$estudianteId] = true;
            $plazas[$c['proyecto_id']]--;
            $propuestos[$c['proyecto_id']][] = [
                'postulacion_id' => $c['postulacion']->id,
                'estudiante_id' => $estudianteId,
                'estudiante' => $c['postulacion']->estudiante->nombre,
                'carrera' => $c['postulacion']->estudiante->carrera?->nombre,
                'afinidad' => $c['afinidad'],
                'razones' => $c['razones'],
            ];
        }

        $sinLugar = collect($candidatos)
            ->reject(fn ($c) => isset($colocados[$c['postulacion']->estudiante_id]))
            ->unique(fn ($c) => $c['postulacion']->estudiante_id)
            ->map(fn ($c) => [
                'estudiante_id' => $c['postulacion']->estudiante_id,
                'estudiante' => $c['postulacion']->estudiante->nombre,
                'motivo' => 'Los proyectos a los que se postuló ya se cubrieron con perfiles más afines.',
            ])->values();

        $resultado = $proyectos->map(fn (Proyecto $p) => [
            'proyecto_id' => $p->id,
            'folio' => $p->folio,
            'titulo' => $p->titulo,
            'estado' => $p->estado,
            'carrera' => $p->carrera?->nombre,
            'plazas_disponibles' => $p->plazas_disponibles,
            'propuestos' => $propuestos[$p->id] ?? [],
            'plazas_sin_cubrir' => $plazas[$p->id],
            // Solo los proyectos aprobados en academia pueden formalizar la asignación.
            'listo_para_formalizar' => $p->estado === Proyecto::APROBADO && ! empty($propuestos[$p->id]),
        ])->values();

        $afinidades = collect($propuestos)->flatten(1)->pluck('afinidad');

        return [
            'resumen' => [
                'proyectos' => $proyectos->count(),
                'estudiantes_propuestos' => count($colocados),
                'estudiantes_sin_lugar' => $sinLugar->count(),
                'afinidad_promedio' => $afinidades->isEmpty() ? 0 : round($afinidades->avg()),
            ],
            'proyectos' => $resultado,
            'sin_lugar' => $sinLugar,
        ];
    }
}
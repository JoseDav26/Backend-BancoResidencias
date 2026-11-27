<?php

namespace App\Services;

use App\Models\Carrera;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Análisis de tendencias del banco de proyectos: qué áreas, carreras y perfiles piden
 * las empresas y los departamentos, cuántos estudiantes tienen esos conocimientos,
 * y una estimación para el siguiente periodo.
 */
class Tendencias
{
    public static function calcular(User $usuario): array
    {
        $proyectos = Proyecto::query()->visiblePara($usuario)
            ->get(['id', 'periodo', 'tipo', 'area_conocimiento', 'carrera_id', 'organismo_id', 'perfil_requerido', 'num_estudiantes']);
        $periodos = $proyectos->pluck('periodo')->unique()->sort()->values();

        $serie = $periodos->map(function ($periodo) use ($proyectos) {
            $delPeriodo = $proyectos->where('periodo', $periodo);

            return [
                'periodo' => $periodo,
                'proyectos' => $delPeriodo->count(),
                'plazas' => $delPeriodo->sum('num_estudiantes'),
                'externos' => $delPeriodo->where('tipo', Proyecto::EXTERNO)->count(),
                'organismos' => $delPeriodo->pluck('organismo_id')->filter()->unique()->count(),
            ];
        });

        $areas = collect(Proyecto::AREAS)
            ->map(fn ($nombre, $clave) => ['clave' => $clave, 'nombre' => $nombre]
                + self::porPeriodo($proyectos->where('area_conocimiento', $clave), $periodos))
            ->filter(fn ($a) => $a['total'] > 0)->sortByDesc('proyeccion')->values();

        $carreras = Carrera::whereIn('id', $proyectos->pluck('carrera_id')->unique())->get()
            ->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre]
                + self::porPeriodo($proyectos->where('carrera_id', $c->id), $periodos))
            ->sortByDesc('proyeccion')->values();

        return [
            'periodos' => $periodos,
            'siguiente_periodo' => self::siguientePeriodo($periodos->last()),
            'serie' => $serie,
            'proyeccion' => [
                'proyectos' => self::proyectar($serie->pluck('proyectos')->all()),
                'plazas' => self::proyectar($serie->pluck('plazas')->all()),
            ],
            'areas' => $areas,
            'carreras' => $carreras,
            'perfiles' => self::perfiles($usuario, $proyectos),
            'nota' => 'La proyección sigue la tendencia de los periodos registrados. Con pocos periodos es solo orientativa.',
        ];
    }

    /** Conteo por periodo, total y estimación del siguiente periodo. */
    private static function porPeriodo(Collection $proyectos, Collection $periodos): array
    {
        $valores = $periodos->map(fn ($p) => $proyectos->where('periodo', $p)->count())->all();
        $proyeccion = self::proyectar($valores);

        return [
            'por_periodo' => array_combine($periodos->all(), $valores) ?: [],
            'total' => array_sum($valores),
            'proyeccion' => $proyeccion['valor'],
            'tendencia' => $proyeccion['tendencia'],
        ];
    }

    /**
     * Demanda contra oferta de conocimientos: cuántos proyectos piden cada palabra clave
     * del perfil requerido y cuántos estudiantes la tienen en sus conocimientos.
     */
    private static function perfiles(User $usuario, Collection $proyectos): array
    {
        $demanda = $proyectos
            ->flatMap(fn ($p) => Recomendador::palabras($p->perfil_requerido))
            ->countBy()->sortDesc()->take(15);

        $estudiantes = Estudiante::query()
            ->when($usuario->es(User::JEFE_CARRERA), fn ($c) => $c->whereIn('carrera_id', $usuario->carreraIds()))
            ->get(['conocimientos', 'intereses'])
            ->map(fn ($e) => Recomendador::palabras($e->conocimientos.' '.$e->intereses));

        return $demanda->map(function ($pedidos, $palabra) use ($estudiantes) {
            $conEse = $estudiantes->filter(fn ($palabras) => in_array($palabra, $palabras, true))->count();

            return [
                'conocimiento' => $palabra,
                'proyectos_que_lo_piden' => $pedidos,
                'estudiantes_que_lo_tienen' => $conEse,
                // Área de oportunidad: más proyectos lo piden que estudiantes lo declaran.
                'area_de_oportunidad' => $conEse < $pedidos,
            ];
        })->values()->all();
    }

    /** Recta de mínimos cuadrados sobre la serie y su valor en el siguiente periodo. */
    public static function proyectar(array $y): array
    {
        $n = count($y);
        if ($n === 0) {
            return ['valor' => 0, 'tendencia' => 'sin datos'];
        }
        if ($n === 1) {
            return ['valor' => (int) $y[0], 'tendencia' => 'estable'];
        }
        $mx = ($n - 1) / 2;
        $my = array_sum($y) / $n;
        $num = 0;
        $den = 0;
        foreach (array_values($y) as $x => $valor) {
            $num += ($x - $mx) * ($valor - $my);
            $den += ($x - $mx) ** 2;
        }
        $pendiente = $num / $den;
        $valor = max(0, (int) round($my + $pendiente * ($n - $mx)));
        $tendencia = $pendiente > 0.1 ? 'sube' : ($pendiente < -0.1 ? 'baja' : 'estable');

        return ['valor' => $valor, 'tendencia' => $tendencia];
    }

    /** 2027-1 → 2027-2; 2026-2 → 2027-1. */
    public static function siguientePeriodo(?string $periodo): ?string
    {
        if (! $periodo || ! preg_match('/^(\d{4})-([12])$/', $periodo, $m)) {
            return null;
        }

        return $m[2] === '1' ? "{$m[1]}-2" : ((int) $m[1] + 1).'-1';
    }
}
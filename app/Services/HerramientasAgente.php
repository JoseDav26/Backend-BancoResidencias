<?php

namespace App\Services;

use App\Models\Carrera;
use App\Models\Proyecto;
use App\Models\User;
use stdClass;

class HerramientasAgente
{
    /** Herramientas que recibe el modelo, según el rol del usuario. */
    public static function definiciones(User $usuario): array
    {
        $sinParametros = ['type' => 'object', 'properties' => new stdClass()];
        $porFolio = [
            'type' => 'object',
            'properties' => ['folio' => ['type' => 'string', 'description' => 'Folio del proyecto, por ejemplo BPR-2027-1-0001']],
            'required' => ['folio'],
        ];

        $herramientas = [
            [
                'name' => 'buscar_proyectos',
                'description' => 'Busca proyectos del banco que el usuario puede ver, por texto, carrera o área del conocimiento. '
                    .'Úsala para cualquier pregunta sobre qué proyectos hay. Devuelve hasta 10 proyectos.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'texto' => ['type' => 'string', 'description' => 'Palabras a buscar en el título, el folio o el objetivo'],
                        'carrera' => ['type' => 'string', 'description' => 'Clave de la carrera: ITIC, IMEC, IELC, IQUI, IACU o IGEM'],
                        'area' => ['type' => 'string', 'enum' => array_keys(Proyecto::AREAS)],
                        'solo_disponibles' => ['type' => 'boolean', 'description' => 'true para solo los que aceptan postulaciones'],
                    ],
                ],
            ],
            [
                'name' => 'ver_proyecto',
                'description' => 'Devuelve el detalle de un proyecto: objetivo, perfil, alcances, plazas y estado.',
                'input_schema' => $porFolio,
            ],
        ];

        if ($usuario->es(User::ALUMNO)) {
            $herramientas[] = [
                'name' => 'mis_recomendaciones',
                'description' => 'Los 5 proyectos abiertos más afines al perfil del alumno, con su afinidad y razones.',
                'input_schema' => $sinParametros,
            ];
            $herramientas[] = [
                'name' => 'mis_postulaciones',
                'description' => 'Las postulaciones del alumno y el estado de cada una.',
                'input_schema' => $sinParametros,
            ];
        }
        if ($usuario->esAdmin() || $usuario->es(User::DOCENTE, User::EMPRESA)) {
            $herramientas[] = [
                'name' => 'revisar_propuesta',
                'description' => 'Revisa una propuesta del usuario contra las reglas del formato institucional: campos faltantes y sugerencias.',
                'input_schema' => $porFolio,
            ];
        }
        if ($usuario->esAdmin() || $usuario->es(User::JEFE_CARRERA, User::VINCULACION, User::DIVISION)) {
            $herramientas[] = [
                'name' => 'pendientes_de_revision',
                'description' => 'Los proyectos que el usuario puede revisar o mover de estado en este momento.',
                'input_schema' => $sinParametros,
            ];
            $herramientas[] = [
                'name' => 'resumen_por_estado',
                'description' => 'Cuántos proyectos hay en cada estado, opcionalmente de un periodo.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['periodo' => ['type' => 'string', 'description' => 'Periodo AAAA-1 o AAAA-2']],
                ],
            ];
        }

        return $herramientas;
    }

    /** Ejecuta una herramienta pedida por el modelo y devuelve datos simples (se envían como JSON). */
    public static function ejecutar(User $usuario, string $nombre, array $entrada): array
    {
        if (! in_array($nombre, array_column(self::definiciones($usuario), 'name'), true)) {
            return ['error' => 'Herramienta no permitida para este rol'];
        }

        return match ($nombre) {
            'buscar_proyectos' => self::buscar($usuario, $entrada),
            'ver_proyecto' => self::ver($usuario, (string) ($entrada['folio'] ?? '')),
            'mis_recomendaciones' => self::recomendaciones($usuario),
            'mis_postulaciones' => self::postulaciones($usuario),
            'revisar_propuesta' => self::revisar($usuario, (string) ($entrada['folio'] ?? '')),
            'pendientes_de_revision' => self::pendientes($usuario),
            'resumen_por_estado' => self::resumen($usuario, $entrada['periodo'] ?? null),
        };
    }

    private static function buscar(User $usuario, array $e): array
    {
        $carreraId = isset($e['carrera']) ? Carrera::where('clave', $e['carrera'])->value('id') : null;
        $proyectos = Proyecto::with('carreras')
            ->conPlazas()
            ->visiblePara($usuario)
            ->filtrar([
                'q' => $e['texto'] ?? null,
                'carrera_id' => $carreraId,
                'area' => $e['area'] ?? null,
                'disponibles' => ! empty($e['solo_disponibles']),
            ])
            ->latest('id')
            ->limit(10)
            ->get();

        return ['total' => $proyectos->count(), 'proyectos' => $proyectos->map(fn (Proyecto $p) => self::ficha($p))->all()];
    }

    private static function ver(User $usuario, string $folio): array
    {
        $p = Proyecto::with(['carreras', 'departamento', 'organismo', 'docenteAsesor'])->conPlazas()->where('folio', $folio)->first();
        if (! $p || ! Permisos::puedeVer($usuario, $p)) {
            return ['error' => "No existe un proyecto con el folio {$folio} o el usuario no puede verlo"];
        }

        return self::ficha($p) + [
            'periodo' => $p->periodo,
            'departamento' => $p->departamento->nombre,
            'organismo' => $p->organismo?->nombre,
            'asesor' => $p->docenteAsesor?->nombre,
            'tipo_de_proyecto' => Proyecto::CLASIFICACIONES[$p->clasificacion] ?? $p->clasificacion,
            'area' => $p->area_nombre,
            'perfil_requerido' => $p->perfil_requerido,
            'objetivo' => $p->objetivo,
            'alcances' => $p->alcances,
            'limitaciones' => $p->limitaciones,
        ];
    }

    private static function recomendaciones(User $usuario): array
    {
        if (! $usuario->estudiante) {
            return ['error' => 'El usuario no tiene perfil de alumno'];
        }

        return collect(Recomendador::recomendar($usuario->estudiante->load('carrera'), 5))
            ->map(fn ($r) => self::ficha($r['proyecto']) + ['afinidad' => $r['afinidad'], 'nivel' => $r['nivel'], 'razones' => $r['razones']])
            ->all();
    }

    private static function postulaciones(User $usuario): array
    {
        if (! $usuario->estudiante) {
            return ['error' => 'El usuario no tiene perfil de alumno'];
        }

        return $usuario->estudiante->postulaciones()->with('proyecto')->get()
            ->map(fn ($post) => [
                'folio' => $post->proyecto->folio,
                'titulo' => $post->proyecto->titulo,
                'estado_postulacion' => match ($post->estado) {
                    'aceptada' => 'Aceptada',
                    'rechazada' => 'No seleccionada',
                    default => 'En revisión',
                },
                'estado_proyecto' => Proyecto::ESTADOS[$post->proyecto->estado],
                'observaciones' => $post->observaciones,
            ])->all();
    }

    private static function revisar(User $usuario, string $folio): array
    {
        $p = Proyecto::where('folio', $folio)->first();
        if (! $p || ! Permisos::puedeVer($usuario, $p)) {
            return ['error' => "No existe una propuesta suya con el folio {$folio}"];
        }

        return ['folio' => $p->folio, 'estado' => Proyecto::ESTADOS[$p->estado]] + AsistenteRedaccion::revisar($p->toArray());
    }

    private static function pendientes(User $usuario): array
    {
        return Proyecto::with('carreras')
            ->conPlazas()
            ->visiblePara($usuario)
            ->whereNotIn('estado', [Proyecto::REGISTRADO, Proyecto::CANALIZADO, Proyecto::RECHAZADO])
            ->orderBy('updated_at')
            ->get()
            ->filter(fn (Proyecto $p) => Permisos::puedeMover($usuario, $p))
            ->take(15)
            ->map(fn (Proyecto $p) => self::ficha($p) + ['postulaciones' => $p->postulaciones_count])
            ->values()
            ->all();
    }

    private static function resumen(User $usuario, ?string $periodo): array
    {
        $totales = Proyecto::query()
            ->visiblePara($usuario)
            ->when($periodo, fn ($c) => $c->where('periodo', $periodo))
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return collect(Proyecto::ESTADOS)->map(fn ($nombre, $clave) => (int) ($totales[$clave] ?? 0))->all();
    }

    /** Datos básicos de un proyecto para el modelo. */
    private static function ficha(Proyecto $p): array
    {
        return [
            'folio' => $p->folio,
            'titulo' => $p->titulo,
            'carreras' => $p->carreras->pluck('nombre')->implode(', '),
            'tipo' => $p->tipo,
            'estado' => Proyecto::ESTADOS[$p->estado],
            'plazas_libres' => $p->plazas_disponibles,
        ];
    }
}
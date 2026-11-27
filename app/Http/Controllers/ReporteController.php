<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\Postulacion;
use App\Models\Proyecto;
use App\Services\GeneradorPdf;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function indicadores(Request $request)
    {
        return ApiResponse::success('Indicadores', 200, $this->calcular($request));
    }

    public function excel(Request $request)
    {
        $proyectos = $this->listado($request);
        $nombre = 'reporte-proyectos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($proyectos) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // marca UTF-8 para que Excel muestre acentos
            fputcsv($salida, ['Folio', 'Periodo', 'Tipo', 'Título', 'Departamento', 'Carrera', 'Organismo',
                'Docente asesor', 'Estado', 'Estudiantes solicitados', 'Plazas ocupadas', 'Postulaciones'], ',', '"', '');
            foreach ($proyectos as $p) {
                fputcsv($salida, [
                    $p->folio, $p->periodo, $p->tipo, $p->titulo, $p->departamento->nombre, $p->carrera->nombre,
                    $p->organismo?->nombre, $p->docenteAsesor?->nombre, Proyecto::ESTADOS[$p->estado],
                    $p->num_estudiantes, $p->plazas_ocupadas, $p->postulaciones_count,
                ], ',', '"', '');
            }
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        $pdf = GeneradorPdf::desdeVista('pdf.reporte', [
            'indicadores' => $this->calcular($request),
            'proyectos' => $this->listado($request),
            'filtros' => $request->only(['periodo', 'departamento_id', 'tipo']),
        ], 'landscape');

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte-proyectos.pdf"',
        ]);
    }

    private function ids(Request $request)
    {
        return Proyecto::query()
            ->visiblePara($request->user())
            ->filtrar($request->only(['periodo', 'departamento_id', 'tipo']))
            ->pluck('id');
    }

    private function listado(Request $request)
    {
        return Proyecto::with(['departamento', 'carrera', 'organismo', 'docenteAsesor'])
            ->conPlazas()
            ->whereIn('id', $this->ids($request))
            ->orderBy('folio')
            ->get();
    }

    private function calcular(Request $request): array
    {
        $ids = $this->ids($request);
        $proyectos = fn () => Proyecto::whereIn('proyectos.id', $ids);
        $postulaciones = fn () => Postulacion::whereIn('proyecto_id', $ids);
        $porEstado = $proyectos()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');
        $agrupar = fn (string $tabla, string $llave) => $proyectos()
            ->join($tabla, "{$tabla}.id", '=', "proyectos.{$llave}")
            ->selectRaw("{$tabla}.nombre as nombre, count(*) as total")
            ->groupBy("{$tabla}.nombre")
            ->orderByDesc('total')
            ->get();

        return [
            'total_proyectos' => $ids->count(),
            'por_estado' => collect(Proyecto::ESTADOS)
                ->map(fn ($nombre, $clave) => ['clave' => $clave, 'nombre' => $nombre, 'total' => (int) ($porEstado[$clave] ?? 0)])
                ->values(),
            'por_tipo' => $proyectos()->selectRaw('tipo as nombre, count(*) as total')->groupBy('tipo')->get(),
            'por_departamento' => $agrupar('departamentos', 'departamento_id'),
            'por_carrera' => $agrupar('carreras', 'carrera_id'),
            'por_organismo' => $agrupar('organismos', 'organismo_id'),
            'proyectos_disponibles' => $proyectos()->whereIn('estado', Proyecto::ABIERTOS)->count(),
            'plazas_ofertadas' => (int) $proyectos()->sum('num_estudiantes'),
            'plazas_ocupadas' => $postulaciones()->where('estado', Postulacion::ACEPTADA)->count(),
            'total_postulaciones' => $postulaciones()->count(),
            'estudiantes_postulados' => $postulaciones()->distinct()->count('estudiante_id'),
            'estudiantes_asignados' => $postulaciones()->where('estado', Postulacion::ACEPTADA)->distinct()->count('estudiante_id'),
            'docentes_participantes' => $proyectos()->whereNotNull('docente_asesor_id')->distinct()->count('docente_asesor_id'),
            'organismos_participantes' => $proyectos()->whereNotNull('organismo_id')->distinct()->count('organismo_id'),
        ];
    }
}
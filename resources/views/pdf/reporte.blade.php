<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte del banco de proyectos</title>
<style>
    @page { margin: 1.5cm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #1b2333; }
    h1 { font-size: 13pt; margin: 0; }
    .subtitulo { color: #555; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    .kpi td { border: 1px solid #b8c0cc; text-align: center; padding: 6px; }
    .kpi .valor { font-size: 14pt; font-weight: bold; color: #1b396a; }
    .tabla th, .tabla td { border: 1px solid #b8c0cc; padding: 4px 5px; }
    .tabla th { background: #1b396a; color: #fff; }
    h2 { font-size: 10pt; margin: 14px 0 6px; }
</style>
</head>
<body>
    <h1>Instituto Tecnológico de Salina Cruz · Banco de Proyectos de Residencia Profesional</h1>
    <div class="subtitulo">
        Reporte generado el {{ now()->format('d/m/Y H:i') }}
        @if (!empty($filtros['periodo'])) · Periodo {{ $filtros['periodo'] }} @endif
        @if (!empty($filtros['tipo'])) · Proyectos {{ $filtros['tipo'] }}s @endif
    </div>

    <table class="kpi">
        <tr>
            <td><div class="valor">{{ $indicadores['total_proyectos'] }}</div>Proyectos registrados</td>
            <td><div class="valor">{{ $indicadores['proyectos_disponibles'] }}</div>Disponibles</td>
            <td><div class="valor">{{ $indicadores['total_postulaciones'] }}</div>Postulaciones</td>
            <td><div class="valor">{{ $indicadores['estudiantes_asignados'] }}</div>Estudiantes asignados</td>
            <td><div class="valor">{{ $indicadores['plazas_ocupadas'] }} / {{ $indicadores['plazas_ofertadas'] }}</div>Plazas ocupadas</td>
            <td><div class="valor">{{ $indicadores['docentes_participantes'] }}</div>Docentes</td>
            <td><div class="valor">{{ $indicadores['organismos_participantes'] }}</div>Organismos</td>
        </tr>
    </table>

    <h2>Proyectos por estado</h2>
    <table class="tabla">
        <tr>@foreach ($indicadores['por_estado'] as $e)<th>{{ $e['nombre'] }}</th>@endforeach</tr>
        <tr>@foreach ($indicadores['por_estado'] as $e)<td style="text-align:center">{{ $e['total'] }}</td>@endforeach</tr>
    </table>

    <h2>Detalle de proyectos</h2>
    <table class="tabla">
        <tr>
            <th>Folio</th><th>Título</th><th>Tipo</th><th>Departamento</th><th>Carrera</th>
            <th>Organismo</th><th>Asesor</th><th>Estado</th><th>Plazas</th><th>Postulaciones</th>
        </tr>
        @foreach ($proyectos as $p)
        <tr>
            <td>{{ $p->folio }}</td>
            <td>{{ $p->titulo }}</td>
            <td>{{ $p->tipo }}</td>
            <td>{{ $p->departamento->nombre }}</td>
            <td>{{ $p->carrera->clave }}</td>
            <td>{{ $p->organismo?->nombre }}</td>
            <td>{{ $p->docenteAsesor?->nombre }}</td>
            <td>{{ \App\Models\Proyecto::ESTADOS[$p->estado] }}</td>
            <td style="text-align:center">{{ $p->plazas_ocupadas }} / {{ $p->num_estudiantes }}</td>
            <td style="text-align:center">{{ $p->postulaciones_count }}</td>
        </tr>
        @endforeach
    </table>
</body>
</html>
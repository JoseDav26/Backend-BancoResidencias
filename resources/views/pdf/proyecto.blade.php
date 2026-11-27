<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $proyecto->folio }}</title>
<style>
    @page { margin: 1.8cm 1.6cm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #000; }
    .titulo { margin: 0; text-align: center; font-size: 11pt; font-weight: bold; }
    .control { font-size: 8pt; color: #333; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    td, th { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
    th.seccion { background: #d9d9d9; text-align: center; }
    td.etiqueta { width: 30%; font-weight: bold; }
    td.marca { width: 14%; text-align: center; }
    td.texto { text-align: justify; }
    .sin-borde td { border: 0; }
    .firmas td { border: 0; width: 50%; text-align: center; padding-top: 14px; }
    .linea { margin: 36px 24px 0; padding-top: 3px; border-top: 1px solid #000; }
    .salto { page-break-before: always; }
</style>
</head>
<body>
    @php($estados = \App\Models\Proyecto::ESTADOS)

    <table class="sin-borde" style="margin-top: 0">
        <tr>
            <td>
                <p class="titulo">FORMATO DE REGISTRO DE PROYECTOS</p>
                <p class="titulo">PARA BANCO DE PROYECTOS DE RESIDENCIA PROFESIONAL {{ substr($proyecto->periodo, 0, 4) }}</p>
                <p class="control">Folio: <strong>{{ $proyecto->folio }}</strong> · Periodo {{ $proyecto->periodo }}
                    · Estado: {{ $estados[$proyecto->estado] }}</p>
            </td>
            <td style="width: 120px; text-align: center">
                <img src="{{ $qr }}" width="100" height="100" alt="QR">
                <div class="control">Escanee para verificar</div>
            </td>
        </tr>
    </table>

    <table>
        <tr><th class="seccion" colspan="3">DATOS GENERALES</th></tr>
        <tr><td class="etiqueta">Institución:</td><td colspan="2">INSTITUTO TECNOLÓGICO DE SALINA CRUZ</td></tr>
        @if ($proyecto->organismo)
        <tr><td class="etiqueta">Empresa u organismo solicitante:</td><td colspan="2">{{ mb_strtoupper($proyecto->organismo->nombre) }}</td></tr>
        @endif
        <tr><td class="etiqueta">Departamento Académico:</td><td colspan="2">{{ mb_strtoupper($proyecto->departamento->nombre) }}</td></tr>
        <tr>
            <td class="etiqueta">Perfil profesional que se requiere para el desarrollo del proyecto:</td>
            <td colspan="2">{{ mb_strtoupper($proyecto->carreras_nombres ?: $proyecto->carrera->nombre) }}<br><span class="control">{{ $proyecto->perfil_requerido }}</span></td>
        </tr>
        <tr><td class="etiqueta">No. de Alumnos que se requieren para el desarrollo del Proyecto:</td><td colspan="2">{{ $proyecto->num_estudiantes }}</td></tr>
        <tr><td class="etiqueta">Asesor del proyecto:</td><td colspan="2">{{ mb_strtoupper($proyecto->docenteAsesor?->nombre ?? 'Por asignar') }}</td></tr>
        <tr><td class="etiqueta">Colaboradores:</td><td colspan="2">{{ $proyecto->colaboradores }}</td></tr>
        @foreach (\App\Models\Proyecto::AREAS as $clave => $nombre)
        <tr>
            @if ($loop->first)
            <td class="etiqueta" rowspan="{{ count(\App\Models\Proyecto::AREAS) }}">Área del conocimiento:</td>
            @endif
            <td>{{ $clave === 'otra' ? 'Otra (especificar)'.($proyecto->area_conocimiento === 'otra' ? ': '.$proyecto->area_otra : '') : $nombre }}</td>
            <td class="marca">( {{ $proyecto->area_conocimiento === $clave ? 'X' : '  ' }} )</td>
        </tr>
        @endforeach
        <tr><td class="etiqueta">Fecha de Registro:</td><td colspan="2">{{ $proyecto->created_at->format('d/m/Y') }}</td></tr>
    </table>

    <table>
        <tr><th class="seccion" colspan="4">IDENTIFICACIÓN DEL PROYECTO</th></tr>
        <tr><td class="etiqueta">Título del proyecto:</td><td colspan="3">{{ $proyecto->titulo }}</td></tr>
        <tr>
            <td class="etiqueta">Tipo de proyecto:</td>
            @foreach (\App\Models\Proyecto::CLASIFICACIONES as $clave => $nombre)
            <td>{{ $nombre }} ( {{ $proyecto->clasificacion === $clave ? 'X' : '  ' }} )</td>
            @endforeach
        </tr>
        @foreach ([
            'objetivo' => 'Objetivo:',
            'planteamiento' => 'Planteamiento del proyecto (Descripción, elementos y formulación):',
            'justificacion' => 'Justificación:',
            'alcances' => 'Alcances:',
            'limitaciones' => 'Limitaciones y/o Restricciones:',
            'actividades' => 'Actividades:',
            'resultados_esperados' => 'Resultados esperados:',
        ] as $campo => $etiqueta)
            @if ($proyecto->$campo)
            <tr><td class="etiqueta">{{ $etiqueta }}</td><td colspan="3" class="texto">{!! nl2br(e($proyecto->$campo)) !!}</td></tr>
            @endif
        @endforeach
    </table>

    <table>
        <tr><th class="seccion">OBSERVACIONES</th></tr>
        <tr><td class="texto" style="height: 40px">{!! nl2br(e($proyecto->observaciones)) !!}</td></tr>
    </table>

    <table class="firmas">
        <tr>
            <td>Firma<div class="linea">{{ $proyecto->tipo === 'externo' ? $proyecto->organismo?->contacto : $proyecto->docenteAsesor?->nombre }}</div></td>
            <td>Vo. Bo.<div class="linea">Jefe(a) del Depto. de {{ $proyecto->departamento->nombre }}</div></td>
        </tr>
    </table>

    <div class="salto">
        <p class="titulo">HISTORIAL DE REVISIONES Y AUTORIZACIONES · {{ $proyecto->folio }}</p>
        <table>
            <tr><th>Fecha</th><th>Estado</th><th>Responsable</th><th>Reunión de academia</th><th>Observaciones</th></tr>
            @foreach ($proyecto->historial as $h)
            <tr>
                <td>{{ $h->created_at->format('d/m/Y') }}</td>
                <td>{{ $estados[$h->estado_nuevo] ?? $h->estado_nuevo }}</td>
                <td>{{ $h->responsable }}</td>
                <td>{{ $h->fecha_reunion }}</td>
                <td>{{ $h->observaciones }}</td>
            </tr>
            @endforeach
        </table>
        <p class="control">Documento generado el {{ now()->format('d/m/Y H:i') }}. Verifique su autenticidad en {{ $url }}</p>
    </div>
</body>
</html>
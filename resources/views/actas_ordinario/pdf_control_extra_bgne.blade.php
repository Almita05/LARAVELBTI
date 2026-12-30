<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de calificaciones extraordinarias - {{ $grupo }}</title>
@php
    /*
     * Formato BGNE de extraordinarios. Carta horizontal.
     * Solo se llenan la clave del grupo y el sistema; lo demás lo escribe el docente a mano.
     */
    $altoFila = round(max(6.5, min(10, 110 / max(1, $renglones))), 2); // mm
@endphp
    <style>
        @page { size: letter landscape; margin: 8mm 9mm 8mm 9mm; }

        @include('pdf.partials.estilos-base')

        .pdf-header { padding-bottom: 12px; margin-bottom: 12px; }

        .datos { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .datos td {
            border: 0.75pt solid #64748B;
            padding: 4px 7px;
            vertical-align: middle;
            height: 6.5mm;
        }
        .datos .lbl {
            font-family: 'Inter SemiBold', 'Inter', sans-serif;
            font-size: 7pt;
            color: #475569;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .datos .sistema { text-align: center; }
        .datos .sistema .txt {
            display: block;
            font-family: 'Inter SemiBold', 'Inter', sans-serif;
            font-size: 6.5pt;
            color: #475569;
            text-transform: uppercase;
        }
        .datos .sistema .val {
            display: block;
            font-family: 'Inter', sans-serif;
            font-weight: bold;
            font-size: 9pt;
            color: #0F172A;
        }

        .acta { width: 100%; }
        .acta thead th.th-primario { font-size: 6.5pt; line-height: 1.15; padding: 3px 2px; vertical-align: middle; }
        .acta thead th.th-pct { font-family: 'JetBrains Mono', monospace; font-size: 6.5pt; }
        .acta td { height: {{ $altoFila }}mm; }
        .acta td.td-num { font-size: 7pt; padding: 0 3px; }

        .pie { width: 100%; border-collapse: collapse; margin-top: 14mm; page-break-inside: avoid; }
        .pie td { padding: 0; vertical-align: bottom; }
        .nota { font-size: 7.5pt; color: #334155; }
        .nota strong { font-family: 'Inter SemiBold', 'Inter', sans-serif; font-weight: normal; }
    </style>
</head>
<body>

@include('pdf.partials.encabezado', [
    'titulo' => 'Bachillerato Interamericano',
    'subtitulo' => 'Control de calificaciones extraordinarias',
    'badge' => $grupo,
    'logo' => $logo,
])

<table class="datos">
    <tr>
        <td class="lbl" style="width: 30mm;">Fecha de entrega:</td>
        <td style="width: 62mm;"></td>
        <td class="lbl" style="width: 22mm;">Asignatura:</td>
        <td></td>
        <td class="sistema" rowspan="2" style="width: 34mm;">
            <span class="txt">Sistema</span>
            <span class="val">{{ $sistema }}</span>
        </td>
    </tr>
    <tr>
        <td class="lbl">Módulo:</td>
        <td></td>
        <td class="lbl">Docente:</td>
        <td></td>
    </tr>
</table>

<table class="pdf-table acta">
    <thead>
        <tr>
            <th class="th-primario" style="width: 6mm;">N°</th>
            <th class="th-primario" style="width: 30mm;">Apellido paterno</th>
            <th class="th-primario" style="width: 30mm;">Apellido materno</th>
            <th class="th-primario" style="width: 34mm;">Nombre(s)</th>
            <th class="th-primario th-pct" style="width: 13mm;">%EXA<br>____</th>
            <th class="th-primario th-pct" style="width: 13mm;">%<br>____</th>
            <th class="th-primario" style="width: 26mm;"></th>
            <th class="th-primario th-pct" style="width: 13mm;">%<br>____</th>
            <th class="th-primario th-pct" style="width: 13mm;">%<br>____</th>
            <th class="th-primario" style="width: 19mm;">Calificación con letra</th>
            <th class="th-primario" style="width: 24mm;">Firma del alumno</th>
            <th class="th-primario">Observaciones</th>
        </tr>
    </thead>
    <tbody>
        @for ($i = 1; $i <= $renglones; $i++)
            <tr>
                <td class="td-num">{{ $i }}</td>
                @for ($c = 0; $c < 3 + 8; $c++)
                    <td class="td-check"></td>
                @endfor
            </tr>
        @endfor
    </tbody>
</table>

<table class="pie">
    <tr>
        <td style="width: 50%;" class="nota"><strong>NOTA:</strong> Asignar calificación final con número entero.</td>
        <td style="width: 12%;"></td>
        <td style="text-align: center;">
            <div class="firma-linea" style="width: 100%;"></div>
            <div class="firma-rol">Firma del docente</div>
        </td>
    </tr>
</table>

</body>
</html>

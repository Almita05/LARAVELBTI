<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado - {{ $nombre }}</title>
@php
    $img = fn ($f) => 'data:image/png;base64,' . base64_encode(file_get_contents(public_path("img/certificado_inf/{$f}.png")));
    $filas = max(11, count($asignaturas));   // renglones del formato original
    $textoExpedicion = $expedicion
        ? ($expedicion->day === 1 ? 'al primer día' : "a los {$expedicion->day} días")
            . ' del mes de ' . ucfirst($expedicion->translatedFormat('F')) . " de {$expedicion->year}"
        : 'a los ____ días del mes de ____________ de ______';
@endphp
    <style>
        /* Carta vertical. Posiciones en puntos, tomadas del formato original. */
        @page { size: letter portrait; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7.4pt; color: #000; }
        .abs { position: absolute; }
        .caja { position: absolute; border: 0.8pt solid #000; }
        .c { text-align: center; }
        .b { font-weight: bold; }
        .dato { font-weight: bold; font-size: 8.8pt; text-align: center; line-height: 12pt; }
        table { border-collapse: collapse; }
        td { padding: 0; }
        .asig td { height: 13.3pt; font-size: 8.4pt; vertical-align: middle; }
        .asig .raya { border-bottom: 0.4pt solid #C9C9C9; }
        .fechas td { border: 0.8pt solid #000; height: 11pt; text-align: center; font-size: 7pt; vertical-align: middle; }
        .fechas .tit { font-weight: bold; font-size: 7.8pt; }
        .borrador { position: absolute; left: 180pt; top: 490pt; width: 412pt; text-align: center; font-size: 20pt; font-weight: bold; color: #D97706; letter-spacing: 4pt; }
    </style>
</head>
<body>

<img class="abs" src="{{ $img('fondo') }}" style="left: 313pt; top: 379pt; width: 139pt;" alt="">

{{-- Encabezado --}}
<img class="abs" src="{{ $img('sep') }}" style="left: 34pt; top: 13pt; width: 172pt;" alt="SEP">
<img class="abs" src="{{ $img('dgcft') }}" style="left: 534pt; top: 8pt; width: 57pt;" alt="DGCFT">
<div class="abs c b" style="left: 220pt; top: 13pt; width: 278pt; font-size: 15pt;">SISTEMA EDUCATIVO NACIONAL</div>
<div class="abs c" style="left: 250pt; top: 43pt; width: 218pt; font-size: 7.8pt; line-height: 11pt;">DIRECCIÓN GENERAL DE CENTROS DE<br>FORMACIÓN PARA EL TRABAJO</div>

{{-- Plantel y alumno --}}
<div class="abs" style="left: 182pt; top: 126pt;">LA DIRECCIÓN DE</div>
<div class="abs c" style="left: 511pt; top: 126pt; width: 81pt;">CLAVE DE CT</div>
<div class="caja dato" style="left: 180pt; top: 136pt; width: 318pt; height: 13pt;">{{ $plantel['nombre'] }}</div>
<div class="caja dato" style="left: 511pt; top: 136pt; width: 81pt; height: 13pt;">{{ $plantel['cct'] }}</div>

<div class="abs" style="left: 182pt; top: 161pt;">UBICADA EN:</div>
<div class="caja dato" style="left: 180pt; top: 171pt; width: 412pt; height: 13pt;">{{ $plantel['ciudad'] }}</div>

<div class="abs" style="left: 182pt; top: 197pt; width: 412pt;">CERTIFICA QUE SEGÚN DATOS QUE OBRAN EN EL ARCHIVO DE CONTROL ESCOLAR DE NUESTRA INSTITUCIÓN</div>
<div class="caja dato" style="left: 180pt; top: 207pt; width: 412pt; height: 13pt;">{{ $nombre }}</div>

<div class="abs" style="left: 182pt; top: {{ mb_strlen($carrera) > 20 ? '230pt; line-height: 10.4pt' : '232pt; line-height: 11.8pt' }}; width: 409pt; text-align: justify;">CON MATRÍCULA {{ $matricula !== '' ? $matricula : '__________' }} CURSÓ Y APROBÓ LAS ASIGNATURAS QUE SE INDICAN CONFORME AL PLAN DE ESTUDIOS DE LA CARRERA DE {{ $carrera }}, HABIENDO OBTENIDO LAS SIGUIENTES CALIFICACIONES:</div>

{{-- Asignaturas --}}
<div class="caja dato" style="left: 180pt; top: 267pt; width: 318pt; height: 13pt; font-size: 8.4pt;">ASIGNATURAS</div>
<div class="caja dato" style="left: 498pt; top: 267pt; width: 94pt; border-left: 0; height: 13pt; font-size: 8.4pt;">CALIFICACIONES</div>
<div class="caja" style="left: 180pt; top: 291pt; width: 318pt; height: 187pt;"></div>
<div class="caja" style="left: 498pt; top: 291pt; width: 94pt; border-left: 0; height: 187pt;"></div>
<table class="abs asig" style="left: 193pt; top: 302pt; width: 396pt;">
    @for ($i = 0; $i < $filas; $i++)
        @php $a = $asignaturas[$i] ?? null; @endphp
        <tr>
            <td class="raya" style="width: 291pt; padding-left: 2pt; white-space: nowrap;{{ mb_strlen($a['nombre'] ?? '') > 46 ? ' font-size: 6.4pt;' : '' }}">{{ $a['nombre'] ?? '' }}</td>
            <td style="width: 25pt;"></td>
            <td class="raya c" style="width: 28pt;">{{ $a['calif'] ?? '' }}</td>
            <td style="width: 13pt;"></td>
            <td class="raya" style="width: 39pt; padding-left: 2pt;">{{ $a['letra'] ?? '' }}</td>
        </tr>
    @endfor
</table>
@if ($borrador)
<div class="borrador">BORRADOR</div>
@endif

{{-- Acuerdo --}}
<div class="abs" style="left: 44pt; top: 456pt; width: 120pt; line-height: 11.8pt; text-align: justify;">{{ $plantel['acuerdo'] }}</div>

{{-- Fechas y promedio --}}
<table class="abs fechas" style="left: 180pt; top: 525pt; width: 345pt; background: #FFF;">
    <tr><td colspan="3" class="tit">Fecha de inicio de los estudios</td><td colspan="3" class="tit">Fecha de conclusión de los estudios</td></tr>
    <tr>
        @foreach (['Día', 'Mes', 'Año', 'Día', 'Mes', 'Año'] as $t)
        <td style="width: 57.5pt;">{{ $t }}</td>
        @endforeach
    </tr>
    <tr>
        @foreach ([$inicio, $fin] as $f)
        <td>{{ $f?->day }}</td><td>{{ $f?->month }}</td><td>{{ $f?->year }}</td>
        @endforeach
    </tr>
</table>
<table class="abs fechas" style="left: 536pt; top: 525pt; width: 56pt; background: #FFF;">
    <tr><td class="tit">Promedio</td></tr>
    <tr><td style="height: 23pt; font-size: 8pt;">{{ $promedio }}</td></tr>
</table>

<div class="caja" style="left: 180pt; top: 573pt; width: 412pt; height: 13pt; line-height: 11.5pt; font-size: 8pt;"><div style="margin-left: 2pt;">Este certificado ampara {{ $amparadas }} {{ $singular ? 'asignatura' : 'asignaturas' }} de un total de {{ $total }}</div></div>
<div class="caja" style="left: 180pt; top: 597pt; width: 412pt; height: 24pt; line-height: 10pt; font-size: 7.8pt;"><div style="margin: 1pt 3pt 0 2pt;">En cumplimiento con las disposiciones vigentes y para los usos legales correspondientes se extiende el presente certificado completo en {{ $plantel['ciudad_texto'] }} {{ $textoExpedicion }}</div></div>

{{-- Registro --}}
<div class="caja c" style="left: 56pt; top: 561pt; width: 98pt; height: 118pt; padding-top: 13pt; line-height: 11.6pt; font-size: 7.6pt;">
    Certificado<br>Registrado en el libro<br>
    No. {{ $libro !== '' ? "__{$libro}__" : '______' }}<br>
    En folio<br>
    No. {{ $folio !== '' ? "__{$folio}__" : '______' }}<br><br>
    De los archivos<br>De esta institución
</div>

{{-- Firma --}}
<div class="caja c" style="left: 290pt; top: 666pt; width: 194pt; height: 93pt; padding-top: 2pt; font-size: 8pt;">{{ $plantel['director'] }}</div>
<div class="abs c" style="left: 304pt; top: 747pt; width: 166pt; border-top: 0.8pt solid #000; padding-top: 1pt; font-size: 8pt;">Director</div>

<div class="abs c" style="left: 180pt; top: 774pt; width: 412pt; font-size: 5.4pt;">Este documento no es válido si presenta raspaduras o enmendaduras o si faltan las firmas o el sello</div>

</body>
</html>

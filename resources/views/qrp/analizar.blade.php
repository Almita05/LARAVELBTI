@extends('layouts.app')

@section('content')

@php
    use Illuminate\Support\Str;

    $procesado = isset($procesado) && $procesado;
    $movs = collect($movimientos ?? []);
    $dinero = fn ($v) => '$' . number_format((float) $v, 2);

    // Etiqueta y tono de cada categoría que devuelve el analizador
    $categorias = [
        'Colegiatura'  => ['plural' => 'Colegiaturas', 'tono' => 'tw:bg-brand-50 tw:text-brand-800', 'marca' => 'tw:bg-brand-700'],
        'Examen'       => ['plural' => 'Exámenes',     'tono' => 'tw:bg-amber-50 tw:text-amber-800', 'marca' => 'tw:bg-amber-500'],
        'Otros'        => ['plural' => 'Otros',        'tono' => 'tw:bg-slate-100 tw:text-slate-700', 'marca' => 'tw:bg-slate-400'],
        'Sin concepto' => ['plural' => 'Sin concepto', 'tono' => 'tw:bg-danger-50 tw:text-danger-600', 'marca' => 'tw:bg-danger-500'],
    ];
    $catDe = fn ($m) => array_key_exists($m['categoria'] ?? '', $categorias) ? $m['categoria'] : 'Sin concepto';

    $totalCobrado = (float) $movs->sum('total');
    $totalRecargos = (float) $movs->sum('recargo');

    // Desglose por concepto (solo las categorías con movimientos, en el orden de $categorias)
    $desglose = collect($categorias)->map(function ($cfg, $cat) use ($movs, $catDe, $totalCobrado) {
        $grupo = $movs->filter(fn ($m) => $catDe($m) === $cat);
        $total = (float) $grupo->sum('total');
        return $cfg + [
            'clave'    => $cat,
            'cantidad' => $grupo->count(),
            'importe'  => (float) $grupo->sum('importe'),
            'recargo'  => (float) $grupo->sum('recargo'),
            'total'    => $total,
            'pct'      => $totalCobrado > 0 ? round($total * 100 / $totalCobrado, 1) : 0,
        ];
    })->filter(fn ($d) => $d['cantidad'] > 0)->values();

    $th = 'tw:whitespace-nowrap tw:border-b tw:border-slate-300 tw:bg-slate-50 tw:px-3 tw:py-2.5 tw:text-left tw:text-[0.8125rem] tw:font-semibold tw:text-slate-700';
    $td = 'tw:border-b tw:border-slate-200 tw:px-3 tw:py-2 tw:align-middle';
    $num = 'tw:text-right tw:tabular-nums tw:whitespace-nowrap';
@endphp

<div class="tw:mx-auto tw:flex tw:max-w-[1600px] tw:flex-col tw:gap-6">

    <x-ui.page-header title="Analizar estado de cuenta">
        Sube el reporte de caja en formato .QRP para revisar lo cobrado por concepto y cada movimiento.
    </x-ui.page-header>

    {{-- ===================== ERRORES ===================== --}}
    @if ($errors->any())
        <div role="alert" class="tw:border tw:border-danger-200 tw:bg-danger-50 tw:px-5 tw:py-4">
            <p class="tw:m-0 tw:font-semibold tw:text-danger-800">No se pudo analizar el archivo</p>
            <ul class="tw:m-0 tw:mt-1 tw:pl-5 tw:text-[0.9375rem] tw:text-slate-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <p class="tw:m-0 tw:mt-2 tw:text-[0.875rem] tw:text-slate-600">Revisa que sea el reporte .QRP exportado de caja y vuelve a subirlo.</p>
        </div>
    @endif

    {{-- ===================== CARGA DEL ARCHIVO ===================== --}}
    <section class="{{ \App\View\Ui::PANEL }} tw:p-5">
        <form action="{{ route('estado_cuenta.analizar') }}" method="POST" enctype="multipart/form-data" id="formQrp"
              class="tw:grid tw:grid-cols-1 tw:items-end tw:gap-4 tw:lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
            @csrf
            @php $elegido = $alumnoElegido ?? null; @endphp
            <div class="tw:relative">
                <x-ui.field label="Alumno (nombre o matrícula)" for="buscarAlumno">
                    <input type="search" id="buscarAlumno" name="alumno_texto" autocomplete="off" maxlength="200"
                           value="{{ old('alumno_texto', $elegido['texto'] ?? '') }}"
                           placeholder="Opcional si el reporte trae la matrícula"
                           role="combobox" aria-expanded="false" aria-controls="listaAlumnos" aria-autocomplete="list"
                           class="{{ \App\View\Ui::INPUT }} tw:h-10">
                </x-ui.field>
                <input type="hidden" name="id_alumno" id="idAlumno" value="{{ old('id_alumno', $elegido['id_alumno'] ?? '') }}">
                <ul id="listaAlumnos" role="listbox" hidden
                    class="tw:absolute tw:inset-x-0 tw:top-full tw:z-20 tw:m-0 tw:mt-1 tw:max-h-72 tw:list-none tw:overflow-auto tw:border tw:border-slate-300 tw:bg-white tw:p-0 tw:shadow-lg"></ul>
            </div>
            <x-ui.field label="Reporte de caja (.QRP)" for="archivo_qrp">
                <input type="file" name="archivo_qrp" id="archivo_qrp" accept=".qrp" required
                       class="tw:block tw:h-10 tw:w-full tw:cursor-pointer tw:border tw:border-slate-300 tw:bg-white tw:text-[0.9375rem] tw:text-slate-700 tw:file:mr-4 tw:file:h-full tw:file:cursor-pointer tw:file:border-0 tw:file:border-r tw:file:border-slate-300 tw:file:bg-slate-100 tw:file:px-4 tw:file:font-semibold tw:file:text-slate-800 tw:hover:file:bg-slate-200 tw:focus:outline-none tw:focus-visible:ring-2 tw:focus-visible:ring-brand-700/30">
            </x-ui.field>
            <x-ui.button type="submit" id="btnAnalizar" icon="file-search">Analizar archivo</x-ui.button>
        </form>
        @if ($procesado)
            <p class="tw:m-0 tw:mt-3 tw:text-[0.875rem] tw:text-slate-600">
                Archivo analizado: <span class="tw:font-semibold tw:text-slate-900">{{ $archivoProcesado }}</span>, con {{ $totalMovimientos }} {{ Str::plural('movimiento', $totalMovimientos) }}.
            </p>
        @else
            <p class="tw:m-0 tw:mt-3 tw:text-[0.875rem] tw:text-slate-600">Elige al alumno para comparar lo pagado con las fechas de sus trimestres. Solo se aceptan archivos .QRP exportados del sistema de caja.</p>
        @endif
    </section>

    @if ($procesado)

    {{-- ===================== ESTADO DE CUENTA: debería tener vs. tiene ===================== --}}
    @php
        $ec = $estadoCuenta ?? null;
        $fechaMx = fn ($iso) => $iso ? \Carbon\Carbon::parse($iso)->format('d/m/Y') : '';
        $estados = [
            'TERMINADO'   => ['Terminado', 'tw:text-slate-700'],
            'EN_CURSO'    => ['En curso', 'tw:font-semibold tw:text-brand-800'],
            'POR_INICIAR' => ['Por iniciar', 'tw:text-slate-500'],
        ];
    @endphp
    @if ($ec && isset($ec['error']))
        <section class="{{ \App\View\Ui::PANEL }} tw:px-5 tw:py-4">
            <h2 class="tw:m-0 tw:text-[1.125rem] tw:font-semibold tw:text-slate-900">Estado de cuenta del alumno</h2>
            <p class="tw:m-0 tw:mt-1 tw:text-[0.9375rem] tw:text-slate-700">
                {{ $ec['error'] }}@if (!empty($ec['matricula'])) (matrícula {{ $ec['matricula'] }})@endif
            </p>
            <p class="tw:m-0 tw:mt-1 tw:text-[0.875rem] tw:text-slate-500">El resumen de lo cobrado sí se muestra abajo.</p>
        </section>
    @elseif ($ec)
        @php
            $al = $ec['alumno'];
            $cal = $ec['calendario'];
            $deb = $cal['deberia_tener'];
            $tot = $cal['total'];
            $costo = (float) $cal['costo_examen'];
            $alCorriente = $ec['falta']['clases'] === 0 && $ec['falta']['importe_examenes'] <= 0;
        @endphp
        @if (!empty($ec['aviso']))
            <div role="alert" class="tw:border tw:border-amber-300 tw:bg-amber-50 tw:px-5 tw:py-3 tw:text-[0.9375rem] tw:text-amber-900">{{ $ec['aviso'] }}</div>
        @endif
        <section class="{{ \App\View\Ui::PANEL }}">
            <div class="tw:flex tw:flex-col tw:gap-2 tw:border-b tw:border-slate-200 tw:p-5 tw:md:flex-row tw:md:items-end tw:md:justify-between">
                <div>
                    <h2 class="tw:m-0 tw:text-[1.25rem] tw:font-semibold tw:text-slate-900">Estado de cuenta</h2>
                    <p class="tw:m-0 tw:mt-1 tw:text-[0.9375rem] tw:text-slate-700">
                        <span class="tw:font-semibold tw:text-slate-900">{{ $al['nombre'] }}</span>
                        · {{ $al['numeroControl'] !== '' ? 'Matrícula ' . $al['numeroControl'] : 'Sin matrícula capturada' }}
                        @if (!empty($al['grupo'])) · Grupo {{ $al['grupo'] }}@endif
                        @if (!empty($al['dia_clase'])) · {{ ['SABADO' => 'Sábado', 'MIERCOLES' => 'Miércoles'][Str::upper($al['dia_clase'])] ?? Str::ucfirst(Str::lower($al['dia_clase'])) }}@endif
                    </p>
                </div>
                <p class="tw:m-0 tw:text-[0.875rem] tw:text-slate-600">
                    Al día {{ $fechaMx($cal['fecha_corte']) }}
                    @if ($cal['trimestre_inicio'] > 1)
                        · Inició en el {{ $cal['trimestre_inicio'] }}.º trimestre
                    @endif
                </p>
            </div>

            <div class="tw:grid tw:grid-cols-1 tw:xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                {{-- Calendario por trimestre --}}
                <div class="tw:min-w-0 tw:overflow-x-auto tw:border-b tw:border-slate-200 tw:xl:border-b-0 tw:xl:border-r">
                    <table class="tw:w-full tw:border-collapse tw:text-[0.9375rem]">
                        <caption class="tw:sr-only">Trimestres del alumno con sus fechas, clases y examen</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="{{ $th }}">Trimestre</th>
                                <th scope="col" class="{{ $th }}">Inicio</th>
                                <th scope="col" class="{{ $th }}">Fin</th>
                                <th scope="col" class="{{ $th }} tw:text-right">Clases</th>
                                <th scope="col" class="{{ $th }} tw:text-right">Examen</th>
                                <th scope="col" class="{{ $th }}">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cal['trimestres'] as $t)
                                @php [$txtEstado, $tonoEstado] = $estados[$t['estado']] ?? [$t['estado'], '']; @endphp
                                <tr class="{{ $t['aplica'] ? '' : 'tw:text-slate-400' }} {{ $t['estado'] === 'EN_CURSO' && $t['aplica'] ? 'tw:bg-brand-50' : '' }}">
                                    <th scope="row" class="{{ $td }} tw:text-left tw:font-semibold">{{ $t['trimestre'] }}.º</th>
                                    <td class="{{ $td }} tw:whitespace-nowrap tw:tabular-nums">{{ $fechaMx($t['inicio']) }}</td>
                                    <td class="{{ $td }} tw:whitespace-nowrap tw:tabular-nums">{{ $fechaMx($t['fin']) }}</td>
                                    <td class="{{ $td }} {{ $num }}">{{ $t['aplica'] ? $t['clases'] : '—' }}</td>
                                    <td class="{{ $td }} {{ $num }}">{{ $t['aplica'] ? $dinero($t['examen']) : '—' }}</td>
                                    <td class="{{ $td }} tw:whitespace-nowrap {{ $t['aplica'] ? $tonoEstado : '' }}">{{ $t['aplica'] ? $txtEstado : 'No cursa' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="tw:bg-slate-100 tw:font-semibold tw:text-slate-900">
                                <td colspan="3" class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5">Total del plan</td>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 {{ $num }}">{{ $tot['clases'] }}</td>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 {{ $num }}">{{ $dinero($tot['importe_examenes']) }}</td>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 tw:font-normal tw:text-slate-600">{{ $tot['examenes'] }} {{ $tot['examenes'] === 1 ? 'examen' : 'exámenes' }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Debería tener / Tiene / Falta --}}
                <div class="tw:min-w-0 tw:overflow-x-auto">
                    <table class="tw:w-full tw:border-collapse tw:text-[0.9375rem]">
                        <caption class="tw:sr-only">Comparación entre lo que debería tener pagado al día de hoy y lo que tiene</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="{{ $th }}"><span class="tw:sr-only">Concepto</span></th>
                                <th scope="col" class="{{ $th }} tw:text-right">Clases</th>
                                <th scope="col" class="{{ $th }} tw:text-right">Exámenes</th>
                                <th scope="col" class="{{ $th }} tw:text-right">Importe exámenes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row" class="{{ $td }} tw:text-left tw:font-semibold tw:text-slate-900">Debería tener</th>
                                <td class="{{ $td }} {{ $num }}">{{ $deb['clases'] }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ $deb['examenes'] }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ $dinero($deb['importe_examenes']) }}</td>
                            </tr>
                            <tr>
                                <th scope="row" class="{{ $td }} tw:text-left tw:font-semibold tw:text-slate-900">Tiene</th>
                                <td class="{{ $td }} {{ $num }}">{{ $ec['tiene']['clases'] }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ $ec['tiene']['examenes'] }}</td>
                                <td class="{{ $td }} {{ $num }}">{{ $dinero($ec['tiene']['importe_examenes']) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="tw:font-semibold {{ $alCorriente ? 'tw:bg-slate-100 tw:text-slate-900' : 'tw:bg-danger-50 tw:text-danger-800' }}">
                                <th scope="row" class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 tw:text-left">Falta</th>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 {{ $num }}">{{ $ec['falta']['clases'] }}</td>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 {{ $num }}">{{ $ec['falta']['examenes'] }}</td>
                                <td class="tw:border-t-2 tw:border-slate-300 tw:px-3 tw:py-2.5 {{ $num }}">{{ $dinero($ec['falta']['importe_examenes']) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class="tw:space-y-1 tw:p-4 tw:text-[0.875rem] tw:text-slate-600">
                        @if ($alCorriente)
                            <p class="tw:m-0 tw:font-semibold tw:text-slate-900">Al corriente al día de hoy.</p>
                        @endif
                        @if ($ec['adelanto']['clases'] > 0)
                            <p class="tw:m-0">Lleva {{ $ec['adelanto']['clases'] }} {{ $ec['adelanto']['clases'] === 1 ? 'clase pagada' : 'clases pagadas' }} por adelantado.</p>
                        @endif
                        @if ($ec['adelanto']['importe_examenes'] > 0)
                            <p class="tw:m-0">Tiene {{ $dinero($ec['adelanto']['importe_examenes']) }} de exámenes pagados por adelantado.</p>
                        @endif
                        @if ($ec['tiene']['resto_examenes'] > 0)
                            <p class="tw:m-0">De exámenes hay {{ $dinero($ec['tiene']['resto_examenes']) }} que no completan un examen de {{ $dinero($costo) }}.</p>
                        @endif
                        <p class="tw:m-0">Las clases se cuentan desde el día de clase de cada semana; el examen se debe al terminar cada trimestre.</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== RESUMEN: total cobrado + desglose por concepto ===================== --}}
    <section class="{{ \App\View\Ui::PANEL }} tw:grid tw:grid-cols-1 tw:lg:grid-cols-[280px_minmax(0,1fr)]">
        <div class="tw:border-b tw:border-slate-200 tw:bg-brand-700 tw:p-6 tw:text-white tw:lg:border-b-0">
            <p class="tw:m-0 tw:text-[0.9375rem] tw:text-white/80">Total cobrado</p>
            <p class="tw:m-0 tw:mt-1 tw:text-[2.25rem] tw:font-semibold tw:leading-tight tw:tabular-nums">{{ $dinero($totalCobrado) }}</p>
            <p class="tw:m-0 tw:mt-2 tw:text-[0.875rem] tw:text-white/80">
                En {{ $totalMovimientos }} {{ Str::plural('movimiento', $totalMovimientos) }}{{ $totalRecargos > 0 ? ', incluye ' . $dinero($totalRecargos) . ' de recargos' : '' }}.
            </p>
        </div>

        <div class="tw:min-w-0 tw:overflow-x-auto">
            <table class="tw:w-full tw:border-collapse tw:text-[0.9375rem]">
                <caption class="tw:sr-only">Desglose de lo cobrado por concepto. Elige un concepto para ver solo sus movimientos.</caption>
                <thead>
                    <tr>
                        <th scope="col" class="{{ $th }}">Concepto</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Movimientos</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Importe</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Recargos</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Total</th>
                        <th scope="col" class="{{ $th }} tw:w-[22%]">Parte del total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($desglose as $d)
                        <tr class="fila-desglose tw:cursor-pointer tw:hover:bg-slate-50 tw:[&.activa]:bg-brand-50" data-filtro="{{ $d['clave'] }}"
                            tabindex="0" role="button" aria-label="Ver solo los movimientos de {{ $d['plural'] }}">
                            <td class="{{ $td }}">
                                <span class="tw:inline-flex tw:items-center tw:gap-2 tw:font-semibold tw:text-slate-900">
                                    <span class="tw:size-2.5 {{ $d['marca'] }}" aria-hidden="true"></span>
                                    {{ $d['plural'] }}
                                </span>
                            </td>
                            <td class="{{ $td }} {{ $num }}">{{ $d['cantidad'] }}</td>
                            <td class="{{ $td }} {{ $num }}">{{ $dinero($d['importe']) }}</td>
                            <td class="{{ $td }} {{ $num }} {{ $d['recargo'] > 0 ? 'tw:text-danger-600' : 'tw:text-slate-400' }}">{{ $dinero($d['recargo']) }}</td>
                            <td class="{{ $td }} {{ $num }} tw:font-semibold tw:text-slate-900">{{ $dinero($d['total']) }}</td>
                            <td class="{{ $td }}">
                                <div class="tw:flex tw:items-center tw:gap-3">
                                    <div class="tw:h-2 tw:flex-1 tw:bg-slate-100" aria-hidden="true">
                                        <div class="tw:h-full tw:bg-brand-700" style="width: {{ $d['pct'] }}%"></div>
                                    </div>
                                    <span class="tw:w-12 tw:text-right tw:text-[0.875rem] tw:tabular-nums tw:text-slate-600">{{ number_format($d['pct'], 1) }}%</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===================== MOVIMIENTOS ===================== --}}
    <section class="{{ \App\View\Ui::PANEL }}">
        <div class="tw:flex tw:flex-col tw:gap-4 tw:border-b tw:border-slate-200 tw:p-5 tw:xl:flex-row tw:xl:items-end tw:xl:justify-between">
            <div>
                <h2 class="tw:m-0 tw:text-[1.25rem] tw:font-semibold tw:text-slate-900">Movimientos</h2>
                <p class="tw:m-0 tw:mt-1 tw:text-[0.875rem] tw:text-slate-600" id="lblConteo" aria-live="polite">
                    Mostrando {{ $movs->count() }} de {{ $movs->count() }}
                </p>
            </div>

            <div class="tw:flex tw:flex-col tw:gap-3 tw:md:flex-row tw:md:items-center">
                {{-- Filtro por concepto --}}
                <div role="group" aria-label="Filtrar por concepto" class="tw:inline-flex tw:border tw:border-slate-300 tw:bg-white">
                    <button type="button" class="btn-filtro activa tw:h-9 tw:cursor-pointer tw:border-0 tw:bg-transparent tw:px-3.5 tw:text-[0.875rem] tw:font-medium tw:text-slate-700 tw:hover:bg-slate-100 tw:focus-visible:outline-2 tw:focus-visible:outline-brand-700 tw:[&.activa]:bg-brand-700 tw:[&.activa]:text-white" data-filtro="" aria-pressed="true">Todos</button>
                    @foreach ($desglose as $d)
                        <button type="button" class="btn-filtro tw:h-9 tw:cursor-pointer tw:border-0 tw:border-l tw:border-slate-300 tw:bg-transparent tw:px-3.5 tw:text-[0.875rem] tw:font-medium tw:text-slate-700 tw:hover:bg-slate-100 tw:focus-visible:outline-2 tw:focus-visible:outline-brand-700 tw:[&.activa]:bg-brand-700 tw:[&.activa]:text-white" data-filtro="{{ $d['clave'] }}" aria-pressed="false">{{ $d['plural'] }}</button>
                    @endforeach
                </div>

                <div class="tw:relative tw:md:w-72">
                    <label for="buscarMovimiento" class="tw:sr-only">Buscar por recibo, concepto o usuario</label>
                    <i data-lucide="search" class="tw:pointer-events-none tw:absolute tw:left-3 tw:top-1/2 tw:size-4 tw:-translate-y-1/2 tw:text-slate-400" aria-hidden="true"></i>
                    <input type="search" id="buscarMovimiento" placeholder="Recibo, concepto o usuario" autocomplete="off"
                           class="{{ \App\View\Ui::INPUT }} tw:h-9 tw:pl-9 tw:text-[0.875rem]">
                </div>
            </div>
        </div>

        <div class="tw:max-h-[70vh] tw:overflow-auto">
            <table class="tw:w-full tw:border-collapse tw:text-[0.875rem]" id="tablaMovimientos">
                <thead class="tw:sticky tw:top-0 tw:z-10">
                    <tr>
                        <th scope="col" class="{{ $th }}">Recibo</th>
                        <th scope="col" class="{{ $th }}">Fecha</th>
                        <th scope="col" class="{{ $th }}">Hora</th>
                        <th scope="col" class="{{ $th }}">Concepto</th>
                        <th scope="col" class="{{ $th }}">Categoría</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Cant.</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Importe</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Recargo</th>
                        <th scope="col" class="{{ $th }} tw:text-right">Total</th>
                        <th scope="col" class="{{ $th }}">Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movs as $m)
                        @php $cat = $catDe($m); @endphp
                        <tr class="fila-mov tw:hover:bg-slate-50"
                            data-categoria="{{ $cat }}"
                            data-importe="{{ (float) ($m['importe'] ?? 0) }}"
                            data-recargo="{{ (float) ($m['recargo'] ?? 0) }}"
                            data-total="{{ (float) ($m['total'] ?? 0) }}"
                            data-busqueda="{{ Str::lower(Str::ascii(($m['recibo'] ?? '') . ' ' . ($m['concepto'] ?? '') . ' ' . ($m['usuario'] ?? ''))) }}">
                            <td class="{{ $td }} tw:whitespace-nowrap tw:font-semibold tw:tabular-nums tw:text-slate-900">{{ $m['recibo'] ?? '' }}</td>
                            <td class="{{ $td }} tw:whitespace-nowrap tw:tabular-nums">{{ $m['fecha'] ?? '' }}</td>
                            <td class="{{ $td }} tw:whitespace-nowrap tw:tabular-nums tw:text-slate-600">{{ $m['hora'] ?? '' }}</td>
                            <td class="{{ $td }} tw:min-w-[13rem] tw:text-slate-800">{{ $m['concepto'] ?? '' }}</td>
                            <td class="{{ $td }}">
                                <span class="tw:inline-block tw:whitespace-nowrap tw:px-2 tw:py-0.5 tw:text-[0.8125rem] tw:font-semibold {{ $categorias[$cat]['tono'] }}">{{ $cat }}</span>
                            </td>
                            <td class="{{ $td }} {{ $num }}">{{ $m['cantidad_colegiaturas'] ?? 0 }}</td>
                            <td class="{{ $td }} {{ $num }}">{{ $dinero($m['importe'] ?? 0) }}</td>
                            <td class="{{ $td }} {{ $num }} {{ ($m['recargo'] ?? 0) > 0 ? 'tw:text-danger-600' : 'tw:text-slate-400' }}">{{ $dinero($m['recargo'] ?? 0) }}</td>
                            <td class="{{ $td }} {{ $num }} tw:font-semibold tw:text-slate-900">{{ $dinero($m['total'] ?? 0) }}</td>
                            <td class="{{ $td }} tw:whitespace-nowrap tw:text-slate-700">{{ $m['usuario'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="tw:px-4 tw:py-10 tw:text-center tw:text-slate-600">
                                El archivo no contiene movimientos. Verifica que el reporte de caja abarque el periodo correcto y vuelve a exportarlo.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="filaSinResultados" hidden>
                        <td colspan="10" class="tw:px-4 tw:py-10 tw:text-center tw:text-slate-600">
                            Ningún movimiento coincide. Borra la búsqueda o elige «Todos».
                        </td>
                    </tr>
                </tbody>
                @if ($movs->isNotEmpty())
                    <tfoot class="tw:sticky tw:bottom-0">
                        <tr class="tw:bg-slate-100 tw:font-semibold tw:text-slate-900">
                            <td colspan="6" class="tw:border-t-2 tw:border-slate-300 tw:px-4 tw:py-3">Total de lo mostrado</td>
                            <td class="tw:border-t-2 tw:border-slate-300 tw:px-4 tw:py-3 {{ $num }}" id="sumImporte">{{ $dinero($movs->sum('importe')) }}</td>
                            <td class="tw:border-t-2 tw:border-slate-300 tw:px-4 tw:py-3 {{ $num }}" id="sumRecargo">{{ $dinero($movs->sum('recargo')) }}</td>
                            <td class="tw:border-t-2 tw:border-slate-300 tw:px-4 tw:py-3 {{ $num }}" id="sumTotal">{{ $dinero($movs->sum('total')) }}</td>
                            <td class="tw:border-t-2 tw:border-slate-300"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>

    @else

    {{-- ===================== ANTES DE SUBIR UN ARCHIVO ===================== --}}
    <section class="{{ \App\View\Ui::PANEL }} tw:p-6">
        <h2 class="tw:m-0 tw:text-[1.125rem] tw:font-semibold tw:text-slate-900">Qué obtendrás</h2>
        <ul class="tw:m-0 tw:mt-3 tw:grid tw:list-none tw:grid-cols-1 tw:gap-4 tw:p-0 tw:text-[0.9375rem] tw:text-slate-700 tw:md:grid-cols-3">
            <li class="tw:border-t-2 tw:border-brand-700 tw:pt-3"><span class="tw:block tw:font-semibold tw:text-slate-900">Total cobrado</span>La suma de todos los recibos del reporte, con los recargos incluidos.</li>
            <li class="tw:border-t-2 tw:border-brand-700 tw:pt-3"><span class="tw:block tw:font-semibold tw:text-slate-900">Desglose por concepto</span>Cuánto corresponde a colegiaturas, exámenes y otros cobros.</li>
            <li class="tw:border-t-2 tw:border-brand-700 tw:pt-3"><span class="tw:block tw:font-semibold tw:text-slate-900">Cada movimiento</span>Recibo, fecha, concepto, importe y quién lo cobró, con búsqueda.</li>
        </ul>
    </section>

    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Al enviar: evitar doble envío y avisar que se está procesando
    const form = document.getElementById('formQrp');
    const boton = document.getElementById('btnAnalizar');
    form?.addEventListener('submit', e => {
        const textoAlumno = document.getElementById('buscarAlumno');
        if (textoAlumno?.value.trim() && !document.getElementById('idAlumno').value) {
            e.preventDefault();
            textoAlumno.setCustomValidity('Elige al alumno de la lista, o borra el campo.');
            textoAlumno.reportValidity();
            textoAlumno.addEventListener('input', () => textoAlumno.setCustomValidity(''), { once: true });
            return;
        }
        if (!document.getElementById('archivo_qrp')?.files.length) return;
        boton.disabled = true;
        boton.innerHTML = '<span class="tw:inline-block tw:size-4 tw:animate-spin tw:rounded-full tw:border-2 tw:border-white/40 tw:border-t-white" aria-hidden="true"></span> Analizando…';
    });

    // Buscador del alumno: guarda su id en el campo oculto id_alumno
    (() => {
        const input = document.getElementById('buscarAlumno');
        const oculto = document.getElementById('idAlumno');
        const lista = document.getElementById('listaAlumnos');
        if (!input) return;
        const url = @json(route('estado_cuenta.buscar_alumno'));
        let opciones = [], activa = -1, espera = null, consulta = 0;

        const cerrar = () => { lista.hidden = true; input.setAttribute('aria-expanded', 'false'); activa = -1; };
        const mensaje = texto => {
            lista.innerHTML = '';
            const li = document.createElement('li');
            li.className = 'tw:px-3 tw:py-2 tw:text-[0.875rem] tw:text-slate-600';
            li.textContent = texto;
            lista.append(li);
            lista.hidden = false;
        };
        const marcar = i => {
            activa = i;
            [...lista.children].forEach((li, j) => {
                li.setAttribute('aria-selected', j === i);
                li.classList.toggle('tw:bg-brand-50', j === i);
            });
            lista.children[i]?.scrollIntoView({ block: 'nearest' });
        };
        const elegir = a => {
            oculto.value = a.idAlumno;
            input.value = [a.nombre, a.numeroControl, a.grupo].filter(Boolean).join(' · ');
            cerrar();
        };
        const pintar = alumnos => {
            opciones = alumnos;
            if (!alumnos.length) return mensaje('No se encontró ningún alumno.');
            lista.innerHTML = '';
            alumnos.forEach((a, i) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.className = 'tw:cursor-pointer tw:border-b tw:border-slate-100 tw:px-3 tw:py-2 tw:hover:bg-slate-50';
                const nombre = document.createElement('span');
                nombre.className = 'tw:block tw:font-semibold tw:text-slate-900';
                nombre.textContent = a.nombre;
                const datos = document.createElement('span');
                datos.className = 'tw:block tw:text-[0.8125rem] tw:text-slate-600';
                datos.textContent = [a.numeroControl ? 'Matrícula ' + a.numeroControl : 'Sin matrícula', a.grupo ? 'Grupo ' + a.grupo : ''].filter(Boolean).join(' · ');
                li.append(nombre, datos);
                li.addEventListener('mousedown', e => { e.preventDefault(); elegir(a); });
                lista.append(li);
            });
            lista.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            marcar(-1);
        };

        input.addEventListener('input', () => {
            oculto.value = '';   // si cambia el texto, la elección anterior ya no vale
            clearTimeout(espera);
            const q = input.value.trim();
            if (q.length < 2) { opciones = []; return cerrar(); }
            espera = setTimeout(async () => {
                const n = ++consulta;
                mensaje('Buscando…');
                try {
                    const r = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                    const d = await r.json();
                    if (n !== consulta) return;
                    d.success === false && !d.alumnos?.length ? mensaje(d.message || 'No se pudo buscar.') : pintar(d.alumnos || []);
                } catch {
                    if (n === consulta) mensaje('No se pudo buscar. Intenta de nuevo.');
                }
            }, 300);
        });
        input.addEventListener('keydown', e => {
            if (lista.hidden || !opciones.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); marcar(Math.min(activa + 1, opciones.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activa - 1, 0)); }
            else if (e.key === 'Enter' && activa >= 0) { e.preventDefault(); elegir(opciones[activa]); }
            else if (e.key === 'Escape') cerrar();
        });
        input.addEventListener('blur', () => setTimeout(cerrar, 100));
    })();

    const filas = [...document.querySelectorAll('.fila-mov')];
    if (!filas.length) return;

    const moneda = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    const sinAcentos = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const buscar = document.getElementById('buscarMovimiento');
    let filtro = '';

    function aplicar() {
        const q = sinAcentos(buscar.value.trim());
        let n = 0, importe = 0, recargo = 0, total = 0;
        filas.forEach(f => {
            const ok = (!filtro || f.dataset.categoria === filtro) && (!q || f.dataset.busqueda.includes(q));
            f.hidden = !ok;
            if (ok) {
                n++;
                importe += +f.dataset.importe;
                recargo += +f.dataset.recargo;
                total += +f.dataset.total;
            }
        });
        document.getElementById('lblConteo').textContent = `Mostrando ${n} de ${filas.length}`;
        document.getElementById('sumImporte').textContent = moneda.format(importe);
        document.getElementById('sumRecargo').textContent = moneda.format(recargo);
        document.getElementById('sumTotal').textContent = moneda.format(total);
        document.getElementById('filaSinResultados').hidden = n > 0;
    }

    function elegir(valor) {
        filtro = valor;
        document.querySelectorAll('.btn-filtro').forEach(b => {
            const activo = b.dataset.filtro === valor;
            b.classList.toggle('activa', activo);
            b.setAttribute('aria-pressed', activo);
        });
        document.querySelectorAll('.fila-desglose').forEach(r => r.classList.toggle('activa', !!valor && r.dataset.filtro === valor));
        aplicar();
    }

    document.querySelectorAll('.btn-filtro').forEach(b => b.addEventListener('click', () => elegir(b.dataset.filtro)));

    // Las filas del desglose también filtran; un segundo clic regresa a "Todos"
    document.querySelectorAll('.fila-desglose').forEach(r => {
        const accion = () => {
            elegir(filtro === r.dataset.filtro ? '' : r.dataset.filtro);
            document.getElementById('tablaMovimientos').scrollIntoView({ behavior: 'smooth', block: 'start' });
        };
        r.addEventListener('click', accion);
        r.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); accion(); } });
    });

    buscar.addEventListener('input', aplicar);
});
</script>

@endsection

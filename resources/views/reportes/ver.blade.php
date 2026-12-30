@extends('layouts.app')

@section('content')

@php
    $filtros = $reporte['filtros'] ?? [];
    $card  = 'tw:border tw:border-slate-200 tw:bg-white tw:shadow-card';
    $label = 'tw:mb-1.5 tw:block tw:text-[0.8125rem] tw:font-medium tw:text-slate-700';
    $input = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-white tw:px-3 tw:text-sm tw:text-slate-900 tw:shadow-xs tw:outline-none tw:transition tw:focus:border-brand-500 tw:focus:ring-4 tw:focus:ring-brand-500/10';
    $seg   = 'tw:h-10 tw:cursor-pointer tw:border-0 tw:bg-transparent tw:px-5 tw:text-sm tw:font-medium tw:text-slate-600 tw:transition tw:aria-pressed:bg-brand-700 tw:aria-pressed:text-white tw:aria-pressed:font-semibold';
    $btn   = 'tw:h-10 tw:cursor-pointer tw:border tw:px-4 tw:text-sm tw:font-medium tw:transition';
    $th    = 'tw:sticky tw:top-0 tw:z-10 tw:cursor-pointer tw:select-none tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2.5 tw:align-bottom tw:leading-tight tw:text-left tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500';
@endphp

<div class="tw:mx-auto tw:max-w-[1400px] tw:px-4 tw:py-6 tw:sm:px-6">
    <nav class="tw:mb-3 tw:text-sm" aria-label="Ruta">
        <a href="{{ route('reportes.index') }}" class="tw:text-brand-700 tw:no-underline tw:hover:underline">Reportes</a>
        <span class="tw:text-slate-400"> / {{ $seccion }}</span>
    </nav>
    <header class="tw:mb-5">
        <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">{{ $reporte['titulo'] }}</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">{{ $reporte['descripcion'] }}</p>
    </header>

    {{-- Filtros --}}
    <section class="{{ $card }} tw:mb-5 tw:p-4" aria-label="Filtros">
        <div class="tw:flex tw:flex-wrap tw:items-end tw:gap-4">
            @if(in_array('plantel', $filtros))
            <div>
                <span class="{{ $label }}">Plantel</span>
                <div class="tw:inline-flex tw:border tw:border-slate-200" role="group" aria-label="Plantel">
                    <button type="button" class="{{ $seg }}" data-plantel="2" aria-pressed="true">BTI</button>
                    <button type="button" class="{{ $seg }}" data-plantel="3" aria-pressed="false">BGNE</button>
                </div>
            </div>
            @endif
            @if(in_array('grupo', $filtros))
            <div class="tw:min-w-[220px]">
                <label for="fGrupo" class="{{ $label }}">Grupo</label>
                <select id="fGrupo" class="{{ $input }}">
                    <option value="">{{ in_array('plantel', $filtros) ? 'Todos los grupos activos' : 'Cargando grupos…' }}</option>
                </select>
            </div>
            @endif
            @if(in_array('periodo', $filtros))
            <div class="tw:min-w-[180px]" id="cajaPeriodo">
                <label for="fPeriodo" class="{{ $label }}">Periodo</label>
                <select id="fPeriodo" class="{{ $input }}">
                    <option value="p1">1er parcial</option>
                    <option value="p2">2do parcial</option>
                    <option value="p3">3er parcial</option>
                    <option value="semestral">Semestral</option>
                    @if(in_array('grupo', $filtros))<option value="final">Calificación final</option>@endif
                </select>
            </div>
            @endif
            @if(in_array('fechas', $filtros))
            <div>
                <label for="fDesde" class="{{ $label }}">Desde</label>
                <input type="date" id="fDesde" class="{{ $input }}">
            </div>
            <div>
                <label for="fHasta" class="{{ $label }}">Hasta</label>
                <input type="date" id="fHasta" class="{{ $input }}">
            </div>
            @endif
            @if(in_array('docente', $filtros))
            <div class="tw:min-w-[240px]">
                <label for="fDocente" class="{{ $label }}">Docente</label>
                <select id="fDocente" class="{{ $input }}"><option value="">Todos los docentes</option></select>
            </div>
            @endif
            @if(in_array('terminados', $filtros))
            <label class="tw:flex tw:h-10 tw:cursor-pointer tw:items-center tw:gap-2 tw:text-sm tw:text-slate-700">
                <input type="checkbox" id="fTerminados"> Incluir grupos terminados
            </label>
            @endif
            <div class="tw:ml-auto tw:flex tw:gap-2">
                <button type="button" id="btnGenerar" class="{{ $btn }} tw:border-brand-700 tw:bg-brand-700 tw:text-white tw:hover:bg-brand-800">Generar</button>
                <button type="button" id="btnExcel" class="{{ $btn }} tw:border-slate-200 tw:bg-white tw:text-slate-700 tw:hover:bg-slate-50" disabled>Exportar a Excel</button>
            </div>
        </div>
    </section>

    <div id="repEstado" class="{{ $card }} tw:p-6 tw:text-sm tw:text-slate-500">
        {{ in_array('grupo', $filtros) && !in_array('plantel', $filtros) ? 'Elige el grupo y presiona Generar.' : 'Generando el reporte…' }}
    </div>

    <div id="repResultado" hidden>
        <div class="tw:mb-1 tw:text-[0.9375rem] tw:font-semibold tw:text-slate-900" id="repTitulo"></div>
        <div class="tw:mb-4 tw:text-sm tw:text-slate-500" id="repSubtitulo"></div>
        <div id="repResumen" class="tw:mb-4 tw:grid tw:grid-cols-2 tw:gap-3 tw:md:grid-cols-4"></div>
        <div id="repAvisos" class="tw:mb-4 tw:text-xs tw:text-slate-500"></div>
        <section class="{{ $card }}">
            <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:border-b tw:border-slate-200 tw:p-3">
                <input type="search" id="repBuscar" class="{{ $input }} tw:max-w-[320px]" placeholder="Buscar en la tabla" aria-label="Buscar en la tabla">
                <span id="repConteo" class="tw:text-sm tw:text-slate-500"></span>
            </div>
            <div class="tw:max-h-[70vh] tw:overflow-auto">
                <table class="tw:w-full tw:border-collapse tw:text-sm">
                    <thead><tr id="repCabecera"></tr></thead>
                    <tbody id="repCuerpo"></tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    const CLAVE = @json($clave);
    const FILTROS = @json($filtros);
    const URL_DATOS = @json(route('reportes.datos', $clave));
    const URL_EXCEL = @json(route('reportes.excel', $clave));
    const URL_OPCIONES = @json(route('reportes.opciones'));
    const TH = @json($th);
    const tiene = f => FILTROS.includes(f);
    const $ = id => document.getElementById(id);

    let plantel = '2', datos = null, orden = { clave: null, asc: true }, opciones = null;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function iso(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
    function fmtFecha(v) {
        const p = String(v || '').slice(0, 10).split('-');
        return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : esc(v);
    }
    function fmt(v, tipo) {
        if (v === null || v === undefined || v === '') return '<span class="tw:text-slate-400">—</span>';
        if (tipo === 'porcentaje' && typeof v === 'number') return v.toFixed(1) + '%';
        if (tipo === 'fecha') return fmtFecha(v);
        if (tipo === 'numero' && typeof v === 'number') return Number.isInteger(v) ? String(v) : v.toFixed(1);
        return esc(v);
    }

    function params() {
        const p = new URLSearchParams();
        if (tiene('plantel')) p.set('plantel', plantel);
        if (tiene('grupo') && $('fGrupo').value) p.set('grupo', $('fGrupo').value);
        if (tiene('periodo') && !$('cajaPeriodo').hidden) p.set('periodo', $('fPeriodo').value);
        if (tiene('fechas')) {
            if ($('fDesde').value) p.set('desde', $('fDesde').value);
            if ($('fHasta').value) p.set('hasta', $('fHasta').value);
        }
        if (tiene('docente') && $('fDocente').value) p.set('docente', $('fDocente').value);
        if (tiene('terminados') && $('fTerminados').checked) p.set('terminados', '1');
        return p;
    }

    // Periodo: solo BTI tiene parciales (BGNE es calificación final)
    function actualizarPeriodo() {
        if (!tiene('periodo')) return;
        let esBgne = plantel === '3';
        if (tiene('grupo') && !tiene('plantel') && opciones) {
            const g = opciones.grupos.find(x => String(x.id) === $('fGrupo').value);
            esBgne = g ? Number(g.plantel) === 3 : false;
        }
        $('cajaPeriodo').hidden = esBgne;
    }

    function pintarGrupos() {
        if (!tiene('grupo') || !opciones) return;
        const sel = $('fGrupo');
        const porPlantel = tiene('plantel');
        const lista = opciones.grupos.filter(g => porPlantel ? (String(g.plantel) === plantel && g.activo) : true);
        const nombre = { 2: 'BTI', 3: 'BGNE', 1: 'INF' };
        sel.innerHTML = (porPlantel ? '<option value="">Todos los grupos activos</option>' : '<option value="">Elige el grupo</option>') +
            lista.map(g => `<option value="${g.id}">${esc(g.clave)}${porPlantel ? '' : ' · ' + (nombre[g.plantel] || '')}${g.activo ? '' : ' (terminado)'}</option>`).join('');
    }

    async function cargarOpciones() {
        if (!tiene('grupo') && !tiene('docente')) return;
        try {
            const r = await fetch(URL_OPCIONES, { headers: { Accept: 'application/json' } });
            opciones = await r.json();
            if (!opciones.success) throw new Error();
        } catch (e) {
            opciones = { grupos: [], docentes: [] };
        }
        pintarGrupos();
        if (tiene('docente')) {
            $('fDocente').innerHTML = '<option value="">Todos los docentes</option>' +
                opciones.docentes.map(d => `<option value="${d.id}">${esc(d.nombre)}</option>`).join('');
        }
        actualizarPeriodo();
    }

    function estado(msg, error) {
        $('repResultado').hidden = true;
        $('repEstado').hidden = false;
        $('repEstado').innerHTML = error ? `<span class="tw:text-danger-600">${esc(msg)}</span>` : esc(msg);
    }

    async function generar() {
        if (tiene('grupo') && !tiene('plantel') && !$('fGrupo').value) { estado('Elige el grupo.', true); return; }
        estado('Generando el reporte…');
        $('btnExcel').disabled = true;
        try {
            const r = await fetch(URL_DATOS + '?' + params().toString(), { headers: { Accept: 'application/json' } });
            const d = await r.json().catch(() => ({}));
            if (!r.ok || !d.success) { estado(d.error || (d.errors ? Object.values(d.errors)[0][0] : 'No se pudo generar el reporte.'), true); return; }
            datos = d;
            orden = { clave: null, asc: true };
            pintar();
            $('btnExcel').disabled = false;
        } catch (e) {
            estado('No se pudo conectar con el servidor.', true);
        }
    }

    function pintar() {
        $('repEstado').hidden = true;
        $('repResultado').hidden = false;
        $('repTitulo').textContent = datos.titulo || '';
        $('repSubtitulo').textContent = datos.subtitulo || '';
        $('repResumen').innerHTML = (datos.resumen || []).map(r =>
            `<div class="tw:border tw:border-slate-200 tw:bg-white tw:p-3">
                <div class="tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500">${esc(r.titulo)}</div>
                <div class="tw:mt-1 tw:text-lg tw:font-bold tw:text-slate-900">${esc(r.valor)}</div>
            </div>`).join('');
        $('repAvisos').innerHTML = (datos.avisos || []).map(a => `<p class="tw:m-0 tw:mb-1">${esc(a)}</p>`).join('');
        // Números: cabecera en varias líneas con ancho fijo (nombres de materia largos). Texto: una sola línea.
        $('repCabecera').innerHTML = datos.columnas.map(c => {
            const num = c.tipo === 'numero' || c.tipo === 'porcentaje';
            const clase = num ? ' tw:text-right tw:min-w-[5.5rem] tw:max-w-[8rem]' : ' tw:whitespace-nowrap';
            return `<th class="${TH}${clase}" title="${esc(c.titulo)}" data-clave="${esc(c.clave)}" aria-sort="none">${esc(c.titulo)}<span class="flecha"></span></th>`;
        }).join('');
        pintarFilas();
    }

    function pintarFilas() {
        const q = $('repBuscar').value.trim().toLowerCase();
        const cols = datos.columnas;
        let filas = datos.filas;
        if (q) filas = filas.filter(f => cols.some(c => String(f[c.clave] ?? '').toLowerCase().includes(q)));
        if (orden.clave) {
            filas = [...filas].sort((a, b) => {
                const x = a[orden.clave], y = b[orden.clave];
                if (x == null && y == null) return 0;
                if (x == null) return 1;
                if (y == null) return -1;
                const r = typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), 'es', { numeric: true });
                return orden.asc ? r : -r;
            });
        }
        const limite = datos.resaltar_menor_a;
        $('repCuerpo').innerHTML = filas.length ? filas.map(f => '<tr class="tw:border-b tw:border-slate-100 tw:hover:bg-slate-50">' + cols.map(c => {
            const v = f[c.clave];
            const der = c.tipo === 'numero' || c.tipo === 'porcentaje';
            const rojo = limite != null && typeof v === 'number' && c.tipo === 'numero' && c.clave.startsWith('m') && v < limite;
            const unaLinea = ['alumno', 'docente', 'grupo', 'usuario'].includes(c.clave);
            return `<td class="tw:px-3 tw:py-2${der ? ' tw:text-right tw:tabular-nums' : ''}${unaLinea ? ' tw:whitespace-nowrap' : ''}${rojo ? ' tw:font-semibold tw:text-danger-600' : ' tw:text-slate-700'}">${fmt(v, c.tipo)}</td>`;
        }).join('') + '</tr>').join('')
            : `<tr><td colspan="${cols.length}" class="tw:px-3 tw:py-6 tw:text-center tw:text-slate-500">${q ? 'Nada coincide con la búsqueda.' : 'Sin datos para estos filtros.'}</td></tr>`;
        $('repConteo').textContent = `${filas.length} de ${datos.filas.length} ${datos.filas.length === 1 ? 'fila' : 'filas'}`;
        document.querySelectorAll('#repCabecera th').forEach(th => {
            const activo = th.dataset.clave === orden.clave;
            th.setAttribute('aria-sort', activo ? (orden.asc ? 'ascending' : 'descending') : 'none');
            th.querySelector('.flecha').textContent = activo ? (orden.asc ? ' ▲' : ' ▼') : '';
        });
    }

    async function excel() {
        const btn = $('btnExcel');
        btn.disabled = true;
        const texto = btn.textContent;
        btn.textContent = 'Generando…';
        try {
            const r = await fetch(URL_EXCEL + '?' + params().toString());
            if (!r.ok) {
                const d = await r.json().catch(() => ({}));
                throw new Error(d.error || 'No se pudo generar el Excel.');
            }
            const blob = await r.blob();
            const nombre = ((r.headers.get('Content-Disposition') || '').match(/filename="?([^"]+)"?/) || [])[1] || `reporte_${CLAVE}.xlsx`;
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = nombre;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        } catch (e) {
            alert(e.message);
        } finally {
            btn.textContent = texto;
            btn.disabled = false;
        }
    }

    // Eventos
    document.querySelectorAll('[data-plantel]').forEach(b => b.addEventListener('click', () => {
        plantel = b.dataset.plantel;
        document.querySelectorAll('[data-plantel]').forEach(x => x.setAttribute('aria-pressed', String(x === b)));
        pintarGrupos();
        actualizarPeriodo();
        generar();
    }));
    if (tiene('grupo')) $('fGrupo').addEventListener('change', actualizarPeriodo);
    $('btnGenerar').addEventListener('click', generar);
    $('btnExcel').addEventListener('click', excel);
    $('repBuscar').addEventListener('input', () => datos && pintarFilas());
    $('repCabecera').addEventListener('click', e => {
        const th = e.target.closest('th');
        if (!th) return;
        orden = { clave: th.dataset.clave, asc: orden.clave === th.dataset.clave ? !orden.asc : true };
        pintarFilas();
    });

    if (tiene('fechas')) {
        const hoy = new Date();
        const dias = CLAVE === 'altas_bajas' ? 89 : 29;
        $('fHasta').value = iso(hoy);
        $('fDesde').value = iso(new Date(hoy.getTime() - dias * 86400000));
    }

    cargarOpciones().then(() => {
        // Los que piden un grupo concreto esperan a que se elija; los demás se generan al entrar
        if (!(tiene('grupo') && !tiene('plantel'))) generar();
    });
})();
</script>
@endsection

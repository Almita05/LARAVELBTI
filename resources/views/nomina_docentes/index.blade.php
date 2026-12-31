@extends('layouts.app')

@section('content')

@php
    $card  = 'tw:border tw:border-slate-200 tw:bg-white tw:shadow-card';
    $btn   = 'tw:inline-flex tw:h-10 tw:cursor-pointer tw:items-center tw:gap-2 tw:border tw:px-4 tw:text-sm tw:font-medium tw:transition tw:disabled:cursor-not-allowed tw:disabled:opacity-50';
    $input = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-white tw:px-3 tw:text-sm tw:text-slate-900 tw:shadow-xs tw:outline-none tw:transition tw:focus:border-brand-500 tw:focus:ring-4 tw:focus:ring-brand-500/10';
@endphp

<style>
    .nom-tabla { border-collapse: separate; border-spacing: 0; font-size: 0.8125rem; }
    .nom-tabla th, .nom-tabla td { border-bottom: 1px solid #e2e8f0; border-right: 1px solid #f1f5f9; padding: 0.375rem 0.5rem; white-space: nowrap; }
    .nom-tabla thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #475569; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; text-align: center; }
    .nom-tabla .col-doc { position: sticky; left: 0; z-index: 1; background: #fff; text-align: left; min-width: 260px; font-weight: 600; color: #0f172a; }
    .nom-tabla thead .col-doc { z-index: 3; background: #f8fafc; }
    .nom-tabla .dia { text-align: center; min-width: 2.75rem; color: #0f172a; font-variant-numeric: tabular-nums; }
    .nom-tabla .finde { background: #eef4fb; }
    .nom-tabla .num { text-align: right; font-variant-numeric: tabular-nums; }
    .nom-tabla .h-bgne { background: #e6f4f3; }
    .nom-tabla .h-bti { background: #fdeee6; }
    .nom-tabla .incompleto { color: #b45309; font-weight: 600; }
    .nom-tabla .falta { color: #dc2626; }
    .nom-tabla .neto { font-weight: 700; color: #0f172a; }
    .nom-tabla tfoot td { position: sticky; bottom: 0; background: #fdf4ff; font-weight: 700; border-top: 2px solid #e9d5ff; }
    .nom-tabla tfoot .col-doc { background: #fdf4ff; z-index: 2; }
    .nom-in { width: 5.5rem; height: 1.875rem; border: 1px solid #e2e8f0; padding: 0 0.375rem; text-align: right; font-variant-numeric: tabular-nums; background: #fff; }
    .nom-in:focus { outline: none; border-color: var(--color-brand-500, #3b82f6); box-shadow: 0 0 0 3px rgb(59 130 246 / 0.12); }
    .nom-in.guardando { background: #fefce8; }
    .nom-in.guardado { background: #f0fdf4; }
    .nom-in.error { border-color: #dc2626; background: #fef2f2; }
</style>

<div class="tw:px-4 tw:py-6 tw:sm:px-6">
    <header class="tw:mb-5 tw:flex tw:flex-wrap tw:items-start tw:justify-between tw:gap-4">
        <div>
            <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">Nómina Docente</h1>
            <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Horas reales del biométrico por quincena (BGNE y BTI) por la tarifa por hora de cada docente.</p>
        </div>
        <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
            <div class="tw:flex tw:items-center tw:border tw:border-slate-200 tw:bg-white">
                <button type="button" id="nAnterior" class="tw:h-10 tw:w-10 tw:cursor-pointer tw:border-0 tw:bg-transparent tw:text-slate-600 tw:hover:bg-slate-50" aria-label="Quincena anterior">
                    <i data-lucide="chevron-left" class="tw:size-4"></i>
                </button>
                <span id="nPeriodo" class="tw:min-w-[190px] tw:px-2 tw:text-center tw:text-sm tw:font-medium tw:text-slate-800"></span>
                <button type="button" id="nSiguiente" class="tw:h-10 tw:w-10 tw:cursor-pointer tw:border-0 tw:bg-transparent tw:text-slate-600 tw:hover:bg-slate-50" aria-label="Quincena siguiente">
                    <i data-lucide="chevron-right" class="tw:size-4"></i>
                </button>
            </div>
            <button type="button" id="nExcel" class="{{ $btn }} tw:border-brand-700 tw:bg-brand-700 tw:text-white tw:hover:bg-brand-800">
                <i data-lucide="file-spreadsheet" class="tw:size-4"></i> Descargar Excel
            </button>
            <button type="button" id="nRecargar" class="{{ $btn }} tw:border-slate-200 tw:bg-white tw:text-slate-700 tw:hover:bg-slate-50" aria-label="Recalcular">
                <i data-lucide="refresh-cw" class="tw:size-4"></i>
            </button>
        </div>
    </header>

    <div id="nAvisos" class="tw:mb-4 tw:border tw:border-amber-200 tw:bg-amber-50 tw:p-3 tw:text-sm tw:text-amber-900" hidden></div>

    <div class="tw:mb-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
        <div class="tw:w-full tw:max-w-xs">
            <label for="nBuscar" class="tw:sr-only">Buscar docente</label>
            <input type="search" id="nBuscar" class="{{ $input }}" placeholder="Buscar docente…" maxlength="80">
        </div>
        <p class="tw:m-0 tw:text-xs tw:text-slate-500">
            La tarifa (C) es de cada docente y vale para BGNE y BTI en todas las quincenas. EXTRA se suma y GAST se resta solo en esta quincena.
            <span class="tw:text-amber-700 tw:font-semibold">Ámbar</span>: dio menos horas de las programadas.
            <span class="tw:text-red-600">—</span>: tenía clase y no hay horas.
        </p>
    </div>

    <div id="nEstado" class="{{ $card }} tw:p-6 tw:text-sm tw:text-slate-500">Cargando…</div>

    <section id="nResultado" class="{{ $card }}" hidden>
        <div class="tw:max-h-[72vh] tw:overflow-auto">
            <table class="nom-tabla tw:w-full">
                <thead id="nCabeza"></thead>
                <tbody id="nCuerpo"></tbody>
                <tfoot id="nPie"></tfoot>
            </table>
        </div>
    </section>
</div>

<script>
(function () {
    const URL_DATOS = @json(route('nomina_docentes.datos'));
    const URL_EXCEL = @json(route('nomina_docentes.excel'));
    const URL_BASE = @json(url('/nomina_docentes'));
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const $ = id => document.getElementById(id);
    const LETRA = ['D', 'L', 'M', 'M', 'J', 'V', 'S'];
    const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

    let periodo = quincenaDe(new Date());
    let datos = null;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function iso(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
    function deIso(s) { const [a, m, d] = s.split('-').map(Number); return new Date(a, m - 1, d); }
    function horas(h) { h = Number(h) || 0; return h ? h.toFixed(2) : ''; }
    function centavos(v) { return Math.round((Number(v) || 0) * 100) / 100; }

    // Quincenas: del 1 al 15 y del 16 al último día del mes
    function quincenaDe(d) {
        const a = d.getFullYear(), m = d.getMonth();
        return d.getDate() <= 15
            ? { ini: new Date(a, m, 1), fin: new Date(a, m, 15) }
            : { ini: new Date(a, m, 16), fin: new Date(a, m + 1, 0) };
    }
    function moverQuincena(paso) {
        const ref = paso < 0 ? new Date(periodo.ini.getFullYear(), periodo.ini.getMonth(), periodo.ini.getDate() - 1)
                             : new Date(periodo.fin.getFullYear(), periodo.fin.getMonth(), periodo.fin.getDate() + 1);
        periodo = quincenaDe(ref);
        cargar();
    }
    function etiquetaPeriodo() {
        const f = d => `${d.getDate()} ${MESES[d.getMonth()]} ${d.getFullYear()}`;
        $('nPeriodo').textContent = `${f(periodo.ini)} – ${f(periodo.fin)}`;
    }
    function params() { return new URLSearchParams({ fecha_inicio: iso(periodo.ini), fecha_fin: iso(periodo.fin) }); }

    async function cargar() {
        etiquetaPeriodo();
        $('nEstado').hidden = false;
        $('nEstado').textContent = 'Calculando nómina…';
        $('nResultado').hidden = true;
        $('nAvisos').hidden = true;
        try {
            const r = await fetch(`${URL_DATOS}?${params()}`, { headers: { Accept: 'application/json' } });
            const d = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(d.error || d.message || 'No se pudo calcular la nómina.');
            datos = d;
            pintar();
        } catch (e) {
            $('nEstado').textContent = e.message;
        }
    }

    function pintar() {
        const fechas = datos.fechas.map(deIso);
        const finde = f => f.getDay() === 0 || f.getDay() === 6;

        $('nCabeza').innerHTML = `<tr>
            <th class="col-doc" scope="col">Docente</th>
            ${fechas.map(f => `<th scope="col" class="${finde(f) ? 'finde' : ''}">${LETRA[f.getDay()]}<br><span class="tw:text-slate-400">${f.getDate()}</span></th>`).join('')}
            <th scope="col" class="h-bgne">H. BGNE</th><th scope="col" class="h-bti">H. BTI</th><th scope="col">H. Total</th>
            <th scope="col" title="Tarifa por hora">C</th><th scope="col">Importe</th>
            <th scope="col">Extra</th><th scope="col">Pgo. bruto</th><th scope="col">Gast</th><th scope="col">Neto</th>
        </tr>`;

        $('nCuerpo').innerHTML = datos.docentes.map(d => `<tr data-id="${d.id_docente}" data-nombre="${esc(d.docente.toLowerCase())}">
            <td class="col-doc">${esc(d.docente)}${d.sin_biometrico ? ' <span class="tw:ml-1 tw:text-[0.6875rem] tw:font-medium tw:text-red-600" title="Sin ID biométrico">sin biométrico</span>' : ''}</td>
            ${d.dias.map((x, i) => celdaDia(x, finde(fechas[i]))).join('')}
            <td class="num h-bgne">${horas(d.horas_bgne) || '0.00'}</td>
            <td class="num h-bti">${horas(d.horas_bti) || '0.00'}</td>
            <td class="num" title="Programadas: ${horas(d.horas_programadas) || 0}">${horas(d.horas_total) || '0.00'}</td>
            <td><input class="nom-in" data-campo="tarifa" inputmode="decimal" value="${d.tarifa.toFixed(2)}" aria-label="Tarifa por hora de ${esc(d.docente)}"></td>
            <td class="num" data-v="importe">${dinero.format(d.importe)}</td>
            <td><input class="nom-in" data-campo="extra" inputmode="decimal" value="${d.extra.toFixed(2)}" aria-label="Extra de ${esc(d.docente)}"></td>
            <td class="num" data-v="bruto">${dinero.format(d.bruto)}</td>
            <td><input class="nom-in" data-campo="gastos" inputmode="decimal" value="${d.gastos.toFixed(2)}" aria-label="Gastos de ${esc(d.docente)}"></td>
            <td class="num neto" data-v="neto">${dinero.format(d.neto)}</td>
        </tr>`).join('') || `<tr><td class="col-doc tw:text-slate-500" colspan="${fechas.length + 10}">No hay docentes con clases en esta quincena.</td></tr>`;

        pintarTotales();

        const avisos = datos.avisos || [];
        $('nAvisos').innerHTML = avisos.map(a => `<p class="tw:m-0">${esc(a)}</p>`).join('');
        $('nAvisos').hidden = !avisos.length;
        $('nEstado').hidden = true;
        $('nResultado').hidden = false;
        filtrar();
    }

    function celdaDia(x, esFinde) {
        const real = (Number(x.bgne) || 0) + (Number(x.bti) || 0);
        const prog = Number(x.programadas) || 0;
        const clases = ['dia'];
        if (esFinde) clases.push('finde');
        let texto = horas(real);
        if (prog && !real) { texto = '—'; clases.push('falta'); }
        else if (prog && real < prog - 0.01) clases.push('incompleto');
        const titulo = prog || real ? `BGNE ${horas(x.bgne) || 0} · BTI ${horas(x.bti) || 0} · Programadas ${horas(prog) || 0}` : '';
        return `<td class="${clases.join(' ')}" ${titulo ? `title="${titulo}"` : ''}>${texto}</td>`;
    }

    function pintarTotales() {
        const t = datos.docentes.reduce((a, d) => {
            for (const k of ['horas_bgne', 'horas_bti', 'horas_total', 'importe', 'extra', 'bruto', 'gastos', 'neto']) a[k] += Number(d[k]) || 0;
            return a;
        }, { horas_bgne: 0, horas_bti: 0, horas_total: 0, importe: 0, extra: 0, bruto: 0, gastos: 0, neto: 0 });
        $('nPie').innerHTML = `<tr>
            <td class="col-doc">Total (${datos.docentes.length} docentes)</td>
            ${datos.fechas.map(() => '<td></td>').join('')}
            <td class="num">${t.horas_bgne.toFixed(2)}</td><td class="num">${t.horas_bti.toFixed(2)}</td><td class="num">${t.horas_total.toFixed(2)}</td>
            <td></td>
            <td class="num">${dinero.format(t.importe)}</td><td class="num">${dinero.format(t.extra)}</td>
            <td class="num">${dinero.format(t.bruto)}</td><td class="num">${dinero.format(t.gastos)}</td>
            <td class="num tw:text-red-700">${dinero.format(t.neto)}</td>
        </tr>`;
    }

    // Mismo cálculo que la API, para actualizar la fila al guardar sin recargar la tabla
    function recalcular(d) {
        d.importe = centavos((Number(d.horas_bgne) + Number(d.horas_bti)) * d.tarifa);
        d.bruto = centavos(d.importe + d.extra);
        d.neto = centavos(d.bruto - d.gastos);
        const tr = $('nCuerpo').querySelector(`tr[data-id="${d.id_docente}"]`);
        for (const k of ['importe', 'bruto', 'neto']) tr.querySelector(`[data-v="${k}"]`).textContent = dinero.format(d[k]);
        pintarTotales();
    }

    async function guardar(input) {
        const tr = input.closest('tr');
        const d = datos.docentes.find(x => String(x.id_docente) === tr.dataset.id);
        const campo = input.dataset.campo;
        const valor = input.value.trim().replace(/[$,\s]/g, '') || '0';
        const num = Number(valor);
        if (!Number.isFinite(num) || num < 0 || num > 999999.99) {
            input.classList.add('error');
            input.title = 'Escribe un número entre 0 y 999,999.99';
            return;
        }
        if (centavos(num) === d[campo]) { input.value = d[campo].toFixed(2); input.classList.remove('error'); return; }

        const esTarifa = campo === 'tarifa';
        const cuerpo = esTarifa
            ? { tarifa: centavos(num) }
            : { fecha_inicio: datos.fecha_inicio, fecha_fin: datos.fecha_fin, extra: d.extra, gastos: d.gastos, nota: d.nota || null, [campo]: centavos(num) };

        input.classList.remove('error', 'guardado');
        input.classList.add('guardando');
        try {
            const r = await fetch(`${URL_BASE}/${esTarifa ? 'tarifas' : 'ajustes'}/${d.id_docente}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify(cuerpo),
            });
            const res = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(res.error || res.message || 'No se pudo guardar.');
            d[campo] = centavos(num);
            input.value = d[campo].toFixed(2);
            input.title = '';
            input.classList.add('guardado');
            setTimeout(() => input.classList.remove('guardado'), 1200);
            recalcular(d);
        } catch (e) {
            input.classList.add('error');
            input.title = e.message;
        } finally {
            input.classList.remove('guardando');
        }
    }

    function filtrar() {
        const q = $('nBuscar').value.trim().toLowerCase();
        $('nCuerpo').querySelectorAll('tr[data-id]').forEach(tr => { tr.hidden = q && !tr.dataset.nombre.includes(q); });
    }

    $('nCuerpo').addEventListener('change', e => { if (e.target.matches('.nom-in')) guardar(e.target); });
    $('nCuerpo').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('.nom-in')) e.target.blur(); });
    $('nCuerpo').addEventListener('focusin', e => { if (e.target.matches('.nom-in')) e.target.select(); });
    $('nBuscar').addEventListener('input', filtrar);
    $('nAnterior').addEventListener('click', () => moverQuincena(-1));
    $('nSiguiente').addEventListener('click', () => moverQuincena(1));
    $('nRecargar').addEventListener('click', cargar);
    $('nExcel').addEventListener('click', async () => {
        const b = $('nExcel');
        b.disabled = true;
        try {
            const r = await fetch(`${URL_EXCEL}?${params()}`);
            if (!r.ok) {
                const d = await r.json().catch(() => ({}));
                throw new Error(d.error || d.message || 'No se pudo generar el Excel.');
            }
            const nombre = (r.headers.get('Content-Disposition') || '').match(/filename="?([^";]+)/)?.[1] || 'nomina_docentes.xlsx';
            const url = URL.createObjectURL(await r.blob());
            const a = Object.assign(document.createElement('a'), { href: url, download: nombre });
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Excel', text: e.message, confirmButtonColor: 'var(--color-brand-700)' });
        } finally {
            b.disabled = false;
        }
    });

    cargar();
})();
</script>
@endsection

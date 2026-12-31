@extends('layouts.app')

@section('content')

@php
    $card  = 'tw:border tw:border-slate-200 tw:bg-white tw:shadow-card';
    $label = 'tw:mb-1.5 tw:block tw:text-[0.8125rem] tw:font-medium tw:text-slate-700';
    $input = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-white tw:px-3 tw:text-sm tw:text-slate-900 tw:shadow-xs tw:outline-none tw:transition tw:focus:border-brand-500 tw:focus:ring-4 tw:focus:ring-brand-500/10';
    $btn   = 'tw:h-10 tw:cursor-pointer tw:border tw:px-4 tw:text-sm tw:font-medium tw:transition tw:disabled:cursor-not-allowed tw:disabled:opacity-50';
    $th    = 'tw:sticky tw:top-0 tw:z-10 tw:whitespace-nowrap tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2.5 tw:text-left tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500';
@endphp

<div class="tw:mx-auto tw:max-w-[1400px] tw:px-4 tw:py-6 tw:sm:px-6">
    <header class="tw:mb-5">
        <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">Bitácora de cambios</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Quién cambió qué y cuándo: altas, ediciones, bajas, calificaciones, pagos y asistencias.</p>
    </header>

    <section class="{{ $card }} tw:mb-5 tw:p-4" aria-label="Filtros">
        <form id="fForm" class="tw:flex tw:flex-wrap tw:items-end tw:gap-4">
            <div>
                <label for="fDesde" class="{{ $label }}">Desde</label>
                <input type="date" id="fDesde" class="{{ $input }}">
            </div>
            <div>
                <label for="fHasta" class="{{ $label }}">Hasta</label>
                <input type="date" id="fHasta" class="{{ $input }}">
            </div>
            <div class="tw:min-w-[200px]">
                <label for="fUsuario" class="{{ $label }}">Usuario</label>
                <select id="fUsuario" class="{{ $input }}"><option value="">Todos</option></select>
            </div>
            <div class="tw:min-w-[180px]">
                <label for="fModulo" class="{{ $label }}">Módulo</label>
                <select id="fModulo" class="{{ $input }}"><option value="">Todos</option></select>
            </div>
            <div class="tw:min-w-[220px] tw:flex-1">
                <label for="fTexto" class="{{ $label }}">Buscar</label>
                <input type="search" id="fTexto" class="{{ $input }}" placeholder="Alumno, grupo, acción…" maxlength="100">
            </div>
            <label class="tw:flex tw:h-10 tw:cursor-pointer tw:items-center tw:gap-2 tw:text-sm tw:text-slate-700">
                <input type="checkbox" id="fCambios"> Solo con antes y después
            </label>
            <button type="submit" class="{{ $btn }} tw:border-brand-700 tw:bg-brand-700 tw:text-white tw:hover:bg-brand-800">Buscar</button>
        </form>
    </section>

    <div id="bEstado" class="{{ $card }} tw:p-6 tw:text-sm tw:text-slate-500">Cargando…</div>

    <section id="bResultado" class="{{ $card }}" hidden>
        <div class="tw:max-h-[70vh] tw:overflow-auto">
            <table class="tw:w-full tw:border-collapse tw:text-sm">
                <thead>
                    <tr>
                        <th class="{{ $th }}">Fecha</th>
                        <th class="{{ $th }}">Usuario</th>
                        <th class="{{ $th }}">Módulo</th>
                        <th class="{{ $th }}">Acción</th>
                        <th class="{{ $th }}">Registro</th>
                        <th class="{{ $th }}"><span class="tw:sr-only">Detalle</span></th>
                    </tr>
                </thead>
                <tbody id="bCuerpo"></tbody>
            </table>
        </div>
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:border-t tw:border-slate-200 tw:p-3">
            <span id="bConteo" class="tw:text-sm tw:text-slate-500"></span>
            <div class="tw:flex tw:items-center tw:gap-2">
                <button type="button" id="bAnterior" class="{{ $btn }} tw:border-slate-200 tw:bg-white tw:text-slate-700 tw:hover:bg-slate-50">Anterior</button>
                <span id="bPagina" class="tw:text-sm tw:text-slate-600"></span>
                <button type="button" id="bSiguiente" class="{{ $btn }} tw:border-slate-200 tw:bg-white tw:text-slate-700 tw:hover:bg-slate-50">Siguiente</button>
            </div>
        </div>
    </section>
</div>

{{-- Detalle de un movimiento --}}
<dialog id="bDialogo" class="tw:m-auto tw:w-[min(900px,94vw)] tw:max-h-[88vh] tw:border tw:border-slate-200 tw:bg-white tw:p-0 tw:shadow-xl tw:backdrop:bg-slate-900/40" aria-labelledby="dTitulo">
    <div class="tw:flex tw:items-start tw:justify-between tw:gap-4 tw:border-b tw:border-slate-200 tw:p-4">
        <div>
            <h2 id="dTitulo" class="tw:m-0 tw:text-base tw:font-semibold tw:text-slate-900"></h2>
            <p id="dSub" class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500"></p>
        </div>
        <button type="button" id="dCerrar" class="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-1 tw:text-slate-500 tw:hover:text-slate-900" aria-label="Cerrar">
            <i data-lucide="x" class="tw:size-5"></i>
        </button>
    </div>
    <div id="dCuerpo" class="tw:max-h-[calc(88vh-80px)] tw:overflow-auto tw:p-4 tw:text-sm"></div>
</dialog>

<script>
(function () {
    const URL_DATOS = @json(route('bitacora.datos'));
    const URL_DETALLE = @json(url('/bitacora')) + '/';
    const $ = id => document.getElementById(id);
    let pagina = 1, paginas = 1, opcionesCargadas = '';

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function iso(d) { return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
    function fecha(v) {
        if (!v) return '';
        const [f, h] = String(v).split(/[ T]/);
        const p = f.split('-');
        return `${p[2]}/${p[1]}/${p[0]}${h ? ' ' + h.slice(0, 5) : ''}`;
    }
    function quien(f) {
        return f.nombre ? `${esc(f.nombre)} <span class="tw:text-slate-400">(${esc(f.usuario)})</span>` : esc(f.usuario);
    }
    function registro(entidad) {
        return esc(String(entidad || '').replace(/id_?|_id/gi, '').replace(/=/g, ' ')
            .replace(/(^|, )([a-z])/g, (m, sep, l) => sep + l.toUpperCase()));
    }

    const hoy = new Date(), hace = new Date();
    hace.setDate(hoy.getDate() - 6);
    $('fDesde').value = iso(hace);
    $('fHasta').value = iso(hoy);

    function llenarSelect(sel, valores, etiqueta) {
        const actual = sel.value;
        sel.innerHTML = '<option value="">Todos</option>' + valores.map(v =>
            `<option value="${esc(v.valor)}">${esc(v.texto)}</option>`).join('');
        if (valores.some(v => String(v.valor) === actual)) sel.value = actual;
    }

    async function cargar() {
        const params = new URLSearchParams({ desde: $('fDesde').value, hasta: $('fHasta').value, pagina });
        if ($('fUsuario').value) params.set('usuario', $('fUsuario').value);
        if ($('fModulo').value) params.set('modulo', $('fModulo').value);
        if ($('fTexto').value.trim()) params.set('q', $('fTexto').value.trim());
        if ($('fCambios').checked) params.set('solo_cambios', '1');

        $('bEstado').hidden = false;
        $('bEstado').textContent = 'Cargando…';
        try {
            const r = await fetch(`${URL_DATOS}?${params}`, { headers: { Accept: 'application/json' } });
            const d = await r.json().catch(() => ({}));
            if (!r.ok || !d.success) {
                const msg = d.error || (d.errors ? Object.values(d.errors).flat()[0] : null) || 'No se pudo cargar la bitácora.';
                throw new Error(msg);
            }
            paginas = d.paginas;
            const rango = d.desde + d.hasta;
            if (opcionesCargadas !== rango) {
                llenarSelect($('fUsuario'), d.usuarios.map(u => ({ valor: u.usuario, texto: u.nombre ? `${u.nombre} (${u.usuario})` : u.usuario })));
                llenarSelect($('fModulo'), d.modulos.map(m => ({ valor: m, texto: m })));
                opcionesCargadas = rango;
            }
            pintar(d);
        } catch (e) {
            $('bResultado').hidden = true;
            $('bEstado').textContent = e.message;
        }
    }

    // Movimientos seguidos de la misma persona con la misma acción van en un solo bloque
    function agrupar(filas) {
        const grupos = [];
        for (const f of filas) {
            const g = grupos[grupos.length - 1];
            if (g && g.usuario === f.usuario && g.modulo === f.modulo && g.accion === f.accion) g.filas.push(f);
            else grupos.push({ usuario: f.usuario, modulo: f.modulo, accion: f.accion, filas: [f] });
        }
        return grupos;
    }
    const hora = v => String(v || '').split(/[ T]/)[1]?.slice(0, 5) || '';
    const BTN = 'tw:cursor-pointer tw:whitespace-nowrap tw:border-0 tw:bg-transparent tw:p-0 tw:text-sm tw:font-medium tw:text-brand-700 tw:hover:underline';
    const TD = 'tw:border-b tw:border-slate-100 tw:px-3 tw:py-1.5';
    const THD = 'tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-1.5 tw:text-left tw:text-xs tw:font-semibold tw:text-slate-500';

    function desglose(g) {
        const filas = g.filas.flatMap(f => {
            const ver = `<button type="button" data-id="${f.id}" class="${BTN}">Ver</button>`;
            if (!f.cambios || !f.cambios.length) {
                return [`<tr><td class="${TD} tw:tabular-nums tw:text-slate-500">${hora(f.fecha)}</td>
                    <td class="${TD} tw:text-slate-700">${f.alumno ? esc(f.alumno) : registro(f.entidad)}</td>
                    <td class="${TD} tw:text-slate-400" colspan="4">Sin antes y después; revisa los datos enviados</td>
                    <td class="${TD} tw:text-right">${ver}</td></tr>`];
            }
            const mas = f.total_cambios > f.cambios.length ? `<tr><td colspan="7" class="${TD} tw:text-xs tw:text-slate-400">y ${f.total_cambios - f.cambios.length} cambios más (ver detalle)</td></tr>` : '';
            return f.cambios.map((c, i) => `<tr>
                <td class="${TD} tw:tabular-nums tw:text-slate-500">${i === 0 ? hora(f.fecha) : ''}</td>
                <td class="${TD} tw:text-slate-800">${esc(c.alumno)}</td>
                <td class="${TD} tw:text-slate-700">${esc(c.materia)}${c.tipo && c.tipo !== 'ORDINARIO' ? ` <span class="tw:text-xs tw:text-slate-400">${esc(c.tipo)}</span>` : ''}</td>
                <td class="${TD} tw:text-slate-700">${esc(c.campo)}</td>
                <td class="${TD} tw:text-right tw:tabular-nums tw:text-slate-500">${valor(c.antes)}</td>
                <td class="${TD} tw:text-right tw:tabular-nums tw:font-semibold tw:text-slate-900">${valor(c.despues)}</td>
                <td class="${TD} tw:text-right">${i === 0 ? ver : ''}</td></tr>`).concat(mas ? [mas] : []);
        }).join('');
        return `<div class="tw:overflow-auto tw:border tw:border-slate-200 tw:bg-white">
            <table class="tw:w-full tw:border-collapse tw:text-sm"><thead><tr>
                <th class="${THD}">Hora</th><th class="${THD}">Alumno</th><th class="${THD}">Materia o apartado</th><th class="${THD}">Campo</th>
                <th class="${THD} tw:text-right">Antes</th><th class="${THD} tw:text-right">Después</th><th class="${THD}"><span class="tw:sr-only">Detalle</span></th>
            </tr></thead><tbody>${filas}</tbody></table></div>`;
    }

    function pintar(d) {
        if (!d.filas.length) {
            $('bResultado').hidden = true;
            $('bEstado').textContent = 'No hay movimientos con estos filtros.';
            return;
        }
        $('bEstado').hidden = true;
        $('bResultado').hidden = false;
        $('bCuerpo').innerHTML = agrupar(d.filas).map((g, n) => {
            const f = g.filas[0], ultimo = g.filas[g.filas.length - 1];
            const cambios = g.filas.reduce((s, x) => s + (x.total_cambios || 0), 0);
            const varios = g.filas.length > 1;
            const alumnos = new Set(g.filas.flatMap(x => (x.cambios || []).map(c => c.alumno)).filter(Boolean));
            // La lista viene de la más reciente a la más vieja
            const cuando = varios
                ? `${fecha(ultimo.fecha)} <span class="tw:text-slate-400">a</span> ${fecha(f.fecha).slice(0, 10) === fecha(ultimo.fecha).slice(0, 10) ? hora(f.fecha) : fecha(f.fecha)}`
                : fecha(f.fecha);
            const cuenta = [varios ? `${g.filas.length} movimientos` : '', cambios ? `${cambios} ${cambios === 1 ? 'cambio' : 'cambios'}` : '']
                .filter(Boolean).join(' · ');
            const reg = !varios ? (f.alumno ? `<span class="tw:text-slate-700">${esc(f.alumno)}</span>` : registro(f.entidad))
                : (alumnos.size ? `${alumnos.size} ${alumnos.size === 1 ? 'alumno' : 'alumnos'}` : '');
            const abrir = cambios > 0 || varios;
            const abierto = abrir && cambios <= 12;
            const boton = abrir
                ? `<button type="button" data-grupo="${n}" aria-expanded="${abierto}" class="${BTN}">${abierto ? 'Ocultar' : 'Desglose'}</button>`
                : `<button type="button" data-id="${f.id}" class="${BTN}">Ver</button>`;
            return `<tr class="tw:border-b tw:border-slate-100 tw:hover:bg-slate-50">
                <td class="tw:whitespace-nowrap tw:px-3 tw:py-2 tw:tabular-nums tw:text-slate-700">${cuando}</td>
                <td class="tw:px-3 tw:py-2 tw:text-slate-700">${quien(f)}</td>
                <td class="tw:whitespace-nowrap tw:px-3 tw:py-2 tw:text-slate-700">${esc(f.modulo)}</td>
                <td class="tw:px-3 tw:py-2 tw:text-slate-900">${esc(f.accion)}${cuenta ? `<div class="tw:mt-0.5 tw:text-xs tw:text-slate-500">${cuenta}</div>` : ''}</td>
                <td class="tw:px-3 tw:py-2 tw:text-slate-500">${reg}</td>
                <td class="tw:px-3 tw:py-2 tw:text-right">${boton}</td>
            </tr>` + (abrir ? `<tr data-desglose="${n}"${abierto ? '' : ' hidden'}>
                <td colspan="6" class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:pb-3 tw:pt-1">${desglose(g)}</td></tr>` : '');
        }).join('');
        $('bConteo').textContent = `${d.total} ${d.total === 1 ? 'movimiento' : 'movimientos'}`;
        $('bPagina').textContent = `Página ${d.pagina} de ${d.paginas}`;
        $('bAnterior').disabled = d.pagina <= 1;
        $('bSiguiente').disabled = d.pagina >= d.paginas;
    }

    function valor(v) {
        return v == null || v === '' ? '<span class="tw:text-slate-400">vacío</span>' : esc(v);
    }

    async function verDetalle(id) {
        const dlg = $('bDialogo');
        $('dTitulo').textContent = 'Cargando…';
        $('dSub').textContent = '';
        $('dCuerpo').innerHTML = '';
        dlg.showModal();
        try {
            const r = await fetch(URL_DETALLE + id, { headers: { Accept: 'application/json' } });
            const d = await r.json().catch(() => ({}));
            if (!r.ok || !d.success) throw new Error(d.error || 'No se pudo cargar el detalle.');
            const m = d.data;
            $('dTitulo').textContent = `${m.modulo} · ${m.accion}`;
            $('dSub').innerHTML = `${fecha(m.fecha)} · ${quien(m)}${m.rol ? ' · ' + esc(m.rol) : ''}`;

            let html = `<dl class="tw:m-0 tw:mb-4 tw:grid tw:grid-cols-[max-content_1fr] tw:gap-x-4 tw:gap-y-1 tw:text-sm">
                <dt class="tw:text-slate-500">Registro</dt><dd class="tw:m-0 tw:text-slate-800">${registro(m.entidad) || '—'}</dd>
                <dt class="tw:text-slate-500">Operación</dt><dd class="tw:m-0 tw:font-mono tw:text-xs tw:text-slate-800">${esc(m.metodo)} ${esc(m.ruta)}</dd>
                <dt class="tw:text-slate-500">IP</dt><dd class="tw:m-0 tw:text-slate-800">${esc(m.ip) || '—'}</dd>
            </dl>`;

            if (m.cambios.length) {
                html += `<h3 class="tw:m-0 tw:mb-2 tw:text-sm tw:font-semibold tw:text-slate-900">Qué cambió (${m.cambios.length})</h3>
                <div class="tw:mb-4 tw:overflow-auto tw:border tw:border-slate-200">
                <table class="tw:w-full tw:border-collapse tw:text-sm">
                    <thead><tr>
                        <th class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-left tw:text-xs tw:font-semibold tw:text-slate-500">Alumno</th>
                        <th class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-left tw:text-xs tw:font-semibold tw:text-slate-500">Materia</th>
                        <th class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-left tw:text-xs tw:font-semibold tw:text-slate-500">Campo</th>
                        <th class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-right tw:text-xs tw:font-semibold tw:text-slate-500">Antes</th>
                        <th class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-right tw:text-xs tw:font-semibold tw:text-slate-500">Después</th>
                    </tr></thead>
                    <tbody>${m.cambios.map(c => `<tr class="tw:border-b tw:border-slate-100">
                        <td class="tw:px-3 tw:py-1.5 tw:text-slate-800">${esc(c.alumno)}</td>
                        <td class="tw:px-3 tw:py-1.5 tw:text-slate-700">${esc(c.materia)}${c.tipo && c.tipo !== 'ORDINARIO' ? ` <span class="tw:text-xs tw:text-slate-400">${esc(c.tipo)}</span>` : ''}</td>
                        <td class="tw:px-3 tw:py-1.5 tw:text-slate-700">${esc(c.campo)}</td>
                        <td class="tw:px-3 tw:py-1.5 tw:text-right tw:tabular-nums tw:text-slate-500">${valor(c.antes)}</td>
                        <td class="tw:px-3 tw:py-1.5 tw:text-right tw:tabular-nums tw:font-semibold tw:text-slate-900">${valor(c.despues)}</td>
                    </tr>`).join('')}</tbody>
                </table></div>`;
            }

            const enviado = m.detalle && Object.keys(m.detalle).length ? JSON.stringify(m.detalle, null, 2) : '';
            html += `<h3 class="tw:m-0 tw:mb-2 tw:text-sm tw:font-semibold tw:text-slate-900">Datos enviados</h3>` + (enviado
                ? `<pre class="tw:m-0 tw:max-h-[360px] tw:overflow-auto tw:border tw:border-slate-200 tw:bg-slate-50 tw:p-3 tw:text-xs tw:leading-relaxed tw:text-slate-800">${esc(enviado)}</pre>`
                : '<p class="tw:m-0 tw:text-slate-500">Sin datos (la acción solo indicó el registro).</p>');
            html += '<p class="tw:m-0 tw:mt-2 tw:text-xs tw:text-slate-400">Las contraseñas, fotos y archivos no se guardan.</p>';
            $('dCuerpo').innerHTML = html;
        } catch (e) {
            $('dTitulo').textContent = 'Detalle';
            $('dCuerpo').textContent = e.message;
        }
    }

    $('fForm').addEventListener('submit', e => { e.preventDefault(); pagina = 1; cargar(); });
    $('bAnterior').addEventListener('click', () => { if (pagina > 1) { pagina--; cargar(); } });
    $('bSiguiente').addEventListener('click', () => { if (pagina < paginas) { pagina++; cargar(); } });
    $('bCuerpo').addEventListener('click', e => {
        const b = e.target.closest('button[data-id]');
        if (b) return verDetalle(b.dataset.id);
        const t = e.target.closest('button[data-grupo]');
        if (!t) return;
        const fila = document.querySelector(`tr[data-desglose="${t.dataset.grupo}"]`);
        const abrir = fila.hidden;
        fila.hidden = !abrir;
        t.setAttribute('aria-expanded', abrir);
        t.textContent = abrir ? 'Ocultar' : 'Desglose';
    });
    $('dCerrar').addEventListener('click', () => $('bDialogo').close());
    $('bDialogo').addEventListener('click', e => { if (e.target === $('bDialogo')) $('bDialogo').close(); });
    if (window.lucide) window.lucide.createIcons();

    cargar();
})();
</script>
@endsection

@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@php
    $card  = 'tw:border tw:border-slate-200 tw:bg-white tw:shadow-card';
    $label = 'tw:mb-1.5 tw:block tw:text-[0.8125rem] tw:font-medium tw:text-slate-700';
    $input = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-white tw:px-3 tw:text-sm tw:text-slate-900 tw:shadow-xs tw:outline-none tw:transition tw:focus:border-brand-500 tw:focus:ring-4 tw:focus:ring-brand-500/10';
    $btn   = 'tw:inline-flex tw:h-10 tw:cursor-pointer tw:items-center tw:justify-center tw:gap-2 tw:border tw:px-4 tw:text-sm tw:font-medium tw:transition tw:disabled:cursor-not-allowed tw:disabled:opacity-50';
    $prim  = $btn . ' tw:border-brand-700 tw:bg-brand-700 tw:text-white tw:hover:bg-brand-800';
    $sec   = $btn . ' tw:border-slate-200 tw:bg-white tw:text-slate-700 tw:hover:bg-slate-50';
    $h2    = 'tw:m-0 tw:text-[0.9375rem] tw:font-semibold tw:text-slate-900';
    $nota  = 'tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500';
    $th    = 'tw:whitespace-nowrap tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2.5 tw:text-left tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500';
@endphp

<div class="tw:mx-auto tw:max-w-[1200px] tw:px-4 tw:py-6 tw:sm:px-6">
    <header class="tw:mb-5">
        <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">Configuración de la institución</h1>
        <p class="{{ $nota }}">Nombre, color y logos que ve todo el personal, y los centros de trabajo. Los documentos oficiales (boletas, kárdex, actas, constancias) conservan sus logos y colores.</p>
    </header>

    {{-- Identidad --}}
    <section class="{{ $card }} tw:mb-5 tw:p-5" aria-labelledby="tIdentidad">
        <h2 id="tIdentidad" class="{{ $h2 }}">Nombre y color</h2>
        <p class="{{ $nota }}">El color se usa en el menú lateral, botones, enlaces y encabezados de tablas.</p>

        <form id="fIdentidad" class="tw:mt-4 tw:grid tw:gap-5 tw:lg:grid-cols-[1fr_320px]">
            <div class="tw:grid tw:content-start tw:gap-4">
                <div>
                    <label for="iNombre" class="{{ $label }}">Nombre de la institución</label>
                    <input id="iNombre" class="{{ $input }}" maxlength="150" required value="{{ $marca['nombre'] }}">
                    <p class="tw:m-0 tw:mt-1 tw:text-xs tw:text-slate-500">Sale en la barra superior y en la pantalla de inicio de sesión.</p>
                </div>
                <div class="tw:max-w-[240px]">
                    <label for="iCorto" class="{{ $label }}">Nombre corto o siglas</label>
                    <input id="iCorto" class="{{ $input }}" maxlength="30" value="{{ $marca['nombre_corto'] }}">
                </div>
                <div>
                    <label for="iColorHex" class="{{ $label }}">Color principal</label>
                    <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-3">
                        <input type="color" id="iColor" value="{{ \App\Support\Marca::color() }}" class="tw:h-10 tw:w-14 tw:cursor-pointer tw:border tw:border-slate-200 tw:bg-white tw:p-1" aria-label="Elegir color">
                        <input id="iColorHex" class="{{ $input }} tw:max-w-[130px] tw:font-mono tw:uppercase" maxlength="7" value="{{ \App\Support\Marca::color() }}">
                        <button type="button" id="bColorFabrica" class="{{ $sec }}">Color de fábrica</button>
                    </div>
                    <p id="iContraste" class="tw:m-0 tw:mt-1.5 tw:text-xs tw:text-slate-500" aria-live="polite"></p>
                </div>
                <div class="tw:flex tw:items-center tw:gap-3">
                    <button type="submit" id="bGuardarIdentidad" class="{{ $prim }}">Guardar nombre y color</button>
                    @if(!empty($marca['actualizado_en']))
                    <span class="tw:text-xs tw:text-slate-500">Último cambio: {{ $marca['actualizado_en'] }} · {{ $marca['actualizado_por'] ?? '' }}</span>
                    @endif
                </div>
            </div>

            {{-- Vista previa con el color elegido --}}
            <div aria-label="Vista previa" class="tw:border tw:border-slate-200">
                <div class="tw:border-b tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-xs tw:font-semibold tw:text-slate-500">Vista previa</div>
                <div class="tw:grid tw:grid-cols-[96px_1fr]">
                    <div id="pMenu" class="tw:grid tw:content-start tw:gap-1.5 tw:p-2.5">
                        <span class="tw:block tw:h-2 tw:w-14 tw:bg-white/80"></span>
                        <span id="pMenuActivo" class="tw:mt-2 tw:block tw:h-6 tw:bg-white/20"></span>
                        <span class="tw:block tw:h-2 tw:w-12 tw:bg-white/40"></span>
                        <span class="tw:block tw:h-2 tw:w-16 tw:bg-white/40"></span>
                        <span class="tw:block tw:h-2 tw:w-10 tw:bg-white/40"></span>
                    </div>
                    <div class="tw:grid tw:content-start tw:gap-3 tw:bg-canvas tw:p-3">
                        <div class="tw:border tw:border-slate-200 tw:bg-white tw:p-2.5">
                            <div id="pTitulo" class="tw:text-sm tw:font-semibold">Alumnos en riesgo</div>
                            <div class="tw:mt-1 tw:text-xs tw:text-slate-500">12 alumnos · <span id="pEnlace" class="tw:font-medium tw:underline">Ver lista</span></div>
                        </div>
                        <div class="tw:flex tw:gap-2">
                            <span id="pBoton" class="tw:px-3 tw:py-1.5 tw:text-xs tw:font-semibold tw:text-white">Guardar</span>
                            <span id="pSuave" class="tw:px-3 tw:py-1.5 tw:text-xs tw:font-semibold">Activo</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </section>

    {{-- Logos --}}
    <section class="{{ $card }} tw:mb-5 tw:p-5" aria-labelledby="tLogos">
        <h2 id="tLogos" class="{{ $h2 }}">Logos</h2>
        <p class="{{ $nota }}">PNG, JPG o WEBP de hasta 1 MB. Se recomienda PNG con fondo transparente.</p>
        <div class="tw:mt-4 tw:grid tw:gap-4 tw:md:grid-cols-2">
            @foreach([
                'menu' => ['Logo del menú lateral', 'Va sobre el color principal: usa una versión en blanco. Alto de 40 px; con el menú contraído solo se ve la parte izquierda.'],
                'institucion' => ['Logo de la institución', 'Sale en la pantalla de inicio de sesión, junto al nombre.'],
            ] as $tipo => [$titulo, $ayuda])
            <div class="tw:border tw:border-slate-200 tw:p-4">
                <div class="tw:text-sm tw:font-semibold tw:text-slate-900">{{ $titulo }}</div>
                <p class="tw:m-0 tw:mt-1 tw:text-xs tw:text-slate-500">{{ $ayuda }}</p>
                <div class="tw:mt-3 tw:flex tw:h-[96px] tw:items-center tw:justify-center tw:border tw:border-slate-200 {{ $tipo === 'menu' ? 'tw:bg-brand-700' : 'tw:bg-white' }}" data-fondo-logo="{{ $tipo }}">
                    <img src="{{ $logos[$tipo] }}" alt="{{ $titulo }}" class="tw:max-h-[64px] tw:max-w-[85%] tw:object-contain" data-img-logo="{{ $tipo }}">
                </div>
                <div class="tw:mt-3 tw:flex tw:flex-wrap tw:items-center tw:gap-2">
                    <label class="{{ $sec }}">
                        <input type="file" accept="image/png,image/jpeg,image/webp" class="tw:sr-only" data-subir-logo="{{ $tipo }}">
                        Subir logo
                    </label>
                    @if(!empty($marca['logos'][$tipo]))
                    <button type="button" class="{{ $sec }}" data-quitar-logo="{{ $tipo }}">Usar el de fábrica</button>
                    @else
                    <span class="tw:text-xs tw:text-slate-500">Usando el logo de fábrica</span>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </section>

    {{-- Centros de trabajo --}}
    <section class="{{ $card }}" aria-labelledby="tCentros">
        <div class="tw:flex tw:flex-wrap tw:items-start tw:justify-between tw:gap-3 tw:p-5 tw:pb-4">
            <div>
                <h2 id="tCentros" class="{{ $h2 }}">Centros de trabajo</h2>
                <p class="{{ $nota }}">Cada plantel o programa con su clave (CCT). Cambiar la clave o el programa de un centro que ya tiene grupos cambia cómo se agrupan sus alumnos y documentos.</p>
            </div>
            <button type="button" id="bNuevoCentro" class="{{ $prim }}">Agregar centro</button>
        </div>
        <div id="cEstado" class="tw:border-t tw:border-slate-200 tw:p-5 tw:text-sm tw:text-slate-500">Cargando…</div>
        <div id="cTabla" class="tw:overflow-auto" hidden>
            <table class="tw:w-full tw:border-collapse tw:text-sm">
                <thead><tr>
                    <th class="{{ $th }}">Clave</th><th class="{{ $th }}">Nombre</th><th class="{{ $th }}">Programa</th>
                    <th class="{{ $th }}">Periodo</th><th class="{{ $th }}">Teléfono</th><th class="{{ $th }}">Correo</th>
                    <th class="{{ $th }}"><span class="tw:sr-only">Editar</span></th>
                </tr></thead>
                <tbody id="cCuerpo"></tbody>
            </table>
        </div>
    </section>
</div>

{{-- Alta y edición de centro --}}
<dialog id="dCentro" class="tw:m-auto tw:w-[min(640px,94vw)] tw:border tw:border-slate-200 tw:bg-white tw:p-0 tw:shadow-xl tw:backdrop:bg-slate-900/40" aria-labelledby="dCentroTitulo">
    <form id="fCentro" class="tw:m-0">
        <div class="tw:flex tw:items-center tw:justify-between tw:border-b tw:border-slate-200 tw:px-5 tw:py-4">
            <h2 id="dCentroTitulo" class="{{ $h2 }}">Agregar centro de trabajo</h2>
            <button type="button" data-cerrar class="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-1 tw:text-slate-500 tw:hover:text-slate-900" aria-label="Cerrar"><i data-lucide="x" class="tw:size-5"></i></button>
        </div>
        <div class="tw:grid tw:gap-4 tw:p-5 tw:sm:grid-cols-2">
            <div>
                <label for="cClave" class="{{ $label }}">Clave (CCT)</label>
                <input id="cClave" name="clave" class="{{ $input }} tw:uppercase" maxlength="50" required>
            </div>
            <div>
                <label for="cNombre" class="{{ $label }}">Nombre</label>
                <input id="cNombre" name="nombre" class="{{ $input }}" maxlength="255" required>
            </div>
            <div>
                <label for="cPrograma" class="{{ $label }}">Programa</label>
                <select id="cPrograma" name="idPrograma" class="{{ $input }}" required></select>
            </div>
            <div>
                <label for="cPeriodo" class="{{ $label }}">Tipo de periodo</label>
                <select id="cPeriodo" name="idTipoPeriodo" class="{{ $input }}" required></select>
            </div>
            <div class="tw:sm:col-span-2">
                <label for="cDireccion" class="{{ $label }}">Dirección</label>
                <input id="cDireccion" name="direccion" class="{{ $input }}" maxlength="255">
            </div>
            <div>
                <label for="cTelefono" class="{{ $label }}">Teléfono (10 dígitos)</label>
                <input id="cTelefono" name="telefono" class="{{ $input }}" inputmode="numeric" maxlength="14">
            </div>
            <div>
                <label for="cCorreo" class="{{ $label }}">Correo</label>
                <input id="cCorreo" name="correo" type="email" class="{{ $input }}" maxlength="100">
            </div>
        </div>
        <p id="cError" class="tw:mx-5 tw:mb-4 tw:mt-0 tw:border tw:border-danger-200 tw:bg-danger-50 tw:px-3 tw:py-2 tw:text-sm tw:text-danger-800" role="alert" hidden></p>
        <div class="tw:flex tw:justify-end tw:gap-2 tw:border-t tw:border-slate-200 tw:px-5 tw:py-4">
            <button type="button" data-cerrar class="{{ $sec }}">Cancelar</button>
            <button type="submit" id="bGuardarCentro" class="{{ $prim }}">Guardar</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const URL = {
        identidad: @json(route('configuracion.identidad')),
        logo: @json(url('/configuracion/institucion/logo')) + '/',
        centros: @json(route('configuracion.centros')),
        centro: @json(url('/configuracion/institucion/centros')),
    };
    const DEFECTO = @json($defecto['color_primario']);
    const $ = id => document.getElementById(id);
    const color = () => (window.SIGEA_MARCA || {})[700] || DEFECTO;
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const aviso = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: color() });

    async function pedir(url, opciones = {}) {
        const r = await fetch(url, { ...opciones, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, ...(opciones.headers || {}) } });
        const d = await r.json().catch(() => ({}));
        if (!r.ok || d.success === false) {
            throw new Error(d.error || d.message && d.errors && Object.values(d.errors).flat()[0] || d.message || 'No se pudo completar la acción.');
        }
        return d;
    }

    // ---------------------------------------------------------------- color: misma escala que App\Support\Marca::paleta()
    function paleta(hex) {
        const [r, g, b] = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16));
        const mezcla = (con, t) => '#' + [r, g, b].map((c, i) => Math.round(c + (con[i] - c) * t).toString(16).padStart(2, '0')).join('').toUpperCase();
        const W = [255, 255, 255], K = [0, 0, 0];
        return { 50: mezcla(W, .93), 100: mezcla(W, .86), 200: mezcla(W, .70), 500: mezcla(W, .14), 700: hex.toUpperCase(), 800: mezcla(K, .18) };
    }
    function contraste(hex) {
        const l = [1, 3, 5].map(i => { const c = parseInt(hex.slice(i, i + 2), 16) / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
        return 1.05 / (0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2] + 0.05);
    }
    const valido = h => /^#[0-9A-Fa-f]{6}$/.test(h);

    function previsualizar(hex) {
        const p = paleta(hex);
        $('pMenu').style.background = p[700];
        $('pTitulo').style.color = p[800];
        $('pEnlace').style.color = p[700];
        $('pBoton').style.background = p[700];
        $('pSuave').style.background = p[100];
        $('pSuave').style.color = p[700];
        document.querySelector('[data-fondo-logo="menu"]').style.background = p[700];
        const c = contraste(hex);
        $('iContraste').textContent = c >= 4.5
            ? `El texto blanco se lee bien sobre este color (contraste ${c.toFixed(1)}:1).`
            : `Muy claro: el texto blanco no se leería (contraste ${c.toFixed(1)}:1, mínimo 4.5). Elige un tono más oscuro.`;
        $('iContraste').className = 'tw:m-0 tw:mt-1.5 tw:text-xs ' + (c >= 4.5 ? 'tw:text-slate-500' : 'tw:font-medium tw:text-danger-600');
        $('bGuardarIdentidad').disabled = c < 4.5;
    }
    $('iColor').addEventListener('input', e => { $('iColorHex').value = e.target.value.toUpperCase(); previsualizar(e.target.value); });
    $('iColorHex').addEventListener('input', e => {
        let v = e.target.value.trim();
        if (v && v[0] !== '#') v = '#' + v;
        if (valido(v)) { $('iColor').value = v; previsualizar(v); }
    });
    $('bColorFabrica').addEventListener('click', () => { $('iColor').value = DEFECTO; $('iColorHex').value = DEFECTO; previsualizar(DEFECTO); });
    previsualizar($('iColor').value);

    $('fIdentidad').addEventListener('submit', async e => {
        e.preventDefault();
        let hex = $('iColorHex').value.trim();
        if (hex && hex[0] !== '#') hex = '#' + hex;
        if (!valido(hex)) return aviso('warning', 'Color inválido', 'Usa el formato #RRGGBB, por ejemplo #26687B.');
        $('bGuardarIdentidad').disabled = true;
        try {
            await pedir(URL.identidad, { method: 'PUT', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nombre: $('iNombre').value, nombre_corto: $('iCorto').value, color_primario: hex.toUpperCase() }) });
            await Swal.fire({ icon: 'success', title: 'Guardado', text: 'La plataforma ya usa el nuevo nombre y color.', timer: 1600, showConfirmButton: false });
            location.reload();
        } catch (err) {
            aviso('error', 'No se guardó', err.message);
            $('bGuardarIdentidad').disabled = false;
        }
    });

    // ---------------------------------------------------------------- logos
    document.querySelectorAll('[data-subir-logo]').forEach(input => input.addEventListener('change', async () => {
        const archivo = input.files[0];
        input.value = '';
        if (!archivo) return;
        if (archivo.size > 1024 * 1024) return aviso('warning', 'Imagen muy pesada', 'El logo debe pesar máximo 1 MB.');
        const datos = new FormData();
        datos.append('logo', archivo);
        try {
            await pedir(URL.logo + input.dataset.subirLogo, { method: 'POST', body: datos });
            await Swal.fire({ icon: 'success', title: 'Logo actualizado', timer: 1300, showConfirmButton: false });
            location.reload();
        } catch (err) { aviso('error', 'No se subió el logo', err.message); }
    }));
    document.querySelectorAll('[data-quitar-logo]').forEach(b => b.addEventListener('click', async () => {
        const { isConfirmed } = await Swal.fire({ icon: 'question', title: '¿Usar el logo de fábrica?', text: 'Se quita el logo que subiste.',
            showCancelButton: true, confirmButtonText: 'Sí, quitarlo', cancelButtonText: 'Cancelar', confirmButtonColor: color() });
        if (!isConfirmed) return;
        try {
            await pedir(URL.logo + b.dataset.quitarLogo, { method: 'DELETE' });
            location.reload();
        } catch (err) { aviso('error', 'No se quitó el logo', err.message); }
    }));

    // ---------------------------------------------------------------- centros de trabajo
    let centros = [], catalogos = { programas: [], tipos_periodo: [] }, editando = null;
    const nombreDe = (lista, id) => (lista.find(x => String(x.id) === String(id)) || {}).nombre || '—';

    async function cargarCentros() {
        try {
            const d = await pedir(URL.centros);
            centros = d.centros || [];
            catalogos = d.catalogos || catalogos;
            $('cPrograma').innerHTML = '<option value="">Elige…</option>' + catalogos.programas.map(p => `<option value="${p.id}">${esc(p.nombre)}${p.duracion ? ' · ' + esc(p.duracion) : ''}</option>`).join('');
            $('cPeriodo').innerHTML = '<option value="">Elige…</option>' + catalogos.tipos_periodo.map(p => `<option value="${p.id}">${esc(p.nombre)}</option>`).join('');
            pintarCentros();
        } catch (err) {
            $('cEstado').hidden = false;
            $('cTabla').hidden = true;
            $('cEstado').textContent = err.message;
        }
    }
    function pintarCentros() {
        if (!centros.length) {
            $('cEstado').hidden = false; $('cTabla').hidden = true;
            $('cEstado').textContent = 'No hay centros de trabajo registrados.';
            return;
        }
        $('cEstado').hidden = true; $('cTabla').hidden = false;
        $('cCuerpo').innerHTML = centros.map(c => `<tr class="tw:border-b tw:border-slate-100 tw:hover:bg-slate-50">
            <td class="tw:whitespace-nowrap tw:px-3 tw:py-2 tw:font-mono tw:text-xs tw:text-slate-800">${esc(c.clave)}</td>
            <td class="tw:px-3 tw:py-2 tw:text-slate-900">${esc(c.nombre)}</td>
            <td class="tw:px-3 tw:py-2 tw:text-slate-700">${esc(c.nombrePrograma || nombreDe(catalogos.programas, c.idPrograma))}</td>
            <td class="tw:px-3 tw:py-2 tw:text-slate-700">${esc(c.nombrePeriodo || nombreDe(catalogos.tipos_periodo, c.idTipoPeriodo))}</td>
            <td class="tw:whitespace-nowrap tw:px-3 tw:py-2 tw:text-slate-700">${esc(c.telefono || '—')}</td>
            <td class="tw:px-3 tw:py-2 tw:text-slate-700">${esc(c.correo || '—')}</td>
            <td class="tw:px-3 tw:py-2 tw:text-right"><button type="button" data-editar="${c.id}" class="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-0 tw:text-sm tw:font-medium tw:text-brand-700 tw:hover:underline">Editar</button></td>
        </tr>`).join('');
    }
    function abrirCentro(c) {
        editando = c ? c.id : null;
        $('dCentroTitulo').textContent = c ? `Editar ${c.nombre}` : 'Agregar centro de trabajo';
        const f = $('fCentro');
        for (const campo of ['clave', 'nombre', 'direccion', 'telefono', 'correo', 'idPrograma', 'idTipoPeriodo']) {
            f.elements[campo].value = c && c[campo] != null ? c[campo] : '';
        }
        $('cError').hidden = true;
        $('dCentro').showModal();
        $('cClave').focus();
    }
    $('bNuevoCentro').addEventListener('click', () => abrirCentro(null));
    $('cCuerpo').addEventListener('click', e => {
        const b = e.target.closest('[data-editar]');
        if (b) abrirCentro(centros.find(c => String(c.id) === b.dataset.editar));
    });
    document.querySelectorAll('#dCentro [data-cerrar]').forEach(b => b.addEventListener('click', () => $('dCentro').close()));
    $('fCentro').addEventListener('submit', async e => {
        e.preventDefault();
        const datos = Object.fromEntries(new FormData($('fCentro')));
        datos.clave = datos.clave.trim().toUpperCase();
        $('bGuardarCentro').disabled = true;
        try {
            await pedir(editando ? `${URL.centro}/${editando}` : URL.centro, { method: editando ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(datos) });
            $('dCentro').close();
            Swal.fire({ icon: 'success', title: editando ? 'Centro actualizado' : 'Centro agregado', timer: 1300, showConfirmButton: false });
            cargarCentros();
        } catch (err) {
            $('cError').textContent = err.message;
            $('cError').hidden = false;
        } finally {
            $('bGuardarCentro').disabled = false;
        }
    });

    if (window.lucide) window.lucide.createIcons();
    cargarCentros();
})();
</script>
@endsection

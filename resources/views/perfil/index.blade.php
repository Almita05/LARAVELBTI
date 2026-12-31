@extends('layouts.app')

@section('content')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@php
    /*
     * Editar perfil de la cuenta en sesión.
     * - Foto: todos. Nombre: administrativos y personal (el del docente es oficial).
     * - Contraseña: solo el admin, aquí. Las de los demás las cambia el admin.
     * - Correo de seguridad (admin): con correo ligado, cambiar la contraseña pide un código enviado a ese correo.
     * Los elementos que el JS muestra/oculta usan el atributo `hidden` (sin utilidades de display).
     */
    $card      = 'tw:border tw:border-slate-200 tw:bg-white tw:shadow-card';
    $label     = 'tw:mb-1.5 tw:block tw:text-[0.8125rem] tw:font-medium tw:text-slate-700';
    $hint      = 'tw:m-0 tw:mt-1 tw:text-xs tw:text-slate-500';
    $input     = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-white tw:px-3 tw:text-sm tw:text-slate-900 tw:shadow-xs tw:outline-none tw:transition tw:placeholder:text-slate-400 tw:hover:border-slate-300 tw:focus:border-brand-500 tw:focus:ring-4 tw:focus:ring-brand-500/10';
    $inputRO   = 'tw:h-10 tw:w-full tw:border tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:text-sm tw:text-slate-600 tw:outline-none';
    $btnBase   = 'tw:inline-flex tw:cursor-pointer tw:items-center tw:justify-center tw:gap-2 tw:text-sm tw:font-semibold tw:transition-all tw:duration-150 tw:focus-visible:outline-2 tw:focus-visible:outline-offset-2 tw:focus-visible:outline-brand-500 tw:active:scale-[0.98] tw:disabled:cursor-not-allowed tw:disabled:opacity-60';
    $btnPrimary   = $btnBase . ' tw:h-10 tw:border-0 tw:bg-brand-700 tw:px-4 tw:text-white tw:shadow-brand tw:hover:bg-brand-800';
    $btnSecondary = $btnBase . ' tw:h-10 tw:border tw:border-slate-200 tw:bg-white tw:px-4 tw:text-slate-700 tw:shadow-xs tw:hover:bg-slate-50';
    $btnLink   = 'tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-0 tw:text-[0.8125rem] tw:font-medium tw:text-danger-600 tw:hover:underline';
    $sectionTitle = 'tw:m-0 tw:mb-4 tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.08em] tw:text-slate-400';

    $inicialesPerfil = collect(preg_split('/\s+/u', trim($nombre) ?: 'Usuario'))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $fotoUrl = $fotoVersion ? url('/perfil/foto') . '?v=' . $fotoVersion : '';
@endphp

<div class="tw:mx-auto tw:flex tw:max-w-[880px] tw:flex-col tw:gap-6">

    <header>
        <h1 class="tw:m-0 tw:text-[1.5rem] tw:font-bold tw:tracking-tight tw:text-slate-900">Mi perfil</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Tu foto y el nombre con el que apareces en el sistema.</p>
    </header>

    {{-- ===================== FOTO Y DATOS ===================== --}}
    <section class="{{ $card }} tw:p-6">
        <h2 class="{{ $sectionTitle }}">Foto y datos</h2>

        <div class="tw:flex tw:flex-col tw:gap-6 tw:sm:flex-row">
            {{-- Foto --}}
            <div class="tw:flex tw:shrink-0 tw:flex-col tw:items-center tw:gap-3 tw:sm:w-[160px]">
                <div class="tw:relative tw:size-28 tw:overflow-hidden tw:border tw:border-slate-200 tw:bg-brand-700">
                    <img id="fotoPreview" src="{{ $fotoUrl }}" alt="Foto de perfil" class="tw:size-full tw:object-cover" @if(!$fotoUrl) hidden @endif>
                    <div id="fotoIniciales" @if($fotoUrl) hidden @endif>
                        <div class="tw:flex tw:size-28 tw:items-center tw:justify-center tw:text-[2rem] tw:font-semibold tw:text-white">{{ $inicialesPerfil }}</div>
                    </div>
                </div>
                <input type="file" id="fotoArchivo" accept="image/png,image/jpeg,image/webp" hidden>
                <button type="button" id="btnCambiarFoto" class="{{ $btnSecondary }} tw:w-full">
                    <i data-lucide="camera" class="tw:size-4"></i>
                    Cambiar foto
                </button>
                <button type="button" id="btnQuitarFoto" class="{{ $btnLink }}" @if(!$fotoUrl) hidden @endif>Quitar foto</button>
                <p class="{{ $hint }} tw:text-center">JPG, PNG o WEBP. Se recorta cuadrada.</p>
            </div>

            {{-- Datos --}}
            <form id="formNombre" class="tw:flex tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-4" novalidate>
                <div>
                    <label for="perfilNombre" class="{{ $label }}">Nombre</label>
                    @if($puedeNombre)
                        <input type="text" id="perfilNombre" class="{{ $input }}" value="{{ $nombre }}" maxlength="120" autocomplete="name" required>
                        <p class="{{ $hint }}">Así te ven los demás en el sistema.</p>
                    @else
                        <input type="text" id="perfilNombre" class="{{ $inputRO }}" value="{{ $nombre }}" readonly>
                        <p class="{{ $hint }}">
                            @if($esDocente)
                                Tu nombre sale en actas y boletas; si hay un error, pídele a Control Escolar que lo corrija.
                            @else
                                Tu nombre lo corrige el administrador.
                            @endif
                        </p>
                    @endif
                </div>

                <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:sm:grid-cols-2">
                    <div>
                        <label for="perfilUsuario" class="{{ $label }}">Usuario</label>
                        <input type="text" id="perfilUsuario" class="{{ $inputRO }}" value="{{ $usuario }}" readonly>
                    </div>
                    <div>
                        <label for="perfilRol" class="{{ $label }}">Rol</label>
                        <input type="text" id="perfilRol" class="{{ $inputRO }}" value="{{ $rol }}" readonly>
                    </div>
                </div>

                @if($puedeNombre)
                    <div class="tw:flex tw:justify-end">
                        <button type="submit" id="btnGuardarNombre" class="{{ $btnPrimary }}">Guardar nombre</button>
                    </div>
                @endif
            </form>
        </div>
    </section>

    {{-- ===================== CORREO DE SEGURIDAD (solo admin) ===================== --}}
    @if($puedePassword)
    <section class="{{ $card }} tw:p-6" id="seccionSeguridad">
        <h2 class="{{ $sectionTitle }}">Correo de seguridad</h2>

        <div class="tw:flex tw:flex-col tw:gap-3 tw:sm:flex-row tw:sm:items-center tw:sm:justify-between">
            <div class="tw:flex tw:min-w-0 tw:items-start tw:gap-3">
                <i data-lucide="shield-check" class="tw:mt-0.5 tw:size-5 tw:shrink-0 tw:text-brand-700"></i>
                <div class="tw:min-w-0">
                    <p id="segEstado" class="tw:m-0 tw:text-sm tw:font-medium tw:text-slate-900">Consultando...</p>
                    <p id="segDetalle" class="{{ $hint }}">Liga tu correo de Google (Gmail). Para cambiar la contraseña te llegará un código a ese correo.</p>
                </div>
            </div>
            <button type="button" id="btnLigarCorreo" class="{{ $btnSecondary }} tw:shrink-0" hidden>
                <i data-lucide="mail" class="tw:size-4"></i>
                <span id="btnLigarTexto">Ligar correo</span>
            </button>
        </div>

        <p id="segSinEnvio" class="tw:m-0 tw:mt-3 tw:border tw:border-slate-200 tw:bg-slate-50 tw:px-3 tw:py-2 tw:text-xs tw:text-slate-600" hidden>
            El servidor todavía no tiene configurado el envío de correos. Avisa a sistemas para activarlo.
        </p>

        <form id="formCorreo" class="tw:mt-5 tw:flex tw:flex-col tw:gap-4 tw:border-t tw:border-slate-100 tw:pt-5" novalidate hidden>
            <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:sm:grid-cols-2">
                <div>
                    <label for="segCorreo" class="{{ $label }}">Correo</label>
                    <input type="email" id="segCorreo" class="{{ $input }}" maxlength="255" autocomplete="email" placeholder="tucorreo@gmail.com" required>
                </div>
                <div>
                    <label for="segActual" class="{{ $label }}">Contraseña actual</label>
                    <input type="password" id="segActual" class="{{ $input }}" autocomplete="current-password" required>
                </div>
            </div>
            <div id="segPasoCodigo" hidden>
                <label for="segCodigo" class="{{ $label }}">Código que te llegó al correo</label>
                <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-3">
                    <input type="text" id="segCodigo" class="{{ $input }} tw:max-w-[160px] tw:font-mono tw:tracking-[0.3em]" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="000000">
                    <button type="button" id="segReenviar" class="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-0 tw:text-[0.8125rem] tw:font-medium tw:text-brand-700 tw:hover:underline tw:disabled:cursor-default tw:disabled:text-slate-400 tw:disabled:no-underline">Reenviar código</button>
                </div>
                <p id="segCodigoHint" class="{{ $hint }}"></p>
            </div>
            <div class="tw:flex tw:justify-end tw:gap-2">
                <button type="button" id="segCancelar" class="{{ $btnSecondary }}">Cancelar</button>
                <button type="submit" id="segEnviar" class="{{ $btnPrimary }}">Enviar código</button>
            </div>
        </form>
    </section>
    @endif

    {{-- ===================== CONTRASEÑA ===================== --}}
    <section class="{{ $card }} tw:p-6">
        <h2 class="{{ $sectionTitle }}">Contraseña</h2>

        @if($puedePassword)
            <form id="formPassword" class="tw:flex tw:flex-col tw:gap-4" novalidate>
                <div class="tw:sm:max-w-[320px]">
                    <label for="pwActual" class="{{ $label }}">Contraseña actual</label>
                    <input type="password" id="pwActual" class="{{ $input }}" autocomplete="current-password" required>
                </div>
                <div class="tw:grid tw:grid-cols-1 tw:gap-4 tw:sm:grid-cols-2">
                    <div>
                        <label for="pwNueva" class="{{ $label }}">Contraseña nueva</label>
                        <input type="password" id="pwNueva" class="{{ $input }}" autocomplete="new-password" minlength="8" required>
                        <p class="{{ $hint }}">Mínimo 8 caracteres, con letras y números.</p>
                    </div>
                    <div>
                        <label for="pwConfirmar" class="{{ $label }}">Confirmar contraseña nueva</label>
                        <input type="password" id="pwConfirmar" class="{{ $input }}" autocomplete="new-password" required>
                    </div>
                </div>
                <div id="pwPasoCodigo" hidden>
                    <label for="pwCodigo" class="{{ $label }}">Código que te llegó al correo</label>
                    <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-3">
                        <input type="text" id="pwCodigo" class="{{ $input }} tw:max-w-[160px] tw:font-mono tw:tracking-[0.3em]" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="000000">
                        <button type="button" id="pwReenviar" class="tw:cursor-pointer tw:border-0 tw:bg-transparent tw:p-0 tw:text-[0.8125rem] tw:font-medium tw:text-brand-700 tw:hover:underline tw:disabled:cursor-default tw:disabled:text-slate-400 tw:disabled:no-underline">Reenviar código</button>
                    </div>
                    <p id="pwCodigoHint" class="{{ $hint }}"></p>
                </div>
                <div class="tw:flex tw:items-center tw:justify-between tw:gap-3">
                    <p id="pwAvisoCorreo" class="{{ $hint }}" hidden></p>
                    <button type="submit" id="btnGuardarPassword" class="{{ $btnPrimary }} tw:ml-auto">Cambiar contraseña</button>
                </div>
            </form>
        @else
            <p class="tw:m-0 tw:text-sm tw:text-slate-600">Para cambiar tu contraseña, pídeselo al administrador.</p>
        @endif
    </section>
</div>

<script>
(() => {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const BRAND = (window.SIGEA_MARCA || {})[700] || '#26687B';
    const FOTO_LADO = 256;          // px de la foto guardada
    const ENTRADA_MAX_MB = 10;      // tamaño máximo del archivo elegido (antes de reducirlo)

    const mensajeError = (resp, fallback) => {
        if (resp && resp.errors) return Object.values(resp.errors).flat().join(' ');
        return (resp && resp.message) || fallback;
    };

    async function enviar(url, { method = 'POST', json, form } = {}) {
        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
        let body;
        if (form) {
            body = form;
        } else if (json) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(json);
        }
        const res = await fetch(url, { method, headers, body });
        let data = null;
        try { data = await res.json(); } catch (e) { /* respuesta no JSON */ }
        if (!res.ok) throw new Error(mensajeError(data, res.status === 419 ? 'La sesión expiró, recarga la página.' : `Error ${res.status}`));
        return data;
    }

    const aviso = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: BRAND });
    const listo = (title) => Swal.fire({ icon: 'success', title, timer: 1500, showConfirmButton: false });

    // ===================== FOTO =====================
    const archivo = document.getElementById('fotoArchivo');
    const preview = document.getElementById('fotoPreview');
    const iniciales = document.getElementById('fotoIniciales');
    const btnCambiar = document.getElementById('btnCambiarFoto');
    const btnQuitar = document.getElementById('btnQuitarFoto');

    /** Recorta al centro en cuadrado y reduce a FOTO_LADO px. Devuelve un Blob webp (o jpeg si no hay webp). */
    function prepararFoto(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                const lado = Math.min(img.naturalWidth, img.naturalHeight);
                const canvas = document.createElement('canvas');
                canvas.width = canvas.height = FOTO_LADO;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, FOTO_LADO, FOTO_LADO);
                ctx.drawImage(img, (img.naturalWidth - lado) / 2, (img.naturalHeight - lado) / 2, lado, lado, 0, 0, FOTO_LADO, FOTO_LADO);
                canvas.toBlob((blob) => {
                    if (blob && blob.type === 'image/webp') return resolve(blob);
                    canvas.toBlob((jpg) => jpg ? resolve(jpg) : reject(new Error('No se pudo procesar la imagen.')), 'image/jpeg', 0.85);
                }, 'image/webp', 0.85);
            };
            img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('El archivo no es una imagen válida.')); };
            img.src = url;
        });
    }

    function mostrarFoto(url) {
        preview.hidden = !url;
        iniciales.hidden = !!url;
        btnQuitar.hidden = !url;
        if (url) preview.src = url;

        // Barra superior
        const actual = document.querySelector('[data-avatar-usuario]');
        if (!actual) return;
        if (url) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = '';
            img.className = 'tw:size-8 tw:shrink-0 tw:object-cover';
            img.setAttribute('data-avatar-usuario', '');
            actual.replaceWith(img);
        } else if (actual.tagName === 'IMG') {
            // Sin foto: se recarga para volver a las iniciales con su estilo
            location.reload();
        }
    }

    btnCambiar.addEventListener('click', () => archivo.click());

    archivo.addEventListener('change', async () => {
        const file = archivo.files[0];
        archivo.value = '';
        if (!file) return;
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            return aviso('warning', 'Formato no válido', 'Elige una imagen JPG, PNG o WEBP.');
        }
        if (file.size > ENTRADA_MAX_MB * 1024 * 1024) {
            return aviso('warning', 'Imagen muy pesada', `Elige una imagen de menos de ${ENTRADA_MAX_MB} MB.`);
        }

        btnCambiar.disabled = true;
        try {
            const blob = await prepararFoto(file);
            const form = new FormData();
            form.append('foto', blob, blob.type === 'image/webp' ? 'foto.webp' : 'foto.jpg');
            const data = await enviar('{{ route('perfil.foto.subir') }}', { form });
            mostrarFoto(data.url);
            listo('Foto actualizada');
        } catch (e) {
            aviso('error', 'No se pudo guardar la foto', e.message);
        } finally {
            btnCambiar.disabled = false;
        }
    });

    btnQuitar.addEventListener('click', async () => {
        const { isConfirmed } = await Swal.fire({
            icon: 'question', title: '¿Quitar tu foto?', text: 'Se mostrarán tus iniciales.',
            showCancelButton: true, confirmButtonText: 'Quitar', cancelButtonText: 'Cancelar', confirmButtonColor: BRAND,
        });
        if (!isConfirmed) return;
        try {
            await enviar('{{ route('perfil.foto.quitar') }}', { method: 'DELETE' });
            mostrarFoto('');
        } catch (e) {
            aviso('error', 'No se pudo quitar la foto', e.message);
        }
    });

    // ===================== NOMBRE =====================
    const formNombre = document.getElementById('formNombre');
    const btnNombre = document.getElementById('btnGuardarNombre');
    if (btnNombre) {
        formNombre.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const input = document.getElementById('perfilNombre');
            const nombre = input.value.replace(/\s+/g, ' ').trim();
            if (nombre.length < 3) return aviso('warning', 'Revisa tu nombre', 'El nombre es muy corto.');

            btnNombre.disabled = true;
            try {
                const data = await enviar('{{ route('perfil.nombre') }}', { method: 'PUT', json: { nombre } });
                input.value = data.nombre;
                document.querySelectorAll('[data-nombre-usuario]').forEach(el => { el.textContent = data.nombre; });
                listo('Nombre guardado');
            } catch (e) {
                aviso('error', 'No se pudo guardar', e.message);
            } finally {
                btnNombre.disabled = false;
            }
        });
    }

    // ===================== CORREO DE SEGURIDAD (solo admin) =====================
    const seg = { verificado: false, correoOculto: '', envio: true };
    const $ = (id) => document.getElementById(id);

    /** Cuenta regresiva en un botón "Reenviar código". */
    function esperaReenvio(btn, segundos) {
        clearInterval(btn._t);
        let quedan = segundos;
        const pinta = () => {
            btn.disabled = quedan > 0;
            btn.textContent = quedan > 0 ? `Reenviar en ${quedan} s` : 'Reenviar código';
        };
        pinta();
        btn._t = setInterval(() => { quedan--; pinta(); if (quedan <= 0) clearInterval(btn._t); }, 1000);
    }

    function pintarSeguridad() {
        $('segEstado').textContent = seg.verificado ? `Ligado a ${seg.correoOculto}` : 'Sin correo ligado';
        $('segDetalle').textContent = seg.verificado
            ? 'Para cambiar tu contraseña te llegará un código a este correo.'
            : 'Liga tu correo de Google (Gmail). Para cambiar la contraseña te llegará un código a ese correo.';
        $('btnLigarTexto').textContent = seg.verificado ? 'Cambiar correo' : 'Ligar correo';
        $('btnLigarCorreo').hidden = false;
        $('segSinEnvio').hidden = seg.envio;
        const aviso = $('pwAvisoCorreo');
        if (aviso) {
            aviso.hidden = !seg.verificado;
            aviso.textContent = seg.verificado ? `Se pedirá un código enviado a ${seg.correoOculto}.` : '';
        }
        reiniciarPassword();
    }

    async function cargarSeguridad() {
        try {
            const r = await enviar('{{ route('perfil.seguridad') }}', { method: 'GET' });
            seg.verificado = !!r.data.verificado;
            seg.correoOculto = r.data.correo_oculto || '';
            seg.envio = !!r.data.envio_configurado;
            pintarSeguridad();
        } catch (e) {
            $('segEstado').textContent = 'No se pudo consultar el correo de seguridad';
            $('segDetalle').textContent = e.message;
        }
    }

    const formCorreo = $('formCorreo');
    let segCodigoEnviado = false;

    function cerrarFormCorreo() {
        formCorreo.reset();
        formCorreo.hidden = true;
        $('segPasoCodigo').hidden = true;
        $('segCorreo').readOnly = false;
        $('segEnviar').textContent = 'Enviar código';
        segCodigoEnviado = false;
    }

    async function pedirCodigoCorreo() {
        const correo = $('segCorreo').value.trim();
        const actual = $('segActual').value;
        if (!/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(correo)) { aviso('warning', 'Revisa el correo', 'Escribe un correo válido.'); return false; }
        if (!actual) { aviso('warning', 'Falta un dato', 'Escribe tu contraseña actual.'); return false; }
        const r = await enviar('{{ route('perfil.correo.codigo') }}', { json: { correo, actual } });
        $('segCodigoHint').textContent = `Lo mandamos a ${r.data.correo_oculto}. Vence en ${r.data.vigencia_min} minutos. Revisa también la carpeta de spam.`;
        esperaReenvio($('segReenviar'), 60);
        return true;
    }

    if (formCorreo) {
        cargarSeguridad();

        $('btnLigarCorreo').addEventListener('click', () => {
            formCorreo.hidden = false;
            $('segCorreo').focus();
        });
        $('segCancelar').addEventListener('click', cerrarFormCorreo);

        $('segReenviar').addEventListener('click', async () => {
            try { await pedirCodigoCorreo(); listo('Código reenviado'); }
            catch (e) { aviso('error', 'No se pudo reenviar', e.message); }
        });

        formCorreo.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const btn = $('segEnviar');
            btn.disabled = true;
            try {
                if (!segCodigoEnviado) {
                    if (!(await pedirCodigoCorreo())) return;
                    segCodigoEnviado = true;
                    $('segCorreo').readOnly = true;
                    $('segPasoCodigo').hidden = false;
                    btn.textContent = 'Confirmar correo';
                    $('segCodigo').focus();
                    return;
                }
                const codigo = $('segCodigo').value.replace(/\D/g, '');
                if (codigo.length !== 6) return aviso('warning', 'Código', 'Escribe los 6 dígitos que te llegaron.');
                const r = await enviar('{{ route('perfil.correo.confirmar') }}', { json: { codigo } });
                seg.verificado = true;
                seg.correoOculto = r.data.correo_oculto;
                cerrarFormCorreo();
                pintarSeguridad();
                listo('Correo ligado');
            } catch (e) {
                aviso('error', 'No se pudo completar', e.message);
            } finally {
                btn.disabled = false;
            }
        });
    }

    // ===================== CONTRASEÑA (solo admin) =====================
    const formPw = document.getElementById('formPassword');
    let pwCodigoEnviado = false;

    function reiniciarPassword() {
        if (!formPw) return;
        pwCodigoEnviado = false;
        $('pwPasoCodigo').hidden = true;
        $('pwCodigo').value = '';
        $('btnGuardarPassword').textContent = seg.verificado ? 'Enviar código' : 'Cambiar contraseña';
    }

    async function pedirCodigoPassword(actual) {
        const r = await enviar('{{ route('perfil.password.codigo') }}', { json: { actual } });
        $('pwCodigoHint').textContent = `Lo mandamos a ${r.data.correo_oculto}. Vence en ${r.data.vigencia_min} minutos. Revisa también la carpeta de spam.`;
        esperaReenvio($('pwReenviar'), 60);
    }

    if (formPw) {
        $('pwReenviar').addEventListener('click', async () => {
            try { await pedirCodigoPassword($('pwActual').value); listo('Código reenviado'); }
            catch (e) { aviso('error', 'No se pudo reenviar', e.message); }
        });

        formPw.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const actual = document.getElementById('pwActual').value;
            const password = document.getElementById('pwNueva').value;
            const confirmar = document.getElementById('pwConfirmar').value;

            if (!actual) return aviso('warning', 'Falta un dato', 'Escribe tu contraseña actual.');
            if (password.length < 8 || !/[A-Za-z]/.test(password) || !/\d/.test(password)) {
                return aviso('warning', 'Contraseña nueva', 'Debe tener al menos 8 caracteres, con letras y números.');
            }
            if (password !== confirmar) return aviso('warning', 'No coinciden', 'La confirmación no coincide con la contraseña nueva.');

            const btn = document.getElementById('btnGuardarPassword');
            btn.disabled = true;
            try {
                // Con correo ligado: primero se manda el código, luego se cambia con él
                if (seg.verificado && !pwCodigoEnviado) {
                    await pedirCodigoPassword(actual);
                    pwCodigoEnviado = true;
                    $('pwPasoCodigo').hidden = false;
                    btn.textContent = 'Cambiar contraseña';
                    $('pwCodigo').focus();
                    return;
                }
                const datos = { actual, password, password_confirmation: confirmar };
                if (seg.verificado) {
                    datos.codigo = $('pwCodigo').value.replace(/\D/g, '');
                    if (datos.codigo.length !== 6) return aviso('warning', 'Código', 'Escribe los 6 dígitos que te llegaron.');
                }
                await enviar('{{ route('perfil.password') }}', { method: 'PUT', json: datos });
                formPw.reset();
                reiniciarPassword();
                listo('Contraseña actualizada');
            } catch (e) {
                aviso('error', 'No se pudo cambiar', e.message);
            } finally {
                btn.disabled = false;
            }
        });
    }
})();
</script>
@endsection

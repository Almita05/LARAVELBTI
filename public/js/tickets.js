/*
 * Tickets: reporte de errores del sistema.
 * La vista (resources/views/tickets/index.blade.php) solo trae el HTML y window.TICKETS_CFG; todo lo demás está aquí.
 *
 * Flujo: QA reporta (ABIERTO) -> el admin lo atiende (EN_PROCESO) -> lo marca RESUELTO o NO_PROCEDE
 *        -> QA lo vuelve a probar: CERRAR si quedó, REABRIR si sigue fallando.
 */
(function () {
    'use strict';

    const CFG = window.TICKETS_CFG || {};
    const MAX_IMAGENES = 6;
    const MAX_BYTES = 5 * 1024 * 1024;
    const TIPOS_OK = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // "2026-12-24 09:48" -> "24/12/2026 09:48"
    const fecha = v => {
        const m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}:\d{2}))?/);
        return m ? `${m[3]}/${m[2]}/${m[1]}${m[4] ? ' ' + m[4] : ''}` : '';
    };
    const aviso = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: '#26687B' });

    let catalogos = { prioridades: {}, estatus: {}, modulos: {} };
    let filtroEstatus = 'PENDIENTES';
    let ticketActual = null;
    let buscarTimer = null;

    const CHIPS = [
        ['PENDIENTES', 'Pendientes'], ['RESUELTO', 'Por verificar'], ['CERRADO', 'Cerrados'],
        ['NO_PROCEDE', 'No procede'], ['TODOS', 'Todos'],
    ];
    const badgePrioridad = p => `<span class="tk-badge tk-p-${esc(p)}">${esc(catalogos.prioridades[p] || p)}</span>`;
    const badgeEstatus = e => `<span class="tk-badge tk-e-${esc(e)}">${esc(catalogos.estatus[e] || e)}</span>`;

    async function api(url, opciones = {}) {
        const op = { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrf }, ...opciones };
        if (op.body && !(op.body instanceof FormData) && typeof op.body !== 'string') {
            op.headers['Content-Type'] = 'application/json';
            op.body = JSON.stringify(op.body);
        }
        try {
            const res = await fetch(url, op);
            const data = await res.json().catch(() => ({}));
            // Errores de validación de Laravel (422): el primer mensaje
            if (res.status === 422 && data.errors) {
                data.message = Object.values(data.errors).flat()[0] || data.message;
            }
            return { ok: res.ok && data.success !== false, data, status: res.status };
        } catch (e) {
            return { ok: false, data: { message: 'No hubo conexión con el servidor.' }, status: 0 };
        }
    }
    const msg = (r, def) => (r.data && (r.data.message || r.data.error)) || def;

    function llenarSelect(sel, mapa, primera) {
        const actual = sel.value;
        sel.innerHTML = `<option value="">${primera}</option>` +
            Object.entries(mapa).map(([k, v]) => `<option value="${esc(k)}">${esc(v)}</option>`).join('');
        sel.value = actual;
    }

    // ------------------------------------------------------------------ lista

    window.cargarTickets = async function () {
        const params = new URLSearchParams();
        if (filtroEstatus !== 'TODOS') params.set('estatus', filtroEstatus);
        if ($('tkFiltroPrioridad').value) params.set('prioridad', $('tkFiltroPrioridad').value);
        if ($('tkFiltroModulo').value) params.set('modulo', $('tkFiltroModulo').value);
        if ($('tkBuscar').value.trim()) params.set('q', $('tkBuscar').value.trim());

        const r = await api(`/tickets/listar?${params}`);
        const tbody = $('tkTabla');
        if (!r.ok) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${esc(msg(r, 'No se pudieron cargar los tickets.'))}</td></tr>`;
            return;
        }
        catalogos = r.data.catalogos || catalogos;
        llenarSelect($('tkFiltroPrioridad'), catalogos.prioridades, 'Toda prioridad');
        llenarSelect($('tkFiltroModulo'), catalogos.modulos, 'Todos los módulos');
        pintarChips(r.data.conteo || {});

        const lista = r.data.tickets || [];
        if (!lista.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-5 text-muted">No hay tickets con estos filtros.</td></tr>`;
            return;
        }
        tbody.innerHTML = lista.map(t => `
            <tr onclick="abrirTicket(${t.id})">
                <td><span class="tk-folio">${esc(t.folio)}</span></td>
                <td><b style="font-weight: 600;">${esc(t.titulo)}</b>
                    <span class="tk-sub">${esc(t.modulo_txt)}${t.afectado ? ' · ' + esc(t.afectado) : ''}</span></td>
                <td>${badgePrioridad(t.prioridad)}</td>
                <td>${badgeEstatus(t.estatus)}</td>
                <td>${esc(t.reportado_nombre)}<span class="tk-sub">${esc(fecha(t.creado_en))}</span></td>
                <td class="tk-contadores">
                    ${t.num_imagenes ? `<span title="Imágenes"><i class="ti ti-photo"></i>${t.num_imagenes}</span>` : ''}
                    ${t.num_comentarios ? `<span title="Comentarios" class="ms-2"><i class="ti ti-message"></i>${t.num_comentarios}</span>` : ''}
                </td>
            </tr>`).join('');
    };

    function pintarChips(conteo) {
        $('tkChips').innerHTML = CHIPS.map(([k, txt]) =>
            `<button type="button" class="tk-chip ${k === filtroEstatus ? 'activo' : ''}" data-estatus="${k}" aria-pressed="${k === filtroEstatus}">
                ${txt}<b>${conteo[k] ?? 0}</b></button>`).join('');
    }

    // ------------------------------------------------------------------ imágenes (elegir, arrastrar, pegar)

    function zonaImagenes(dropId, inputId, previasId) {
        const archivos = [];
        const drop = $(dropId), input = $(inputId), previas = $(previasId);

        function pintar() {
            previas.innerHTML = '';
            archivos.forEach((f, i) => {
                const div = document.createElement('div');
                div.className = 'tk-previa';
                const img = document.createElement('img');
                img.alt = f.name;
                img.src = URL.createObjectURL(f);
                img.onload = () => URL.revokeObjectURL(img.src);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = '×';
                btn.setAttribute('aria-label', `Quitar ${f.name}`);
                btn.onclick = () => { archivos.splice(i, 1); pintar(); };
                div.append(img, btn);
                previas.appendChild(div);
            });
        }
        function agregar(lista) {
            for (const f of lista) {
                if (!TIPOS_OK.includes(f.type)) { aviso('warning', 'Archivo no válido', `${f.name}: solo imágenes JPG, PNG, WEBP o GIF.`); continue; }
                if (f.size > MAX_BYTES) { aviso('warning', 'Imagen muy pesada', `${f.name} pesa más de 5 MB.`); continue; }
                if (archivos.length >= MAX_IMAGENES) { aviso('warning', 'Demasiadas imágenes', `Máximo ${MAX_IMAGENES} por envío.`); break; }
                // Las imágenes pegadas llegan como "image.png": se les pone un nombre con la hora
                const nombre = f.name && f.name !== 'image.png' ? f.name : `captura-${Date.now()}.png`;
                archivos.push(new File([f], nombre, { type: f.type }));
            }
            pintar();
        }

        drop.addEventListener('click', () => input.click());
        drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
        input.addEventListener('change', () => { agregar(input.files); input.value = ''; });
        drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('encima'); });
        drop.addEventListener('dragleave', () => drop.classList.remove('encima'));
        drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('encima'); agregar(e.dataTransfer.files); });

        return {
            archivos,
            agregar,
            limpiar() { archivos.length = 0; pintar(); },
            agregarA(fd) { archivos.forEach(f => fd.append('imagenes[]', f)); },
        };
    }

    // Ctrl+V: la imagen pegada va al formulario que esté abierto
    let zonaActiva = null;
    document.addEventListener('paste', e => {
        if (!zonaActiva) return;
        const imgs = [...(e.clipboardData?.files || [])].filter(f => f.type.startsWith('image/'));
        if (imgs.length) { e.preventDefault(); zonaActiva.agregar(imgs); }
    });

    // ------------------------------------------------------------------ nuevo ticket

    let zonaNuevo = null;

    window.abrirNuevoTicket = function () {
        const form = $('formNuevoTicket');
        form.reset();
        zonaNuevo.limpiar();
        llenarSelect($('tkModulo'), catalogos.modulos, 'Selecciona...');
        bootstrap.Modal.getOrCreateInstance($('modalNuevoTicket')).show();
    };

    async function enviarNuevo(e) {
        e.preventDefault();
        const form = e.target;
        const titulo = form.titulo.value.trim(), pasos = form.pasos.value.trim();
        const esperado = form.esperado.value.trim(), descripcion = form.descripcion.value.trim();
        if (!titulo) return aviso('warning', 'Falta el título', 'Escribe un título corto del error.');
        if (!form.modulo.value) return aviso('warning', 'Falta el módulo', 'Elige en qué parte del sistema ocurre.');
        if (!pasos) return aviso('warning', 'Faltan los pasos', 'Escribe qué hiciste para que saliera el error.');
        if (!descripcion) return aviso('warning', 'Falta qué pasó', 'Escribe qué pasó en realidad.');

        const fd = new FormData();
        fd.append('titulo', titulo);
        fd.append('modulo', form.modulo.value);
        fd.append('afectado', form.afectado.value.trim());
        fd.append('prioridad', form.prioridad.value || 'MEDIA');
        fd.append('pasos', pasos);
        fd.append('esperado', esperado);
        fd.append('descripcion', descripcion);
        zonaNuevo.agregarA(fd);

        const btn = $('tkBtnEnviar');
        btn.disabled = true;
        const r = await api('/tickets', { method: 'POST', body: fd });
        btn.disabled = false;
        if (!r.ok) return aviso('error', 'No se registró', msg(r, 'Intenta de nuevo.'));
        bootstrap.Modal.getOrCreateInstance($('modalNuevoTicket')).hide();
        Swal.fire({ icon: 'success', title: r.data.folio || 'Registrado', text: 'Reporte registrado. Gracias.', timer: 1800, showConfirmButton: false });
        filtroEstatus = 'PENDIENTES';
        cargarTickets();
    }

    // ------------------------------------------------------------------ detalle

    let zonaComentario = null;

    window.abrirTicket = async function (id) {
        $('tituloDetalleTicket').textContent = 'Ticket';
        $('subDetalleTicket').textContent = '';
        $('tkDetalleCuerpo').innerHTML = '<div class="text-center py-4 text-muted">Cargando...</div>';
        bootstrap.Modal.getOrCreateInstance($('modalDetalleTicket')).show();
        const r = await api(`/tickets/${id}`);
        if (!r.ok) {
            $('tkDetalleCuerpo').innerHTML = `<div class="text-center py-4 text-danger">${esc(msg(r, 'No se pudo abrir el ticket.'))}</div>`;
            return;
        }
        catalogos = r.data.catalogos || catalogos;
        ticketActual = r.data.ticket;
        pintarDetalle(ticketActual);
    };

    const imgUrl = id => `/tickets/imagen/${id}`;
    const galeria = ids => ids.length
        ? `<div class="tk-galeria">${ids.map(id => `<a href="${imgUrl(id)}" target="_blank" rel="noopener" title="Abrir imagen"><img src="${imgUrl(id)}" alt="Captura del error" loading="lazy"></a>`).join('')}</div>`
        : '';

    function textoHistorial(h) {
        const nombreE = v => esc(catalogos.estatus[v] || v || '');
        const nombreP = v => esc(catalogos.prioridades[v] || v || '');
        switch (h.tipo) {
            case 'CREADO': return 'reportó el error';
            case 'COMENTARIO': return 'comentó';
            case 'PRIORIDAD': return `cambió la prioridad de <b>${nombreP(h.valor_anterior)}</b> a <b>${nombreP(h.valor_nuevo)}</b>`;
            case 'ESTATUS':
                if (h.valor_nuevo === 'CERRADO') return 'verificó que quedó y lo <b>cerró</b>';
                if (h.valor_anterior === 'RESUELTO' && h.valor_nuevo === 'ABIERTO') return '<b>lo reabrió</b>: sigue fallando';
                return `cambió el estatus a <b>${nombreE(h.valor_nuevo)}</b>`;
            default: return esc(h.tipo);
        }
    }

    function pintarDetalle(t) {
        $('tituloDetalleTicket').textContent = `${t.folio} · ${t.titulo}`;
        $('subDetalleTicket').textContent = `Reportado por ${t.reportado_nombre} el ${fecha(t.creado_en)}`;

        const historial = (t.historial || []).map(h => `
            <li class="${h.tipo === 'COMENTARIO' ? 'es-comentario' : ''}">
                <div class="tk-h-cab"><b>${esc(h.usuario_nombre)}</b> ${textoHistorial(h)} · ${esc(fecha(h.creado_en))}</div>
                ${h.texto ? `<div class="tk-h-texto">${esc(h.texto)}</div>` : ''}
                ${galeria(h.imagenes || [])}
            </li>`).join('');

        const abierto = !['CERRADO', 'NO_PROCEDE'].includes(t.estatus);
        let acciones = '';

        if (t.estatus === 'RESUELTO' && CFG.puedeCrear) {
            acciones += `
                <div class="tk-panel tk-panel-verificar">
                    <h6><i class="ti ti-checklist"></i> Vuelve a probarlo</h6>
                    <p class="tk-ayuda mt-0 mb-2">Se marcó como resuelto. Prueba de nuevo el caso y confirma.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="tk-btn tk-btn-ok" onclick="verificarTicket('CERRAR')"><i class="ti ti-check"></i> Ya quedó, cerrar</button>
                        <button type="button" class="tk-btn tk-btn-warn" onclick="verificarTicket('REABRIR')"><i class="ti ti-arrow-back-up"></i> Sigue fallando</button>
                    </div>
                </div>`;
        }

        if (CFG.esAdmin) {
            const opcionesEstatus = ['ABIERTO', 'EN_PROCESO', 'RESUELTO', 'NO_PROCEDE']
                .filter(e => e !== t.estatus)
                .map(e => `<option value="${e}">${esc(catalogos.estatus[e])}</option>`).join('');
            const opcionesPrioridad = Object.entries(catalogos.prioridades)
                .map(([k, v]) => `<option value="${k}" ${k === t.prioridad ? 'selected' : ''}>${esc(v)}</option>`).join('');
            acciones += `
                <div class="tk-panel tk-panel-admin">
                    <h6><i class="ti ti-tool"></i> Atender (administrador)</h6>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="tk-label" for="tkNuevoEstatus">Cambiar estatus a</label>
                            <select class="tk-campo" id="tkNuevoEstatus">${opcionesEstatus}</select>
                        </div>
                        <div class="col-md-8">
                            <label class="tk-label" for="tkTextoEstatus">Qué se hizo / nota para QA</label>
                            <input type="text" class="tk-campo" id="tkTextoEstatus" maxlength="5000" placeholder="Obligatorio al marcar Resuelto o No procede">
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2 justify-content-between">
                            <button type="button" class="tk-btn tk-btn-primary" onclick="cambiarEstatus()"><i class="ti ti-check"></i> Guardar estatus</button>
                            <div class="d-flex gap-2 align-items-center">
                                <label class="tk-label mb-0" for="tkNuevaPrioridad">Prioridad</label>
                                <select class="tk-select" id="tkNuevaPrioridad" onchange="cambiarPrioridad(this.value)">${opcionesPrioridad}</select>
                            </div>
                        </div>
                    </div>
                </div>`;
        }

        const comentar = abierto && CFG.puedeCrear ? `
            <div class="tk-panel">
                <h6><i class="ti ti-message"></i> Agregar comentario</h6>
                <textarea class="tk-campo" id="tkComentario" maxlength="5000" style="min-height: 70px;" placeholder="Información adicional, otro caso donde también falla..."></textarea>
                <div class="tk-drop mt-2" id="tkDropComentario" tabindex="0" role="button" aria-label="Agregar imágenes al comentario">
                    <i class="ti ti-photo-plus"></i> <b>Agregar imágenes</b> o pégalas con Ctrl+V
                </div>
                <input type="file" id="tkArchivosComentario" accept="image/png,image/jpeg,image/webp,image/gif" multiple hidden>
                <div class="tk-previas" id="tkPreviasComentario"></div>
                <div class="text-end mt-2"><button type="button" class="tk-btn tk-btn-primary" id="tkBtnComentar" onclick="enviarComentario()"><i class="ti ti-send"></i> Comentar</button></div>
            </div>` : '';

        $('tkDetalleCuerpo').innerHTML = `
            <div class="tk-det-cab">${badgeEstatus(t.estatus)} ${badgePrioridad(t.prioridad)}</div>
            <div class="tk-datos">
                <div><span>Módulo</span><b>${esc(t.modulo_txt)}</b></div>
                <div><span>Afectado</span><b>${esc(t.afectado || '-')}</b></div>
                <div><span>Reportó</span><b>${esc(t.reportado_nombre)}</b></div>
                <div><span>Última actualización</span><b>${esc(fecha(t.actualizado_en))}</b></div>
            </div>
            <div class="row g-3">
                <div class="col-lg-7">
                    ${t.pasos ? `
                        <div class="tk-seccion mt-0">Pasos para reproducirlo</div>
                        <div class="tk-descripcion">${esc(t.pasos)}</div>
                        ${t.esperado ? `<div class="tk-apartado">Qué esperaba</div><div class="tk-descripcion">${esc(t.esperado)}</div>` : ''}
                        <div class="tk-apartado">Qué pasó</div>
                        <div class="tk-descripcion">${esc(t.descripcion)}</div>`
                    : `
                        <div class="tk-seccion mt-0">Descripción</div>
                        <div class="tk-descripcion">${esc(t.descripcion)}</div>`}
                    ${t.imagenes.length ? `<div class="tk-seccion">Capturas</div>${galeria(t.imagenes.map(i => i.id))}` : ''}
                    ${acciones}
                    ${comentar}
                </div>
                <div class="col-lg-5">
                    <div class="tk-seccion mt-0">Historial</div>
                    <ul class="tk-historial">${historial}</ul>
                </div>
            </div>`;

        zonaComentario = $('tkDropComentario') ? zonaImagenes('tkDropComentario', 'tkArchivosComentario', 'tkPreviasComentario') : null;
        zonaActiva = zonaComentario;
    }

    async function recargarDetalle(mensaje) {
        if (mensaje) Swal.fire({ icon: 'success', title: mensaje, timer: 1400, showConfirmButton: false });
        await abrirTicket(ticketActual.id);
        cargarTickets();
    }

    window.enviarComentario = async function () {
        const texto = $('tkComentario').value.trim();
        if (!texto && !zonaComentario.archivos.length) return aviso('warning', 'Comentario vacío', 'Escribe algo o agrega una imagen.');
        const fd = new FormData();
        fd.append('texto', texto);
        zonaComentario.agregarA(fd);
        $('tkBtnComentar').disabled = true;
        const r = await api(`/tickets/${ticketActual.id}/comentarios`, { method: 'POST', body: fd });
        if ($('tkBtnComentar')) $('tkBtnComentar').disabled = false;
        if (!r.ok) return aviso('error', 'No se guardó', msg(r, 'Intenta de nuevo.'));
        recargarDetalle('Comentario agregado');
    };

    window.verificarTicket = async function (resultado) {
        let texto = '';
        if (resultado === 'REABRIR') {
            const res = await Swal.fire({
                title: '¿Qué sigue fallando?', input: 'textarea', inputPlaceholder: 'Describe lo que volviste a probar y qué pasó',
                showCancelButton: true, confirmButtonText: 'Reabrir', cancelButtonText: 'Cancelar', confirmButtonColor: '#C2410C',
                inputValidator: v => (!v || !v.trim()) ? 'Escribe qué sigue fallando.' : undefined,
            });
            if (!res.isConfirmed) return;
            texto = res.value.trim();
        } else {
            const res = await Swal.fire({
                title: '¿Ya quedó?', text: 'El ticket se cerrará.', icon: 'question', showCancelButton: true,
                confirmButtonText: 'Sí, cerrar', cancelButtonText: 'Cancelar', confirmButtonColor: '#15803D',
            });
            if (!res.isConfirmed) return;
        }
        const r = await api(`/tickets/${ticketActual.id}/verificar`, { method: 'POST', body: { resultado, texto } });
        if (!r.ok) return aviso('error', 'No se guardó', msg(r, 'Intenta de nuevo.'));
        recargarDetalle(resultado === 'CERRAR' ? 'Ticket cerrado' : 'Ticket reabierto');
    };

    window.cambiarEstatus = async function () {
        const estatus = $('tkNuevoEstatus').value;
        const texto = $('tkTextoEstatus').value.trim();
        if (['RESUELTO', 'NO_PROCEDE'].includes(estatus) && !texto) {
            return aviso('warning', 'Falta la nota', 'Escribe qué se hizo (o por qué no procede), para que QA sepa qué revisar.');
        }
        const r = await api(`/tickets/${ticketActual.id}/estatus`, { method: 'POST', body: { estatus, texto } });
        if (!r.ok) return aviso('error', 'No se guardó', msg(r, 'Intenta de nuevo.'));
        recargarDetalle(r.data.message || 'Estatus actualizado');
    };

    window.cambiarPrioridad = async function (prioridad) {
        if (prioridad === ticketActual.prioridad) return;
        const r = await api(`/tickets/${ticketActual.id}/prioridad`, { method: 'POST', body: { prioridad } });
        if (!r.ok) {
            $('tkNuevaPrioridad').value = ticketActual.prioridad;
            return aviso('error', 'No se guardó', msg(r, 'Intenta de nuevo.'));
        }
        recargarDetalle('Prioridad actualizada');
    };

    // ------------------------------------------------------------------ inicio

    document.addEventListener('DOMContentLoaded', () => {
        if ($('tkDropNuevo')) zonaNuevo = zonaImagenes('tkDropNuevo', 'tkArchivosNuevo', 'tkPreviasNuevo');
        $('formNuevoTicket').addEventListener('submit', enviarNuevo);
        $('modalNuevoTicket').addEventListener('shown.bs.modal', () => { zonaActiva = zonaNuevo; $('tkTitulo').focus(); });
        $('modalNuevoTicket').addEventListener('hidden.bs.modal', () => { zonaActiva = null; });
        $('modalDetalleTicket').addEventListener('hidden.bs.modal', () => { zonaActiva = null; ticketActual = null; });

        $('tkChips').addEventListener('click', e => {
            const b = e.target.closest('[data-estatus]');
            if (!b) return;
            filtroEstatus = b.dataset.estatus;
            cargarTickets();
        });
        $('tkFiltroPrioridad').addEventListener('change', cargarTickets);
        $('tkFiltroModulo').addEventListener('change', cargarTickets);
        $('tkBuscar').addEventListener('input', () => { clearTimeout(buscarTimer); buscarTimer = setTimeout(cargarTickets, 300); });

        cargarTickets();
    });
})();

@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- TomSelect -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<div class="page-container" style="min-height: 80vh;">
    {{-- Encabezado --}}
    <header class="tw:mb-5">
        <h1 class="tw:m-0 tw:text-[1.5rem] tw:font-bold tw:tracking-tight tw:text-slate-900">Reportes de asistencia</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Asistencia del grupo y de cada alumno.</p>
    </header>

    {{-- Plantel y grupo --}}
    <div class="ra-barra">
        <div class="ra-planteles" role="group" aria-label="Plantel">
            <button type="button" class="ra-plantel active" data-cct="2" onclick="raElegirPlantel(2)">BTI</button>
            <button type="button" class="ra-plantel" data-cct="3" onclick="raElegirPlantel(3)">BGNE</button>
        </div>
        <div class="ra-combo">
            <i class="ti ti-users ra-combo-icono"></i>
            <input type="text" id="raGrupoInput" class="ra-input" placeholder="Clave del grupo o nombre del alumno…" autocomplete="off"
                role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="raGrupoLista"
                oninput="raBuscar(this.value)" onfocus="raBuscar(this.value)" onkeydown="raTeclado(event)" onblur="setTimeout(raCerrar, 150)">
            <button type="button" id="raGrupoLimpiar" class="ra-limpiar" onclick="raLimpiar()" aria-label="Limpiar grupo" hidden>
                <i class="ti ti-x"></i>
            </button>
            <div id="raGrupoLista" class="ra-lista" role="listbox" hidden></div>
        </div>
    </div>

    <!-- Contenido del Reporte (Se muestra al seleccionar un grupo) -->
    <div id="seccion-reporte" class="d-none">
        
        <!-- Pestañas del Reporte -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <ul class="nav nav-pills border-0 p-1" style="border-radius: 0; gap: 4px; background: rgba(0, 0, 0, 0.06); border: 1px solid rgba(49, 125, 146, 0.1) !important;">
                <li class="nav-item">
                    <button class="nav-link active px-4 py-2 border-0 rounded-3 fw-medium" id="tab-materias" onclick="alternarTab('MATERIAS')" style="font-size: 0.82rem; transition: 0.2s;">
                        <i class="fa-solid fa-book me-1"></i>Porcentaje por Asignatura
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link px-4 py-2 border-0 rounded-3 fw-medium" id="tab-alumnos" onclick="alternarTab('ALUMNOS')" style="font-size: 0.82rem; transition: 0.2s;">
                        <i class="fa-solid fa-user-graduate me-1"></i>Historial por Alumno
                    </button>
                </li>
            </ul>
        </div>

        <!-- VISTA 1: PORCENTAJE POR ASIGNATURA -->
        <div id="vista-materias">
            <div id="aviso-pases-docentes" class="d-none mb-3"></div>
            <div class="row g-4" id="grid-materias">
                <!-- Renderizado dinámicamente con JS -->
            </div>
            <p class="text-muted mt-3 mb-0" style="font-size: 0.72rem;">
                «Pase del docente» cuenta solo las clases en que el docente pasó lista en su materia (registro aparte del pase general),
                desde que los dos pases se guardan por separado. El porcentaje grande de cada tarjeta combina el pase del docente y, si no lo hubo, el general.
            </p>
        </div>

        <!-- VISTA 2: HISTORIAL POR ALUMNO -->
        <div id="vista-alumnos" class="d-none">
            <!-- Barra de Selección de Alumno -->
            <div class="card border-0 mb-4 shadow-sm" style="border-radius: 0; background: rgba(255, 255, 255, 0.25); border: 1px solid rgba(49, 125, 146, 0.12) !important; position: relative; z-index: 100;">
                <div class="card-body p-4 d-flex flex-column flex-md-row align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 w-100">
                        <label class="text-muted fw-semibold mb-0" style="font-size: 0.88rem; min-width: 140px;">Seleccionar Alumno:</label>
                        <div class="flex-grow-1">
                            <select id="select-alumno" class="form-select border-0" onchange="cargarHistorialAlumno(this.value)">
                                <option value="">-- Seleccione un alumno --</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline de Historial -->
            <div id="historial-timeline-container">
                <!-- Renderizado dinámicamente con JS -->
                <div class="text-center py-5 text-muted" id="mensaje-vacio-alumno">
                    <i class="fa-solid fa-arrow-pointer mb-3" style="font-size: 2.5rem; color: rgba(49, 125, 146, 0.4);"></i>
                    <h5>Selecciona un alumno para consultar su historial de asistencia</h5>
                </div>
            </div>
        </div>

    </div>

    <!-- Reporte BTI (pase de lista diario; reglas propias de BTI) -->
    @include('alumnos.partials.reporte_asistencias_bti')

    <!-- Estado Inicial Vacío -->
    <div class="text-center py-5 text-muted" id="mensaje-vacio-grupo">
        <p class="tw:m-0 tw:text-sm tw:text-slate-500">Elige el plantel y busca el grupo, por su clave o por el nombre de un alumno.</p>
    </div>
</div>

<style>
    /* Estilo Premium de pestañas */
    .nav-pills .nav-link {
        color: #64748b;
        background: transparent;
    }
    .nav-pills .nav-link.active {
        background-color: rgb(49, 125, 146) !important;
        color: #fff !important;
        box-shadow: 0 4px 10px rgba(49, 125, 146, 0.25);
    }
    
    /* Card Premium */
    .card-materia-reporte {
        border-radius: 0; 
        background: rgba(255, 255, 255, 0.65); 
        border: 1px solid rgba(49, 125, 146, 0.18) !important; 
        backdrop-filter: blur(12px); 
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .card-materia-reporte:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(49, 125, 146, 0.15) !important;
    }

    /* Anillo de Progreso SVG */
    .progress-ring {
        transform: rotate(-90deg);
        transform-origin: 50% 50%;
    }
    .progress-ring__circle {
        stroke-dasharray: 157;
        stroke-dashoffset: 157;
        transition: stroke-dashoffset 0.35s;
    }

    /* Badges de Asistencia */
    .badge-asist-status {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 0;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        letter-spacing: 0.2px;
        border: 1px solid transparent;
    }
    .badge-status-A {
        background-color: #dcfce7;
        color: #166534;
        border-color: #bbf7d0;
    }
    .badge-status-F {
        background-color: #fee2e2;
        color: #991b1b;
        border-color: #fecaca;
    }
    .badge-status-R {
        background-color: #fef9c3;
        color: #854d0e;
        border-color: #fef08a;
    }
    .badge-status-J {
        background-color: #ccfbf1;
        color: #0f766e;
        border-color: #99f6e4;
    }
    .badge-status-SIN_REGISTRO {
        background-color: #f1f5f9;
        color: #64748b;
        border-color: #cbd5e1;
    }

    /* Timeline Styles */
    .timeline-day {
        position: relative;
        padding-left: 24px;
        border-left: 2px solid rgba(49, 125, 146, 0.2);
        margin-bottom: 25px;
    }
    .timeline-day::before {
        content: '';
        position: absolute;
        left: -7px;
        top: 6px;
        width: 12px;
        height: 12px;
        border-radius:0;
        background-color: rgb(49, 125, 146);
        border: 2px solid white;
    }

    /* Plantel y grupo */
    .ra-barra { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; background: #FFFFFF; border: 1px solid #E2E8F0; padding: 14px 16px; margin-bottom: 20px; position: relative; z-index: 100; }
    .ra-planteles { display: inline-flex; background: #F1F5F9; padding: 4px; gap: 2px; }
    .ra-plantel { border: 0; background: transparent; padding: 6px 16px; font-size: 0.8125rem; font-weight: 600; color: #475569; cursor: pointer; }
    .ra-plantel.active { background: var(--color-brand-700); color: #FFFFFF; }
    .ra-combo { position: relative; flex: 1; min-width: 260px; }
    .ra-combo-icono { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #94A3B8; }
    .ra-input { width: 100%; height: 40px; border: 1px solid #E2E8F0; padding: 0 36px 0 34px; font-size: 0.875rem; color: #0F172A; outline: none; }
    .ra-input:focus { border-color: var(--color-brand-700); box-shadow: 0 0 0 4px color-mix(in srgb, var(--color-brand-700) 10%, transparent); }
    .ra-limpiar { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #94A3B8; padding: 4px 6px; cursor: pointer; }
    .ra-limpiar[hidden], .ra-lista[hidden] { display: none; }
    .ra-lista { position: absolute; top: calc(100% + 4px); left: 0; right: 0; max-height: 340px; overflow-y: auto; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08); z-index: 1060; }
    .ra-seccion { padding: 8px 12px 4px; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: #94A3B8; }
    .ra-opcion { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 10px; border: 0; background: transparent; padding: 8px 12px; text-align: left; cursor: pointer; }
    .ra-opcion:hover, .ra-opcion.activa { background: var(--color-brand-50); }
    .ra-opcion:disabled { cursor: not-allowed; opacity: 0.6; background: transparent; }
    .ra-opcion b { font-size: 0.8125rem; color: #0F172A; }
    .ra-opcion .ra-clave { font-family: 'JetBrains Mono', monospace; }
    .ra-opcion small { display: block; font-size: 0.75rem; color: #64748B; }
    .ra-tag { font-size: 0.6875rem; font-weight: 600; color: #475569; background: #F1F5F9; border: 1px solid #E2E8F0; padding: 0 6px; white-space: nowrap; }
    .ra-vacio { padding: 12px; text-align: center; font-size: 0.8125rem; color: #64748B; }

    /* Asegurar que el menú de TomSelect siempre esté al frente */
    .ts-dropdown {
        z-index: 1050 !important;
    }
</style>

<script>
    let activeGroupId = null;
    let selectedTab = 'MATERIAS'; // 'MATERIAS' o 'ALUMNOS'
    let tomSelectAlumno = null;

    document.addEventListener("DOMContentLoaded", function() {
        tomSelectAlumno = new TomSelect("#select-alumno", {
            create: false,
            placeholder: "Seleccione un alumno del grupo..."
        });
    });

    function alternarTab(tab) {
        selectedTab = tab;
        
        document.getElementById('tab-materias').classList.remove('active');
        document.getElementById('tab-alumnos').classList.remove('active');
        
        document.getElementById('vista-materias').classList.add('d-none');
        document.getElementById('vista-alumnos').classList.add('d-none');
        
        if (tab === 'MATERIAS') {
            document.getElementById('tab-materias').classList.add('active');
            document.getElementById('vista-materias').classList.remove('d-none');
        } else {
            document.getElementById('tab-alumnos').classList.add('active');
            document.getElementById('vista-alumnos').classList.remove('d-none');
        }
    }

    // Centro de trabajo por grupo: BTI (2) y BGNE (3) manejan las asistencias distinto
    const CCT_BTI = 2;
    const cctPorGrupo = @json(collect($grupos)->mapWithKeys(fn ($g) => [$g['id'] => (int) ($g['id_centroTrabajo'] ?? 0)]));

    // ===================== Plantel y grupo (clave o nombre de alumno) =====================
    const RA_GRUPOS = @json($grupos);
    const RA_GRUPO_POR_ID = new Map(RA_GRUPOS.map(g => [String(g.id), g]));
    let raPlantel = 2;
    let raOpciones = [], raActiva = -1, raAlumnos = [], raAlumnosTexto = '', raAlumnosReq = 0, raTimer = null, raBuscando = false;
    const raNorm = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
    const raEsc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function raElegirPlantel(cct) {
        if (raPlantel === cct) return;
        raPlantel = cct;
        document.querySelectorAll('.ra-plantel').forEach(b => b.classList.toggle('active', Number(b.dataset.cct) === cct));
        raLimpiar();
        raAlumnosTexto = '';
    }

    function raLimpiar() {
        document.getElementById('raGrupoInput').value = '';
        document.getElementById('raGrupoLimpiar').hidden = true;
        raCerrar();
        cargarReportesGrupo('');
    }

    function raCerrar() {
        document.getElementById('raGrupoLista').hidden = true;
        document.getElementById('raGrupoInput').setAttribute('aria-expanded', 'false');
        raActiva = -1;
    }

    function raBuscarAlumnos(texto) {
        clearTimeout(raTimer);
        const req = ++raAlumnosReq;
        if (texto.length < 3) { raAlumnos = []; raAlumnosTexto = ''; raBuscando = false; return; }
        if (texto === raAlumnosTexto) return;
        raBuscando = true;
        raTimer = setTimeout(async () => {
            let data = null;
            try {
                const params = new URLSearchParams({ search: texto, limit: 12, page: 1 });
                data = await fetch(`/alumnos/lista?${params}`, { headers: { Accept: 'application/json' } }).then(r => r.json());
            } catch (e) { data = null; }
            if (req !== raAlumnosReq) return;
            raBuscando = false;
            raAlumnosTexto = texto;
            raAlumnos = (data?.data || []).map(al => {
                const idGrupo = al.idGrupo ?? al.id_grupo;
                const g = idGrupo != null ? RA_GRUPO_POR_ID.get(String(idGrupo)) : null;
                const nombre = `${al.apPaterno || ''} ${al.apMaterno || ''} ${al.nombre || ''}`.replace(/\s+/g, ' ').trim().toUpperCase();
                const matricula = al.numeroControl ? `, ${al.numeroControl}` : '';
                let sub, ok = false;
                if (!g) sub = `Sin grupo asignado${matricula}`;
                else if (g.id_centroTrabajo !== raPlantel) sub = `Grupo ${g.clave} (otro plantel)${matricula}`;
                else { sub = `Grupo ${g.clave}${matricula}`; ok = true; }
                return { alumno: true, id: g ? String(g.id) : '', clave: g?.clave || '', titulo: nombre, sub, deshabilitado: !ok };
            }).sort((a, b) => Number(a.deshabilitado) - Number(b.deshabilitado));
            const input = document.getElementById('raGrupoInput');
            if (document.activeElement === input) raBuscar(input.value, true);
        }, 300);
    }

    function raBuscar(texto, desdeAlumnos = false) {
        const q = raNorm(texto);
        document.getElementById('raGrupoLimpiar').hidden = !texto;
        const grupos = RA_GRUPOS.filter(g => g.id_centroTrabajo === raPlantel)
            .filter(g => !q || raNorm(g.clave).includes(q) || raNorm(g.modalidad).includes(q))
            .sort((a, b) => (q ? Number(!raNorm(a.clave).startsWith(q)) - Number(!raNorm(b.clave).startsWith(q)) : 0))
            .slice(0, 60);
        if (!desdeAlumnos) raBuscarAlumnos(q ? texto.trim() : '');
        raOpciones = [...grupos, ...(q ? raAlumnos : [])];
        raActiva = raOpciones.findIndex(o => !o.deshabilitado);
        if (!q) raActiva = -1;
        raPintar(texto);
    }

    function raPintar(texto) {
        const lista = document.getElementById('raGrupoLista');
        const sec = t => `<div class="ra-seccion">${t}</div>`;
        let html = '';
        const hayAlumnos = raOpciones.some(o => o.alumno);
        raOpciones.forEach((o, i) => {
            const prev = raOpciones[i - 1];
            if (hayAlumnos && i === 0 && !o.alumno) html += sec('Grupos');
            if (o.alumno && (!prev || !prev.alumno)) html += sec('Alumnos');
            const cls = `ra-opcion${i === raActiva ? ' activa' : ''}`;
            html += o.alumno
                ? `<button type="button" class="${cls}" data-i="${i}" ${o.deshabilitado ? 'disabled' : ''}><span><b>${raEsc(o.titulo)}</b><small>${raEsc(o.sub)}</small></span></button>`
                : `<button type="button" class="${cls}" data-i="${i}"><span><b class="ra-clave">${raEsc(o.clave)}</b>${o.modalidad ? `<small>${raEsc(o.modalidad)}</small>` : ''}</span>${o.activo ? '' : '<span class="ra-tag">Terminado</span>'}</button>`;
        });
        if (raBuscando) html += `<div class="ra-vacio">Buscando alumnos…</div>`;
        if (!html) html = `<div class="ra-vacio">${RA_GRUPOS.some(g => g.id_centroTrabajo === raPlantel) ? `Ningún grupo ni alumno coincide con “${raEsc(texto.trim())}”` : 'No hay grupos de este plantel'}</div>`;
        lista.innerHTML = html;
        lista.hidden = false;
        document.getElementById('raGrupoInput').setAttribute('aria-expanded', 'true');
        lista.querySelectorAll('.ra-opcion[data-i]:not([disabled])').forEach(b => {
            b.addEventListener('mousedown', e => { e.preventDefault(); raElegir(raOpciones[Number(b.dataset.i)]); });
        });
        lista.querySelector('.ra-opcion.activa')?.scrollIntoView({ block: 'nearest' });
    }

    function raElegir(o) {
        if (!o || o.deshabilitado || !o.id) return;
        const g = RA_GRUPO_POR_ID.get(String(o.id));
        document.getElementById('raGrupoInput').value = g ? g.clave : o.clave;
        document.getElementById('raGrupoLimpiar').hidden = false;
        raCerrar();
        document.getElementById('raGrupoInput').blur();
        cargarReportesGrupo(String(o.id));
    }

    function raTeclado(e) {
        const lista = document.getElementById('raGrupoLista');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (lista.hidden) return raBuscar(e.target.value);
            const n = raOpciones.length;
            if (!n) return;
            let i = raActiva;
            for (let k = 0; k < n; k++) {
                i = e.key === 'ArrowDown' ? (i + 1 + n) % n : (i - 1 + n) % n;
                if (!raOpciones[i].deshabilitado) break;
            }
            raActiva = i;
            raPintar(e.target.value);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            raElegir(raOpciones[raActiva >= 0 ? raActiva : raOpciones.findIndex(o => !o.deshabilitado)]);
        } else if (e.key === 'Escape') {
            raCerrar();
        }
    }

    function cargarReportesGrupo(idGrupo) {
        document.getElementById('seccion-reporte').classList.add('d-none');
        document.getElementById('seccion-reporte-bti').classList.add('d-none');

        if (!idGrupo) {
            activeGroupId = null;
            document.getElementById('mensaje-vacio-grupo').classList.remove('d-none');
            return;
        }

        activeGroupId = idGrupo;

        if (cctPorGrupo[idGrupo] === CCT_BTI) {
            document.getElementById('mensaje-vacio-grupo').classList.add('d-none');
            document.getElementById('seccion-reporte-bti').classList.remove('d-none');
            cargarReporteBti(idGrupo);
            return;
        }
        Swal.fire({
            title: 'Cargando reportes...',
            text: 'Obteniendo estadísticas de asistencia del grupo',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch(`/reportes/asistencias/grupo/${idGrupo}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(async res => {
                const data = await res.json().catch(() => null);
                if (!res.ok) {
                    if (res.status === 401 || res.status === 419) {
                        throw new Error('Tu sesión ha expirado. Por favor recarga la página (F5) o inicia sesión de nuevo.');
                    }
                    throw new Error((data && (data.error || data.message)) || `Error del servidor (${res.status})`);
                }
                if (!data) throw new Error('Respuesta inválida del servidor');
                if (data.error) throw new Error(data.error);
                return data;
            })
            .then(data => {
                Swal.close();

                document.getElementById('mensaje-vacio-grupo').classList.add('d-none');
                document.getElementById('seccion-reporte').classList.remove('d-none');

                // Renderizar materias
                renderizarMateriasReporte(data.materias_reporte || [], data.grupo || {});

                // Poblar select de alumnos
                poblarSelectAlumnos(data.alumnos || []);
            })
            .catch(err => {
                Swal.close();
                console.error(err);
                Swal.fire({ 
                    icon: 'error', 
                    title: 'Error de Consulta', 
                    text: err.message || 'No se pudieron cargar las estadísticas del grupo.' 
                });
            });
    }

    // Fechas cortas dd/mm para la lista de clases sin pase
    const fechaCortaRep = iso => { const [y, m, d] = String(iso).split('-'); return `${d}/${m}`; };
    const escRep = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // Bloque "Pase del docente" de cada tarjeta: clases con pase / programadas, pendientes y acceso a su matriz
    function bloquePaseDocente(mat, grupo) {
        const sd = mat.seguimiento_docente;
        if (!sd) return '';
        const prog = sd.clases_programadas, hechos = sd.pases_realizados;
        const pct = prog ? Math.round(hechos * 100 / prog) : 0;
        const color = !prog ? '#cbd5e1' : (hechos >= prog ? 'rgb(49, 125, 146)' : (pct >= 70 ? '#eab308' : '#dc2626'));
        const pend = sd.fechas_pendientes || [];
        const listaPend = pend.length
            ? `<div class="mt-2" style="font-size: 0.7rem; color: #b91c1c;">Sin pase: ${pend.slice(-6).map(fechaCortaRep).join(', ')}${pend.length > 6 ? ` y ${pend.length - 6} más` : ''}</div>`
            : '';
        const urlMatriz = `/asistencias_alumnos/grupo/${encodeURIComponent(grupo.id)}?id_materia=${encodeURIComponent(mat.id_materia)}`;
        return `
            <div class="mt-3 pt-3 border-top" style="border-color: rgba(49,125,146,0.1) !important;">
                <div class="d-flex justify-content-between align-items-baseline">
                    <span class="text-muted uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">PASE DEL DOCENTE</span>
                    <span class="fw-bold" style="font-size: 0.78rem; color: ${color};">${prog ? `${hechos} de ${prog} clases` : 'Sin clases a la fecha'}</span>
                </div>
                <div class="mt-1" style="height: 6px; background: #e2e8f0;" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100" aria-label="Clases con pase del docente">
                    <div style="height: 6px; width: ${pct}%; background: ${color};"></div>
                </div>
                <div class="d-flex justify-content-between mt-2 text-muted" style="font-size: 0.7rem;">
                    <span>Asistencia en su pase: <b class="text-dark">${sd.porcentaje_docente !== null ? sd.porcentaje_docente + '%' : '—'}</b></span>
                    <span>Último pase: <b class="text-dark">${sd.ultimo_pase ? fechaCortaRep(sd.ultimo_pase) : '—'}</b></span>
                </div>
                ${listaPend}
                <a href="${urlMatriz}" class="btn btn-sm btn-outline-secondary w-100 mt-3" style="border-radius: 0; font-size: 0.75rem;">Ver matriz de la materia</a>
            </div>`;
    }

    // Aviso del grupo: materias con clases sin pase del docente
    function pintarAvisoPases(materias) {
        const aviso = document.getElementById('aviso-pases-docentes');
        const conPend = materias.filter(m => m.seguimiento_docente && (m.seguimiento_docente.fechas_pendientes || []).length);
        if (!conPend.length) { aviso.classList.add('d-none'); aviso.innerHTML = ''; return; }
        aviso.className = 'alert alert-warning mb-3';
        aviso.style.borderRadius = '0';
        aviso.innerHTML = `<b>${conPend.length === 1 ? '1 materia tiene' : conPend.length + ' materias tienen'} clases sin pase de lista del docente:</b> `
            + conPend.map(m => `${escRep(m.nombreMateria)} (${m.seguimiento_docente.fechas_pendientes.length})`).join(', ');
    }

    function renderizarMateriasReporte(materias, grupo = {}) {
        const grid = document.getElementById('grid-materias');
        grid.innerHTML = '';
        pintarAvisoPases(materias || []);

        if (!materias || materias.length === 0) {
            grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No hay asignaturas registradas en el horario de este grupo.</div>';
            return;
        }

        materias.forEach(mat => {
            const pct = mat.porcentaje;
            const pctText = pct !== null ? `${pct}%` : 'N/A';
            const progressColor = pct === null ? '#cbd5e1' : (pct < 70 ? '#dc2626' : (pct < 85 ? '#eab308' : 'rgb(49, 125, 146)'));
            
            // Círculo de progreso SVG
            const strokeDash = pct !== null ? Math.round(157 - (157 * pct) / 100) : 157;

            // Tarjeta de materia
            const col = document.createElement('div');
            col.className = 'col-md-6 col-lg-4';
            col.innerHTML = `
                <div class="card card-materia-reporte border-0 shadow-sm h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="text-dark fw-bold mb-0 flex-grow-1" style="font-size: 1.1rem; line-height: 1.4;">${mat.nombreMateria}</h5>
                                <div class="position-relative ms-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <svg class="progress-ring" width="60" height="60">
                                        <circle class="progress-ring__circle" stroke="#e2e8f0" stroke-width="5" fill="transparent" r="25" cx="30" cy="30" />
                                        <circle class="progress-ring__circle" stroke="${progressColor}" stroke-dasharray="157" stroke-dashoffset="${strokeDash}" stroke-width="5" fill="transparent" r="25" cx="30" cy="30" />
                                    </svg>
                                    <span class="position-absolute fw-bold text-dark" style="font-size: 0.78rem;">${pctText}</span>
                                </div>
                            </div>
                            <small class="text-muted d-block" style="font-size: 0.72rem; margin-top: -8px;">Clave: ${mat.clave}</small>
                            
                            <div class="d-flex align-items-center mt-3 text-dark">
                                <i class="fa-solid fa-user-tie me-2" style="width: 14px; color: rgb(49, 125, 146);"></i>
                                <span class="fw-semibold" style="font-size: 0.78rem; text-transform: uppercase;">${mat.docente_nombre}</span>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top" style="border-color: rgba(49,125,146,0.1) !important;">
                            <span class="text-muted d-block uppercase fw-bold" style="font-size: 0.65rem; letter-spacing: 0.5px;">ESTADÍSTICAS</span>
                            <div class="row g-2 mt-1 text-center" style="font-size: 0.75rem;">
                                <div class="col-3">
                                    <div class="bg-light p-1 rounded">
                                        <div class="text-success fw-bold">${mat.asistencias}</div>
                                        <small class="text-muted" style="font-size: 0.58rem;">Asist</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="bg-light p-1 rounded">
                                        <div class="text-danger fw-bold">${mat.faltas}</div>
                                        <small class="text-muted" style="font-size: 0.58rem;">Faltas</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="bg-light p-1 rounded">
                                        <div class="text-warning fw-bold">${mat.retardos}</div>
                                        <small class="text-muted" style="font-size: 0.58rem;">Retardos</small>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="bg-light p-1 rounded">
                                        <div class="text-info fw-bold">${mat.justificadas}</div>
                                        <small class="text-muted" style="font-size: 0.58rem;">Justif</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ${bloquePaseDocente(mat, grupo)}
                    </div>
                </div>
            `;
            grid.appendChild(col);
        });
    }

    function poblarSelectAlumnos(alumnos) {
        if (tomSelectAlumno) {
            tomSelectAlumno.clearOptions();
            tomSelectAlumno.addOption({ value: '', text: '-- Seleccione un alumno --' });
            (alumnos || []).forEach(al => {
                const fullName = `${al.apPaterno || ''} ${al.apMaterno || ''} ${al.nombre || ''} (${al.numeroControl || 'S/M'})`.replace(/\s+/g, ' ').trim().toUpperCase();
                tomSelectAlumno.addOption({ value: al.idAlumno, text: fullName });
            });
            tomSelectAlumno.setValue('');
        }
        
        // Limpiar el historial anterior al cambiar de grupo
        document.getElementById('historial-timeline-container').innerHTML = `
            <div class="text-center py-5 text-muted" id="mensaje-vacio-alumno">
                <i class="fa-solid fa-arrow-pointer mb-3" style="font-size: 2.5rem; color: rgba(49, 125, 146, 0.4);"></i>
                <h5>Selecciona un alumno para consultar su historial de asistencia</h5>
            </div>
        `;
    }

    function cargarHistorialAlumno(idAlumno) {
        if (!idAlumno || !activeGroupId) {
            document.getElementById('historial-timeline-container').innerHTML = `
                <div class="text-center py-5 text-muted" id="mensaje-vacio-alumno">
                    <i class="fa-solid fa-arrow-pointer mb-3" style="font-size: 2.5rem; color: rgba(49, 125, 146, 0.4);"></i>
                    <h5>Selecciona un alumno para consultar su historial de asistencia</h5>
                </div>
            `;
            return;
        }

        Swal.fire({
            title: 'Cargando historial...',
            text: 'Obteniendo registros detallados del alumno',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch(`/reportes/asistencias/grupo/${activeGroupId}/alumno/${idAlumno}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(async res => {
                const data = await res.json().catch(() => null);
                if (!res.ok) {
                    if (res.status === 401 || res.status === 419) {
                        throw new Error('Tu sesión ha expirado. Por favor recarga la página (F5) o inicia sesión de nuevo.');
                    }
                    throw new Error((data && (data.error || data.message)) || `Error del servidor (${res.status})`);
                }
                if (!data) throw new Error('Respuesta inválida del servidor');
                if (data.error) throw new Error(data.error);
                return data;
            })
            .then(data => {
                Swal.close();
                renderizarHistorialTimeline(data.historial || [], data.alumno || {});
            })
            .catch(err => {
                Swal.close();
                console.error(err);
                Swal.fire({ 
                    icon: 'error', 
                    title: 'Error de Consulta', 
                    text: err.message || 'No se pudo cargar el historial del alumno.' 
                });
            });
    }

    function renderizarHistorialTimeline(historial, alumno) {
        const container = document.getElementById('historial-timeline-container');
        container.innerHTML = '';

        if (!historial || historial.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-calendar-xmark mb-3" style="font-size: 2.5rem; color: rgba(49, 125, 146, 0.4);"></i>
                    <h5>Sin registros de asistencia</h5>
                    <p class="small text-muted">No se han registrado pases de lista para este alumno en el grupo seleccionado.</p>
                </div>
            `;
            return;
        }

        // Header del alumno
        const headerCard = document.createElement('div');
        headerCard.className = 'card border-0 mb-4 shadow-sm';
        headerCard.style = 'border-radius: 0; background-color: rgba(49, 125, 146, 0.05);';
        headerCard.innerHTML = `
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="text-dark fw-bold mb-1 uppercase" style="letter-spacing: -0.3px;">${alumno.nombreCompleto}</h5>
                    <small class="text-muted fw-semibold">MATRÍCULA: ${alumno.numeroControl || 'N/A'}</small>
                </div>
            </div>
        `;
        container.appendChild(headerCard);

        // Crear la estructura de la línea de tiempo
        historial.forEach(day => {
            const dayDiv = document.createElement('div');
            dayDiv.className = 'timeline-day';
            
            // Encabezado del día
            dayDiv.innerHTML = `
                <div class="d-flex align-items-baseline mb-3">
                    <h5 class="fw-bold text-dark mb-0 me-2" style="font-size: 1rem;">${day.fecha}</h5>
                    <span class="text-muted fw-semibold" style="font-size: 0.8rem;">${day.dia_nombre}</span>
                </div>
            `;

            // Listado de clases programadas
            const card = document.createElement('div');
            card.className = 'card border-0 shadow-sm overflow-hidden';
            card.style = 'border-radius: 0;';
            
            let classesListHtml = '';
            day.clases.forEach((clase, idx) => {
                let badgeLabel = 'Sin registro';
                let iconClass = 'fa-solid fa-minus';
                
                if (clase.estatus === 'A') {
                    badgeLabel = 'Asistencia';
                    iconClass = 'fa-solid fa-circle-check';
                } else if (clase.estatus === 'F') {
                    badgeLabel = 'Falta';
                    iconClass = 'fa-solid fa-circle-xmark';
                } else if (clase.estatus === 'R') {
                    badgeLabel = 'Retardo';
                    iconClass = 'fa-solid fa-clock';
                } else if (clase.estatus === 'J') {
                    badgeLabel = 'Justificada';
                    iconClass = 'fa-solid fa-file-medical';
                }

                const borderTop = idx > 0 ? 'border-top: 1px solid #f1f5f9;' : '';
                classesListHtml += `
                    <div class="p-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2" style="${borderTop}">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-center bg-light p-2 rounded" style="min-width: 90px; border: 1px solid #e2e8f0;">
                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">${clase.horaInicio}</div>
                                <div class="text-muted" style="font-size: 0.65rem;">${clase.horaFin}</div>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-1" style="font-size: 0.85rem; line-height: 1.4;">${clase.nombreMateria}</h6>
                                <div class="text-muted d-flex align-items-center gap-3" style="font-size: 0.72rem;">
                                    <span><i class="fa-solid fa-user-tie me-1"></i>${clase.docente_nombre}</span>
                                    <span><i class="fa-solid fa-door-open me-1"></i>${clase.aula}</span>
                                </div>
                                ${clase.observaciones ? `<small class="text-danger fw-semibold d-block mt-1" style="font-size: 0.7rem;"><i class="fa-regular fa-comment me-1"></i>Obs: ${clase.observaciones}</small>` : ''}
                            </div>
                        </div>
                        <div class="text-md-end">
                            <span class="badge-asist-status badge-status-${clase.estatus}">
                                <i class="${iconClass}"></i>${badgeLabel}
                            </span>
                        </div>
                    </div>
                `;
            });

            card.innerHTML = classesListHtml;
            dayDiv.appendChild(card);
            container.appendChild(dayDiv);
        });
    }
</script>
@endsection

@extends('layouts.app')

@section('content')
<head>
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Tom Select CSS and JS -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
</head>

<style>
/* ==========================================================================
   SISTEMA DE DISEÑO SAAS - LISTADO DE ALUMNOS (SHADCN / RADIX STYLE)
   ========================================================================== */
.page-container {
    padding: 24px 32px;
    min-height: 100vh;
}

.page-header-standard {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}

.page-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-heading {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary, #0F172A);
    margin: 0;
    letter-spacing: -0.01em;
}

.btn-regresar {
    background: #FFFFFF !important;
    border: 1px solid var(--border-subtle, #E2E8F0) !important;
    color: var(--text-secondary, #475569) !important;
    height: 36px;
    padding: 0 14px;
    border-radius: 0!important;
    font-size: 0.875rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    transition: all 0.15s ease;
    cursor: pointer;
}

.btn-regresar:hover {
    background: #F8FAFC !important;
    color: var(--text-primary, #0F172A) !important;
    border-color: #CBD5E1 !important;
    transform: none !important;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
}

.btn-primary-saas {
    background: var(--brand-primary, var(--color-brand-700)) !important;
    border: none !important;
    color: #FFFFFF !important;
    height: 36px;
    padding: 0 16px;
    border-radius: 0!important;
    font-size: 0.875rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    transition: background 0.15s ease;
    cursor: pointer;
}

.btn-primary-saas:hover {
    background: var(--brand-primary-hover, var(--color-brand-800)) !important;
    color: #FFFFFF !important;
}

/* Contenedor Card SaaS */
.saas-card-surface {
    background: #FFFFFF;
    border: 1px solid var(--border-subtle, #E2E8F0);
    border-radius: 0;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

/* Grid de Filtros en 1 Sola Línea */
.alumnos-filter-grid {
    display: grid;
    grid-template-columns: 2fr 1.1fr 1.1fr 1fr 1.1fr 0.9fr;
    gap: 12px;
    padding: 16px 20px;
    background: #FFFFFF;
    border-bottom: 1px solid var(--border-subtle, #E2E8F0);
    align-items: end;
}

@media (max-width: 1200px) {
    .alumnos-filter-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    }
}

.alumnos-filter-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: #475569;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    display: block;
}

.alumnos-search-wrap {
    position: relative;
    width: 100%;
}

.alumnos-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    font-size: 16px;
    pointer-events: none;
}

.form-control-saas-input {
    width: 100%;
    height: 38px;
    padding: 0 12px 0 36px;
    border: 1px solid var(--border-subtle, #E2E8F0);
    border-radius: 0;
    font-size: 0.875rem;
    color: var(--text-primary, #0F172A);
    background-color: #FFFFFF;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.form-control-saas-input:focus {
    outline: none;
    border-color: var(--brand-primary, var(--color-brand-700));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-brand-700) 12%, transparent);
}

.form-select-saas-select {
    width: 100%;
    height: 38px;
    padding: 0 32px 0 12px;
    border: 1px solid var(--border-subtle, #E2E8F0);
    border-radius: 0;
    font-size: 0.875rem;
    color: var(--text-primary, #0F172A);
    background-color: #FFFFFF;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23475569'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 14px 14px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    cursor: pointer;
}

.form-select-saas-select:focus {
    outline: none;
    border-color: var(--brand-primary, var(--color-brand-700));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-brand-700) 12%, transparent);
}

/* Tabla de Datos Moderna */
.saas-data-table {
    width: 100%;
    border-collapse: collapse;
}

.saas-data-table thead th {
    background: #F8FAFC !important;
    color: #64748B !important;
    font-size: 0.75rem !important;
    font-weight: 600 !important;
    letter-spacing: 0.04em !important;
    text-transform: uppercase !important;
    padding: 12px 16px !important;
    border-bottom: 1px solid #E2E8F0 !important;
    border-top: none !important;
    white-space: nowrap;
}

.saas-data-table tbody td {
    padding: 14px 16px !important;
    border-bottom: 1px solid #F1F5F9 !important;
    border-top: none !important;
    vertical-align: middle !important;
    background: #FFFFFF !important;
    color: #334155;
    font-size: 0.875rem;
}

.saas-data-table tbody tr:hover td {
    background-color: #F8FAFC !important;
}

.saas-data-table tbody tr:last-child td {
    border-bottom: none !important;
}

/* Badges de estado: sobrios, esquinas ligeramente redondeadas (no circulares) */
.badge-soft-tipo {
    display: inline-flex;
    align-items: center;
    height: 24px;
    padding: 0 8px;
    border-radius: 6px !important;
    font-size: 0.7rem;
    font-weight: 600;
    border: 1px solid transparent;
    white-space: nowrap;
}

.badge-tipo-activo {
    background: #F0FDF4 !important;
    color: #15803D !important;
    border-color: #BBF7D0 !important;
}

.badge-tipo-certificado {
    background: #F0F7F8 !important;
    color: #1E5B66 !important;
    border-color: #CBE4E8 !important;
}

.badge-tipo-inactivo,
.badge-tipo-baja {
    background: #F8FAFC !important;
    color: #64748B !important;
    border-color: #E2E8F0 !important;
}

.badge-tipo-reinscripcion {
    background: #F0FDF4 !important;
    color: #166534 !important;
    border-color: #BBF7D0 !important;
}

/* Columna Grupo / Modalidad */
.badge-modalidad {
    display: inline-flex;
    align-items: center;
    background: #F8FAFC;
    color: #475569;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 4px !important;
    border: 1px solid #E2E8F0;
    white-space: nowrap;
}

.meta-semestre {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #64748B;
    font-size: 0.75rem;
    font-weight: 500;
}

.meta-semestre .ti {
    font-size: 13px;
}

/* Ghost Action Buttons */
.btn-ghost-action {
    width: 32px;
    height: 32px;
    border-radius: 0;
    border: none;
    background: transparent;
    color: #64748B;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
    padding: 0;
}

.btn-ghost-action:hover {
    background: #F1F5F9;
    color: #0F172A;
}

.btn-ghost-action.btn-ghost-delete:hover {
    background: #FEE2E2 !important;
    color: #DC2626 !important;
}

.btn-ghost-action[aria-expanded="true"] {
    background: #F1F5F9;
    color: #0F172A;
}

/* ===== Menú de acciones por alumno =====
   Se monta en <body> con position: fixed para que el overflow de .table-responsive no lo recorte. */
.acciones-menu {
    position: fixed;
    z-index: 1100;
    min-width: 188px;
    padding: 4px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 0;
    box-shadow: 0 10px 24px -8px rgb(15 23 42 / 0.18), 0 4px 8px -4px rgb(15 23 42 / 0.08);
    opacity: 0;
    transform: translateY(-4px);
    transition: opacity 0.12s ease, transform 0.12s ease;
}
.acciones-menu.is-open { opacity: 1; transform: translateY(0); }
.acciones-menu[hidden] { display: none; }

.acciones-menu__item {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 8px 10px;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: #334155;
    font-size: 0.8125rem;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    transition: background 0.12s ease, color 0.12s ease;
}
.acciones-menu__item i { font-size: 16px; color: #64748B; }
.acciones-menu__item:hover,
.acciones-menu__item:focus-visible { background: #F1F5F9; color: #0F172A; outline: none; }
.acciones-menu__item:hover i,
.acciones-menu__item:focus-visible i { color: #0F172A; }
.acciones-menu__item--danger,
.acciones-menu__item--danger i { color: #DC2626; }
.acciones-menu__item--danger:hover,
.acciones-menu__item--danger:focus-visible { background: #FEF2F2; color: #B91C1C; }
.acciones-menu__item--danger:hover i,
.acciones-menu__item--danger:focus-visible i { color: #B91C1C; }
.acciones-menu__divider { height: 1px; margin: 4px 2px; background: #E2E8F0; }

/* ===== Drawer: línea del tiempo del alumno ===== */
.historial-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1240;                 /* por encima de la navbar fija y de los modales (1200) */
    background: rgb(15 23 42 / 0.35);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.historial-drawer {
    position: fixed;
    top: 0;
    right: 0;
    z-index: 1250;
    display: flex;
    flex-direction: column;
    width: 400px;
    max-width: 100vw;
    height: 100vh;
    height: 100dvh;
    background: #FFFFFF;
    box-shadow: -12px 0 32px -12px rgb(15 23 42 / 0.25);
    transform: translateX(100%);
    transition: transform 0.25s cubic-bezier(0.32, 0.72, 0, 1);
}
.historial-backdrop[hidden], .historial-drawer[hidden] { display: none; }
.historial-drawer.is-open { transform: translateX(0); }
.historial-backdrop.is-open { opacity: 1; }

.historial-drawer__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 20px 16px;
    border-bottom: 1px solid #E2E8F0;
}
.historial-drawer__title { margin: 0; font-size: 1rem; font-weight: 600; color: #0F172A; }
.historial-drawer__subtitle {
    margin: 4px 0 0;
    font-size: 0.8125rem;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.01em;
}
.historial-drawer__body { flex: 1; overflow-y: auto; padding: 20px 20px 28px; }

.timeline { position: relative; margin: 0; padding: 0; list-style: none; }
.timeline::before {                 /* línea conectora */
    content: '';
    position: absolute;
    top: 6px;
    bottom: 6px;
    left: 7px;
    width: 2px;
    background: #E2E8F0;
}
.timeline__item { position: relative; padding: 0 0 22px 30px; }
.timeline__item:last-child { padding-bottom: 0; }
.timeline__dot {
    position: absolute;
    top: 3px;
    left: 0;
    width: 16px;
    height: 16px;
    border-radius:0;
    background: #FFFFFF;
    border: 3px solid #3B82F6;      /* PERFIL (azul) por defecto */
}
.timeline__item--alta .timeline__dot { border-color: #10B981; }
.timeline__item--cambio .timeline__dot { border-color: #F59E0B; }

.timeline__fecha {
    display: block;
    font-family: 'JetBrains Mono', ui-monospace, monospace;
    font-size: 0.6875rem;
    color: #94A3B8;
}
.timeline__titulo { margin: 2px 0 0; font-size: 0.875rem; font-weight: 600; color: #0F172A; }
.timeline__detalle {
    margin-top: 8px;
    padding: 8px 10px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 0;
    font-size: 0.75rem;
    color: #334155;
}
.timeline__cambio + .timeline__cambio { margin-top: 6px; padding-top: 6px; border-top: 1px dashed #E2E8F0; }
.timeline__campo { display: block; font-size: 0.6875rem; font-weight: 600; color: #64748B; text-transform: uppercase; letter-spacing: 0.04em; }
.timeline__valores { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 2px; word-break: break-word; }
.timeline__antes { color: #94A3B8; text-decoration: line-through; }
.timeline__flecha { color: #94A3B8; font-size: 13px; }
.timeline__despues { color: #0F172A; font-weight: 600; }
.timeline__autor {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 8px;
    font-size: 0.75rem;
    color: #64748B;
}
.timeline__autor i { font-size: 15px; }
.timeline__autor time { font-family: 'JetBrains Mono', ui-monospace, monospace; color: #475569; }
.timeline__resumen { margin-top: 4px; font-size: 0.8125rem; color: #334155; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; word-break: break-word; }
.timeline__resumen strong { font-weight: 600; color: #475569; }
.timeline__reciente { margin-left: 6px; padding: 1px 6px; font-size: 0.625rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-brand-700, #26687B); background: var(--color-brand-100, #E6F0F2); vertical-align: middle; }
.timeline__desglose { margin-top: 6px; }
.timeline__desglose > summary { cursor: pointer; list-style: none; font-size: 0.75rem; font-weight: 600; color: var(--color-brand-700, #26687B); }
.timeline__desglose > summary::-webkit-details-marker { display: none; }
.timeline__desglose > summary::before { content: '▸ '; }
.timeline__desglose[open] > summary::before { content: '▾ '; }
.timeline__desglose > summary:hover { text-decoration: underline; }
.historial-dia + .historial-dia { margin-top: 22px; }
.historial-dia__titulo { margin: 0 0 12px; padding-bottom: 6px; border-bottom: 1px solid #E2E8F0; font-size: 0.8125rem; font-weight: 700; color: #0F172A; display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
.historial-dia__sub { font-size: 0.75rem; font-weight: 400; color: #64748B; text-align: right; }

.historial-estado { padding: 48px 12px; text-align: center; color: #64748B; font-size: 0.8125rem; }
.historial-estado i { display: block; margin-bottom: 8px; font-size: 28px; color: #CBD5E1; }

@media (prefers-reduced-motion: reduce) {
    .acciones-menu, .historial-drawer, .historial-backdrop { transition: none; }
}

.saas-table-footer {
    background: #F8FAFC;
    border-top: 1px solid var(--border-subtle, #E2E8F0);
}
</style>

<div class="page-container">

    <div class="page-header-standard">
        <div class="page-header-left">
            <a href="{{ url()->previous() }}" class="btn-regresar">
                <i class="ti ti-arrow-left"></i>
                Regresar
            </a>
            <h1 class="page-heading">Listado de Alumnos</h1>
        </div>

        @if(has_perm('alumnos_list', 'crear'))
        <button class="btn-primary-saas" onclick="abrirModalAlumno()">
            <i class="ti ti-plus"></i>
            Alta alumno
        </button>
        @endif
    </div>

    <div class="saas-card-surface">

        <div class="saas-card-header">
            @if(isset($grupoId))
                <div class="p-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="mb-0" id="tituloListaAlumnos" style="font-size: 1rem; font-weight: 600; color: #0F172A;">
                        Alumnos del Grupo: <strong style="font-family: 'JetBrains Mono', monospace; color: var(--brand-primary, var(--color-brand-700));">{{ $grupoClave }}</strong>
                    </h5>
                </div>
            @else
                <span id="tituloListaAlumnos" class="d-none"></span>
                <div class="alumnos-filter-grid">
                    <!-- Buscador -->
                    <div>
                        <label class="alumnos-filter-label" for="buscadorAlumnos">Buscar Alumno</label>
                        <div class="alumnos-search-wrap">
                            <i class="ti ti-search alumnos-search-icon"></i>
                            <input type="text" id="buscadorAlumnos" class="form-control-saas-input" placeholder="Buscar alumnos...">
                        </div>
                    </div>
                    <!-- CCT -->
                    <div>
                        <label class="alumnos-filter-label" for="filtroCCT">CCT</label>
                        <select id="filtroCCT" class="form-select-saas-select">
                            <option value="">Todos los CCT</option>
                            <option value="3">BGNE</option>
                            <option value="2">BTI</option>
                            <option value="1">Inf. y Computación</option>
                        </select>
                    </div>
                    <!-- Generación -->
                    <div id="contenedorFiltroGeneracion">
                        <label class="alumnos-filter-label" for="filtroBGNE">Generación</label>
                        <select id="filtroBGNE" class="form-select-saas-select">
                            <option value="" class="valueGeneraciones">Todas</option>
                            @foreach($generaciones as $generacion)
                            <option value="{{ $generacion['generacion'] }}" class="valueGeneraciones">
                                Gen {{ $generacion['generacion'] }} - {{ $generacion['nombreGeneracion'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <!-- Estado -->
                    <div>
                        <label class="alumnos-filter-label" for="filtroStatus">Estado</label>
                        <select id="filtroStatus" class="form-select-saas-select">
                            <option value="">Todos</option>
                            <option value="ACTIVO">ACTIVO</option>
                            <option value="INACTIVO">INACTIVO</option>
                            <option value="CERTIFICADO">CERTIFICADO</option>
                            <option value="BAJA_TEMPORAL">BAJA TEMPORAL</option>
                            <option value="BAJA_DEFINITIVA">BAJA</option>
                        </select>
                    </div>
                    <!-- Modalidad -->
                    <div>
                        <label class="alumnos-filter-label" for="filtroModalidad">Modalidad</label>
                        <select id="filtroModalidad" class="form-select-saas-select">
                            <option value="">Todas</option>
                            <option value="ONLINE">En Línea (Online)</option>
                            <option value="PRESENCIAL">Presencial</option>
                        </select>
                    </div>
                    <!-- Ordenación -->
                    <div>
                        <label class="alumnos-filter-label" for="filtroOrden">Orden ID</label>
                        <select id="filtroOrden" class="form-select-saas-select">
                            <option value="ASC">Menor a mayor</option>
                            <option value="DESC">Mayor a menor</option>
                        </select>
                    </div>
                </div>
            @endif
        </div>

        <div class="table-responsive">

            <div id="loading" class="text-center py-5" style="display:none;">
                <div class="spinner-border text-primary" style="color: var(--brand-primary, var(--color-brand-700)) !important; width: 2.2rem; height: 2.2rem;"></div>
                <div class="text-muted mt-2" style="font-size: 0.8125rem;">Cargando alumnos...</div>
            </div>

            <table class="table align-middle mb-0 saas-data-table">
                <thead>
                    <tr>
                        <th style="width: 85px;">ID</th>
                        <th>Nombre</th>
                        <th>Grupo / Modalidad</th>
                        <th>Generación</th>
                        <th style="width: 140px;">Estado</th>
                        <th class="text-center" style="width: 160px;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tablaAlumnos"></tbody>
            </table>

        </div>

        <div class="saas-table-footer p-3 px-4 d-flex justify-content-between align-items-center">
            <span id="infoPaginacionMaterias" style="font-size: 0.8125rem; color: #64748B; font-weight: 500;"></span>
            <div id="paginacionMaterias" class="d-flex align-items-center"></div>
        </div>

    </div>

    <!-- ESTILOS DE MODALES (Z-INDEX Y MARGEN PARA NAVBAR FIJA) -->
    <style>
        .modal {
            z-index: 1200 !important;
        }
        .modal-backdrop {
            z-index: 1150 !important;
        }
        .modal .modal-dialog {
            margin-top: 85px !important;
            margin-bottom: 50px !important;
        }
    </style>

    <!-- MODAL DE KÁRDEX OFICIAL / CALIFICACIONES -->
    <div class="modal fade" id="modalKardexAlumno" tabindex="-1" aria-labelledby="modalKardexLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden" style="background: #ffffff;">
                <div class="modal-header py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-bold mb-0" id="modalKardexLabel">
                        <i class="ti ti-certificate me-2" style="color: var(--color-brand-700);"></i> Kárdex Oficial y Calificaciones
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-secondary btn-sm fw-semibold shadow-sm px-3" onclick="imprimirKardex()">
                            <i class="ti ti-printer me-1" style="color: var(--color-brand-700);"></i> Imprimir Kárdex
                        </button>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-4 bg-white" id="kardexPrintArea" style="max-height: calc(85vh - 130px); overflow-y: auto;">
                    
                    <!-- ENCABEZADO OFICIAL CON MEMBRETE INSTITUCIONAL -->
                    <div class="mb-3 pt-1">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <!-- Logo Institucional -->
                            <div style="flex-shrink: 0;">
                                <img id="kardexLogoImg" src="{{ asset('img/logo.png') }}" alt="Logo Institucional" style="height: 80px; width: auto; object-fit: contain;">
                            </div>

                            <!-- Banner Bicolor Oficial -->
                            <div class="flex-grow-1 border" style="border-color: #10599a !important; overflow: hidden; border-radius: 0;">
                                <div class="py-1 px-3 text-center text-white fw-bold text-uppercase" style="background: #10599a; font-size: 1.15rem; letter-spacing: 1px;">
                                    BACHILLERATO INTERAMERICANO
                                </div>
                                <div class="py-1 px-2 text-center" style="background: #d4ebf9; color: #0f172a; font-size: 0.78rem; line-height: 1.35;">
                                    <div>Avenida Benito Juárez 901, Colonia Centro Teziutlán Puebla. Tel: 231-3123979</div>
                                    <div class="fw-bold" id="kardexCCTClave">CLAVE CT: 21PBH0353G</div>
                                </div>
                            </div>
                        </div>

                        <!-- Texto institucional y Alumno -->
                        <div class="text-center mt-2">
                            <div class="text-dark" style="font-size: 0.85rem;">
                                La Dirección de la escuela <strong id="kardexCCTNombre">BACHILLERATO GENERAL NO ESCOLARIZADO</strong>
                            </div>
                            <div class="text-secondary fst-italic" style="font-size: 0.80rem;">
                                Reporta las siguientes calificaciones obtenidas hasta el momento del alumno(a):
                            </div>
                            <div class="my-2 py-1 px-4 bg-light border rounded-pill d-inline-block shadow-sm">
                                <span class="fw-bold text-dark text-uppercase fs-5" id="kardexNombreAlumno" style="letter-spacing: 0.5px; text-decoration: underline;">
                                    —
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- CONTENEDOR DE PERIODOS (GRID 2 COLUMNAS X 3 FILAS) -->
                    <div class="row g-2" id="contenedorPeriodosKardex">
                        <div class="col-12 text-center py-5">
                            <div class="spinner-border text-primary"></div>
                            <div class="text-muted mt-2">Cargando kárdex de calificaciones...</div>
                        </div>
                    </div>

                    <!-- LEMA INFERIOR OFICIAL -->
                    <div class="text-center mt-2 p-1 text-white fw-semibold rounded-1" style="background: #4a90e2; font-size: 0.82rem; letter-spacing: 0.5px;">
                        ¡ Excelencia educativa a su servicio !
                    </div>

                </div>
                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                    <span class="text-muted" style="font-size: 0.82rem;">
                        <i class="fa-solid fa-circle-info me-1 text-info"></i> Puedes capturar o ajustar calificaciones directamente en cada casilla.
                    </span>
                    <div>
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-success px-4 fw-bold shadow-sm" onclick="guardarCalificacionesKardex()" id="btnGuardarKardex">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Calificaciones
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>



</div>

{{-- ===== Menú de acciones (uno solo, se reposiciona junto al botón de 3 puntos) ===== --}}
<div id="accionesMenu" class="acciones-menu" role="menu" aria-label="Acciones del alumno" hidden></div>

{{-- ===== Drawer: historial del alumno ===== --}}
<div id="historialBackdrop" class="historial-backdrop" hidden onclick="cerrarHistorialAlumno()"></div>
<aside id="historialDrawer" class="historial-drawer" role="dialog" aria-modal="true" aria-labelledby="historialTitulo" hidden>
    <header class="historial-drawer__header">
        <div style="min-width: 0;">
            <h2 id="historialTitulo" class="historial-drawer__title">Historial del alumno</h2>
            <p id="historialSubtitulo" class="historial-drawer__subtitle"></p>
        </div>
        <button type="button" class="btn-ghost-action" onclick="cerrarHistorialAlumno()" aria-label="Cerrar historial">
            <i class="ti ti-x" style="font-size: 18px;"></i>
        </button>
    </header>
    <div id="historialBody" class="historial-drawer__body"></div>
</aside>
@endsection

<script>
let modoAlumno = 'crear';
let idAlumnoActual = null;
// Usuario de la sesión: es quien queda como "Registrado por" al dar de alta (lo manda AlumnoController@store)
const USUARIO_ACTUAL_ALUMNOS = @json(session('nombre') ?: session('usuario') ?: '');

// 'AAAA-MM-DD' a partir de lo que mande la API ('2026-12-26', '2026-12-26 00:00:00' o 'Sat, 26 Dec 2026 00:00:00 GMT')
function fechaIsoGrupo(valor) {
    if (!valor) return '';
    const s = String(valor);
    if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.slice(0, 10);
    const d = new Date(s);
    if (isNaN(d.getTime())) return '';
    return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}-${String(d.getUTCDate()).padStart(2, '0')}`;
}

// Fechas de inicio y fin de un grupo, pedidas una sola vez a /grupos/{id}. Mientras llegan regresa null
// y al llegar vuelve a pintar la ficha.
const _fechasGrupoCache = {};
function fechasGrupoAlumno(idGrupo) {
    const k = String(idGrupo);
    if (_fechasGrupoCache[k] && _fechasGrupoCache[k] !== 'cargando') return _fechasGrupoCache[k];
    if (_fechasGrupoCache[k] !== 'cargando') {
        _fechasGrupoCache[k] = 'cargando';
        fetch(`/grupos/${encodeURIComponent(k)}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(resp => {
                let g = resp && resp.data !== undefined ? resp.data : resp;
                if (g && g.data !== undefined) g = g.data;
                if (Array.isArray(g)) g = g[0];
                _fechasGrupoCache[k] = { inicio: fechaIsoGrupo(g && g.fechaInicio), fin: fechaIsoGrupo(g && g.fechaFin) };
            })
            .catch(() => { _fechasGrupoCache[k] = { inicio: '', fin: '' }; })
            .then(() => { if (typeof actualizarResumenYSemaforo === 'function') actualizarResumenYSemaforo(); });
    }
    return null;
}
let grupoId = @json($grupoId ?? null);
const canCreateAlumno = @json(has_perm('alumnos_list', 'crear'));
const canEditAlumno = @json(has_perm('alumnos_list', 'crear'));
const canDeleteAlumno = @json(has_perm('alumnos_list', 'eliminar'));
const canConsultAlumno = @json(has_perm('alumnos_list', 'consultar'));

// Lógica para mostrar/ocultar campos del Certificado según el Estado del Alumno
window.actualizarVistaCertificado = function() {
    const form = document.getElementById('formAlumno');
    if (!form) return;
    const statusSelect = form.querySelector('[name="statusAlumno"]');
    const seccionCertificado = document.getElementById('seccionCertificado');
    if (statusSelect && seccionCertificado) {
        if (statusSelect.value === 'CERTIFICADO') {
            seccionCertificado.style.setProperty('display', 'flex', 'important');
        } else {
            seccionCertificado.style.setProperty('display', 'none', 'important');
        }
    }
};

// ==========================================
// REACTIVIDAD DINÁMICA DE ALTA DE ALUMNOS
// ==========================================

function calcularEdadExacta(fechaNacStr) {
    if (!fechaNacStr) return null;
    const parts = fechaNacStr.split('-');
    if (parts.length !== 3) return null;
    const nac = new Date(parts[0], parts[1] - 1, parts[2]);
    const hoy = new Date();
    // Fecha futura o inválida: no hay edad que calcular (evita "-24 años")
    if (isNaN(nac.getTime()) || nac > hoy) return null;

    let anos = hoy.getFullYear() - nac.getFullYear();
    let meses = hoy.getMonth() - nac.getMonth();
    let dias = hoy.getDate() - nac.getDate();
    
    if (dias < 0) {
        meses--;
    }
    if (meses < 0) {
        anos--;
        meses += 12;
    }
    
    const totalMeses = (anos * 12) + meses;
    
    return {
        anos: anos,
        meses: meses,
        totalMeses: totalMeses,
        esMenor16Medio: totalMeses < 198 // 16 años * 12 + 6 meses = 198 meses
    };
}

function verificarEdadBGNE() {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    const inputFechaNac = form.querySelector('#inputFechaNacimiento') || form.querySelector('input[name="fechaNacimiento"]');
    const selectCCT = form.querySelector('#selectCCT');
    const txtEdad = form.querySelector('#txtEdadCalculada');
    const alertaBGNE = form.querySelector('#alertaEdadBGNE');
    const txtDetalleEdad = form.querySelector('#txtDetalleEdadBGNE');

    if (!inputFechaNac || !inputFechaNac.value) {
        if (inputFechaNac) inputFechaNac.classList.remove('is-invalid');
        if (txtEdad) txtEdad.textContent = '';
        if (alertaBGNE) alertaBGNE.style.display = 'none';
        return;
    }

    // Fecha fuera de rango: se marca el campo y no se calcula edad ni avisos de BGNE
    const errorNac = window.mensajeFechaNacimiento ? window.mensajeFechaNacimiento(inputFechaNac.value) : null;
    inputFechaNac.classList.toggle('is-invalid', !!errorNac);
    if (errorNac) {
        if (txtEdad) txtEdad.innerHTML = `<span class="text-danger"><i class="ti ti-alert-circle me-1"></i>${errorNac}</span>`;
        if (alertaBGNE) alertaBGNE.style.display = 'none';
        return;
    }

    const edad = calcularEdadExacta(inputFechaNac.value);
    if (!edad) return;

    const selectedCCTVal = selectCCT ? selectCCT.value : '';

    if (!selectedCCTVal) {
        // CCT no seleccionado: mostrar solo la edad calculada de manera neutral
        if (txtEdad) {
            txtEdad.innerHTML = `<span class="text-secondary"><i class="bi bi-calendar3 me-1"></i>Edad calculada: ${edad.anos} años, ${edad.meses} meses</span>`;
        }
        if (alertaBGNE) alertaBGNE.style.display = 'none';
        return;
    }

    const selectedOpt = selectCCT.options[selectCCT.selectedIndex];
    const ctNombre = selectedOpt ? selectedOpt.textContent.toUpperCase() : '';
    const isBgne = ctNombre.includes('BGNE');

    if (txtEdad) {
        if (isBgne && edad.esMenor16Medio) {
            txtEdad.innerHTML = `<span class="text-warning fw-bold"><i class="bi bi-exclamation-triangle me-1"></i>${edad.anos} años, ${edad.meses} meses (Menor a 16.5 años - Pendiente SEP en BGNE)</span>`;
        } else if (isBgne) {
            txtEdad.innerHTML = `<span class="text-success"><i class="bi bi-check-circle me-1"></i>${edad.anos} años, ${edad.meses} meses (Edad reglamentaria BGNE)</span>`;
        } else {
            txtEdad.innerHTML = `<span class="text-success"><i class="bi bi-check-circle me-1"></i>${edad.anos} años, ${edad.meses} meses (Apto para inscripción en BTI)</span>`;
        }
    }

    if (isBgne && edad.esMenor16Medio) {
        if (alertaBGNE) {
            alertaBGNE.style.display = 'block';
            if (txtDetalleEdad) {
                txtDetalleEdad.textContent = `${edad.anos} años y ${edad.meses} meses`;
            }
        }
    } else {
        if (alertaBGNE) alertaBGNE.style.display = 'none';
    }
}

function actualizarResumenYSemaforo() {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    // 0. Nombre del Alumno
    const inputNombre = form.querySelector('[name="nombre"]');
    const inputApPaterno = form.querySelector('[name="apPaterno"]');
    const inputApMaterno = form.querySelector('[name="apMaterno"]');
    const sumNombreAlumno = form.querySelector('#sumNombreAlumno');
    if (sumNombreAlumno) {
        let nom = inputNombre ? inputNombre.value.trim() : '';
        let pat = inputApPaterno ? inputApPaterno.value.trim() : '';
        let mat = inputApMaterno ? inputApMaterno.value.trim() : '';
        let completo = `${nom} ${pat} ${mat}`.trim().toUpperCase();
        sumNombreAlumno.textContent = completo || '—';
    }

    const selectCCT = form.querySelector('#selectCCT');
    const selectNivel = form.querySelector('#selectNivelAcademico');
    const selectDia = form.querySelector('#selectDiaAsistencia');
    const selectJornada = form.querySelector('#selectJornada');
    const selectGen = form.querySelector('#selectGeneracion');
    const selectRequiereEquiv = form.querySelector('#selectRequiereEquiv');
    const selectCertIncompleto = form.querySelector('#selectCertIncompleto');
    const selectPagoEquiv = form.querySelector('#selectEstadoPagoEquiv');
    // Registro SEP: si tiene generación asignada está registrado; si no, pendiente
    const estadoSep = (selectGen && selectGen.value) ? 'REGISTRADO' : 'PENDIENTE';
    const selectAsistePresencial = form.querySelector('#selectAsistePresencial');
    const selectGrupoPresencial = form.querySelector('#inputGrupoPresencial');

    // Elementos de resumen
    const sumCCT = form.querySelector('#sumCCT');
    const sumPeriodo = form.querySelector('#sumPeriodo');
    const sumDiaJornada = form.querySelector('#sumDiaJornada');
    const sumGrupo = form.querySelector('#sumGrupo');
    const sumGeneracion = form.querySelector('#sumGeneracion');
    const sumAtencionPresencial = form.querySelector('#sumAtencionPresencial');
    const sumEstadoSEP = form.querySelector('#sumEstadoSEP');
    const sumEquivalencia = form.querySelector('#sumEquivalencia');
    const sumMateriasPend = form.querySelector('#sumMateriasPend');
    const bannerTrayectoria = form.querySelector('#bannerResumenTrayectoriaCruzada');
    const txtResumenGrupoPresencial = form.querySelector('#txtResumenGrupoPresencialBTI');
    const badgeEstadoGeneral = form.querySelector('#badgeEstadoGeneral');
    const listaPendientes = form.querySelector('#listaPendientesControlEscolar');

    // 1. CCT
    const cctTexto = selectCCT && selectCCT.value ? (selectCCT.options[selectCCT.selectedIndex].dataset.programa || selectCCT.options[selectCCT.selectedIndex].text.split('(')[0].trim()) : '—';
    if (sumCCT) sumCCT.textContent = cctTexto;

    // 2. Periodo
    const periodoTexto = selectNivel && selectNivel.value ? selectNivel.options[selectNivel.selectedIndex].text.split('(')[0].trim() : '—';
    if (sumPeriodo) sumPeriodo.textContent = periodoTexto;

    // 3. Día y Jornada
    let turnoAsistencia = '—';
    const inputGrupoVal = form.querySelector('#inputGrupoSeleccionado');
    const grupoModalidad = inputGrupoVal ? inputGrupoVal.dataset.modalidad : '';
    
    if (grupoModalidad) {
        // Si hay un grupo seleccionado, usar su modalidad de horario formateada
        const modUpper = grupoModalidad.toUpperCase();
        if (modUpper.includes('SÁBADO') || modUpper.includes('SABADO')) {
            if (modUpper.includes('MAÑANA') || modUpper.includes('MANANA')) {
                turnoAsistencia = 'Sábado (Matutino)';
            } else if (modUpper.includes('TARDE')) {
                turnoAsistencia = 'Sábado (Vespertino)';
            } else {
                turnoAsistencia = `Sábado (${grupoModalidad})`;
            }
        } else if (modUpper.includes('DOMINGO')) {
            if (modUpper.includes('MAÑANA') || modUpper.includes('MANANA')) {
                turnoAsistencia = 'Domingo (Matutino)';
            } else {
                turnoAsistencia = `Domingo (${grupoModalidad})`;
            }
        } else if (modUpper.includes('MATUTINO')) {
            turnoAsistencia = 'Lunes a Viernes (Matutino)';
        } else if (modUpper.includes('VESPERTINO')) {
            turnoAsistencia = 'Lunes a Viernes (Vespertino)';
        } else {
            turnoAsistencia = grupoModalidad;
        }
    } else {
        // Si no hay grupo seleccionado, usar los dropdowns del formulario
        const diaTexto = selectDia && selectDia.value ? selectDia.options[selectDia.selectedIndex].text.split('(')[0].trim() : '—';
        const jornadaTexto = selectJornada && selectJornada.value ? selectJornada.options[selectJornada.selectedIndex].text : '—';
        if (diaTexto !== '—' || jornadaTexto !== '—') {
            if (diaTexto !== '—' && jornadaTexto !== '—') {
                turnoAsistencia = `${diaTexto} (${jornadaTexto})`;
            } else {
                turnoAsistencia = diaTexto !== '—' ? diaTexto : jornadaTexto;
            }
        }
    }
    
    if (sumDiaJornada) {
        sumDiaJornada.textContent = turnoAsistencia;
    }

    // 3.1 Fecha Inicio y Fin Tentativa del Grupo
    const sumFechaInicioGrupo = form.querySelector('#sumFechaInicioGrupo');
    const sumFechaFinTentativa = form.querySelector('#sumFechaFinTentativa');
    if (sumFechaInicioGrupo && sumFechaFinTentativa) {
        // Las fechas salen del propio grupo (inicio y fin guardados), no de una cuenta de semanas
        const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
        const idGrupo = inputGrupo ? inputGrupo.value : '';
        if (idGrupo) {
            const f = fechasGrupoAlumno(idGrupo);
            const inicio = (f && f.inicio) || fechaIsoGrupo(inputGrupo.dataset.fechaInicio);
            sumFechaInicioGrupo.textContent = inicio ? formatearFechaDisplay(inicio) : '—';
            sumFechaFinTentativa.textContent = !f ? 'Cargando...' : (f.fin ? formatearFechaDisplay(f.fin) : 'Sin fecha de fin');
        } else {
            sumFechaInicioGrupo.textContent = '—';
            sumFechaFinTentativa.textContent = '—';
        }
    }

    // 3.2 Quién registró al alumno (al dar de alta: el usuario actual)
    const sumRegistradoPor = form.querySelector('#sumRegistradoPor');
    if (sumRegistradoPor) {
        const al = window.alumnoEditandoActual;
        if (idAlumnoActual && al && String(al.idAlumno) === String(idAlumnoActual)) {
            const cuando = al.registradoEl ? ` · ${formatearFechaDisplay(al.registradoEl.slice(0, 10))} ${al.registradoEl.slice(11, 16)}` : '';
            sumRegistradoPor.textContent = al.registradoPor ? `${al.registradoPor}${cuando}` : 'Sin dato';
        } else {
            sumRegistradoPor.textContent = USUARIO_ACTUAL_ALUMNOS ? `${USUARIO_ACTUAL_ALUMNOS} (al guardar)` : '—';
        }
    }

    // 4. Grupo Asignado SEP
    if (sumGrupo) {
        const nombreG = form.querySelector('#txtNombreGrupoElegido')?.textContent;
        sumGrupo.textContent = (nombreG && nombreG !== 'Ninguno') ? nombreG : 'Sin grupo';
    }

    // 5. Generación
    if (sumGeneracion && selectGen) {
        sumGeneracion.textContent = selectGen.value ? selectGen.options[selectGen.selectedIndex].text : 'Pendiente SEP';
    }

    // 6. Trayectoria y Atención Presencial en otro CCT
    const selectCCTPresencial = form.querySelector('#selectCCTPresencial');
    const selectGenPresencial = form.querySelector('#selectGeneracionPresencial');
    const esPresencial = selectAsistePresencial && selectAsistePresencial.value === 'SI';
    const cctPresencialTexto = (selectCCTPresencial && selectCCTPresencial.selectedIndex >= 0 && selectCCTPresencial.value) ? (selectCCTPresencial.options[selectCCTPresencial.selectedIndex].dataset.nombre || selectCCTPresencial.options[selectCCTPresencial.selectedIndex].text.split('-')[0].trim()) : 'Otro CCT';

    let grupoPresencialVal = 'Sin asignar';
    if (selectGrupoPresencial && selectGrupoPresencial.value) {
        const optSelected = selectGrupoPresencial.options[selectGrupoPresencial.selectedIndex];
        grupoPresencialVal = optSelected ? optSelected.text.split('-')[0].trim() : selectGrupoPresencial.value;
    }

    let genPresencialTexto = '';
    if (selectGenPresencial && selectGenPresencial.value) {
        const optGen = selectGenPresencial.options[selectGenPresencial.selectedIndex];
        genPresencialTexto = optGen ? optGen.text : '';
    }
    
    const sumAsistePresencialTexto = form.querySelector('#sumAsistePresencialTexto');
    const sumDetalleTrayectoria = form.querySelector('#sumDetalleTrayectoria');
    
    if (sumAsistePresencialTexto) {
        sumAsistePresencialTexto.textContent = esPresencial ? 'SÍ (Trayectoria Cruzada)' : 'Presencial';
    }
    if (sumDetalleTrayectoria) {
        let detalle = esPresencial ? `Plantel ${cctPresencialTexto} (Grupo: ${grupoPresencialVal}` : 'Mismo CCT Administrativo';
        if (esPresencial && genPresencialTexto) {
            detalle += ` | ${genPresencialTexto}`;
        }
        if (esPresencial) detalle += ')';
        sumDetalleTrayectoria.textContent = detalle;
    }

    // 7. Estado SEP
    if (sumEstadoSEP) {
        sumEstadoSEP.textContent = estadoSep;
    }

    // 8. Equivalencia
    const requiereEquiv = selectRequiereEquiv && selectRequiereEquiv.value === 'SI';
    const pagoEquiv = selectPagoEquiv ? selectPagoEquiv.value : 'PENDIENTE';
    if (sumEquivalencia) {
        if (requiereEquiv) {
            sumEquivalencia.textContent = `Requiere trámite (${pagoEquiv})`;
        } else {
            sumEquivalencia.textContent = 'No requiere';
        }
    }

    // 9. Materias pendientes
    const filasMaterias = form.querySelectorAll('#tbodyMateriasPendientes tr:not(.fila-vacia-materias)');
    if (sumMateriasPend) {
        sumMateriasPend.textContent = `${filasMaterias.length} materia(s)`;
    }

    // 10. Observaciones y Pendientes de Control Escolar (Formato Documento)
    if (listaPendientes) {
        const pendientes = [];
        
        const selectTraeBoleta = form.querySelector('#selectTraeBoleta');
        const traeBoleta = selectTraeBoleta && selectTraeBoleta.value === 'SI';

        if (traeBoleta) {
            pendientes.push('<div>• <strong>Trámite de Parcial:</strong> Alumno cuenta con boleta parcial. Dar seguimiento al trámite y pago de su parcial ante la autoridad educativa.</div>');
        }

        if (requiereEquiv && pagoEquiv === 'PAGADO') {
            pendientes.push('<div>• <strong>Trámite de Equivalencia:</strong> Pago recibido. Pendiente gestionar dictamen ante la autoridad educativa.</div>');
        } else if (requiereEquiv && pagoEquiv === 'PENDIENTE') {
            pendientes.push('<div>• <strong>Trámite de Equivalencia:</strong> Pendiente de pago de equivalencia, entrega de certificado parcial, pendiente de trámite de equivalencia.</div>');
        }

        if (filasMaterias.length > 0) {
            pendientes.push(`<div>• <strong>Regularidad Académica:</strong> El alumno tiene ${filasMaterias.length} materia(s) pendiente(s) por acreditar.</div>`);
        }

        const inputFechaNac = form.querySelector('#inputFechaNacimiento') || form.querySelector('input[name="fechaNacimiento"]');
        const edad = inputFechaNac && inputFechaNac.value ? calcularEdadExacta(inputFechaNac.value) : null;
        const isBgne = cctTexto.toUpperCase().includes('BGNE');

        if (estadoSep === 'PENDIENTE') {
            if (isBgne && edad && edad.esMenor16Medio) {
                if (traeBoleta) {
                    pendientes.push(`<div>• <strong>Alta oficial ante SEP (BGNE):</strong> Alumno menor a 16.5 años (${edad.anos} años, ${edad.meses} meses) pero cuenta con boleta parcial. Dar seguimiento al trámite de validación y reingreso de su parcial ante la SEP.</div>`);
                } else {
                    pendientes.push(`<div>• <strong>Alta oficial ante SEP (BGNE):</strong> Alumno menor a 16.5 años (${edad.anos} años, ${edad.meses} meses). Cursa en plantel; el personal administrativo debe tramitar su alta oficial ante SEP una vez cumplida la edad reglamentaria.</div>`);
                }
            } else {
                pendientes.push(`<div>• <strong>Alta oficial ante SEP (${cctTexto !== '—' ? cctTexto : 'Plantel'}):</strong> Trámite de alta y registro oficial del alumno ante la SEP pendiente de realizar por el personal administrativo.</div>`);
            }
        }

        if (esPresencial) {
            let textoTray = `<div>• <strong>Trayectoria Cruzada:</strong> Inscripción administrativa en <strong>${cctTexto}</strong> con clases presenciales en plantel <strong>${cctPresencialTexto}</strong> (Grupo: <strong>${grupoPresencialVal}</strong>`;
            if (genPresencialTexto) {
                textoTray += ` | ${genPresencialTexto}`;
            }
            textoTray += ').</div>';
            pendientes.push(textoTray);
        }

        const chkHistorico = form.querySelector('#chkRegistroHistorico');
        const esHistorico = chkHistorico && chkHistorico.checked;

        if (esHistorico) {
            listaPendientes.innerHTML = '<div class="text-success fw-bold">• Campos obligatorios omitidos.</div>';
            if (badgeEstadoGeneral) {
                badgeEstadoGeneral.className = 'badge bg-success';
                badgeEstadoGeneral.textContent = 'HISTÓRICO';
            }
        } else if (pendientes.length > 0) {
            listaPendientes.innerHTML = pendientes.join('');
            if (badgeEstadoGeneral) {
                badgeEstadoGeneral.className = 'badge bg-secondary';
                badgeEstadoGeneral.textContent = `${pendientes.length} PENDIENTE(S)`;
            }
        } else {
            listaPendientes.innerHTML = '<div class="text-secondary">• Expediente en orden. Sin observaciones ni trámites pendientes.</div>';
            if (badgeEstadoGeneral) {
                badgeEstadoGeneral.className = 'badge bg-dark';
                badgeEstadoGeneral.textContent = 'EN REGLA';
            }
        }
    }
}

function cargarGruposPresenciales(idCctPresencial = null, valorSeleccionado = null, valGenSeleccionado = null) {
    const form = document.getElementById('formAlumno');
    if (!form) return Promise.resolve();
    const selectGrupoPresencial = form.querySelector('#inputGrupoPresencial');
    const selectCCTPresencial = form.querySelector('#selectCCTPresencial');
    const selectGenPresencial = form.querySelector('#selectGeneracionPresencial');
    const selectCCTAdmin = form.querySelector('#selectCCT');
    if (!selectGrupoPresencial) return Promise.resolve();

    let cctTarget = idCctPresencial || (selectCCTPresencial ? selectCCTPresencial.value : null);

    // Si aún no está seleccionado en el select, auto-seleccionar el CCT complementario
    if (!cctTarget && selectCCTAdmin && selectCCTAdmin.value && selectCCTPresencial) {
        const adminId = String(selectCCTAdmin.value);
        for (let opt of selectCCTPresencial.options) {
            if (opt.value && String(opt.value) !== adminId) {
                selectCCTPresencial.value = opt.value;
                cctTarget = opt.value;
                break;
            }
        }
    }

    if (!cctTarget) {
        selectGrupoPresencial.innerHTML = '<option value="">-- Primero seleccione CCT Presencial --</option>';
        if (selectGenPresencial) selectGenPresencial.innerHTML = '<option value="">-- Sin asignación específica --</option>';
        actualizarResumenYSemaforo();
        return Promise.resolve();
    }

    const cctNombre = (selectCCTPresencial && selectCCTPresencial.selectedIndex >= 0) ? selectCCTPresencial.options[selectCCTPresencial.selectedIndex].text.split('-')[0].trim() : 'Presencial';
    selectGrupoPresencial.innerHTML = `<option value="">Cargando grupos de ${cctNombre}...</option>`;

    // Cargar generaciones de ese CCT presencial
    if (selectGenPresencial) {
        selectGenPresencial.innerHTML = '<option value="">Cargando generaciones...</option>';
        fetch(`/catalogos/generaciones?idCentroTrabajo=${cctTarget}`)
            .then(r => r.json())
            .then(gens => {
                selectGenPresencial.innerHTML = `<option value="">-- Generación en ${cctNombre} (Opcional) --</option>`;
                if (Array.isArray(gens)) {
                    gens.forEach(g => {
                        const opt = document.createElement('option');
                        opt.value = g.id;
                        opt.textContent = `Gen. ${g.generacion || ''} - ${g.nombreGeneracion}`;
                        if (valGenSeleccionado && String(g.id) === String(valGenSeleccionado)) {
                            opt.selected = true;
                        }
                        selectGenPresencial.appendChild(opt);
                    });
                }
                actualizarResumenYSemaforo();
            });
    }

    return fetch(`/catalogos/grupos?idCentroTrabajo=${cctTarget}&statusGrupo=ACTIVO`)
        .then(r => r.json())
        .then(resp => {
            const grupos = resp.data || (Array.isArray(resp) ? resp : []);
            selectGrupoPresencial.innerHTML = `<option value="">-- Seleccione un grupo de ${cctNombre} --</option>`;
            if (Array.isArray(grupos)) {
                grupos.forEach(g => {
                    const opt = document.createElement('option');
                    opt.value = g.clave || g.id;
                    opt.textContent = `${g.clave} - ${g.nombre_nivel || ''} (${g.modalidadHorario || 'General'})`;
                    if (valorSeleccionado && (String(g.clave) === String(valorSeleccionado) || String(g.id) === String(valorSeleccionado))) {
                        opt.selected = true;
                    }
                    selectGrupoPresencial.appendChild(opt);
                });
                if (valorSeleccionado) {
                    selectGrupoPresencial.value = valorSeleccionado;
                }
            }
            actualizarResumenYSemaforo();
        })
        .catch(err => {
            console.error('Error al cargar grupos presenciales:', err);
            selectGrupoPresencial.innerHTML = '<option value="">Error al cargar grupos</option>';
            actualizarResumenYSemaforo();
        });
}

function buscarYRecomendarGrupos() {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    const selectCCT = form.querySelector('#selectCCT');
    const selectNivel = form.querySelector('#selectNivelAcademico');
    const selectDia = form.querySelector('#selectDiaAsistencia');
    const selectJornada = form.querySelector('#selectJornada');

    const cctId = selectCCT ? selectCCT.value : null;
    const nivelId = selectNivel ? selectNivel.value : null;
    const dia = selectDia ? selectDia.value : '';
    const jornada = selectJornada ? selectJornada.value : '';

    const alertaBuscando = form.querySelector('#alertaBuscandoGrupo');
    const boxRecomendado = form.querySelector('#boxGrupoRecomendado');
    const boxTabla = form.querySelector('#boxTablaOtrosGrupos');
    const alertaSinGrupo = form.querySelector('#alertaSinGrupo');
    const tbody = form.querySelector('#tbodyGruposCompatibles');

    if (!cctId || !nivelId) {
        if (alertaBuscando) alertaBuscando.style.display = 'block';
        if (boxRecomendado) boxRecomendado.style.display = 'none';
        if (boxTabla) boxTabla.style.display = 'none';
        if (alertaSinGrupo) alertaSinGrupo.style.display = 'none';
        return;
    }

    if (alertaBuscando) alertaBuscando.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i> Consultando grupos compatibles...';

    let url = `/catalogos/grupos?idCentroTrabajo=${cctId}&idNivelAcademico=${nivelId}&statusGrupo=ACTIVO`;
    if (jornada) url += `&modalidadHorario=${encodeURIComponent(jornada)}`;
    if (dia) url += `&dia=${encodeURIComponent(dia)}`;

    fetch(url)
        .then(r => r.json())
        .then(resp => {
            const grupos = resp.data || (Array.isArray(resp) ? resp : []);

            if (alertaBuscando) alertaBuscando.style.display = 'none';

            if (!grupos.length) {
                if (boxRecomendado) boxRecomendado.style.display = 'none';
                if (boxTabla) boxTabla.style.display = 'none';
                if (alertaSinGrupo) alertaSinGrupo.style.display = 'block';
                actualizarResumenYSemaforo();
                return;
            }

            if (alertaSinGrupo) alertaSinGrupo.style.display = 'none';

            // 0. Obtener información del nivel seleccionado
            const selectedNivelOpt = selectNivel && selectNivel.selectedIndex >= 0 ? selectNivel.options[selectNivel.selectedIndex] : null;
            const numeroNivel = selectedNivelOpt ? parseInt(selectedNivelOpt.dataset.numero) || 1 : 1;
            const tipoNivel = selectedNivelOpt ? (selectedNivelOpt.dataset.tipo || 'TRIMESTRE') : 'TRIMESTRE';

            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            const optCCT = selectCCT && selectCCT.selectedIndex >= 0 ? selectCCT.options[selectCCT.selectedIndex] : null;
            const ctNombre = optCCT ? optCCT.textContent.toUpperCase() : '';
            const isBgne = ctNombre.includes('BGNE');
            const maxDaysPast = isBgne ? 14 : 30; // 2 semanas (14 días) para BGNE, 1 mes (30 días) para BTI

            // Calcular fecha de inicio del nivel para cada grupo
            const gruposConFechaNivel = grupos.map(g => {
                let fInicioNivel = null;
                if (g.fechaInicio) {
                    const parts = g.fechaInicio.split('-');
                    if (parts.length === 3) {
                        const baseDate = new Date(parts[0], parts[1] - 1, parts[2]);
                        baseDate.setHours(0, 0, 0, 0);
                        
                        const semanasPorPeriodo = (tipoNivel === 'SEMESTRE') ? 28 : 13;
                        const semanasAdicionales = (numeroNivel - 1) * semanasPorPeriodo;
                        
                        fInicioNivel = new Date(baseDate);
                        fInicioNivel.setDate(baseDate.getDate() + (semanasAdicionales * 7));
                    }
                }
                return {
                    ...g,
                    fechaInicioNivelObj: fInicioNivel,
                    fechaInicioNivelStr: fInicioNivel ? fInicioNivel.toISOString().split('T')[0] : g.fechaInicio
                };
            });

            // Encontrar el grupo recomendado usando la fecha del nivel
            const gruposRecomendables = gruposConFechaNivel.filter(g => {
                const fInicio = g.fechaInicioNivelObj;
                if (!fInicio) return false;

                if (fInicio >= hoy) {
                    return true; // Próximos a empezar
                } else {
                    // Ya empezaron
                    const diffTime = hoy - fInicio;
                    const diffDays = diffTime / (1000 * 60 * 60 * 24);
                    return diffDays <= maxDaysPast; // máximo 14 días para BGNE, 30 días para BTI
                }
            });

            let recomendado = null;
            if (gruposRecomendables.length > 0) {
                // Ordenar por cercanía a hoy
                gruposRecomendables.sort((a, b) => {
                    return Math.abs(a.fechaInicioNivelObj - hoy) - Math.abs(b.fechaInicioNivelObj - hoy);
                });
                recomendado = gruposRecomendables[0];
            }

            if (boxRecomendado && recomendado) {
                boxRecomendado.style.display = 'block';
                form.querySelector('#txtRecomendadoClave').textContent = recomendado.clave;
                form.querySelector('#txtRecomendadoMeta').innerHTML = `
                    <strong>Modalidad:</strong> ${recomendado.modalidadHorario || 'General'} | 
                    <strong>Nivel:</strong> ${recomendado.nombre_nivel || 'Nivel ' + nivelId} | 
                    <strong>Fecha Inicio Nivel:</strong> ${formatearFechaDisplay(recomendado.fechaInicioNivelStr)}
                `;
                const btnRec = form.querySelector('#btnElegirRecomendado');
                if (btnRec) {
                    btnRec.onclick = function() {
                        elegirGrupoFinal(recomendado.id, recomendado.clave, recomendado.modalidadHorario, recomendado.fechaInicio, recomendado.modalidad_estudio);
                    };
                }
            } else if (boxRecomendado) {
                boxRecomendado.style.display = 'none';
            }

            // Tabla de todos los grupos (mostrando la fecha de inicio del nivel en la columna Fecha Inicio)
            if (boxTabla && tbody) {
                boxTabla.style.display = 'block';
                let htmlRows = '';
                gruposConFechaNivel.forEach(g => {
                    htmlRows += `
                        <tr>
                            <td class="fw-bold text-primary">${g.clave}</td>
                            <td>${g.modalidadHorario || 'Regular'}${g.modalidad_estudio === 'ONLINE' ? ' <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">Online</span>' : ''}</td>
                            <td>${g.nombre_nivel || 'N/A'}</td>
                            <td>${formatearFechaDisplay(g.fechaInicioNivelStr)}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 btn-elegir-grupo-tabla" 
                                    data-id="${g.id}" data-clave="${g.clave}" data-modalidad="${g.modalidadHorario || ''}" data-fecha-inicio="${g.fechaInicio || ''}" data-modalidad-estudio="${g.modalidad_estudio || ''}">
                                    Seleccionar
                                </button>
                            </td>
                        </tr>
                    `;
                });
                tbody.innerHTML = htmlRows;
            }

            actualizarResumenYSemaforo();
        })
        .catch(err => {
            console.error('Error buscando grupos:', err);
            if (alertaBuscando) alertaBuscando.style.display = 'none';
            if (alertaSinGrupo) alertaSinGrupo.style.display = 'block';
        });
}

function elegirGrupoFinal(idGrupo, claveGrupo, modalidad, fechaInicio, modalidadEstudio) {
    const form = document.getElementById('formAlumno');
    if (!form) return;
    const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
    const badgeElegido = form.querySelector('#badgeGrupoElegidoFinal');
    const txtElegido = form.querySelector('#txtNombreGrupoElegido');

    if (inputGrupo) {
        inputGrupo.value = idGrupo;
        inputGrupo.dataset.modalidad = modalidad || '';
        inputGrupo.dataset.fechaInicio = fechaInicio || '';
        inputGrupo.dataset.modalidadEstudio = modalidadEstudio || '';
    }
    if (txtElegido) txtElegido.textContent = claveGrupo;
    if (badgeElegido) badgeElegido.style.display = 'block';

    actualizarAvisoGrupoOnline(form);
    actualizarResumenYSemaforo();
}

// Confirmación breve al elegir grupo a mano (no se usa en la recomendación automática).
function avisoGrupoSeleccionado(clave) {
    if (typeof Swal === 'undefined') return;
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Grupo seleccionado correctamente',
        text: clave || '',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true
    });
}

// Grupo online con un alumno que no está en modalidad en línea: solo se avisa. El alta deja al alumno presencial;
// el paso a online (Moodle, día de cobro, pagos) se hace en el módulo Alumnos online.
function actualizarAvisoGrupoOnline(form) {
    form = form || document.getElementById('formAlumno');
    if (!form) return;
    const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
    const badge = form.querySelector('#badgeGrupoElegidoFinal');
    if (!badge) return;
    // Va dentro del recuadro del grupo seleccionado para no sumar otro letrero
    let aviso = form.querySelector('#avisoGrupoOnline');
    if (!aviso) {
        aviso = document.createElement('div');
        aviso.id = 'avisoGrupoOnline';
        aviso.style.cssText = 'display: none; font-size: 0.78rem; margin-top: 4px; color: #475569;';
        aviso.innerHTML = '<i class="ti ti-device-laptop me-1"></i>Grupo online: después de guardar, intégralo a Moodle desde <a href="{{ route('alumnos.online') }}" style="color: inherit; font-weight: 600;">Alumnos online</a>.';
        badge.appendChild(aviso);
    }
    const al = window.alumnoEditandoActual;
    const yaOnline = !!(idAlumnoActual && al && String(al.idAlumno) === String(idAlumnoActual) && al.modalidad_estudio === 'ONLINE');
    const grupoOnline = !!(inputGrupo && inputGrupo.value && inputGrupo.dataset.modalidadEstudio === 'ONLINE');
    aviso.style.display = grupoOnline && !yaOnline ? 'block' : 'none';
}

// Delegación global de eventos para el modal dinámico
document.addEventListener('change', function(e) {
    if (!e.target) return;
    const form = e.target.closest('form') || document.getElementById('formAlumno');
    if (!form) return;

    // 0. Cambio en Registro Histórico
    if (e.target.id === 'chkRegistroHistorico') {
        toggleRegistroHistorico(form, e.target.checked);
    }
    
    // 0.1 Cambio en Grupo Histórico / Directo
    if (e.target.id === 'selectGrupoHistorico') {
        const selectGrupoHistorico = e.target;
        const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
        const txtElegido = form.querySelector('#txtNombreGrupoElegido');
        const badgeElegido = form.querySelector('#badgeGrupoElegidoFinal');

        if (selectGrupoHistorico.value) {
            const opt = selectGrupoHistorico.options[selectGrupoHistorico.selectedIndex];
            if (inputGrupo) {
                inputGrupo.value = selectGrupoHistorico.value;
                inputGrupo.dataset.modalidad = opt.dataset.modalidad || '';
                inputGrupo.dataset.fechaInicio = opt.dataset.fechaInicio || '';
                inputGrupo.dataset.modalidadEstudio = opt.dataset.modalidadEstudio || '';
            }
            if (txtElegido) {
                txtElegido.textContent = opt.text.split(' - ')[0];
            }
            if (badgeElegido) badgeElegido.style.display = 'block';
            avisoGrupoSeleccionado(opt.text.split(' - ')[0]);
        } else {
            if (inputGrupo) {
                inputGrupo.value = '';
                inputGrupo.dataset.modalidad = '';
                inputGrupo.dataset.fechaInicio = '';
                inputGrupo.dataset.modalidadEstudio = '';
            }
            if (txtElegido) txtElegido.textContent = 'Ninguno';
            if (badgeElegido) badgeElegido.style.display = 'none';
        }
        actualizarAvisoGrupoOnline(form);
        actualizarResumenYSemaforo();
    }

    // 1. Cambio de CCT
    if (e.target.id === 'selectCCT' || e.target.name === 'id_centroTrabajo') {
        const cctId = e.target.value;
        const seccionAcademica = form.querySelector('#seccionAcademicaDinamica');
        const avisoCCT = form.querySelector('#avisoSeleccionarCCT');
        const selectNivel = form.querySelector('#selectNivelAcademico');
        const selectGen = form.querySelector('#selectGeneracion');
        const accordionEquiv = form.querySelector('#accordionItemEquivalencia');

        if (!cctId) {
            if (seccionAcademica) seccionAcademica.style.display = 'none';
            if (avisoCCT) avisoCCT.style.display = 'flex';
            if (selectNivel) selectNivel.innerHTML = '<option value="">-- Seleccione Periodo --</option>';
            if (selectGen) selectGen.innerHTML = '<option value="">Pendiente de registro SEP</option>';
            if (accordionEquiv) accordionEquiv.style.display = 'none';
            actualizarResumenYSemaforo();
            return;
        }

        if (avisoCCT) avisoCCT.style.display = 'none';
        if (seccionAcademica) seccionAcademica.style.display = 'block';

        // Configurar opciones de Día de asistencia según Centro de Trabajo
        const selectDia = form.querySelector('#selectDiaAsistencia');
        if (selectDia) {
            const selectedOpt = e.target.options[e.target.selectedIndex];
            const ctNombre = (selectedOpt ? selectedOpt.textContent : '').toUpperCase();
            const isBgne = ctNombre.includes('BGNE');

            if (isBgne) {
                selectDia.innerHTML = `
                    <option value="">-- Todos los días / Seleccione --</option>
                    <option value="SABADO">Sábado</option>
                    <option value="DOMINGO">Domingo</option>
                `;
            } else {
                selectDia.innerHTML = `
                    <option value="LUNES-VIERNES" selected>Lunes a Viernes (Escolarizado)</option>
                    <option value="">-- Todos los días --</option>
                `;
            }
        }

        // Cargar Periodos
        if (selectNivel) {
            selectNivel.innerHTML = '<option value="">Cargando periodos...</option>';
            fetch(`/catalogos/niveles-academicos?idCentroTrabajo=${cctId}`)
                .then(r => r.json())
                .then(niveles => {
                    selectNivel.innerHTML = '<option value="">-- Seleccione Periodo --</option>';
                    if (Array.isArray(niveles)) {
                        niveles.forEach(n => {
                            const opt = document.createElement('option');
                            opt.value = n.id;
                            opt.dataset.numero = n.numero;
                            opt.dataset.tipo = n.tipo;
                            opt.textContent = `${n.nombre} (${n.nombrePeriodo || n.tipo})`;
                            selectNivel.appendChild(opt);
                        });
                    }
                    actualizarResumenYSemaforo();
                });
        }

        // Cargar Generaciones
        if (selectGen) {
            selectGen.innerHTML = '<option value="">Cargando generaciones...</option>';
            fetch(`/catalogos/generaciones?idCentroTrabajo=${cctId}`)
                .then(r => r.json())
                .then(gens => {
                    selectGen.innerHTML = '<option value="">Pendiente de registro SEP</option>';
                    if (Array.isArray(gens)) {
                        gens.forEach(g => {
                            const opt = document.createElement('option');
                            opt.value = g.id;
                            opt.textContent = `Gen. ${g.generacion || ''} - ${g.nombreGeneracion}`;
                            selectGen.appendChild(opt);
                        });
                    }
                    actualizarResumenYSemaforo();
                });
        }

        const selectAsistePresencial = form.querySelector('#selectAsistePresencial');
        const selectCCTPresencial = form.querySelector('#selectCCTPresencial');
        const txtCCTAdmin = form.querySelector('#txtCCTAdmin');
        const txtCCTPresencialNombre = form.querySelector('#txtCCTPresencialNombre');
        
        if (txtCCTAdmin && e.target.selectedIndex >= 0) {
            txtCCTAdmin.textContent = e.target.options[e.target.selectedIndex]?.text?.split('(')[0]?.trim() || 'CCT Principal';
        }

        if (selectAsistePresencial && selectAsistePresencial.value === 'SI' && selectCCTPresencial) {
            Array.from(selectCCTPresencial.options).forEach(opt => {
                if (opt.value) {
                    opt.style.display = (String(opt.value) === String(cctId)) ? 'none' : 'block';
                }
            });
            if (!selectCCTPresencial.value || String(selectCCTPresencial.value) === String(cctId)) {
                for (let opt of selectCCTPresencial.options) {
                    if (opt.value && String(opt.value) !== String(cctId)) {
                        selectCCTPresencial.value = opt.value;
                        break;
                    }
                }
            }
            if (txtCCTPresencialNombre && selectCCTPresencial.selectedIndex >= 0) {
                txtCCTPresencialNombre.textContent = selectCCTPresencial.options[selectCCTPresencial.selectedIndex]?.text?.split('-')[0]?.trim() || '';
            }
            cargarGruposPresenciales();
        }

        verificarEdadBGNE();
        const chkHistorico = form.querySelector('#chkRegistroHistorico');
        if (chkHistorico && chkHistorico.checked) {
            cargarGruposHistoricos(form);
        } else {
            buscarYRecomendarGrupos();
        }
    }

    // 2. Cambio de Periodo / Nivel Académico
    if (e.target.id === 'selectNivelAcademico' || e.target.name === 'id_nivel_academico') {
        const nivelId = e.target.value;
        const accordionEquiv = form.querySelector('#accordionItemEquivalencia');

        if (nivelId) {
            const selectedOpt = e.target.options[e.target.selectedIndex];
            const numPeriodo = parseInt(selectedOpt.dataset.numero || 1);

            // Regla: 1er Periodo -> Oculto. 2do en adelante -> Visible
            if (accordionEquiv) {
                if (numPeriodo >= 2) {
                    accordionEquiv.style.display = 'block';
                } else {
                    accordionEquiv.style.display = 'none';
                }
            }
        } else {
            if (accordionEquiv) accordionEquiv.style.display = 'none';
        }

        const chkHistorico = form.querySelector('#chkRegistroHistorico');
        if (chkHistorico && chkHistorico.checked) {
            // No buscar recomendados, la lista directa ya se cargó o se carga con CCT
        } else {
            buscarYRecomendarGrupos();
        }
    }

    // 3. Cambio de Día o Jornada
    if (e.target.id === 'selectDiaAsistencia' || e.target.id === 'selectJornada') {
        const chkHistorico = form.querySelector('#chkRegistroHistorico');
        if (!chkHistorico || !chkHistorico.checked) {
            buscarYRecomendarGrupos();
        }
    }

    // 4. Cambio de Procedencia
    if (e.target.id === 'selectTipoProcedencia') {
        const alertaSecundaria = form.querySelector('#boxAlertaSecundaria');
        if (alertaSecundaria) {
            alertaSecundaria.style.display = (e.target.value === 'secundaria') ? 'block' : 'none';
        }
    }

    // 5. Cambio de Atención Presencial
    if (e.target.id === 'selectAsistePresencial') {
        const boxCCTPresencial = form.querySelector('#boxCCTPresencial');
        const boxPresencial = form.querySelector('#boxGrupoPresencialBTI');
        const alertaPresencial = form.querySelector('#alertaTrayectoriaEspecial');
        const txtCCTAdmin = form.querySelector('#txtCCTAdmin');
        const txtCCTPresencialNombre = form.querySelector('#txtCCTPresencialNombre');
        const selectCCT = form.querySelector('#selectCCT');
        const selectCCTPresencial = form.querySelector('#selectCCTPresencial');
        const boxGeneracionPresencial = form.querySelector('#boxGeneracionPresencial');
        const activo = e.target.value === 'SI';

        if (boxCCTPresencial) boxCCTPresencial.style.display = activo ? 'block' : 'none';
        if (boxPresencial) boxPresencial.style.display = activo ? 'block' : 'none';
        if (boxGeneracionPresencial) boxGeneracionPresencial.style.display = activo ? 'block' : 'none';
        if (alertaPresencial) alertaPresencial.style.display = activo ? 'block' : 'none';

        if (txtCCTAdmin && selectCCT && selectCCT.selectedIndex >= 0) {
            txtCCTAdmin.textContent = selectCCT.options[selectCCT.selectedIndex]?.text?.split('(')[0]?.trim() || 'CCT Principal';
        }

        if (activo) {
            // Filtrar CCT Presencial para que no se elija a sí mismo
            if (selectCCTPresencial && selectCCT && selectCCT.value) {
                const adminId = String(selectCCT.value);
                Array.from(selectCCTPresencial.options).forEach(opt => {
                    if (opt.value) {
                        opt.style.display = (String(opt.value) === adminId) ? 'none' : 'block';
                    }
                });
                // Auto-seleccionar CCT complementario
                if (!selectCCTPresencial.value || String(selectCCTPresencial.value) === adminId) {
                    for (let opt of selectCCTPresencial.options) {
                        if (opt.value && String(opt.value) !== adminId) {
                            selectCCTPresencial.value = opt.value;
                            break;
                        }
                    }
                }
            }
            if (txtCCTPresencialNombre && selectCCTPresencial && selectCCTPresencial.selectedIndex >= 0) {
                txtCCTPresencialNombre.textContent = selectCCTPresencial.options[selectCCTPresencial.selectedIndex]?.text?.split('-')[0]?.trim() || '';
            }
            cargarGruposPresenciales();
        } else {
            const selectGrupoPresencial = form.querySelector('#inputGrupoPresencial');
            const selectGenPresencial = form.querySelector('#selectGeneracionPresencial');
            if (selectGrupoPresencial) selectGrupoPresencial.value = '';
            if (selectGenPresencial) selectGenPresencial.value = '';
        }
        actualizarResumenYSemaforo();
    }

    // 5.1 Cambio de CCT Presencial
    if (e.target.id === 'selectCCTPresencial' || e.target.name === 'id_centroTrabajo_presencial') {
        const txtCCTPresencialNombre = form.querySelector('#txtCCTPresencialNombre');
        if (txtCCTPresencialNombre && e.target.selectedIndex >= 0) {
            txtCCTPresencialNombre.textContent = e.target.options[e.target.selectedIndex]?.text?.split('-')[0]?.trim() || '';
        }
        cargarGruposPresenciales(e.target.value);
    }

    // 5.2 Cambio en Grupo Presencial o Generación Presencial Seleccionada
    if (e.target.id === 'inputGrupoPresencial' || e.target.name === 'grupoPresencialAtencion' || e.target.id === 'selectGeneracionPresencial' || e.target.name === 'id_generacion_presencial') {
        actualizarResumenYSemaforo();
    }

    // 6. Cambio de Fecha de Nacimiento
    if (e.target.id === 'inputFechaNacimiento' || e.target.name === 'fechaNacimiento') {
        verificarEdadBGNE();
        actualizarResumenYSemaforo();
    }

    // 8. Cambio en Estado del Alumno (CERTIFICADO / ACTIVO / etc)
    if (e.target.id === 'selectStatusAlumno' || e.target.name === 'statusAlumno') {
        const boxCert = form.querySelector('#boxDatosCertificado');
        if (boxCert) {
            boxCert.style.display = (e.target.value === 'CERTIFICADO') ? 'block' : 'none';
        }
        actualizarResumenYSemaforo();
    }

    // 8.1 Cambio en ¿Recogió Certificado?
    if (e.target.id === 'selectRecogioCertificado' || e.target.name === 'recogioCertificado') {
        const boxFecha = form.querySelector('#boxFechaRecogioCertificado');
        if (boxFecha) {
            boxFecha.style.display = (e.target.value === '1' || e.target.value === 'SI') ? 'block' : 'none';
        }
    }

    // 9. Alerta de Acción de Equivalencia
    if (e.target.id === 'selectCertIncompleto' || e.target.id === 'selectRequiereEquiv' || e.target.id === 'selectEstadoPagoEquiv') {
        const certIncompleto = form.querySelector('#selectCertIncompleto')?.value === 'SI';
        const requiereEquiv = form.querySelector('#selectRequiereEquiv')?.value === 'SI';
        const pagoPagado = form.querySelector('#selectEstadoPagoEquiv')?.value === 'PAGADO';
        const alertaAccion = form.querySelector('#alertaAccionEquivalencia');

        if (alertaAccion) {
            if (certIncompleto && requiereEquiv && pagoPagado) {
                alertaAccion.style.display = 'block';
            } else {
                alertaAccion.style.display = 'none';
            }
        }
    }

    actualizarResumenYSemaforo();
});

function toggleRegistroHistorico(form, isHistorico) {
    const fieldsToRelax = ['apPaterno', 'fechaNacimiento', 'celularAlumno', 'id_centroTrabajo', 'id_nivel_academico'];
    
    // 1. Mostrar/ocultar asteriscos y required
    fieldsToRelax.forEach(fieldName => {
        const input = form.querySelector(`[name="${fieldName}"]`);
        if (input) {
            if (isHistorico) {
                input.removeAttribute('required');
            } else {
                input.setAttribute('required', 'required');
            }
        }
    });

    const asteriscos = form.querySelectorAll('.requerido-normal');
    asteriscos.forEach(ast => {
        ast.style.display = isHistorico ? 'none' : 'inline';
    });

    // 2. Mostrar selector directo de grupo o flujo compatible
    const boxHistorico = form.querySelector('#boxGrupoDirectoHistorico');
    const boxCompatiblesCabecera = form.querySelector('.box-compatibles-cabecera');
    const alertaBuscando = form.querySelector('#alertaBuscandoGrupo');
    const boxRecomendado = form.querySelector('#boxGrupoRecomendado');
    const boxTabla = form.querySelector('#boxTablaOtrosGrupos');
    const alertaSinGrupo = form.querySelector('#alertaSinGrupo');

    // Campos de filtrado normal
    const selectDia = form.querySelector('#selectDiaAsistencia');
    const selectJornada = form.querySelector('#selectJornada');

    if (isHistorico) {
        if (boxHistorico) boxHistorico.style.display = 'block';
        if (boxCompatiblesCabecera) boxCompatiblesCabecera.style.setProperty('display', 'none', 'important');
        if (alertaBuscando) alertaBuscando.style.setProperty('display', 'none', 'important');
        if (boxRecomendado) boxRecomendado.style.setProperty('display', 'none', 'important');
        if (boxTabla) boxTabla.style.setProperty('display', 'none', 'important');
        if (alertaSinGrupo) alertaSinGrupo.style.setProperty('display', 'none', 'important');

        if (selectDia) selectDia.disabled = true;
        if (selectJornada) selectJornada.disabled = true;

        cargarGruposHistoricos(form);
    } else {
        if (boxHistorico) boxHistorico.style.display = 'none';
        if (boxCompatiblesCabecera) boxCompatiblesCabecera.style.setProperty('display', 'flex', 'important');
        
        if (selectDia) selectDia.disabled = false;
        if (selectJornada) selectJornada.disabled = false;

        const selectGrupoHistorico = form.querySelector('#selectGrupoHistorico');
        if (selectGrupoHistorico) {
            if (selectGrupoHistorico.tomselect) {
                selectGrupoHistorico.tomselect.destroy();
            }
            selectGrupoHistorico.value = '';
        }

        if (typeof buscarYRecomendarGrupos === 'function') {
            buscarYRecomendarGrupos();
        }
    }
    
    actualizarResumenYSemaforo();
}

function cargarGruposHistoricos(form) {
    const selectCCT = form.querySelector('#selectCCT');
    const selectGrupoHistorico = form.querySelector('#selectGrupoHistorico');
    const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
    if (!selectCCT || !selectGrupoHistorico) return;

    if (selectGrupoHistorico.tomselect) {
        selectGrupoHistorico.tomselect.destroy();
    }

    const cctId = selectCCT.value;
    if (!cctId) {
        selectGrupoHistorico.innerHTML = '<option value="">-- Primero seleccione CCT --</option>';
        new TomSelect(selectGrupoHistorico, {
            create: false,
            placeholder: "-- Primero seleccione CCT --",
            allowEmptyOption: true
        });
        return;
    }

    const valorActual = inputGrupo ? inputGrupo.value : '';

    selectGrupoHistorico.innerHTML = '<option value="">Cargando grupos...</option>';

    fetch(`/catalogos/grupos?idCentroTrabajo=${cctId}`)
        .then(r => r.json())
        .then(resp => {
            if (selectGrupoHistorico.tomselect) {
                selectGrupoHistorico.tomselect.destroy();
            }
            const grupos = resp.data || (Array.isArray(resp) ? resp : []);
            selectGrupoHistorico.innerHTML = '<option value="">-- Seleccione un grupo --</option>';
            if (Array.isArray(grupos)) {
                grupos.forEach(g => {
                    const opt = document.createElement('option');
                    opt.value = g.id;
                    opt.textContent = `${g.clave} - ${g.nombre_nivel || ''} (${g.modalidadHorario || 'General'}) [${g.statusGrupo || 'ACTIVO'}]`;
                    opt.dataset.modalidad = g.modalidadHorario || '';
                    opt.dataset.fechaInicio = g.fechaInicio || '';
                    opt.dataset.modalidadEstudio = g.modalidad_estudio || '';
                    if (valorActual && String(g.id) === String(valorActual)) {
                        opt.selected = true;
                    }
                    selectGrupoHistorico.appendChild(opt);
                });
            }
            new TomSelect(selectGrupoHistorico, {
                create: false,
                placeholder: "-- Seleccione un grupo --",
                allowEmptyOption: true,
                onChange: function(value) {
                    selectGrupoHistorico.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        })
        .catch(err => {
            console.error('Error al cargar grupos:', err);
            if (selectGrupoHistorico.tomselect) {
                selectGrupoHistorico.tomselect.destroy();
            }
            selectGrupoHistorico.innerHTML = '<option value="">Error al cargar grupos</option>';
            new TomSelect(selectGrupoHistorico, {
                create: false,
                placeholder: "Error al cargar grupos",
                allowEmptyOption: true
            });
        });
}

// Función central para inicializar el modal dinámico en Crear, Editar o Ver
// ---- Documentos entregados (original y copias) ----
function contarDocumentosAlumno() {
    const filas = [...document.querySelectorAll('#tablaDocumentosAlumno tr[data-documento]')];
    const conteo = document.getElementById('txtConteoDocumentos');
    if (!filas.length || !conteo) return;
    const entregados = filas.filter(f => f.querySelector('.doc-original')?.checked || Number(f.querySelector('.doc-copias').value) > 0).length;
    conteo.textContent = `${entregados} de ${filas.length}`;
}

// documentos llega null si el servidor no los pudo leer: se bloquean para no guardarlos vacíos
function cargarDocumentosAlumno(documentos) {
    const tabla = document.getElementById('tablaDocumentosAlumno');
    if (!tabla) return;
    if (!documentos) {
        tabla.dataset.noDisponible = '1';
        tabla.querySelectorAll('input').forEach(i => { i.disabled = true; });
        document.getElementById('avisoDocumentosNoDisponibles').style.display = 'block';
        return;
    }
    tabla.querySelectorAll('tr[data-documento]').forEach(f => {
        const d = documentos[f.dataset.documento] || {};
        const original = f.querySelector('.doc-original');
        if (original) original.checked = d.original === true;
        f.querySelector('.doc-copias').value = d.copias || 0;
    });
    contarDocumentosAlumno();
}

// null = no enviar documentos (no se pudieron cargar)
function leerDocumentosAlumno() {
    const tabla = document.getElementById('tablaDocumentosAlumno');
    if (!tabla || tabla.dataset.noDisponible) return null;
    const documentos = {};
    tabla.querySelectorAll('tr[data-documento]').forEach(f => {
        documentos[f.dataset.documento] = {
            original: f.querySelector('.doc-original')?.checked === true,
            copias: parseInt(f.querySelector('.doc-copias').value, 10) || 0
        };
    });
    return documentos;
}

document.addEventListener('input', e => {
    if (e.target.closest && e.target.closest('#tablaDocumentosAlumno')) contarDocumentosAlumno();
});

window.initModalAlumnoDinamico = function(al) {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    if (al) cargarDocumentosAlumno(al.documentos);
    else contarDocumentosAlumno();

    if (!al) {
        // Modo Crear: ocultar sección académica hasta elegir CCT
        const seccionDinamica = form.querySelector('#seccionAcademicaDinamica');
        if (seccionDinamica) seccionDinamica.style.display = 'none';
        actualizarResumenYSemaforo();
        return;
    }

    // Modo Editar o Ver Alumno
    const cctId = al.id_centroTrabajo || al.idCentroTrabajo;
    const nivelId = al.id_nivel_academico || al.idNivelAcademico;
    const genId = al.id_Generacion || al.idGeneracion;
    const grupoIdAl = al.id_Grupo || al.idGrupo;
    const statusAl = (al.statusAlumno || 'ACTIVO').toUpperCase();

    // 1. Manejo de Certificación
    const selectStatus = form.querySelector('#selectStatusAlumno');
    const boxCert = form.querySelector('#boxDatosCertificado');
    const selectRecogio = form.querySelector('#selectRecogioCertificado');
    const boxFechaRecogio = form.querySelector('#boxFechaRecogioCertificado');

    if (selectStatus) selectStatus.value = statusAl;
    if (boxCert) boxCert.style.display = (statusAl === 'CERTIFICADO') ? 'block' : 'none';
    if (selectRecogio && al.recogioCertificado !== undefined && al.recogioCertificado !== null) {
        selectRecogio.value = (al.recogioCertificado == 1 || al.recogioCertificado === 'SI') ? '1' : '0';
    }
    if (boxFechaRecogio) {
        boxFechaRecogio.style.display = (selectRecogio && (selectRecogio.value === '1' || selectRecogio.value === 'SI')) ? 'block' : 'none';
    }

    // 2. Cargar contexto académico del CCT principal
    const selectCCT = form.querySelector('#selectCCT');
    const selectNivel = form.querySelector('#selectNivelAcademico');
    const selectGen = form.querySelector('#selectGeneracion');
    const selectDia = form.querySelector('#selectDiaAsistencia');
    const selectJornada = form.querySelector('#selectJornada');
    const seccionDinamica = form.querySelector('#seccionAcademicaDinamica');

    const setupCCT = function(resolvedCctId) {
        if (!resolvedCctId || !selectCCT) return;
        selectCCT.value = resolvedCctId;
        if (seccionDinamica) seccionDinamica.style.display = 'block';

        const optCCT = selectCCT.options[selectCCT.selectedIndex];
        const isBgne = (optCCT ? optCCT.textContent : '').toUpperCase().includes('BGNE');

        if (selectDia) {
            if (isBgne) {
                selectDia.innerHTML = `
                    <option value="">-- Todos los días / Seleccione --</option>
                    <option value="SABADO">Sábado</option>
                    <option value="DOMINGO">Domingo</option>
                `;
            } else {
                selectDia.innerHTML = `
                    <option value="LUNES-VIERNES">Lunes a Viernes (Escolarizado)</option>
                    <option value="">-- Todos los días --</option>
                `;
            }
            if (al.diaAsistencia) selectDia.value = al.diaAsistencia;
        }
        if (selectJornada && al.jornadaHorario) {
            selectJornada.value = al.jornadaHorario;
        }

        // Cargar Niveles y Generaciones en paralelo para el CCT principal
        Promise.all([
            fetch(`/catalogos/niveles-academicos?idCentroTrabajo=${resolvedCctId}`).then(r => r.json()),
            fetch(`/catalogos/generaciones?idCentroTrabajo=${resolvedCctId}`).then(r => r.json())
        ]).then(([niveles, gens]) => {
            if (selectNivel) {
                selectNivel.innerHTML = '<option value="">-- Seleccione Periodo --</option>';
                if (Array.isArray(niveles)) {
                    niveles.forEach(n => {
                        const opt = document.createElement('option');
                        opt.value = n.id;
                        opt.dataset.numero = n.numero;
                        opt.dataset.tipo = n.tipo;
                        opt.textContent = `${n.nombre} (${n.nombrePeriodo || n.tipo})`;
                        if (nivelId && String(n.id) === String(nivelId)) {
                            opt.selected = true;
                        }
                        selectNivel.appendChild(opt);
                    });
                }
            }

            if (selectGen) {
                selectGen.innerHTML = '<option value="">Pendiente de registro SEP</option>';
                if (Array.isArray(gens)) {
                    gens.forEach(g => {
                        const opt = document.createElement('option');
                        opt.value = g.id;
                        opt.textContent = `Gen. ${g.generacion || ''} - ${g.nombreGeneracion}`;
                        if (genId && String(g.id) === String(genId)) {
                            opt.selected = true;
                        }
                        selectGen.appendChild(opt);
                    });
                }
            }

            // Si hay grupo asignado
            if (grupoIdAl) {
                const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
                const badgeElegido = form.querySelector('#badgeGrupoElegidoFinal');
                const txtElegido = form.querySelector('#txtNombreGrupoElegido');
                if (inputGrupo) {
                    inputGrupo.value = grupoIdAl;
                    inputGrupo.dataset.modalidad = al.jornadaHorario || al.modalidadHorario || '';
                    inputGrupo.dataset.fechaInicio = al.fechaInicioGrupo || al.fechaInicio || '';
                }
                if (txtElegido) txtElegido.textContent = al.nombreGrupoTexto || al.claveGrupo || al.nombreGrupo || `Grupo #${grupoIdAl}`;
                if (badgeElegido) badgeElegido.style.display = 'block';
            }

            actualizarResumenYSemaforo();
        });
    };

    if (cctId) {
        setupCCT(cctId);
    } else if (genId) {
        fetch('/catalogos/generaciones')
            .then(r => r.json())
            .then(allGens => {
                const found = Array.isArray(allGens) ? allGens.find(g => String(g.id) === String(genId)) : null;
                const cctFromGen = found ? (found.id_centroTrabajo || found.idCentroTrabajo) : null;
                if (cctFromGen) {
                    setupCCT(cctFromGen);
                }
            });
    }

    // 3. Trayectoria cruzada y atención presencial en segundo CCT
    const selectAsistePresencial = form.querySelector('#selectAsistePresencial');
    const selectCCTPresencial = form.querySelector('#selectCCTPresencial');
    const boxCCTPresencial = form.querySelector('#boxCCTPresencial');
    const boxPresencial = form.querySelector('#boxGrupoPresencialBTI');
    const boxGeneracionPresencial = form.querySelector('#boxGeneracionPresencial');
    const alertaPresencial = form.querySelector('#alertaTrayectoriaEspecial');

    const esPresencial = (al.asistePresencialBTI === 'SI' || al.asistePresencialBTI == 1);
    if (selectAsistePresencial) selectAsistePresencial.value = esPresencial ? 'SI' : 'NO';

    if (boxCCTPresencial) boxCCTPresencial.style.display = esPresencial ? 'block' : 'none';
    if (boxPresencial) boxPresencial.style.display = esPresencial ? 'block' : 'none';
    if (boxGeneracionPresencial) boxGeneracionPresencial.style.display = esPresencial ? 'block' : 'none';
    if (alertaPresencial) alertaPresencial.style.display = esPresencial ? 'block' : 'none';

    if (esPresencial) {
        const cctPresencialId = al.id_centroTrabajo_presencial || al.idCentroTrabajoPresencial;
        const grupoPresencialVal = al.grupoPresencialAtencion;
        const genPresencialVal = al.id_generacion_presencial || al.idGeneracionPresencial;

        if (selectCCTPresencial && cctPresencialId) {
            selectCCTPresencial.value = cctPresencialId;
        }
        cargarGruposPresenciales(cctPresencialId, grupoPresencialVal, genPresencialVal);
    }

    verificarEdadBGNE();
    actualizarResumenYSemaforo();
};

// Listener de input para actualizar edad y resumen en tiempo real al escribir
document.addEventListener('input', function(e) {
    const form = document.getElementById('formAlumno');
    if (form && form.contains(e.target)) {
        if (e.target.name === 'fechaNacimiento' || e.target.id === 'inputFechaNacimiento') {
            verificarEdadBGNE();
        }
        actualizarResumenYSemaforo();
    }
});

// Clicks interactivos dentro del modal
document.addEventListener('click', function(e) {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    // Seleccionar grupo de la tabla
    if (e.target.classList.contains('btn-elegir-grupo-tabla') || e.target.closest('.btn-elegir-grupo-tabla')) {
        const btn = e.target.classList.contains('btn-elegir-grupo-tabla') ? e.target : e.target.closest('.btn-elegir-grupo-tabla');
        elegirGrupoFinal(btn.dataset.id, btn.dataset.clave, btn.dataset.modalidad, btn.dataset.fechaInicio, btn.dataset.modalidadEstudio);
        avisoGrupoSeleccionado(btn.dataset.clave);
    }

    // Quitar grupo seleccionado
    if (e.target.id === 'btnQuitarGrupo') {
        const inputGrupo = form.querySelector('#inputGrupoSeleccionado');
        const badgeElegido = form.querySelector('#badgeGrupoElegidoFinal');
        const txtElegido = form.querySelector('#txtNombreGrupoElegido');
        if (inputGrupo) inputGrupo.value = '';
        if (txtElegido) txtElegido.textContent = 'Ninguno';
        if (badgeElegido) badgeElegido.style.display = 'none';
        actualizarResumenYSemaforo();
    }

    // Agregar materia pendiente
    if (e.target.id === 'btnAgregarMateriaPendiente' || e.target.closest('#btnAgregarMateriaPendiente')) {
        const tbody = form.querySelector('#tbodyMateriasPendientes');
        if (!tbody) return;
        const filaVacia = tbody.querySelector('.fila-vacia-materias');
        if (filaVacia) filaVacia.remove();

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="materiasPendientesNombre[]" class="form-control form-control-sm" placeholder="Nombre de la materia" required></td>
            <td><input type="number" name="materiasPendientesPeriodo[]" class="form-control form-control-sm" placeholder="Periodo" min="1" max="6"></td>
            <td><input type="number" step="0.1" name="materiasPendientesCalif[]" class="form-control form-control-sm" placeholder="Calificación"></td>
            <td class="text-center">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <button type="button" class="btn btn-sm btn-link text-success p-0 btn-confirmar-materia-pend" title="Confirmar materia"><i class="bi bi-check-lg" style="font-size: 1.25rem;"></i></button>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-eliminar-materia-pend" title="Eliminar"><i class="bi bi-trash"></i></button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
        actualizarResumenYSemaforo();
    }

    // Confirmar materia pendiente
    if (e.target.classList.contains('btn-confirmar-materia-pend') || e.target.closest('.btn-confirmar-materia-pend')) {
        const btn = e.target.classList.contains('btn-confirmar-materia-pend') ? e.target : e.target.closest('.btn-confirmar-materia-pend');
        const tr = btn.closest('tr');
        if (tr) {
            const inputNombre = tr.querySelector('input[name="materiasPendientesNombre[]"]');
            const inputPeriodo = tr.querySelector('input[name="materiasPendientesPeriodo[]"]');
            const inputCalif = tr.querySelector('input[name="materiasPendientesCalif[]"]');
            
            if (inputNombre) {
                const nombreVal = inputNombre.value.trim();
                const periodoVal = inputPeriodo ? inputPeriodo.value.trim() : '';
                const califVal = inputCalif ? inputCalif.value.trim() : '';
                
                if (!nombreVal) {
                    inputNombre.focus();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campo Requerido',
                        text: 'Por favor, introduce el nombre de la materia.',
                        confirmButtonColor: '#3D8494'
                    });
                    return;
                }
                
                tr.innerHTML = `
                    <td>
                        <span class="text-dark fw-semibold">${nombreVal}</span>
                        <input type="hidden" name="materiasPendientesNombre[]" value="${nombreVal}">
                    </td>
                    <td>
                        <span>${periodoVal ? (periodoVal + '°') : '—'}</span>
                        <input type="hidden" name="materiasPendientesPeriodo[]" value="${periodoVal}">
                    </td>
                    <td>
                        <span class="badge bg-secondary" style="font-size: 0.8rem; padding: 4px 8px; border-radius: 0;">${califVal || '—'}</span>
                        <input type="hidden" name="materiasPendientesCalif[]" value="${califVal}">
                    </td>
                    <td class="text-center">
                        <div class="d-flex align-items-center justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-link text-primary p-0 btn-editar-materia-pend" title="Editar"><i class="bi bi-pencil"></i></button>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-eliminar-materia-pend" title="Eliminar"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                `;
                actualizarResumenYSemaforo();
            }
        }
    }

    // Editar materia pendiente
    if (e.target.classList.contains('btn-editar-materia-pend') || e.target.closest('.btn-editar-materia-pend')) {
        const btn = e.target.classList.contains('btn-editar-materia-pend') ? e.target : e.target.closest('.btn-editar-materia-pend');
        const tr = btn.closest('tr');
        if (tr) {
            const nombreVal = tr.querySelector('input[name="materiasPendientesNombre[]"]')?.value || '';
            const periodoVal = tr.querySelector('input[name="materiasPendientesPeriodo[]"]')?.value || '';
            const califVal = tr.querySelector('input[name="materiasPendientesCalif[]"]')?.value || '';
            
            tr.innerHTML = `
                <td><input type="text" name="materiasPendientesNombre[]" class="form-control form-control-sm" placeholder="Nombre de la materia" value="${nombreVal}" required></td>
                <td><input type="number" name="materiasPendientesPeriodo[]" class="form-control form-control-sm" placeholder="Periodo" min="1" max="6" value="${periodoVal}"></td>
                <td><input type="number" step="0.1" name="materiasPendientesCalif[]" class="form-control form-control-sm" placeholder="Calificación" value="${califVal}"></td>
                <td class="text-center">
                    <div class="d-flex align-items-center justify-content-center gap-2">
                        <button type="button" class="btn btn-sm btn-link text-success p-0 btn-confirmar-materia-pend" title="Confirmar materia"><i class="bi bi-check-lg" style="font-size: 1.25rem;"></i></button>
                        <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-eliminar-materia-pend" title="Eliminar"><i class="bi bi-trash"></i></button>
                    </div>
                </td>
            `;
        }
    }

    // Eliminar fila de materia pendiente
    if (e.target.classList.contains('btn-eliminar-materia-pend') || e.target.closest('.btn-eliminar-materia-pend')) {
        const tr = e.target.closest('tr');
        if (tr) {
            tr.remove();
            const tbody = form.querySelector('#tbodyMateriasPendientes');
            if (tbody && tbody.children.length === 0) {
                tbody.innerHTML = '<tr class="fila-vacia-materias"><td colspan="4" class="text-center text-muted py-2">Sin materias pendientes registradas.</td></tr>';
            }
            actualizarResumenYSemaforo();
        }
    }
});

// Evitar que la tecla Enter envíe el formulario principal y simular confirmación de materia
document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        const form = document.getElementById('formAlumno');
        if (form && form.contains(e.target) && e.target.tagName === 'INPUT') {
            e.preventDefault();
            
            // Si están escribiendo en una fila de materias pendientes, simular clic en confirmar
            if (e.target.name && e.target.name.startsWith('materiasPendientes')) {
                const tr = e.target.closest('tr');
                const btnConfirmar = tr ? tr.querySelector('.btn-confirmar-materia-pend') : null;
                if (btnConfirmar) {
                    btnConfirmar.click();
                }
            }
            return false;
        }
    }
});

function setFormDisabled(disabled) {
    const form = document.getElementById('formAlumno');
    if (!form) return;
    Array.from(form.querySelectorAll('input, select, textarea')).forEach(el => {
        el.disabled = disabled;
    });
}

function formatDateForInput(dateStr) {
    if (!dateStr) return '';
    // La API manda las fechas como "Wed, 15 Mar 2000 00:00:00 GMT". Leerla con la
    // hora local de México la recorre un día atrás, por eso se usa UTC.
    if (/^\d{4}-\d{2}-\d{2}/.test(dateStr)) return dateStr.substring(0, 10);
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return '';
        const yyyy = d.getUTCFullYear();
        const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
        const dd = String(d.getUTCDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    } catch(e) {
        return '';
    }
}

function formatearFechaDisplay(dateStr) {
    if (!dateStr) return '—';
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
        const parts = dateStr.split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    if (/^\d{4}-\d{2}-\d{2}\s/.test(dateStr)) {
        const parts = dateStr.substring(0, 10).split('-');
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        if (dateStr.includes('GMT') || dateStr.endsWith('Z')) {
            const dd = String(d.getUTCDate()).padStart(2, '0');
            const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
            const yyyy = d.getUTCFullYear();
            return `${dd}/${mm}/${yyyy}`;
        } else {
            const dd = String(d.getDate()).padStart(2, '0');
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const yyyy = d.getFullYear();
            return `${dd}/${mm}/${yyyy}`;
        }
    } catch(e) {
        return dateStr;
    }
}

function getStatusBadge(status) {
    status = (status || 'ACTIVO').toUpperCase();
    switch (status) {
        case 'ACTIVO':
            return '<span class="badge-soft-tipo badge-tipo-activo">ACTIVO</span>';
        case 'CERTIFICADO':
            return '<span class="badge-soft-tipo badge-tipo-certificado">CERTIFICADO</span>';
        case 'INACTIVO':
            return '<span class="badge-soft-tipo badge-tipo-inactivo">INACTIVO</span>';
        case 'BAJA':
        case 'BAJA_DEFINITIVA':
            return '<span class="badge-soft-tipo badge-tipo-baja">BAJA</span>';
        case 'BAJA_TEMPORAL':
            return '<span class="badge-soft-tipo badge-tipo-baja">BAJA TEMPORAL</span>';
        case 'REINSCRIPCION':
            return '<span class="badge-soft-tipo badge-tipo-reinscripcion">REINSCRIPCIÓN</span>';
        default:
            return `<span class="badge-soft-tipo badge-tipo-inactivo">${status}</span>`;
    }
}

window.verAlumno = function(id) {
    modoAlumno = 'ver';
    idAlumnoActual = id;

    fetch('/alumnos/modalAlta?_t=' + Date.now())
        .then(res => res.text())
        .then(html => {
            document.getElementById('contenedorModal').innerHTML = html;
            setFormDisabled(true);

            fetch(`/alumnos/${id}`)
                .then(res => res.json())
                .then(resp => {
                    if (resp.success && resp.data) {
                        const al = resp.data;
                        const form = document.getElementById('formAlumno');
                        
                        const fields = [
                            'nombre', 'apPaterno', 'apMaterno', 'fechaNacimiento', 'celularAlumno',
                            'correoAlumno', 'tutor', 'parentesco', 'telefonoTutor', 'calle',
                            'colonia', 'localidad', 'municipio', 'escuelaProcedencia', 'observaciones',
                            'equivalencia', 'numeroControl', 'statusAlumno',
                            'curp', 'folioCertificado', 'fechaRecogioCertificado', 'recogioCertificado',
                            'asistePresencialBTI', 'id_centroTrabajo_presencial', 'grupoPresencialAtencion', 'id_generacion_presencial'
                        ];
                        fields.forEach(field => {
                            const input = form.querySelector(`[name="${field}"]`);
                            if (input) {
                                if (field === 'fechaNacimiento' || field === 'fechaRecogioCertificado') {
                                    input.value = formatDateForInput(al[field]);
                                } else {
                                    input.value = al[field] || '';
                                }
                            }
                        });

                                                // Procesar boleta parcial e histórico
                        let obs = al.observaciones || '';
                        let traeBoleta = 'NO';
                        let esHistorico = false;
                        if (obs.includes('[BOLETA_PARCIAL]')) {
                            traeBoleta = 'SI';
                            obs = obs.replace('[BOLETA_PARCIAL]', '').trim();
                        }
                        if (obs.includes('[REGISTRO_HISTORICO]')) {
                            esHistorico = true;
                            obs = obs.replace('[REGISTRO_HISTORICO]', '').trim();
                        }
                        const selectTraeBoleta = form.querySelector('#selectTraeBoleta');
                        if (selectTraeBoleta) selectTraeBoleta.value = traeBoleta;
                        const textareaObs = form.querySelector('[name="observaciones"]');
                        if (textareaObs) textareaObs.value = obs;

                        const chkHistorico = form.querySelector('#chkRegistroHistorico');
                        if (chkHistorico) {
                            chkHistorico.checked = esHistorico;
                            toggleRegistroHistorico(form, esHistorico);
                        }

                        if (typeof window.initModalAlumnoDinamico === 'function') {
                            window.initModalAlumnoDinamico(al);
                        }
                        
                        const modalTitle = document.querySelector('#modalAlumno .modal-title');
                        if (modalTitle) {
                            modalTitle.innerHTML = 'Detalles del Alumno';
                        }
                        const headerIcon = document.querySelector('#modalAlumno .modal-header-icon');
                        if (headerIcon) {
                            headerIcon.innerHTML = '<i class="ti ti-user"></i>';
                        }
                        const submitBtn = document.querySelector('#formAlumno button[type="submit"]');
                        if (submitBtn) {
                            submitBtn.style.display = 'none';
                        }

                        let modal = new bootstrap.Modal(document.getElementById('modalAlumno'));
                        modal.show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al cargar datos del alumno.',
                            confirmButtonColor: 'rgb(38, 104, 123)'
                        });
                    }
                });
        });
}

window.editarAlumno = function(id) {
    modoAlumno = 'editar';
    idAlumnoActual = id;

    fetch('/alumnos/modalAlta?_t=' + Date.now())
        .then(res => res.text())
        .then(html => {
            document.getElementById('contenedorModal').innerHTML = html;
            setFormDisabled(false);

            fetch(`/alumnos/${id}`)
                .then(res => res.json())
                .then(resp => {
                    if (resp.success && resp.data) {
                        const al = resp.data;
                        const form = document.getElementById('formAlumno');
                        
                        const fields = [
                            'nombre', 'apPaterno', 'apMaterno', 'fechaNacimiento', 'celularAlumno',
                            'correoAlumno', 'tutor', 'parentesco', 'telefonoTutor', 'calle',
                            'colonia', 'localidad', 'municipio', 'escuelaProcedencia', 'observaciones',
                            'equivalencia', 'numeroControl', 'statusAlumno',
                            'curp', 'folioCertificado', 'fechaRecogioCertificado', 'recogioCertificado',
                            'asistePresencialBTI', 'id_centroTrabajo_presencial', 'grupoPresencialAtencion', 'id_generacion_presencial'
                        ];
                        fields.forEach(field => {
                            const input = form.querySelector(`[name="${field}"]`);
                            if (input) {
                                if (field === 'fechaNacimiento' || field === 'fechaRecogioCertificado') {
                                    input.value = formatDateForInput(al[field]);
                                } else {
                                    input.value = al[field] || '';
                                }
                            }
                        });

                                                // Procesar boleta parcial e histórico
                        let obs = al.observaciones || '';
                        let traeBoleta = 'NO';
                        let esHistorico = false;
                        if (obs.includes('[BOLETA_PARCIAL]')) {
                            traeBoleta = 'SI';
                            obs = obs.replace('[BOLETA_PARCIAL]', '').trim();
                        }
                        if (obs.includes('[REGISTRO_HISTORICO]')) {
                            esHistorico = true;
                            obs = obs.replace('[REGISTRO_HISTORICO]', '').trim();
                        }
                        const selectTraeBoleta = form.querySelector('#selectTraeBoleta');
                        if (selectTraeBoleta) selectTraeBoleta.value = traeBoleta;
                        const textareaObs = form.querySelector('[name="observaciones"]');
                        if (textareaObs) textareaObs.value = obs;

                        const chkHistorico = form.querySelector('#chkRegistroHistorico');
                        if (chkHistorico) {
                            chkHistorico.checked = esHistorico;
                            toggleRegistroHistorico(form, esHistorico);
                        }

                        if (typeof window.initModalAlumnoDinamico === 'function') {
                            window.initModalAlumnoDinamico(al);
                        }
                        
                        // Datos del alumno para uso en Online / Moodle
                        window.alumnoEditandoActual = al;

                        // Configurar campos de Modalidad de Estudio y Moodle
                        const isOnline = (al.modalidad_estudio === 'ONLINE');
                        const selectModalidad = form.querySelector('#selectModalidadEstudioForm');
                        const selectDiaPago = form.querySelector('#selectDiaPagoForm');
                        const badgeModalidad = form.querySelector('#badgeModalidadEstado');
                        const panelDetalles = form.querySelector('#panelDetallesOnlineForm');
                        const boxDiaPago = form.querySelector('#boxDiaPagoForm');
                        const boxAccionRapida = form.querySelector('#boxAccionOnlineRapida');
                        const txtMoodleUser = form.querySelector('#txtMoodleUsernameDisplay');
                        const txtSemanaPagada = form.querySelector('#txtSemanaPagadaDisplay');
                        const txtProximoPago = form.querySelector('#txtProximoPagoDisplay');
                        const btnHeaderOnline = document.getElementById('btnModalOnlineHeader');
                        const txtBtnHeader = document.getElementById('txtBtnModalOnlineHeader');

                        if (selectModalidad) selectModalidad.value = al.modalidad_estudio || 'PRESENCIAL';
                        if (selectDiaPago) selectDiaPago.value = al.dia_pago || 'SABADO';
                        if (txtMoodleUser) txtMoodleUser.textContent = al.moodle_username || 'Sin crear';
                        if (txtSemanaPagada) txtSemanaPagada.textContent = `Semana ${al.semana_actual_pagada || 0}`;
                        if (txtProximoPago) txtProximoPago.textContent = al.fecha_proximo_pago || 'Calculando...';

                        if (badgeModalidad) {
                            badgeModalidad.textContent = isOnline ? 'ONLINE (MOODLE)' : 'PRESENCIAL';
                            badgeModalidad.style.backgroundColor = isOnline ? '#26687B' : '#EFF6F7';
                            badgeModalidad.style.color = isOnline ? '#FFFFFF' : '#26687B';
                            badgeModalidad.style.border = isOnline ? 'none' : '1px solid #BBDBE1';
                        }
                        if (boxDiaPago) boxDiaPago.style.display = isOnline ? 'block' : 'none';
                        if (boxAccionRapida) boxAccionRapida.style.display = isOnline ? 'block' : 'none';
                        if (panelDetalles) panelDetalles.style.display = (isOnline && al.moodle_username) ? 'block' : 'none';

                        // Botón en Header del Modal Alta/Editar (Desactivado: se gestiona en Control Escolar Online)
                        if (btnHeaderOnline) {
                            btnHeaderOnline.style.display = 'none';
                        }

                        const modalTitle = document.querySelector('#modalAlumno .modal-title');
                        if (modalTitle) {
                            modalTitle.innerHTML = 'Editar Alumno';
                        }
                        const headerIcon = document.querySelector('#modalAlumno .modal-header-icon');
                        if (headerIcon) {
                            headerIcon.innerHTML = '<i class="ti ti-edit"></i>';
                        }
                        const submitBtn = document.querySelector('#formAlumno button[type="submit"]');
                        if (submitBtn) {
                            submitBtn.innerHTML = '<i class="ti ti-check" style="font-size: 17px;"></i> <span>Actualizar Alumno</span>';
                        }

                        let modal = new bootstrap.Modal(document.getElementById('modalAlumno'));
                        modal.show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al cargar datos del alumno.',
                            confirmButtonColor: 'rgb(38, 104, 123)'
                        });
                    }
                });
        });
}

function cargarContextoGrupo(grupoId) {
    if (!grupoId) return;
    
    const form = document.getElementById('formAlumno');
    if (!form) return;
    
    fetch(`/grupos/${grupoId}`)
        .then(res => res.json())
        .then(resp => {
            if (resp.success && resp.data) {
                const gr = resp.data.data || resp.data;
                
                // 1. Establecer idGrupo en el input oculto
                const inputGrupo = form.querySelector('#inputGrupoSeleccionado') || form.querySelector('input[name="id_Grupo"]');
                if (inputGrupo) {
                    inputGrupo.value = grupoId;
                    inputGrupo.dataset.modalidad = gr.modalidadHorario || '';
                    inputGrupo.dataset.fechaInicio = gr.fechaInicio || '';
                }

                // Mostrar banner de grupo elegido
                const txtElegido = form.querySelector('#txtNombreGrupoElegido');
                const badgeElegido = form.querySelector('#badgeGrupoElegidoFinal');
                if (txtElegido) txtElegido.textContent = gr.clave;
                if (badgeElegido) badgeElegido.style.display = 'block';

                // 2. Seleccionar CCT
                const selectCCT = form.querySelector('#selectCCT');
                if (selectCCT && gr.id_centroTrabajo) {
                    selectCCT.value = gr.id_centroTrabajo;

                    // Mostrar sección académica
                    const seccionAcademica = form.querySelector('#seccionAcademicaDinamica');
                    const avisoCCT = form.querySelector('#avisoSeleccionarCCT');
                    const selectDia = form.querySelector('#selectDiaAsistencia');

                    if (avisoCCT) avisoCCT.style.display = 'none';
                    if (seccionAcademica) seccionAcademica.style.display = 'block';

                    // Configurar opciones de Día de asistencia según Centro de Trabajo
                    const optCCT = selectCCT.options[selectCCT.selectedIndex];
                    const ctNombre = (optCCT ? optCCT.textContent : '').toUpperCase();
                    const isBgne = ctNombre.includes('BGNE');
                    if (selectDia) {
                        if (isBgne) {
                            selectDia.innerHTML = `
                                <option value="">-- Todos los días / Seleccione --</option>
                                <option value="SABADO">Sábado</option>
                                <option value="DOMINGO">Domingo</option>
                            `;
                        } else {
                            selectDia.innerHTML = `
                                <option value="LUNES-VIERNES" selected>Lunes a Viernes (Escolarizado)</option>
                                <option value="">-- Todos los días --</option>
                            `;
                        }
                    }

                    // Cargar y auto-seleccionar Nivel
                    const selectNivel = form.querySelector('#selectNivelAcademico');
                    let p1 = Promise.resolve();
                    if (selectNivel && gr.id_nivel_academico) {
                        selectNivel.innerHTML = '<option value="">Cargando periodos...</option>';
                        p1 = fetch(`/catalogos/niveles-academicos?idCentroTrabajo=${gr.id_centroTrabajo}`)
                            .then(r => r.json())
                            .then(niveles => {
                                selectNivel.innerHTML = '<option value="">-- Seleccione Periodo --</option>';
                                if (Array.isArray(niveles)) {
                                    niveles.forEach(n => {
                                        const opt = document.createElement('option');
                                        opt.value = n.id;
                                        opt.dataset.numero = n.numero;
                                        opt.dataset.tipo = n.tipo;
                                        opt.textContent = `${n.nombre} (${n.nombrePeriodo || n.tipo})`;
                                        if (String(n.id) === String(gr.id_nivel_academico)) {
                                            opt.selected = true;
                                        }
                                        selectNivel.appendChild(opt);
                                    });
                                }
                                
                                // Regla de Equivalencia: 1er Periodo -> Oculto. 2do en adelante -> Visible
                                const accordionEquiv = form.querySelector('#accordionItemEquivalencia');
                                if (accordionEquiv) {
                                    const selectedOpt = selectNivel.options[selectNivel.selectedIndex];
                                    const numPeriodo = selectedOpt ? parseInt(selectedOpt.dataset.numero || 1) : 1;
                                    if (numPeriodo >= 2) {
                                        accordionEquiv.style.display = 'block';
                                    } else {
                                        accordionEquiv.style.display = 'none';
                                    }
                                }
                            });
                    }

                    // Cargar y auto-seleccionar Generación
                    const selectGen = form.querySelector('#selectGeneracion');
                    let p2 = Promise.resolve();
                    if (selectGen) {
                        selectGen.innerHTML = '<option value="">Cargando generaciones...</option>';
                        p2 = fetch(`/catalogos/generaciones?idCentroTrabajo=${gr.id_centroTrabajo}`)
                            .then(r => r.json())
                            .then(gens => {
                                selectGen.innerHTML = '<option value="">Pendiente de registro SEP</option>';
                                if (Array.isArray(gens)) {
                                    gens.forEach(g => {
                                        const opt = document.createElement('option');
                                        opt.value = g.id;
                                        opt.textContent = `Gen. ${g.generacion || ''} - ${g.nombreGeneracion}`;
                                        if (gr.idGeneracion && String(g.id) === String(gr.idGeneracion)) {
                                            opt.selected = true;
                                        }
                                        selectGen.appendChild(opt);
                                    });
                                }
                            });
                    }

                    Promise.all([p1, p2]).then(() => {
                        verificarEdadBGNE();
                        actualizarResumenYSemaforo();
                    });
                }
            }
        })
        .catch(err => {
            console.error('Error al cargar contexto de grupo:', err);
        });
}

function abrirModalAlumno() {
    modoAlumno = 'crear';
    idAlumnoActual = null;

    fetch('/alumnos/modalAlta?_t=' + Date.now())
        .then(res => res.text())
        .then(html => {
            document.getElementById('contenedorModal').innerHTML = html;
            setFormDisabled(false);

            if (typeof window.initModalAlumnoDinamico === 'function') {
                window.initModalAlumnoDinamico();
            }

            if (grupoId) {
                cargarContextoGrupo(grupoId);
            }

            let modal = new bootstrap.Modal(document.getElementById('modalAlumno'));
            modal.show();
        });
}

document.addEventListener("DOMContentLoaded", function() {

    let pagina = 1;
    let search = '';
    let generacion = '';

    if (grupoId) {
        const filterGen = document.getElementById('contenedorFiltroGeneracion');
        if (filterGen) filterGen.style.display = 'none';
        const searchInput = document.getElementById('buscadorAlumnos');
        if (searchInput) searchInput.style.display = 'none';
    }

    function cargarAlumnos() {
        document.getElementById('loading').style.display = 'block';

        let fetchUrl = grupoId 
            ? `/alumnos/grupo/${grupoId}`
            : `/alumnos/lista?page=${pagina}&limit=10&search=${encodeURIComponent(search)}&generacion=${generacion}`;

        if (!grupoId) {
            const cct = document.getElementById('filtroCCT') ? document.getElementById('filtroCCT').value : '';
            const status = document.getElementById('filtroStatus') ? document.getElementById('filtroStatus').value : '';
            const order = document.getElementById('filtroOrden') ? document.getElementById('filtroOrden').value : 'ASC';

            if (cct) fetchUrl += `&id_centro_trabajo=${cct}`;
            if (status) fetchUrl += `&status_alumno=${status}`;
            const modalidad = document.getElementById('filtroModalidad') ? document.getElementById('filtroModalidad').value : '';
            if (modalidad) fetchUrl += `&modalidad_estudio=${modalidad}`;
            if (order) fetchUrl += `&order=${order}`;
        }

        fetch(fetchUrl)
            .then(res => res.json())
            .then(data => {
                let alumnos = data.data || [];

                if (!grupoId && generacion) {
                    alumnos = alumnos.filter(
                        alumno => alumno.nombreGeneracionTexto == generacion
                    );
                }

                renderTabla(alumnos);
                
                if (grupoId) {
                    document.getElementById('paginacionMaterias').innerHTML = '';
                    document.getElementById('infoPaginacionMaterias').innerText =
                        `Total alumnos en grupo: ${alumnos.length}`;
                } else {
                    renderPaginacion(data);
                }
            })
            .finally(() => {
                document.getElementById('loading').style.display = 'none';
            });
    }

    // Exponer globalmente para modales y llamadas externas
    window.cargarAlumnos = cargarAlumnos;

    let timeout = null;
    if (document.getElementById('buscadorAlumnos')) {
        document.getElementById('buscadorAlumnos').addEventListener('input', (e) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                search = e.target.value;
                pagina = 1;
                cargarAlumnos();
            }, 400);
        });
    }

    if (document.getElementById('filtroBGNE')) {
        document.getElementById('filtroBGNE').addEventListener('change', (e) => {
            generacion = e.target.value;
            pagina = 1;
            cargarAlumnos();
        });
    }

    if (!grupoId) {
        if (document.getElementById('filtroCCT')) {
            document.getElementById('filtroCCT').addEventListener('change', resetAndCargarAlumnos);
        }
        if (document.getElementById('filtroStatus')) {
            document.getElementById('filtroStatus').addEventListener('change', resetAndCargarAlumnos);
        }
        if (document.getElementById('filtroModalidad')) {
            document.getElementById('filtroModalidad').addEventListener('change', resetAndCargarAlumnos);
        }
        if (document.getElementById('filtroOrden')) {
            document.getElementById('filtroOrden').addEventListener('change', resetAndCargarAlumnos);
        }
    }

    function resetAndCargarAlumnos() {
        pagina = 1;
        cargarAlumnos();
    }

    function renderTabla(alumnos) {
        window.alumnosListaActual = alumnos || [];
        if (!alumnos.length) {
            document.getElementById('tablaAlumnos').innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-5 text-muted" style="font-size: 0.875rem;">
                    <i class="ti ti-users-minus" style="font-size: 2rem; display: block; margin-bottom: 8px; color: #94A3B8;"></i>
                    No se encontraron alumnos
                </td>
            </tr>
        `;
            return;
        }

        let html = '';
        alumnos.forEach(alumno => {
            const fullName = `${alumno.nombre} ${alumno.apPaterno} ${alumno.apMaterno || ''}`.trim();
            
            const isOnline = alumno.modalidad_estudio === 'ONLINE';
            const modalidadBadge = isOnline 
                ? `<div style="display: flex; align-items: center; gap: 6px; margin-top: 4px; font-size: 0.75rem; color: #64748B;">
                     <span class="badge-modalidad" title="Cobro cada ${alumno.dia_pago || 'SÁBADO'}">ONLINE, ${alumno.dia_pago || 'SÁBADO'}</span>

                     <span class="meta-semestre" title="Semanas pagadas del mes"><i class="ti ti-calendar-stats" aria-hidden="true"></i>Sem. ${alumno.semana_actual_pagada || 0}/4</span>
                   </div>`
                : `<div style="display: flex; align-items: center; gap: 6px; margin-top: 4px; font-size: 0.75rem; color: #64748B;">
                     <span class="badge-modalidad">PRESENCIAL</span>
                   </div>`;

            const groupBadge = alumno.nombreGrupoTexto 
                ? `<span style="font-family: 'JetBrains Mono', monospace; font-weight: 600; font-size: 0.8125rem; color: #0F172A;">${alumno.nombreGrupoTexto}</span>` 
                : '<span style="color: #94A3B8; font-size: 0.8125rem;">Sin grupo</span>';

            const genText = (alumno.nombreGeneracionTexto && alumno.nombreGeneracionTexto !== 'N/A')
                ? `<span style="color: #334155; font-size: 0.8125rem;">Generación ${alumno.nombreGeneracionTexto}</span>`
                : `<span style="color: #94A3B8; font-size: 0.8125rem;">Generación N/A</span>`;

            html += `
        <tr>
            <td>
                <span style="font-family: 'JetBrains Mono', monospace; font-size: 0.8125rem; color: #64748B; font-weight: 500;">
                    ${alumno.idAlumno}
                </span>
            </td>
            <td>
                <span style="font-weight: 500; color: #0F172A; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.01em;">
                    ${fullName}
                </span>
            </td>
            <td>
                <div>${groupBadge}</div>
                ${modalidadBadge}
            </td>
            <td>${genText}</td>
            <td>${getStatusBadge(alumno.statusAlumno)}</td>
            <td class="text-center">
                ${(canConsultAlumno || canEditAlumno || canDeleteAlumno) ? `
                <button type="button" class="btn-ghost-action btn-acciones-alumno" data-id="${alumno.idAlumno}" data-nombre="${escAttrAlumno(fullName)}"
                    aria-haspopup="menu" aria-expanded="false" aria-label="Acciones de ${escAttrAlumno(fullName)}" title="Acciones">
                    <i class="ti ti-dots-vertical" style="font-size: 18px;"></i>
                </button>` : ''}
            </td>
        </tr>
        `;
        });

        document.getElementById('tablaAlumnos').innerHTML = html;
    }

    // ==========================================================
    // MENÚ DE ACCIONES (3 puntos) — un solo menú en <body>, reposicionado por fila
    // ==========================================================
    window.escAttrAlumno = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    let accionesTrigger = null;

    function abrirMenuAcciones(trigger) {
        const menu = document.getElementById('accionesMenu');
        const id = Number(trigger.dataset.id);
        const items = [];
        if (canEditAlumno)    items.push(`<button type="button" role="menuitem" class="acciones-menu__item" data-accion="editar"><i class="ti ti-edit"></i> Editar</button>`);
        if (canConsultAlumno) items.push(
            `<button type="button" role="menuitem" class="acciones-menu__item" data-accion="ver"><i class="ti ti-eye"></i> Ver detalles</button>`,
            `<button type="button" role="menuitem" class="acciones-menu__item" data-accion="kardex"><i class="ti ti-school"></i> Kárdex</button>`,
            `<button type="button" role="menuitem" class="acciones-menu__item" data-accion="historial"><i class="ti ti-history"></i> Histórico</button>`);
        if (canDeleteAlumno) {
            if (items.length) items.push('<div class="acciones-menu__divider" role="separator"></div>');
            // Conserva .btnEliminar + data-id: lo atiende el listener de eliminación existente
            items.push(`<button type="button" role="menuitem" class="acciones-menu__item acciones-menu__item--danger btnEliminar" data-id="${id}"><i class="ti ti-trash"></i> Eliminar</button>`);
        }
        menu.innerHTML = items.join('');
        menu.dataset.id = id;
        menu.dataset.nombre = trigger.dataset.nombre || '';

        // Posición: bajo el botón, alineado a su derecha; si no cabe abajo, se abre hacia arriba
        menu.hidden = false;
        const r = trigger.getBoundingClientRect();
        const m = menu.getBoundingClientRect();
        const abajo = r.bottom + 4 + m.height <= window.innerHeight - 8;
        menu.style.top = `${abajo ? r.bottom + 4 : Math.max(8, r.top - 4 - m.height)}px`;
        menu.style.left = `${Math.max(8, Math.min(r.right - m.width, window.innerWidth - m.width - 8))}px`;
        requestAnimationFrame(() => menu.classList.add('is-open'));

        accionesTrigger = trigger;
        trigger.setAttribute('aria-expanded', 'true');
        menu.querySelector('.acciones-menu__item')?.focus();
    }

    function cerrarMenuAcciones(devolverFoco = false) {
        const menu = document.getElementById('accionesMenu');
        if (!menu || menu.hidden) return;
        menu.classList.remove('is-open');
        menu.hidden = true;
        if (accionesTrigger) {
            accionesTrigger.setAttribute('aria-expanded', 'false');
            if (devolverFoco) accionesTrigger.focus();
        }
        accionesTrigger = null;
    }

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.btn-acciones-alumno');
        if (trigger) {
            const yaAbierto = accionesTrigger === trigger;
            cerrarMenuAcciones();
            if (!yaAbierto) abrirMenuAcciones(trigger);
            return;
        }

        const item = e.target.closest('#accionesMenu .acciones-menu__item');
        if (item) {
            const menu = document.getElementById('accionesMenu');
            const id = Number(menu.dataset.id);
            const nombre = menu.dataset.nombre;
            cerrarMenuAcciones();
            switch (item.dataset.accion) {
                case 'editar':    editarAlumno(id); break;
                case 'ver':       verAlumno(id); break;
                case 'kardex':    abrirKardexAlumno(id); break;
                case 'historial': abrirHistorialAlumno(id, nombre); break;
                // Eliminar: lo maneja el listener de .btnEliminar (el clic sigue propagándose)
            }
            return;
        }

        if (!e.target.closest('#accionesMenu')) cerrarMenuAcciones();
    });

    document.addEventListener('keydown', (e) => {
        const menu = document.getElementById('accionesMenu');
        if (e.key === 'Escape') {
            if (menu && !menu.hidden) return cerrarMenuAcciones(true);
            if (!document.getElementById('historialDrawer')?.hidden) return cerrarHistorialAlumno();
        }
        if (menu && !menu.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            const items = [...menu.querySelectorAll('.acciones-menu__item')];
            const i = items.indexOf(document.activeElement);
            const sig = e.key === 'ArrowDown' ? (i + 1) % items.length : (i <= 0 ? items.length - 1 : i - 1);
            items[sig]?.focus();
        }
    });
    // El menú es fixed: al desplazar o redimensionar se cierra para no quedar desfasado
    window.addEventListener('scroll', () => cerrarMenuAcciones(), true);
    window.addEventListener('resize', () => cerrarMenuAcciones());

    // ==========================================================
    // DRAWER: LÍNEA DEL TIEMPO DEL ALUMNO
    // ==========================================================
    const TIPOS_HISTORIAL = {
        ALTA:      { clase: 'timeline__item--alta' },    // verde
        GRUPO:     { clase: 'timeline__item--cambio' },  // naranja
        ESTATUS:   { clase: 'timeline__item--cambio' },
        MODALIDAD: { clase: 'timeline__item--cambio' },
        PERFIL:    { clase: '' },                         // azul
    };
    let historialFocoPrevio = null;
    let historialReq = 0;
    let historialCierreTimer = null;

    const fmtDia = (d, conAnio) => d.toLocaleDateString('es-MX', conAnio
        ? { day: 'numeric', month: 'long', year: 'numeric' } : { weekday: 'long', day: 'numeric', month: 'long' });
    const fmtHora = (d) => d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', hour12: false });
    const claveDia = (d) => `${d.getFullYear()}-${d.getMonth()}-${d.getDate()}`;

    /** "Hoy", "Ayer", "Hace 5 días · lunes 22 de diciembre" o la fecha completa si es de hace más de un mes. */
    function etiquetaDiaHistorial(d) {
        const hoy = new Date(); hoy.setHours(0, 0, 0, 0);
        const dia = new Date(d); dia.setHours(0, 0, 0, 0);
        const dias = Math.round((hoy - dia) / 86400000);
        const texto = fmtDia(d, d.getFullYear() !== hoy.getFullYear() || dias > 31);
        if (dias <= 0) return { titulo: 'Hoy', sub: texto };
        if (dias === 1) return { titulo: 'Ayer', sub: texto };
        if (dias <= 31) return { titulo: `Hace ${dias} días`, sub: texto };
        const meses = Math.round(dias / 30.4);
        return { titulo: texto.charAt(0).toUpperCase() + texto.slice(1), sub: meses < 12 ? `hace ${meses} ${meses === 1 ? 'mes' : 'meses'}` : 'hace más de un año' };
    }

    /** Valores guardados como "Wed, 18 Oct 2006 00:00:00 GMT" o "2006-10-18" → "18 oct 2006". */
    function valorHistorial(v) {
        const s = String(v ?? '').trim();
        if (/^[A-Za-z]{3}, \d{1,2} [A-Za-z]{3} \d{4} \d{2}:\d{2}:\d{2} GMT$/.test(s) || /^\d{4}-\d{2}-\d{2}([ T]00:00(:00)?)?$/.test(s)) {
            const d = new Date(/^\d{4}-\d{2}-\d{2}/.test(s) ? s.slice(0, 10) + 'T00:00:00Z' : s);
            if (!isNaN(d)) return d.toLocaleDateString('es-MX', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }).replace('.', '');
        }
        return s || '—';
    }

    const listaCampos = (nombres) => nombres.length <= 1 ? (nombres[0] || '')
        : `${nombres.slice(0, -1).join(', ')} y ${nombres[nombres.length - 1]}`;

    function cambioHistorialHtml(c, conCampo) {
        const esc = escAttrAlumno;
        return `
            <div class="timeline__cambio">
                ${conCampo ? `<span class="timeline__campo">${esc(c.campo)}</span>` : ''}
                <span class="timeline__valores">
                    <span class="timeline__antes">${esc(valorHistorial(c.antes))}</span>
                    <i class="ti ti-arrow-right timeline__flecha" aria-label="cambió a"></i>
                    <span class="timeline__despues">${esc(valorHistorial(c.despues))}</span>
                </span>
            </div>`;
    }

    function renderEventoHistorial(ev, esPrimero) {
        const esc = escAttrAlumno;
        const tipo = TIPOS_HISTORIAL[ev.tipo] || TIPOS_HISTORIAL.PERFIL;
        const cambios = Array.isArray(ev.cambios) ? ev.cambios : [];
        const d = new Date(ev.fecha);
        const hora = isNaN(d) ? '' : fmtHora(d);

        // Qué pasó, en una línea. Con un solo cambio se ve directo; con varios, se nombran y el detalle se abre a mano.
        let resumen = '';
        if (cambios.length === 1) {
            const c = cambios[0];
            resumen = `<div class="timeline__resumen">${ev.tipo === 'PERFIL' ? `<strong>${esc(c.campo)}:</strong> ` : ''}
                <span class="timeline__antes">${esc(valorHistorial(c.antes))}</span>
                <i class="ti ti-arrow-right timeline__flecha" aria-label="cambió a"></i>
                <span class="timeline__despues">${esc(valorHistorial(c.despues))}</span></div>`;
        } else if (cambios.length > 1) {
            const nombres = cambios.map(c => c.campo);
            const visibles = nombres.length > 4 ? [...nombres.slice(0, 3), `${nombres.length - 3} más`] : nombres;
            resumen = `<div class="timeline__resumen">Cambió ${esc(listaCampos(visibles))}.</div>
                <details class="timeline__desglose">
                    <summary>Ver antes y después (${cambios.length})</summary>
                    <div class="timeline__detalle">${cambios.map(c => cambioHistorialHtml(c, true)).join('')}</div>
                </details>`;
        }

        return `
            <li class="timeline__item ${tipo.clase}">
                <span class="timeline__dot" aria-hidden="true"></span>
                <p class="timeline__titulo">${esc(ev.titulo)}${esPrimero ? ' <span class="timeline__reciente">Último cambio</span>' : ''}</p>
                ${resumen}
                <div class="timeline__autor">
                    <time datetime="${esc(ev.fecha)}">${esc(hora)}</time>
                    <span aria-hidden="true">·</span>
                    <span>${esc(ev.usuario || 'Usuario no registrado')}</span>
                </div>
            </li>`;
    }

    /** Eventos (más recientes primero) agrupados por día, con encabezado "Hoy / Ayer / Hace N días". */
    function renderHistorial(eventos) {
        let html = '', diaActual = null, abierto = false;
        eventos.forEach((ev, i) => {
            const d = new Date(ev.fecha);
            const clave = isNaN(d) ? 'sin-fecha' : claveDia(d);
            if (clave !== diaActual) {
                if (abierto) html += '</ol></section>';
                const et = isNaN(d) ? { titulo: 'Sin fecha', sub: '' } : etiquetaDiaHistorial(d);
                html += `<section class="historial-dia"><h3 class="historial-dia__titulo">${escAttrAlumno(et.titulo)}
                    ${et.sub ? `<span class="historial-dia__sub">${escAttrAlumno(et.sub)}</span>` : ''}</h3><ol class="timeline">`;
                diaActual = clave; abierto = true;
            }
            html += renderEventoHistorial(ev, i === 0);
        });
        return html + (abierto ? '</ol></section>' : '');
    }

    window.abrirHistorialAlumno = function(idAlumno, nombre) {
        const drawer = document.getElementById('historialDrawer');
        const backdrop = document.getElementById('historialBackdrop');
        const body = document.getElementById('historialBody');

        clearTimeout(historialCierreTimer); // reabrir durante la animación de cierre
        historialFocoPrevio = document.activeElement;
        document.getElementById('historialSubtitulo').textContent = nombre || `Alumno #${idAlumno}`;
        body.innerHTML = `<div class="historial-estado"><div class="spinner-border spinner-border-sm" style="color: #26687B;"></div><p style="margin: 8px 0 0;">Cargando historial…</p></div>`;

        drawer.hidden = false;
        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => { drawer.classList.add('is-open'); backdrop.classList.add('is-open'); });
        drawer.querySelector('button')?.focus();

        const req = ++historialReq;
        fetch(`/alumnos/${encodeURIComponent(idAlumno)}/historial`, { headers: { Accept: 'application/json' } })
            .then(r => r.json())
            .then(resp => {
                if (req !== historialReq) return;
                if (!resp?.success) throw new Error(resp?.message);
                const eventos = resp.data || [];
                body.innerHTML = eventos.length
                    ? renderHistorial(eventos)
                    : `<div class="historial-estado"><i class="ti ti-history"></i>Aún no hay cambios registrados para este alumno.</div>`;
            })
            .catch(() => {
                if (req !== historialReq) return;
                body.innerHTML = `<div class="historial-estado"><i class="ti ti-alert-circle" style="color: #F87171;"></i>No se pudo cargar el historial.
                    <div style="margin-top: 10px;"><button type="button" class="btn btn-sm btn-light border" onclick="abrirHistorialAlumno(${Number(idAlumno)}, ${escAttrAlumno(JSON.stringify(nombre || ''))})">Reintentar</button></div></div>`;
            });
    };

    window.cerrarHistorialAlumno = function() {
        const drawer = document.getElementById('historialDrawer');
        const backdrop = document.getElementById('historialBackdrop');
        if (!drawer || drawer.hidden) return;
        historialReq++;
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
        historialCierreTimer = setTimeout(() => { drawer.hidden = true; backdrop.hidden = true; }, 250);
        historialFocoPrevio?.focus?.();
    };

    document.addEventListener('click', async function(e) {
        const boton = e.target.closest('.btnEliminar');
        if (!boton) return;
        const id = boton.dataset.id;

        const confirmResult = await Swal.fire({
            title: '¿Deseas eliminar este alumno?',
            text: 'Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#cbd5e1',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        });

        if (!confirmResult.isConfirmed) return;

        fetch(`/alumnos/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Eliminado',
                        text: data.message,
                        confirmButtonColor: 'rgb(38, 104, 123)'
                    });
                    cargarAlumnos();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Error al eliminar',
                        confirmButtonColor: 'rgb(38, 104, 123)'
                    });
                }
            })
            .catch(() => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al eliminar alumno',
                    confirmButtonColor: 'rgb(38, 104, 123)'
                });
            });
    });

    function renderPaginacion(data) {
        let html = '';
        html += `
        <button type="button" class="btn btn-sm btn-regresar me-2" style="height: 32px; padding: 0 10px; font-size: 0.8125rem;"
            ${data.page === 1 ? 'disabled' : ''}
            onclick="cambiarPagina(${data.page - 1})">
            <i class="ti ti-chevron-left" style="font-size: 15px;"></i> Anterior
        </button>
    `;

        html += `
        <span class="mx-2 text-secondary" style="font-size: 0.8125rem; font-weight: 500;">
            Página <strong style="color: #0F172A;">${data.page}</strong> de <strong style="color: #0F172A;">${data.total_pages}</strong>
        </span>
    `;

        html += `
        <button type="button" class="btn btn-sm btn-regresar ms-2" style="height: 32px; padding: 0 10px; font-size: 0.8125rem;"
            ${data.page === data.total_pages ? 'disabled' : ''}
            onclick="cambiarPagina(${data.page + 1})">
            Siguiente <i class="ti ti-chevron-right" style="font-size: 15px;"></i>
        </button>
    `;

        document.getElementById('paginacionMaterias').innerHTML = html;
        document.getElementById('infoPaginacionMaterias').innerText =
            `Total de alumnos: ${data.total}`;
    }

    window.cambiarPagina = function(p) {
        pagina = p;
        cargarAlumnos();
    }

    // INIT
    cargarAlumnos();

    // Datos del alumno: siempre en mayúsculas (el correo no). La API aplica la misma regla.
    const CAMPOS_MAYUSCULAS_ALUMNO = ['nombre', 'apPaterno', 'apMaterno', 'curp', 'numeroControl', 'tutor', 'parentesco',
        'calle', 'colonia', 'localidad', 'municipio', 'escuelaProcedencia', 'folioCertificado', 'observaciones'];
    const SELECTOR_MAYUSCULAS_ALUMNO = CAMPOS_MAYUSCULAS_ALUMNO.map(n => `[name="${n}"]`).join(',');

    document.addEventListener('input', function(e) {
        const el = e.target;
        if (!el.closest || !el.closest('#formAlumno')) return;
        // Fecha escrita a mano: se revisa al momento (no hasta guardar)
        if (el.name === 'fechaNacimiento') { verificarEdadBGNE(); return; }
        if (!el.matches(SELECTOR_MAYUSCULAS_ALUMNO)) return;
        const mayus = el.value.toUpperCase();
        if (mayus !== el.value) {
            const ini = el.selectionStart, fin = el.selectionEnd;
            el.value = mayus;
            try { el.setSelectionRange(ini, fin); } catch (_) {}
        }
        if (el.name === 'curp') procesarCurpAlumno(el.closest('#formAlumno'));
    });

    // CURP: 4 letras, AAMMDD, sexo (H, M o X), estado, 3 consonantes, homoclave y dígito. La API usa la misma regla.
    const RX_CURP_ALUMNO = /^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/;

    // Fecha de nacimiento que trae la CURP ('AAAA-MM-DD'), o null. Carácter 17: dígito = 1900, letra = 2000.
    function fechaDesdeCurpAlumno(curp) {
        curp = String(curp || '').trim().toUpperCase();
        if (!RX_CURP_ALUMNO.test(curp)) return null;
        const anio = (/[A-Z]/.test(curp[16]) ? 2000 : 1900) + parseInt(curp.slice(4, 6), 10);
        const mes = parseInt(curp.slice(6, 8), 10), dia = parseInt(curp.slice(8, 10), 10);
        const d = new Date(anio, mes - 1, dia);
        if (d.getFullYear() !== anio || d.getMonth() !== mes - 1 || d.getDate() !== dia) return null; // p. ej. 31 de febrero
        return isoFechaAlumno(d);
    }

    // Con la CURP completa y válida se llena la fecha de nacimiento (y con ella la edad)
    function procesarCurpAlumno(form) {
        if (!form) return;
        const inCurp = form.querySelector('[name="curp"]');
        const inNac = form.querySelector('[name="fechaNacimiento"]');
        const ayuda = form.querySelector('#txtCurpAyuda');
        const curp = (inCurp.value || '').trim();
        const pinta = (cls, txt) => { if (ayuda) { ayuda.className = `d-block mt-1 ${cls}`; ayuda.textContent = txt; } };
        inCurp.classList.remove('is-invalid');
        if (!curp) return pinta('', '');
        if (curp.length < 18) return pinta('text-muted', `${curp.length}/18 caracteres`);
        const fecha = fechaDesdeCurpAlumno(curp);
        if (!fecha) {
            inCurp.classList.add('is-invalid');
            return pinta('text-danger', 'CURP no válida. Revisa los 18 caracteres.');
        }
        const errNac = mensajeFechaNacimiento(fecha);
        if (errNac) {
            inCurp.classList.add('is-invalid');
            return pinta('text-danger', `La fecha de la CURP (${dmyFechaAlumno(fecha)}) no es válida: ${errNac}`);
        }
        if (inNac && inNac.value !== fecha) {
            inNac.value = fecha;
            inNac.dispatchEvent(new Event('change', { bubbles: true }));
        }
        pinta('text-success', `Fecha de nacimiento tomada de la CURP: ${dmyFechaAlumno(fecha)}`);
    }

    // Mensaje de error de la fecha de nacimiento, o null si es válida
    function mensajeFechaNacimiento(valor) {
        const r = rangoFechasAlumno().fechaNacimiento;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(valor || '')) return 'La fecha de nacimiento no es una fecha válida.';
        if (valor > r.max) return r.despues;
        if (valor < r.min) return r.antes.replace('{min}', dmyFechaAlumno(r.min));
        return null;
    }
    window.mensajeFechaNacimiento = mensajeFechaNacimiento; // la usa verificarEdadBGNE (fuera de este bloque)

    // Al guardar: la CURP, si viene, debe ser válida y coincidir con la fecha de nacimiento
    function errorCurpAlumno(form) {
        const inCurp = form.querySelector('[name="curp"]');
        const inNac = form.querySelector('[name="fechaNacimiento"]');
        const curp = inCurp ? inCurp.value.trim() : '';
        if (!curp) return null;
        const fecha = fechaDesdeCurpAlumno(curp);
        if (!fecha) return { el: inCurp, msg: 'La CURP no es válida. Revisa que tenga 18 caracteres y el formato oficial.' };
        if (inNac && inNac.value && inNac.value !== fecha) {
            return { el: inNac, msg: `La fecha de nacimiento no coincide con la CURP (${dmyFechaAlumno(fecha)}). Corrige la CURP o la fecha.` };
        }
        return null;
    }

    // Fechas válidas: nacimiento entre hace 100 años y hoy; las de certificado/documentos entre 1950 y dentro de 2 años
    const isoFechaAlumno = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const dmyFechaAlumno = s => s.split('-').reverse().join('/');
    function rangoFechasAlumno() {
        const hoy = new Date();
        return {
            fechaNacimiento: { min: isoFechaAlumno(new Date(hoy.getFullYear() - 100, hoy.getMonth(), hoy.getDate())), max: isoFechaAlumno(hoy),
                               nombre: 'La fecha de nacimiento', extra: '',
                               despues: 'La fecha de nacimiento no puede ser posterior a hoy.',
                               antes: 'La fecha de nacimiento no puede ser anterior al {min} (máximo 100 años).' },
            fechaRecogioCertificado: { min: '1950-01-01', max: `${hoy.getFullYear() + 2}-12-31`, nombre: 'La fecha de entrega del certificado', extra: '' },
            fechaEntregaCertificado: { min: '1950-01-01', max: `${hoy.getFullYear() + 2}-12-31`, nombre: 'La fecha de entrega de documentos', extra: '' },
        };
    }
    function aplicarRangoFechasAlumno(form) {
        Object.entries(rangoFechasAlumno()).forEach(([name, r]) => {
            const el = form && form.querySelector(`input[name="${name}"]`);
            if (el) { el.min = r.min; el.max = r.max; }
        });
    }
    // Devuelve el mensaje del primer error de fecha, o null si todas están bien
    function errorFechasAlumno(form) {
        for (const [name, r] of Object.entries(rangoFechasAlumno())) {
            const el = form.querySelector(`input[name="${name}"]`);
            if (!el || el.disabled) continue;
            // El navegador deja value vacío si lo escrito no es una fecha completa
            if (!el.value && el.validity && el.validity.badInput) return { el, msg: `${r.nombre} no es una fecha válida.` };
            if (!el.value) continue;
            if (!/^\d{4}-\d{2}-\d{2}$/.test(el.value)) return { el, msg: `${r.nombre} no es una fecha válida.` };
            if (el.value > r.max && r.despues) return { el, msg: r.despues };
            if (el.value < r.min && r.antes) return { el, msg: r.antes.replace('{min}', dmyFechaAlumno(r.min)) };
            if (el.value < r.min || el.value > r.max) {
                return { el, msg: `${r.nombre} debe estar entre el ${dmyFechaAlumno(r.min)} y el ${dmyFechaAlumno(r.max)}${r.extra}.` };
            }
        }
        return null;
    }
    // El modal se carga por fetch: los límites se ponen al entrar a una fecha, para que el calendario ya los respete
    document.addEventListener('focusin', function(e) {
        if (e.target.type === 'date' && e.target.closest && e.target.closest('#formAlumno')) {
            aplicarRangoFechasAlumno(e.target.closest('#formAlumno'));
        }
    });

    document.addEventListener('submit', function(e) {
        if (e.target.id !== 'formAlumno') return;
        e.preventDefault();

        // Mayúsculas también en lo que se cargó al editar (no pasa por el evento input)
        e.target.querySelectorAll(SELECTOR_MAYUSCULAS_ALUMNO).forEach(el => {
            if (typeof el.value === 'string') el.value = el.value.toUpperCase();
        });

        aplicarRangoFechasAlumno(e.target);
        const errFecha = errorCurpAlumno(e.target) || errorFechasAlumno(e.target);
        if (errFecha) {
            const collapseFecha = errFecha.el.closest('.accordion-collapse');
            if (collapseFecha && !collapseFecha.classList.contains('show')) {
                const btnFecha = document.querySelector(`[data-bs-target="#${collapseFecha.id}"]`);
                if (btnFecha) btnFecha.click();
            }
            Swal.fire({ icon: 'warning', title: errFecha.el.name === 'curp' ? 'CURP no válida' : 'Fecha no válida', text: errFecha.msg, confirmButtonColor: 'rgb(38, 104, 123)' })
                .then(() => errFecha.el.focus());
            return;
        }

        // VALIDACIÓN FRONTEND: Verificar campos requeridos nativos de HTML5
        if (!e.target.checkValidity()) {
            e.stopPropagation();
            e.target.classList.add('was-validated');

            // Encontrar el primer control inválido para enfocarlo
            const primerInvalido = e.target.querySelector(':invalid');
            if (primerInvalido) {
                // Si el control está dentro de un panel colapsado del acordeón, expandirlo
                const collapseParent = primerInvalido.closest('.accordion-collapse');
                if (collapseParent && !collapseParent.classList.contains('show')) {
                    const toggleBtn = document.querySelector(`[data-bs-target="#${collapseParent.id}"]`);
                    if (toggleBtn) {
                        toggleBtn.click();
                    }
                }
                setTimeout(() => {
                    primerInvalido.focus();
                }, 200);
            }

            Swal.fire({
                icon: 'warning',
                title: 'Campos requeridos faltantes',
                text: 'Por favor complete todos los campos obligatorios marcados con asterisco (*).',
                confirmButtonColor: 'rgb(38, 104, 123)'
            });
            return;
        }

        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData.entries());

        // Procesar flag de boleta parcial e histórico en observaciones
        let obsValue = data.observaciones || '';
        const chkHistorico = e.target.querySelector('#chkRegistroHistorico');
        if (chkHistorico && chkHistorico.checked) {
            obsValue = `[REGISTRO_HISTORICO] ${obsValue}`.trim();
        }
        if (data.traeBoleta === 'SI') {
            obsValue = `[BOLETA_PARCIAL] ${obsValue}`.trim();
        }

        // Recoger cursos seleccionados
        const cursos = [];
        e.target.querySelectorAll('input[name="cursos[]"]:checked').forEach(cb => {
            cursos.push(parseInt(cb.value));
        });

        // Construir payload estructurado
        const payload = {
            ...data,
            alumno: {
                nombre: data.nombre || null,
                apPaterno: data.apPaterno || null,
                apMaterno: data.apMaterno || null,
                fechaNacimiento: data.fechaNacimiento || null,
                celularAlumno: data.celularAlumno || null,
                correoAlumno: data.correoAlumno || null,
                tutor: data.tutor || null,
                parentesco: data.parentesco || null,
                telefonoTutor: data.telefonoTutor || null,
                calle: data.calle || null,
                colonia: data.colonia || null,
                localidad: data.localidad || null,
                municipio: data.municipio || null,
                escuelaProcedencia: data.escuelaProcedencia || null,
                observaciones: obsValue || null,
                numeroControl: data.numeroControl || null,
                statusAlumno: data.statusAlumno || 'ACTIVO',
                curp: data.curp || null,
                folioCertificado: data.folioCertificado || null,
                fechaRecogioCertificado: data.fechaRecogioCertificado || null,
                recogioCertificado: data.recogioCertificado || 'NO'
            },
            academico: {
                idCentroTrabajo: data.id_centroTrabajo ? parseInt(data.id_centroTrabajo) : null,
                idNivelAcademico: data.id_nivel_academico ? parseInt(data.id_nivel_academico) : null,
                idGeneracion: data.id_Generacion ? parseInt(data.id_Generacion) : null,
                idGrupo: data.id_Grupo ? parseInt(data.id_Grupo) : null
            },
            equivalencia: {
                requiereEquivalencia: data.equivalencia === 'SI',
                cuentaConCertificadoIncompleto: data.certificadoIncompleto === 'SI',
                fechaEntrega: data.fechaEntregaCertificado || data.fechaEntregaDocumentos || null,
                estadoPago: data.estadoPagoEquivalencia || 'PENDIENTE'
            },
            cursos: cursos,
            materiasPendientes: []
        };

        const documentos = leerDocumentosAlumno();
        if (documentos) payload.documentos = documentos;

        // Recoger materias pendientes si existen
        const nombresMat = e.target.querySelectorAll('input[name="materiasPendientesNombre[]"]');
        const periodosMat = e.target.querySelectorAll('input[name="materiasPendientesPeriodo[]"]');
        const califsMat = e.target.querySelectorAll('input[name="materiasPendientesCalif[]"]');
        nombresMat.forEach((inputNom, idx) => {
            if (inputNom.value && inputNom.value.trim()) {
                payload.materiasPendientes.push({
                    materia: inputNom.value.trim(),
                    periodo: periodosMat[idx]?.value || null,
                    calificacion: califsMat[idx]?.value || null
                });
            }
        });

        const url = modoAlumno === 'editar' ? `/alumnos/${idAlumnoActual}` : '/alumnos';
        const method = modoAlumno === 'editar' ? 'PUT' : 'POST';

        fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: data.data?.advertencia ? 'warning' : 'success',
                        title: data.data?.advertencia ? 'Guardado con aviso' : 'Completado',
                        text: data.message,
                        confirmButtonColor: 'rgb(38, 104, 123)'
                    });

                    bootstrap.Modal.getInstance(document.getElementById('modalAlumno')).hide();
                    cargarAlumnos();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Error al guardar',
                        confirmButtonColor: 'rgb(38, 104, 123)'
                    });
                }
            })
            .catch(error => {
                console.error(error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al guardar alumno',
                    confirmButtonColor: 'rgb(38, 104, 123)'
                });
            });
    });

});

let idAlumnoKardexActual = null;
let datosKardexAlumno = null;

// Contexto para el kárdex compartido (partials/kardex_acciones_script): imprimir y guardar
window.kardexContexto = {
    get idAlumno() { return idAlumnoKardexActual; },
    get datos() { return datosKardexAlumno; },
    cct: null,
    alGuardar(idAlumno) {
        fetch(`/alumnos/${idAlumno}/kardex`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(r => r.json())
            .then(resp => {
                if (resp && resp.success && resp.data) {
                    datosKardexAlumno = resp.data;
                    mostrarKardexConDatos(resp.data, false);
                }
            })
            .catch(err => console.error('Error al recargar kárdex:', err));
    },
};

window.abrirKardexAlumno = function(idAlumno) {
    idAlumnoKardexActual = idAlumno;
    
    // Primero, mostramos un loading rápido para consultar la información general del alumno y su CCT
    Swal.fire({
        title: 'Cargando información...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch(`/alumnos/${idAlumno}/kardex`)
        .then(r => r.json())
        .then(resp => {
            Swal.close();
            if (!resp.success || !resp.data) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo cargar la información del alumno.'
                });
                return;
            }

            const data = resp.data;
            datosKardexAlumno = data;
            const al = data.alumno;
            const isBti = (al.id_centroTrabajo === 2 || al.claveCentroTrabajo === '21PCT0073R' || (al.nombreCentroTrabajo && al.nombreCentroTrabajo.toUpperCase().includes('BTI')));

            if (isBti) {
                // Preguntar si quiere Kárdex o Boleta
                Swal.fire({
                    title: 'Seleccione Tipo de Documento',
                    text: '¿Desea consultar el Kárdex general o imprimir una Boleta de calificaciones de un semestre específico?',
                    icon: 'question',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonColor: 'rgb(38, 104, 123)',
                    denyButtonColor: '#0ea5e9',
                    cancelButtonColor: '#cbd5e1',
                    confirmButtonText: 'Kárdex General',
                    denyButtonText: 'Boleta de Semestre',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Cargar Kárdex normal
                        mostrarKardexConDatos(data);
                    } else if (result.isDenied) {
                        // Preguntar qué semestre (1 al 6)
                                                Swal.fire({
                            title: 'Generar Boleta de Semestre',
                            html: `
                                <div class="mb-3 text-start">
                                    <label class="form-label fw-bold small text-slate-700">Seleccione el Semestre:</label>
                                    <select id="swalBoletaSemestreSelect" class="form-select">
                                        <option value="7">1° Semestre</option>
                                        <option value="8">2° Semestre</option>
                                        <option value="9" selected>3° Semestre</option>
                                        <option value="10">4° Semestre</option>
                                        <option value="11">5° Semestre</option>
                                        <option value="12">6° Semestre</option>
                                    </select>
                                </div>
                                <div class="mb-3 text-start">
                                    <label class="form-label fw-bold small text-slate-700">Boleta:</label>
                                    <select id="swalBoletaParcialSelect" class="form-select">
                                        ${['1', '2', '3', 'FINAL'].map(p => `<option value="${p}" ${String(window.parcialActualBTI ? window.parcialActualBTI(data) : '1') === p ? 'selected' : ''}>${p === 'FINAL' ? 'Final del semestre' : (p === '1' ? '1er' : p === '2' ? '2do' : '3er') + ' parcial'}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="p-3 bg-light rounded border text-start">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="swalChkIncluirAsistencias" checked>
                                        <label class="form-check-label small fw-bold text-slate-700" for="swalChkIncluirAsistencias">Incluir apartado de Asistencias</label>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="swalChkIncluirReportes" checked>
                                        <label class="form-check-label small fw-bold text-slate-700" for="swalChkIncluirReportes">Incluir Reporte de Conducta</label>
                                    </div>
                                </div>
                            `,
                            showCancelButton: true,
                            confirmButtonColor: 'rgb(38, 104, 123)',
                            cancelButtonColor: '#cbd5e1',
                            confirmButtonText: '<i class="fa-solid fa-print me-1"></i> Generar Boleta',
                            cancelButtonText: 'Cancelar',
                            preConfirm: () => {
                                return {
                                    idNivelSemestre: parseInt(document.getElementById('swalBoletaSemestreSelect').value),
                                    parcial: document.getElementById('swalBoletaParcialSelect').value,
                                    incluirAsistencias: document.getElementById('swalChkIncluirAsistencias').checked,
                                    incluirReportes: document.getElementById('swalChkIncluirReportes').checked
                                };
                            }
                        }).then((semResult) => {
                            if (semResult.isConfirmed) {
                                const { idNivelSemestre, parcial, incluirAsistencias, incluirReportes } = semResult.value;
                                const opciones = { parcial, incluirAsistencias, incluirReportes };
                                const alId = data.alumno.idAlumno;
                                Swal.fire({
                                    title: 'Preparando boleta...',
                                    allowOutsideClick: false,
                                    didOpen: () => {
                                        Swal.showLoading();
                                    }
                                });

                                fetch(`/alumnos/${alId}/reportes-conteo`)
                                    .then(r => r.json())
                                    .then(resp => {
                                        Swal.close();
                                        const counts = resp.success && resp.counts ? resp.counts : { 1: 0, 2: 0, 3: 0 };
                                        imprimirBoletaBTISemestre(data, idNivelSemestre, counts, opciones);
                                    })
                                    .catch(err => {
                                        console.error(err);
                                        Swal.close();
                                        imprimirBoletaBTISemestre(data, idNivelSemestre, { 1: 0, 2: 0, 3: 0 }, opciones);
                                    });
                            }
                        });
                    }
                });
            } else {
                // No es BTI (es BGNE u otro), cargar Kárdex normal directamente
                mostrarKardexConDatos(data);
            }
        })
        .catch(err => {
            Swal.close();
            console.error('Error al cargar datos del alumno:', err);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Hubo un error al comunicarse con el servidor.'
            });
        });
};



window.imprimirFichaInscripcion = function() {
    const form = document.getElementById('formAlumno');
    if (!form) return;

    const nom = form.querySelector('[name="nombre"]')?.value.trim() || '';
    const pat = form.querySelector('[name="apPaterno"]')?.value.trim() || '';
    const mat = form.querySelector('[name="apMaterno"]')?.value.trim() || '';
    const alumnoNombre = `${nom} ${pat} ${mat}`.trim().toUpperCase() || '—';

    const sumCCT = form.querySelector('#sumCCT')?.textContent || '—';
    const sumGrupo = form.querySelector('#sumGrupo')?.textContent || 'Sin grupo';
    const sumPeriodo = form.querySelector('#sumPeriodo')?.textContent || '—';
    const sumGeneracion = form.querySelector('#sumGeneracion')?.textContent || 'Pendiente SEP';
    const sumDiaJornada = form.querySelector('#sumDiaJornada')?.textContent || '—';
    const sumEstadoSEP = form.querySelector('#sumEstadoSEP')?.textContent || 'PENDIENTE';
    const sumAsistePresencialTexto = form.querySelector('#sumAsistePresencialTexto')?.textContent || 'Regular';
    const sumDetalleTrayectoria = form.querySelector('#sumDetalleTrayectoria')?.textContent || 'Mismo CCT Administrativo';
    const sumEquivalencia = form.querySelector('#sumEquivalencia')?.textContent || 'No requiere';
    const sumMateriasPend = form.querySelector('#sumMateriasPend')?.textContent || '0';
    const listaPendientes = form.querySelector('#listaPendientesControlEscolar')?.innerHTML || 'Sin observaciones.';
    const sumFechaInicioGrupo = form.querySelector('#sumFechaInicioGrupo')?.textContent || '—';
    const sumFechaFinTentativa = form.querySelector('#sumFechaFinTentativa')?.textContent || '—';
    const sumRegistradoPor = form.querySelector('#sumRegistradoPor')?.textContent || '—';
    const escFicha = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const win = window.open('', '', 'height=850,width=850');
    win.document.write(`
        <html>
            <head>
                <title>Ficha de Inscripción y Control Escolar</title>
                <style>
                    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; box-sizing: border-box; }
                    @page {
                        size: letter portrait;
                        margin: 15mm;
                    }
                    body {
                        font-family: Arial, Helvetica, sans-serif;
                        color: #000;
                        background: #fff;
                        padding: 0;
                        margin: 0;
                    }
                    .header-container {
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        margin-bottom: 15px;
                        border-bottom: 2px solid #1e6fa8;
                        padding-bottom: 10px;
                    }
                    .title-doc {
                        font-size: 14pt;
                        font-weight: bold;
                        color: #1e6fa8;
                        text-transform: uppercase;
                        margin: 0;
                    }
                    .subtitle-doc {
                        font-size: 9pt;
                        color: #666;
                        margin: 2px 0 0 0;
                    }
                    .table-ficha {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 15px;
                    }
                    .table-ficha th, .table-ficha td {
                        border: 1px solid #cbd5e1;
                        padding: 8px 12px;
                        font-size: 9pt;
                    }
                    .table-ficha th {
                        background-color: #f1f5f9;
                        color: #334155;
                        text-align: left;
                        font-weight: bold;
                        text-transform: uppercase;
                    }
                    .section-header {
                        background-color: #e2e8f0 !important;
                        font-weight: bold;
                        color: #000 !important;
                    }
                    .label-col {
                        color: #475569;
                        width: 25%;
                        font-weight: bold;
                    }
                    .val-col {
                        color: #0f172a;
                        width: 25%;
                    }
                    .obs-box {
                        border: 1px solid #cbd5e1;
                        padding: 12px;
                        background-color: #fafafb;
                        font-size: 9pt;
                        border-radius: 0;
                        line-height: 1.5;
                    }
                    .footer-doc {
                        margin-top: 30px;
                        font-size: 8pt;
                        color: #666;
                        text-align: center;
                        border-top: 1px dashed #cbd5e1;
                        padding-top: 10px;
                    }
                </style>
            </head>
            <body>
                <div class="header-container">
                    <div>
                        <h1 class="title-doc">Ficha de Inscripción y Control Escolar</h1>
                        <p class="subtitle-doc">Resumen administrativo del expediente del alumno</p>
                    </div>
                    <img src="/img/logo.png" alt="Logo" style="height: 50px; object-fit: contain;">
                </div>

                <table class="table-ficha">
                    <tbody>
                        <tr class="section-header">
                            <th colspan="4">Datos del Alumno</th>
                        </tr>
                        <tr>
                            <td class="label-col">Nombre Completo:</td>
                            <td colspan="3" class="val-col" style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">
                                ${escFicha(alumnoNombre)}
                            </td>
                        </tr>
                        <tr>
                            <td class="label-col">Registrado por:</td>
                            <td colspan="3" class="val-col">${escFicha(sumRegistradoPor)}</td>
                        </tr>

                        <tr class="section-header">
                            <th colspan="4">1. Programa Académico y Registro SEP</th>
                        </tr>
                        <tr>
                            <td class="label-col">CCT Administrativo (SEP):</td>
                            <td class="val-col">${escFicha(sumCCT)}</td>
                            <td class="label-col">Grupo Oficial SEP:</td>
                            <td class="val-col">${escFicha(sumGrupo)}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Periodo / Nivel:</td>
                            <td class="val-col">${escFicha(sumPeriodo)}</td>
                            <td class="label-col">Generación SEP:</td>
                            <td class="val-col">${escFicha(sumGeneracion)}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Turno / Asistencia:</td>
                            <td class="val-col">${escFicha(sumDiaJornada)}</td>
                            <td class="label-col">Estatus Registro SEP:</td>
                            <td class="val-col">${escFicha(sumEstadoSEP)}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Inicio del Grupo:</td>
                            <td class="val-col">${escFicha(sumFechaInicioGrupo)}</td>
                            <td class="label-col">Término Tentativo:</td>
                            <td class="val-col">${escFicha(sumFechaFinTentativa)}</td>
                        </tr>

                        <tr class="section-header">
                            <th colspan="4">2. Modalidad de Atención y Plantel de Clases</th>
                        </tr>
                        <tr>
                            <td class="label-col">Modalidad de Asistencia:</td>
                            <td class="val-col">${escFicha(sumAsistePresencialTexto)}</td>
                            <td class="label-col">Plantel y Grupo Presencial:</td>
                            <td class="val-col">${escFicha(sumDetalleTrayectoria)}</td>
                        </tr>

                        <tr class="section-header">
                            <th colspan="4">3. Trámites y Regularidad Académica</th>
                        </tr>
                        <tr>
                            <td class="label-col">Trámite de Equivalencia:</td>
                            <td class="val-col">${escFicha(sumEquivalencia)}</td>
                            <td class="label-col">Materias Pendientes:</td>
                            <td class="val-col">${escFicha(sumMateriasPend)}</td>
                        </tr>
                    </tbody>
                </table>

                <div style="font-weight: bold; font-size: 9.5pt; color: #334155; margin-bottom: 6px; text-transform: uppercase;">
                    4. Observaciones y Pendientes de Control Escolar
                </div>
                <div class="obs-box">
                    ${listaPendientes}
                </div>

                <div class="footer-doc">
                    Documento informativo generado el ${new Date().toLocaleDateString('es-MX')} a las ${new Date().toLocaleTimeString('es-MX')}.<br>
                    Bachillerato Interamericano - Excelencia educativa a su servicio.
                </div>
            </body>
        </html>
    `);
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
        win.close();
    }, 400);
};
</script>

{{-- Boleta de calificaciones BTI (formato institucional, compartida con reportes/imprimir) --}}
@include('partials.boleta_bti_script')
@include('partials.kardex_solo_terminados_script')
@include('partials.kardex_acciones_script')

<!-- ======================================================== -->
<!-- MODAL: CONFIGURAR MODALIDAD ONLINE (REGLA DE GRUPO + MOODLE) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalConfigurarOnline" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0" style="border-radius: 0; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="ti ti-device-laptop me-2" style="color: var(--color-brand-700);"></i> Configurar Modalidad de Estudio
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="text-muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700;">Alumno:</div>
                    <div class="fw-bold fs-6 text-dark" id="modalOnlineAlumnoNombre">-</div>
                    <div class="text-muted small mt-1" id="modalOnlineGrupoTexto">Grupo: -</div>
                </div>

                <!-- ALERTA DE REGLA ESTRICTA DE GRUPO -->
                <div id="alertaGrupoRequerido" class="alert alert-danger d-flex align-items-center mb-3" style="display: none !important; border-radius: 0; font-size: 0.85rem;">
                    <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
                    <div>
                        <strong>Grupo Obligatorio:</strong> El alumno debe estar asignado sí o sí a un grupo antes de poder pasar a la Modalidad en Línea. Por favor asigna un grupo primero.
                    </div>
                </div>

                <div id="contenedorConfiguracionOnline">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">Modalidad de Asistencia:</label>
                        <select id="selectModalidadEstudio" class="form-select" onchange="toggleCamposOnline(this.value)">
                            <option value="ONLINE">🌐 Modalidad en Línea (Online)</option>
                            <option value="PRESENCIAL">🏫 Modalidad Presencial</option>
                        </select>
                    </div>

                    <div id="seccionDetallesOnline">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-secondary">
                                <i class="fa-solid fa-calendar-day text-primary me-1"></i> Día de Cobro / Vencimiento de Pagos:
                            </label>
                            <select id="selectDiaPagoOnline" class="form-select">
                                <option value="SABADO">Cada Sábado (Fin de Semana)</option>
                                <option value="DOMINGO">Cada Domingo (Fin de Semana)</option>
                                <option value="LUNES">Cada Lunes (Semanal)</option>
                                <option value="VIERNES">Cada Viernes</option>
                            </select>
                            <div class="form-text text-muted" style="font-size: 0.78rem;">
                                Define la fecha para el cálculo de sus pagos y recordatorios en su tablero.
                            </div>
                        </div>

                        <div class="p-3 rounded mb-3" style="background: rgba(123, 44, 191, 0.06); border: 1px dashed #7b2cbf;">
                            <div class="d-flex align-items-center mb-2">
                                <i class="fa-solid fa-graduation-cap text-purple me-2" style="color: #7b2cbf;"></i>
                                <span class="fw-bold small" style="color: #5c248f;">Credenciales Moodle Automáticas</span>
                            </div>
                            <p class="text-muted mb-2" style="font-size: 0.78rem; line-height: 1.4;">
                                Al guardar, el sistema creará o actualizará automáticamente al alumno en <strong>Moodle LMS</strong> y lo enrolará en el curso de su materia.
                            </p>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small mb-1 text-muted" style="font-size: 0.72rem;">Usuario Moodle:</label>
                                    <input type="text" id="inputMoodleUsername" class="form-control form-control-sm" placeholder="Autogenerado" readonly style="background: #ffffff;">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-1 text-muted" style="font-size: 0.72rem;">Contraseña:</label>
                                    <input type="text" id="inputMoodlePassword" class="form-control form-control-sm" placeholder="Autogenerada (Bti.xxx*)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-azul btn-sm px-3" id="btnGuardarModalidadOnline" onclick="guardarModalidadOnline()">
                    <i class="ti ti-check me-1"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: REGISTRAR PAGO DE SEMANA Y TICKET (API DIRECTA)   -->
<!-- ======================================================== -->
<div class="modal fade" id="modalRegistrarPagoOnline" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0" style="border-radius: 0; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="ti ti-receipt me-2" style="color: var(--color-brand-700);"></i> Registrar Pago de Colegiatura Online
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Resumen alumno -->
                <div class="row g-2 mb-3 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="col-md-6">
                        <div class="text-muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Alumno:</div>
                        <div class="fw-bold fs-6 text-dark" id="modalPagoAlumnoNombre">-</div>
                        <div class="text-muted small" id="modalPagoGrupoTexto">Grupo: -</div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="text-muted" style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700;">Situación Actual:</div>
                        <span class="badge" id="badgeModalSemanaActual" style="background-color: #0284c7; font-size: 0.82rem; padding: 5px 10px;">Semana 0/4 Pagada</span>
                        <div class="text-muted small mt-1" id="modalPagoDiaCobro">Día habitual: Sábado</div>
                    </div>
                </div>

                <!-- Formulario de Pago -->
                <form id="formRegistroPagoOnline" onsubmit="event.preventDefault(); guardarPagoOnline();">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fa-solid fa-calendar me-1 text-success"></i> Fecha de Pago: <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="pagoFecha" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fa-solid fa-ticket me-1 text-success"></i> Folio del Ticket / Recibo: <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="pagoFolio" class="form-control" placeholder="Ej. TK-10492" required autocomplete="off">
                            <div class="form-text text-muted" style="font-size: 0.75rem;">Anota el folio impreso en el comprobante del alumno.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fa-solid fa-unlock-keyhole me-1 text-success"></i> Semana a Acreditar y Desbloquear: <span class="text-danger">*</span>
                            </label>
                            <select id="pagoSemana" class="form-select" required>
                                <option value="1">Semana 1 (Inicio y Diagnóstico)</option>
                                <option value="2">Semana 2 (Unidad 2)</option>
                                <option value="3">Semana 3 (Unidad 3)</option>
                                <option value="4">Semana 4 (Cierre y Examen Final)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fa-solid fa-dollar-sign me-1 text-success"></i> Monto Cubierto ($):
                            </label>
                            <input type="number" id="pagoMonto" class="form-control" placeholder="0.00" step="0.50" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Método de Pago:</label>
                            <select id="pagoMetodo" class="form-select">
                                <option value="EFECTIVO">Efectivo en Caja</option>
                                <option value="TRANSFERENCIA">Transferencia / SPEI</option>
                                <option value="TARJETA">Tarjeta de Débito / Crédito</option>
                                <option value="DEPOSITO">Depósito Bancario / OXXO</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Observaciones:</label>
                            <input type="text" id="pagoObservaciones" class="form-control" placeholder="Opcional">
                        </div>
                    </div>
                </form>

                <!-- Historial de Pagos Previos -->
                <div class="mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-secondary text-uppercase" style="letter-spacing: 0.5px;">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Historial de Tickets y Pagos del Alumno
                        </span>
                        <span id="contadorPagosHistorial" class="badge bg-secondary" style="font-size: 0.72rem;">0 registros</span>
                    </div>
                    <div class="table-responsive rounded border" style="max-height: 180px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Folio Ticket</th>
                                    <th>Semana</th>
                                    <th>Monto</th>
                                    <th>Método</th>
                                    <th>Moodle</th>
                                </tr>
                            </thead>
                            <tbody id="tablaHistorialPagos">
                                <tr><td colspan="6" class="text-center text-muted py-2">Sin pagos registrados</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-azul btn-sm px-3" id="btnGuardarPagoOnline" onclick="guardarPagoOnline()">
                    <i class="ti ti-check me-1"></i> Registrar Pago y Desbloquear Semana
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// ========================================================
// JAVASCRIPT: LÓGICA DE MODALIDAD ONLINE Y PAGOS POR TICKET
// ========================================================
let alumnoOnlineActualId = null;
let alumnoOnlineGrupoId = null;

function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/'/g, "\\'");
}

function abrirModalOnlinePorId(idAlumno) {
    const al = (window.alumnosListaActual || []).find(a => a.idAlumno == idAlumno);
    if (!al) return;
    const fullName = `${al.nombre} ${al.apPaterno} ${al.apMaterno || ''}`.trim();
    abrirModalOnline(al.idAlumno, fullName, al.idGrupo, al.nombreGrupoTexto, al.modalidad_estudio, al.dia_pago, al.moodle_username);
}

function abrirModalPagoPorId(idAlumno) {
    const al = (window.alumnosListaActual || []).find(a => a.idAlumno == idAlumno);
    if (!al) return;
    const fullName = `${al.nombre} ${al.apPaterno} ${al.apMaterno || ''}`.trim();
    abrirModalPago(al.idAlumno, fullName, al.semana_actual_pagada || 0, al.dia_pago || 'SABADO', al.nombreGrupoTexto);
}

function abrirModalOnline(idAlumno, nombre, idGrupo, nombreGrupo, modalidad, diaPago, moodleUser) {
    // La integración a online (cohorte, trimestre y validación de fin de trimestre) y los pagos se hacen en el módulo
    // Alumnos online. Aquí solo se ofrece ir al módulo o regresar a presencial.
    if (modalidad !== 'ONLINE') {
        window.location.href = `/alumnos/online?integrar=${encodeURIComponent(idAlumno)}`;
        return;
    }
    Swal.fire({
        title: 'Alumno en modalidad online',
        text: `${nombre} ya está en online. Sus pagos y semanas se manejan en el módulo Alumnos online.`,
        icon: 'info',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Ir al módulo online',
        denyButtonText: 'Regresar a presencial',
        cancelButtonText: 'Cerrar',
        confirmButtonColor: 'var(--color-brand-700)',
    }).then(async r => {
        if (r.isConfirmed) {
            window.location.href = '/alumnos/online';
        } else if (r.isDenied) {
            const c = await Swal.fire({ title: '¿Regresar a presencial?', text: 'Se suspenderá su cuenta de Moodle.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, regresar', cancelButtonText: 'Cancelar' });
            if (!c.isConfirmed) return;
            const res = await fetch(`/alumnos/${idAlumno}/modalidad-presencial`, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) return Swal.fire('Error', data.message || data.error || 'No se pudo cambiar la modalidad.', 'error');
            Swal.fire('Actualizado', 'El alumno regresó a modalidad presencial.', 'success');
            if (typeof window.cargarAlumnos === 'function') window.cargarAlumnos();
        }
    });
    return;

    alumnoOnlineActualId = idAlumno;
    alumnoOnlineGrupoId = idGrupo;

    document.getElementById('modalOnlineAlumnoNombre').innerText = nombre;
    document.getElementById('modalOnlineGrupoTexto').innerText = idGrupo ? `Grupo asignado: ${nombreGrupo} (ID #${idGrupo})` : 'Sin grupo asignado';
    
    const alertaGrupo = document.getElementById('alertaGrupoRequerido');
    const btnGuardar = document.getElementById('btnGuardarModalidadOnline');
    const selectModalidad = document.getElementById('selectModalidadEstudio');
    const selectDia = document.getElementById('selectDiaPagoOnline');
    const inputUser = document.getElementById('inputMoodleUsername');

    // REGLA ESTRICTA: Debe estar asignado a un grupo
    if (!idGrupo || idGrupo === 'null' || idGrupo <= 0) {
        alertaGrupo.style.setProperty('display', 'flex', 'important');
        btnGuardar.disabled = true;
        btnGuardar.classList.add('disabled');
    } else {
        alertaGrupo.style.setProperty('display', 'none', 'important');
        btnGuardar.disabled = false;
        btnGuardar.classList.remove('disabled');
    }

    selectModalidad.value = modalidad === 'ONLINE' ? 'ONLINE' : 'ONLINE'; // Default a ONLINE al abrir este modal
    selectDia.value = diaPago || 'SABADO';
    inputUser.value = moodleUser || `alu${idAlumno}`;

    toggleCamposOnline(selectModalidad.value);

    const modal = new bootstrap.Modal(document.getElementById('modalConfigurarOnline'));
    modal.show();
}

function toggleCamposOnline(val) {
    const seccion = document.getElementById('seccionDetallesOnline');
    if (val === 'ONLINE') {
        seccion.style.display = 'block';
    } else {
        seccion.style.display = 'none';
    }
}

async function guardarModalidadOnline() {
    if (!alumnoOnlineActualId) return;

    const selectModalidad = document.getElementById('selectModalidadEstudio').value;
    const btn = document.getElementById('btnGuardarModalidadOnline');

    // Si elige presencial
    if (selectModalidad === 'PRESENCIAL') {
        btn.disabled = true;
        try {
            const res = await fetch(`/alumnos/${alumnoOnlineActualId}/modalidad-presencial`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            bootstrap.Modal.getInstance(document.getElementById('modalConfigurarOnline')).hide();
            Swal.fire('Actualizado', 'El alumno regresó a modalidad presencial.', 'success');

            if (window.alumnoEditandoActual && window.alumnoEditandoActual.idAlumno == alumnoOnlineActualId) {
                window.alumnoEditandoActual.modalidad_estudio = 'PRESENCIAL';
                const form = document.getElementById('formAlumno');
                if (form) {
                    const sel = form.querySelector('#selectModalidadEstudioForm');
                    if (sel) sel.value = 'PRESENCIAL';
                    const txtBtn = document.getElementById('txtBtnModalOnlineHeader');
                    if (txtBtn) txtBtn.innerHTML = `<i class="fa-solid fa-laptop me-1"></i> Pasar a Online`;
                    if (typeof window.toggleModalidadForm === 'function') {
                        window.toggleModalidadForm('PRESENCIAL');
                    }
                }
            }

            if (typeof window.cargarAlumnos === 'function') {
                window.cargarAlumnos();
            }
        } catch (e) {
            Swal.fire('Error', e.message, 'error');
        } finally {
            btn.disabled = false;
        }
        return;
    }

    // Modalidad Online
    const diaPago = document.getElementById('selectDiaPagoOnline').value;
    const password = document.getElementById('inputMoodlePassword').value;

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sincronizando con Moodle...';

    try {
        const res = await fetch(`/alumnos/${alumnoOnlineActualId}/modalidad-online`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({
                dia_pago: diaPago,
                moodle_password: password,
                idGrupo: alumnoOnlineGrupoId
            })
        });

        const data = await res.json();
        if (!res.ok || data.success === false) {
            throw new Error(data.error || 'Error al guardar');
        }

        bootstrap.Modal.getInstance(document.getElementById('modalConfigurarOnline')).hide();

        const creds = data.alumno || {};

        if (window.alumnoEditandoActual && window.alumnoEditandoActual.idAlumno == alumnoOnlineActualId) {
            window.alumnoEditandoActual.modalidad_estudio = 'ONLINE';
            window.alumnoEditandoActual.dia_pago = creds.dia_pago || diaPago;
            window.alumnoEditandoActual.moodle_username = creds.moodle_username || `alu${alumnoOnlineActualId}`;
            const form = document.getElementById('formAlumno');
            if (form) {
                const sel = form.querySelector('#selectModalidadEstudioForm');
                if (sel) sel.value = 'ONLINE';
                const selDia = form.querySelector('#selectDiaPagoForm');
                if (selDia) selDia.value = creds.dia_pago || diaPago;
                const txtMoodle = form.querySelector('#txtMoodleUsernameDisplay');
                if (txtMoodle) txtMoodle.textContent = creds.moodle_username || `alu${alumnoOnlineActualId}`;
                const txtBtn = document.getElementById('txtBtnModalOnlineHeader');
                if (txtBtn) {
                    txtBtn.innerHTML = `<i class="fa-solid fa-laptop-code me-1"></i> Online (Sem. ${window.alumnoEditandoActual.semana_actual_pagada || 0})`;
                }
                if (typeof window.toggleModalidadForm === 'function') {
                    window.toggleModalidadForm('ONLINE');
                }
            }
        }

        Swal.fire({
            title: '¡Modalidad Online Activada!',
            html: `
                <div class="text-start p-3 bg-light rounded" style="font-size: 0.9rem;">
                    <p class="mb-2"><strong>Alumno configurado como estudiante en línea.</strong></p>
                    <p class="mb-1 text-primary"><strong>Cobro programado:</strong> Cada ${creds.dia_pago || diaPago}</p>
                    <hr class="my-2">
                    <p class="mb-1"><strong>Acceso Moodle:</strong></p>
                    <div>• Usuario: <code>${creds.moodle_username || 'Registrado'}</code></div>
                    <div>• Contraseña: <code>${creds.moodle_password || 'Asignada'}</code></div>
                </div>
            `,
            icon: 'success'
        });

        if (typeof window.cargarAlumnos === 'function') {
            window.cargarAlumnos();
        }
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-save me-1"></i> Guardar Cambios';
    }
}

// ----------------------------------------------------
// PAGO ONLINE POR TICKET
// ----------------------------------------------------
let alumnoPagoActualId = null;

function abrirModalPago(idAlumno, nombre, semanaActual, diaPago, nombreGrupo) {
    // Los pagos online (78 semanas, cola FIFO) se registran en el módulo Alumnos online.
    window.location.href = `/alumnos/online?pagar=${encodeURIComponent(idAlumno)}`;
    return;

    alumnoPagoActualId = idAlumno;

    document.getElementById('modalPagoAlumnoNombre').innerText = nombre;
    document.getElementById('modalPagoGrupoTexto').innerText = `Grupo: ${nombreGrupo || 'N/A'}`;
    document.getElementById('modalPagoDiaCobro').innerText = `Día habitual de cobro: ${diaPago || 'Sábado'}`;
    document.getElementById('badgeModalSemanaActual').innerText = `Semana actual: ${semanaActual}/4`;

    // Fecha hoy
    const hoy = new Date().toISOString().split('T')[0];
    document.getElementById('pagoFecha').value = hoy;
    document.getElementById('pagoFolio').value = '';
    document.getElementById('pagoMonto').value = '350.00';
    document.getElementById('pagoObservaciones').value = '';

    // Sugerir la siguiente semana no cubierta
    const proximaSemana = Math.min(parseInt(semanaActual || 0) + 1, 4);
    document.getElementById('pagoSemana').value = proximaSemana;

    cargarHistorialPagos(idAlumno);

    const modal = new bootstrap.Modal(document.getElementById('modalRegistrarPagoOnline'));
    modal.show();
}

async function cargarHistorialPagos(idAlumno) {
    const tbody = document.getElementById('tablaHistorialPagos');
    const contador = document.getElementById('contadorPagosHistorial');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-2"><i class="fa-solid fa-spinner fa-spin me-1"></i> Cargando historial...</td></tr>';

    try {
        const res = await fetch(`/alumnos/${idAlumno}/pagos`);
        const data = await res.json();
        const lista = data.data || [];

        contador.innerText = `${lista.length} pagos`;

        if (!lista.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-2">Sin tickets registrados aún.</td></tr>';
            return;
        }

        let html = '';
        lista.forEach(p => {
            const fechaFmt = p.fecha_pago ? p.fecha_pago.split('T')[0] : '-';
            const sincronizado = p.sincronizado_moodle 
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.7rem;"><i class="fa-solid fa-check me-1"></i>Desbloqueado</span>'
                : '<span class="badge bg-secondary-subtle text-secondary" style="font-size:0.7rem;">Local</span>';

            html += `
                <tr>
                    <td>${fechaFmt}</td>
                    <td><strong class="text-dark">${p.folio_ticket}</strong></td>
                    <td><span class="badge bg-primary" style="font-size:0.72rem;">Semana ${p.semana_cubierta}</span></td>
                    <td>$${parseFloat(p.monto || 0).toFixed(2)}</td>
                    <td><small class="text-muted">${p.metodo_pago || 'EFECTIVO'}</small></td>
                    <td>${sincronizado}</td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-2">Error al cargar historial: ${e.message}</td></tr>`;
    }
}

async function guardarPagoOnline() {
    if (!alumnoPagoActualId) return;

    const fecha = document.getElementById('pagoFecha').value;
    const folio = document.getElementById('pagoFolio').value.trim();
    const semana = document.getElementById('pagoSemana').value;
    const monto = document.getElementById('pagoMonto').value;
    const metodo = document.getElementById('pagoMetodo').value;
    const obs = document.getElementById('pagoObservaciones').value;

    if (!folio) {
        Swal.fire('Atención', 'Por favor ingresa el folio del ticket de pago.', 'warning');
        return;
    }

    const btn = document.getElementById('btnGuardarPagoOnline');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Registrando y desbloqueando en Moodle...';

    try {
        const res = await fetch(`/alumnos/${alumnoPagoActualId}/pagos`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({
                fecha_pago: fecha,
                folio_ticket: folio,
                semana_cubierta: parseInt(semana),
                monto: parseFloat(monto || 0),
                metodo_pago: metodo,
                observaciones: obs
            })
        });

        const data = await res.json();
        if (!res.ok || data.success === false) {
            throw new Error(data.error || 'Error al registrar pago');
        }

        bootstrap.Modal.getInstance(document.getElementById('modalRegistrarPagoOnline')).hide();

        if (window.alumnoEditandoActual && window.alumnoEditandoActual.idAlumno == alumnoPagoActualId) {
            window.alumnoEditandoActual.semana_actual_pagada = parseInt(semana);
            const form = document.getElementById('formAlumno');
            if (form) {
                const txtSemana = form.querySelector('#txtSemanaPagadaDisplay');
                if (txtSemana) txtSemana.textContent = `Semana ${semana}`;
                const txtBtn = document.getElementById('txtBtnModalOnlineHeader');
                if (txtBtn) {
                    txtBtn.innerHTML = `<i class="fa-solid fa-laptop-code me-1"></i> Online (Sem. ${semana})`;
                }
            }
        }

        Swal.fire({
            title: '¡Pago Registrado Exitosamente!',
            html: `
                <div class="text-start p-3 bg-light rounded" style="font-size: 0.9rem;">
                    <p class="mb-1 text-success"><strong><i class="fa-solid fa-circle-check me-1"></i> Ticket Folio:</strong> <code>${folio}</code></p>
                    <p class="mb-1 text-primary"><strong><i class="fa-solid fa-unlock me-1"></i> Semana Desbloqueada:</strong> Semana ${semana} de 4</p>
                    <p class="mb-0 text-muted" style="font-size: 0.8rem;">El alumno ya puede acceder a las actividades de la semana en su campus virtual.</p>
                </div>
            `,
            icon: 'success'
        });

        if (typeof window.cargarAlumnos === 'function') {
            window.cargarAlumnos();
        }
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Registrar Pago y Desbloquear Semana en Moodle';
    }
}
</script>


<style>
/* Estilos para apilamiento limpio de modales secundarios sobre Editar Alumno (#modalAlumno z-index: 1200) */
#modalConfigurarOnline, #modalRegistrarPagoOnline {
    z-index: 1300 !important;
}
.modal-backdrop.modal-online-backdrop {
    z-index: 1250 !important;
}
</style>

<script>
window.toggleModalidadForm = function(val) {
    const boxDiaPago = document.getElementById('boxDiaPagoForm');
    const panelDetalles = document.getElementById('panelDetallesOnlineForm');
    const badgeModalidad = document.getElementById('badgeModalidadEstado');
    const alertaGrupo = document.getElementById('alertaGrupoOnlineForm');
    const boxAccionRapida = document.getElementById('boxAccionOnlineRapida');
    const form = document.getElementById('formAlumno');
    const inputGrupo = form ? (form.querySelector('#inputGrupoSeleccionado') || form.querySelector('input[name="id_Grupo"]')) : null;
    const grupoId = inputGrupo ? inputGrupo.value : null;
    if (typeof actualizarAvisoGrupoOnline === 'function') actualizarAvisoGrupoOnline(form);

    if (val === 'ONLINE') {
        if (boxDiaPago) boxDiaPago.style.display = 'block';
        if (boxAccionRapida) boxAccionRapida.style.display = 'block';
        if (badgeModalidad) {
            badgeModalidad.textContent = 'ONLINE (MOODLE)';
            badgeModalidad.style.backgroundColor = '#26687B';
            badgeModalidad.style.color = '#FFFFFF';
            badgeModalidad.style.border = 'none';
        }
        if (!grupoId || grupoId <= 0) {
            if (alertaGrupo) alertaGrupo.style.display = 'block';
        } else {
            if (alertaGrupo) alertaGrupo.style.display = 'none';
        }
        if (window.alumnoEditandoActual && window.alumnoEditandoActual.moodle_username) {
            if (panelDetalles) panelDetalles.style.display = 'block';
        }
    } else {
        if (boxDiaPago) boxDiaPago.style.display = 'none';
        if (boxAccionRapida) boxAccionRapida.style.display = 'none';
        if (panelDetalles) panelDetalles.style.display = 'none';
        if (alertaGrupo) alertaGrupo.style.display = 'none';
        if (badgeModalidad) {
            badgeModalidad.textContent = 'PRESENCIAL';
            badgeModalidad.style.backgroundColor = '#EFF6F7';
            badgeModalidad.style.color = '#26687B';
            badgeModalidad.style.border = '1px solid #BBDBE1';
        }
    }
};

window.abrirModalOnlineDesdeEditar = function() {
    if (!idAlumnoActual) return;
    const al = window.alumnoEditandoActual || {};
    const fullName = `${al.nombre || ''} ${al.apPaterno || ''} ${al.apMaterno || ''}`.trim() || 'Alumno';
    const form = document.getElementById('formAlumno');
    const inputGrupo = form ? (form.querySelector('#inputGrupoSeleccionado') || form.querySelector('input[name="id_Grupo"]')) : null;
    const grupoId = (inputGrupo && inputGrupo.value) ? inputGrupo.value : al.idGrupo;
    const nombreGrupo = (form && form.querySelector('#txtNombreGrupoElegido')) ? form.querySelector('#txtNombreGrupoElegido').textContent : (al.nombreGrupoTexto || 'Grupo');
    const selectMod = form ? form.querySelector('#selectModalidadEstudioForm') : null;
    const mod = selectMod ? selectMod.value : (al.modalidad_estudio || 'ONLINE');
    const selectDia = form ? form.querySelector('#selectDiaPagoForm') : null;
    const dia = selectDia ? selectDia.value : (al.dia_pago || 'SABADO');

    abrirModalOnline(idAlumnoActual, fullName, grupoId, nombreGrupo, mod, dia, al.moodle_username);
};

window.abrirModalPagoDesdeEditar = function() {
    if (!idAlumnoActual) return;
    const al = window.alumnoEditandoActual || {};
    const fullName = `${al.nombre || ''} ${al.apPaterno || ''} ${al.apMaterno || ''}`.trim() || 'Alumno';
    const form = document.getElementById('formAlumno');
    const nombreGrupo = (form && form.querySelector('#txtNombreGrupoElegido')) ? form.querySelector('#txtNombreGrupoElegido').textContent : (al.nombreGrupoTexto || 'Grupo');
    abrirModalPago(idAlumnoActual, fullName, al.semana_actual_pagada || 0, al.dia_pago || 'SABADO', nombreGrupo);
};

// Modal backdrop stacking y control de z-index
document.addEventListener('DOMContentLoaded', function() {
    ['modalConfigurarOnline', 'modalRegistrarPagoOnline'].forEach(modalId => {
        const el = document.getElementById(modalId);
        if (el) {
            // Asegurar que el modal esté directamente bajo el body para evitar stacking context
            if (el.parentElement !== document.body) {
                document.body.appendChild(el);
            }

            const ajustarZIndexBackdrops = () => {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    for (let i = 1; i < backdrops.length; i++) {
                        backdrops[i].classList.add('modal-online-backdrop');
                        backdrops[i].style.setProperty('z-index', '1250', 'important');
                    }
                }
            };

            el.addEventListener('show.bs.modal', function() {
                setTimeout(ajustarZIndexBackdrops, 10);
                setTimeout(ajustarZIndexBackdrops, 50);
                setTimeout(ajustarZIndexBackdrops, 150);
            });

            el.addEventListener('shown.bs.modal', function() {
                ajustarZIndexBackdrops();
            });

            el.addEventListener('hidden.bs.modal', function() {
                // Si el modal padre (#modalAlumno u otro) sigue visible, asegurar modal-open en body
                if (document.querySelector('.modal.show')) {
                    document.body.classList.add('modal-open');
                }
            });
        }
    });
});
</script>

@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/estilosTickets.css') }}?v={{ filemtime(public_path('css/estilosTickets.css')) }}">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="tk-page">

    <div class="tk-header">
        <div class="tk-header-left">
            <div class="tk-header-icon"><i class="ti ti-bug"></i></div>
            <div>
                <h1 class="tk-title">Tickets</h1>
                <p class="tk-subtitle">Reporte de errores del sistema. QA lo reporta, se atiende y QA confirma que quedó.</p>
            </div>
        </div>
        @if(has_perm('tickets', 'crear'))
        <button type="button" class="tk-btn tk-btn-primary" onclick="abrirNuevoTicket()">
            <i class="ti ti-plus"></i><span>Reportar error</span>
        </button>
        @endif
    </div>

    <div class="tk-card">
        <div class="tk-card-head">
            <div class="tk-search">
                <i class="ti ti-search"></i>
                <input type="search" id="tkBuscar" placeholder="Buscar por folio, título, grupo o quién reportó..." aria-label="Buscar tickets">
            </div>
            <div class="tk-filtros">
                <select id="tkFiltroPrioridad" class="tk-select" aria-label="Filtrar por prioridad">
                    <option value="">Toda prioridad</option>
                </select>
                <select id="tkFiltroModulo" class="tk-select" aria-label="Filtrar por módulo">
                    <option value="">Todos los módulos</option>
                </select>
                <button type="button" class="tk-btn" onclick="cargarTickets()" title="Actualizar" aria-label="Actualizar"><i class="ti ti-refresh"></i></button>
            </div>
        </div>
        <div class="tk-card-head" style="padding-top: 10px; padding-bottom: 10px;">
            <div class="tk-filtros" id="tkChips"></div>
        </div>
        <div class="table-responsive">
            <table class="tk-tabla">
                <thead>
                    <tr>
                        <th style="width: 90px;">Folio</th>
                        <th>Error</th>
                        <th style="width: 110px;">Prioridad</th>
                        <th style="width: 120px;">Estatus</th>
                        <th style="width: 190px;">Reportó</th>
                        <th style="width: 90px;"></th>
                    </tr>
                </thead>
                <tbody id="tkTabla">
                    <tr><td colspan="6" class="text-center py-4 text-muted">Cargando tickets...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Nuevo ticket --}}
<div class="modal fade" id="modalNuevoTicket" tabindex="-1" aria-labelledby="tituloNuevoTicket" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content tk-modal" id="formNuevoTicket" novalidate>
            <div class="tk-modal-head">
                <div>
                    <h5 class="tk-modal-title" id="tituloNuevoTicket">Reportar error</h5>
                    <p class="tk-modal-sub">Entre más claro el reporte, más rápido se corrige.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="tk-label" for="tkTitulo">Título <span class="req">*</span></label>
                        <input type="text" class="tk-campo" id="tkTitulo" name="titulo" maxlength="150" required
                               placeholder="Ej. En la captura del 2° trimestre salen materias del 1°">
                    </div>
                    <div class="col-md-6">
                        <label class="tk-label" for="tkModulo">Módulo <span class="req">*</span></label>
                        <select class="tk-campo" id="tkModulo" name="modulo" required>
                            <option value="">Selecciona...</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="tk-label" for="tkAfectado">Grupo, alumno o docente afectado</label>
                        <input type="text" class="tk-campo" id="tkAfectado" name="afectado" maxlength="150" placeholder="Ej. BGNE190726D">
                    </div>
                    <div class="col-12">
                        <span class="tk-label">Prioridad <span class="req">*</span></span>
                        <div class="tk-prioridades" role="radiogroup" aria-label="Prioridad">
                            <input type="radio" name="prioridad" id="tkP_BAJA" value="BAJA">
                            <label for="tkP_BAJA"><b>Baja</b>Detalle visual o texto; no estorba.</label>
                            <input type="radio" name="prioridad" id="tkP_MEDIA" value="MEDIA" checked>
                            <label for="tkP_MEDIA"><b>Media</b>Falla, pero hay otra forma de hacerlo.</label>
                            <input type="radio" name="prioridad" id="tkP_ALTA" value="ALTA">
                            <label for="tkP_ALTA"><b>Alta</b>No se puede hacer una tarea importante.</label>
                            <input type="radio" name="prioridad" id="tkP_CRITICA" value="CRITICA">
                            <label for="tkP_CRITICA"><b>Crítica</b>Datos incorrectos o el sistema no funciona.</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="tk-label" for="tkPasos">Pasos para reproducirlo <span class="req">*</span></label>
                        <textarea class="tk-campo tk-campo-corto" id="tkPasos" name="pasos" maxlength="5000" required
                                  placeholder="1. Entré a Alumnos&#10;2. Busqué al alumno y di clic en Editar&#10;3. Cambié la fecha y guardé"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="tk-label" for="tkEsperado">Qué esperabas que pasara</label>
                        <textarea class="tk-campo tk-campo-corto" id="tkEsperado" name="esperado" maxlength="5000"
                                  placeholder="Que se guardara la fecha que puse"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="tk-label" for="tkDescripcion">Qué pasó en realidad <span class="req">*</span></label>
                        <textarea class="tk-campo tk-campo-corto" id="tkDescripcion" name="descripcion" maxlength="5000" required
                                  placeholder="Se guardó un día antes"></textarea>
                    </div>
                    <div class="col-12">
                        <span class="tk-label">Capturas de pantalla</span>
                        <div class="tk-drop" id="tkDropNuevo" tabindex="0" role="button" aria-label="Agregar imágenes">
                            <i class="ti ti-photo-plus"></i> <b>Elige imágenes</b>, arrástralas aquí o pégalas con Ctrl+V
                        </div>
                        <input type="file" id="tkArchivosNuevo" accept="image/png,image/jpeg,image/webp,image/gif" multiple hidden>
                        <div class="tk-previas" id="tkPreviasNuevo"></div>
                        <div class="tk-ayuda">Hasta 6 imágenes de máximo 5 MB cada una.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="tk-btn" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="tk-btn tk-btn-primary" id="tkBtnEnviar"><i class="ti ti-send"></i> Enviar reporte</button>
            </div>
        </form>
    </div>
</div>

{{-- Detalle del ticket --}}
<div class="modal fade" id="modalDetalleTicket" tabindex="-1" aria-labelledby="tituloDetalleTicket" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content tk-modal">
            <div class="tk-modal-head">
                <div>
                    <h5 class="tk-modal-title" id="tituloDetalleTicket">Ticket</h5>
                    <p class="tk-modal-sub" id="subDetalleTicket"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="tkDetalleCuerpo">
                <div class="text-center py-4 text-muted">Cargando...</div>
            </div>
        </div>
    </div>
</div>

<script>
    window.TICKETS_CFG = {
        csrf: '{{ csrf_token() }}',
        esAdmin: @json($esAdmin),
        puedeCrear: @json(has_perm('tickets', 'crear')),
        usuario: @json((string) session('usuario')),
    };
</script>
<script src="{{ asset('js/tickets.js') }}?v={{ filemtime(public_path('js/tickets.js')) }}"></script>
@endsection

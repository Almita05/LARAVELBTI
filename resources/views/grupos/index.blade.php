@extends('layouts.app')

@section('content')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="{{ asset('css/estilosGrupos.css') }}">

<div class="page-container">

    <div class="page-header-standard">
        <div class="page-header-left">
            <a href="{{ url()->previous() }}" class="btn-regresar">
                <i class="ti ti-arrow-left"></i>
                Regresar
            </a>
            <h1 class="page-heading">
                {{ session('rol') === 'DOCENTE' ? 'Mis Grupos' : 'Grupos' }}
            </h1>
        </div>

        @if(session('rol') !== 'DOCENTE')
        <button type="button" class="btn-primary-saas" onclick="abrirModalGrupo()">
            <i class="ti ti-plus"></i>
            Alta grupo
        </button>
        @endif
    </div>

    <div class="glass-card">

        <div class="grupos-filter-bar" @if(session('rol') === 'DOCENTE') style="grid-template-columns: minmax(0, 32rem);" @endif>
            <!-- Buscador -->
            <div>
                @if(session('rol') === 'DOCENTE')
                <label class="grupos-filter-label" for="buscadorGrupos">Buscar por alumno o clave del grupo</label>
                <input type="search" id="buscadorGrupos" class="form-control-saas" placeholder="Nombre o número de control del alumno…" autocomplete="off">
                @else
                <label class="grupos-filter-label" for="buscadorGrupos">Buscar por Clave</label>
                <input type="text" id="buscadorGrupos" class="form-control-saas" placeholder="Ej. 1A-2026...">
                @endif
            </div>
            @if(session('rol') !== 'DOCENTE')
            <!-- CCT -->
            <div>
                <label class="grupos-filter-label" for="filtroCCT">CCT (Centro de Trabajo)</label>
                <select id="filtroCCT" class="form-select-saas">
                    <option value="">Todos los CCT</option>
                    <option value="3">BGNE</option>
                    <option value="2">BTI</option>
                    <option value="1">Informática y Computación</option>
                </select>
            </div>
            <!-- Día -->
            <div>
                <label class="grupos-filter-label" for="filtroDia">Día de Clase</label>
                <select id="filtroDia" class="form-select-saas">
                    <option value="">Cualquier día</option>
                    <option value="SABADO">Sábado</option>
                    <option value="DOMINGO">Domingo</option>
                    <option value="LUNES-VIERNES">Lunes-Viernes</option>
                </select>
            </div>
            <!-- Horario/Modalidad -->
            <div>
                <label class="grupos-filter-label" for="filtroHorario">Horario / Modalidad</label>
                <select id="filtroHorario" class="form-select-saas">
                    <option value="">Todas las modalidades</option>
                    <option value="MATUTINO">Matutino</option>
                    <option value="VESPERTINO">Vespertino</option>
                    <option value="SABADO MAÑANA">Sábado Mañana</option>
                    <option value="SABADO TARDE">Sábado Tarde</option>
                    <option value="DOMINGO MAÑANA">Domingo Mañana</option>
                    <option value="LIBRE">Libre</option>
                </select>
            </div>
            <!-- Estatus -->
            <div>
                <label class="grupos-filter-label" for="filtroStatus">Estatus</label>
                <select id="filtroStatus" class="form-select-saas">
                    <option value="">Todos los estatus</option>
                    <option value="ACTIVO" selected>Activo</option>
                    <option value="INACTIVO">Inactivo</option>
                </select>
            </div>
            @endif
        </div>

        <div class="table-responsive">
            <div id="loading" class="text-center py-4" style="display:none;">
                <div class="spinner-border text-secondary" role="status"></div>
            </div>

            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Clave</th>
                        <th>CCT</th>
                        <th>Semestre / Trimestre</th>
                        <th>Progreso Periodo</th>
                        @if(session('rol') === 'DOCENTE')
                        {{-- Docente: inicio y fin en una sola columna y sin estatus --}}
                        <th>Periodo</th>
                        @else
                        <th>Inicio Periodo</th>
                        <th>Fin Periodo</th>
                        <th>Estatus</th>
                        @endif
                        <th style="text-align: right; padding-right: 20px;">Acciones</th>
                    </tr>
                </thead>

                <tbody id="tablaGrupos"></tbody>
            </table>
        </div>
        <div class="glass-footer">
            <span id="infoGrupos" class="grupos-info-text"></span>
            <div id="paginacionGrupos"></div>
        </div>

    </div>
</div>
@endsection

<script>
const isDocente = @json(session('rol') === 'DOCENTE');
const routeBoletasBTI = @json(route('boletas_bti'));
const routeCapturaBGNE = @json(route('grupos.captura_calificaciones'));
let modoGrupo = 'crear';
let idGrupoActual = null;

function formatDateForInput(dateStr) {
    if (!dateStr) return '';

    // Si ya está en formato YYYY-MM-DD
    if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
        return dateStr;
    }

    // Si viene con hora "YYYY-MM-DD HH:MM:SS..."
    if (/^\d{4}-\d{2}-\d{2}\s/.test(dateStr)) {
        return dateStr.substring(0, 10);
    }

    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return '';

        // Si tiene formato GMT/UTC, obtenemos los valores UTC para evitar desfases de zona horaria
        if (dateStr.includes('GMT') || dateStr.endsWith('Z')) {
            const yyyy = d.getUTCFullYear();
            const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
            const dd = String(d.getUTCDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        } else {
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        }
    } catch (e) {
        return '';
    }
}

function setFormDisabled(disabled) {
    const form = document.getElementById('formGrupo');
    if (!form) return;
    if (form.clave) form.clave.disabled = disabled;
    if (form.fechaCreacion) form.fechaCreacion.disabled = disabled;
    if (form.fechaInicio) form.fechaInicio.disabled = disabled;
    if (form.fechaFin) form.fechaFin.disabled = disabled;
    if (form.id_centroTrabajo) form.id_centroTrabajo.disabled = disabled;
    if (form.id_planEstudios) form.id_planEstudios.disabled = disabled;
    if (form.id_tipoPeriodo) form.id_tipoPeriodo.disabled = disabled;
    if (form.id_nivel_academico) form.id_nivel_academico.disabled = disabled;
    if (form.modalidadHorario) form.modalidadHorario.disabled = disabled;
    if (form.statusGrupo) form.statusGrupo.disabled = disabled;
    if (form.modalidad_estudio) form.modalidad_estudio.disabled = disabled;
    const tipoInf = document.getElementById('selectTipoHorarioInf');
    if (tipoInf) tipoInf.disabled = disabled;
    const chk = document.getElementById('chkCalcularSemanas');
    if (chk) chk.disabled = disabled;
}

function cargarNivelesAcademicos(idCentroTrabajo, selectedNivelId = null) {
    const form = document.getElementById('formGrupo');
    if (!form || !form.id_nivel_academico) return Promise.resolve();
    const selectNivel = form.id_nivel_academico;

    if (!idCentroTrabajo) {
        selectNivel.innerHTML = '<option value="">Seleccione un centro de trabajo primero</option>';
        return Promise.resolve();
    }

    selectNivel.innerHTML = '<option value="">Cargando niveles académicos...</option>';

    return fetch(`/catalogos/niveles-academicos?idCentroTrabajo=${idCentroTrabajo}`)
        .then(res => res.json())
        .then(niveles => {
            selectNivel.innerHTML = '<option value="">Seleccione un nivel</option>';
            if (Array.isArray(niveles)) {
                niveles.forEach(n => {
                    const opt = document.createElement('option');
                    opt.value = n.id;
                    opt.textContent = `${n.nombre}`;
                    if (selectedNivelId && String(n.id) === String(selectedNivelId)) {
                        opt.selected = true;
                    }
                    selectNivel.appendChild(opt);
                });
                if (selectedNivelId) {
                    selectNivel.value = selectedNivelId;
                }
            }
        })
        .catch(err => {
            console.error('Error cargando niveles académicos:', err);
            selectNivel.innerHTML = '<option value="">Error al cargar niveles</option>';
        });
}

function initializeModalEvents(initialNivelId = null, selectedModalidad = null) {
    const form = document.getElementById('formGrupo');
    if (!form) return;

    const selectCt = form.id_centroTrabajo;
    const chkDiv = document.getElementById('divCalcularSemanas');
    const chk = document.getElementById('chkCalcularSemanas');
    const inputInicio = form.fechaInicio;
    const inputFin = form.fechaFin;
    const selectPeriodo = form.id_tipoPeriodo;
    const selectNivel = form.id_nivel_academico;

    if (!selectCt || !chkDiv || !chk || !inputInicio || !inputFin || !selectPeriodo || !selectNivel) return;

    // Modalidades de fin de semana (mismos valores que BGNE: el resto del sistema reconoce SABADO/DOMINGO)
    const esModalidadFinSemana = v => /S[AÁ]BADO|DOMINGO/i.test(v || '');
    const divTipoInf = document.getElementById('divTipoHorarioInf');
    const selectTipoInf = document.getElementById('selectTipoHorarioInf');

    // Función para cambiar las opciones de modalidad de horario según el CCT
    // (Informática y Computación: según el tipo de horario elegido, escolarizado o fin de semana)
    function ajustarModalidadHorario(isBgne, valorSeleccionado = null, isInf = false) {
        const selectModalidad = form.modalidadHorario;
        if (!selectModalidad) return;

        const valActual = valorSeleccionado || selectModalidad.value;

        if (divTipoInf) divTipoInf.style.display = isInf ? '' : 'none';
        if (isInf && selectTipoInf && valorSeleccionado) {
            selectTipoInf.value = esModalidadFinSemana(valorSeleccionado) ? 'FIN_SEMANA' : 'ESCOLARIZADO';
        }
        const finSemana = isBgne || (isInf && selectTipoInf && selectTipoInf.value === 'FIN_SEMANA');

        selectModalidad.innerHTML = '';
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = 'Seleccione una modalidad';
        selectModalidad.appendChild(defaultOpt);

        if (finSemana) {
            const opcionesBgne = [
                { value: 'SABADO MAÑANA', text: 'SÁBADO MAÑANA' },
                { value: 'SABADO TARDE', text: 'SÁBADO TARDE' },
                { value: 'DOMINGO MAÑANA', text: 'DOMINGO MAÑANA' }
            ];
            opcionesBgne.forEach(opt => {
                const el = document.createElement('option');
                el.value = opt.value;
                el.textContent = opt.text;
                if (opt.value === valActual) {
                    el.selected = true;
                }
                selectModalidad.appendChild(el);
            });
        } else {
            const opcionesStandard = [
                { value: 'MATUTINO', text: 'MATUTINO' },
                { value: 'VESPERTINO', text: 'VESPERTINO' },
                { value: 'LIBRE', text: 'LIBRE' }
            ];
            opcionesStandard.forEach(opt => {
                const el = document.createElement('option');
                el.value = opt.value;
                el.textContent = opt.text;
                if (opt.value === valActual) {
                    el.selected = true;
                }
                selectModalidad.appendChild(el);
            });
        }
    }

    // Función para validar y ajustar según el CT seleccionado
    function checkCt(showAlert = false, nivelIdToSelect = null) {
        const selectedOption = selectCt.options[selectCt.selectedIndex];
        if (!selectedOption || !selectCt.value) {
            selectNivel.innerHTML = '<option value="">Seleccione un centro de trabajo primero</option>';
            chkDiv.style.display = 'none';
            chk.checked = false;
            inputFin.readOnly = false;
            selectPeriodo.disabled = false;
            return;
        }

        const ctNombre = (selectedOption.dataset.nombre || selectedOption.textContent || '').toUpperCase();
        const idPeriodo = selectedOption.dataset.idPeriodo;
        const isBgne = ctNombre.includes('BGNE') || String(selectCt.value) === '3';
        const isInf = ctNombre.includes('INFORM') || String(selectCt.value) === '1';

        // Auto-seleccionar Tipo de Periodo según el Centro de Trabajo
        if (idPeriodo) {
            selectPeriodo.value = idPeriodo;
        } else if (isBgne) {
            const optionTrimestral = Array.from(selectPeriodo.options).find(opt => 
                opt.textContent.toUpperCase().includes('TRIMESTRAL')
            );
            if (optionTrimestral) selectPeriodo.value = optionTrimestral.value;
        }

        if (isBgne) {
            chkDiv.style.display = 'block';
            selectPeriodo.disabled = true;

            if (showAlert) {
                Swal.fire({
                    title: 'Ajuste Automático',
                    text: 'Al ser un Centro de Trabajo BGNE, el tipo de periodo se ha configurado forzosamente como TRIMESTRAL.',
                    icon: 'info',
                    confirmButtonColor: 'var(--color-brand-700)'
                });
            }
        } else {
            chkDiv.style.display = 'none';
            chk.checked = false;
            inputFin.readOnly = false;
            selectPeriodo.disabled = false;
        }

        // Modalidad de estudio: online solo existe en BGNE; los demás grupos son presenciales
        const divModEstudio = document.getElementById('divModalidadEstudioGrupo');
        if (divModEstudio) divModEstudio.style.display = isBgne ? '' : 'none';
        if (!isBgne && form.modalidad_estudio) form.modalidad_estudio.value = 'PRESENCIAL';

        // Cargar dinámicamente las modalidades del horario
        const valActual = selectedModalidad || (form.modalidadHorario ? form.modalidadHorario.value : null);
        ajustarModalidadHorario(isBgne, valActual, isInf);

        // Cargar dinámicamente los niveles académicos del CCT (Semestre para BTI / Trimestre para BGNE)
        cargarNivelesAcademicos(selectCt.value, nivelIdToSelect);
    }

    // Función para calcular y autocompletar la fecha de finalización (78 semanas)
    function calculateEndDate() {
        if (chk.checked && inputInicio.value) {
            const startParts = inputInicio.value.split('-');
            if (startParts.length === 3) {
                // Crear fecha local de forma segura
                const start = new Date(startParts[0], startParts[1] - 1, startParts[2]);
                // 77 semanas * 7 días = 539 días desde la fecha de inicio
                const end = new Date(start.getTime() + (77 * 7 * 24 * 60 * 60 * 1000));

                const yyyy = end.getFullYear();
                const mm = String(end.getMonth() + 1).padStart(2, '0');
                const dd = String(end.getDate()).padStart(2, '0');

                inputFin.value = `${yyyy}-${mm}-${dd}`;
                inputFin.readOnly = true;
            }
        } else {
            inputFin.readOnly = false;
        }
    }

    selectCt.addEventListener('change', () => {
        checkCt(true, null);
        calculateEndDate();
    });

    // Informática y Computación: al cambiar entre escolarizado y fin de semana se recargan las modalidades
    if (selectTipoInf) {
        selectTipoInf.onchange = () => ajustarModalidadHorario(false, null, true);
    }

    selectPeriodo.addEventListener('change', () => {
        if (selectPeriodo.value && !selectCt.value) {
            fetch(`/catalogos/niveles-academicos?idTipoPeriodo=${selectPeriodo.value}`)
                .then(res => res.json())
                .then(niveles => {
                    selectNivel.innerHTML = '<option value="">Seleccione un nivel</option>';
                    if (Array.isArray(niveles)) {
                        niveles.forEach(n => {
                            const opt = document.createElement('option');
                            opt.value = n.id;
                            opt.textContent = `${n.nombre}`;
                            selectNivel.appendChild(opt);
                        });
                    }
                });
        }
    });

    chk.addEventListener('change', calculateEndDate);
    inputInicio.addEventListener('change', calculateEndDate);
    inputInicio.addEventListener('input', calculateEndDate);

    // Inicializar para cuando los valores ya estén pre-cargados (sin alerta)
    checkCt(false, initialNivelId);

    // Auto-detectar si ya tiene 78 semanas asignadas para marcar el checkbox
    if (inputInicio.value && inputFin.value) {
        const startParts = inputInicio.value.split('-');
        const endParts = inputFin.value.split('-');
        if (startParts.length === 3 && endParts.length === 3) {
            const start = new Date(startParts[0], startParts[1] - 1, startParts[2]);
            const end = new Date(endParts[0], endParts[1] - 1, endParts[2]);
            const diffTime = Math.abs(end.getTime() - start.getTime());
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            if (diffDays === 539) {
                chk.checked = true;
                inputFin.readOnly = true;
            }
        }
    }
}

function abrirModalGrupo() {
    modoGrupo = 'crear';
    idGrupoActual = null;

    fetch('/grupos/modalAlta')
        .then(res => res.text())
        .then(html => {
            document.getElementById('contenedorModal').innerHTML = html;
            setFormDisabled(false);

            // Auto-fill today's local date in fechaCreacion
            const form = document.getElementById('formGrupo');
            if (form) {
                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                form.fechaCreacion.value = `${yyyy}-${mm}-${dd}`;
            }

            initializeModalEvents();

            let modal = new bootstrap.Modal(document.getElementById('modalGrupo'));
            modal.show();
        });
}
document.addEventListener("DOMContentLoaded", function() {

    let grupos = [];
    let search = '';
    let pagina = 1;

    function cargarGrupos() {

        document.getElementById('loading').style.display = 'block';

        // Los docentes no tienen filtros: solo ven sus grupos activos
        const valor = (id, porDefecto = '') => { const el = document.getElementById(id); return el ? el.value : porDefecto; };
        const cct = valor('filtroCCT');
        const dia = valor('filtroDia');
        const horario = valor('filtroHorario');
        const status = valor('filtroStatus', 'ACTIVO');

        let query = `/grupos/lista?page=${pagina}&search=${encodeURIComponent(search)}`;
        if (cct) query += `&id_centro_trabajo=${cct}`;
        if (dia) query += `&dia=${encodeURIComponent(dia)}`;
        if (horario) query += `&modalidad_horario=${encodeURIComponent(horario)}`;
        if (status) query += `&status_grupo=${status}`;

        fetch(query)
            .then(res => res.json())
            .then(res => {
                grupos = res.data;
                renderTabla();
                renderPaginacion(res);
            })
            .finally(() => {
                document.getElementById('loading').style.display = 'none';
            });
    }

    let esperaBusqueda;
    document.getElementById('buscadorGrupos').addEventListener('input', (e) => {
        clearTimeout(esperaBusqueda);
        esperaBusqueda = setTimeout(() => {
            search = e.target.value.trim().toLowerCase();
            pagina = 1;
            cargarGrupos();
        }, 300);
    });

    ['filtroCCT', 'filtroDia', 'filtroHorario', 'filtroStatus'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', resetAndCargar);
    });

    function resetAndCargar() {
        pagina = 1;
        cargarGrupos();
    }

    function formatearFecha(fecha) {
        if (!fecha) return '—';
        const str = formatDateForInput(fecha);
        const parts = str.split('-');
        if (parts.length === 3) {
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }
        return new Date(fecha).toLocaleDateString('es-MX');
    }

    function calcularProgresoPeriodo(g) {
        if (!g.fechaInicio) return { percent: 0, nivelText: '', inicioPeriodo: '—', finPeriodo: '—' };

        const parseToUTCDate = (dateVal) => {
            if (!dateVal) return null;
            if (dateVal instanceof Date) {
                return new Date(Date.UTC(dateVal.getFullYear(), dateVal.getMonth(), dateVal.getDate()));
            }
            const dateStr = String(dateVal).trim();
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateStr) || /^\d{4}-\d{2}-\d{2}\s/.test(dateStr)) {
                const parts = dateStr.substring(0, 10).split('-');
                return new Date(Date.UTC(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2])));
            }
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return null;
            if (dateStr.includes('GMT') || dateStr.endsWith('Z')) {
                return new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth(), d.getUTCDate()));
            } else {
                return new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
            }
        };

        let periodStartDate = parseToUTCDate(g.fechaInicio);
        if (!periodStartDate) return { percent: 0, nivelText: '', inicioPeriodo: '—', finPeriodo: '—' };

        let idTipoPeriodo = g.id_tipoPeriodo;
        let idNivelActualDb = g.id_nivel_academico;

        if (idTipoPeriodo === null || idTipoPeriodo === undefined) {
            if (idNivelActualDb !== null && idNivelActualDb >= 7) {
                idTipoPeriodo = 1; // SEMESTRAL
            } else {
                idTipoPeriodo = 2; // TRIMESTRAL (default)
            }
        }

        const isTrimestral = idTipoPeriodo === 2;
        const periodLabel = isTrimestral ? "Trim." : "Sem.";

        const now = new Date();
        const todayUTC = new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate()));

        const toDMY = (d) => {
            if (!d || isNaN(d.getTime())) return '—';
            const dd = String(d.getUTCDate()).padStart(2, '0');
            const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
            const yyyy = d.getUTCFullYear();
            return `${dd}/${mm}/${yyyy}`;
        };

        let periodEndDate;

        if (!isTrimestral) {
            // LÓGICA SEMESTRAL (Escolarizado / BTI)
            let currentSemester = 1;
            if (idNivelActualDb !== null && idNivelActualDb !== undefined && idNivelActualDb >= 7) {
                currentSemester = idNivelActualDb - 6;
            }

            periodEndDate = parseToUTCDate(g.fechaFin);
            
            if (!periodEndDate) {
                // Fallback si no tiene fechaFin
                const startYear = periodStartDate.getUTCFullYear();
                const isFall = (currentSemester % 2 !== 0);
                let periodYear = startYear;
                if (isFall) {
                    periodYear = startYear + Math.floor((currentSemester - 1) / 2);
                } else {
                    periodYear = startYear + Math.floor(currentSemester / 2);
                }
                if (isFall) {
                    periodStartDate = new Date(Date.UTC(periodYear, 7, 1)); // 1 de Agosto
                    periodEndDate = new Date(Date.UTC(periodYear, 11, 31)); // 31 de Diciembre
                } else {
                    periodStartDate = new Date(Date.UTC(periodYear, 1, 1)); // 1 de Febrero
                    periodEndDate = new Date(Date.UTC(periodYear, 6, 31)); // 31 de Julio
                }
            }

            // Porcentaje de progreso
            let percent = 0;
            if (todayUTC.getTime() >= periodEndDate.getTime()) {
                percent = 100;
            } else if (todayUTC.getTime() <= periodStartDate.getTime()) {
                percent = 0;
            } else {
                const total = periodEndDate.getTime() - periodStartDate.getTime();
                const elapsed = todayUTC.getTime() - periodStartDate.getTime();
                percent = Math.round((elapsed / total) * 100);
                percent = Math.max(0, Math.min(100, percent));
            }

            return {
                percent: percent,
                nivelText: `${currentSemester}° ${periodLabel}`,
                inicioPeriodo: toDMY(periodStartDate),
                finPeriodo: toDMY(periodEndDate)
            };
        }

        // LÓGICA TRIMESTRAL (BGNE)
        let currentTrimestre = (idNivelActualDb !== null && idNivelActualDb !== undefined && idNivelActualDb >= 1 && idNivelActualDb <= 6) ? idNivelActualDb : 1;

        if (g.fechaInicioNivel && g.fechaFinNivel) {
            const parsedStart = parseToUTCDate(g.fechaInicioNivel);
            const parsedEnd = parseToUTCDate(g.fechaFinNivel);
            if (parsedStart && parsedEnd) {
                periodStartDate = parsedStart;
                periodEndDate = parsedEnd;
            }
        } else {
            let fInicio = new Date(periodStartDate.getTime());
            let fFin = new Date(fInicio.getTime() + (12 * 7 * 24 * 60 * 60 * 1000));
            let lvlCalculado = 1;

            while (true) {
                fFin = new Date(fInicio.getTime() + (12 * 7 * 24 * 60 * 60 * 1000));
                if (todayUTC.getTime() <= fFin.getTime() || lvlCalculado >= 6) {
                    break;
                }
                fInicio = new Date(fFin.getTime() + (7 * 24 * 60 * 60 * 1000));
                lvlCalculado++;
            }

            if (lvlCalculado > currentTrimestre) {
                currentTrimestre = lvlCalculado;
                periodStartDate = fInicio;
                periodEndDate = fFin;
            } else {
                const weeksOffset = (currentTrimestre - 1) * 13;
                periodStartDate = new Date(periodStartDate.getTime() + (weeksOffset * 7 * 24 * 60 * 60 * 1000));
                periodEndDate = new Date(periodStartDate.getTime() + (12 * 7 * 24 * 60 * 60 * 1000));
            }
        }

        // Limitar a fechaFin oficial si existe
        const groupEndDate = parseToUTCDate(g.fechaFin);
        if (groupEndDate && periodEndDate.getTime() > groupEndDate.getTime()) {
            periodEndDate = groupEndDate;
        }

        // Porcentaje de progreso
        let percent = 0;
        if (todayUTC.getTime() >= periodEndDate.getTime()) {
            percent = 100;
        } else if (todayUTC.getTime() <= periodStartDate.getTime()) {
            percent = 0;
        } else {
            const total = periodEndDate.getTime() - periodStartDate.getTime();
            const elapsed = todayUTC.getTime() - periodStartDate.getTime();
            percent = Math.round((elapsed / total) * 100);
            percent = Math.max(0, Math.min(100, percent));
        }

        return {
            percent: percent,
            currentNivel: currentTrimestre,
            nivelText: `${currentTrimestre}° ${periodLabel}`,
            inicioPeriodo: toDMY(periodStartDate),
            finPeriodo: toDMY(periodEndDate)
        };
    }

    function renderTabla() {

        if (!grupos.length) {
            document.getElementById('tablaGrupos').innerHTML = `
                <tr>
                    <td colspan="${isDocente ? 6 : 8}" class="text-center py-4 text-muted" style="font-size: 0.875rem;">
                        No se encontraron grupos
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';

        grupos.forEach(grupo => {
            const status = (grupo.statusGrupo || 'ACTIVO').toUpperCase();
            const isActivo = status === 'ACTIVO';
            const statusBadge = isActivo
                ? `<span class="badge-soft badge-soft-success"><span class="badge-dot"></span>Activo</span>`
                : `<span class="badge-soft badge-soft-danger"><span class="badge-dot"></span>Inactivo</span>`;

            let cctBadge = '';
            if (grupo.id_centroTrabajo === 2) {
                cctBadge = `<span class="badge-soft badge-soft-bti">BTI</span>`;
            } else if (grupo.id_centroTrabajo === 3) {
                cctBadge = `<span class="badge-soft badge-soft-bgne">BGNE</span>`;
            } else if (grupo.id_centroTrabajo === 1) {
                cctBadge = `<span class="badge-soft badge-soft-inf">Informática y Computación</span>`;
            } else {
                cctBadge = `<span class="badge-soft badge-soft-inf">${grupo.nombreCentroTrabajo || '—'}</span>`;
            }

            const progreso = calcularProgresoPeriodo(grupo);
            const nivelNombre = grupo.nombre_nivel || (progreso.currentNivel ? (progreso.currentNivel <= 6 ? `${progreso.currentNivel}° Trimestre` : `${progreso.currentNivel - 6}° Semestre`) : (grupo.id_nivel_academico ? (grupo.id_nivel_academico <= 6 ? `${grupo.id_nivel_academico}° Trimestre` : `${grupo.id_nivel_academico - 6}° Semestre`) : '—'));

            // Docente: las tres opciones a la vista, solo con ícono; al pasar el cursor se indica qué hace cada una
            const menuOpcionesDocente = `
                <a class="btn-ghost-icon" href="/grupos/${grupo.id}/alumnos" title="Ver los alumnos del grupo" aria-label="Ver los alumnos del grupo">
                    <i class="ti ti-users"></i>
                </a>
                <a class="btn-ghost-icon" href="${routeCapturaBGNE}" title="Capturar calificaciones" aria-label="Capturar calificaciones">
                    <i class="ti ti-notes"></i>
                </a>
                <a class="btn-ghost-icon" href="/asistencias_alumnos/grupo/${grupo.id}" title="Pasar lista" aria-label="Pasar lista">
                    <i class="ti ti-calendar-check"></i>
                </a>
            `;

            const menuOpcionesAdmin = `
                <div class="dropdown d-inline-block">
                    <button type="button" class="btn-ghost-icon" data-bs-toggle="dropdown" data-bs-strategy="fixed" aria-expanded="false" title="Más opciones">
                        <i class="ti ti-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <a class="dropdown-item" href="/grupos/${grupo.id}/alumnos">
                                <i class="ti ti-users"></i>
                                <span>Alumnos del grupo</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="${routeCapturaBGNE}">
                                <i class="ti ti-notes"></i>
                                <span>Captura calificaciones</span>
                            </a>
                        </li>
                        ${Number(grupo.id_centroTrabajo) === 2 ? '' : `<li>
                            <button type="button" class="dropdown-item" onclick="abrirModalAsistenciasGrupo(${grupo.id}, '${grupo.clave}', ${grupo.id_centroTrabajo}, ${grupo.id_nivel_academico || 7})">
                                <i class="ti ti-calendar-stats"></i>
                                <span>Capturar asistencias</span>
                            </button>
                        </li>`}
                        <li><hr class="dropdown-divider my-1" style="border-color: #F1F5F9;"></li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="verGrupo(${grupo.id})">
                                <i class="ti ti-eye"></i>
                                <span>Ver detalles</span>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="editarGrupo(${grupo.id})">
                                <i class="ti ti-edit"></i>
                                <span>Editar grupo</span>
                            </button>
                        </li>
                        <li><hr class="dropdown-divider my-1" style="border-color: #F1F5F9;"></li>
                        <li>
                            <button type="button" class="dropdown-item text-danger" onclick="confirmarEliminarGrupo(${grupo.id})">
                                <i class="ti ti-trash"></i>
                                <span>Eliminar grupo</span>
                            </button>
                        </li>
                    </ul>
                </div>
            `;

            let actionButtons = '';
            if (isDocente) {
                // El docente no necesita "Ver detalles" (ojo): solo el menú de opciones
                actionButtons = menuOpcionesDocente;
            } else {
                actionButtons = `
                    <button type="button" class="btn-ghost-icon" onclick="verGrupo(${grupo.id})" title="Detalles del grupo">
                        <i class="ti ti-eye"></i>
                    </button>
                    <button type="button" class="btn-ghost-icon" onclick="editarGrupo(${grupo.id})" title="Editar grupo">
                        <i class="ti ti-edit"></i>
                    </button>
                    <button type="button" class="btn-ghost-icon btn-ghost-danger" onclick="confirmarEliminarGrupo(${grupo.id})" title="Eliminar grupo">
                        <i class="ti ti-trash"></i>
                    </button>
                    ${menuOpcionesAdmin}
                `;
            }

            const progresoHtml = `
                <div class="progress-periodo-container" title="Periodo: ${progreso.inicioPeriodo} - ${progreso.finPeriodo}">
                    <div class="progress-periodo-track">
                        <div class="progress-periodo-bar" style="width: ${progreso.percent}%;"></div>
                    </div>
                    <span class="progress-periodo-val">${progreso.percent}%</span>
                </div>
            `;

            html += `
                <tr>
                    <td><span class="clave-mono">${grupo.clave}</span></td>
                    <td>${cctBadge}${grupo.modalidad_estudio === 'ONLINE' ? ' <span class="badge-soft badge-online" title="Todos los alumnos de este grupo cursan en línea">Online</span>' : ''}</td>
                    <td><span class="badge-soft badge-soft-inf">${nivelNombre}</span></td>
                    <td>${progresoHtml}</td>
                    ${isDocente
                        ? `<td><span style="font-size: 0.8125rem; color: var(--text-secondary); white-space: nowrap;" title="Grupo: ${formatearFecha(grupo.fechaInicio)} – ${formatearFecha(grupo.fechaFin)}">${progreso.inicioPeriodo} – ${progreso.finPeriodo}</span></td>`
                        : `<td><span style="font-size: 0.8125rem; color: var(--text-secondary);" title="Inicio del grupo: ${formatearFecha(grupo.fechaInicio)}">${progreso.inicioPeriodo}</span></td>
                    <td><span style="font-size: 0.8125rem; color: var(--text-secondary);" title="Fin del grupo: ${formatearFecha(grupo.fechaFin)}">${progreso.finPeriodo}</span></td>
                    <td>${statusBadge}</td>`}
                    <td style="text-align: right; padding-right: 20px;">
                        <div class="actions-cell" style="justify-content: flex-end;">${actionButtons}</div>
                    </td>
                </tr>
            `;
        });

        document.getElementById('tablaGrupos').innerHTML = html;
    }

    window.editarGrupo = function(id) {
        modoGrupo = 'editar';
        idGrupoActual = id;

        fetch('/grupos/modalAlta')
            .then(res => res.text())
            .then(html => {
                document.getElementById('contenedorModal').innerHTML = html;

                fetch(`/grupos/${id}`)
                    .then(res => res.json())
                    .then(resp => {
                        if (resp.success && resp.data) {
                            const g = resp.data;
                            const form = document.getElementById('formGrupo');

                            setFormDisabled(false);

                            form.clave.value = g.clave || '';
                            form.fechaCreacion.value = formatDateForInput(g.fechaCreacion);
                            form.fechaInicio.value = formatDateForInput(g.fechaInicio);
                            form.fechaFin.value = formatDateForInput(g.fechaFin);
                            form.id_centroTrabajo.value = g.id_centroTrabajo || '';
                            form.id_planEstudios.value = g.id_planEstudios || '';
                            form.id_tipoPeriodo.value = g.id_tipoPeriodo || '';
                            form.modalidadHorario.value = g.modalidadHorario || '';
                            if (form.statusGrupo) form.statusGrupo.value = g.statusGrupo || 'ACTIVO';
                            if (form.modalidad_estudio) form.modalidad_estudio.value = g.modalidad_estudio || 'PRESENCIAL';

                            initializeModalEvents(g.id_nivel_academico, g.modalidadHorario);

                            document.querySelector('.modal-title').textContent = 'Editar Grupo';
                            const submitBtn = document.querySelector(
                                '#formGrupo button[type="submit"]');
                            if (submitBtn) {
                                submitBtn.textContent = 'Actualizar';
                                submitBtn.className = 'btn btn-primary';
                            }

                            let modal = new bootstrap.Modal(document.getElementById('modalGrupo'));
                            modal.show();
                        } else {
                            alert('Error al cargar los detalles del grupo.');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Error al cargar los detalles del grupo.');
                    });
            });
    };

    window.verGrupo = function(id) {
        modoGrupo = 'ver';
        idGrupoActual = id;

        fetch('/grupos/modalAlta')
            .then(res => res.text())
            .then(html => {

                document.getElementById('contenedorModal').innerHTML = html;

                fetch(`/grupos/${id}`)
                    .then(res => res.json())
                    .then(resp => {

                        if (resp.success && resp.data) {

                            const g = resp.data;
                            const form = document.getElementById('formGrupo');

                            form.clave.value = g.clave || '';
                            form.fechaInicio.value = formatDateForInput(g.fechaInicio);
                            form.fechaFin.value = formatDateForInput(g.fechaFin);
                            form.id_centroTrabajo.value = g.id_centroTrabajo || '';
                            form.id_planEstudios.value = g.id_planEstudios || '';
                            form.id_tipoPeriodo.value = g.id_tipoPeriodo || '';
                            form.modalidadHorario.value = g.modalidadHorario || '';
                            if (form.statusGrupo) form.statusGrupo.value = g.statusGrupo || 'ACTIVO';
                            if (form.modalidad_estudio) form.modalidad_estudio.value = g.modalidad_estudio || 'PRESENCIAL';

                            initializeModalEvents(g.id_nivel_academico, g.modalidadHorario);
                            setFormDisabled(true);

                            document.querySelector('.modal-title').textContent =
                                'Detalles del Grupo';

                            const submitBtn = document.querySelector(
                                '#formGrupo button[type="submit"]'
                            );

                            if (submitBtn) {
                                submitBtn.style.display = 'none';
                            }

                            let modal = new bootstrap.Modal(
                                document.getElementById('modalGrupo')
                            );

                            modal.show();

                        } else {

                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Error al cargar los detalles del grupo.',
                                confirmButtonColor: 'var(--color-brand-500)'
                            });

                        }

                    })
                    .catch(err => {

                        console.error(err);

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al cargar los detalles del grupo.',
                            confirmButtonColor: 'var(--color-brand-500)'
                        });

                    });

            });
    };

    window.confirmarEliminarGrupo = function(id) {
        Swal.fire({
            title: '¿Deseas eliminar este grupo?',
            text: 'Esta acción eliminará el grupo, sus horarios y la relación con los alumnos de forma permanente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#E53935',
            cancelButtonColor: '#cbd5e1',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/grupos/${id}`, {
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
                            confirmButtonColor: 'var(--color-brand-500)'
                        });
                        cargarGrupos();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Error al eliminar el grupo.',
                            confirmButtonColor: 'var(--color-brand-500)'
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error de red al intentar eliminar el grupo.',
                        confirmButtonColor: 'var(--color-brand-500)'
                    });
                });
            }
        });
    };

    function renderPaginacion(data) {
        let html = '';

        html += `
            <button type="button" class="btn-pagination-saas"
                ${data.page === 1 ? 'disabled' : ''}
                onclick="cambiarPagina(${data.page - 1})">
                <i class="ti ti-chevron-left" style="font-size: 16px;"></i> Anterior
            </button>
        `;

        html += `
            <span class="pagination-page-label">
                Página <strong>${data.page}</strong> de <strong>${data.total_pages}</strong>
            </span>
        `;

        html += `
            <button type="button" class="btn-pagination-saas"
                ${data.page === data.total_pages ? 'disabled' : ''}
                onclick="cambiarPagina(${data.page + 1})">
                Siguiente <i class="ti ti-chevron-right" style="font-size: 16px;"></i>
            </button>
        `;

        document.getElementById('paginacionGrupos').innerHTML = html;
        document.getElementById('infoGrupos').innerText = `Total de grupos: ${data.total}`;
    }

    window.cambiarPagina = function(p) {
        pagina = p;
        cargarGrupos();
    }

    // Form submission for creating/editing group (delegated to index page since AJAX HTML script doesn't auto-evaluate)

    document.addEventListener('submit', function(e) {
        if (e.target.id === 'formGrupo') {
            e.preventDefault();

            let formData = new FormData(e.target);
            let data = Object.fromEntries(formData.entries());

            // Si id_tipoPeriodo está deshabilitado en el form (por ser BGNE),
            // FormData no lo captura. Lo recuperamos manualmente.
            if (e.target.id_tipoPeriodo && e.target.id_tipoPeriodo.disabled) {
                data.id_tipoPeriodo = e.target.id_tipoPeriodo.value;
            }

            const url = modoGrupo === 'editar' ?
                `/grupos/${idGrupoActual}` :
                '/grupos';

            const method = modoGrupo === 'editar' ?
                'PUT' :
                'POST';

            fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(data)
                })
                .then(async res => {
                    const isJson = res.headers.get('content-type')?.includes(
                        'application/json');
                    const resData = isJson ? await res.json() : null;

                    if (!res.ok) {
                        throw new Error(
                            resData?.message ||
                            'Error al guardar el grupo en el servidor backend'
                        );
                    }

                    return resData;
                })
                .then(res => {

                    // SWEET ALERT DE ÉXITO
                    Swal.fire({
                        icon: 'success',
                        title: modoGrupo === 'editar' ?
                            '¡Grupo actualizado!' : '¡Grupo guardado!',
                        text: modoGrupo === 'editar' ?
                            'El grupo se actualizó correctamente.' :
                            'El grupo se guardó correctamente.',
                        confirmButtonColor: 'var(--color-brand-500)',
                        confirmButtonText: 'Aceptar'
                    });

                    let modalEl = document.getElementById('modalGrupo');
                    let modal = bootstrap.Modal.getInstance(modalEl);

                    if (modal) {
                        modal.hide();
                    }

                    // Remove modal backdrop if any remains
                    const backdrop = document.querySelector('.modal-backdrop');

                    if (backdrop) {
                        backdrop.remove();
                    }

                    cargarGrupos();
                })
                .catch(err => {

                    // SWEET ALERT DE ERROR
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al guardar',
                        text: err.message,
                        confirmButtonColor: 'var(--color-brand-500)',
                        confirmButtonText: 'Aceptar'
                    });

                });
        }
    });


    // INIT
    cargarGrupos();

});
</script>



<!-- MODAL: CAPTURA DE ASISTENCIAS POR SEMESTRE / GRUPO -->
<div class="modal fade" id="modalCapturaAsistenciasGrupo" tabindex="-1" aria-labelledby="modalCapturaAsistenciasLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0" style="border-radius: 0; overflow: hidden;">
            <div class="modal-header" style="padding: 16px 24px;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalCapturaAsistenciasLabel">
                        <i class="ti ti-calendar-check me-2" style="color: var(--color-brand-700);"></i>Captura de Asistencias del Periodo
                    </h5>
                    <small class="text-muted">Grupo: <strong id="lblAsistenciasGrupoClave" class="text-dark">---</strong></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4" style="background: #f8fafc;">
                <!-- Controles -->
                <div class="card p-3 border-0 shadow-sm mb-3" style="border-radius: 0; background: #ffffff;">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-slate-700 fs-7 mb-1">
                                <i class="ti ti-school me-1"></i>Periodo / Semestre:
                            </label>
                            <select id="selSemestreAsistenciasGrupo" class="form-select" onchange="recargarAlumnosAsistenciasModal()">
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-slate-700 fs-7 mb-1">
                                <i class="ti ti-calendar-event me-1"></i>Clases Impartidas (Hubieron):
                            </label>
                            <input type="number" id="inpTotalClasesGlobal" class="form-control" placeholder="Ej. 50" min="0">
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100 fw-bold" onclick="aplicarTotalClasesATodos()">
                                <i class="ti ti-refresh me-1"></i> Aplicar a todos
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabla de alumnos -->
                <div class="card border-0 shadow-sm" style="border-radius: 0; overflow: hidden; background: #ffffff;">
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-hover align-middle mb-0" id="tablaAsistenciasGrupoModal">
                            <thead style="background: #e2e8f0; font-size: 0.8rem; text-transform: uppercase;" class="sticky-top">
                                <tr>
                                    <th class="text-center" style="width: 45px;">#</th>
                                    <th style="width: 140px;">Matrícula</th>
                                    <th>Nombre del Alumno</th>
                                    <th class="text-center" style="width: 130px;">Clases que Hubieron</th>
                                    <th class="text-center" style="width: 130px;">Asistencias que Tuvo</th>
                                    <th class="text-center" style="width: 100px;">% Asistencia</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyAsistenciasGrupoModal">
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="ti ti-loader-2 ti-spin me-2"></i>Cargando alumnos...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top d-flex justify-content-between p-3">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary px-4 fw-bold" id="btnGuardarAsistenciasModal" onclick="guardarAsistenciasGrupoModal()" style="background: var(--color-brand-700); border-color: var(--color-brand-700);">
                    <i class="ti ti-device-floppy me-1"></i> Guardar Asistencias
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let grupoAsistenciasActual = null;

function abrirModalAsistenciasGrupo(idGrupo, claveGrupo, idCct, idNivelActivo) {
    grupoAsistenciasActual = {
        id: idGrupo,
        clave: claveGrupo,
        idCct: idCct,
        idNivelActivo: idNivelActivo
    };

    const lbl = document.getElementById('lblAsistenciasGrupoClave');
    if (lbl) lbl.innerText = claveGrupo;

    const select = document.getElementById('selSemestreAsistenciasGrupo');
    if (select) {
        select.innerHTML = '';
        const isSemestral = (idCct === 2 || (claveGrupo && (claveGrupo.includes('BTI') || claveGrupo.includes('LV'))));

        if (isSemestral) {
            const semestres = [
                { id: 7, nombre: '1er Semestre' },
                { id: 8, nombre: '2° Semestre' },
                { id: 9, nombre: '3er Semestre' },
                { id: 10, nombre: '4° Semestre' },
                { id: 11, nombre: '5to Semestre' },
                { id: 12, nombre: '6to Semestre' }
            ];
            semestres.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.nombre;
                if (s.id === idNivelActivo) opt.selected = true;
                select.appendChild(opt);
            });
        } else {
            const trimestres = [
                { id: 1, nombre: '1er Trimestre' },
                { id: 2, nombre: '2° Trimestre' },
                { id: 3, nombre: '3er Trimestre' },
                { id: 4, nombre: '4to Trimestre' },
                { id: 5, nombre: '5to Trimestre' },
                { id: 6, nombre: '6to Trimestre' }
            ];
            trimestres.forEach(t => {
                const opt = document.createElement('option');
                opt.value = t.id;
                opt.textContent = t.nombre;
                if (t.id === idNivelActivo) opt.selected = true;
                select.appendChild(opt);
            });
        }
    }

    let modalEl = document.getElementById('modalCapturaAsistenciasGrupo');
    if (modalEl) {
        let modal = bootstrap.Modal.getInstance(modalEl);
        if (!modal) modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    recargarAlumnosAsistenciasModal();
}

function recargarAlumnosAsistenciasModal() {
    if (!grupoAsistenciasActual) return;
    const tbody = document.getElementById('tbodyAsistenciasGrupoModal');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><i class="ti ti-loader-2 ti-spin me-2 text-indigo"></i>Cargando lista de alumnos...</td></tr>`;

    const idNivel = document.getElementById('selSemestreAsistenciasGrupo') ? document.getElementById('selSemestreAsistenciasGrupo').value : 7;

    fetch(`/grupos/${grupoAsistenciasActual.id}/asistencias-semestre?id_nivel_academico=${idNivel}`)
        .then(r => r.json())
        .then(resp => {
            const alumnos = resp.alumnos || [];
            if (!alumnos.length) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">No hay alumnos inscritos en este grupo.</td></tr>`;
                return;
            }

            let html = '';
            alumnos.forEach((al, idx) => {
                const totVal = al.total_asistencias !== null && al.total_asistencias !== undefined ? al.total_asistencias : '';
                const asistVal = al.asistencias !== null && al.asistencias !== undefined ? al.asistencias : '';
                const pct = al.porcentaje !== null && al.porcentaje !== undefined ? `${al.porcentaje}%` : '---';
                let badgeClass = 'bg-secondary';
                if (al.porcentaje !== null) {
                    if (al.porcentaje >= 80) badgeClass = 'bg-success';
                    else if (al.porcentaje >= 60) badgeClass = 'bg-warning text-dark';
                    else badgeClass = 'bg-danger';
                }

                html += `
                    <tr data-alumno-id="${al.idAlumno}">
                        <td class="text-center fw-bold text-muted">${idx + 1}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">${al.numeroControl || al.idAlumno}</span></td>
                        <td class="fw-semibold text-slate-800">${al.apPaterno || ''} ${al.apMaterno || ''} ${al.nombre || ''}</td>
                        <td class="text-center">
                            <input type="number" min="0" class="form-control form-control-sm text-center inp-tot-asist fw-bold" value="${totVal}" placeholder="Hubieron" oninput="actualizarPorcentajeFila(this)" style="max-width: 100px; margin: 0 auto;">
                        </td>
                        <td class="text-center">
                            <input type="number" min="0" class="form-control form-control-sm text-center inp-asist fw-bold text-primary" value="${asistVal}" placeholder="Tuvo" oninput="actualizarPorcentajeFila(this)" style="max-width: 100px; margin: 0 auto;">
                        </td>
                        <td class="text-center td-pct">
                            <span class="badge ${badgeClass} px-2 py-1">${pct}</span>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger"><i class="ti ti-alert-triangle me-2"></i>Error al cargar las asistencias del grupo.</td></tr>`;
        });
}

function actualizarPorcentajeFila(inputEl) {
    const tr = inputEl.closest('tr');
    if (!tr) return;
    const totInp = tr.querySelector('.inp-tot-asist');
    const asistInp = tr.querySelector('.inp-asist');
    const tdPct = tr.querySelector('.td-pct');

    const tot = parseFloat(totInp ? totInp.value : 0);
    const asist = parseFloat(asistInp ? asistInp.value : 0);

    if (!isNaN(tot) && !isNaN(asist) && tot > 0) {
        const pct = Math.round((asist / tot) * 100);
        let badgeClass = pct >= 80 ? 'bg-success' : (pct >= 60 ? 'bg-warning text-dark' : 'bg-danger');
        if (tdPct) tdPct.innerHTML = `<span class="badge ${badgeClass} px-2 py-1">${pct}%</span>`;
    } else {
        if (tdPct) tdPct.innerHTML = `<span class="badge bg-secondary px-2 py-1">---</span>`;
    }
}

function aplicarTotalClasesATodos() {
    const inp = document.getElementById('inpTotalClasesGlobal');
    const val = inp ? inp.value.trim() : '';
    if (!val) {
        Swal.fire({
            icon: 'info',
            title: 'Ingrese un valor',
            text: 'Por favor, escriba el total de clases impartidas en el campo superior.',
            confirmButtonColor: '#4f46e5'
        });
        return;
    }
    const inputs = document.querySelectorAll('#tbodyAsistenciasGrupoModal .inp-tot-asist');
    inputs.forEach(i => {
        i.value = val;
        actualizarPorcentajeFila(i);
    });
}

function guardarAsistenciasGrupoModal() {
    if (!grupoAsistenciasActual) return;
    const sel = document.getElementById('selSemestreAsistenciasGrupo');
    const idNivel = sel ? parseInt(sel.value) : 7;
    const rows = document.querySelectorAll('#tbodyAsistenciasGrupoModal tr[data-alumno-id]');

    if (!rows.length) {
        Swal.fire({ icon: 'warning', title: 'Sin alumnos', text: 'No hay alumnos para guardar.' });
        return;
    }

    const payloadList = [];
    rows.forEach(tr => {
        const idAlumno = parseInt(tr.getAttribute('data-alumno-id'));
        const totInp = tr.querySelector('.inp-tot-asist');
        const asistInp = tr.querySelector('.inp-asist');
        const totVal = totInp ? totInp.value.trim() : '';
        const asistVal = asistInp ? asistInp.value.trim() : '';

        payloadList.push({
            idAlumno: idAlumno,
            total_asistencias: totVal !== '' ? parseInt(totVal, 10) : null,
            asistencias: asistVal !== '' ? parseInt(asistVal, 10) : null
        });
    });

    const btn = document.getElementById('btnGuardarAsistenciasModal');
    const originalText = btn ? btn.innerHTML : 'Guardar Asistencias';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="ti ti-loader-2 ti-spin me-1"></i> Guardando...`;
    }

    fetch(`/grupos/${grupoAsistenciasActual.id}/asistencias-semestre`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : ''
        },
        body: JSON.stringify({
            id_nivel_academico: idNivel,
            asistencias: payloadList
        })
    })
    .then(r => r.json())
    .then(resp => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }

        if (resp.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Asistencias Guardadas!',
                text: 'Las asistencias del periodo fueron actualizadas exitosamente y se reflejarán en las boletas.',
                confirmButtonColor: '#4f46e5'
            });
            recargarAlumnosAsistenciasModal();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error al guardar',
                text: resp.message || resp.error || 'Ocurrió un error inesperado.'
            });
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo comunicar con el servidor.'
        });
    });
}
</script>

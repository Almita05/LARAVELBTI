<script>
    /*
     * Kárdex oficial: pintar el modal, recalcular promedios, guardar e imprimir.
     * Lo usan Reportes (reportes/imprimir) y Alumnos (alumnos/index). Cada pantalla define
     * window.kardexContexto = { idAlumno, datos, cct, alGuardar(idAlumno) } (con getters si sus
     * variables cambian). El kárdex impreso tiene su propio estilo: logo a color, texto en negro y sin rellenos.
     */
    function kardexCtx() {
        return window.kardexContexto || {};
    }

    function mostrarKardexConDatos(data, openModal = true) {
        if (!data || !data.alumno) return;
        // Solo semestres terminados: el semestre en curso sale sin calificaciones y no se guarda
        data = kardexSoloTerminados(data);
        const al = data.alumno;
        const periodos = data.periodos || [];

        const isBti = (kardexCtx().cct === 'BTI') || (al.id_centroTrabajo === 2 || al.claveCentroTrabajo === '21PCT0073R' || (al.nombreCentroTrabajo && al.nombreCentroTrabajo.toUpperCase().includes('BTI')));

        // Datos de encabezado del Modal
        const nombreCompleto = `${al.apPaterno || ''} ${al.apMaterno || ''} ${al.nombre || ''}`.trim().toUpperCase();
        const elNombre = document.getElementById('kardexNombreAlumno');
        if (elNombre) elNombre.textContent = nombreCompleto || '—';

        const claveCctVal = isBti ? (al.claveCentroTrabajo || '21PCT0073R') : (al.claveCentroTrabajo || '21PBH0353G');
        const elClave = document.getElementById('kardexCCTClave');
        if (elClave) elClave.textContent = `CLAVE CT: ${claveCctVal}`;

        const nombreCctVal = isBti ? 'BACHILLERATO TECNOLÓGICO INTERAMERICANO' : 'BACHILLERATO GENERAL NO ESCOLARIZADO';
        const elCctNombre = document.getElementById('kardexCCTNombre');
        if (elCctNombre) elCctNombre.textContent = nombreCctVal;

        // Renderizar las 6 cajas de periodos (3 por columna: 1,3,5 a la izq y 2,4,6 a la der)
        let htmlPeriodos = '';
        periodos.forEach((p, idx) => {
            let htmlMaterias = '';
            
            (p.materias || []).forEach(m => {
                const isEquiv = m.es_equivalencia === true;
                // La equivalencia por nivel de ingreso viene de los datos del alumno: aquí no se quita
                const equivIngreso = isEquiv && m.equivalencia_origen === 'ingreso';
                const califVal = (!isEquiv && m.calificacion !== null && m.calificacion !== undefined) ? m.calificacion : '';
                const tieneExt = m.extraordinario !== null && m.extraordinario !== undefined;
                const bloqueada = p.terminado === false;
                const editable = !bloqueada && !equivIngreso;
                // Quién guardó la calificación (solo de control: la impresión arma su propio documento y no lo lleva)
                const capturo = m.capturado_por
                    ? `<span class="kardex-capturo" title="Último cambio${m.capturado_el ? ' el ' + fechaCapturaKardex(m.capturado_el) : ''}">Capturó: ${escKardex(m.capturado_por)}${m.capturado_el ? ' · ' + fechaCapturaKardex(m.capturado_el) : ''}</span>`
                    : '';
                htmlMaterias += `
                    <tr data-materia-id="${m.idMateria}" data-nivel="${p.idNivel}"
                        data-is-equivalencia="${isEquiv ? 'true' : 'false'}"
                        data-equiv-origen="${equivIngreso ? 'ingreso' : ''}"
                        data-no-terminado="${bloqueada ? '1' : '0'}"
                        data-materia-calif-id="${m.idMateriaCalificacion || ''}"
                        data-tipo="${m.tipoAcreditacion || ''}"
                        data-tiene-ext="${tieneExt ? '1' : '0'}"
                        data-bgne="${isBti ? '0' : '1'}">
                        <td class="px-2 py-1 align-middle text-uppercase fw-semibold" style="font-size: 0.78rem; border-color: #cbd5e1;">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span>${m.nombreMateria}${capturo}</span>
                                ${editable ? `<button type="button" class="btn-kardex-equiv" onclick="marcarEquivKardex(this.closest('tr'))"
                                    title="Marcar o quitar la equivalencia (alumno que viene de otra escuela)">${isEquiv ? 'Quitar equiv.' : 'Equiv.'}</button>` : ''}
                            </div>
                        </td>
                        <td class="px-1 py-1 text-center align-middle" style="width: 85px; border-color: #cbd5e1;">
                            <span class="badge bg-warning text-dark px-2 py-1 kardex-equiv-chip" style="display: ${isEquiv ? 'inline-block' : 'none'};"
                                ${equivIngreso ? 'title="Equivalencia por el nivel de ingreso del alumno"' : ''}>EQUIV.</span>
                            <input type="text" maxlength="4"
                                class="form-control form-control-sm text-center fw-bold input-calif-kardex"
                                data-materia="${m.idMateria}"
                                data-nivel="${p.idNivel}"
                                data-periodo-idx="${idx}"
                                data-field="calificacion"
                                value="${califVal}"
                                ${bloqueada ? 'disabled title="Semestre no terminado: la calificación aparece en el kárdex al terminar el semestre"' : ''}
                                style="display: ${isEquiv ? 'none' : 'block'}; height: 28px; font-size: 0.85rem; padding: 2px; background: transparent; border: 1px solid #cbd5e1;"
                                oninput="this.value = this.value.toUpperCase(); calcularPromediosKardex()">
                        </td>
                    </tr>
                `;
            });

            const promInicial = (p.promedio !== null && p.promedio !== undefined) ? p.promedio : '—';

            let footerHtml = `
                <tfoot>
                    <tr class="bg-light fw-bold" style="border-color: #333; font-size: 0.78rem;">
                        <td class="text-end px-2 py-1 text-uppercase">PROMEDIO</td>
                        <td class="text-center px-1 py-1 text-primary fw-bold prom-periodo-val" id="promPeriodo_${idx}">${promInicial}</td>
                    </tr>
            `;

            if (idx === 4) { // 5to periodo
                const promGenVal = (data.promedioGeneral !== null && data.promedioGeneral !== undefined) ? data.promedioGeneral : '0.0';
                footerHtml += `
                    <tr class="fw-bold" style="border-color: #333; font-size: 0.8rem; background: #e2e8f0;">
                        <td class="text-end px-2 py-1 text-uppercase">PROMEDIO FINAL</td>
                        <td class="text-center px-1 py-1 fw-bold text-primary" id="kardexPromedioFinal">${promGenVal}</td>
                    </tr>
                `;
            } else if (idx === 5) { // 6to periodo (balance visual)
                footerHtml += `
                    <tr style="border-color: transparent; height: 26px;">
                        <td colspan="2" style="border: none !important; background: transparent;"></td>
                    </tr>
                `;
            }
            footerHtml += `</tfoot>`;

            htmlPeriodos += `
                <div class="col-6" style="width: 50%;">
                    <div class="border rounded-1 shadow-none overflow-hidden bg-white h-100" style="border-color: #000 !important;">
                        <div class="py-1 px-2 fw-bold text-dark text-uppercase bg-light border-bottom" style="font-size: 0.78rem; letter-spacing: 0.5px; border-color: #000 !important;">
                            ${p.nombrePeriodo}${p.enCurso === true ? ' <span class="fw-semibold text-secondary" style="font-size: 0.7rem;">· EN CURSO</span>' : ''}
                        </div>
                        <div class="table-responsive mb-0">
                            <table class="table table-bordered table-sm mb-0" style="border-color: #000 !important;">
                                <thead class="table-light">
                                    <tr style="font-size: 0.70rem; border-color: #000;">
                                        <th class="px-2 py-1 text-uppercase text-dark" style="border-color: #000 !important;">MATERIA</th>
                                        <th class="px-1 py-1 text-center text-uppercase text-dark" style="width: 85px; border-color: #000 !important;">${isBti ? 'FINAL' : 'EVALUACIÓN OBTENIDA'}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${htmlMaterias}
                                </tbody>
                                ${footerHtml}
                            </table>
                        </div>
                    </div>
                </div>
            `;
        });

        const contenedor = document.getElementById('contenedorPeriodosKardex');
        if (contenedor) {
            contenedor.innerHTML = htmlPeriodos;
        }
        calcularPromediosKardex();

        if (openModal) {
            const modalEl = document.getElementById('modalKardexAlumno');
            if (modalEl && modalEl.parentElement !== document.body) {
                document.body.appendChild(modalEl);
            }
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    }

    // Marca o quita la equivalencia de una materia (se guarda con "Guardar Calificaciones")
    window.marcarEquivKardex = function(tr) {
        if (!tr) return;
        const equiv = tr.dataset.isEquivalencia !== 'true';
        const chip = tr.querySelector('.kardex-equiv-chip');
        const inp = tr.querySelector('.input-calif-kardex');
        const btn = tr.querySelector('.btn-kardex-equiv');
        // Una materia con calificación no puede ser equivalencia: primero se borra la calificación
        const califActual = inp ? inp.value.trim() : '';
        if (equiv && califActual !== '') {
            Swal.fire({
                icon: 'warning',
                title: 'La materia ya tiene calificación',
                text: `Tiene ${califActual}. Para marcarla como equivalencia, primero borra la calificación.`,
                confirmButtonColor: '#26687B'
            });
            return;
        }
        tr.dataset.isEquivalencia = equiv ? 'true' : 'false';
        if (chip) chip.style.display = equiv ? 'inline-block' : 'none';
        if (inp) {
            inp.style.display = equiv ? 'none' : 'block';
            if (equiv) inp.value = '';
            else inp.focus();
        }
        if (btn) btn.textContent = equiv ? 'Quitar equiv.' : 'Equiv.';
        calcularPromediosKardex();
    };

    // "2026-12-23 14:05" -> "23/12/2026 14:05"
    window.fechaCapturaKardex = function(v) {
        const m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/);
        return m ? `${m[3]}/${m[2]}/${m[1]}${m[4] ? ' ' + m[4] : ''}` : String(v || '');
    };
    window.escKardex = function(v) {
        return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    };

    (function estilosEquivKardex() {
        if (document.getElementById('estilosEquivKardex')) return;
        const st = document.createElement('style');
        st.id = 'estilosEquivKardex';
        st.textContent = `.btn-kardex-equiv { flex-shrink: 0; border: 1px solid #f59e0b; background: #fffbeb; color: #b45309;
            font-size: 0.65rem; font-weight: 700; line-height: 1; padding: 3px 6px; border-radius: 3px; text-transform: none; }
            .btn-kardex-equiv:hover { background: #fef3c7; }
            .btn-kardex-equiv:focus-visible { outline: 2px solid #b45309; outline-offset: 1px; }
            .kardex-capturo { display: block; font-size: 0.62rem; font-weight: 400; color: #94a3b8; text-transform: none; line-height: 1.2; margin-top: 1px; }
            @media print { .kardex-capturo { display: none !important; } }`;
        document.head.appendChild(st);
    })();

    window.recalcularFilaKardexSemestral = function(inputEl) {
    calcularPromediosKardex();
};

window.calcularPromediosKardex = function() {
    const inputs = document.querySelectorAll('.input-calif-kardex');
    const periodosSums = {};
    const periodosCounts = {};
    let sumGlobal = 0;
    let countGlobal = 0;

    inputs.forEach(inp => {
        const pIdx = inp.dataset.periodoIdx;
        const valStr = inp.value.trim();

        if (!periodosSums[pIdx]) {
            periodosSums[pIdx] = 0;
            periodosCounts[pIdx] = 0;
        }
        if (inp.closest('tr')?.dataset.isEquivalencia === 'true') return;

        if (valStr !== '' && !isNaN(valStr)) {
            const num = parseFloat(valStr);
            periodosSums[pIdx] += num;
            periodosCounts[pIdx]++;
            sumGlobal += num;
            countGlobal++;

            if (num < 6.0) {
                inp.style.setProperty('color', '#dc2626', 'important');
                inp.style.setProperty('font-weight', '700', 'important');
            } else {
                inp.style.setProperty('color', '#1e293b', 'important');
                inp.style.setProperty('font-weight', '700', 'important');
            }
        } else if (valStr.toUpperCase() === 'EQUIV.' || valStr.toUpperCase() === 'EQUIVALENCIA') {
            inp.style.setProperty('color', '#d97706', 'important');
            inp.style.setProperty('font-weight', '700', 'important');
        } else {
            inp.style.setProperty('color', '#1e293b', 'important');
            inp.style.setProperty('font-weight', 'normal', 'important');
        }
    });

    // Actualizar promedios por periodo
    Object.keys(periodosSums).forEach(pIdx => {
        const el = document.getElementById(`promPeriodo_${pIdx}`);
        if (el) {
            if (periodosCounts[pIdx] > 0) {
                const avg = (periodosSums[pIdx] / periodosCounts[pIdx]).toFixed(1);
                el.textContent = avg;
                el.style.setProperty('color', parseFloat(avg) < 6.0 ? '#dc2626' : '#1e6fa8', 'important');
            } else {
                el.textContent = '—';
                el.style.setProperty('color', '#64748b', 'important');
            }
        }
    });

    // Actualizar promedio final (ubicado en el footer del 5to periodo)
    const finalEl = document.getElementById('kardexPromedioFinal');
    if (finalEl) {
        if (countGlobal > 0) {
            const promFinal = (sumGlobal / countGlobal).toFixed(1);
            finalEl.textContent = promFinal;
            finalEl.style.setProperty('color', parseFloat(promFinal) < 6.0 ? '#dc2626' : '#1e6fa8', 'important');
        } else {
            finalEl.textContent = '0.0';
            finalEl.style.setProperty('color', '#1e6fa8', 'important');
        }
    }
};

window.guardarCalificacionesKardex = function() {
    const idAlumnoKardex = kardexCtx().idAlumno;
    if (!idAlumnoKardex) return;
    const btn = document.getElementById('btnGuardarKardex');
    const rows = document.querySelectorAll('#contenedorPeriodosKardex tbody tr');
    const calificaciones = [];

    rows.forEach(tr => {
        const isEquiv = tr.getAttribute('data-is-equivalencia') === 'true';
        // Semestre no terminado: sus casillas van vacías a propósito; mandarlas borraría las calificaciones reales
        if (tr.dataset.noTerminado === '1') return;
        // La equivalencia por nivel de ingreso no se guarda por materia (viene de los datos del alumno)
        if (isEquiv && tr.dataset.equivOrigen === 'ingreso') return;

        const idMateria = tr.getAttribute('data-materia-id');
        const idNivel = tr.getAttribute('data-nivel');
        if (!idMateria || idMateria === 'null') return;

        if (isEquiv) {
            calificaciones.push({
                idMateria: parseInt(tr.dataset.materiaCalifId || idMateria),
                id_nivel_academico: parseInt(idNivel),
                calificacion: null,
                tipoAcreditacion: 'EQUIVALENCIA'
            });
            return;
        }

        const finalInp = tr.querySelector('.input-calif-kardex');
        if (!finalInp) return;

        const valStr = finalInp.value.trim();
        let calif = null;
        if (valStr !== '' && !isNaN(valStr)) {
            calif = parseFloat(valStr);
        }

        // Conservar el tipo del registro existente (no convertir un extraordinario en ordinario)
        const tipoPrevio = (tr.dataset.tipo || '').toUpperCase();
        const tieneExt = tr.dataset.tieneExt === '1';
        const item = {
            // En BGNE la calificación puede estar registrada bajo otra idMateria con el mismo nombre
            idMateria: parseInt(tr.dataset.materiaCalifId || idMateria),
            id_nivel_academico: parseInt(idNivel || finalInp.dataset.nivel),
            calificacion: calif,
            tipoAcreditacion: tieneExt ? 'EXTRAORDINARIO' : (tipoPrevio && tipoPrevio !== 'EQUIVALENCIA' ? tipoPrevio : 'ORDINARIO')
        };

        // BGNE: el kárdex muestra la calificación efectiva. Si hay extraordinario, lo que se edita
        // es el extraordinario; si no, la ordinaria (parcial1). La otra se conserva.
        if (tr.dataset.bgne === '1') {
            if (tieneExt) item.extraordinario = calif;
            else item.parcial1 = calif;
        }

        calificaciones.push(item);
    });

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    fetch(`/alumnos/${idAlumnoKardex}/calificaciones`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ calificaciones: calificaciones })
    })
    .then(async r => {
        const data = await r.json().catch(() => null);
        if (!r.ok) {
            if (r.status === 419) {
                throw new Error('La sesión ha expirado (Error 419). Por favor recarga la página con F5.');
            }
            if (r.status === 401) {
                throw new Error('Tu sesión ha expirado. Por favor inicia sesión nuevamente.');
            }
            throw new Error((data && (data.error || data.message)) || `Error en el servidor (${r.status})`);
        }
        return data;
    })
    .then(resp => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar Calificaciones';

        if (resp && resp.success) {
            Swal.fire({
                icon: 'success',
                title: 'Kárdex Actualizado',
                text: 'Las calificaciones se han guardado exitosamente.',
                timer: 2000,
                showConfirmButton: false
            });
            // Cada pantalla recarga el kárdex a su manera (vista previa en Reportes, modal en Alumnos)
            if (typeof kardexCtx().alGuardar === 'function') {
                kardexCtx().alGuardar(idAlumnoKardex);
            }
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error al Guardar',
                text: (resp && (resp.error || resp.message)) || 'Error al guardar calificaciones'
            });
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-device-floppy me-1"></i> Guardar Calificaciones';
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error al Guardar',
            text: err.message || 'Error de comunicación al guardar calificaciones'
        });
    });
};

window.imprimirKardex = function() {
    const datosKardex = kardexCtx().datos;
    if (!datosKardex || !datosKardex.alumno) {
        Swal.fire({
            icon: 'warning',
            title: 'Sin datos de alumno',
            text: 'Por favor, busque y seleccione un alumno primero para generar el kárdex.',
            confirmButtonColor: '#26687B'
        });
        return;
    }

    // Solo semestres terminados (copia: los datos originales siguen completos para la boleta)
    const kardexVisible = kardexSoloTerminados(datosKardex);
    const al = kardexVisible.alumno;
    const isBti = (kardexCtx().cct === 'BTI') || (al.id_centroTrabajo === 2 || al.claveCentroTrabajo === '21PCT0073R' || (al.nombreCentroTrabajo && al.nombreCentroTrabajo.toUpperCase().includes('BTI')));

    const alumnoNombre = `${al.apPaterno || ''} ${al.apMaterno || ''} ${al.nombre || ''}`.trim().toUpperCase() || '—';
    const cctClave = isBti 
        ? `CLAVE CT: ${al.claveCentroTrabajo || '21PCT0073R'}` 
        : `CLAVE CT: ${al.claveCentroTrabajo || '21PBH0353G'}`;
    const cctNombre = isBti 
        ? 'BACHILLERATO TECNOLÓGICO INTERAMERICANO' 
        : 'BACHILLERATO GENERAL NO ESCOLARIZADO';

    // Mapear valores editados en inputs si existen en el modal
    const inputsMap = {};
    document.querySelectorAll('.input-calif-kardex').forEach(inp => {
        const matId = inp.dataset.materia;
        const nivId = inp.dataset.nivel;
        if (matId && nivId) {
            inputsMap[`${matId}_${nivId}`] = inp.value.trim();
        }
    });

    // Equivalencias marcadas o quitadas en el modal (aunque todavía no se guarden)
    const equivMap = {};
    document.querySelectorAll('#contenedorPeriodosKardex tr[data-materia-id]').forEach(tr => {
        equivMap[`${tr.dataset.materiaId}_${tr.dataset.nivel}`] = tr.dataset.isEquivalencia === 'true';
    });

    const periodos = kardexVisible.periodos || [];
    const periodosData = [];
    let sumGlobal = 0, countGlobal = 0;

    periodos.forEach((p, idx) => {
        const rows = [];
        let sumPeriodo = 0, countPeriodo = 0;

        (p.materias || []).forEach(m => {
            const key = `${m.idMateria}_${p.idNivel}`;
            const isEquiv = equivMap[key] !== undefined ? equivMap[key] : m.es_equivalencia === true;
            let califVal = (!isEquiv && m.calificacion !== null && m.calificacion !== undefined) ? String(m.calificacion) : '';

            if (inputsMap[key] !== undefined) {
                califVal = inputsMap[key];
            }

            if (!isEquiv && califVal !== '' && !isNaN(califVal)) {
                const num = parseFloat(califVal);
                sumPeriodo += num;
                countPeriodo++;
                sumGlobal += num;
                countGlobal++;
            }

            rows.push({
                materia: m.nombreMateria,
                isEquiv: isEquiv,
                calificacion: califVal !== '' ? califVal : '—',
                esReprobatoria: !isEquiv && califVal !== '' && !isNaN(califVal) && parseFloat(califVal) < 6.0
            });
        });

        const promPeriodo = countPeriodo > 0 
            ? (sumPeriodo / countPeriodo).toFixed(1) 
            : (p.promedio !== null && p.promedio !== undefined ? String(p.promedio) : '—');

        periodosData.push({
            titulo: p.nombrePeriodo || `PERIODO ${idx + 1}`,
            enCurso: p.enCurso === true,
            promedio: promPeriodo,
            promReprobatorio: promPeriodo !== '—' && !isNaN(promPeriodo) && parseFloat(promPeriodo) < 6.0,
            materias: rows
        });
    });

    const promFinal = countGlobal > 0 
        ? (sumGlobal / countGlobal).toFixed(1) 
        : (kardexVisible.promedioGeneral !== null && kardexVisible.promedioGeneral !== undefined ? String(kardexVisible.promedioGeneral) : '—');

    // ---------- Documento impreso: tinta negra, líneas finas, sin rellenos ----------
    const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    function tablaSemestre(p) {
        if (!p) return '<div></div>';
        const filas = p.materias.map(m => `
            <tr>
                <td class="mat">${esc(m.materia)}</td>
                <td class="cal${m.esReprobatoria ? ' rep' : ''}">${m.isEquiv ? 'EQUIV.' : esc(m.calificacion)}</td>
            </tr>`).join('');
        return `
            <section class="sem">
                <h2>${esc(p.titulo)}${p.enCurso ? '<span class="nota-sem">En curso</span>' : ''}</h2>
                <table>
                    <thead><tr><th class="mat">Asignatura</th><th class="cal">${isBti ? 'Final' : 'Evaluación'}</th></tr></thead>
                    <tbody>${filas}</tbody>
                    <tfoot><tr><td class="mat">Promedio</td><td class="cal${p.promReprobatorio ? ' rep' : ''}">${esc(p.promedio)}</td></tr></tfoot>
                </table>
            </section>`;
    }

    // Semestres en filas de dos (1|2, 3|4, 5|6) para que las tablas de cada fila queden alineadas
    let gridSemestres = '';
    for (let i = 0; i < Math.max(periodosData.length, 6); i += 2) {
        gridSemestres += tablaSemestre(periodosData[i]) + tablaSemestre(periodosData[i + 1]);
    }

    const fechaHoy = new Date();
    const meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    const fechaTexto = `Teziutlán, Puebla, a ${fechaHoy.getDate()} de ${meses[fechaHoy.getMonth()]} de ${fechaHoy.getFullYear()}`;

    const datosAlumno = [
        ['Alumno(a)', alumnoNombre],
        ['No. de control', al.numeroControl],
        ['CURP', al.curp],
        ['Grupo', al.claveGrupo],
        ['Generación', al.nombreGeneracion],
    ].filter(([, v]) => v);

    const finalRep = promFinal !== '—' && !isNaN(promFinal) && parseFloat(promFinal) < 6.0;
    const hayEnCurso = periodosData.some(p => p.enCurso);

    const win = window.open('', '', 'height=850,width=850');
    if (!win) {
        Swal.fire({
            icon: 'warning',
            title: 'Ventana emergente bloqueada',
            text: 'Por favor, habilite las ventanas emergentes en su navegador para imprimir el kárdex.',
            confirmButtonColor: '#26687B'
        });
        return;
    }

    win.document.write(`<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Kárdex de calificaciones - ${esc(alumnoNombre)}</title>
<style>
    @page { size: letter portrait; margin: 9mm 12mm 9mm 12mm; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; background: #fff; }
    body { font-family: Arial, Helvetica, sans-serif; color: #000; font-size: 8pt; line-height: 1.3; font-variant-numeric: tabular-nums; }

    .enc { display: grid; grid-template-columns: 18mm 1fr auto; align-items: center; gap: 4mm; padding-bottom: 2.5mm; border-bottom: 1.2pt solid #000; }
    .enc img { width: 18mm; height: 18mm; object-fit: contain; }
    .enc .inst { font-size: 12pt; font-weight: bold; letter-spacing: .3px; text-transform: uppercase; margin: 0; }
    .enc .doc { font-size: 9pt; font-weight: bold; letter-spacing: 2.5px; text-transform: uppercase; margin-top: 1mm; }
    .enc .dir { font-size: 7pt; color: #333; margin-top: .8mm; }
    .enc .cct { text-align: right; font-size: 7.5pt; line-height: 1.5; }
    .enc .cct b { font-size: 8.5pt; letter-spacing: .5px; }
    .enc-linea { border-bottom: .4pt solid #000; margin-top: .6mm; }

    .intro { margin: 3mm 0 2.2mm; font-size: 8pt; }
    .datos { display: grid; grid-template-columns: 1fr 1fr; column-gap: 8mm; row-gap: 1.6mm; margin-bottom: 4.5mm; }
    .datos .campo { display: flex; align-items: baseline; gap: 2mm; }
    .datos .campo.ancho { grid-column: 1 / -1; }
    .datos .et { flex: none; width: 24mm; font-size: 6.8pt; text-transform: uppercase; letter-spacing: .5px; color: #333; }
    .datos .va { flex: 1; font-weight: bold; text-transform: uppercase; border-bottom: .4pt solid #000; padding-bottom: .3mm; }

    .grid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 6mm; row-gap: 2.8mm; align-items: start; }
    .sem h2 { font-size: 7.5pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; margin: 0 0 1mm; display: flex; justify-content: space-between; align-items: baseline; }
    .nota-sem { font-size: 6.5pt; font-weight: normal; font-style: italic; letter-spacing: 0; text-transform: none; }
    .sem table { width: 100%; border-collapse: collapse; border-top: .9pt solid #000; border-bottom: .9pt solid #000; }
    .sem th, .sem td { padding: .5mm 1.5mm; line-height: 1.2; }
    .sem thead th { font-size: 6.3pt; font-weight: bold; letter-spacing: .6px; text-transform: uppercase; text-align: left; border-bottom: .6pt solid #000; }
    .sem tbody td { border-bottom: .3pt solid #9a9a9a; }
    .sem tbody tr:last-child td { border-bottom: 0; }
    .sem td.mat { font-size: 7pt; text-transform: uppercase; }
    .sem .cal { width: 17mm; text-align: center; }
    .sem tbody td.cal { font-size: 8pt; font-weight: bold; }
    .sem tfoot td { border-top: .6pt solid #000; font-weight: bold; }
    .sem tfoot td.mat { text-align: right; font-size: 6.5pt; letter-spacing: .8px; }
    .rep { text-decoration: underline; }

    .resumen { margin-top: 4mm; display: flex; justify-content: space-between; align-items: baseline; border-top: .9pt solid #000; border-bottom: .9pt solid #000; padding: 1.6mm 1.5mm; }
    .resumen .et { font-size: 7.5pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
    .resumen .va { font-size: 11pt; font-weight: bold; }
    .aclara { margin-top: 1.5mm; font-size: 6.5pt; color: #333; }

    .firma { margin-top: 12mm; display: flex; justify-content: space-between; align-items: flex-end; }
    .firma .bloque { width: 70mm; text-align: center; }
    .firma .ln { border-top: .6pt solid #000; padding-top: 1mm; font-size: 7.5pt; font-weight: bold; text-transform: uppercase; }
    .firma .rol { font-size: 7pt; text-transform: uppercase; letter-spacing: .6px; margin-top: .4mm; }
    .firma .lugar { font-size: 7.5pt; text-align: right; }
    .pie { margin-top: 4mm; text-align: center; font-size: 6.5pt; font-style: italic; color: #333; }
</style>
</head>
<body>
    <header class="enc">
        <img src="/img/logo.png" alt="Logo">
        <div>
            <p class="inst">Bachillerato Interamericano</p>
            <div class="doc">Kárdex de calificaciones</div>
            <div class="dir">Avenida Benito Juárez 901, Colonia Centro, Teziutlán, Puebla · Tel. 231-312-3979</div>
        </div>
        <div class="cct">${esc(cctClave.replace('CLAVE CT: ', 'C.C.T. '))}<br>${isBti ? 'Bachillerato Tecnológico' : 'Bachillerato General'}</div>
    </header>
    <div class="enc-linea"></div>

    <p class="intro">La Dirección de la escuela <b>${esc(cctNombre)}</b> hace constar que el alumno(a) obtuvo las siguientes calificaciones:</p>

    <div class="datos">
        ${datosAlumno.map(([e, v], i) => `<div class="campo${i === 0 ? ' ancho' : ''}"><span class="et">${esc(e)}</span><span class="va">${esc(v)}</span></div>`).join('')}
    </div>

    <main class="grid">${gridSemestres}</main>

    <div class="resumen">
        <span class="et">Promedio general</span>
        <span class="va${finalRep ? ' rep' : ''}">${esc(promFinal)}</span>
    </div>
    <div class="aclara">Escala de calificación de 0 a 10; mínima aprobatoria 6. Las calificaciones subrayadas no son aprobatorias.${hayEnCurso ? ' El promedio general considera solo semestres terminados.' : ''}</div>

    ${isBti ? `<div class="firma">
        <div class="bloque">
            <div class="ln">Ing. Fausto Leyva Flores</div>
            <div class="rol">Director</div>
        </div>
        <div class="lugar">${esc(fechaTexto)}</div>
    </div>` : ''}

    <div class="pie">¡ Excelencia educativa a su servicio !</div>
</body>
</html>`);
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
    }, 450);
};
</script>

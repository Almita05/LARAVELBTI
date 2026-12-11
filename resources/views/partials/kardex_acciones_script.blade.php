<script>
    /*
     * Kárdex oficial: pintar el modal, recalcular promedios, guardar e imprimir.
     * Lo usan Reportes (reportes/imprimir) y Alumnos (alumnos/index). Cada pantalla define
     * window.kardexContexto = { idAlumno, datos, cct, alGuardar(idAlumno) } (con getters si sus
     * variables cambian); la impresión usa window.RP (partials/rp_impresion_script).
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
                if (isEquiv) {
                    htmlMaterias += `
                        <tr data-materia-id="${m.idMateria}" data-nivel="${p.idNivel}" data-is-equivalencia="true">
                            <td class="px-2 py-1 align-middle text-uppercase fw-semibold" style="font-size: 0.78rem; border-color: #cbd5e1;">
                                ${m.nombreMateria}
                            </td>
                            <td class="px-1 py-1 text-center align-middle" style="width: 85px; border-color: #cbd5e1;">
                                <span class="badge bg-warning text-dark px-2 py-1">EQUIV.</span>
                            </td>
                        </tr>
                    `;
                } else {
                    const califVal = (m.calificacion !== null && m.calificacion !== undefined) ? m.calificacion : '';
                    const tieneExt = m.extraordinario !== null && m.extraordinario !== undefined;
                    const bloqueada = p.terminado === false;
                    htmlMaterias += `
                        <tr data-materia-id="${m.idMateria}" data-nivel="${p.idNivel}"
                            data-no-terminado="${bloqueada ? '1' : '0'}"
                            data-materia-calif-id="${m.idMateriaCalificacion || ''}"
                            data-tipo="${m.tipoAcreditacion || ''}"
                            data-tiene-ext="${tieneExt ? '1' : '0'}"
                            data-bgne="${isBti ? '0' : '1'}">
                            <td class="px-2 py-1 align-middle text-uppercase fw-semibold" style="font-size: 0.78rem; border-color: #cbd5e1;">
                                ${m.nombreMateria}
                            </td>
                            <td class="px-1 py-1 text-center align-middle" style="width: 85px; border-color: #cbd5e1;">
                                <input type="text" maxlength="4" 
                                    class="form-control form-control-sm text-center fw-bold input-calif-kardex" 
                                    data-materia="${m.idMateria}" 
                                    data-nivel="${p.idNivel}" 
                                    data-periodo-idx="${idx}" 
                                    data-field="calificacion"
                                    value="${califVal}"
                                    ${bloqueada ? 'disabled title="Semestre no terminado: la calificación aparece en el kárdex al terminar el semestre"' : ''}
                                    style="height: 28px; font-size: 0.85rem; padding: 2px; background: transparent; border: 1px solid #cbd5e1;"
                                    oninput="this.value = this.value.toUpperCase(); calcularPromediosKardex()">
                            </td>
                        </tr>
                    `;
                }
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
        if (isEquiv) return;
        // Semestre no terminado: sus casillas van vacías a propósito; mandarlas borraría las calificaciones reales
        if (tr.dataset.noTerminado === '1') return;

        const idMateria = tr.getAttribute('data-materia-id');
        const idNivel = tr.getAttribute('data-nivel');
        if (!idMateria) return;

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

    const periodos = kardexVisible.periodos || [];
    const periodosData = [];
    let sumGlobal = 0, countGlobal = 0;

    periodos.forEach((p, idx) => {
        const rows = [];
        let sumPeriodo = 0, countPeriodo = 0;

        (p.materias || []).forEach(m => {
            const isEquiv = m.es_equivalencia === true;
            let califVal = (m.calificacion !== null && m.calificacion !== undefined) ? String(m.calificacion) : '';

            const key = `${m.idMateria}_${p.idNivel}`;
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
            promedio: promPeriodo,
            promReprobatorio: promPeriodo !== '—' && !isNaN(promPeriodo) && parseFloat(promPeriodo) < 6.0,
            materias: rows
        });
    });

    const promFinal = countGlobal > 0 
        ? (sumGlobal / countGlobal).toFixed(1) 
        : (kardexVisible.promedioGeneral !== null && kardexVisible.promedioGeneral !== undefined ? String(kardexVisible.promedioGeneral) : '—');

    function renderTablaPeriodo(p, is5to, is6to) {
        if (!p) return '';
        let filasHtml = '';

        p.materias.forEach(m => {
            if (m.isEquiv) {
                filasHtml += `
                    <tr>
                        <td class="mat">${m.materia}</td>
                        <td class="c rp-equiv">EQUIV.</td>
                    </tr>`;
            } else {
                filasHtml += `
                    <tr>
                        <td class="mat">${m.materia}</td>
                        <td class="n ${m.esReprobatoria ? 'rp-fail' : ''}">${m.calificacion}</td>
                    </tr>`;
            }
        });

        let footerExtra = '';
        if (is5to) {
            const finalFail = promFinal !== '—' && !isNaN(promFinal) && parseFloat(promFinal) < 6.0;
            footerExtra = `
                <tr class="gran rp-gran">
                    <td class="lbl">Promedio final</td>
                    <td class="n ${finalFail ? 'rp-fail' : ''}" style="font-size: 9pt;">${promFinal}</td>
                </tr>`;
        } else if (is6to) {
            // Fila vacía para equilibrar visualmente con la columna izquierda (promedio final)
            footerExtra = `
                <tr class="kx-spacer">
                    <td colspan="2"></td>
                </tr>`;
        }

        return `
            <div class="kx-periodo">
                <div class="rp-section">${p.titulo}</div>
                <table class="rp-table kx-table">
                    <thead>
                        <tr>
                            <th class="l">Materia</th>
                            <th style="width: 19mm;">${isBti ? 'Calificación final' : 'Evaluación obtenida'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${filasHtml}
                        <tr class="tot">
                            <td class="lbl">Promedio</td>
                            <td class="n ${p.promReprobatorio ? 'rp-fail' : ''}">${p.promedio}</td>
                        </tr>
                        ${footerExtra}
                    </tbody>
                </table>
            </div>`;
    }

    const colIzqHtml = `
        <div class="kx-col">
            ${renderTablaPeriodo(periodosData[0], false, false)}
            ${renderTablaPeriodo(periodosData[2], false, false)}
            ${renderTablaPeriodo(periodosData[4], true, false)}
        </div>`;

    const colDerHtml = `
        <div class="kx-col">
            ${renderTablaPeriodo(periodosData[1], false, false)}
            ${renderTablaPeriodo(periodosData[3], false, false)}
            ${renderTablaPeriodo(periodosData[5], false, true)}
        </div>`;

    const fechaHoy = new Date();
    const meses = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];
    const fechaTexto = `TEZIUTLÁN PUEBLA A ${fechaHoy.getDate()} DE ${meses[fechaHoy.getMonth()]} DE ${fechaHoy.getFullYear()}`;

    let signaturesHtml = '';
    if (isBti) {
        signaturesHtml = `
            <div class="kx-firmas">
                ${RP.firmas([{ nombre: 'Ing. Fausto Leyva Flores', rol: 'Director' }], '9mm')}
                <div class="kx-fecha">${fechaTexto}</div>
            </div>`;
    }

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

    const cuerpoKardex = `
        <style>
            .kx-intro { font-size: 7.8pt; color: #4c5d60; margin-bottom: 2mm; }
            .kx-intro strong { color: #12393f; }
            .kx-cols { display: flex; gap: 5mm; align-items: flex-start; }
            .kx-col { flex: 1; min-width: 0; }
            .kx-periodo { margin-bottom: 2.4mm; }
            .kx-table th, .kx-table td { padding: .55mm 1.8mm; }
            .kx-table thead th { padding: .9mm 1.8mm; }
            .kx-table td.mat { font-size: 6.9pt; }
            .kx-spacer td { border: none !important; background: transparent !important; height: 5mm; }
            .kx-firmas { display: flex; align-items: flex-end; justify-content: space-between; gap: 10mm; margin-top: 1mm; }
            .kx-firmas .rp-firmas { width: 75mm; }
            .kx-fecha { font-size: 7.4pt; font-weight: bold; letter-spacing: .6px; color: #12393f; border: .6pt solid #b9c9cc; border-left: 1.4mm solid #c9a24b; background: #fbf8ef; padding: 1.6mm 3mm; }
        </style>

        ${RP.head({
            institucion: 'Bachillerato Interamericano',
            titulo: 'Kárdex de calificaciones',
            lineas: ['Avenida Benito Juárez 901, Colonia Centro, Teziutlán, Puebla · Tel. 231-312-3979'],
            tag: cctClave.replace('CLAVE CT: ', 'CCT '),
            tagSub: isBti ? 'Bachillerato Tecnológico' : 'Bachillerato General'
        })}

        <div class="kx-intro">
            La Dirección de la escuela <strong>${cctNombre}</strong> reporta las siguientes calificaciones obtenidas hasta el momento por el alumno(a):
        </div>
        ${RP.meta([{ label: 'Alumno(a)', value: alumnoNombre, lg: true }])}

        <div class="kx-cols">
            ${colIzqHtml}
            ${colDerHtml}
        </div>

        ${signaturesHtml}

        ${RP.foot('¡ Excelencia educativa a su servicio !')}
    `;

    win.document.write(RP.documento(`Kárdex de Calificaciones - ${alumnoNombre}`, cuerpoKardex, { margin: '8mm 10mm 7mm 10mm' }));
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
    }, 450);
};
</script>

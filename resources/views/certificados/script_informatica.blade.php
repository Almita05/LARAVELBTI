<script>
// Certificado de Informática: formulario, vista previa (el PDF real) y generación
(() => {
    const URL_PDF = @json(route('reportes.certificado_inf_pdf', [], false));
    const URL_MATERIAS = @json(route('reportes.certificado_inf_materias', [], false));
    const MATERIAS = @json(array_map(fn ($c) => $c['materias'], \App\Http\Controllers\CertificadoInformaticaController::cursos()));
    const MAX = {{ \App\Http\Controllers\CertificadoInformaticaController::MAX_ASIGNATURAS }};
    const el = id => document.getElementById(id);
    const valor = id => el(id).value.trim();
    let curso = '', capturado = {};   // capturado: lo tecleado en cada curso, por si se cambia y se regresa
    let alumno = null, timer = null, consulta = 0, blobUrl = null;

    const filas = () => [...el('certInfAsignaturas').children].map(f => ({
        nombre: f.querySelector('[data-nombre]').value.trim(),
        calificacion: f.querySelector('[data-calif]').value.trim(),
    }));

    function pintarFila(nombre, calificacion = '') {
        const f = document.createElement('div');
        f.style.cssText = 'display:grid;grid-template-columns:minmax(0,1fr) 72px 32px;gap:6px;align-items:center;';
        f.innerHTML = `<input type="text" data-nombre maxlength="60" aria-label="Materia" class="{{ \App\View\Ui::INPUT }}">
            <input type="number" data-calif min="6" max="10" step="1" aria-label="Calificación" class="{{ \App\View\Ui::INPUT }}">
            <button type="button" aria-label="Quitar materia" title="Quitar materia" style="height:32px;border:0;background:transparent;color:#64748B;font-size:1.25rem;line-height:1;cursor:pointer;">&times;</button>`;
        f.querySelector('[data-nombre]').value = nombre;
        f.querySelector('[data-calif]').value = calificacion;
        f.querySelector('button').onclick = () => { f.remove(); if (!filas().length) pintarFila(''); ajustarTotal(); };
        el('certInfAsignaturas').appendChild(f);
        return f;
    }

    // El total del curso sigue a la lista; después se puede cambiar a mano
    function ajustarTotal() {
        el('certInfTotal').value = filas().length;
        el('certInfAgregar').disabled = filas().length >= MAX;
        programarPreviewCertInf();
    }

    window.agregarAsignaturaCertInf = () => {
        if (filas().length >= MAX) return;
        pintarFila('').querySelector('[data-nombre]').focus();
        ajustarTotal();
    };

    // Al elegir el curso se cargan sus materias
    window.cambiarCursoCertInf = () => {
        if (curso) capturado[curso] = filas();
        curso = el('certInfCurso').value;
        el('certInfAsignaturas').innerHTML = '';
        el('certInfMaterias').style.display = curso ? 'block' : 'none';
        if (!curso) {
            consulta++;
            clearTimeout(timer);
            el('certInfTotal').value = '';
            mostrarFolio('', false);
            el('certInfPreview').removeAttribute('src');
            el('certInfEstado').textContent = 'Elige el curso para ver el certificado.';
            return;
        }
        const lista = capturado[curso] || MATERIAS[curso].map(nombre => ({ nombre, calificacion: '' }));
        (lista.length ? lista : [{ nombre: '', calificacion: '' }]).forEach(m => pintarFila(m.nombre, m.calificacion));
        el('certInfSinMaterias').style.display = MATERIAS[curso].length ? 'none' : 'block';
        ajustarTotal();
    };

    // Guarda solo los nombres: es la lista que se cargará en los siguientes certificados del curso
    window.guardarMateriasCertInf = async () => {
        const c = curso, nombre = el('certInfCurso').selectedOptions[0].text;
        const materias = filas().map(a => a.nombre);
        const aviso = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: '#26687B' });
        if (materias.some(m => !m)) return aviso('warning', 'Materia sin nombre', 'Escribe el nombre o quita el renglón vacío.');
        const r0 = await Swal.fire({
            icon: 'question', title: `¿Guardar la lista de ${nombre}?`,
            text: `Estas ${materias.length} materias se cargarán solas en los siguientes certificados de este curso. Las calificaciones no se guardan.`,
            showCancelButton: true, confirmButtonText: 'Guardar lista', cancelButtonText: 'Cancelar', confirmButtonColor: '#26687B',
        });
        if (!r0.isConfirmed) return;
        const btn = el('certInfGuardarLista');
        btn.disabled = true;
        try {
            const r = await fetch(URL_MATERIAS, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ curso: c, materias }),
            });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(r.status === 419 ? 'La sesión expiró. Recarga la página.' : (j.message || 'No se pudo guardar la lista.'));
            MATERIAS[c] = j.materias;
            if (curso === c) el('certInfSinMaterias').style.display = 'none';
            aviso('success', 'Lista guardada', `La próxima vez que elijas ${nombre} se cargará sola.`);
        } catch (e) {
            aviso('error', 'No se guardó la lista', e.message);
        } finally {
            btn.disabled = false;
        }
    };

    window.reiniciarCertInf = () => {
        alumno = null;
        curso = '';
        capturado = {};
        consulta++;
        clearTimeout(timer);
        el('certInfBuscar').value = '';
        el('certInfPreview').removeAttribute('src');
        el('certInfContenido').style.display = 'none';
        el('certInfVacio').style.display = 'block';
    };

    window.elegirAlumnoCertInf = (al) => {
        reiniciarCertInf();
        const nombre = [al.apPaterno, al.apMaterno, al.nombre].filter(Boolean).join(' ').toUpperCase();
        alumno = al.idAlumno;
        el('certInfBuscar').value = nombre;
        el('certInfNombre').textContent = nombre;
        el('certInfMatricula').value = al.numeroControl || '';
        ['certInfInicio', 'certInfFin', 'certInfLibro'].forEach(id => { el(id).value = ''; });
        mostrarFolio('', false);
        el('certInfExpedicion').value = new Date().toLocaleDateString('en-CA');
        el('certInfCurso').value = '';
        cambiarCursoCertInf();
        el('certInfVacio').style.display = 'none';
        el('certInfContenido').style.display = 'block';
    };

    function campos() {
        const p = new URLSearchParams({
            _token: document.querySelector('meta[name="csrf-token"]')?.content || '',
            id_alumno: alumno, curso, matricula: valor('certInfMatricula'), total_asignaturas: valor('certInfTotal'),
            fecha_inicio: valor('certInfInicio'), fecha_fin: valor('certInfFin'), fecha_expedicion: valor('certInfExpedicion'),
            libro: valor('certInfLibro'),
        });
        filas().forEach((a, i) => {
            p.set(`asignaturas[${i}][nombre]`, a.nombre);
            p.set(`asignaturas[${i}][calificacion]`, a.calificacion);
        });
        return p;
    }

    function pendiente() {
        const as = filas();
        if (!curso) return 'Elige el curso.';
        if (!valor('certInfMatricula')) return 'Falta el número de control.';
        if (as.some(a => !a.nombre)) return 'Hay una materia sin nombre.';
        if (as.some(a => !/^([6-9]|10)$/.test(a.calificacion))) return 'Captura todas las calificaciones, de 6 a 10 y sin decimales.';
        if (!(Number(valor('certInfTotal')) >= as.length)) return 'El total no puede ser menor que las materias del certificado.';
        if (!valor('certInfInicio') || !valor('certInfFin')) return 'Faltan las fechas de inicio y fin de los estudios.';
        if (valor('certInfInicio') > valor('certInfFin')) return 'El fin de los estudios no puede ser anterior al inicio.';
        if (!valor('certInfExpedicion')) return 'Falta la fecha de expedición.';
        return '';
    }

    // Folio: el ya asignado a este alumno y curso, o el que le tocaría al generar
    function mostrarFolio(folio, asignado) {
        el('certInfFolio').textContent = folio || '—';
        el('certInfFolioNota').textContent = !folio ? 'Se asigna solo al generar.'
            : asignado ? 'Ya asignado; se conserva al reimprimir.'
            : 'Es el siguiente; se asigna al generar.';
    }

    // Se espera a que se deje de escribir
    window.programarPreviewCertInf = (espera = 700) => {
        clearTimeout(timer);
        if (!alumno || !curso) { mostrarFolio('', false); return; }
        const n = ++consulta;
        timer = setTimeout(async () => {
            el('certInfEstado').textContent = 'Actualizando…';
            try {
                const r = await fetch(URL_PDF, { method: 'POST', headers: { Accept: 'application/json' }, body: campos() });
                if (!r.ok) {
                    const e = await r.json().catch(() => ({}));
                    throw new Error(r.status === 419 ? 'La sesión expiró. Recarga la página.' : (e.message || 'No se pudo generar la vista previa.'));
                }
                const blob = await r.blob();
                if (n !== consulta) return;
                if (blobUrl) URL.revokeObjectURL(blobUrl);
                blobUrl = URL.createObjectURL(blob);
                el('certInfPreview').src = `${blobUrl}#toolbar=0&navpanes=0&view=FitH`;
                mostrarFolio(r.headers.get('X-Folio'), r.headers.get('X-Folio-Asignado') === '1');
                const falta = pendiente();
                el('certInfEstado').textContent = falta ? `Borrador. ${falta}` : 'Es el PDF tal como se imprimirá.';
            } catch (e) {
                if (n === consulta) el('certInfEstado').textContent = e.message;
            }
        }, espera);
    };

    window.generarCertInf = () => {
        const falta = alumno ? pendiente() : 'Selecciona un alumno.';
        if (falta) {
            Swal.fire({ icon: 'warning', title: 'Faltan datos del certificado', text: falta, confirmButtonColor: '#26687B' });
            return;
        }
        const f = document.createElement('form');
        f.method = 'POST'; f.action = URL_PDF; f.target = '_blank'; f.hidden = true;
        const p = campos();
        p.set('generar', '1');   // asigna el folio (o reutiliza el del alumno)
        p.forEach((v, k) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i); });
        document.body.appendChild(f);
        f.submit();
        f.remove();
        programarPreviewCertInf(2500);   // la vista previa ya muestra el folio asignado
        setTimeout(() => cargarHistorialCertInf(0), 3000);   // y el histórico, la nueva emisión
    };

    // ---- Histórico de certificados emitidos ----
    const URL_HIST = @json(route('reportes.certificado_inf_historial', [], false));
    const POR_PAGINA = 15;
    let histOffset = 0, histTotal = 0, histTimer = null, histConsulta = 0;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fechaCorta = f => f ? new Date(f.replace(' ', 'T') + (f.length === 10 ? 'T00:00' : ''))
        .toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';

    function filaHistorial(c) {
        const reimp = c.emision > 1 ? `<span class="tw:ml-1 tw:text-[0.75rem] tw:font-normal tw:text-slate-500">(reimpresión ${c.emision - 1})</span>` : '';
        return `<tr class="tw:transition-colors tw:hover:bg-slate-50">
            <td class="tw:px-4 tw:py-2.5 tw:whitespace-nowrap tw:font-mono tw:text-[0.8125rem] tw:font-semibold tw:text-slate-900">${esc(c.folio)}${reimp}</td>
            <td class="tw:px-4 tw:py-2.5 tw:text-[0.8125rem] tw:text-slate-800">${esc(c.nombreAlumno)}<div class="tw:text-[0.75rem] tw:text-slate-500">${esc(c.matricula)}</div></td>
            <td class="tw:px-4 tw:py-2.5 tw:text-[0.8125rem] tw:text-slate-700">${esc(c.cursoNombre)}</td>
            <td class="tw:px-4 tw:py-2.5 tw:whitespace-nowrap tw:text-[0.8125rem] tw:text-slate-600">${fechaCorta(c.fechaExpedicion)}</td>
            <td class="tw:px-4 tw:py-2.5 tw:text-[0.8125rem] tw:text-slate-600"><span class="tw:whitespace-nowrap">${fechaCorta(c.emitidoAt)} ${esc((c.emitidoAt || '').slice(11, 16))}</span><div class="tw:text-[0.75rem] tw:text-slate-500">${esc(c.emitidoPor || '')}</div></td>
            <td class="tw:px-4 tw:py-2.5 tw:text-right"><a href="${URL_HIST}/${encodeURIComponent(c.id)}/pdf" target="_blank" rel="noopener" class="tw:whitespace-nowrap tw:text-[0.8125rem] tw:font-semibold tw:text-brand-700 tw:hover:underline">Ver PDF</a></td>
        </tr>`;
    }

    function mensajeHistorial(texto) {
        el('certInfHistTabla').innerHTML = `<tr><td colspan="6" class="tw:px-4 tw:py-8 tw:text-center tw:text-[0.8125rem] tw:text-slate-500">${esc(texto)}</td></tr>`;
    }

    window.cargarHistorialCertInf = (offset = 0, inmediato = false) => {
        clearTimeout(histTimer);
        histTimer = setTimeout(async () => {
            const n = ++histConsulta;
            histOffset = offset;
            const q = new URLSearchParams({ search: valor('certInfHistBuscar'), offset });
            if (!el('certInfHistTabla').children.length) mensajeHistorial('Cargando…');
            try {
                const r = await fetch(`${URL_HIST}?${q}`, { headers: { Accept: 'application/json' } });
                const j = await r.json().catch(() => ({}));
                if (n !== histConsulta) return;
                if (!r.ok) throw new Error(r.status === 419 || r.status === 401 ? 'La sesión expiró. Recarga la página.' : (j.message || 'No se pudo cargar el histórico.'));
                histTotal = j.total || 0;
                if (j.data.length) el('certInfHistTabla').innerHTML = j.data.map(filaHistorial).join('');
                else mensajeHistorial(valor('certInfHistBuscar') ? 'Ningún certificado coincide con la búsqueda.' : 'Todavía no se ha emitido ningún certificado.');
                el('certInfHistResumen').textContent = histTotal
                    ? `${offset + 1}–${offset + j.data.length} de ${histTotal} ${histTotal === 1 ? 'emisión' : 'emisiones'}` : '';
            } catch (e) {
                if (n !== histConsulta) return;
                histTotal = 0;
                mensajeHistorial(e.message);
                el('certInfHistResumen').textContent = '';
            }
            el('certInfHistAnt').disabled = histOffset === 0;
            el('certInfHistSig').disabled = histOffset + POR_PAGINA >= histTotal;
            el('certInfHistPaginas').style.display = histTotal > POR_PAGINA ? 'flex' : 'none';
        }, inmediato ? 0 : 350);
    };

    window.paginarHistorialCertInf = dir => cargarHistorialCertInf(Math.max(0, histOffset + dir * POR_PAGINA), true);
})();
</script>

{{-- ============ CERTIFICADO DE INFORMÁTICA (DGCFT) ============ Usa $label, $input… del módulo de impresión --}}
<div class="tab-pane fade" id="pane-certificado_inf" role="tabpanel">
    <x-imprimir.pane-header title="Certificado de Informática">
        Formato DGCFT de la SEP. Busca al alumno, elige su curso, captura sus calificaciones y fechas, y genera el PDF.
    </x-imprimir.pane-header>

    <div class="tw:relative">
        <label for="certInfBuscar" class="{{ $label }}">Alumno</label>
        <div class="tw:relative">
            <i data-lucide="search" class="{{ $fieldIcon }}" aria-hidden="true"></i>
            <input type="text" id="certInfBuscar" class="{{ $inputIcon }}" autocomplete="off" placeholder="Matrícula o nombre del alumno"
                   oninput="buscarAlumnosReal(this.value, 'certInfSugerencias', elegirAlumnoCertInf)">
        </div>
        <div id="certInfSugerencias" class="{{ $sugerencias }}" style="display: none;"></div>
    </div>

    <p id="certInfVacio" class="tw:m-0 tw:mt-6 tw:bg-brand-50 tw:px-4 tw:py-3 tw:text-[0.9375rem] tw:text-slate-700">
        Escribe al menos dos letras del nombre o dígitos de la matrícula y elige al alumno de la lista.
    </p>

    <div id="certInfContenido" class="tw:mt-6" style="display: none;">
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-4 tw:border-b tw:border-slate-200 tw:pb-4">
            <p class="tw:m-0 tw:truncate tw:text-[1.125rem] tw:font-semibold tw:leading-tight tw:text-slate-900" id="certInfNombre"></p>
            <x-ui.button icon="printer" onclick="generarCertInf()">Generar certificado</x-ui.button>
        </div>

        <div class="tw:mt-5 tw:grid tw:grid-cols-1 tw:items-start tw:gap-6 tw:xl:grid-cols-[minmax(0,460px)_minmax(0,1fr)]">
            <div class="tw:flex tw:flex-col tw:gap-4" oninput="programarPreviewCertInf()">
                <x-ui.field label="Número de control (matrícula)" for="certInfMatricula">
                    <input type="text" id="certInfMatricula" class="{{ $input }}" maxlength="30">
                </x-ui.field>
                <x-ui.field label="Curso" for="certInfCurso">
                    <select id="certInfCurso" class="{{ $input }}" onchange="cambiarCursoCertInf()">
                        <option value="">Elige el curso…</option>
                        @foreach (config('plantel.inf.cursos') as $clave => $curso)
                        <option value="{{ $clave }}">{{ $curso['nombre'] }}</option>
                        @endforeach
                    </select>
                </x-ui.field>

                <div id="certInfMaterias" role="group" aria-labelledby="certInfMateriasTitulo" style="display: none;">
                    <p id="certInfMateriasTitulo" class="{{ $label }} tw:m-0">Materias y calificación (6 a 10)</p>
                    <p id="certInfSinMaterias" class="tw:m-0 tw:mb-3 tw:bg-brand-50 tw:px-3 tw:py-2 tw:text-[0.875rem] tw:text-slate-700" style="display: none;">Este curso todavía no tiene materias guardadas. Agrégalas y presiona «Guardar lista del curso»; la próxima vez se cargan solas.</p>
                    <div id="certInfAsignaturas" class="tw:flex tw:flex-col tw:gap-2"></div>
                    <div class="tw:mt-3 tw:flex tw:flex-wrap tw:gap-2">
                        <button type="button" id="certInfAgregar" class="{{ $btnSecondary }}" onclick="agregarAsignaturaCertInf()">Agregar materia</button>
                        <button type="button" id="certInfGuardarLista" class="{{ $btnSecondary }}" onclick="guardarMateriasCertInf()">Guardar lista del curso</button>
                    </div>
                </div>

                <x-ui.field label="Total de materias del curso" for="certInfTotal">
                    <input type="number" id="certInfTotal" class="{{ $input }}" min="1" max="20" step="1">
                </x-ui.field>
                <div class="tw:grid tw:grid-cols-2 tw:gap-3">
                    <x-ui.field label="Inicio de estudios" for="certInfInicio">
                        <input type="date" id="certInfInicio" class="{{ $input }}">
                    </x-ui.field>
                    <x-ui.field label="Fin de estudios" for="certInfFin">
                        <input type="date" id="certInfFin" class="{{ $input }}">
                    </x-ui.field>
                    <x-ui.field label="Libro No." for="certInfLibro">
                        <input type="text" id="certInfLibro" class="{{ $input }}" maxlength="8">
                    </x-ui.field>
                    <div>
                        <p class="{{ $label }} tw:m-0">Folio No.</p>
                        <p id="certInfFolio" class="tw:m-0 tw:text-[0.9375rem] tw:font-semibold tw:text-slate-900" aria-live="polite">—</p>
                        <p id="certInfFolioNota" class="tw:m-0 tw:text-[0.8125rem] tw:text-slate-600">Se asigna solo al generar.</p>
                    </div>
                </div>
                <x-ui.field label="Fecha de expedición" for="certInfExpedicion">
                    <input type="date" id="certInfExpedicion" class="{{ $input }}">
                </x-ui.field>
            </div>

            <figure class="tw:m-0 tw:bg-slate-100 tw:p-4 tw:sm:p-6">
                <iframe id="certInfPreview" title="Vista previa del certificado" class="tw:block tw:h-[760px] tw:w-full tw:border tw:border-slate-300 tw:bg-white"></iframe>
                <figcaption class="tw:mt-3 tw:text-center tw:text-[0.8125rem] tw:text-slate-600" id="certInfEstado" aria-live="polite"></figcaption>
            </figure>
        </div>
    </div>

    {{-- Histórico: un renglón por cada vez que se generó un certificado --}}
    <section class="tw:mt-8 tw:border-t tw:border-slate-200 tw:pt-6" aria-labelledby="certInfHistTitulo">
        <div class="tw:mb-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
            <h3 id="certInfHistTitulo" class="{{ $sectionTitle }} tw:mb-0"><i data-lucide="history" class="tw:size-3.5"></i> Certificados emitidos</h3>
            <div class="tw:relative tw:w-full tw:sm:w-64">
                <i data-lucide="search" class="{{ $fieldIcon }} tw:size-4"></i>
                <input type="search" id="certInfHistBuscar" class="{{ $inputSm }} tw:pl-9" placeholder="Folio, alumno o matrícula…" aria-label="Buscar certificados emitidos"
                       oninput="cargarHistorialCertInf(0)">
            </div>
        </div>
        <div class="tw:overflow-x-auto tw:border tw:border-slate-200">
            <table class="tw:w-full tw:border-collapse tw:text-left">
                <thead class="tw:bg-slate-50">
                    <tr class="tw:border-b tw:border-slate-200">
                        @foreach (['Folio', 'Alumno', 'Curso', 'Expedición', 'Emitido'] as $th)
                        <th class="tw:px-4 tw:py-2.5 tw:text-[0.6875rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500">{{ $th }}</th>
                        @endforeach
                        <th class="tw:px-4 tw:py-2.5"><span class="tw:sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody id="certInfHistTabla" class="tw:divide-y tw:divide-slate-100"></tbody>
            </table>
        </div>
        <div class="tw:mt-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
            <p id="certInfHistResumen" class="tw:m-0 tw:text-[0.8125rem] tw:text-slate-600" aria-live="polite"></p>
            <div id="certInfHistPaginas" style="display: flex; gap: 8px;">
                <button type="button" id="certInfHistAnt" class="{{ $btnSecondary }}" onclick="paginarHistorialCertInf(-1)">Anteriores</button>
                <button type="button" id="certInfHistSig" class="{{ $btnSecondary }}" onclick="paginarHistorialCertInf(1)">Siguientes</button>
            </div>
        </div>
    </section>
</div>

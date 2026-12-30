<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

use Carbon\Carbon;

class ListasAsistenciasController extends Controller
{
    public function index()
    {
        return view('listas_asistencias.index');
    }

    public function bti()
    {
        return view('listas_asistencias.bti');
    }

    public function bgneS()
    {
        return view('listas_asistencias.bgneS');
    }

    public function bgneD()
    {
        return view('listas_asistencias.bgneD');
    }

    /**
     * GET a la API que devuelve una lista ({data: [...]} o [...]). Laravel no consulta la base de datos.
     */
    private function listaApi(string $ruta, array $query = [], int $timeout = 10): array
    {
        try {
            $res = \Illuminate\Support\Facades\Http::timeout($timeout)->get(config('services.api.base_url') . $ruta, $query);
            if ($res->successful()) {
                $json = $res->json();
                $lista = is_array($json) ? ($json['data'] ?? $json) : [];
                return is_array($lista) && array_is_list($lista) ? $lista : [];
            }
            \Illuminate\Support\Facades\Log::warning("ListasAsistencias: la API respondió {$res->status()} en {$ruta}");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("ListasAsistencias: no se pudo consultar {$ruta}: " . $e->getMessage());
        }
        return [];
    }

    public function moduloImprimir()
    {
        // Todo viene de la API (Laravel no consulta la base de datos)
        $aObjetos = fn(array $lista) => collect(array_map(fn($item) => (object) $item, $lista));
        $grupos = $aObjetos($this->listaApi('/grupos', ['limit' => 1000]));
        $docentes = $aObjetos($this->listaApi('/docentes'));
        $materias = $aObjetos($this->listaApi('/materias', ['limit' => 1000]));
        $horarios = $aObjetos($this->listaApi('/horarios/asignaciones'));

        return view('reportes.imprimir', compact('docentes', 'grupos', 'horarios', 'materias'));
    }

    public function getAlumnosGrupo($id)
    {
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get(config('services.api.base_url') . '/alumnos_by_grupo/' . (int) $id);
            if ($response->successful()) {
                $raw = $response->json();
                $alumnosApi = is_array($raw) ? ($raw['data'] ?? $raw) : [];
                $alumnosApi = array_values(array_filter(is_array($alumnosApi) ? $alumnosApi : [], function($item) {
                    $st = strtoupper($item['statusAlumno'] ?? $item['status'] ?? 'ACTIVO');
                    return $st === 'ACTIVO';
                }));
                return response()->json([
                    'success' => true,
                    'total' => count($alumnosApi),
                    'data' => $alumnosApi
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ListasAsistencias: no se pudieron consultar los alumnos del grupo: ' . $e->getMessage());
        }

        return response()->json([
            'success' => false,
            'error' => 'No se pudieron obtener los alumnos del grupo desde el servicio escolar.',
            'total' => 0,
            'data' => []
        ], 502);
    }

    public function generarPdfAsistencia(Request $request)
    {
        $apiUrl = config('services.api.base_url');
        $idGrupo = $request->get('id_grupo');
        $idDocente = $request->get('id_docente');
        $docenteNombreParam = $request->get('docente_nombre');
        $materiaNombreParam = $request->get('materia');
        $trimestreParam = $request->get('trimestre', '1');

        $grupo = null;

        // Grupo desde la API
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(10)->get($apiUrl . '/getGrupo/' . (int) $idGrupo);
            $datosGrupo = $res->successful() ? $res->json() : null;
            if (is_array($datosGrupo) && !empty($datosGrupo['id'])) {
                $grupo = (object) $datosGrupo;
            }
        } catch (\Throwable $e) {}

        // Si aún no existe, construir objeto seguro con parámetros del request
        if (!$grupo) {
            $grupo = (object)[
                'id' => $idGrupo,
                'clave' => $request->get('clave_grupo', 'GRUPO'),
                'id_centroTrabajo' => $request->get('id_centro_trabajo', 3),
                'fechaInicio' => $request->get('fecha_inicio', date('Y-m-d')),
                'modalidadHorario' => $request->get('modalidad', 'DOMINGO')
            ];
        }

        // Determinar Docente
        $docenteNombre = $docenteNombreParam;
        if ((!$docenteNombre || $docenteNombre === 'Docente no seleccionado (general)') && $idDocente) {
            foreach ($this->listaApi('/docentes') as $doc) {
                if ((int) ($doc['idDocente'] ?? 0) === (int) $idDocente) {
                    $docenteNombre = trim(($doc['nombreDocente'] ?? '') . ' ' . ($doc['apPaternoDocente'] ?? '') . ' ' . ($doc['apMaternoDocente'] ?? ''));
                    break;
                }
            }
        }
        if (!$docenteNombre || $docenteNombre === 'Docente no seleccionado (general)') {
            $docenteNombre = 'DOCENTE ASIGNADO';
        }

        // Determinar Asignatura
        $materiaNombre = $materiaNombreParam;
        if (!$materiaNombre && $idDocente && $idGrupo) {
            foreach ($this->listaApi('/getHorariosGrupo/' . (int) $idGrupo) as $h) {
                if ((int) ($h['id_docente'] ?? 0) === (int) $idDocente && !empty($h['materia_nombre'])) {
                    $materiaNombre = $h['materia_nombre'];
                    break;
                }
            }
        }
        if (!$materiaNombre) {
            $materiaNombre = 'MATERIA GENERAL';
        }

        // Determinar Trimestre / Semestre
        preg_match('/\d+/', (string)$trimestreParam, $matches);
        $trimestreNum = !empty($matches) ? intval($matches[0]) : 1;
        $centroId = $grupo->id_centroTrabajo ?? $grupo->idCentroTrabajo ?? 3;
        $isBti = ($centroId == 2);
        $periodLabel = $isBti ? "{$trimestreNum}° SEMESTRE" : "{$trimestreNum}TO TRIMESTRE";

        // Determinar grupo display
        $claveGrupo = $grupo->clave ?? 'GRUPO';
        $grupoDisplay = "{$claveGrupo} {$periodLabel}";

        // Detectar si el grupo es Escolarizado (Lunes a Viernes) o Sabatino / Dominical
        $modalidad = strtoupper($grupo->modalidadHorario ?? $request->get('modalidad', ''));
        $isDomingo = str_contains($modalidad, 'DOMINGO');
        $isSabado = str_contains($modalidad, 'SABADO') || str_contains($modalidad, 'SÁBADO');
        $isEscolarizado = !$isDomingo && !$isSabado;

        // Determinar fecha de inicio y fin
        $fechaInicioParam = $request->get('fecha_inicio');
        $fechaFinParam = $request->get('fecha_fin');
        $periodoEscolarizado = $request->get('periodo_escolarizado', '1');
        $fechaInicioGrupo = $grupo->fechaInicio ?? null;

        if ($isEscolarizado) {
            // Determinar año base
            $year = Carbon::now()->year;
            if (!empty($fechaInicioGrupo) && $fechaInicioGrupo !== '0000-00-00') {
                try {
                    $year = Carbon::parse($fechaInicioGrupo)->year;
                } catch (\Throwable $e) {}
            }

            if ($periodoEscolarizado === '2') {
                $startDate = Carbon::create($year, 11, 2);
                $endDate = Carbon::create($year, 12, 18);
            } elseif ($periodoEscolarizado === 'custom' || (!empty($fechaInicioParam) && !empty($fechaFinParam))) {
                try {
                    $startDate = Carbon::parse($fechaInicioParam);
                } catch (\Throwable $e) {
                    $startDate = Carbon::create($year, 8, 31);
                }
                try {
                    $endDate = !empty($fechaFinParam) ? Carbon::parse($fechaFinParam) : null;
                } catch (\Throwable $e) {
                    $endDate = null;
                }
            } else {
                // 1° Periodo por defecto (31 de Agosto al 30 de Octubre)
                $startDate = Carbon::create($year, 8, 31);
                $endDate = Carbon::create($year, 10, 30);
            }

            // Si la fecha cae en fin de semana, comenzar el lunes siguiente
            if ($startDate->isWeekend()) {
                $startDate = $startDate->next(Carbon::MONDAY);
            }
        } else {
            // Sabatino / Dominical
            $fechaInicioStr = $fechaInicioParam ?: ($fechaInicioGrupo ?: date('Y-m-d'));
            try {
                $startDate = Carbon::parse($fechaInicioStr);
            } catch (\Throwable $e) {
                $startDate = Carbon::now();
            }
            $weeksOffset = ($trimestreNum - 1) * 13;
            $startDate = $startDate->copy()->addWeeks($weeksOffset);
            $endDate = null;
        }

        $mesesNombres = [
            1 => 'ENE', 2 => 'FEB', 3 => 'MAR', 4 => 'ABR',
            5 => 'MAY', 6 => 'JUN', 7 => 'JUL', 8 => 'AGO',
            9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DIC'
        ];
        $letrasDiasSemana = [
            1 => 'L', 2 => 'M', 3 => 'M', 4 => 'J', 5 => 'V'
        ];

        $columnasFechas = [];

        if ($isEscolarizado) {
            // Escolarizado: Fechas de Lunes a Viernes sin división de parciales
            // Máxima cantidad posible de días en una sola hoja (45 días hábiles = 9 semanas)
            $totalDias = 45;
            $curDate = $startDate->copy();

            while (count($columnasFechas) < $totalDias) {
                if ($endDate && $curDate->gt($endDate)) {
                    break;
                }
                if ($curDate->isWeekday()) {
                    $mesNum = $curDate->month;
                    $mesNom = $mesesNombres[$mesNum] ?? strtoupper($curDate->translatedFormat('M'));
                    $letra = $letrasDiasSemana[$curDate->dayOfWeekIso] ?? 'L';

                    $columnasFechas[] = [
                        'index' => count($columnasFechas),
                        'fecha_full' => $curDate->format('Y-m-d'),
                        'dia' => $curDate->format('j'),
                        'mes' => $mesNom,
                        'mes_num' => $mesNum,
                        'letra_dia' => $letra,
                        'eval' => null // En escolarizado no se dividen por evaluaciones
                    ];
                }
                $curDate->addDay();
            }
        } else {
            // Sabatino o Dominical (13 semanas por trimestre con evaluaciones P.1 y P.2)
            $dayLetter = $isDomingo ? 'D' : ($isSabado ? 'S' : 'D');
            $totalSemanas = 13;

            for ($i = 0; $i < $totalSemanas; $i++) {
                $date = $startDate->copy()->addWeeks($i);
                $mesNum = $date->month;
                $mesNom = $mesesNombres[$mesNum] ?? strtoupper($date->translatedFormat('M'));

                $eval = null;
                if ($i == 5 || $i == 6) {
                    $eval = 'P.1';
                } elseif ($i == 11 || $i == 12) {
                    $eval = 'P.2';
                }

                $columnasFechas[] = [
                    'index' => $i,
                    'fecha_full' => $date->format('Y-m-d'),
                    'dia' => $date->format('j'),
                    'mes' => $mesNom,
                    'mes_num' => $mesNum,
                    'letra_dia' => $dayLetter,
                    'eval' => $eval
                ];
            }
        }

        // Si es escolarizado, agregar el rango de fechas reales al nombre del grupo
        if ($isEscolarizado && !empty($columnasFechas)) {
            $primerDia = $columnasFechas[0];
            $ultimoDia = end($columnasFechas);
            $rangoTexto = "({$primerDia['dia']}/{$primerDia['mes']} - {$ultimoDia['dia']}/{$ultimoDia['mes']})";
            $grupoDisplay = "{$claveGrupo} {$periodLabel} {$rangoTexto}";
        }

        // Agrupar meses consecutivos para colspan
        $mesesAgrupados = [];
        foreach ($columnasFechas as $col) {
            $lastIndex = count($mesesAgrupados) - 1;
            if ($lastIndex >= 0 && $mesesAgrupados[$lastIndex]['mes'] === $col['mes']) {
                $mesesAgrupados[$lastIndex]['colspan']++;
            } else {
                $mesesAgrupados[] = [
                    'mes' => $col['mes'],
                    'colspan' => 1
                ];
            }
        }

        // Alumnos del grupo desde la API
        $rawAlumnos = [];
        try {
            $resAlumnos = \Illuminate\Support\Facades\Http::timeout(10)->get($apiUrl . '/alumnos_by_grupo/' . (int) $idGrupo);
            if ($resAlumnos->successful()) {
                $json = $resAlumnos->json();
                $rawAlumnos = $json['data'] ?? $json ?? [];
                $rawAlumnos = array_values(array_filter($rawAlumnos, function($item) {
                    $itemArr = (array)$item;
                    $st = strtoupper($itemArr['statusAlumno'] ?? $itemArr['status'] ?? 'ACTIVO');
                    return $st === 'ACTIVO';
                }));
            }
        } catch (\Throwable $e) {}

        $listaAlumnos = [];
        $num = 1;
        foreach ($rawAlumnos as $al) {
            $item = (array)$al;
            $nombre = $item['nombre'] ?? '';
            $apPaterno = $item['apPaterno'] ?? $item['ap_paterno'] ?? '';
            $apMaterno = $item['apMaterno'] ?? $item['ap_materno'] ?? '';
            $matricula = $item['numeroControl'] ?? $item['matricula'] ?? $item['num_control'] ?? '';

            $nombreCompleto = trim("{$apPaterno} {$apMaterno} {$nombre}");
            if (empty($nombreCompleto)) continue;

            $listaAlumnos[] = [
                'num' => $num++,
                'nombre' => $nombreCompleto,
                'matricula' => $matricula
            ];
        }

        // Ordenar alfabéticamente
        usort($listaAlumnos, function($a, $b) {
            return strcmp($a['nombre'], $b['nombre']);
        });

        // Reasignar numeración secuencial
        for ($k = 0; $k < count($listaAlumnos); $k++) {
            $listaAlumnos[$k]['num'] = $k + 1;
        }

        // Asegurar que la estructura quepa en exactamente 1 sola hoja y deje espacio óptimo para firmar
        $numAlumnosReales = count($listaAlumnos);
        if ($numAlumnosReales < 18) {
            $totalFilasDeseadas = max(18, $numAlumnosReales + 2);
        } else {
            $totalFilasDeseadas = min(22, $numAlumnosReales + 1);
        }
        $currNum = $numAlumnosReales + 1;
        while (count($listaAlumnos) < $totalFilasDeseadas) {
            $listaAlumnos[] = [
                'num' => $currNum++,
                'nombre' => '',
                'matricula' => ''
            ];
        }

        // Cargar vista PDF
        $cctLabel = ($centroId == 3) ? 'BGNE' : (($centroId == 2) ? 'BTI' : 'INF');
        $pdf = Pdf::loadView('listas_asistencias.pdf_asistencia_oficial', [
            'docente' => mb_strtoupper($docenteNombre, 'UTF-8'),
            'asignatura' => mb_strtoupper($materiaNombre, 'UTF-8'),
            'grupo' => mb_strtoupper($grupoDisplay, 'UTF-8'),
            'columnasFechas' => $columnasFechas,
            'mesesAgrupados' => $mesesAgrupados,
            'alumnos' => $listaAlumnos,
            'totalSemanas' => count($columnasFechas),
            'cct' => $cctLabel,
            'isEscolarizado' => $isEscolarizado
        ])->setPaper('letter', 'landscape');

        return $pdf->stream("lista_asistencia_{$claveGrupo}.pdf");
    }

    public function generarPdfAttendance()
    {
        // Método de test anterior conservado
        $materia = 'Programación Orientada a Objetos';
        $docente = 'Ing. Juan Carlos Pérez Gómez';
        $grupo = '3° Semestre - Grupo A';
        
        $alumnos = [
            ['num' => 1, 'num_control' => '20260001', 'nombre' => 'Pérez López Juan'],
            ['num' => 2, 'num_control' => '20260002', 'nombre' => 'Gómez García María'],
            ['num' => 3, 'num_control' => '20260003', 'nombre' => 'Hernández Ruiz Carlos'],
            ['num' => 4, 'num_control' => '20260004', 'nombre' => 'Martínez Díaz Sofía'],
            ['num' => 5, 'num_control' => '20260005', 'nombre' => 'Sánchez Torres Pedro'],
        ];
        $pdf = Pdf::loadView('listas_asistencias.pdf_formato', compact('materia', 'docente', 'grupo', 'alumnos'));
        return $pdf->stream('lista_asistencia.pdf');
    }

    /**
     * Acta de calificaciones (ordinario) del BTI.
     * Docente, asignatura, examen y fechas se imprimen tal cual llegan; si vienen vacíos quedan en blanco.
     */
    public function generarPdfActaOrdinario(Request $request)
    {
        $request->validate([
            'id_grupo' => 'required',
            'fecha_examen' => 'nullable|date',
            'fecha_entrega' => 'nullable|date',
        ]);

        $idGrupo = $request->get('id_grupo');
        $mayus = fn($v) => mb_strtoupper(trim((string) $v), 'UTF-8');

        $grupo = $this->grupoPorId($idGrupo);
        $claveGrupo = $grupo->clave ?? $request->get('clave_grupo', '');

        $fecha = function ($valor) {
            if (!$valor) return '';
            try { return Carbon::parse($valor)->format('d/m/Y'); } catch (\Throwable $e) { return ''; }
        };

        // Ciclo escolar según la fecha de examen (o la de hoy): ago-dic / feb-jul
        $ref = $request->filled('fecha_examen') ? Carbon::parse($request->get('fecha_examen')) : Carbon::now();
        $ciclo = $ref->month >= 8 ? "AGO-DIC {$ref->year}" : "FEB-JUL {$ref->year}";

        $alumnos = $this->alumnosParaActa($idGrupo, $grupo);

        $pdf = Pdf::loadView('actas_ordinario.pdf_acta_ordinario', [
            'grupo'        => $mayus($claveGrupo),
            'docente'      => $mayus($request->get('docente_nombre', '')),
            'asignatura'   => $mayus($request->get('materia', '')),
            'examen'       => $mayus($request->get('examen', '')),
            'fechaExamen'  => $fecha($request->get('fecha_examen')),
            'fechaEntrega' => $fecha($request->get('fecha_entrega')),
            'ciclo'        => $ciclo,
            'alumnos'      => $alumnos,
        ])->setPaper('letter', 'landscape');

        $archivo = 'acta_ordinario_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($claveGrupo ?: $idGrupo)) . '.pdf';
        return $pdf->stream($archivo);
    }

    /**
     * Acta de calificaciones finales (ordinario) del BGNE, por trimestre ("módulo").
     * Las fechas de inicio/fin llegan precalculadas desde el front (editables); la de entrega es manual.
     */
    public function generarPdfActaOrdinarioBgne(Request $request)
    {
        $request->validate([
            'id_grupo' => 'required',
            'trimestre' => 'nullable|integer|between:1,6',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
            'fecha_entrega' => 'nullable|date',
        ]);

        $idGrupo = $request->get('id_grupo');
        $mayus = fn($v) => mb_strtoupper(trim((string) $v), 'UTF-8');
        $grupo = $this->grupoPorId($idGrupo);
        $claveGrupo = $grupo->clave ?? $request->get('clave_grupo', '');

        // "05 DE SEPTIEMBRE 2026", como en el formato en papel
        $fechaLarga = function ($valor) use ($mayus) {
            if (!$valor) return '';
            try { return $mayus(Carbon::parse($valor)->locale('es')->translatedFormat('d \d\e F Y')); } catch (\Throwable $e) { return ''; }
        };

        $sistema = $this->sistemaBgne($grupo, $request->get('modalidad', ''));

        // Logo propio del BGNE si existe; si no, el institucional
        $logo = file_exists(public_path('img/logo_bgne.png')) ? 'img/logo_bgne.png' : 'img/logo.png';

        $pdf = Pdf::loadView('actas_ordinario.pdf_acta_ordinario_bgne', [
            'grupo'        => $mayus($claveGrupo),
            'docente'      => $mayus($request->get('docente_nombre', '')),
            'asignatura'   => $mayus($request->get('materia', '')),
            'trimestre'    => $request->filled('trimestre') ? (int) $request->get('trimestre') : null,
            'fechaInicio'  => $fechaLarga($request->get('fecha_inicio')),
            'fechaFin'     => $fechaLarga($request->get('fecha_fin')),
            'fechaEntrega' => $fechaLarga($request->get('fecha_entrega')),
            'sistema'      => $sistema,
            'logo'         => $logo,
            'alumnos'      => $this->alumnosParaActa($idGrupo, $grupo),
        ])->setPaper('letter', 'landscape');

        $archivo = 'acta_bgne_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($claveGrupo ?: $idGrupo)) . '.pdf';
        return $pdf->stream($archivo);
    }

    /** Sistema del grupo según su modalidad: SÁBADOS / DOMINGOS (o la modalidad tal cual, p. ej. en BTI). */
    private function sistemaBgne(?object $grupo, $modalidadRespaldo = ''): string
    {
        $modalidad = mb_strtoupper(trim((string) ($grupo->modalidadHorario ?? $modalidadRespaldo)), 'UTF-8');
        if (str_contains($modalidad, 'DOMINGO')) return 'DOMINGOS';
        if (str_contains($modalidad, 'SABADO') || str_contains($modalidad, 'SÁBADO')) return 'SÁBADOS';
        return $modalidad;
    }

    /**
     * Control de calificaciones extraordinarias (BTI y BGNE, mismo formato). Solo se llenan la clave del grupo
     * y el sistema; el docente escribe a mano alumnos, asignatura, módulo/semestre y calificaciones.
     */
    public function generarPdfControlExtra(Request $request)
    {
        $request->validate([
            'id_grupo' => 'required',
            'plantel' => 'nullable|in:BTI,BGNE',
            'renglones' => 'nullable|integer|between:1,30',
        ]);
        $esBti = $request->get('plantel') === 'BTI';

        $idGrupo = $request->get('id_grupo');
        $grupo = $this->grupoPorId($idGrupo);
        $claveGrupo = mb_strtoupper(trim((string) ($grupo->clave ?? $request->get('clave_grupo', ''))), 'UTF-8');

        $pdf = Pdf::loadView('actas_ordinario.pdf_control_extra', [
            'grupo'     => $claveGrupo,
            'sistema'   => $this->sistemaBgne($grupo, $request->get('modalidad', '')),
            'renglones' => (int) ($request->get('renglones') ?: 10),
            'titulo'    => $esBti ? 'Bachillerato Tecnológico Interamericano' : 'Bachillerato Interamericano',
            'periodo'   => $esBti ? 'Semestre' : 'Módulo',
            // BTI: logo institucional por defecto (como su acta ordinaria); BGNE: el suyo si existe
            'logo'      => $esBti ? null : (file_exists(public_path('img/logo_bgne.png')) ? 'img/logo_bgne.png' : 'img/logo.png'),
        ])->setPaper('letter', 'landscape');

        $archivo = 'extraordinarios_' . ($esBti ? 'bti_' : 'bgne_') . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($claveGrupo ?: $idGrupo)) . '.pdf';
        return $pdf->stream($archivo);
    }

    /** Grupo por id (vía API). */
    private function grupoPorId($idGrupo): ?object
    {
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(4)->get(config('services.api.base_url') . '/getGrupo/' . $idGrupo);
            if ($res->successful()) {
                return (object) ($res->json()['data'] ?? $res->json());
            }
        } catch (\Throwable $e) {}
        return null;
    }

    /**
     * Alumnos del grupo para el acta, en mayúsculas, separados en apellidos/nombre y en orden alfabético.
     * Grupo activo: solo los alumnos ACTIVO. Grupo inactivo (ya terminó): todos los ligados al grupo,
     * igual que en la captura de calificaciones (al cerrar el grupo sus alumnos dejan de estar ACTIVO).
     */
    private function alumnosParaActa($idGrupo, ?object $grupo = null): array
    {
        $mayus = fn($v) => mb_strtoupper(trim((string) $v), 'UTF-8');
        $grupoActivo = strtoupper((string) ($grupo->statusGrupo ?? 'ACTIVO')) === 'ACTIVO';
        $alumnos = [];
        foreach ($this->alumnosActivosGrupo($idGrupo, !$grupoActivo) as $al) {
            $al = (array) $al;
            $fila = [
                'apPaterno' => $mayus($al['apPaterno'] ?? $al['ap_paterno'] ?? ''),
                'apMaterno' => $mayus($al['apMaterno'] ?? $al['ap_materno'] ?? ''),
                'nombre'    => $mayus($al['nombre'] ?? ''),
            ];
            if ($fila['apPaterno'] . $fila['apMaterno'] . $fila['nombre'] !== '') {
                $alumnos[] = $fila;
            }
        }

        // Orden alfabético ignorando acentos (JIMENEZ y JIMÉNEZ quedan juntos)
        $clave = fn($a) => strtr("{$a['apPaterno']} {$a['apMaterno']} {$a['nombre']}",
            ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N~']);
        usort($alumnos, fn($a, $b) => strcmp($clave($a), $clave($b)));
        return $alumnos;
    }

    /** Alumnos activos de un grupo (vía API); con $todos, todos los ligados sin importar su estatus. */
    private function alumnosActivosGrupo($idGrupo, bool $todos = false): array
    {
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(4)->get(config('services.api.base_url') . '/alumnos_by_grupo/' . $idGrupo);
            if ($res->successful()) {
                $json = $res->json();
                $lista = array_values(array_filter($json['data'] ?? $json ?? [], function ($item) use ($todos) {
                    if ($todos) return true;
                    $item = (array) $item;
                    return strtoupper($item['statusAlumno'] ?? $item['status'] ?? 'ACTIVO') === 'ACTIVO';
                }));
                return $lista;
            }
            \Illuminate\Support\Facades\Log::warning("alumnos_by_grupo/{$idGrupo} respondió HTTP {$res->status()}");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("alumnos_by_grupo/{$idGrupo}: " . $e->getMessage());
        }
        return [];
    }
}
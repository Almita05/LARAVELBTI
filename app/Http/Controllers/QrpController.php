<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Analizador del reporte de caja (.QRP): cuánto se cobró por concepto (colegiaturas, exámenes, otros).
 *
 * El reporte trae nombres, recibos e importes, así que:
 *   - el archivo temporal se borra siempre, también cuando el análisis falla;
 *   - en el log solo quedan totales y errores recortados, nunca los movimientos.
 */
class QrpController extends Controller
{
    private const CARPETA_TEMPORAL = 'qrp_temp';

    /** Temporales que quedaron de ejecuciones interrumpidas se borran después de este tiempo. */
    private const VIDA_TEMPORAL_SEGUNDOS = 3600;

    public function index()
    {
        return view('qrp.analizar');
    }

    /** Buscador del alumno (nombre o matrícula) para el estado de cuenta. */
    public function buscarAlumno(Request $request)
    {
        $texto = trim((string) $request->query('q'));
        if (mb_strlen($texto) < 2) {
            return response()->json(['success' => true, 'alumnos' => []]);
        }

        try {
            $respuesta = Http::timeout(15)->acceptJson()->get(
                rtrim((string) config('services.api.base_url'), '/') . '/alumnos',
                ['search' => mb_substr($texto, 0, 80), 'limit' => 15]
            );
        } catch (\Throwable $e) {
            Log::warning('Analizador QRP: falló la búsqueda de alumnos', ['error' => mb_substr($e->getMessage(), 0, 300)]);
            return response()->json(['success' => false, 'alumnos' => [], 'message' => 'No hubo conexión con el sistema.']);
        }

        $alumnos = collect($respuesta->successful() ? ($respuesta->json('data') ?? []) : [])
            ->filter(fn ($a) => !empty($a['idAlumno']))
            ->map(fn ($a) => [
                // Muchos alumnos no tienen número de control capturado: se elige por idAlumno
                'idAlumno'      => (int) $a['idAlumno'],
                'numeroControl' => (string) ($a['numeroControl'] ?? ''),
                'nombre'        => trim(($a['nombre'] ?? '') . ' ' . ($a['apPaterno'] ?? '') . ' ' . ($a['apMaterno'] ?? '')),
                'grupo'         => $a['nombreGrupoTexto'] ?? ($a['clave_grupo'] ?? ''),
            ])
            ->values();

        return response()->json(['success' => $respuesta->successful(), 'alumnos' => $alumnos]);
    }

    public function analizar(Request $request)
    {
        $request->validate([
            'archivo_qrp'    => ['required', 'file', 'max:51200'],
            'id_alumno'      => ['nullable', 'integer', 'min:1'],
            'alumno_texto'   => ['nullable', 'string', 'max:200'],
        ], [
            'archivo_qrp.required'  => 'Debes seleccionar un archivo QRP.',
            'archivo_qrp.file'      => 'El archivo seleccionado no es válido.',
            'archivo_qrp.max'       => 'El archivo no puede superar los 50 MB.',
            'id_alumno.*'           => 'El alumno elegido no es válido. Vuelve a buscarlo.',
        ]);

        $archivo = $request->file('archivo_qrp');
        $nombreOriginal = $archivo->getClientOriginalName();

        if (strtolower($archivo->getClientOriginalExtension()) !== 'qrp') {
            return $this->error('El archivo debe tener extensión .QRP.');
        }

        $scriptPython = base_path('python/qrp_parser.py');
        if (!is_file($scriptPython)) {
            Log::error('Analizador QRP: no existe el script', ['script' => $scriptPython]);
            return $this->error('El analizador no está instalado en el servidor. Avisa a sistemas.');
        }

        $this->limpiarTemporalesViejos();

        $disco = Storage::disk('local');
        $rutaRelativa = $archivo->storeAs(self::CARPETA_TEMPORAL, uniqid('qrp_', true) . '.qrp', 'local');
        if ($rutaRelativa === false) {
            return $this->error('No se pudo guardar el archivo para analizarlo. Intenta de nuevo.');
        }
        $rutaCompleta = $disco->path($rutaRelativa);

        try {
            // Intérprete configurable (QRP_PYTHON en .env). En Windows, "python3"/"python" suelen
            // resolver al alias de la Microsoft Store, que no ejecuta nada; por eso el valor por
            // defecto ahí es el lanzador "py -3".
            $python = config('services.qrp.python')
                ?: (PHP_OS_FAMILY === 'Windows' ? 'py -3' : 'python3');

            $comando = (is_file($python) ? escapeshellarg($python) : $python)
                . ' ' . escapeshellarg($scriptPython)
                . ' ' . escapeshellarg($rutaCompleta);

            $salida = [];
            $codigoSalida = 0;
            $inicio = microtime(true);
            exec($comando . ' 2>&1', $salida, $codigoSalida);
            $duracionMs = (int) round((microtime(true) - $inicio) * 1000);

            $textoSalida = preg_replace('/^\xEF\xBB\xBF/', '', trim(implode(PHP_EOL, $salida)));

            // El parser siempre imprime JSON, también cuando no encuentra movimientos (sale con
            // código 1). Primero se intenta leer ese JSON para mostrar su mensaje.
            $resultado = json_decode($textoSalida, true);

            if (!is_array($resultado)) {
                Log::error('Analizador QRP: Python no devolvió JSON', [
                    'codigo'      => $codigoSalida,
                    'duracion_ms' => $duracionMs,
                    'salida'      => mb_substr($textoSalida, 0, 500),
                ]);

                if (preg_match('/Python was not found|no se reconoce|is not recognized|command not found|No such file/i', $textoSalida)) {
                    return $this->error(
                        'El servidor no encontró Python para analizar el archivo. Configura QRP_PYTHON en el .env '
                        . 'con la ruta completa del intérprete (ahora se usa: ' . $python . ').'
                    );
                }

                return $this->error('No se pudo analizar el archivo. Revisa que sea el reporte .QRP exportado de caja.');
            }

            if (($resultado['success'] ?? false) !== true) {
                Log::warning('Analizador QRP: archivo sin resultados', [
                    'codigo'      => $codigoSalida,
                    'duracion_ms' => $duracionMs,
                    'mensaje'     => mb_substr((string) ($resultado['message'] ?? ''), 0, 300),
                ]);

                return $this->error($resultado['message'] ?? 'No se pudo procesar el archivo QRP.');
            }

            $movimientos = $resultado['movimientos'] ?? [];
            $totalMovimientos = $resultado['total_movimientos'] ?? count($movimientos);

            Log::info('Analizador QRP: archivo analizado', [
                'movimientos' => $totalMovimientos,
                'duracion_ms' => $duracionMs,
            ]);

            return view('qrp.analizar', [
                'movimientos'      => $movimientos,
                'resumen'          => $resultado['resumen'] ?? [],
                'totalMovimientos' => $totalMovimientos,
                'archivoProcesado' => $nombreOriginal,
                'procesado'        => true,
                'estadoCuenta'     => $this->estadoCuenta(
                    (int) $request->input('id_alumno', 0),
                    $resultado['encabezado'] ?? [],
                    $movimientos
                ),
                'alumnoElegido'    => $request->filled('id_alumno') ? [
                    'id_alumno'      => (int) $request->input('id_alumno'),
                    'texto'          => (string) $request->input('alumno_texto', ''),
                ] : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Analizador QRP: error inesperado', ['error' => mb_substr($e->getMessage(), 0, 500)]);

            return $this->error('Ocurrió un error al analizar el archivo. Intenta de nuevo.');
        } finally {
            if (is_file($rutaCompleta)) {
                @unlink($rutaCompleta);
            }
        }
    }

    /**
     * Compara lo que el alumno debería llevar pagado al día de hoy (según el calendario de su grupo)
     * con lo que trae el reporte. Devuelve ['error' => mensaje] si no se puede comparar; el resto del
     * análisis se muestra igual.
     */
    private function estadoCuenta(int $idAlumno, array $encabezado, array $movimientos): array
    {
        // Manda el alumno que eligió el usuario; si no eligió, la matrícula del encabezado del reporte
        $delReporte = trim((string) ($encabezado['matricula'] ?? ''));
        if ($idAlumno < 1 && $delReporte === '') {
            return ['error' => 'El reporte no trae la matrícula del alumno. Búscalo en «Alumno» y vuelve a analizar el archivo.'];
        }
        $consulta = $idAlumno > 0 ? ['id_alumno' => $idAlumno] : ['numero_control' => $delReporte];
        $matricula = $idAlumno > 0 ? null : $delReporte;

        try {
            $respuesta = Http::timeout(15)->acceptJson()->get(
                rtrim((string) config('services.api.base_url'), '/') . '/estado-cuenta/calendario',
                $consulta
            );
        } catch (\Throwable $e) {
            Log::warning('Analizador QRP: no se pudo consultar el calendario', ['error' => mb_substr($e->getMessage(), 0, 300)]);
            return ['error' => 'No se pudo consultar el calendario del alumno. Intenta de nuevo en un momento.'];
        }

        $datos = $respuesta->json();
        if (!$respuesta->successful() || !is_array($datos) || ($datos['success'] ?? false) !== true) {
            $mensaje = is_array($datos) ? ($datos['message'] ?? null) : null;
            if ($respuesta->serverError() || !$mensaje) {
                Log::warning('Analizador QRP: el calendario respondió con error', ['status' => $respuesta->status()]);
                $mensaje = 'No se pudo consultar el calendario del alumno. Intenta de nuevo en un momento.';
            }
            return ['error' => $mensaje, 'matricula' => $matricula];
        }

        // Si se eligió al alumno y el reporte trae otra matrícula, probablemente el archivo es de otra persona
        $deSistema = trim((string) ($datos['alumno']['numeroControl'] ?? ''));
        $aviso = ($idAlumno > 0 && $delReporte !== '' && $deSistema !== '' && $delReporte !== $deSistema)
            ? 'La matrícula del reporte (' . $delReporte . ') no es la del alumno elegido (' . $deSistema . '). Revisa que el archivo sea de este alumno.'
            : null;

        $calendario = $datos['calendario'];
        $costoExamen = (float) ($calendario['costo_examen'] ?? 240) ?: 240.0;
        $deberia = $calendario['deberia_tener'];

        // Lo pagado: clases según las semanas de cada recibo de colegiatura; exámenes por monto
        // (sin recargos), porque un recibo puede cubrir más de un examen.
        $mov = collect($movimientos);
        $clasesPagadas = (int) $mov->where('categoria', 'Colegiatura')->sum('cantidad_colegiaturas');
        $importeExamenes = round((float) $mov->where('categoria', 'Examen')->sum('importe'), 2);
        $examenesPagados = (int) floor(($importeExamenes + 0.005) / $costoExamen);

        $faltaImporteExamenes = max(0, round((float) $deberia['importe_examenes'] - $importeExamenes, 2));

        return [
            'aviso'      => $aviso,
            'alumno'     => $datos['alumno'],
            'calendario' => $calendario,
            'tiene'      => [
                'clases'           => $clasesPagadas,
                'examenes'         => $examenesPagados,
                'importe_examenes' => $importeExamenes,
                'resto_examenes'   => round($importeExamenes - $examenesPagados * $costoExamen, 2),
            ],
            'falta'      => [
                'clases'           => max(0, (int) $deberia['clases'] - $clasesPagadas),
                'examenes'         => (int) ceil($faltaImporteExamenes / $costoExamen - 0.00001),
                'importe_examenes' => $faltaImporteExamenes,
            ],
            'adelanto'   => [
                'clases'           => max(0, $clasesPagadas - (int) $deberia['clases']),
                'importe_examenes' => max(0, round($importeExamenes - (float) $deberia['importe_examenes'], 2)),
            ],
        ];
    }

    private function error(string $mensaje)
    {
        return back()->withErrors(['archivo_qrp' => $mensaje]);
    }

    /** Borra temporales que quedaron de ejecuciones interrumpidas (corte de luz, timeout del servidor…). */
    private function limpiarTemporalesViejos(): void
    {
        $disco = Storage::disk('local');
        $limite = time() - self::VIDA_TEMPORAL_SEGUNDOS;

        foreach ($disco->files(self::CARPETA_TEMPORAL) as $ruta) {
            try {
                if ($disco->lastModified($ruta) < $limite) {
                    $disco->delete($ruta);
                }
            } catch (\Throwable $e) {
                // Si otro proceso lo borró al mismo tiempo, no pasa nada
            }
        }
    }
}

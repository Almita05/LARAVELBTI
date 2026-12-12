<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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

    public function analizar(Request $request)
    {
        $request->validate([
            'archivo_qrp' => ['required', 'file', 'max:51200'],
        ], [
            'archivo_qrp.required' => 'Debes seleccionar un archivo QRP.',
            'archivo_qrp.file'     => 'El archivo seleccionado no es válido.',
            'archivo_qrp.max'      => 'El archivo no puede superar los 50 MB.',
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

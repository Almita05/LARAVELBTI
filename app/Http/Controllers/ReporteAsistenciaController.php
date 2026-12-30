<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ReporteAsistenciaController extends Controller
{
    public function index(Request $request)
    {
        $baseApiUrl = config('services.api.base_url');
        
        // Todos los grupos (activos primero): también se consultan semestres ya terminados
        $grupos = [];
        try {
            $response = Http::timeout(10)->get($baseApiUrl . '/grupos', ['limit' => 2000]);
            if ($response->successful()) {
                $grupos = collect($response->json('data') ?? [])
                    ->map(fn ($g) => [
                        'id' => $g['id'],
                        'clave' => (string) ($g['clave'] ?? ''),
                        'id_centroTrabajo' => (int) ($g['id_centroTrabajo'] ?? 0),
                        'modalidad' => (string) ($g['modalidadHorario'] ?? ''),
                        'activo' => strtoupper((string) ($g['statusGrupo'] ?? 'ACTIVO')) === 'ACTIVO',
                    ])
                    ->sortBy([['activo', 'desc'], ['clave', 'asc']])
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
            // Sin grupos: la vista muestra el aviso
        }

        return view('alumnos.reportes_asistencias', compact('grupos'));
    }

    public function getGrupoReport(Request $request, $id_grupo)
    {
        $baseApiUrl = config('services.api.base_url');
        try {
            $response = Http::get($baseApiUrl . "/reportes/asistencias/grupo/{$id_grupo}");
            if ($response->successful()) {
                return response()->json($response->json());
            }
            return response()->json(
                $response->json() ?? ['error' => 'Error al obtener reporte del grupo'],
                $response->status()
            );
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener reporte del grupo: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reporte BTI del grupo (estadísticas por alumno, por materia y cobertura de captura).
     * Filtros opcionales: desde / hasta (AAAA-MM-DD).
     */
    public function getReporteBtiGrupo(Request $request, $id_grupo)
    {
        return $this->proxyReporte(
            "/reportes/asistencias/bti/grupo/{$id_grupo}",
            $request,
            'Error al obtener el reporte BTI del grupo'
        );
    }

    /**
     * Reporte BTI de un alumno (resumen, por materia, justificantes e historial).
     */
    public function getReporteBtiAlumno(Request $request, $id_grupo, $id_alumno)
    {
        return $this->proxyReporte(
            "/reportes/asistencias/bti/grupo/{$id_grupo}/alumno/{$id_alumno}",
            $request,
            'Error al obtener el reporte BTI del alumno'
        );
    }

    /** Excel del reporte BTI del grupo (lo arma la API); mismos filtros que el reporte. */
    public function excelBtiGrupo(Request $request, $id_grupo)
    {
        $validados = $request->validate([
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d',
            'parcial' => 'nullable|integer|between:1,3',
        ]);
        try {
            $res = Http::timeout(60)->get(
                config('services.api.base_url') . "/reportes/asistencias/bti/grupo/{$id_grupo}/excel",
                array_filter($validados)
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        if (!$res->successful()) {
            return response()->json(['error' => $res->json('error') ?: 'No se pudo generar el Excel.'], $res->status() ?: 502);
        }
        return response($res->body(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => $res->header('Content-Disposition') ?: 'attachment; filename="asistencias.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function proxyReporte(string $ruta, Request $request, string $mensajeError)
    {
        $validados = $request->validate([
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d',
            'parcial' => 'nullable|integer|between:1,3',
        ]);

        try {
            $response = Http::timeout(30)->get(
                config('services.api.base_url') . $ruta,
                array_filter($validados)
            );
            return response()->json(
                $response->json() ?? ['error' => $mensajeError],
                $response->status()
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => $mensajeError . ': ' . $e->getMessage()], 500);
        }
    }

    public function getAlumnoHistorial(Request $request, $id_grupo, $id_alumno)
    {
        $baseApiUrl = config('services.api.base_url');
        try {
            $response = Http::get($baseApiUrl . "/reportes/asistencias/grupo/{$id_grupo}/alumno/{$id_alumno}");
            if ($response->successful()) {
                return response()->json($response->json());
            }
            return response()->json(
                $response->json() ?? ['error' => 'Error al obtener historial del alumno'],
                $response->status()
            );
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener historial del alumno: ' . $e->getMessage()
            ], 500);
        }
    }
}

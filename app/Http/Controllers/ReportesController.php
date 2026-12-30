<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Módulo Reportes: página que reúne todos los reportes del sistema (config/reportes.php).
 * Los que tienen pantalla propia abren su ruta; los genéricos se pintan con reportes.ver
 * y sus datos salen de la API (/reportes/datos/<clave>); los demás muestran "Próximamente".
 */
class ReportesController extends Controller
{
    private const FILTROS = [
        'plantel' => 'nullable|integer|in:2,3',
        'grupo' => 'nullable|integer|min:1',
        'desde' => 'nullable|date_format:Y-m-d',
        'hasta' => 'nullable|date_format:Y-m-d',
        'periodo' => 'nullable|in:p1,p2,p3,semestral,final',
        'docente' => 'nullable|integer|min:1',
        'terminados' => 'nullable|in:0,1',
    ];

    public function index()
    {
        $secciones = self::seccionesVisibles();

        return view('reportes.index', compact('secciones'));
    }

    public function proximamente(string $clave)
    {
        [$reporte, $seccion] = $this->buscar($clave);
        if (!empty($reporte['ruta'])) {
            return redirect()->route($reporte['ruta']);
        }
        if (!empty($reporte['generico'])) {
            return redirect()->route('reportes.ver', $clave);
        }

        return view('reportes.proximamente', compact('reporte', 'seccion'));
    }

    /** Pantalla común de los reportes genéricos (filtros, tabla y Excel). */
    public function ver(string $clave)
    {
        [$reporte, $seccion] = $this->buscar($clave);
        if (empty($reporte['generico'])) {
            return redirect()->route('reportes.proximamente', $clave);
        }

        return view('reportes.ver', compact('reporte', 'seccion', 'clave'));
    }

    public function datos(Request $request, string $clave)
    {
        $this->buscarGenerico($clave);
        $params = array_filter($request->validate(self::FILTROS), fn ($v) => $v !== null && $v !== '');
        try {
            $res = Http::timeout(120)->get(config('services.api.base_url') . "/reportes/datos/{$clave}", $params);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }

        return response()->json($res->json() ?? ['success' => false, 'error' => 'La API respondió con un error.'],
            $res->status() ?: 502);
    }

    public function excel(Request $request, string $clave)
    {
        $this->buscarGenerico($clave);
        $params = array_filter($request->validate(self::FILTROS), fn ($v) => $v !== null && $v !== '');
        try {
            $res = Http::timeout(120)->get(config('services.api.base_url') . "/reportes/datos/{$clave}/excel", $params);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        if (!$res->successful()) {
            return response()->json(['error' => $res->json('error') ?: 'No se pudo generar el Excel.'], $res->status() ?: 502);
        }

        return response($res->body(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => $res->header('Content-Disposition') ?: 'attachment; filename="reporte.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Grupos y docentes para los filtros. */
    public function opciones(Request $request)
    {
        if (!self::seccionesVisibles()) {
            abort(403);
        }
        $plantel = $request->validate(['plantel' => 'nullable|integer|in:2,3'])['plantel'] ?? null;
        try {
            $res = Http::timeout(30)->get(config('services.api.base_url') . '/reportes/datos/opciones', array_filter(['plantel' => $plantel]));
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }

        return response()->json($res->json() ?? ['success' => false], $res->status() ?: 502);
    }

    /** [reporte, título de la sección] de un reporte que la cuenta puede ver; 404 si no. */
    private function buscar(string $clave): array
    {
        foreach (self::seccionesVisibles() as $seccion) {
            if (isset($seccion['reportes'][$clave])) {
                return [$seccion['reportes'][$clave], $seccion['titulo']];
            }
        }
        abort(404);
    }

    private function buscarGenerico(string $clave): array
    {
        $r = $this->buscar($clave);
        if (empty($r[0]['generico'])) {
            abort(404);
        }

        return $r;
    }

    /** Secciones con solo los reportes que la cuenta puede ver; las secciones vacías se omiten. */
    public static function seccionesVisibles(): array
    {
        $esAdmin = strtoupper((string) session('rol')) === 'ADMIN';
        $salida = [];

        foreach (config('reportes.secciones', []) as $claveSeccion => $seccion) {
            $reportes = array_filter($seccion['reportes'] ?? [], function ($r) use ($esAdmin) {
                $permiso = $r['permiso'] ?? 'solo_admin';
                if ($permiso === 'solo_admin') {
                    return $esAdmin;
                }

                return has_perm($permiso, 'ver');
            });

            if ($reportes) {
                $salida[$claveSeccion] = ['titulo' => $seccion['titulo'], 'reportes' => $reportes];
            }
        }

        return $salida;
    }
}

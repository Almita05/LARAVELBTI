<?php

namespace App\Http\Controllers;

/**
 * Módulo Reportes: página que reúne todos los reportes del sistema (config/reportes.php).
 * Los que ya existen abren su pantalla; los demás muestran "Próximamente".
 */
class ReportesController extends Controller
{
    public function index()
    {
        $secciones = self::seccionesVisibles();

        return view('reportes.index', compact('secciones'));
    }

    public function proximamente(string $clave)
    {
        foreach (self::seccionesVisibles() as $seccion) {
            if (isset($seccion['reportes'][$clave])) {
                $reporte = $seccion['reportes'][$clave];
                if (!empty($reporte['ruta'])) {
                    return redirect()->route($reporte['ruta']);
                }

                return view('reportes.proximamente', [
                    'reporte' => $reporte,
                    'seccion' => $seccion['titulo'],
                ]);
            }
        }

        abort(404);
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

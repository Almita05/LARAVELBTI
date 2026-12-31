<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Nómina de docentes por quincena (solo ADMIN). La API calcula las horas reales del biométrico
 * (separadas en BGNE y BTI) y guarda la tarifa por hora de cada docente y el EXTRA / GAST de cada quincena.
 */
class NominaDocenteController extends Controller
{
    public function index()
    {
        return view('nomina_docentes.index');
    }

    public function datos(Request $request)
    {
        return $this->api('get', '/nomina-docentes', $this->periodo($request));
    }

    public function excel(Request $request)
    {
        try {
            $res = Http::timeout(90)->get(config('services.api.base_url') . '/nomina-docentes/excel', $this->periodo($request));
        } catch (\Throwable $e) {
            return response()->json(['error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        if (!$res->successful()) {
            return response()->json(['error' => $res->json('error') ?: 'No se pudo generar el Excel.'], $res->status() ?: 502);
        }
        return response($res->body(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => $res->header('Content-Disposition') ?: 'attachment; filename="nomina_docentes.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function tarifas(Request $request, int $id)
    {
        $datos = $request->validate([
            'tarifa' => 'required|numeric|min:0|max:999999.99',
        ]);
        return $this->api('put', "/nomina-docentes/tarifas/{$id}", $datos);
    }

    public function ajuste(Request $request, int $id)
    {
        $datos = $request->validate([
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_fin'    => 'required|date_format:Y-m-d|after_or_equal:fecha_inicio',
            'extra'        => 'required|numeric|min:0|max:999999.99',
            'gastos'       => 'required|numeric|min:0|max:999999.99',
            'nota'         => 'nullable|string|max:255',
        ]);
        return $this->api('put', "/nomina-docentes/ajustes/{$id}", $datos);
    }

    private function periodo(Request $request): array
    {
        return $request->validate([
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_fin'    => 'required|date_format:Y-m-d|after_or_equal:fecha_inicio',
        ]);
    }

    private function api(string $metodo, string $ruta, array $datos)
    {
        try {
            $res = Http::timeout(60)->{$metodo}(config('services.api.base_url') . $ruta, $datos);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        return response()->json($res->json() ?? ['error' => 'La API respondió con un error.'], $res->status() ?: 502);
    }
}

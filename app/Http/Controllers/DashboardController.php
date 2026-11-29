<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    /**
     * Muestra la vista principal del dashboard.
     */
    public function index()
    {
        if (session('rol') === 'DOCENTE') {
            return redirect()->route('horarios_docentes');
        }
        return view('principal.home');
    }

    /**
     * Métricas y datos del dashboard. Vienen solo de la API (Laravel no consulta la base de datos).
     */
    public function stats()
    {
        try {
            $url = rtrim(config('services.api.base_url', 'http://127.0.0.1:5000'), '/') . '/dashboard/stats';
            $response = Http::timeout(15)->connectTimeout(5)->get($url);
            $data = $response->json();

            if ($response->successful() && is_array($data)) {
                return response()->json($data);
            }

            Log::warning('DashboardController: la API respondió ' . $response->status() . ' en /dashboard/stats');
            return response()->json([
                'success' => false,
                'message' => (is_array($data) ? ($data['message'] ?? $data['error'] ?? null) : null)
                    ?: 'No se pudieron cargar las métricas del dashboard.'
            ], $response->failed() ? $response->status() : 502);
        } catch (\Exception $e) {
            Log::error('DashboardController: no se pudo consultar la API: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'No se pudo comunicar con el servicio escolar para cargar las métricas.'
            ], 503);
        }
    }
}

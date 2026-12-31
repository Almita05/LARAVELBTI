<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Bitácora de cambios (solo ADMIN). La API registra cada cambio en tb_bitacora;
 * aquí solo se consulta: GET /bitacora (lista paginada) y GET /bitacora/{id} (detalle).
 */
class BitacoraController extends Controller
{
    public function index()
    {
        return view('bitacora.index');
    }

    public function datos(Request $request)
    {
        $params = array_filter($request->validate([
            'desde'        => 'nullable|date_format:Y-m-d',
            'hasta'        => 'nullable|date_format:Y-m-d',
            'usuario'      => 'nullable|string|max:100',
            'modulo'       => 'nullable|string|max:60',
            'q'            => 'nullable|string|max:100',
            'solo_cambios' => 'nullable|in:0,1',
            'pagina'       => 'nullable|integer|min:1',
        ]), fn ($v) => $v !== null && $v !== '');

        return $this->api('/bitacora', $params);
    }

    public function detalle(int $id)
    {
        return $this->api("/bitacora/{$id}");
    }

    private function api(string $ruta, array $params = [])
    {
        try {
            $res = Http::timeout(60)->get(config('services.api.base_url') . $ruta, $params);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }

        return response()->json($res->json() ?? ['success' => false, 'error' => 'La API respondió con un error.'],
            $res->status() ?: 502);
    }
}

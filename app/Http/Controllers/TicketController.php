<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Tickets: reportes de errores del sistema (QA los levanta, el admin los resuelve).
 * Las reglas y los datos viven en la API (/tickets...). Aquí se validan permisos, se guardan las capturas en el
 * almacenamiento privado (storage/app/private/tickets/AAAA/MM) y se sirven solo a quien tiene el permiso.
 */
class TicketController extends Controller
{
    private const MAX_IMAGENES = 6;
    private const MAX_KB = 5120;

    private function api(string $ruta): string
    {
        return rtrim(config('services.api.base_url'), '/') . '/' . ltrim($ruta, '/');
    }

    private function reenviar(?Response $res, string $contexto)
    {
        if (!$res) {
            return response()->json(['success' => false, 'message' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        $json = $res->json();
        if (!is_array($json)) {
            Log::error("API tickets sin JSON en {$contexto}: HTTP {$res->status()}");
            return response()->json(['success' => false, 'message' => 'La API respondió con un error.'], $res->status() ?: 502);
        }
        if (!$res->successful() && empty($json['message']) && !empty($json['error'])) {
            $json['message'] = $json['error'];
        }
        return response()->json($json, $res->status());
    }

    private function llamar(string $metodo, string $ruta, array $datos = [])
    {
        try {
            $req = Http::timeout(20)->acceptJson();
            $res = $metodo === 'get' ? $req->get($this->api($ruta), $datos) : $req->post($this->api($ruta), $datos);
            return $this->reenviar($res, $ruta);
        } catch (\Throwable $e) {
            Log::error("API tickets {$metodo} {$ruta}: " . $e->getMessage());
            return $this->reenviar(null, $ruta);
        }
    }

    /** Nombre de quien hace la acción, para el historial (el usuario lo manda el middleware global en X-Usuario). */
    private function conNombre(array $datos): array
    {
        $datos['usuario_nombre'] = session('nombre') ?: session('usuario') ?: 'anónimo';
        return $datos;
    }

    /** Valida y guarda las capturas; regresa sus datos para la API. */
    private function guardarImagenes(Request $request): array
    {
        $request->validate([
            'imagenes' => 'nullable|array|max:' . self::MAX_IMAGENES,
            'imagenes.*' => 'image|mimes:jpg,jpeg,png,webp,gif|max:' . self::MAX_KB,
        ], [
            'imagenes.max' => 'Máximo ' . self::MAX_IMAGENES . ' imágenes.',
            'imagenes.*.image' => 'Solo se aceptan imágenes.',
            'imagenes.*.mimes' => 'Solo se aceptan imágenes JPG, PNG, WEBP o GIF.',
            'imagenes.*.max' => 'Cada imagen puede pesar máximo 5 MB.',
        ]);
        $guardadas = [];
        foreach ($request->file('imagenes', []) as $archivo) {
            $ext = strtolower($archivo->extension() ?: 'png');
            $ruta = $archivo->storeAs('tickets/' . date('Y/m'), Str::uuid() . '.' . $ext, 'local');
            $guardadas[] = [
                'ruta' => $ruta,
                'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 200),
                'mime' => $archivo->getMimeType(),
                'tamano' => $archivo->getSize(),
            ];
        }
        return $guardadas;
    }

    /** Si la API no registró el ticket o el comentario, se borran las capturas que ya se habían guardado. */
    private function limpiarSiFallo($respuesta, array $imagenes)
    {
        if ($respuesta->getStatusCode() >= 300) {
            foreach ($imagenes as $img) {
                Storage::disk('local')->delete($img['ruta']);
            }
        }
        return $respuesta;
    }

    public function index()
    {
        return view('tickets.index', [
            'esAdmin' => strtoupper((string) session('rol')) === 'ADMIN',
        ]);
    }

    public function listar(Request $request)
    {
        return $this->llamar('get', '/tickets', $request->only(['estatus', 'prioridad', 'modulo', 'q']));
    }

    public function detalle($id)
    {
        return $this->llamar('get', "/tickets/{$id}");
    }

    public function crear(Request $request)
    {
        $request->validate([
            'titulo' => 'required|string|max:150',
            'pasos' => 'required|string|max:5000',
            'esperado' => 'nullable|string|max:5000',
            'descripcion' => 'required|string|max:5000',
            'modulo' => 'required|string|max:30',
            'prioridad' => 'required|string|max:10',
            'afectado' => 'nullable|string|max:150',
        ], [
            'titulo.required' => 'Escribe el título.',
            'pasos.required' => 'Escribe los pasos para reproducir el error.',
            'descripcion.required' => 'Escribe qué pasó.',
            'modulo.required' => 'Elige el módulo.',
        ]);
        $imagenes = $this->guardarImagenes($request);
        $datos = $this->conNombre($request->only(['titulo', 'pasos', 'esperado', 'descripcion', 'modulo', 'prioridad', 'afectado']) + ['imagenes' => $imagenes]);
        return $this->limpiarSiFallo($this->llamar('post', '/tickets', $datos), $imagenes);
    }

    public function comentar(Request $request, $id)
    {
        $request->validate(['texto' => 'nullable|string|max:5000']);
        $imagenes = $this->guardarImagenes($request);
        $datos = $this->conNombre(['texto' => $request->input('texto'), 'imagenes' => $imagenes]);
        return $this->limpiarSiFallo($this->llamar('post', "/tickets/{$id}/comentarios", $datos), $imagenes);
    }

    /** Solo ADMIN (middleware solo.admin). */
    public function estatus(Request $request, $id)
    {
        return $this->llamar('post', "/tickets/{$id}/estatus", $this->conNombre($request->only(['estatus', 'texto'])));
    }

    /** Solo ADMIN (middleware solo.admin). */
    public function prioridad(Request $request, $id)
    {
        return $this->llamar('post', "/tickets/{$id}/prioridad", $this->conNombre($request->only(['prioridad'])));
    }

    /** QA vuelve a probar un ticket resuelto: CERRAR o REABRIR. */
    public function verificar(Request $request, $id)
    {
        return $this->llamar('post', "/tickets/{$id}/verificar", $this->conNombre($request->only(['resultado', 'texto'])));
    }

    public function imagen($id)
    {
        try {
            $res = Http::timeout(10)->acceptJson()->get($this->api("/tickets/imagenes/{$id}"));
        } catch (\Throwable $e) {
            abort(502);
        }
        $img = $res->successful() ? ($res->json('imagen') ?? null) : null;
        $ruta = $img['ruta'] ?? '';
        if (!$img || !str_starts_with($ruta, 'tickets/') || str_contains($ruta, '..') || !Storage::disk('local')->exists($ruta)) {
            abort(404);
        }
        return Storage::disk('local')->response($ruta, $img['nombre_original'] ?? null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

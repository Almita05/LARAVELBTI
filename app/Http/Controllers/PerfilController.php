<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Editar perfil de la cuenta en sesión. La cuenta se toma SIEMPRE de la sesión (origen + usuario_id),
 * nunca de la petición, así nadie puede tocar el perfil de otro.
 * Reglas (también las valida la API, /perfil...):
 * - Foto: todas las cuentas.
 * - Nombre: administrativos y personal. El del docente es oficial y lo corrige Control Escolar.
 * - Contraseña: solo el admin cambia la suya aquí. Las de los demás se cambian en Gestión de personal / Docentes.
 */
class PerfilController extends Controller
{
    private function api(string $ruta): string
    {
        return rtrim(config('services.api.base_url'), '/') . '/' . ltrim($ruta, '/');
    }

    /** "usuarios/3", "personal/5" o "docente/12" según la sesión. */
    private static function cuenta(): ?string
    {
        $origen = (string) session('origen');
        $id = (int) session('usuario_id');
        return in_array($origen, ['usuarios', 'personal', 'docente'], true) && $id > 0 ? "{$origen}/{$id}" : null;
    }

    private static function puedeCambiarNombre(): bool
    {
        return in_array(session('origen'), ['usuarios', 'personal'], true);
    }

    private static function puedeCambiarPassword(): bool
    {
        return session('origen') === 'usuarios' && session('rol') === 'ADMIN';
    }

    /** Guarda en sesión la versión de la foto (o null) para que la barra superior la muestre. Lo llama el login. */
    public static function cargarFotoEnSesion(): void
    {
        $cuenta = self::cuenta();
        $version = null;
        if ($cuenta) {
            try {
                $res = Http::timeout(4)->acceptJson()
                    ->get(rtrim(config('services.api.base_url'), '/') . "/perfil/{$cuenta}/foto", ['info' => 1]);
                $version = $res->successful() ? $res->json('data.version') : null;
            } catch (\Throwable $e) {
                Log::warning('Perfil: no se pudo consultar la foto: ' . $e->getMessage());
            }
        }
        session(['foto_v' => $version]);
    }

    private function error(string $mensaje, int $status)
    {
        return response()->json(['success' => false, 'message' => $mensaje], $status);
    }

    private function reenviar($res)
    {
        if (!$res) {
            return $this->error('No hubo conexión con el servidor de la API.', 502);
        }
        if ($res->successful()) {
            return null;
        }
        return $this->error((string) ($res->json('error') ?: 'La API respondió con un error.'), $res->status() >= 400 ? $res->status() : 502);
    }

    public function index()
    {
        if (!array_key_exists('foto_v', session()->all())) {
            self::cargarFotoEnSesion();
        }

        $rol = session('origen') === 'personal' ? (session('rol_nombre') ?: 'Personal') : ucfirst(mb_strtolower((string) session('rol')));

        return view('perfil.index', [
            'nombre' => (string) session('nombre'),
            'usuario' => (string) session('usuario'),
            'rol' => $rol,
            'esDocente' => session('origen') === 'docente',
            'puedeNombre' => self::puedeCambiarNombre(),
            'puedePassword' => self::puedeCambiarPassword(),
            'fotoVersion' => session('foto_v'),
        ]);
    }

    /** Foto propia (la barra superior y esta página la piden con ?v=versión, por eso se cachea). */
    public function foto()
    {
        $cuenta = self::cuenta();
        if (!$cuenta) {
            abort(404);
        }
        try {
            $res = Http::timeout(8)->get($this->api("/perfil/{$cuenta}/foto"));
        } catch (\Throwable $e) {
            abort(502);
        }
        $tipo = (string) $res->header('Content-Type');
        if (!$res->successful() || !in_array($tipo, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            abort(404);
        }
        return response($res->body(), 200, [
            'Content-Type' => $tipo,
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function subirFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|file|mimes:jpg,jpeg,png,webp|max:400',
        ], [
            'foto.required' => 'Selecciona una imagen.',
            'foto.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La imagen pesa demasiado (máximo 400 KB).',
        ]);

        $cuenta = self::cuenta();
        if (!$cuenta) {
            return $this->error('Sesión no válida.', 403);
        }

        $archivo = $request->file('foto');
        try {
            $res = Http::timeout(15)->acceptJson()
                ->attach('foto', file_get_contents($archivo->getRealPath()), 'foto.' . $archivo->extension())
                ->put($this->api("/perfil/{$cuenta}/foto"));
        } catch (\Throwable $e) {
            Log::error('Perfil: subir foto: ' . $e->getMessage());
            $res = null;
        }
        if ($falla = $this->reenviar($res)) {
            return $falla;
        }

        $version = $res->json('data.version') ?: time();
        session(['foto_v' => $version]);
        return response()->json(['success' => true, 'message' => 'Foto actualizada.', 'url' => url('/perfil/foto') . '?v=' . $version]);
    }

    public function quitarFoto()
    {
        $cuenta = self::cuenta();
        if (!$cuenta) {
            return $this->error('Sesión no válida.', 403);
        }
        try {
            $res = Http::timeout(8)->acceptJson()->delete($this->api("/perfil/{$cuenta}/foto"));
        } catch (\Throwable $e) {
            $res = null;
        }
        if ($falla = $this->reenviar($res)) {
            return $falla;
        }
        session(['foto_v' => null]);
        return response()->json(['success' => true, 'message' => 'Foto quitada.']);
    }

    public function nombre(Request $request)
    {
        if (!self::puedeCambiarNombre()) {
            return $this->error('Tu nombre lo corrige Control Escolar.', 403);
        }
        $request->validate(['nombre' => 'required|string|min:3|max:120'], [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.min' => 'El nombre es muy corto.',
            'nombre.max' => 'El nombre es muy largo.',
        ]);

        try {
            $res = Http::timeout(8)->acceptJson()
                ->put($this->api('/perfil/' . self::cuenta() . '/nombre'), ['nombre' => $request->input('nombre')]);
        } catch (\Throwable $e) {
            $res = null;
        }
        if ($falla = $this->reenviar($res)) {
            return $falla;
        }

        $nombre = (string) $res->json('data.nombre');
        session(['nombre' => $nombre]);
        return response()->json(['success' => true, 'message' => 'Nombre actualizado.', 'nombre' => $nombre]);
    }

    public function password(Request $request)
    {
        if (!self::puedeCambiarPassword()) {
            return $this->error('Solo el administrador puede cambiar contraseñas.', 403);
        }
        $request->validate([
            'actual' => 'required|string|max:255',
            'password' => 'required|string|min:8|max:255|confirmed',
            'codigo' => 'nullable|string|max:12',
        ], [
            'actual.required' => 'Escribe tu contraseña actual.',
            'password.required' => 'Escribe la contraseña nueva.',
            'password.min' => 'La contraseña nueva debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña nueva.',
        ]);

        try {
            $res = Http::timeout(10)->acceptJson()
                ->put($this->api('/perfil/usuarios/' . (int) session('usuario_id') . '/password'), $request->only(['actual', 'password', 'codigo']));
        } catch (\Throwable $e) {
            $res = null;
        }
        if ($res && $res->status() === 401) {
            // 401 de la API = contraseña actual incorrecta; no es sesión vencida
            return $this->error((string) ($res->json('error') ?: 'La contraseña actual no es correcta.'), 422);
        }
        if ($falla = $this->reenviar($res)) {
            return $falla;
        }

        $request->session()->regenerate();
        return response()->json(['success' => true, 'message' => 'Contraseña actualizada.']);
    }

    /** Llama a la API de seguridad del admin; 401 (contraseña actual mal) se pasa como 422 para no confundir con sesión vencida. */
    private function seguridadApi(string $metodo, string $ruta, array $datos = [])
    {
        try {
            $res = Http::timeout(30)->acceptJson()
                ->{$metodo}($this->api('/perfil/usuarios/' . (int) session('usuario_id') . $ruta), $datos);
        } catch (\Throwable $e) {
            Log::error('Perfil seguridad: ' . $e->getMessage());
            $res = null;
        }
        if ($res && $res->status() === 401) {
            return [null, $this->error((string) ($res->json('error') ?: 'La contraseña actual no es correcta.'), 422)];
        }
        if ($falla = $this->reenviar($res)) {
            return [null, $falla];
        }
        return [$res->json('data') ?? [], null];
    }

    /** Correo de seguridad ligado a la cuenta admin. */
    public function seguridad()
    {
        if (!self::puedeCambiarPassword()) {
            return $this->error('Solo el administrador tiene correo de seguridad.', 403);
        }
        [$data, $falla] = $this->seguridadApi('get', '/seguridad');
        return $falla ?: response()->json(['success' => true, 'data' => $data]);
    }

    public function codigoCorreo(Request $request)
    {
        if (!self::puedeCambiarPassword()) {
            return $this->error('Solo el administrador tiene correo de seguridad.', 403);
        }
        $request->validate([
            'correo' => 'required|email|max:255',
            'actual' => 'required|string|max:255',
        ], [
            'correo.required' => 'Escribe el correo.',
            'correo.email' => 'Escribe un correo válido.',
            'actual.required' => 'Escribe tu contraseña actual.',
        ]);
        [$data, $falla] = $this->seguridadApi('post', '/correo/codigo', $request->only(['correo', 'actual']));
        return $falla ?: response()->json(['success' => true, 'data' => $data,
            'message' => 'Te mandamos un código a ' . ($data['correo_oculto'] ?? 'tu correo') . '.']);
    }

    public function confirmarCorreo(Request $request)
    {
        if (!self::puedeCambiarPassword()) {
            return $this->error('Solo el administrador tiene correo de seguridad.', 403);
        }
        $request->validate(['codigo' => 'required|string|max:12'], ['codigo.required' => 'Escribe el código.']);
        [$data, $falla] = $this->seguridadApi('post', '/correo/confirmar', $request->only(['codigo']));
        return $falla ?: response()->json(['success' => true, 'data' => $data, 'message' => 'Correo ligado a tu cuenta.']);
    }

    public function codigoPassword(Request $request)
    {
        if (!self::puedeCambiarPassword()) {
            return $this->error('Solo el administrador puede cambiar contraseñas.', 403);
        }
        $request->validate(['actual' => 'required|string|max:255'], ['actual.required' => 'Escribe tu contraseña actual.']);
        [$data, $falla] = $this->seguridadApi('post', '/password/codigo', $request->only(['actual']));
        return $falla ?: response()->json(['success' => true, 'data' => $data,
            'message' => 'Te mandamos un código a ' . ($data['correo_oculto'] ?? 'tu correo') . '.']);
    }
}

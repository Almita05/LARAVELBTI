<?php

namespace App\Http\Controllers;

use App\Support\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Configuración de la institución (solo ADMIN): nombre, color principal, logos y centros de trabajo.
 * Todo se guarda en la API; aquí solo se valida y se reenvía. Al guardar se limpia la caché de Marca.
 */
class ConfiguracionController extends Controller
{
    private const TIPOS_LOGO = ['menu', 'institucion'];

    public function index()
    {
        Marca::olvidar();
        return view('configuracion.institucion', [
            'marca'  => Marca::datos(),
            'logos'  => ['menu' => Marca::logoUrl('menu'), 'institucion' => Marca::logoUrl('institucion')],
            'defecto' => Marca::DEFECTO,
        ]);
    }

    public function identidad(Request $request)
    {
        $datos = $request->validate([
            'nombre'         => 'required|string|min:3|max:150',
            'nombre_corto'   => 'nullable|string|max:30',
            'color_primario' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'nombre.required' => 'Escribe el nombre de la institución.',
            'color_primario.regex' => 'El color debe tener el formato #RRGGBB.',
        ]);

        $res = $this->api('put', '/institucion', $datos);
        if ($res->getStatusCode() === 200) {
            Marca::olvidar();
        }
        return $res;
    }

    public function subirLogo(Request $request, string $tipo)
    {
        abort_unless(in_array($tipo, self::TIPOS_LOGO, true), 404);
        $request->validate([
            'logo' => 'required|file|mimes:png,jpg,jpeg,webp|max:1024',
        ], [
            'logo.required' => 'Selecciona una imagen.',
            'logo.mimes' => 'El logo debe ser PNG, JPG o WEBP.',
            'logo.max' => 'El logo pesa demasiado (máximo 1 MB).',
        ]);

        $archivo = $request->file('logo');
        try {
            $res = Http::timeout(20)->acceptJson()
                ->attach('logo', file_get_contents($archivo->getRealPath()), 'logo.' . $archivo->extension())
                ->put(config('services.api.base_url') . "/institucion/logo/{$tipo}");
        } catch (\Throwable $e) {
            Log::error('Configuración: subir logo: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        if ($res->successful()) {
            Marca::olvidar();
        }
        return $this->responder($res);
    }

    public function quitarLogo(string $tipo)
    {
        abort_unless(in_array($tipo, self::TIPOS_LOGO, true), 404);
        $res = $this->api('delete', "/institucion/logo/{$tipo}");
        if ($res->getStatusCode() === 200) {
            Marca::olvidar();
        }
        return $res;
    }

    // ---------------------------------------------------------------- centros de trabajo

    public function centros()
    {
        try {
            $lista = Http::timeout(20)->get(config('services.api.base_url') . '/centroTrabajo');
            $catalogos = Http::timeout(20)->get(config('services.api.base_url') . '/centroTrabajo/catalogos');
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        if (!$lista->successful() || !$catalogos->successful()) {
            return response()->json(['success' => false, 'error' => 'No se pudieron cargar los centros de trabajo.'], 502);
        }
        return response()->json(['success' => true, 'centros' => $lista->json(), 'catalogos' => $catalogos->json('data')]);
    }

    public function guardarCentro(Request $request)
    {
        return $this->api('post', '/createCentroTrabajo', $this->datosCentro($request));
    }

    public function actualizarCentro(Request $request, int $id)
    {
        return $this->api('put', "/centroTrabajo/{$id}", $this->datosCentro($request));
    }

    private function datosCentro(Request $request): array
    {
        return $request->validate([
            'clave'         => 'required|string|max:50',
            'nombre'        => 'required|string|max:255',
            'direccion'     => 'nullable|string|max:255',
            'telefono'      => 'nullable|string|max:20',
            'correo'        => 'nullable|email|max:100',
            'idPrograma'    => 'required|integer',
            'idTipoPeriodo' => 'required|integer',
        ], [
            'clave.required' => 'Escribe la clave del centro de trabajo (CCT).',
            'nombre.required' => 'Escribe el nombre del centro de trabajo.',
            'correo.email' => 'El correo no es válido.',
            'idPrograma.required' => 'Elige el programa.',
            'idTipoPeriodo.required' => 'Elige el tipo de periodo.',
        ]);
    }

    // ---------------------------------------------------------------- utilidades

    private function api(string $metodo, string $ruta, array $datos = [])
    {
        try {
            $res = Http::timeout(20)->acceptJson()->{$metodo}(config('services.api.base_url') . $ruta, $datos);
        } catch (\Throwable $e) {
            Log::error("Configuración: {$metodo} {$ruta}: " . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No hubo conexión con el servidor de la API.'], 502);
        }
        return $this->responder($res);
    }

    private function responder($res)
    {
        return response()->json($res->json() ?? ['success' => false, 'error' => 'La API respondió con un error.'],
            $res->status() ?: 502);
    }

    // ---------------------------------------------------------------- logo público (login y menú)

    /**
     * Sirve el logo subido. Va sin sesión porque el login también lo muestra.
     * La URL lleva ?v=<versión>, así que se puede guardar en caché mucho tiempo.
     */
    public function logo(Request $request, string $tipo)
    {
        abort_unless(in_array($tipo, self::TIPOS_LOGO, true), 404);
        $version = (int) $request->query('v', 0);
        $clave = "marca.logo.{$tipo}.{$version}";

        $guardado = Cache::store('file')->get($clave);
        if (!is_array($guardado)) {
            try {
                $res = Http::timeout(10)->get(config('services.api.base_url') . "/institucion/logo/{$tipo}");
            } catch (\Throwable) {
                $res = null;
            }
            if (!$res || !$res->successful()) {
                return redirect(asset(Marca::LOGO_DEFECTO[$tipo]));
            }
            $guardado = ['tipo' => $res->header('Content-Type') ?: 'image/png', 'datos' => base64_encode($res->body())];
            Cache::store('file')->put($clave, $guardado, now()->addDays(30));
        }

        return response(base64_decode($guardado['datos']), 200, [
            'Content-Type' => $guardado['tipo'],
            'Cache-Control' => 'public, max-age=2592000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

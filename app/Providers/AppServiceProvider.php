<?php

namespace App\Providers;

use App\Auth\ApiUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Psr\Http\Message\RequestInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        $this->autenticarLlamadasApi();

        // Login: máx. 10 intentos por minuto por IP y 5 por minuto por usuario
        // (frena fuerza bruta contra una cuenta aunque el atacante cambie de IP)
        RateLimiter::for('login', function (Request $request) {
            $usuario = mb_strtolower(trim((string) $request->input('usuario')));
            return [
                Limit::perMinute(10)->by('ip:' . $request->ip()),
                Limit::perMinute(5)->by('usuario:' . $usuario),
            ];
        });

        // Usuarios administrativos (tb_users) autenticados a través de la API, no de la BD
        Auth::provider('api', fn ($app, array $config) => new ApiUserProvider());
    }

    /**
     * Agrega X-API-Token (y X-Usuario para la bitácora) a TODAS las peticiones Http:: dirigidas
     * al backend Flask. Solo a esas: Moodle, Google, etc. no deben recibir el token.
     */
    private function autenticarLlamadasApi(): void
    {
        $base = (string) config('services.api.base_url');
        $token = (string) config('services.api.token');
        if ($base === '' || $token === '') {
            return;
        }

        $destino = parse_url($base);
        $mismoServicio = function (RequestInterface $request) use ($destino): bool {
            $uri = $request->getUri();
            $puerto = fn ($esquema, $p) => $p ?: ($esquema === 'https' ? 443 : 80);
            return strcasecmp($uri->getHost(), $destino['host'] ?? '') === 0
                && $puerto($uri->getScheme(), $uri->getPort()) === $puerto($destino['scheme'] ?? 'http', $destino['port'] ?? null);
        };

        Http::globalRequestMiddleware(function (RequestInterface $request) use ($mismoServicio, $token) {
            if (!$mismoServicio($request)) {
                return $request;
            }
            $usuario = 'sistema';
            $nombre = $rol = $ip = '';
            try {
                if (app()->bound('session') && app('session')->isStarted()) {
                    $usuario = (string) (session('usuario') ?: 'anónimo');
                    $nombre = (string) session('nombre', '');
                    $rol = (string) session('rol', '');
                }
                if (app()->bound('request')) {
                    $ip = (string) request()->ip();
                }
            } catch (\Throwable) {
                // Consola / sin sesión
            }
            // Nombre codificado: las cabeceras HTTP no admiten acentos
            return $request
                ->withHeader('X-API-Token', $token)
                ->withHeader('X-Usuario', mb_substr($usuario, 0, 100))
                ->withHeader('X-Usuario-Nombre', rawurlencode(mb_substr($nombre, 0, 150)))
                ->withHeader('X-Usuario-Rol', mb_substr($rol, 0, 40))
                ->withHeader('X-Usuario-IP', mb_substr($ip, 0, 45));
        });
    }
}

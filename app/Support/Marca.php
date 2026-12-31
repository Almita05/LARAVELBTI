<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Identidad de la institución que define la cuenta ADMIN (Administración > Otros > Configuración de la institución):
 * nombre, color principal y logos. Se lee de la API (GET /institucion) y se guarda 5 minutos en caché de archivos.
 * Si la API no responde se usan los valores de fábrica, para que ninguna pantalla deje de cargar.
 *
 * El color se aplica en resources/views/partials/marca.blade.php: redefine las variables --color-brand-*
 * de Tailwind, así todo lo que usa tw:bg-brand-700, var(--brand-primary), etc. toma el color nuevo.
 * Los documentos oficiales (boletas, kárdex, actas, constancias) no usan esto.
 */
class Marca
{
    private const CACHE = 'marca.identidad';
    private const SEGUNDOS = 300;

    public const DEFECTO = [
        'nombre'         => 'INFORMÁTICA Y COMPUTACIÓN EMPRESARIAL S.C.',
        'nombre_corto'   => 'ICE',
        'color_primario' => '#26687B',
        'logos'          => ['menu' => null, 'institucion' => null],
    ];

    /** Logo de fábrica de cada tipo (public/). */
    public const LOGO_DEFECTO = [
        'menu'        => 'img/sigea-principal-escuela-blanco.svg',
        'institucion' => 'img/logo-ice.png',
    ];

    /** Escala de fábrica (igual a @theme de resources/css/app.css). */
    private const PALETA_FABRICA = [
        50 => '#EFF6F7', 100 => '#DDEDF0', 200 => '#BBDBE1', 300 => '#8EC1CB', 400 => '#5C9FAD', 500 => '#3D8494',
        600 => '#307587', 700 => '#26687B', 800 => '#1F5565', 900 => '#194652', 950 => '#0F2D35',
    ];

    private static ?array $memo = null;

    public static function datos(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $cache = Cache::store('file');
        $datos = $cache->get(self::CACHE);
        if (!is_array($datos)) {
            $datos = self::desdeApi();
            if ($datos !== null) {
                $cache->put(self::CACHE, $datos, self::SEGUNDOS);
            } else {
                $datos = self::DEFECTO; // sin guardar en caché: se reintenta en la siguiente página
            }
        }
        return self::$memo = array_replace(self::DEFECTO, $datos);
    }

    public static function olvidar(): void
    {
        Cache::store('file')->forget(self::CACHE);
        self::$memo = null;
    }

    private static function desdeApi(): ?array
    {
        try {
            $res = Http::timeout(3)->get(config('services.api.base_url') . '/institucion');
            return $res->successful() && is_array($res->json('data')) ? $res->json('data') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function nombre(): string
    {
        return (string) self::datos()['nombre'];
    }

    public static function esNombreDeFabrica(): bool
    {
        return self::nombre() === self::DEFECTO['nombre'];
    }

    public static function color(): string
    {
        $c = strtoupper((string) self::datos()['color_primario']);
        return preg_match('/^#[0-9A-F]{6}$/', $c) ? $c : self::DEFECTO['color_primario'];
    }

    public static function logoUrl(string $tipo): string
    {
        $version = self::datos()['logos'][$tipo] ?? null;
        return $version
            ? route('marca.logo', ['tipo' => $tipo, 'v' => $version])
            : asset(self::LOGO_DEFECTO[$tipo]);
    }

    /**
     * Escala 50–950 a partir del color principal, que queda en el 700 (el tono de botones y menú).
     * Los claros se mezclan con blanco y los oscuros con negro; con el color de fábrica
     * da prácticamente la misma escala que resources/css/app.css.
     */
    public static function paleta(?string $hex = null): array
    {
        $hex = strtoupper($hex ?: self::color());
        if ($hex === self::DEFECTO['color_primario']) {
            return self::PALETA_FABRICA; // la escala original, afinada a mano
        }
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $mezcla = function (array $con, float $t) use ($r, $g, $b): string {
            return sprintf('#%02X%02X%02X',
                (int) round($r + ($con[0] - $r) * $t),
                (int) round($g + ($con[1] - $g) * $t),
                (int) round($b + ($con[2] - $b) * $t));
        };
        $blanco = [255, 255, 255];
        $negro = [0, 0, 0];
        return [
            50  => $mezcla($blanco, 0.93),
            100 => $mezcla($blanco, 0.86),
            200 => $mezcla($blanco, 0.70),
            300 => $mezcla($blanco, 0.50),
            400 => $mezcla($blanco, 0.30),
            500 => $mezcla($blanco, 0.14),
            600 => $mezcla($blanco, 0.06),
            700 => sprintf('#%02X%02X%02X', $r, $g, $b),
            800 => $mezcla($negro, 0.18),
            900 => $mezcla($negro, 0.34),
            950 => $mezcla($negro, 0.60),
        ];
    }
}

{{-- Color de la institución (lo define ADMIN en Configuración de la institución). Va en el <head> de cada pantalla.
     Redefine las variables de Tailwind (--tw-color-brand-*, por el prefijo tw) que usan tw:bg-brand-700, y
     --color-brand-*, que usan los estilos de las vistas y var(--brand-primary).
     window.SIGEA_MARCA es para JS que necesita el color en hexadecimal (gráficas, SweetAlert). --}}
@php($paletaMarca = \App\Support\Marca::paleta())
<style id="marca-institucion">
    :root {
@foreach($paletaMarca as $tono => $hex)
        --tw-color-brand-{{ $tono }}: {{ $hex }};
        --color-brand-{{ $tono }}: {{ $hex }};
@endforeach
    }
</style>
<script>window.SIGEA_MARCA = @json($paletaMarca);</script>

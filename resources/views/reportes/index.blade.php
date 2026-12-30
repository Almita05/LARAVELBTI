@extends('layouts.app')

@section('content')

@php
    $card = 'tw:flex tw:flex-col tw:border tw:border-slate-200 tw:bg-white tw:p-4 tw:shadow-card tw:no-underline tw:transition';
@endphp

<div class="tw:mx-auto tw:max-w-[1400px] tw:px-4 tw:py-6 tw:sm:px-6">
    <header class="tw:mb-6">
        <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">Reportes</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Reportes de alumnos, grupos, docentes y alumnos online.</p>
    </header>

    @forelse($secciones as $claveSeccion => $seccion)
        <section class="tw:mb-7" aria-labelledby="sec-{{ $claveSeccion }}">
            <h2 id="sec-{{ $claveSeccion }}" class="tw:m-0 tw:mb-3 tw:text-[0.8125rem] tw:font-semibold tw:uppercase tw:tracking-[0.06em] tw:text-slate-500">{{ $seccion['titulo'] }}</h2>
            <div class="tw:grid tw:grid-cols-1 tw:gap-3 tw:sm:grid-cols-2 tw:xl:grid-cols-3">
                @foreach($seccion['reportes'] as $clave => $r)
                    @php
                        $listo = !empty($r['ruta']) || !empty($r['generico']);
                        $href = !empty($r['ruta']) ? route($r['ruta'])
                            : (!empty($r['generico']) ? route('reportes.ver', $clave) : route('reportes.proximamente', $clave));
                    @endphp
                    <a href="{{ $href }}"
                       @class([$card, 'tw:hover:border-brand-500' => $listo, 'tw:hover:border-slate-300' => !$listo])>
                        <div class="tw:flex tw:items-start tw:justify-between tw:gap-3">
                            <span @class(['tw:text-[0.9375rem] tw:font-semibold', 'tw:text-slate-900' => $listo, 'tw:text-slate-500' => !$listo])>{{ $r['titulo'] }}</span>
                            @unless($listo)
                                <span class="tw:shrink-0 tw:border tw:border-slate-200 tw:bg-slate-50 tw:px-2 tw:py-0.5 tw:text-[0.6875rem] tw:font-medium tw:text-slate-500">Próximamente</span>
                            @endunless
                        </div>
                        <p class="tw:m-0 tw:mt-1.5 tw:text-sm tw:text-slate-500">{{ $r['descripcion'] }}</p>
                        @if(!empty($r['nota']))
                            <p class="tw:m-0 tw:mt-2 tw:text-xs tw:text-slate-400">{{ $r['nota'] }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <div class="tw:border tw:border-slate-200 tw:bg-white tw:p-6 tw:text-sm tw:text-slate-500">
            Tu cuenta no tiene reportes asignados. Pide a Administración el permiso del reporte que necesitas.
        </div>
    @endforelse
</div>
@endsection

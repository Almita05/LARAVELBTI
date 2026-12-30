@extends('layouts.app')

@section('content')
<div class="tw:mx-auto tw:max-w-[1400px] tw:px-4 tw:py-6 tw:sm:px-6">
    <nav class="tw:mb-3 tw:text-sm" aria-label="Ruta">
        <a href="{{ route('reportes.index') }}" class="tw:text-brand-700 tw:no-underline tw:hover:underline">Reportes</a>
        <span class="tw:text-slate-400"> / {{ $seccion }}</span>
    </nav>
    <header class="tw:mb-5">
        <h1 class="tw:m-0 tw:text-xl tw:font-bold tw:text-slate-900">{{ $reporte['titulo'] }}</h1>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">{{ $reporte['descripcion'] }}</p>
    </header>

    <div class="tw:border tw:border-slate-200 tw:bg-white tw:p-6 tw:shadow-card">
        <p class="tw:m-0 tw:text-[0.9375rem] tw:font-semibold tw:text-slate-900">Este reporte aún no está disponible.</p>
        <p class="tw:m-0 tw:mt-1 tw:text-sm tw:text-slate-500">Ya tiene su lugar en el módulo; se habilitará en una próxima actualización.</p>
        <a href="{{ route('reportes.index') }}" class="tw:mt-4 tw:inline-block tw:border tw:border-slate-200 tw:px-4 tw:py-2 tw:text-sm tw:font-medium tw:text-slate-700 tw:no-underline tw:hover:bg-slate-50">Volver a Reportes</a>
    </div>
</div>
@endsection

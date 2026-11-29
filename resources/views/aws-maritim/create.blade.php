@extends('layouts.app')
@section('title', 'Input Data AWS Maritim')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-8">
    <div class="relative overflow-hidden rounded-2xl border border-cyan-200/80 dark:border-cyan-900/50 bg-gradient-to-r from-white via-cyan-50/60 to-sky-50/60 dark:from-slate-900 dark:via-cyan-950/30 dark:to-sky-950/30 p-5 sm:p-6 shadow-xs">
        <div class="h-1 w-full bg-gradient-to-r from-cyan-500 via-teal-400 to-indigo-500 absolute top-0 left-0"></div>
        <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-cyan-400/15 blur-2xl"></div>
        <div class="pointer-events-none absolute right-24 -bottom-12 h-32 w-32 rounded-full bg-teal-400/15 blur-2xl"></div>

        <div class="relative space-y-2">
            <a href="{{ route('app.weather.aws-maritim') }}"
               class="group inline-flex items-center gap-1.5 rounded-xl border border-cyan-200 dark:border-cyan-800/70 bg-white/90 dark:bg-slate-800/90 px-3 py-1.5 text-xs font-semibold text-cyan-700 dark:text-cyan-300 shadow-2xs hover:bg-cyan-500 hover:text-white hover:border-cyan-500 hover:shadow-md hover:shadow-cyan-500/25 hover:-translate-x-0.5 transition-all duration-200">
                <span class="transition-transform duration-200 group-hover:-translate-x-0.5">&larr;</span>
                <span>Kembali ke Data AWS Maritim</span>
            </a>

            <div class="pt-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/25 mb-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                    INPUT MANUAL &middot; WMO {{ $station['wmo_id'] }}
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Input Pengamatan AWS Maritim
                </h1>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                    Masukkan hasil observasi sensor meteorologi dan oseanografi maritim dalam waktu <span class="font-mono font-semibold text-sky-600 dark:text-sky-400">UTC</span> (<span class="font-mono font-semibold text-teal-600 dark:text-teal-400">m/s</span>, <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400">hPa</span>, <span class="font-mono font-semibold text-amber-600 dark:text-amber-400">°C</span>, <span class="font-mono font-semibold text-cyan-600 dark:text-cyan-400">m</span>).
                </p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('app.weather.aws-maritim.store') }}">
        @csrf
        @include('aws-maritim.partials.form', ['isEdit' => false])
    </form>
</div>
@endsection
{{-- END OF AWS MARITIM CREATE --}}
@extends('layouts.app')
@section('title', 'Input Data Sinoptik')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-12">
    {{-- Header Banner --}}
    <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm">
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/10 blur-3xl"></div>

        <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-500/10 border border-sky-500/20 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-sky-600 dark:text-sky-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                        WMO {{ $station['wmo_id'] }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                        Elevasi {{ $station['elevation'] }} m
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Input Pengamatan Sinoptik
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Stasiun Meteorologi Maimun Saleh Sabang &middot; Kalkulasi Psikrometrik &amp; Sandi AAXX Otomatis
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('app.weather.sinoptik') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 px-4 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow-xs hover:bg-slate-50 dark:hover:bg-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600 transition">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Daftar</span>
                </a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('app.weather.sinoptik.store') }}">
        @csrf
        @include('sinoptik.partials.form', ['isEdit' => false])
    </form>
</div>
@endsection
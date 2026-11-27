@extends('layouts.app')
@section('title', 'Input Data Sinoptik')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Input Pengamatan Sinoptik</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Stasiun Meteorologi Maimun Saleh Sabang (WMO {{ $station['wmo_id'] }}) · Kalkulasi Psikrometrik &amp; Sandi AAXX Otomatis
            </p>
        </div>
        <a href="{{ route('app.weather.sinoptik') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 transition">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('app.weather.sinoptik.store') }}">
        @csrf
        @include('sinoptik.partials.form', ['isEdit' => false])
    </form>
</div>
@endsection
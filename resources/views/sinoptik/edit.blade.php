@extends('layouts.app')
@section('title', 'Edit Data Sinoptik')

@section('content')
@php
    $utc = $sinoptik->data_timestamp->copy()->timezone('UTC');
    $local = $utc->addHours($station['utc_diff']);
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Edit Pengamatan Sinoptik</h1>
                <span class="px-2.5 py-0.5 rounded-md font-mono text-xs font-semibold bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                    {{ $utc->format('d M Y H:i') }} UTC ({{ $local->format('H:i') }} WIB)
                </span>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Perubahan otomatis memperbarui status monitoring sinoptik harian
            </p>
        </div>
        <a href="{{ route('app.weather.sinoptik') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:bg-slate-800/60 dark:hover:bg-slate-700 transition">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('app.weather.sinoptik.update', $sinoptik) }}">
        @csrf
        @method('PUT')
        @include('sinoptik.partials.form', ['isEdit' => true])
    </form>
</div>
@endsection
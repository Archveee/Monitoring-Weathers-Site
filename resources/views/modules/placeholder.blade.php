@extends('layouts.app')
@section('title', $title)

@section('content')
<div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 text-center space-y-2">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300">
        {{ $group }}
    </span>
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">{{ $title }}</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400 max-w-lg mx-auto">
        Route dan layout Blade untuk modul ini sudah aktif. Siap dihubungkan dengan Model, Service, dan tabel operasional pada Fase 2 & Fase 3.
    </p>
</div>
@endsection
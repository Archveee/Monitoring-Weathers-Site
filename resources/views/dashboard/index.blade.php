@extends('layouts.app')
@section('title', 'Dashboard Utama')

@section('content')
    <div class="space-y-6">
        <div class="animate-enter flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Dashboard Operasional</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        LIVE
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Stasiun Meteorologi Kelas III Maimun Saleh Sabang · Monitoring Real-time (UTC)
                </p>
            </div>

            <x-dashboard.observer-duty-modal :initial-state="$observerState" />
        </div>

        <div class="animate-enter delay-150">
            <x-dashboard.gts-matrix :initial-data="$gtsMatrix" />
        </div>

        <div class="animate-enter delay-225">
            <x-dashboard.sinoptik-matrix :initial-data="$sinoptikMatrix" />
        </div>

        <div class="animate-enter delay-300">
            <x-dashboard.equipment-monitoring :initial-items="$equipments" />
        </div>
    </div>
@endsection
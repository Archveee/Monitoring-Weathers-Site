@extends('layouts.app')
@section('title', 'Dashboard Utama')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Dashboard Operasional</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Stasiun Meteorologi Kelas III Maimun Saleh Sabang · Monitoring Real-time (UTC)
                </p>
            </div>

            <x-dashboard.observer-duty-modal :initial-state="$observerState" />
        </div>

        <x-dashboard.gts-matrix :initial-data="$gtsMatrix" />

        <x-dashboard.sinoptik-matrix :initial-data="$sinoptikMatrix" />

        <x-dashboard.equipment-monitoring :initial-items="$equipments" />
    </div>
@endsection
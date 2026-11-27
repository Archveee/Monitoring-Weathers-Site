@extends('layouts.app')
@section('title', 'Compose GTS Bulletin')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1rem;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <a href="{{ route('app.ops.gts') }}"
               title="Kembali ke GTS Messages"
               class="border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:text-sky-500 transition"
               style="width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 14px; font-weight: 600;">
                &larr;
            </a>
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h1 class="text-slate-900 dark:text-white" style="font-size: 1.15rem; font-weight: 700; margin: 0; letter-spacing: -0.01em;">
                        Compose Bulletin GTS
                    </h1>
                    <span class="bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20 font-mono"
                          style="padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 600;">
                        WMO {{ $station['wmo_id'] }} &middot; {{ $station['icao'] }}
                    </span>
                </div>
            </div>
        </div>

        <span class="text-slate-400 font-mono" style="font-size: 11px;">
            WMO-FM12 / ICAO ANNEX 3
        </span>
    </div>

    <form method="POST" action="{{ route('app.ops.gts.store') }}">
        @csrf
        @include('gts-messages.partials.form', ['isEdit' => false])
    </form>
</div>
@endsection
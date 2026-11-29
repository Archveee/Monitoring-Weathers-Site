@extends('layouts.app')
@section('title', 'Edit GTS Bulletin')

@section('content')
<div class="space-y-4 pb-10">
    {{-- Page Header Banner --}}
    <div class="relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-4 sm:p-5 shadow-xs">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500 absolute top-0 left-0"></div>
        <div class="pointer-events-none absolute -right-12 -top-12 h-40 w-40 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('app.ops.gts') }}"
                   title="Kembali ke GTS Messages"
                   class="w-9 h-9 rounded-xl border border-sky-200 dark:border-slate-700 bg-white/95 dark:bg-slate-800/90 text-slate-600 dark:text-slate-300 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 hover:-translate-x-0.5 inline-flex items-center justify-center text-sm font-bold shadow-2xs transition-all">
                    &larr;
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                            Edit Bulletin {{ $gtsMessage->type_label }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                            {{ $gtsMessage->timestamp_data?->copy()->timezone('UTC')->format('d M Y · H:i') }} UTC
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Koreksi grup sandi WMO dan kirim ulang bulletin ke server transmisi BMKG Satu
                    </p>
                </div>
            </div>

            <span class="px-2.5 py-1 rounded-full font-mono text-[11px] font-semibold bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-500/25">
                RECORD #{{ $gtsMessage->id }}
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('app.ops.gts.update', $gtsMessage) }}">
        @csrf
        @method('PUT')
        @include('gts-messages.partials.form', ['isEdit' => true])
    </form>
</div>
@endsection
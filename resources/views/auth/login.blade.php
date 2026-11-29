@extends('layouts.auth')

@section('title', 'Login')

@section('content')
<div class="relative overflow-hidden rounded-3xl border border-white/80 dark:border-white/15 bg-white/65 dark:bg-slate-900/65 backdrop-blur-2xl p-8 shadow-[0_24px_60px_-15px_rgba(79,70,229,0.18)] dark:shadow-[0_24px_60px_-15px_rgba(0,0,0,0.6)]">

    {{-- Garis Aksen Gradasi Atas --}}
    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-cyan-400 via-indigo-500 to-fuchsia-500"></div>

    {{-- Header & Logo --}}
    <div class="mb-7 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-tr from-cyan-500 via-indigo-500 to-fuchsia-500 text-white font-bold text-xl tracking-tight shadow-lg shadow-indigo-500/30 ring-4 ring-white/70 dark:ring-white/10">
            BM
        </div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
            STAMET BMKG Sabang
        </h1>
        <p class="mt-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
            Sistem Operasional & Monitoring Meteorologi
        </p>
    </div>

    {{-- Alert Error --}}
    @if ($errors->any())
        <div class="mb-5 flex items-center gap-2.5 rounded-2xl border border-rose-200/80 dark:border-rose-500/30 bg-rose-50/85 dark:bg-rose-950/60 backdrop-blur-md px-4 py-3 text-xs font-medium text-rose-700 dark:text-rose-300">
            <svg class="h-4 w-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Form Login --}}
    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Email
            </label>
            <input id="email" type="email" name="email" value="{{ old('email', 'admin@bmkg-sabang.go.id') }}" required autofocus
                   class="w-full rounded-2xl border border-white/80 dark:border-slate-700/80 bg-white/80 dark:bg-slate-800/70 px-4 py-3 text-sm text-slate-900 dark:text-white placeholder-slate-400 shadow-xs transition-all duration-200 focus:border-indigo-500 dark:focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-800 focus:ring-4 focus:ring-indigo-500/15 dark:focus:ring-cyan-400/15 focus:outline-hidden">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Password
            </label>
            <input id="password" type="password" name="password" value="password" required
                   class="w-full rounded-2xl border border-white/80 dark:border-slate-700/80 bg-white/80 dark:bg-slate-800/70 px-4 py-3 text-sm text-slate-900 dark:text-white placeholder-slate-400 shadow-xs transition-all duration-200 focus:border-indigo-500 dark:focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-800 focus:ring-4 focus:ring-indigo-500/15 dark:focus:ring-cyan-400/15 focus:outline-hidden">
        </div>

        <button type="submit"
                class="mt-2 w-full rounded-2xl bg-gradient-to-r from-cyan-500 via-indigo-500 to-fuchsia-500 hover:from-cyan-600 hover:via-indigo-600 hover:to-fuchsia-600 active:scale-[0.99] py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-500/30 transition-all duration-200 cursor-pointer">
            Masuk ke Sistem
        </button>
    </form>
</div>
@endsection
@extends('layouts.auth')

@section('content')
<div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-8 shadow-sm">
    <div class="mb-6 text-center">
        <div class="mx-auto w-12 h-12 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold text-lg mb-3">
            BM
        </div>
        <h1 class="text-xl font-bold text-slate-900 dark:text-white">STAMET BMKG Sabang</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sistem Operasional & Monitoring Meteorologi</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-700 dark:text-rose-300">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', 'admin@bmkg-sabang.go.id') }}" required autofocus
                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-sky-500 focus:outline-hidden">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Password</label>
            <input type="password" name="password" value="password" required
                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-sky-500 focus:outline-hidden">
        </div>
        <button type="submit" class="w-full rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2.5 text-sm transition cursor-pointer">
            Masuk ke Sistem
        </button>
    </form>
</div>
@endsection
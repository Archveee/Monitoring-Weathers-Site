@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Role')

@section('content')
<style>
    @keyframes usrFadeInUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes usrShimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(320%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: usrFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 35%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.8), transparent);
        animation: usrShimmer 2.6s infinite linear;
    }
</style>

@php
    $totalUsers = $users->count();
    $adminCount = $users->filter(function ($u) {
        $r = $u->role ?? ($u->roles->first()?->name ?? 'observer');
        return $r === 'admin';
    })->count();
    $operatorCount = max(0, $totalUsers - $adminCount);
@endphp

<div class="space-y-6 pb-10">

    {{-- Page Header Banner --}}
    <div style="animation-delay: 0ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/90 dark:border-cyan-500/25 bg-gradient-to-br from-white via-sky-50/70 to-indigo-50/80 dark:from-slate-900 dark:via-slate-900/95 dark:to-indigo-950/50 p-5 sm:p-6 shadow-sm dark:shadow-[0_0_35px_-12px_rgba(14,165,233,0.3)]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] overflow-hidden bg-gradient-to-r from-cyan-400 via-sky-500 via-indigo-500 to-fuchsia-500 shadow-[0_0_16px_rgba(34,211,238,0.75)] anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-cyan-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-20 -bottom-20 h-56 w-56 rounded-full bg-fuchsia-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-cyan-500/15 text-cyan-700 dark:text-cyan-300 border border-cyan-500/35 shadow-[0_0_12px_rgba(34,211,238,0.2)]">
                        ACCESS CONTROL
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_#34d399]"></span>
                        {{ $totalUsers }} AKUN TERDAFTAR
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-800 to-indigo-900 dark:from-white dark:via-cyan-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Manajemen Pengguna &amp; Role
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Kelola akun operasional stasiun, kredensial login, dan otorisasi hak akses masing-masing pengguna.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <button type="button" onclick="openAddModal()"
                        class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600 hover:from-cyan-400 hover:via-sky-400 hover:to-indigo-500 px-4 py-2.5 text-xs font-bold text-white shadow-[0_0_22px_rgba(14,165,233,0.45)] hover:shadow-[0_0_30px_rgba(34,211,238,0.65)] hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
                    <svg width="14" height="14" class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Pengguna</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Ringkasan Statistik Akun --}}
    <div style="animation-delay: 70ms" class="anim-fade-in grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-cyan-400/70 dark:hover:border-cyan-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(34,211,238,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-cyan-400 to-sky-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Akun</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalUsers }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-600 dark:text-cyan-300 shadow-[0_0_15px_-3px_rgba(34,211,238,0.35)] flex items-center justify-center">
                    <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-fuchsia-400/70 dark:hover:border-fuchsia-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(217,70,239,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-indigo-500 to-fuchsia-500"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Administrator</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-indigo-600 dark:text-fuchsia-300 tabular-nums">{{ $adminCount }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-fuchsia-500/15 border border-fuchsia-500/30 text-indigo-600 dark:text-fuchsia-300 shadow-[0_0_15px_-3px_rgba(217,70,239,0.35)] flex items-center justify-center">
                    <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 p-4.5 shadow-xs hover:border-emerald-400/70 dark:hover:border-emerald-500/50 hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-10px_rgba(16,185,129,0.3)] transition-all duration-200">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-emerald-400 to-teal-400"></div>
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Observer &amp; Teknis</div>
                    <div class="mt-1.5 text-2xl font-extrabold text-emerald-600 dark:text-emerald-300 tabular-nums">{{ $operatorCount }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-600 dark:text-emerald-300 shadow-[0_0_15px_-3px_rgba(16,185,129,0.35)] flex items-center justify-center">
                    <svg width="18" height="18" class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/12 px-4 py-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 shadow-[0_0_20px_-6px_rgba(16,185,129,0.35)] transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping shrink-0"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="dismissUserAlert(this)" class="text-emerald-600 dark:text-emerald-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-rose-500/40 bg-rose-500/12 px-4 py-3 text-xs font-semibold text-rose-800 dark:text-rose-300 shadow-[0_0_20px_-6px_rgba(244,63,94,0.35)] transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping shrink-0"></span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="dismissUserAlert(this)" class="text-rose-600 dark:text-rose-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="anim-fade-in rounded-2xl border border-rose-500/40 bg-rose-500/12 px-4 py-3 text-xs text-rose-800 dark:text-rose-300">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabel Pengguna --}}
    <div style="animation-delay: 140ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800/90 bg-white dark:bg-slate-900/95 shadow-xs dark:shadow-[0_0_30px_-14px_rgba(14,165,233,0.25)]">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-cyan-400 via-indigo-500 to-fuchsia-500"></div>

        {{-- Table Header Toolbar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800/90 bg-slate-50/50 dark:bg-slate-950/40">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400 shadow-[0_0_8px_#22d3ee]"></span>
                <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    Daftar Akun Operasional
                </span>
            </div>
            <div class="relative w-full sm:w-64">
                <input type="text" id="quick-user-search" oninput="filterUserRows(this.value)"
                       placeholder="Cari nama, email, atau role..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-white dark:bg-slate-900/90 pl-8 pr-3 py-1.5 text-xs text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50/90 dark:bg-slate-950/75 text-left font-mono text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role Akses</th>
                        <th class="px-5 py-3.5">Terdaftar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="users-table-body" class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse ($users as $user)
                        @php
                            $resolvedRole = $user->role ?? ($user->roles->first()?->name ?? 'observer');
                            $roleLabel = $roles[$resolvedRole] ?? ucfirst($resolvedRole);
                            $initials = collect(explode(' ', trim($user->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: 'U';
                            $payload = [
                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $resolvedRole,
                            ];
                        @endphp
                        <tr data-user-row="{{ strtolower($user->name . ' ' . $user->email . ' ' . $roleLabel) }}"
                            class="group hover:bg-cyan-50/60 dark:hover:bg-cyan-950/25 transition-colors duration-150">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-500/25 via-sky-500/20 to-indigo-500/25 border border-cyan-500/35 text-cyan-700 dark:text-cyan-200 shadow-[0_0_12px_-3px_rgba(34,211,238,0.3)] font-mono text-xs font-extrabold flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        {{ $initials }}
                                    </div>
                                    <div class="font-bold text-slate-900 dark:text-white group-hover:text-cyan-600 dark:group-hover:text-cyan-200 transition-colors">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="ml-1.5 inline-flex items-center rounded-md border border-cyan-500/40 bg-cyan-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-cyan-700 dark:text-cyan-300 shadow-[0_0_10px_rgba(34,211,238,0.2)]">
                                                ANDA
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">{{ $user->email }}</td>
                            <td class="px-5 py-3.5">
                                @if ($resolvedRole === 'admin')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-fuchsia-500/40 bg-gradient-to-r from-indigo-500/20 to-fuchsia-500/20 px-2.5 py-0.5 font-mono text-[11px] font-bold text-indigo-700 dark:text-fuchsia-200 shadow-[0_0_12px_-2px_rgba(217,70,239,0.35)]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-fuchsia-400 shadow-[0_0_6px_#e879f9]"></span>
                                        {{ $roleLabel }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-cyan-500/35 bg-cyan-500/15 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-cyan-700 dark:text-cyan-300 shadow-[0_0_12px_-2px_rgba(34,211,238,0.25)]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-[0_0_6px_#22d3ee]"></span>
                                        {{ $roleLabel }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-500 dark:text-slate-400">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button type="button"
                                        onclick='openEditModal(@json($payload))'
                                        class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-cyan-200 hover:border-cyan-400 hover:shadow-[0_0_14px_rgba(34,211,238,0.25)] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                    Edit
                                </button>
                                @if (auth()->id() !== $user->id)
                                    <form action="{{ route('app.sys.users.destroy', $user) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center rounded-xl border border-rose-200 dark:border-rose-500/35 bg-rose-50/70 dark:bg-rose-500/15 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-500 hover:text-white hover:shadow-[0_0_14px_rgba(244,63,94,0.4)] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-xs text-slate-400">
                                Belum ada data pengguna terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Pengguna (Smooth Fade In / Out + Scale) --}}
<div id="user-modal" onclick="if (event.target === this) closeUserModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="user-modal-dialog"
         class="relative overflow-hidden w-full max-w-md rounded-2xl border border-slate-200 dark:border-cyan-500/30 bg-white dark:bg-slate-900 shadow-2xl dark:shadow-[0_0_40px_-8px_rgba(14,165,233,0.4)] scale-95 transition-transform duration-200 ease-out">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-cyan-400 via-sky-500 to-fuchsia-500"></div>

        <div class="p-6">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 id="modal-title" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">Tambah Pengguna</h2>
                    <p id="modal-subtitle" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Isi informasi identitas dan hak akses akun.</p>
                </div>
                <button type="button" onclick="closeUserModal()"
                        class="w-8 h-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-rose-500 flex items-center justify-center text-base font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <form id="user-form" method="POST" action="{{ route('app.sys.users.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" id="input-name" required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                    <input type="email" name="email" id="input-email" required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Role Akses</label>
                    <select name="role" id="input-role" required
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5" id="password-label">Password</label>
                    <input type="password" name="password" id="input-password" minlength="6"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-950/85 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-cyan-400 focus:bg-white dark:focus:bg-slate-950 focus:shadow-[0_0_0_3px_rgba(34,211,238,0.16)] focus:outline-none transition-all duration-200">
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80 dark:border-slate-800">
                    <button type="button" onclick="closeUserModal()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-cyan-500 via-sky-500 to-indigo-600 hover:from-cyan-400 hover:via-sky-400 hover:to-indigo-500 px-5 py-2 text-xs font-bold text-white shadow-[0_0_18px_rgba(14,165,233,0.45)] active:scale-95 transition-all cursor-pointer">
                        Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById('user-modal');
const modalDialog = document.getElementById('user-modal-dialog');
const form = document.getElementById('user-form');
const methodInput = document.getElementById('form-method');
const titleEl = document.getElementById('modal-title');
const subtitleEl = document.getElementById('modal-subtitle');
const nameInput = document.getElementById('input-name');
const emailInput = document.getElementById('input-email');
const roleInput = document.getElementById('input-role');
const passInput = document.getElementById('input-password');
const passLabel = document.getElementById('password-label');

function filterUserRows(query) {
    const q = (query || '').trim().toLowerCase();
    document.querySelectorAll('#users-table-body tr[data-user-row]').forEach((row) => {
        const hay = row.getAttribute('data-user-row') || '';
        row.style.display = hay.includes(q) ? '' : 'none';
    });
}

function showUserModalAnimated() {
    modal.classList.remove('opacity-0', 'pointer-events-none');
    modal.classList.add('opacity-100', 'pointer-events-auto');
    modalDialog.classList.remove('scale-95');
    modalDialog.classList.add('scale-100');
}

function openAddModal() {
    titleEl.textContent = 'Tambah Pengguna';
    subtitleEl.textContent = 'Buat akun baru untuk operator atau administrator stasiun.';
    form.action = "{{ route('app.sys.users.store') }}";
    methodInput.value = 'POST';
    nameInput.value = '';
    emailInput.value = '';
    roleInput.value = 'observer';
    passInput.value = '';
    passInput.required = true;
    passLabel.textContent = 'Password (min. 6 karakter)';
    showUserModalAnimated();
}

function openEditModal(user) {
    titleEl.textContent = 'Edit Pengguna';
    subtitleEl.textContent = 'Perbarui profil atau ubah role otorisasi akun.';
    form.action = `{{ url('app/sistem/users') }}/${user.id}`;
    methodInput.value = 'PUT';
    nameInput.value = user.name || '';
    emailInput.value = user.email || '';
    roleInput.value = user.role || 'observer';
    passInput.value = '';
    passInput.required = false;
    passLabel.textContent = 'Password Baru (kosongkan jika tidak diubah)';
    showUserModalAnimated();
}

function closeUserModal() {
    modal.classList.remove('opacity-100', 'pointer-events-auto');
    modal.classList.add('opacity-0', 'pointer-events-none');
    modalDialog.classList.remove('scale-100');
    modalDialog.classList.add('scale-95');
}

function dismissUserAlert(btn) {
    const alert = btn.closest('div');
    if (!alert) return;
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-6px)';
    setTimeout(() => alert.remove(), 250);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeUserModal();
});
</script>
@endsection
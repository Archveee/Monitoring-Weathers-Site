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
        100% { transform: translateX(300%); }
    }
    .anim-fade-in {
        opacity: 0;
        animation: usrFadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .anim-shimmer::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 38%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
        animation: usrShimmer 2.8s infinite linear;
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
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-sky-200/80 dark:border-slate-800 bg-gradient-to-br from-white via-sky-50/50 to-indigo-50/60 dark:from-slate-900 dark:via-sky-950/25 dark:to-indigo-950/30 p-5 sm:p-6 shadow-xs">
        <div class="relative overflow-hidden h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 via-emerald-400 to-indigo-500 absolute top-0 left-0 anim-shimmer"></div>
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-16 -bottom-16 h-48 w-48 rounded-full bg-indigo-500/15 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                        ACCESS CONTROL
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-mono text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        {{ $totalUsers }} AKUN TERDAFTAR
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-sky-900 to-indigo-900 dark:from-white dark:via-sky-200 dark:to-indigo-200 bg-clip-text text-transparent">
                        Manajemen Pengguna &amp; Role
                    </h1>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Kelola akun operasional stasiun, kredensial login, dan otorisasi hak akses masing-masing pengguna.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <button type="button" onclick="openAddModal()"
                        class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-sky-500/25 hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer">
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
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-4 shadow-2xs hover:border-sky-400/70 hover:-translate-y-0.5 hover:shadow-md transition-all duration-200">
            <div class="h-0.5 w-full bg-gradient-to-r from-sky-500 to-cyan-400 absolute top-0 left-0"></div>
            <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Akun</div>
            <div class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">{{ $totalUsers }}</div>
        </div>
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-4 shadow-2xs hover:border-indigo-400/70 hover:-translate-y-0.5 hover:shadow-md transition-all duration-200">
            <div class="h-0.5 w-full bg-gradient-to-r from-indigo-500 to-fuchsia-500 absolute top-0 left-0"></div>
            <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Administrator</div>
            <div class="mt-1.5 text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $adminCount }}</div>
        </div>
        <div class="group relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 p-4 shadow-2xs hover:border-emerald-400/70 hover:-translate-y-0.5 hover:shadow-md transition-all duration-200">
            <div class="h-0.5 w-full bg-gradient-to-r from-emerald-500 to-teal-400 absolute top-0 left-0"></div>
            <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Observer &amp; Teknis</div>
            <div class="mt-1.5 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $operatorCount }}</div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs font-medium text-emerald-800 dark:text-emerald-300 transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping shrink-0"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="dismissUserAlert(this)" class="text-emerald-600 dark:text-emerald-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="anim-fade-in flex items-center justify-between gap-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-800 dark:text-rose-300 transition-all duration-300">
            <div class="flex items-center gap-2.5">
                <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping shrink-0"></span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="dismissUserAlert(this)" class="text-rose-600 dark:text-rose-300 hover:opacity-70 font-bold text-sm cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="anim-fade-in rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-xs text-rose-800 dark:text-rose-300">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabel Pengguna --}}
    <div style="animation-delay: 140ms"
         class="anim-fade-in relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900/95 shadow-2xs">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-indigo-500 to-cyan-400"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50/90 dark:bg-slate-950/70 text-left font-mono text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Email</th>
                        <th class="px-5 py-3.5">Role Akses</th>
                        <th class="px-5 py-3.5">Terdaftar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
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
                        <tr class="group hover:bg-sky-50/60 dark:hover:bg-sky-950/25 transition-colors duration-150">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500/20 to-indigo-500/20 border border-sky-500/25 text-sky-700 dark:text-sky-300 font-mono text-xs font-extrabold flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        {{ $initials }}
                                    </div>
                                    <div class="font-bold text-slate-900 dark:text-white">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="ml-1.5 inline-flex items-center rounded-md border border-sky-500/30 bg-sky-500/15 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-700 dark:text-sky-300">
                                                ANDA
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300">{{ $user->email }}</td>
                            <td class="px-5 py-3.5">
                                @if ($resolvedRole === 'admin')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-500/30 bg-indigo-500/15 px-2.5 py-0.5 font-mono text-[11px] font-bold text-indigo-700 dark:text-indigo-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        {{ $roleLabel }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-500/25 bg-sky-500/10 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-sky-700 dark:text-sky-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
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
                                        class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:border-sky-400 hover:text-sky-600 dark:hover:text-sky-300 hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                    Edit
                                </button>
                                @if (auth()->id() !== $user->id)
                                    <form action="{{ route('app.sys.users.destroy', $user) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50/70 dark:bg-rose-500/10 px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-300 hover:bg-rose-500 hover:text-white hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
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
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4 opacity-0 pointer-events-none transition-opacity duration-200 ease-out">
    <div id="user-modal-dialog"
         class="relative overflow-hidden w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl scale-95 transition-transform duration-200 ease-out">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-400 to-indigo-500"></div>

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
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950/70 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-sky-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                    <input type="email" name="email" id="input-email" required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950/70 px-3.5 py-2.5 font-mono text-sm text-slate-900 dark:text-slate-100 focus:border-sky-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-200">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Role Akses</label>
                    <select name="role" id="input-role" required
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950/70 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-sky-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-200">
                        @foreach ($roles as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5" id="password-label">Password</label>
                    <input type="password" name="password" id="input-password" minlength="6"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950/70 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:border-sky-500 focus:bg-white dark:focus:bg-slate-950 focus:ring-2 focus:ring-sky-500/20 focus:outline-none transition-all duration-200">
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80 dark:border-slate-800">
                    <button type="button" onclick="closeUserModal()"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-sky-500 via-cyan-600 to-indigo-600 hover:from-sky-400 hover:via-cyan-500 hover:to-indigo-500 px-5 py-2 text-xs font-bold text-white shadow-md shadow-sky-500/25 active:scale-95 transition-all cursor-pointer">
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
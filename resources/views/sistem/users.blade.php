@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Role')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Manajemen Pengguna &amp; Role</h1>
            <p class="text-sm text-slate-500">Kelola akun operasional stasiun dan hak akses masing-masing pengguna.</p>
        </div>
        <button type="button" onclick="openAddModal()"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            + Tambah Pengguna
        </button>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Dibuat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60">
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">
                                {{ $user->name }}
                                @if (auth()->id() === $user->id)
                                    <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">Anda</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ $roles[$user->role ?? 'observer'] ?? ucfirst($user->role ?? 'observer') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $user->created_at?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button"
                                    onclick='openEditModal(@json($user->only(["id", "name", "email", "role"])))'
                                    class="rounded-md border border-slate-300 dark:border-slate-700 px-3 py-1 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100">
                                    Edit
                                </button>
                                @if (auth()->id() !== $user->id)
                                    <form action="{{ route('app.sys.users.destroy', $user) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="rounded-md border border-red-200 px-3 py-1 text-xs font-medium text-red-600 hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Pengguna --}}
<div id="user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white dark:bg-slate-900 p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 id="modal-title" class="text-lg font-semibold text-slate-800 dark:text-slate-100">Tambah Pengguna</h2>
            <button type="button" onclick="closeUserModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>

        <form id="user-form" method="POST" action="{{ route('app.sys.users.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_method" id="form-method" value="POST">

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="input-name" required
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Email</label>
                <input type="email" name="email" id="input-email" required
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Role</label>
                <select name="role" id="input-role" required
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                    @foreach ($roles as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1" id="password-label">Password</label>
                <input type="password" name="password" id="input-password" minlength="6"
                    class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeUserModal()"
                    class="rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                    Batal
                </button>
                <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('user-modal');
const form = document.getElementById('user-form');
const methodInput = document.getElementById('form-method');
const titleEl = document.getElementById('modal-title');
const nameInput = document.getElementById('input-name');
const emailInput = document.getElementById('input-email');
const roleInput = document.getElementById('input-role');
const passInput = document.getElementById('input-password');
const passLabel = document.getElementById('password-label');

function openAddModal() {
    titleEl.textContent = 'Tambah Pengguna';
    form.action = "{{ route('app.sys.users.store') }}";
    methodInput.value = 'POST';
    nameInput.value = '';
    emailInput.value = '';
    roleInput.value = 'observer';
    passInput.value = '';
    passInput.required = true;
    passLabel.textContent = 'Password (min. 6 karakter)';
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function openEditModal(user) {
    titleEl.textContent = 'Edit Pengguna';
    form.action = `{{ url('app/sistem/users') }}/${user.id}`;
    methodInput.value = 'PUT';
    nameInput.value = user.name || '';
    emailInput.value = user.email || '';
    roleInput.value = user.role || 'observer';
    passInput.value = '';
    passInput.required = false;
    passLabel.textContent = 'Password Baru (kosongkan jika tidak diubah)';
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeUserModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endsection
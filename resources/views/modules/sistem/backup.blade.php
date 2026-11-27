@extends('layouts.app')

@section('title', 'Backup Database Sistem')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Backup & Pemulihan Database</h1>
            <p class="text-sm text-slate-500 mt-1">
                Penyimpanan privat terenkripsi akses (Khusus Administrator) &bull; Driver aktif:
                <span class="font-semibold uppercase text-slate-700 dark:text-slate-300">{{ $driver }}</span>
            </p>
        </div>

        <form action="{{ route('app.sys.backup.run') }}" method="POST">
            @csrf
            <button type="submit"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                Buat Backup Sekarang
            </button>
        </form>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-800 dark:text-slate-100">Arsip File Backup ({{ $backups->count() }})</h2>
            <span class="text-xs text-slate-500">Retensi otomatis: 14 hari terakhir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 uppercase text-xs">
                    <tr>
                        <th class="px-6 py-3 text-left font-semibold">Nama File</th>
                        <th class="px-6 py-3 text-left font-semibold">Ukuran</th>
                        <th class="px-6 py-3 text-left font-semibold">Waktu Dibuat (WIB)</th>
                        <th class="px-6 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($backups as $backup)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-800 dark:text-slate-100">{{ $backup['name'] }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $backup['size'] }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $backup['created_at']->format('d M Y, H:i:s') }}</td>
                            <td class="px-6 py-3.5 text-right space-x-2">
                                <a href="{{ route('app.sys.backup.download', $backup['name']) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-md bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-medium text-xs transition">
                                    Unduh
                                </a>
                                <form action="{{ route('app.sys.backup.destroy', $backup['name']) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus file backup {{ $backup['name'] }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center px-3 py-1.5 rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100 font-medium text-xs transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-slate-500">
                                Belum ada arsip backup database. Klik <strong>Buat Backup Sekarang</strong> untuk membuat salinan pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
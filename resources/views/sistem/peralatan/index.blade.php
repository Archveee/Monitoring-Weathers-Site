@extends('layouts.app')

@section('title', 'Master Data Peralatan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Master Data Peralatan</h1>
            <p class="text-sm text-slate-500">Kelola daftar sensor & peralatan stasiun untuk inventaris dan monitoring.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('app.mon.peralatan') }}"
               class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Lihat Monitoring
            </a>
            <a href="{{ route('app.sys.peralatan.export-csv') }}"
               class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                Export CSV
            </a>
            <button type="button" onclick="openPeralatanModal()"
                    class="inline-flex items-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                + Tambah Peralatan
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Total Alat</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $stats['total'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Aktif Monitoring</div>
            <div class="mt-1 text-2xl font-bold text-sky-600">{{ $stats['monitored'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Kondisi Baik</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['baik'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Kondisi Rusak</div>
            <div class="mt-1 text-2xl font-bold text-rose-600">{{ $stats['rusak'] }}</div>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('app.sys.peralatan') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div class="min-w-[200px] flex-1">
            <label for="q" class="block text-xs font-medium text-slate-600">Cari Alat / Merk / Tipe</label>
            <input type="text" id="q" name="q" value="{{ $search }}" placeholder="Contoh: AWS, Vaisala..."
                   class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="kondisi" class="block text-xs font-medium text-slate-600">Kondisi</label>
            <select id="kondisi" name="kondisi" class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                <option value="">Semua Kondisi</option>
                @foreach (['Baik', 'Rusak Ringan', 'Rusak Berat', 'Maintenance'] as $opt)
                    <option value="{{ $opt }}" @selected($kondisi === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="monitoring" class="block text-xs font-medium text-slate-600">Monitoring</label>
            <select id="monitoring" name="monitoring" class="mt-1 rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="aktif" @selected($monitoring === 'aktif')>Aktif Dimonitoring</option>
                <option value="nonaktif" @selected($monitoring === 'nonaktif')>Tidak Dimonitoring</option>
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">
            Filter
        </button>
    </form>

    {{-- Tabel --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Urut</th>
                        <th class="px-4 py-3">Peralatan</th>
                        <th class="px-4 py-3">Tahun</th>
                        <th class="px-4 py-3">Kondisi</th>
                        <th class="px-4 py-3">Monitoring</th>
                        <th class="px-4 py-3">Last Update</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50 dark:bg-slate-800/60">
                            <td class="px-4 py-3 text-slate-500">{{ $item->sort ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($item->image)
                                        <img src="{{ asset('storage/' . ltrim($item->image, '/')) }}" alt="{{ $item->nama_alat }}"
                                             class="h-10 w-10 rounded-lg object-cover border border-slate-200 dark:border-slate-800">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-500">
                                            ALAT
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ $item->nama_alat }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ trim(collect([$item->merk, $item->tipe])->filter()->implode(' · ')) ?: '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $item->tahun_pengadaan ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:text-slate-300">
                                    {{ $item->kondisi ?? 'Belum diisi' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if (!$item->monitoring_tidak)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                {{ $item->last_update ? $item->last_update->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : 'Belum ada' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button type="button" onclick='openPeralatanModal(@json($item))'
                                        class="mr-2 text-xs font-medium text-sky-600 hover:text-sky-800">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('app.sys.peralatan.destroy', $item) }}"
                                      class="inline" onsubmit="return confirm('Hapus peralatan {{ $item->nama_alat }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                Belum ada master data peralatan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="border-t border-slate-200 dark:border-slate-800 px-4 py-3">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah / Edit --}}
<div id="peralatanModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white dark:bg-slate-900 p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h2 id="peralatanModalTitle" class="text-lg font-semibold text-slate-900 dark:text-white">Tambah Peralatan</h2>
            <button type="button" onclick="closePeralatanModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>

        <form id="peralatanForm" method="POST" action="{{ route('app.sys.peralatan.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="peralatanFormMethod" value="POST">

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Nama Alat *</label>
                <input type="text" name="nama_alat" id="f_nama_alat" required
                       class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Merk</label>
                    <input type="text" name="merk" id="f_merk" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Tipe</label>
                    <input type="text" name="tipe" id="f_tipe" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Kondisi</label>
                    <select name="kondisi" id="f_kondisi" class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                        <option value="Baik">Baik</option>
                        <option value="Rusak Ringan">Rusak Ringan</option>
                        <option value="Rusak Berat">Rusak Berat</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Tahun</label>
                    <input type="number" name="tahun_pengadaan" id="f_tahun" min="1950" max="2100"
                           class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Urutan</label>
                    <input type="number" name="sort" id="f_sort" min="0"
                           class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Keterangan</label>
                <input type="text" name="keterangan" id="f_keterangan"
                       class="mt-1 w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Foto Alat (opsional, max 2MB)</label>
                <input type="file" name="image" accept="image/*" class="mt-1 w-full text-sm text-slate-600">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="is_monitored" id="f_is_monitored" value="1" checked class="rounded border-slate-300 dark:border-slate-700">
                Tampilkan pada Dashboard & Monitoring Peralatan
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closePeralatanModal()"
                        class="rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:bg-slate-800/60">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const peralatanStoreUrl = @json(route('app.sys.peralatan.store'));
    const peralatanUpdateTemplate = @json(route('app.sys.peralatan.update', ['peralatan' => '__ID__']));

    function openPeralatanModal(item = null) {
        const modal = document.getElementById('peralatanModal');
        const form = document.getElementById('peralatanForm');
        const methodInput = document.getElementById('peralatanFormMethod');
        const title = document.getElementById('peralatanModalTitle');

        if (item) {
            title.textContent = 'Edit Peralatan';
            form.action = peralatanUpdateTemplate.replace('__ID__', item.id);
            methodInput.value = 'PUT';
            document.getElementById('f_nama_alat').value = item.nama_alat ?? '';
            document.getElementById('f_merk').value = item.merk ?? '';
            document.getElementById('f_tipe').value = item.tipe ?? '';
            document.getElementById('f_kondisi').value = item.kondisi ?? 'Baik';
            document.getElementById('f_tahun').value = item.tahun_pengadaan ?? '';
            document.getElementById('f_sort').value = item.sort ?? '';
            document.getElementById('f_keterangan').value = item.keterangan ?? '';
            document.getElementById('f_is_monitored').checked = !item.monitoring_tidak;
        } else {
            title.textContent = 'Tambah Peralatan';
            form.action = peralatanStoreUrl;
            methodInput.value = 'POST';
            form.reset();
            document.getElementById('f_kondisi').value = 'Baik';
            document.getElementById('f_is_monitored').checked = true;
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closePeralatanModal() {
        const modal = document.getElementById('peralatanModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
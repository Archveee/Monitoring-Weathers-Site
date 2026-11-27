<?php

namespace App\Http\Controllers;

use App\Models\Peralatan;
use App\Services\Dashboard\DashboardMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PeralatanController extends Controller
{
    public function __construct(
        private readonly DashboardMonitoringService $dashboardService
    ) {}

    /**
     * Master Data Peralatan (CRUD)
     */
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $kondisi = $request->string('kondisi')->trim()->toString();
        $monitoring = $request->string('monitoring')->trim()->toString();

        $query = Peralatan::query()
            ->orderByRaw('CASE WHEN sort IS NULL THEN 1 ELSE 0 END, sort ASC')
            ->orderBy('nama_alat');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_alat', 'like', "%{$search}%")
                  ->orWhere('merk', 'like', "%{$search}%")
                  ->orWhere('tipe', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($kondisi !== '') {
            $query->where('kondisi', $kondisi);
        }

        if ($monitoring === 'aktif') {
            $query->where(fn ($q) => $q->where('monitoring_tidak', false)->orWhereNull('monitoring_tidak'));
        } elseif ($monitoring === 'nonaktif') {
            $query->where('monitoring_tidak', true);
        }

        $items = $query->paginate(20)->withQueryString();

        $all = Peralatan::all();
        $stats = [
            'total' => $all->count(),
            'monitored' => $all->filter(fn ($p) => !$p->monitoring_tidak)->count(),
            'baik' => $all->filter(fn ($p) => strtolower((string) $p->kondisi) === 'baik')->count(),
            'rusak' => $all->filter(fn ($p) => str_contains(strtolower((string) $p->kondisi), 'rusak'))->count(),
        ];

        return view('sistem.peralatan.index', [
            'items' => $items,
            'stats' => $stats,
            'search' => $search,
            'kondisi' => $kondisi,
            'monitoring' => $monitoring,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePeralatan($request);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('peralatan', 'public');
        }

        Peralatan::create($validated);

        return redirect()
            ->route('app.sys.peralatan')
            ->with('success', 'Master data peralatan berhasil ditambahkan.');
    }

    public function update(Request $request, Peralatan $peralatan): RedirectResponse
    {
        $validated = $this->validatePeralatan($request);

        if ($request->hasFile('image')) {
            if ($peralatan->image) {
                Storage::disk('public')->delete($peralatan->image);
            }
            $validated['image'] = $request->file('image')->store('peralatan', 'public');
        }

        $peralatan->update($validated);

        return redirect()
            ->route('app.sys.peralatan')
            ->with('success', 'Data peralatan berhasil diperbarui.');
    }

    public function destroy(Peralatan $peralatan): RedirectResponse
    {
        if ($peralatan->image) {
            Storage::disk('public')->delete($peralatan->image);
        }

        $peralatan->delete();

        return redirect()
            ->route('app.sys.peralatan')
            ->with('success', 'Data peralatan berhasil dihapus.');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = Peralatan::query()
            ->orderByRaw('CASE WHEN sort IS NULL THEN 1 ELSE 0 END, sort ASC')
            ->orderBy('nama_alat')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Urutan', 'Nama Alat', 'Merk', 'Tipe', 'Kondisi', 'Tahun Pengadaan', 'Status Monitoring', 'Last Update (UTC)', 'Keterangan']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->sort ?? '-',
                    $row->nama_alat,
                    $row->merk ?? '-',
                    $row->tipe ?? '-',
                    $row->kondisi ?? '-',
                    $row->tahun_pengadaan ?? '-',
                    $row->monitoring_tidak ? 'Tidak Dimonitoring' : 'Aktif',
                    $row->last_update?->timezone('UTC')->format('Y-m-d H:i:s') ?? '-',
                    $row->keterangan ?? '-',
                ]);
            }

            fclose($handle);
        }, 'master-peralatan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Halaman Monitoring Peralatan
     */
    public function monitoring(Request $request)
    {
        $toneFilter = $request->string('status')->trim()->toString();
        $equipments = collect($this->dashboardService->getEquipmentMonitoringData());

        $summary = [
            'total' => $equipments->count(),
            'online' => $equipments->where('tone', 'emerald')->count(),
            'warning' => $equipments->where('tone', 'amber')->count(),
            'offline' => $equipments->where('tone', 'rose')->count(),
            'nodata' => $equipments->where('tone', 'slate')->count(),
        ];

        if ($toneFilter !== '') {
            $equipments = $equipments->where('tone', $toneFilter)->values();
        }

        return view('monitoring.peralatan.index', [
            'equipments' => $equipments,
            'summary' => $summary,
            'toneFilter' => $toneFilter,
        ]);
    }

    /**
     * Tandai alat baru saja update (heartbeat manual)
     */
    public function touchUpdate(Peralatan $peralatan): RedirectResponse
    {
        $peralatan->update([
            'last_update' => now(),
        ]);

        return back()->with('success', "Last update untuk {$peralatan->nama_alat} berhasil diperbarui.");
    }

    private function validatePeralatan(Request $request): array
    {
        $validated = $request->validate([
            'nama_alat' => ['required', 'string', 'max:255'],
            'merk' => ['nullable', 'string', 'max:255'],
            'tipe' => ['nullable', 'string', 'max:255'],
            'kondisi' => ['nullable', 'string', 'max:100'],
            'tahun_pengadaan' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'monitoring_tidak' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        // Checkbox "Aktifkan Monitoring": jika dicentang => monitoring_tidak = false
        $validated['monitoring_tidak'] = !$request->boolean('is_monitored');
        unset($validated['image']);

        return $validated;
    }
}
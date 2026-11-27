<?php

namespace App\Http\Controllers;

use App\Http\Requests\Awos\StoreUpdateAwosRequest;
use App\Models\DataAwos;
use App\Services\Awos\AwosService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AwosController extends Controller
{
    public function __construct(
        private readonly AwosService $awosService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'all')->toString();
        $interval = $request->string('interval', 'all')->toString();
        $device = $request->string('device', 'all')->toString();
        $qc = $request->string('qc', 'all')->toString();
        $chartRange = $request->string('chart_range', '24h')->toString();
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();
        $q = trim($request->string('q')->toString());
        $perPage = in_array((int) $request->input('per_page', 24), [12, 24, 48, 96], true)
            ? (int) $request->input('per_page', 24)
            : 24;

        $nowUtc = now('UTC');
        $todayStart = $nowUtc->copy()->startOfDay();
        $todayEnd = $nowUtc->copy()->endOfDay();

        $query = DataAwos::query();

        match ($tab) {
            'today' => $query->whereBetween('data_timestamp', [$todayStart, $todayEnd]),
            'yesterday' => $query->whereBetween('data_timestamp', [
                $todayStart->copy()->subDay(),
                $todayEnd->copy()->subDay(),
            ]),
            '7days' => $query->where('data_timestamp', '>=', $nowUtc->copy()->subDays(7)),
            'month' => $query->whereBetween('data_timestamp', [
                $nowUtc->copy()->startOfMonth(),
                $nowUtc->copy()->endOfMonth(),
            ]),
            default => null,
        };

        if ($interval === '10min') {
            $query->whereRaw('MOD(MINUTE(data_timestamp), 10) = 0');
        } elseif ($interval === 'hourly') {
            $query->whereRaw('MINUTE(data_timestamp) = 0');
        } elseif ($interval === 'main') {
            $query->whereRaw('MINUTE(data_timestamp) = 0')
                ->whereRaw('HOUR(data_timestamp) IN (0,3,6,9,12,15,18,21)');
        }

        if ($device !== 'all' && $device !== '') {
            $query->where('device_id', $device);
        }

        if ($qc === 'ANOMALY') {
            $this->applyAnomalyScope($query);
        } elseif ($qc === 'PASS') {
            $this->applyPassScope($query);
        }

        if ($startDate !== '') {
            $query->where('data_timestamp', '>=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('data_timestamp', '<=', $endDate . ' 23:59:59');
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('data_timestamp', 'like', "%{$q}%")
                    ->orWhere('device_id', 'like', "%{$q}%");
            });
        }

        $records = $query->orderByDesc('data_timestamp')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all' => DataAwos::count(),
            'today' => DataAwos::whereBetween('data_timestamp', [$todayStart, $todayEnd])->count(),
            'yesterday' => DataAwos::whereBetween('data_timestamp', [
                $todayStart->copy()->subDay(),
                $todayEnd->copy()->subDay(),
            ])->count(),
            '7days' => DataAwos::where('data_timestamp', '>=', $nowUtc->copy()->subDays(7))->count(),
            'month' => DataAwos::whereBetween('data_timestamp', [
                $nowUtc->copy()->startOfMonth(),
                $nowUtc->copy()->endOfMonth(),
            ])->count(),
        ];

        $deviceStatuses = $this->awosService->getDeviceStatuses();
        $latestRecord = DataAwos::when($device !== 'all' && $device !== '', fn ($q) => $q->where('device_id', $device))
            ->orderByDesc('data_timestamp')
            ->first();

        $qcAlertQuery = DataAwos::where('data_timestamp', '>=', $nowUtc->copy()->subHours(24));
        $this->applyAnomalyScope($qcAlertQuery);
        $qcIssueCount = $qcAlertQuery->count();

        // Data Grafik Chart.js (downsampling maks 90 titik agar ringan di browser)
        $chartSince = match ($chartRange) {
            '1h' => $nowUtc->copy()->subHour(),
            '6h' => $nowUtc->copy()->subHours(6),
            '7d' => $nowUtc->copy()->subDays(7),
            default => $nowUtc->copy()->subHours(24),
        };

        $rawChartRows = DataAwos::where('data_timestamp', '>=', $chartSince)
            ->when($device !== 'all' && $device !== '', fn ($q) => $q->where('device_id', $device))
            ->orderBy('data_timestamp')
            ->get();

        if ($rawChartRows->isEmpty()) {
            $rawChartRows = DataAwos::orderByDesc('data_timestamp')->limit(72)->get()->reverse()->values();
        }

        $step = max(1, (int) ceil($rawChartRows->count() / 90));
        $chartPayload = $rawChartRows->nth($step)->map(fn (DataAwos $r) => [
            'label' => $r->data_timestamp?->copy()->timezone('UTC')->format($chartRange === '7d' ? 'd/m H:i' : 'H:i'),
            'full_ts' => $r->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d H:i') . ' UTC',
            'spd10' => $r->wind_spd_10m_kt,
            'spd2' => $r->wind_spd_2m_kt,
            'gust10' => $r->effective_gust_10m_kt,
            'qnh' => $r->qnh_1m_mb,
            'qfe' => $r->qfe_1m_mb,
            'tt' => $r->at_5m_c,
            'td' => $r->dp_5m_c,
            'rh' => $r->rh_5m,
            'sr_w' => $r->sr_6m_w_m2,
            'pp1h' => $r->pp_1h_mm,
        ])->values()->all();

        return view('awos.index', [
            'records' => $records,
            'counts' => $counts,
            'deviceStatuses' => $deviceStatuses,
            'latestRecord' => $latestRecord,
            'qcIssueCount' => $qcIssueCount,
            'chartPayload' => $chartPayload,
            'station' => $this->awosService->stationMeta(),
            'filters' => [
                'tab' => $tab,
                'interval' => $interval,
                'device' => $device,
                'qc' => $qc,
                'chart_range' => $chartRange,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'q' => $q,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $awos = new DataAwos([
            'device_id' => 'AWOS-WITN-01',
            'data_timestamp' => $request->filled('timestamp')
                ? $request->string('timestamp')->toString()
                : now('UTC')->format('Y-m-d H:i:00'),
        ]);

        return view('awos.create', [
            'awos' => $awos,
            'station' => $this->awosService->stationMeta(),
        ]);
    }

    public function store(StoreUpdateAwosRequest $request): RedirectResponse
    {
        $prepared = $this->awosService->preparePayload($request->validated());
        DataAwos::create($prepared);

        return redirect()
            ->route('app.weather.awos')
            ->with('success', 'Data pengamatan AWOS berhasil disimpan.');
    }

    public function edit(DataAwos $awos): View
    {
        return view('awos.edit', [
            'awos' => $awos,
            'station' => $this->awosService->stationMeta(),
        ]);
    }

    public function update(StoreUpdateAwosRequest $request, DataAwos $awos): RedirectResponse
    {
        $prepared = $this->awosService->preparePayload($request->validated());
        $awos->update($prepared);

        return redirect()
            ->route('app.weather.awos')
            ->with('success', 'Data pengamatan AWOS berhasil diperbarui.');
    }

    public function destroy(DataAwos $awos): RedirectResponse
    {
        $awos->delete();

        return redirect()
            ->route('app.weather.awos')
            ->with('success', 'Rekaman AWOS berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if (count($ids) > 0) {
            DataAwos::whereIn('id', $ids)->delete();
        }

        return redirect()
            ->route('app.weather.awos')
            ->with('success', count($ids) . ' rekaman AWOS berhasil dihapus.');
    }

    public function pullServer(): JsonResponse
    {
        try {
            $res = $this->awosService->pullFromAwosServer();

            return response()->json([
                'message' => "Berhasil menarik {$res['saved']} rekaman dari Server AWOS.",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function syncToAws(): JsonResponse
    {
        try {
            $res = $this->awosService->pushToAwsBridge(60);
            $skipNote = $res['skipped_fail'] > 0 ? " ({$res['skipped_fail']} record FAIL QC dilewati)" : '';

            return response()->json([
                'message' => "Sinkronisasi AWOS → AWS selesai ({$res['synced']} rekaman diproses{$skipNote}).",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        try {
            $res = $this->awosService->importCsvFile($request->file('csv_file'));

            return redirect()
                ->route('app.weather.awos')
                ->with('success', "Impor CSV AWOS selesai: {$res['imported']} masuk, {$res['skipped']} dilewati.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.weather.awos')
                ->with('error', $e->getMessage());
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = DataAwos::query()->orderByDesc('data_timestamp');

        if ($request->filled('start_date')) {
            $query->where('data_timestamp', '>=', $request->string('start_date')->toString() . ' 00:00:00');
        }
        if ($request->filled('end_date')) {
            $query->where('data_timestamp', '<=', $request->string('end_date')->toString() . ' 23:59:59');
        }

        $filename = 'data_awos_WITN_96001_' . now('UTC')->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'data_timestamp_utc',
                'device_id',
                'wind_dir_10m',
                'wind_spd_10m_kt',
                'wind_gustav_10m_kt',
                'wind_peak_10m_kt',
                'wind_dirccw_10m',
                'wind_dircw_10m',
                'wind_dir_2m',
                'wind_spd_2m_kt',
                'wind_spdx_2m_kt',
                'at_5m_c',
                'dp_5m_c',
                'rh_5m',
                'qnh_1m_mb',
                'qnh_inhg',
                'qfe_1m_mb',
                'bplow_1m_mb',
                'pp_1h_mm',
                'pp_6h_mm',
                'sr_6m_w_m2',
                'sr_6m_j_mncm2',
                'qc_status',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->device_id,
                        $r->wind_dir_10m,
                        $r->wind_spd_10m_kt,
                        $r->wind_gustav_10m_kt,
                        $r->wind_peak_10m_kt,
                        $r->wind_dirccw_10m,
                        $r->wind_dircw_10m,
                        $r->wind_dir_2m,
                        $r->wind_spd_2m_kt,
                        $r->wind_spdx_2m_kt,
                        $r->at_5m_c,
                        $r->dp_5m_c,
                        $r->rh_5m,
                        $r->qnh_1m_mb,
                        $r->qnh_inhg,
                        $r->qfe_1m_mb,
                        $r->bplow_1m_mb,
                        $r->pp_1h_mm,
                        $r->pp_6h_mm,
                        $r->sr_6m_w_m2,
                        $r->sr_6m_j_mncm2,
                        $r->qc_result['status'],
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function applyAnomalyScope(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->where('wind_dir_10m', '<', 0)
                ->orWhere('wind_dir_10m', '>', 360)
                ->orWhere('wind_dir_2m', '<', 0)
                ->orWhere('wind_dir_2m', '>', 360)
                ->orWhere('wind_spd_10m_kt', '<', 0)
                ->orWhere('wind_spd_10m_kt', '>', 150)
                ->orWhere('wind_spd_2m_kt', '<', 0)
                ->orWhere('wind_spd_2m_kt', '>', 150)
                ->orWhereRaw('(wind_gustav_10m_kt IS NOT NULL AND wind_spd_10m_kt IS NOT NULL AND wind_gustav_10m_kt < wind_spd_10m_kt)')
                ->orWhere('at_5m_c', '<', 10)
                ->orWhere('at_5m_c', '>', 45)
                ->orWhereRaw('(dp_5m_c IS NOT NULL AND at_5m_c IS NOT NULL AND dp_5m_c > at_5m_c + 0.2)')
                ->orWhere('rh_5m', '<', 0)
                ->orWhere('rh_5m', '>', 100)
                ->orWhere('qnh_1m_mb', '<', 850)
                ->orWhere('qnh_1m_mb', '>', 1060)
                ->orWhere('qfe_1m_mb', '<', 850)
                ->orWhere('qfe_1m_mb', '>', 1060)
                ->orWhere('pp_1h_mm', '<', 0)
                ->orWhere('pp_6h_mm', '<', 0)
                ->orWhere('sr_6m_w_m2', '<', 0)
                ->orWhere('sr_6m_w_m2', '>', 1500);
        });
    }

    private function applyPassScope(Builder $query): void
    {
        $query->whereNot(function (Builder $q) {
            $this->applyAnomalyScope($q);
        });
    }
}
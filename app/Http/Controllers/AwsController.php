<?php

namespace App\Http\Controllers;

use App\Http\Requests\Aws\StoreUpdateAwsRequest;
use App\Models\DataAws;
use App\Services\Aws\AwsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AwsController extends Controller
{
    public function __construct(
        private readonly AwsService $awsService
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

        $query = DataAws::query();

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
            'all' => DataAws::count(),
            'today' => DataAws::whereBetween('data_timestamp', [$todayStart, $todayEnd])->count(),
            'yesterday' => DataAws::whereBetween('data_timestamp', [
                $todayStart->copy()->subDay(),
                $todayEnd->copy()->subDay(),
            ])->count(),
            '7days' => DataAws::where('data_timestamp', '>=', $nowUtc->copy()->subDays(7))->count(),
            'month' => DataAws::whereBetween('data_timestamp', [
                $nowUtc->copy()->startOfMonth(),
                $nowUtc->copy()->endOfMonth(),
            ])->count(),
        ];

        $deviceStatuses = $this->awsService->getDeviceStatuses();
        $latestRecord = DataAws::orderByDesc('data_timestamp')->first();
        $todayRainTotal = round((float) DataAws::whereBetween('data_timestamp', [$todayStart, $todayEnd])->sum('rainfall_last_mm'), 1);

        $qcAlertQuery = DataAws::where('data_timestamp', '>=', $nowUtc->copy()->subHours(24));
        $this->applyAnomalyScope($qcAlertQuery);
        $qcIssueCount = $qcAlertQuery->count();

        // Data Grafik Chart.js
        $chartSince = match ($chartRange) {
            '1h' => $nowUtc->copy()->subHour(),
            '6h' => $nowUtc->copy()->subHours(6),
            '7d' => $nowUtc->copy()->subDays(7),
            default => $nowUtc->copy()->subHours(24),
        };

        $rawChartRows = DataAws::where('data_timestamp', '>=', $chartSince)
            ->when($device !== 'all' && $device !== '', fn ($q) => $q->where('device_id', $device))
            ->orderBy('data_timestamp')
            ->get();

        if ($rawChartRows->isEmpty()) {
            $rawChartRows = DataAws::orderByDesc('data_timestamp')->limit(72)->get()->reverse()->values();
        }

        $step = max(1, (int) ceil($rawChartRows->count() / 90));
        $chartPayload = $rawChartRows->nth($step)->map(fn (DataAws $r) => [
            'label' => $r->data_timestamp?->copy()->timezone('UTC')->format($chartRange === '7d' ? 'd/m H:i' : 'H:i'),
            'full_ts' => $r->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d H:i') . ' UTC',
            'tt' => $r->temp_drybulb_c_tttttt,
            'tw' => $r->temp_wetbulb_c,
            'td' => $r->temp_dewpoint_c_tdtdtd,
            'rh' => $r->relative_humidity_pc,
            'qfe' => $r->pressure_qfe_mb_derived,
            'qff' => $r->pressure_qff_mb_derived,
            'ff_ms' => $r->wind_speed_ff,
            'ff_max_ms' => $r->wind_speed_ff_maks,
            'dd' => $r->wind_dir_deg_dd,
            'rain' => $r->rainfall_last_mm,
        ])->values()->all();

        return view('aws.index', [
            'records' => $records,
            'counts' => $counts,
            'deviceStatuses' => $deviceStatuses,
            'latestRecord' => $latestRecord,
            'todayRainTotal' => $todayRainTotal,
            'qcIssueCount' => $qcIssueCount,
            'chartPayload' => $chartPayload,
            'station' => $this->awsService->stationMeta(),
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
        $aws = new DataAws([
            'device_id' => 'AWS-96001',
            'data_timestamp' => $request->filled('timestamp')
                ? $request->string('timestamp')->toString()
                : now('UTC')->format('Y-m-d H:i:00'),
        ]);

        return view('aws.create', [
            'aws' => $aws,
            'station' => $this->awsService->stationMeta(),
        ]);
    }

    public function store(StoreUpdateAwsRequest $request): RedirectResponse
    {
        $prepared = $this->awsService->preparePayload($request->validated());
        DataAws::create($prepared);

        return redirect()
            ->route('app.weather.aws')
            ->with('success', 'Data pengamatan AWS berhasil disimpan.');
    }

    public function edit(DataAws $aws): View
    {
        return view('aws.edit', [
            'aws' => $aws,
            'station' => $this->awsService->stationMeta(),
        ]);
    }

    public function update(StoreUpdateAwsRequest $request, DataAws $aws): RedirectResponse
    {
        $prepared = $this->awsService->preparePayload($request->validated());
        $aws->update($prepared);

        return redirect()
            ->route('app.weather.aws')
            ->with('success', 'Data pengamatan AWS berhasil diperbarui.');
    }

    public function destroy(DataAws $aws): RedirectResponse
    {
        $aws->delete();

        return redirect()
            ->route('app.weather.aws')
            ->with('success', 'Rekaman AWS berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if (count($ids) > 0) {
            DataAws::whereIn('id', $ids)->delete();
        }

        return redirect()
            ->route('app.weather.aws')
            ->with('success', count($ids) . ' rekaman AWS berhasil dihapus.');
    }

    public function syncBridge(): JsonResponse
    {
        try {
            $res = $this->awsService->syncFromAwosBridge(60);

            return response()->json([
                'message' => "Sinkronisasi AWOS → AWS selesai ({$res['synced']} rekaman diproses).",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function sendToExcel(Request $request): JsonResponse
    {
        $request->validate([
            'timestamp' => ['required', 'digits:10'],
            'minute' => ['nullable', 'integer', 'min:0', 'max:59'],
        ]);

        try {
            $res = $this->awsService->sendAwsToSinoptikExcel(
                $request->string('timestamp')->toString(),
                (int) $request->input('minute', 50)
            );

            $rainNote = $res['rain_3h'] !== null ? " · Hujan 3j: {$res['rain_3h']} mm" : '';

            return response()->json([
                'message' => "Berhasil mengirim AWS ({$res['aws_time']}) ke Excel Sinoptik {$res['synop_time']}{$rainNote}.",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function restartServer(): JsonResponse
    {
        try {
            $this->awsService->restartAwsServer();

            return response()->json([
                'message' => 'Perintah restart server AWS berhasil dikirim.',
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
            $res = $this->awsService->importCsvFile($request->file('csv_file'));

            return redirect()
                ->route('app.weather.aws')
                ->with('success', "Impor CSV AWS selesai: {$res['imported']} masuk, {$res['skipped']} dilewati.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.weather.aws')
                ->with('error', $e->getMessage());
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = DataAws::query()->orderByDesc('data_timestamp');

        if ($request->filled('start_date')) {
            $query->where('data_timestamp', '>=', $request->string('start_date')->toString() . ' 00:00:00');
        }
        if ($request->filled('end_date')) {
            $query->where('data_timestamp', '<=', $request->string('end_date')->toString() . ' 23:59:59');
        }

        $filename = 'data_aws_96001_' . now('UTC')->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'data_timestamp_utc',
                'device_id',
                'wind_dir_deg_dd',
                'wind_speed_ff_ms',
                'wind_speed_kt',
                'wind_speed_ff_maks_ms',
                'pressure_qfe_mb_derived',
                'pressure_qff_mb_derived',
                'temp_drybulb_c_tttttt',
                'temp_wetbulb_c',
                'temp_dewpoint_c_tdtdtd',
                'relative_humidity_pc',
                'rainfall_last_mm',
                'temp_min_c_txtxtx',
                'temp_max_c_tntntn',
                'qc_status',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->device_id,
                        $r->wind_dir_deg_dd,
                        $r->wind_speed_ff,
                        $r->wind_speed_kt,
                        $r->wind_speed_ff_maks,
                        $r->pressure_qfe_mb_derived,
                        $r->pressure_qff_mb_derived,
                        $r->temp_drybulb_c_tttttt,
                        $r->temp_wetbulb_c,
                        $r->temp_dewpoint_c_tdtdtd,
                        $r->relative_humidity_pc,
                        $r->rainfall_last_mm,
                        $r->temp_min_c_txtxtx,
                        $r->temp_max_c_tntntn,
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
            $q->where('wind_dir_deg_dd', '<', 0)
                ->orWhere('wind_dir_deg_dd', '>', 360)
                ->orWhere('wind_speed_ff', '<', 0)
                ->orWhere('wind_speed_ff', '>', 75)
                ->orWhereRaw('(wind_speed_ff_maks IS NOT NULL AND wind_speed_ff IS NOT NULL AND wind_speed_ff_maks < wind_speed_ff)')
                ->orWhere('temp_drybulb_c_tttttt', '<', 10)
                ->orWhere('temp_drybulb_c_tttttt', '>', 45)
                ->orWhereRaw('(temp_dewpoint_c_tdtdtd IS NOT NULL AND temp_drybulb_c_tttttt IS NOT NULL AND temp_dewpoint_c_tdtdtd > temp_drybulb_c_tttttt + 0.2)')
                ->orWhere('relative_humidity_pc', '<', 0)
                ->orWhere('relative_humidity_pc', '>', 100)
                ->orWhere('pressure_qfe_mb_derived', '<', 940)
                ->orWhere('pressure_qfe_mb_derived', '>', 1045)
                ->orWhere('rainfall_last_mm', '<', 0)
                ->orWhere('rainfall_last_mm', '>', 60);
        });
    }

    private function applyPassScope(Builder $query): void
    {
        $query->whereNot(function (Builder $q) {
            $this->applyAnomalyScope($q);
        });
    }
}
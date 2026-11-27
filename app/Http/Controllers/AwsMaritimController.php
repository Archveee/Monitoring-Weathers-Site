<?php

namespace App\Http\Controllers;

use App\Http\Requests\AwsMaritim\StoreUpdateAwsMaritimRequest;
use App\Models\DataAwsMaritim;
use App\Services\AwsMaritim\AwsMaritimService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AwsMaritimController extends Controller
{
    public function __construct(
        private readonly AwsMaritimService $maritimService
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

        $query = DataAwsMaritim::query();

        match ($tab) {
            'today' => $query->whereBetween('waktu', [$todayStart, $todayEnd]),
            'yesterday' => $query->whereBetween('waktu', [
                $todayStart->copy()->subDay(),
                $todayEnd->copy()->subDay(),
            ]),
            '7days' => $query->where('waktu', '>=', $nowUtc->copy()->subDays(7)),
            'month' => $query->whereBetween('waktu', [
                $nowUtc->copy()->startOfMonth(),
                $nowUtc->copy()->endOfMonth(),
            ]),
            default => null,
        };

        if ($interval === '10min') {
            $query->whereRaw('MOD(MINUTE(waktu), 10) = 0');
        } elseif ($interval === 'hourly') {
            $query->whereRaw('MINUTE(waktu) = 0');
        } elseif ($interval === 'main') {
            $query->whereRaw('MINUTE(waktu) = 0')
                ->whereRaw('HOUR(waktu) IN (0,3,6,9,12,15,18,21)');
        }

        if ($device !== 'all' && $device !== '') {
            $query->where('idaws', $device);
        }

        if ($qc === 'ANOMALY') {
            $this->applyAnomalyScope($query);
        } elseif ($qc === 'PASS') {
            $this->applyPassScope($query);
        }

        if ($startDate !== '') {
            $query->where('waktu', '>=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('waktu', '<=', $endDate . ' 23:59:59');
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('waktu', 'like', "%{$q}%")
                    ->orWhere('idaws', 'like', "%{$q}%");
            });
        }

        $records = $query->orderByDesc('waktu')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all' => DataAwsMaritim::count(),
            'today' => DataAwsMaritim::whereBetween('waktu', [$todayStart, $todayEnd])->count(),
            'yesterday' => DataAwsMaritim::whereBetween('waktu', [
                $todayStart->copy()->subDay(),
                $todayEnd->copy()->subDay(),
            ])->count(),
            '7days' => DataAwsMaritim::where('waktu', '>=', $nowUtc->copy()->subDays(7))->count(),
            'month' => DataAwsMaritim::whereBetween('waktu', [
                $nowUtc->copy()->startOfMonth(),
                $nowUtc->copy()->endOfMonth(),
            ])->count(),
        ];

        $deviceStatuses = $this->maritimService->getDeviceStatuses();
        $latestRecord = DataAwsMaritim::when($device !== 'all' && $device !== '', fn ($q) => $q->where('idaws', $device))
            ->orderByDesc('waktu')
            ->first();

        $chartSince = match ($chartRange) {
            '1h' => $nowUtc->copy()->subHour(),
            '6h' => $nowUtc->copy()->subHours(6),
            '7d' => $nowUtc->copy()->subDays(7),
            default => $nowUtc->copy()->subHours(24),
        };

        $rawChartRows = DataAwsMaritim::where('waktu', '>=', $chartSince)
            ->when($device !== 'all' && $device !== '', fn ($q) => $q->where('idaws', $device))
            ->orderBy('waktu')
            ->get();

        if ($rawChartRows->isEmpty()) {
            $rawChartRows = DataAwsMaritim::orderByDesc('waktu')->limit(72)->get()->reverse()->values();
        }

        $step = max(1, (int) ceil($rawChartRows->count() / 90));
        $chartPayload = $rawChartRows->nth($step)->map(fn (DataAwsMaritim $r) => [
            'label' => $r->waktu?->copy()->timezone('UTC')->format($chartRange === '7d' ? 'd/m H:i' : 'H:i'),
            'full_ts' => $r->waktu?->copy()->timezone('UTC')->format('Y-m-d H:i') . ' UTC',
            'ws_ms' => $r->wind_speed_ms,
            'ws_kt' => $r->wind_speed_kt,
            'temp' => $r->temp,
            'watertemp' => $r->watertemp,
            'pressure' => $r->pressure,
            'waterlevel' => $r->waterlevel,
            'solrad' => $r->solrad,
            'netrad' => $r->netrad,
        ])->values()->all();

        return view('aws-maritim.index', [
            'records' => $records,
            'counts' => $counts,
            'deviceStatuses' => $deviceStatuses,
            'latestRecord' => $latestRecord,
            'chartPayload' => $chartPayload,
            'station' => $this->maritimService->stationMeta(),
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
        $maritim = new DataAwsMaritim([
            'idaws' => AwsMaritimService::DEFAULT_STATION_ID,
            'waktu' => $request->filled('waktu')
                ? $request->string('waktu')->toString()
                : now('UTC')->format('Y-m-d H:i:00'),
        ]);

        return view('aws-maritim.create', [
            'maritim' => $maritim,
            'station' => $this->maritimService->stationMeta(),
        ]);
    }

    public function store(StoreUpdateAwsMaritimRequest $request): RedirectResponse
    {
        $prepared = $this->maritimService->preparePayload($request->validated());
        DataAwsMaritim::create($prepared);

        return redirect()
            ->route('app.weather.aws-maritim')
            ->with('success', 'Data pengamatan AWS Maritim berhasil disimpan.');
    }

    public function edit(DataAwsMaritim $awsMaritim): View
    {
        return view('aws-maritim.edit', [
            'maritim' => $awsMaritim,
            'station' => $this->maritimService->stationMeta(),
        ]);
    }

    public function update(StoreUpdateAwsMaritimRequest $request, DataAwsMaritim $awsMaritim): RedirectResponse
    {
        $prepared = $this->maritimService->preparePayload($request->validated());
        $awsMaritim->update($prepared);

        return redirect()
            ->route('app.weather.aws-maritim')
            ->with('success', 'Data pengamatan AWS Maritim berhasil diperbarui.');
    }

    public function destroy(DataAwsMaritim $awsMaritim): RedirectResponse
    {
        $awsMaritim->delete();

        return redirect()
            ->route('app.weather.aws-maritim')
            ->with('success', 'Rekaman AWS Maritim berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if (count($ids) > 0) {
            DataAwsMaritim::whereIn('id', $ids)->delete();
        }

        return redirect()
            ->route('app.weather.aws-maritim')
            ->with('success', count($ids) . ' rekaman AWS Maritim berhasil dihapus.');
    }

    public function pullServer(): JsonResponse
    {
        try {
            $res = $this->maritimService->pullFromServer();

            return response()->json([
                'message' => "Berhasil menarik {$res['saved']} rekaman terbaru dari Server AWS Maritim.",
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
            $res = $this->maritimService->importCsvFile($request->file('csv_file'));

            return redirect()
                ->route('app.weather.aws-maritim')
                ->with('success', "Impor CSV AWS Maritim selesai: {$res['imported']} masuk, {$res['skipped']} dilewati.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.weather.aws-maritim')
                ->with('error', $e->getMessage());
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = DataAwsMaritim::query()->orderByDesc('waktu');

        if ($request->filled('start_date')) {
            $query->where('waktu', '>=', $request->string('start_date')->toString() . ' 00:00:00');
        }
        if ($request->filled('end_date')) {
            $query->where('waktu', '<=', $request->string('end_date')->toString() . ' 23:59:59');
        }

        $filename = 'data_aws_maritim_96001_' . now('UTC')->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'waktu_utc',
                'idaws',
                'winddir',
                'windspeed',
                'windspeed_kt',
                'beaufort',
                'temp',
                'dew_point_c',
                'rh',
                'pressure',
                'rain',
                'watertemp',
                'waterlevel',
                'solrad',
                'netrad',
                'ta_min',
                'ta_max',
                'pancilevel',
                'pancitemp',
                'qc_status',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->waktu?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->idaws,
                        $r->winddir,
                        $r->windspeed,
                        $r->wind_speed_kt,
                        $r->beaufort_scale ? 'Bft ' . $r->beaufort_scale['force'] : null,
                        $r->temp,
                        $r->dew_point_c,
                        $r->rh,
                        $r->pressure,
                        $r->rain,
                        $r->watertemp,
                        $r->waterlevel,
                        $r->solrad,
                        $r->netrad,
                        $r->ta_min,
                        $r->ta_max,
                        $r->pancilevel,
                        $r->pancitemp,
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
            $q->where('winddir', '<', 0)
                ->orWhere('winddir', '>', 360)
                ->orWhere('windspeed', '<', 0)
                ->orWhere('windspeed', '>', 50)
                ->orWhere('temp', '<', 10)
                ->orWhere('temp', '>', 45)
                ->orWhere('rh', '<', 0)
                ->orWhere('rh', '>', 100)
                ->orWhere('pressure', '<', 985)
                ->orWhere('pressure', '>', 1030)
                ->orWhere('rain', '<', 0)
                ->orWhere('solrad', '<', 0)
                ->orWhere('solrad', '>', 1500)
                ->orWhere('watertemp', '<', 22)
                ->orWhere('watertemp', '>', 35)
                ->orWhereRaw('(ta_min IS NOT NULL AND ta_max IS NOT NULL AND ta_min > ta_max)');
        });
    }

    private function applyPassScope(Builder $query): void
    {
        $query->whereNot(function (Builder $q) {
            $this->applyAnomalyScope($q);
        });
    }
}
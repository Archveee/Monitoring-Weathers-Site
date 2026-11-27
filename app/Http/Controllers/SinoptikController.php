<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sinoptik\StoreUpdateSinoptikRequest;
use App\Models\DataSinoptik;
use App\Services\Sinoptik\SinoptikService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SinoptikController extends Controller
{
    public function __construct(
        private readonly SinoptikService $service
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'all');
        $hourType = (string) $request->query('hour_type', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $search = trim((string) $request->query('q', ''));
        $perPage = in_array((int) $request->query('per_page', 24), [12, 24, 48, 72], true)
            ? (int) $request->query('per_page', 24)
            : 24;

        $nowUtc = CarbonImmutable::now('UTC');
        $todayStr = $nowUtc->toDateString();
        $yesterdayStr = $nowUtc->subDay()->toDateString();

        $query = DataSinoptik::query();

        // Filter tab rentang waktu UTC
        match ($tab) {
            'today' => $query->whereDate('data_timestamp', $todayStr),
            'yesterday' => $query->whereDate('data_timestamp', $yesterdayStr),
            '7days' => $query->where('data_timestamp', '>=', $nowUtc->subDays(7)->startOfDay()->format('Y-m-d H:i:s')),
            '30days' => $query->where('data_timestamp', '>=', $nowUtc->subDays(30)->startOfDay()->format('Y-m-d H:i:s')),
            'month' => $query->whereYear('data_timestamp', $nowUtc->year)->whereMonth('data_timestamp', $nowUtc->month),
            default => null,
        };

        if ($startDate && $endDate) {
            $query->whereBetween('data_timestamp', [
                CarbonImmutable::parse($startDate, 'UTC')->startOfDay()->format('Y-m-d H:i:s'),
                CarbonImmutable::parse($endDate, 'UTC')->endOfDay()->format('Y-m-d H:i:s'),
            ]);
        } elseif ($startDate) {
            $query->where('data_timestamp', '>=', CarbonImmutable::parse($startDate, 'UTC')->startOfDay()->format('Y-m-d H:i:s'));
        } elseif ($endDate) {
            $query->where('data_timestamp', '<=', CarbonImmutable::parse($endDate, 'UTC')->endOfDay()->format('Y-m-d H:i:s'));
        }

        if ($hourType === 'main') {
            $query->mainSynopHours();
        } elseif ($hourType === 'intermediate') {
            $query->intermediateHours();
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('data_timestamp', 'like', "%{$search}%")
                    ->orWhere('encoded_synop', 'like', "%{$search}%")
                    ->orWhere('land_note', 'like', "%{$search}%");
            });
        }

        $records = $query->orderByDesc('data_timestamp')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all' => DataSinoptik::count(),
            'today' => DataSinoptik::whereDate('data_timestamp', $todayStr)->count(),
            'yesterday' => DataSinoptik::whereDate('data_timestamp', $yesterdayStr)->count(),
            '7days' => DataSinoptik::where('data_timestamp', '>=', $nowUtc->subDays(7)->startOfDay()->format('Y-m-d H:i:s'))->count(),
            '30days' => DataSinoptik::where('data_timestamp', '>=', $nowUtc->subDays(30)->startOfDay()->format('Y-m-d H:i:s'))->count(),
            'month' => DataSinoptik::whereYear('data_timestamp', $nowUtc->year)->whereMonth('data_timestamp', $nowUtc->month)->count(),
        ];

        $todayMainCount = DataSinoptik::whereDate('data_timestamp', $todayStr)->mainSynopHours()->count();
        $latestRecord = DataSinoptik::orderByDesc('data_timestamp')->first();
        $observers = $this->service->getObserversList();
        $station = $this->service->getStationConfig();

        return view('sinoptik.index', [
            'records' => $records,
            'counts' => $counts,
            'todayMainCount' => $todayMainCount,
            'latestRecord' => $latestRecord,
            'observers' => $observers,
            'station' => $station,
            'nearestHourUtc' => $this->service->getNearestSentHour($nowUtc)->format('Y-m-d H:00'),
            'filters' => [
                'tab' => $tab,
                'hour_type' => $hourType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'q' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $defaultUtc = $request->filled('timestamp')
            ? CarbonImmutable::parse((string) $request->query('timestamp'), 'UTC')->startOfHour()
            : $this->service->getNearestSentHour();

        $prefill = $this->service->prefillFromSensors($defaultUtc);
        $activeObserverId = $this->service->getActiveObserverIdForTimestamp($defaultUtc);

        $sinoptik = new DataSinoptik(array_merge([
            'data_timestamp' => $defaultUtc,
            'observer_id' => $activeObserverId,
            'wind_indicator_iw' => 4,
            'weather_indicator_ix' => 1,
            'rainfall_indicator_ir' => 3,
        ], array_filter($prefill, fn ($v, $k) => $k !== 'source' && $v !== null, ARRAY_FILTER_USE_BOTH)));

        return view('sinoptik.create', [
            'sinoptik' => $sinoptik,
            'observers' => $this->service->getObserversList(),
            'station' => $this->service->getStationConfig(),
            'sensorSource' => $prefill['source'] ?? null,
        ]);
    }

    public function store(StoreUpdateSinoptikRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (empty($validated['encoded_synop'])) {
            $validated['encoded_synop'] = $this->service->encodeSynop($validated);
        } else {
            $validated['encoded_synop'] = $this->service->sanitizeEncodedSynop($validated['encoded_synop']);
        }

        $record = DataSinoptik::create($validated);
        $this->service->syncMonitoringSinoptik($record->data_timestamp);

        if ($request->boolean('also_generate_gts')) {
            $this->service->generateOrUpdateGts($record);
        }

        return redirect()
            ->route('app.weather.sinoptik')
            ->with('success', 'Data pengamatan sinoptik jam ' . $record->data_timestamp->copy()->timezone('UTC')->format('d M Y H:i') . ' UTC berhasil disimpan.');
    }

    public function edit(DataSinoptik $sinoptik): View
    {
        return view('sinoptik.edit', [
            'sinoptik' => $sinoptik,
            'observers' => $this->service->getObserversList(),
            'station' => $this->service->getStationConfig(),
            'sensorSource' => null,
        ]);
    }

    public function update(StoreUpdateSinoptikRequest $request, DataSinoptik $sinoptik): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['data_timestamp']); // Jam pengamatan dikunci saat edit

        $mergedForEncode = array_merge($sinoptik->toArray(), $validated);
        if (empty($validated['encoded_synop'])) {
            $validated['encoded_synop'] = $this->service->encodeSynop($mergedForEncode);
        } else {
            $validated['encoded_synop'] = $this->service->sanitizeEncodedSynop($validated['encoded_synop']);
        }

        $sinoptik->update($validated);
        $this->service->syncMonitoringSinoptik($sinoptik->data_timestamp);

        if ($request->boolean('also_generate_gts')) {
            $this->service->generateOrUpdateGts($sinoptik);
        }

        return redirect()
            ->route('app.weather.sinoptik')
            ->with('success', 'Perubahan data sinoptik jam ' . $sinoptik->data_timestamp->copy()->timezone('UTC')->format('d M Y H:i') . ' UTC berhasil diperbarui.');
    }

    public function destroy(DataSinoptik $sinoptik): RedirectResponse
    {
        $label = $sinoptik->data_timestamp?->copy()->timezone('UTC')->format('d M Y H:i') . ' UTC';
        $sinoptik->delete();

        return redirect()
            ->route('app.weather.sinoptik')
            ->with('success', "Data sinoptik {$label} telah dihapus.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (empty($ids)) {
            return back()->with('error', 'Pilih minimal satu baris data untuk dihapus.');
        }

        $deleted = DataSinoptik::whereIn('id', $ids)->delete();

        return redirect()
            ->route('app.weather.sinoptik')
            ->with('success', "{$deleted} data sinoptik berhasil dihapus.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = DataSinoptik::query()->orderByDesc('data_timestamp');

        if ($startDate && $endDate) {
            $query->whereBetween('data_timestamp', [
                CarbonImmutable::parse($startDate, 'UTC')->startOfDay()->format('Y-m-d H:i:s'),
                CarbonImmutable::parse($endDate, 'UTC')->endOfDay()->format('Y-m-d H:i:s'),
            ]);
        } else {
            $query->limit(500);
        }

        $filename = 'data-sinoptik-96001-' . now('UTC')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Timestamp_UTC', 'dd_deg', 'ff_kt', 'VV', 'ix', 'ww', 'W1', 'W2',
                'TT_C', 'Tw_C', 'Td_C', 'RH_pct', 'TX_C', 'TN_C',
                'QFE_mb', 'QFF_mb', 'Tend3h_mb', 'iR', 'Rain_Last_mm', 'Rain_6h_mm', 'Rain_24h_mm',
                'N_oktas', 'CL', 'CM', 'CH', 'EEE_mm', 'SSS_h', 'Sandi_SYNOP',
            ]);

            $query->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->data_timestamp?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->wind_dir_deg_dd,
                        $r->wind_speed_ff,
                        $r->visibility_vv,
                        $r->weather_indicator_ix,
                        $r->present_weather_ww,
                        $r->past_weather_w1,
                        $r->past_weather_w2,
                        $r->temp_drybulb_c_tttttt,
                        $r->temp_wetbulb_c,
                        $r->temp_dewpoint_c_tdtdtd,
                        $r->relative_humidity_pc,
                        $r->temp_max_c_txtxtx,
                        $r->temp_min_c_tntntn,
                        $r->pressure_qfe_mb_derived,
                        $r->pressure_qff_mb_derived,
                        $r->pressure_tend_3h_mb_ppp,
                        $r->rainfall_indicator_ir,
                        $r->rainfall_last_mm,
                        $r->rainfall_6h_rrr,
                        $r->rainfall_24h_rrrr,
                        $r->cloud_cover_oktas_m,
                        $r->cloud_low_type_cl,
                        $r->cloud_med_type_cm,
                        $r->cloud_high_type_ch,
                        $r->evaporation_24hours_mm_eee,
                        $r->sunshine_h_sss,
                        preg_replace('/\s+/', ' ', (string) $r->encoded_synop),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function fetchExcel(Request $request): JsonResponse
    {
        $request->validate(['timestamp' => ['required', 'regex:/^\d{10}$/']]);

        try {
            $record = $this->service->fetchFromExcelServer(
                (string) $request->input('timestamp'),
                (string) auth()->id()
            );

            return response()->json([
                'message' => 'Data sinoptik jam ' . $record->data_timestamp->copy()->timezone('UTC')->format('d M Y H:i') . ' UTC berhasil disinkronkan dari Excel.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function pushAwsToExcel(Request $request): JsonResponse
    {
        $request->validate(['timestamp' => ['required', 'regex:/^\d{10}$/']]);

        try {
            $this->service->sendAwsToExcelServer(
                (string) $request->input('timestamp'),
                (string) auth()->id()
            );

            return response()->json([
                'message' => 'Data sensor AWS berhasil dikirim ke workbook Excel Sinoptik.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function restartExcel(): JsonResponse
    {
        try {
            $this->service->restartExcelServer();

            return response()->json([
                'message' => 'Perintah restart Excel server berhasil dikirim.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function sendBmkgsatu(DataSinoptik $sinoptik): JsonResponse
    {
        try {
            $this->service->sendToBmkgsatu($sinoptik, true);

            return response()->json([
                'message' => 'Data sinoptik ' . $sinoptik->data_timestamp->copy()->timezone('UTC')->format('d M Y H:i') . ' UTC berhasil dikirim ke BMKGSatu.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function generateGts(DataSinoptik $sinoptik): JsonResponse
    {
        try {
            $gts = $this->service->generateOrUpdateGts($sinoptik);

            return response()->json([
                'message' => 'Sandi GTS SYNOP berhasil diperbarui di antrean GTS Messages.',
                'sandi_gts' => $gts->sandi_gts,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
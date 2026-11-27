<?php

namespace App\Http\Controllers;

use App\Models\DataSinoptik;
use App\Models\GtsMessage;
use App\Models\GtsMonitoring;
use App\Models\MonitoringSinoptik;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    private const SYNOP_HOURS = [0, 3, 6, 9, 12, 15, 18, 21];
    private const TAF_HOURS = [0, 6, 12, 18];

    /**
     * Halaman Monitoring GTS
     */
    public function gts(Request $request)
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $selectedDate = $this->parseDate($request->query('date'), $nowUtc);
        $selectedMonth = $request->string('month')->trim()->toString() ?: $selectedDate->format('Y-m');

        $matrix = $this->buildGtsMatrixForDate($selectedDate, $nowUtc);

        // Ringkasan status hari terpilih
        $summary = ['sent' => 0, 'failed' => 0, 'missing' => 0, 'pending' => 0];
        foreach ($matrix['rows'] as $row) {
            foreach ($row['slots'] as $slot) {
                if (isset($summary[$slot['status']])) {
                    $summary[$slot['status']]++;
                }
            }
        }

        // Rekap bulanan dari tabel gts_monitoring
        [$year, $month] = $this->parseMonth($selectedMonth, $nowUtc);
        $history = GtsMonitoring::query()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderByDesc('date')
            ->get();

        return view('monitoring.gts.index', [
            'selectedDate' => $selectedDate->toDateString(),
            'selectedMonth' => sprintf('%04d-%02d', $year, $month),
            'matrix' => $matrix,
            'summary' => $summary,
            'history' => $history,
        ]);
    }

    /**
     * Sinkronisasi Monitoring GTS untuk tanggal tertentu
     */
    public function syncGts(Request $request): RedirectResponse
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $targetDate = $this->parseDate($request->input('date'), $nowUtc);
        $dateStr = $targetDate->toDateString();

        $start = $targetDate->startOfDay();
        $end = $start->addDay();

        $cutoffHour = match (true) {
            $targetDate->isSameDay($nowUtc) => $nowUtc->hour,
            $targetDate->lessThan($nowUtc->startOfDay()) => 23,
            default => -1,
        };

        $messages = GtsMessage::query()
            ->where('timestamp_data', '>=', $start->format('Y-m-d H:i:s'))
            ->where('timestamp_data', '<', $end->format('Y-m-d H:i:s'))
            ->get();

        $sentMap = ['SYNOP' => [], 'METAR' => [], 'TAF' => []];
        $lateMap = ['SYNOP' => [], 'METAR' => [], 'TAF' => []];

        foreach ($messages as $msg) {
            if (!$msg->timestamp_data || !$msg->is_sent) {
                continue;
            }
            $type = $this->normalizeGtsType($msg->type_message);
            if (!isset($sentMap[$type])) {
                continue;
            }

            $obsTime = $msg->timestamp_data->copy()->timezone('UTC');
            $hour = (int) $obsTime->hour;
            $sentMap[$type][$hour] = true;

            if ($msg->timestamp_sent_data) {
                $sentTime = $msg->timestamp_sent_data->copy()->timezone('UTC');
                if ($obsTime->diffInMinutes($sentTime, false) > 15) {
                    $lateMap[$type][$hour] = true;
                }
            }
        }

        $computeMissing = function (array $scheduled, array $sent) use ($cutoffHour): array {
            $missing = [];
            foreach ($scheduled as $h) {
                if ($h <= $cutoffHour && empty($sent[$h])) {
                    $missing[] = $h;
                }
            }
            return $missing;
        };

        GtsMonitoring::updateOrCreate(
            ['date' => $dateStr],
            [
                'sinoptik_missing_hours' => $computeMissing(self::SYNOP_HOURS, $sentMap['SYNOP']),
                'sinoptik_late_hours' => array_keys($lateMap['SYNOP']),
                'metar_missing_hours' => $computeMissing(range(0, 23), $sentMap['METAR']),
                'metar_late_hours' => array_keys($lateMap['METAR']),
                'taf_missing_hours' => $computeMissing(self::TAF_HOURS, $sentMap['TAF']),
                'taf_late_hours' => array_keys($lateMap['TAF']),
            ]
        );

        return redirect()
            ->route('app.mon.gts', ['date' => $dateStr, 'month' => $targetDate->format('Y-m')])
            ->with('success', "Monitoring GTS tanggal {$dateStr} berhasil disinkronkan.");
    }

    /**
     * Halaman Monitoring Sinoptik
     */
    public function sinoptik(Request $request)
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $selectedDate = $this->parseDate($request->query('date'), $nowUtc);
        $selectedMonth = $request->string('month')->trim()->toString() ?: $selectedDate->format('Y-m');

        $matrix = $this->buildSinoptikMatrixForDate($selectedDate, $nowUtc);

        [$year, $month] = $this->parseMonth($selectedMonth, $nowUtc);
        $history = MonitoringSinoptik::query()
            ->whereYear('periode', $year)
            ->whereMonth('periode', $month)
            ->orderByDesc('periode')
            ->get()
            ->map(function (MonitoringSinoptik $row) {
                $hourly = $row->hourly_data ?? [];
                $received = 0;
                $missingHours = [];

                for ($h = 0; $h < 24; $h++) {
                    $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
                    if (((int) ($hourly[$key] ?? $hourly[$h] ?? 0)) === 1) {
                        $received++;
                    } else {
                        $missingHours[] = $key;
                    }
                }

                return [
                    'periode' => $row->periode instanceof \DateTimeInterface
                        ? $row->periode->format('Y-m-d')
                        : (string) $row->periode,
                    'received' => $received,
                    'progress' => round(($received / 24) * 100, 1),
                    'missing_hours' => $missingHours,
                ];
            });

        return view('monitoring.sinoptik.index', [
            'selectedDate' => $selectedDate->toDateString(),
            'selectedMonth' => sprintf('%04d-%02d', $year, $month),
            'matrix' => $matrix,
            'history' => $history,
        ]);
    }

    /**
     * Sinkronisasi Monitoring Sinoptik untuk tanggal tertentu
     */
    public function syncSinoptik(Request $request): RedirectResponse
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $targetDate = $this->parseDate($request->input('date'), $nowUtc);
        $dateStr = $targetDate->toDateString();

        $presentHours = $this->fetchPresentSinoptikHours($targetDate);
        $existing = MonitoringSinoptik::whereDate('periode', $dateStr)->first()?->hourly_data ?? [];

        $hourlyData = [];
        for ($h = 0; $h < 24; $h++) {
            $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $alreadyPresent = ((int) ($existing[$key] ?? $existing[$h] ?? 0)) === 1;
            $hourlyData[$key] = ($alreadyPresent || in_array($h, $presentHours, true)) ? 1 : 0;
        }

        MonitoringSinoptik::updateOrCreate(
            ['periode' => $dateStr],
            ['hourly_data' => $hourlyData]
        );

        return redirect()
            ->route('app.mon.sinoptik', ['date' => $dateStr, 'month' => $targetDate->format('Y-m')])
            ->with('success', "Monitoring Sinoptik tanggal {$dateStr} berhasil disinkronkan.");
    }

    private function buildGtsMatrixForDate(CarbonImmutable $targetDate, CarbonImmutable $nowUtc): array
    {
        $dateStr = $targetDate->toDateString();
        $start = $targetDate->startOfDay();
        $end = $start->addDay();

        $cutoffHour = match (true) {
            $targetDate->isSameDay($nowUtc) => $nowUtc->hour,
            $targetDate->lessThan($nowUtc->startOfDay()) => 23,
            default => -1,
        };

        $monitoring = GtsMonitoring::whereDate('date', $dateStr)->first();

        $messages = GtsMessage::query()
            ->where('timestamp_data', '>=', $start->format('Y-m-d H:i:s'))
            ->where('timestamp_data', '<', $end->format('Y-m-d H:i:s'))
            ->orderByDesc('is_sent')
            ->orderByDesc('timestamp_sent_data')
            ->get();

        $groupedMessages = [];
        foreach ($messages as $msg) {
            if (!$msg->timestamp_data) {
                continue;
            }
            $type = $this->normalizeGtsType($msg->type_message);
            $hour = (int) $msg->timestamp_data->copy()->timezone('UTC')->hour;

            if (!isset($groupedMessages[$type][$hour])) {
                $groupedMessages[$type][$hour] = $msg;
            }
        }

        $definitions = [
            ['type' => 'SYNOP', 'scheduled' => self::SYNOP_HOURS, 'missing' => array_map('intval', $monitoring?->sinoptik_missing_hours ?? [])],
            ['type' => 'METAR', 'scheduled' => range(0, 23), 'missing' => array_map('intval', $monitoring?->metar_missing_hours ?? [])],
            ['type' => 'TAF', 'scheduled' => self::TAF_HOURS, 'missing' => array_map('intval', $monitoring?->taf_missing_hours ?? [])],
        ];

        $rows = [];
        foreach ($definitions as $def) {
            $type = $def['type'];
            $slots = [];

            for ($h = 0; $h < 24; $h++) {
                if (!in_array($h, $def['scheduled'], true)) {
                    $slots[] = ['hour' => $h, 'status' => 'unscheduled', 'display' => '—', 'message' => null];
                    continue;
                }

                $msg = $groupedMessages[$type][$h] ?? null;
                $formattedMsg = $msg ? [
                    'id' => $msg->id,
                    'type' => $type,
                    'timestamp_data' => $msg->timestamp_data?->copy()->timezone('UTC')->format('Y-m-d H:i') . ' UTC',
                    'timestamp_sent_data' => $msg->timestamp_sent_data
                        ? $msg->timestamp_sent_data->copy()->timezone('UTC')->format('Y-m-d H:i') . ' UTC'
                        : null,
                    'sandi_gts' => $msg->sandi_gts,
                ] : null;

                if ($msg && $msg->is_sent) {
                    $slots[] = ['hour' => $h, 'status' => 'sent', 'display' => '✓', 'message' => $formattedMsg];
                } elseif ($msg && !$msg->is_sent) {
                    $slots[] = ['hour' => $h, 'status' => 'failed', 'display' => '!', 'message' => $formattedMsg];
                } elseif ($monitoring && !in_array($h, $def['missing'], true) && $h <= $cutoffHour) {
                    $slots[] = ['hour' => $h, 'status' => 'sent', 'display' => '✓', 'message' => $formattedMsg];
                } elseif ($h <= $cutoffHour) {
                    $slots[] = ['hour' => $h, 'status' => 'missing', 'display' => '✗', 'message' => $formattedMsg];
                } else {
                    $slots[] = ['hour' => $h, 'status' => 'pending', 'display' => '•', 'message' => $formattedMsg];
                }
            }

            $rows[] = ['type' => $type, 'slots' => $slots];
        }

        return ['date' => $dateStr, 'rows' => $rows];
    }

    private function buildSinoptikMatrixForDate(CarbonImmutable $targetDate, CarbonImmutable $nowUtc): array
    {
        $dateStr = $targetDate->toDateString();
        $cutoffHour = match (true) {
            $targetDate->isSameDay($nowUtc) => $nowUtc->hour,
            $targetDate->lessThan($nowUtc->startOfDay()) => 23,
            default => -1,
        };

        $record = MonitoringSinoptik::whereDate('periode', $dateStr)->first();
        $hourlyData = $record?->hourly_data ?? [];

        if (empty($hourlyData)) {
            $presentHours = $this->fetchPresentSinoptikHours($targetDate);
            foreach (range(0, 23) as $h) {
                $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
                $hourlyData[$key] = in_array($h, $presentHours, true) ? 1 : 0;
            }
        }

        $slots = [];
        $received = 0;
        $missing = 0;
        $upcoming = 0;

        for ($h = 0; $h < 24; $h++) {
            $hourLabel = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $isPresent = ((int) ($hourlyData[$hourLabel] ?? $hourlyData[$h] ?? 0)) === 1;

            if ($isPresent) {
                $received++;
                $status = 'present';
            } elseif ($h <= $cutoffHour) {
                $missing++;
                $status = 'missing';
            } else {
                $upcoming++;
                $status = 'upcoming';
            }

            $slots[] = ['hour' => $hourLabel, 'status' => $status];
        }

        return [
            'periode' => $dateStr,
            'slots' => $slots,
            'received' => $received,
            'missing' => $missing,
            'upcoming' => $upcoming,
            'progress' => round(($received / 24) * 100, 1),
        ];
    }

    private function fetchPresentSinoptikHours(CarbonImmutable $targetDate): array
    {
        $start = $targetDate->startOfDay();
        $end = $start->addDay();

        return DataSinoptik::query()
            ->select(DB::raw('DISTINCT HOUR(data_timestamp) AS jam'))
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->pluck('jam')
            ->map(fn ($h) => (int) $h)
            ->all();
    }

    private function normalizeGtsType(?string $rawType): string
    {
        $upper = strtoupper(trim((string) $rawType));

        return match (true) {
            str_contains($upper, 'SYNOP'), str_contains($upper, 'SINOPTIK') => 'SYNOP',
            str_contains($upper, 'METAR'), str_contains($upper, 'SPECI') => 'METAR',
            str_contains($upper, 'TAF') => 'TAF',
            default => $upper !== '' ? $upper : 'SYNOP',
        };
    }

    private function parseDate(?string $input, CarbonImmutable $fallback): CarbonImmutable
    {
        if (!$input) {
            return $fallback;
        }
        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $input, 'UTC');
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function parseMonth(string $input, CarbonImmutable $fallback): array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $input, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        return [(int) $fallback->year, (int) $fallback->month];
    }
}
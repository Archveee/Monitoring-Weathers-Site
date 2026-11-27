<?php

namespace App\Services\Dashboard;

use App\Models\DataSinoptik;
use App\Models\GtsMessage;
use App\Models\GtsMonitoring;
use App\Models\MonitoringSinoptik;
use App\Models\ObserverDuty;
use App\Models\Peralatan;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardMonitoringService
{
    private const SYNOP_HOURS = [0, 3, 6, 9, 12, 15, 18, 21];
    private const TAF_HOURS = [0, 6, 12, 18];

    public function getObserverDutyState(): array
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();
        $isShift1 = $nowUtc->hour < 12;

        $observers = $this->resolveObserversList();
        $duty = ObserverDuty::whereDate('date', $today)->first();

        $obs1Id = $duty?->observer_1;
        $obs2Id = $duty?->observer_2;

        $obs1Name = $obs1Id !== null ? ($observers[(string) $obs1Id] ?? "Observer #{$obs1Id}") : null;
        $obs2Name = $obs2Id !== null ? ($observers[(string) $obs2Id] ?? "Observer #{$obs2Id}") : null;

        $needsInput = $isShift1 ? ($obs1Id === null) : ($obs2Id === null);

        return [
            'date' => $today,
            'period_label' => $isShift1
                ? 'Periode 1 (00:00 – 11:59 UTC)'
                : 'Periode 2 (12:00 – 23:59 UTC)',
            'observer_1_id' => $obs1Id,
            'observer_2_id' => $obs2Id,
            'observer_1_name' => $obs1Name,
            'observer_2_name' => $obs2Name,
            'needs_input' => $needsInput,
            'observers' => $observers,
        ];
    }

    public function storeCurrentObserver(int|string $observerId): ObserverDuty
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();

        $duty = ObserverDuty::firstOrCreate(
            ['date' => $today],
            ['observer_1' => null, 'observer_2' => null]
        );

        if ($nowUtc->hour < 12) {
            $duty->observer_1 = (int) $observerId;
        } else {
            $duty->observer_2 = (int) $observerId;
        }

        $duty->save();

        return $duty;
    }

    public function getGtsMatrixData(): array
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();
        $currentHour = $nowUtc->hour;

        $start = $nowUtc->startOfDay();
        $end = $start->addDay();

        $monitoring = GtsMonitoring::whereDate('date', $today)->first();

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
            [
                'type' => 'SYNOP',
                'scheduled' => self::SYNOP_HOURS,
                'missing' => array_map('intval', $monitoring?->sinoptik_missing_hours ?? []),
            ],
            [
                'type' => 'METAR',
                'scheduled' => range(0, 23),
                'missing' => array_map('intval', $monitoring?->metar_missing_hours ?? []),
            ],
            [
                'type' => 'TAF',
                'scheduled' => self::TAF_HOURS,
                'missing' => array_map('intval', $monitoring?->taf_missing_hours ?? []),
            ],
        ];

        $rows = [];
        foreach ($definitions as $def) {
            $type = $def['type'];
            $slots = [];

            for ($h = 0; $h < 24; $h++) {
                if (!in_array($h, $def['scheduled'], true)) {
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'unscheduled',
                        'display' => '—',
                        'message' => null,
                    ];
                    continue;
                }

                /** @var GtsMessage|null $msg */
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
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'sent',
                        'display' => '✓',
                        'message' => $formattedMsg,
                    ];
                } elseif ($msg && !$msg->is_sent) {
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'failed',
                        'display' => '!',
                        'message' => $formattedMsg,
                    ];
                } elseif ($monitoring && !in_array($h, $def['missing'], true) && $h <= $currentHour) {
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'sent',
                        'display' => '✓',
                        'message' => $formattedMsg,
                    ];
                } elseif ($h <= $currentHour) {
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'missing',
                        'display' => '✗',
                        'message' => $formattedMsg,
                    ];
                } else {
                    $slots[] = [
                        'hour' => $h,
                        'status' => 'pending',
                        'display' => '•',
                        'message' => $formattedMsg,
                    ];
                }
            }

            $rows[] = [
                'type' => $type,
                'slots' => $slots,
            ];
        }

        return [
            'date' => $today,
            'current_hour_utc' => $currentHour,
            'rows' => $rows,
        ];
    }

    public function syncGtsMatrix(): GtsMonitoring
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();
        $currentHour = $nowUtc->hour;

        $start = $nowUtc->startOfDay();
        $end = $start->addDay();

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

        $computeMissing = function (array $scheduled, array $sent) use ($currentHour): array {
            $missing = [];
            foreach ($scheduled as $h) {
                if ($h <= $currentHour && empty($sent[$h])) {
                    $missing[] = $h;
                }
            }
            return $missing;
        };

        return GtsMonitoring::updateOrCreate(
            ['date' => $today],
            [
                'sinoptik_missing_hours' => $computeMissing(self::SYNOP_HOURS, $sentMap['SYNOP']),
                'sinoptik_late_hours' => array_keys($lateMap['SYNOP']),
                'metar_missing_hours' => $computeMissing(range(0, 23), $sentMap['METAR']),
                'metar_late_hours' => array_keys($lateMap['METAR']),
                'taf_missing_hours' => $computeMissing(self::TAF_HOURS, $sentMap['TAF']),
                'taf_late_hours' => array_keys($lateMap['TAF']),
            ]
        );
    }

    public function getSinoptikMatrixData(): array
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();
        $currentHour = $nowUtc->hour;

        $record = MonitoringSinoptik::whereDate('periode', $today)->first();
        $hourlyData = $record?->hourly_data ?? [];

        if (empty($hourlyData)) {
            $presentHours = $this->fetchPresentSinoptikHours($nowUtc);
            foreach (range(0, 23) as $h) {
                $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
                $hourlyData[$key] = in_array($h, $presentHours, true) ? 1 : 0;
            }
        }

        $slots = [];
        $receivedCount = 0;

        for ($h = 0; $h < 24; $h++) {
            $hourLabel = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $val = $hourlyData[$hourLabel] ?? $hourlyData[$h] ?? 0;
            $isPresent = ((int) $val) === 1;

            if ($isPresent) {
                $receivedCount++;
                $status = 'present';
            } elseif ($h <= $currentHour) {
                $status = 'missing';
            } else {
                $status = 'upcoming';
            }

            $slots[] = [
                'hour' => $hourLabel,
                'status' => $status,
            ];
        }

        $progress = round(($receivedCount / 24) * 100, 1);

        $badgeTone = match (true) {
            $progress >= 90 => 'emerald',
            $progress >= 70 => 'sky',
            $progress >= 40 => 'amber',
            default => 'rose',
        };

        return [
            'periode' => $today,
            'slots' => $slots,
            'progress' => number_format($progress, 1),
            'badge_tone' => $badgeTone,
        ];
    }

    public function syncSinoptikMatrix(): MonitoringSinoptik
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $today = $nowUtc->toDateString();

        $presentHours = $this->fetchPresentSinoptikHours($nowUtc);
        $existing = MonitoringSinoptik::whereDate('periode', $today)->first()?->hourly_data ?? [];

        $hourlyData = [];
        for ($h = 0; $h < 24; $h++) {
            $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $alreadyPresent = ((int) ($existing[$key] ?? $existing[$h] ?? 0)) === 1;
            $hourlyData[$key] = ($alreadyPresent || in_array($h, $presentHours, true)) ? 1 : 0;
        }

        return MonitoringSinoptik::updateOrCreate(
            ['periode' => $today],
            ['hourly_data' => $hourlyData]
        );
    }

    public function getEquipmentMonitoringData(): array
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $fallbackSvg = 'data:image/svg+xml;utf8,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">'
            . '<rect width="64" height="64" rx="12" fill="#1e293b"/>'
            . '<path d="M20 42h24M24 34l6-8 5 6 5-9" stroke="#38bdf8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>'
        );

        return Peralatan::query()
            ->where(function ($query) {
                $query->where('monitoring_tidak', false)
                    ->orWhereNull('monitoring_tidak');
            })
            ->orderByRaw('CASE WHEN sort IS NULL THEN 1 ELSE 0 END, sort ASC')
            ->orderBy('nama_alat')
            ->get()
            ->map(function (Peralatan $item) use ($nowUtc, $fallbackSvg) {
                $lastUpdate = $item->last_update;

                if (!$lastUpdate) {
                    $tone = 'slate';
                    $statusLabel = 'Belum Ada Data';
                    $lastUpdateWib = 'Belum pernah update';
                    $relativeTime = '—';
                } else {
                    $diffMinutes = $lastUpdate->copy()->timezone('UTC')->diffInMinutes($nowUtc, false);

                    if ($diffMinutes <= 15) {
                        $tone = 'emerald';
                        $statusLabel = 'Online';
                    } elseif ($diffMinutes <= 60) {
                        $tone = 'amber';
                        $statusLabel = 'Warning (Delay)';
                    } else {
                        $tone = 'rose';
                        $statusLabel = 'Offline (Critical)';
                    }

                    $lastUpdateWib = $lastUpdate->copy()->timezone('Asia/Jakarta')->format('d M H:i') . ' WIB';
                    $relativeTime = $lastUpdate->locale('id')->diffForHumans();
                }

                $merkTipe = trim(collect([$item->merk, $item->tipe])->filter()->implode(' · '));

                return [
                    'id' => $item->id,
                    'nama_alat' => $item->nama_alat,
                    'merk_tipe' => $merkTipe !== '' ? $merkTipe : null,
                    'tone' => $tone,
                    'status_label' => $statusLabel,
                    'last_update_wib' => $lastUpdateWib,
                    'relative_time' => $relativeTime,
                    'image_url' => $item->image ? asset('storage/' . ltrim($item->image, '/')) : $fallbackSvg,
                    'fallback_url' => $fallbackSvg,
                ];
            })
            ->values()
            ->all();
    }

    private function fetchPresentSinoptikHours(CarbonImmutable $nowUtc): array
    {
        $start = $nowUtc->startOfDay();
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

    private function resolveObserversList(): array
    {
        $setting = Setting::query()
            ->whereIn('setting_name', ['observers', 'observer_list', 'daftar_observer', 'observer'])
            ->first();

        if (!$setting || empty($setting->setting_value)) {
            return [];
        }

        $decoded = json_decode($setting->setting_value, true);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            if (is_array($value)) {
                $id = $value['id'] ?? $key;
                $name = $value['name'] ?? $value['nama'] ?? null;
                if ($name !== null) {
                    $result[(string) $id] = (string) $name;
                }
            } elseif (is_string($value) && trim($value) !== '') {
                $id = is_int($key) ? ($key + 1) : $key;
                $result[(string) $id] = trim($value);
            }
        }

        return $result;
    }
}
<?php

namespace App\Services\Sinoptik;

use App\Models\DataAws;
use App\Models\DataAwos;
use App\Models\DataSinoptik;
use App\Models\GtsMessage;
use App\Models\MonitoringSinoptik;
use App\Models\ObserverDuty;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SinoptikService
{
    public const MAIN_HOURS = [0, 3, 6, 9, 12, 15, 18, 21];
    public const DEFAULT_ELEVATION_M = 126.0;
    public const DEFAULT_WMO_ID = '96001';
    public const DEFAULT_ICAO_ID = 'WITT';

    public function getSetting(string $name, mixed $default = null): mixed
    {
        $record = Setting::where('setting_name', $name)->first();
        if (!$record || $record->setting_value === null || $record->setting_value === '') {
            return $default;
        }

        return $record->setting_value;
    }

    public function getStationConfig(): array
    {
        return [
            'wmo_id' => (string) $this->getSetting('station_wmo_id', self::DEFAULT_WMO_ID),
            'icao_id' => (string) $this->getSetting('station_icao_id', self::DEFAULT_ICAO_ID),
            'elevation' => (float) $this->getSetting('station_elevation', self::DEFAULT_ELEVATION_M),
            'utc_diff' => (int) $this->getSetting('station_utc_diff', 7),
            'bmkgsoft_id' => (string) ($this->getSetting('station_bmkgsoft_id') ?: $this->getSetting('bmkgsoft_id', '')),
        ];
    }

    public function getNearestSentHour(?CarbonInterface $now = null): CarbonImmutable
    {
        $utc = $now
            ? CarbonImmutable::instance($now)->timezone('UTC')
            : CarbonImmutable::now('UTC');

        return $utc->minute >= 51
            ? $utc->addHour()->startOfHour()
            : $utc->startOfHour();
    }

    public function getActiveObserverIdForTimestamp(CarbonInterface $timestampUtc): ?int
    {
        $utc = CarbonImmutable::instance($timestampUtc)->timezone('UTC');
        $duty = ObserverDuty::whereDate('date', $utc->toDateString())->first();

        if (!$duty) {
            return null;
        }

        return $utc->hour < 12 ? $duty->observer_1 : $duty->observer_2;
    }

    public function getObserversList(): array
    {
        $raw = $this->getSetting('bmkgsatu_observer_list')
            ?? $this->getSetting('observers')
            ?? $this->getSetting('observer_list');

        if (!$raw) {
            return [];
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $list = [];
        foreach ($decoded as $key => $item) {
            if (is_array($item)) {
                $id = $item['observer_id'] ?? $item['id'] ?? $key;
                $name = $item['observer_name'] ?? $item['name'] ?? $item['nama'] ?? null;
                if ($name !== null && trim((string) $name) !== '') {
                    $list[(int) $id] = trim((string) $name);
                }
            } elseif (is_string($item) && trim($item) !== '') {
                $id = is_int($key) ? ($key + 1) : (int) $key;
                $list[$id] = trim($item);
            }
        }

        return $list;
    }

    /**
     * Menghitung Titik Embun (Td) dan Kelembapan Relatif (RH) dari Suhu Bola Kering (TT) & Bola Basah (Tw).
     */
    public function calculateDewPointAndRh(float $tt, float $tw): array
    {
        if (!is_finite($tt) || !is_finite($tw) || $tt <= -237.3 || $tw <= -237.3) {
            return ['td' => null, 'rh' => null];
        }

        $esDry = 6.11 * pow(10, (7.5 * $tt) / (237.3 + $tt));
        $esWet = 6.11 * pow(10, (7.5 * $tw) / (237.3 + $tw));

        if ($esDry <= 0.0) {
            return ['td' => null, 'rh' => null];
        }

        $actualVapor = max(0.05, $esWet - (0.7947 * ($tt - $tw)));
        $rh = (int) max(0, min(100, round(($actualVapor / $esDry) * 100)));

        $ratio = log10($actualVapor / 6.11);
        $denom = 7.5 - $ratio;
        $td = abs($denom) > 1e-6 ? round((237.3 * $ratio) / $denom, 1) : round($tw, 1);

        return [
            'td' => $td,
            'rh' => $rh,
        ];
    }

    /**
     * Menghitung Suhu Bola Basah (Tw) dengan batas iterasi aman (maks 1000 langkah).
     */
    public function calculateWetBulb(float $tt, float $rh, float $td): ?float
    {
        if (!is_finite($tt) || !is_finite($rh) || !is_finite($td) || $rh < 0 || $rh > 100 || $tt <= -237.3) {
            return null;
        }

        $esDry = 6.11 * pow(10, (7.5 * $tt) / (237.3 + $tt));
        if ($esDry <= 0.0) {
            return null;
        }

        $tw = min($td, $tt);
        $maxSteps = 1000;

        for ($i = 0; $i < $maxSteps; $i++) {
            if ($tw <= -237.3) {
                $tw += 0.1;
                continue;
            }

            $esWet = 6.11 * pow(10, (7.5 * $tw) / (237.3 + $tw));
            $computedRh = (($esWet - (0.7947 * ($tt - $tw))) / $esDry) * 100;

            if (!is_finite($computedRh) || $computedRh >= $rh || $tw >= $tt) {
                break;
            }

            $tw += 0.1;
        }

        return round(min($tw, $tt), 1);
    }

    /**
     * Reduksi tekanan QFE ke permukaan laut (QFF) berdasarkan elevasi stasiun (default 126.0 m).
     */
    public function calculateQff(float $qfeMb, float $tempAirC, ?float $elevationM = null): ?float
    {
        if (!is_finite($qfeMb) || !is_finite($tempAirC) || $qfeMb <= 0 || $tempAirC <= -273.15) {
            return null;
        }

        $h = $elevationM ?? (float) $this->getSetting('station_elevation', self::DEFAULT_ELEVATION_M);
        $factor = 1 + ((0.0065 * $h) / ($tempAirC + 273.15));

        return round($qfeMb * pow($factor, 5.257), 1);
    }

    public function calculatePressureTendency3h(CarbonInterface $timestampUtc, float $currentQfe): ?float
    {
        $target = CarbonImmutable::instance($timestampUtc)->timezone('UTC')->subHours(3);
        $prev = DataSinoptik::where('data_timestamp', $target->format('Y-m-d H:00:00'))->first();

        if (!$prev || $prev->pressure_qfe_mb_derived === null) {
            return null;
        }

        return round($currentQfe - (float) $prev->pressure_qfe_mb_derived, 1);
    }

    /**
     * Mengambil pembacaan sensor AWS / AWOS terdekat untuk membantu pengisian form pengamatan baru.
     */
    public function prefillFromSensors(CarbonInterface $timestampUtc): array
    {
        $utc = CarbonImmutable::instance($timestampUtc)->timezone('UTC');
        $windowStart = $utc->subMinutes(20)->format('Y-m-d H:i:s');
        $windowEnd = $utc->addMinutes(10)->format('Y-m-d H:i:s');

        $aws = DataAws::query()
            ->whereBetween('data_timestamp', [$windowStart, $windowEnd])
            ->orderByDesc('data_timestamp')
            ->first();

        if ($aws) {
            $tt = $aws->temp_drybulb_c_tttttt;
            $td = $aws->temp_dewpoint_c_tdtdtd;
            $rh = $aws->relative_humidity_pc;
            $tw = $aws->temp_wetbulb_c;

            if ($tw === null && $tt !== null && $rh !== null && $td !== null) {
                $tw = $this->calculateWetBulb((float) $tt, (float) $rh, (float) $td);
            }

            $qfe = $aws->pressure_qfe_mb_derived;
            $qff = $aws->pressure_qff_mb_derived ?? ($qfe !== null && $tt !== null ? $this->calculateQff((float) $qfe, (float) $tt) : null);

            // Perbaikan bug penamaan kolom TX/TN pada tabel data_aws lama
            $tx = Schema::hasColumn('data_aws', 'temp_max_c_txtxtx') ? $aws->temp_max_c_txtxtx : null;
            $tn = Schema::hasColumn('data_aws', 'temp_min_c_tntntn') ? $aws->temp_min_c_tntntn : null;

            $rain3h = null;
            if ($utc->hour % 3 === 0) {
                $sum = DataAws::query()
                    ->where('data_timestamp', '>', $utc->subHours(3)->format('Y-m-d H:i:s'))
                    ->where('data_timestamp', '<=', $utc->format('Y-m-d H:i:s'))
                    ->sum('rainfall_last_mm');
                $rain3h = round((float) $sum, 1);
            }

            return [
                'source' => 'AWS (' . $aws->data_timestamp?->copy()->timezone('UTC')->format('H:i') . ' UTC)',
                'wind_dir_deg_dd' => $aws->wind_dir_deg_dd,
                'wind_speed_ff' => $aws->wind_speed_ff !== null ? round((float) $aws->wind_speed_ff * 1.94384, 1) : null,
                'pressure_qfe_mb_derived' => $qfe !== null ? round((float) $qfe, 1) : null,
                'pressure_qff_mb_derived' => $qff !== null ? round((float) $qff, 1) : null,
                'temp_drybulb_c_tttttt' => $tt !== null ? round((float) $tt, 1) : null,
                'temp_wetbulb_c' => $tw,
                'temp_dewpoint_c_tdtdtd' => $td !== null ? round((float) $td, 1) : null,
                'relative_humidity_pc' => $rh !== null ? (int) round((float) $rh) : null,
                'temp_max_c_txtxtx' => $tx !== null ? round((float) $tx, 1) : null,
                'temp_min_c_tntntn' => $tn !== null ? round((float) $tn, 1) : null,
                'rainfall_last_mm' => $rain3h,
            ];
        }

        $awos = DataAwos::query()
            ->whereBetween('data_timestamp', [$windowStart, $windowEnd])
            ->orderByDesc('data_timestamp')
            ->first();

        if ($awos) {
            $tt = $awos->at_5m_c;
            $td = $awos->dp_5m_c;
            $rh = $awos->rh_5m;
            $tw = ($tt !== null && $rh !== null && $td !== null)
                ? $this->calculateWetBulb((float) $tt, (float) $rh, (float) $td)
                : null;
            $qfe = $awos->qfe_1m_mb;
            $qff = ($qfe !== null && $tt !== null) ? $this->calculateQff((float) $qfe, (float) $tt) : null;

            return [
                'source' => 'AWOS (' . $awos->data_timestamp?->copy()->timezone('UTC')->format('H:i') . ' UTC)',
                'wind_dir_deg_dd' => $awos->wind_dir_10m ?? $awos->wind_dir_2m,
                'wind_speed_ff' => $awos->wind_spd_10m_kt !== null ? round((float) $awos->wind_spd_10m_kt, 1) : null,
                'pressure_qfe_mb_derived' => $qfe !== null ? round((float) $qfe, 1) : null,
                'pressure_qff_mb_derived' => $qff,
                'temp_drybulb_c_tttttt' => $tt !== null ? round((float) $tt, 1) : null,
                'temp_wetbulb_c' => $tw,
                'temp_dewpoint_c_tdtdtd' => $td !== null ? round((float) $td, 1) : null,
                'relative_humidity_pc' => $rh !== null ? (int) round((float) $rh) : null,
                'rainfall_last_mm' => $awos->pp_1h_mm !== null ? round((float) $awos->pp_1h_mm, 1) : null,
            ];
        }

        return ['source' => null];
    }

    /**
     * Generator Sandi WMO FM-12 SYNOP (AAXX) lengkap dari atribut pengamatan.
     */
    public function encodeSynop(array $data): string
    {
        $station = $this->getStationConfig();
        $wmoId = str_pad(preg_replace('/\D/', '', $station['wmo_id']) ?: self::DEFAULT_WMO_ID, 5, '0', STR_PAD_LEFT);

        $dt = !empty($data['data_timestamp'])
            ? CarbonImmutable::parse((string) $data['data_timestamp'], 'UTC')
            : CarbonImmutable::now('UTC');

        $yy = $dt->format('d');
        $gg = $dt->format('H');
        $iw = (string) ($data['wind_indicator_iw'] ?? 4);

        // Section 0
        $sec0 = ["AAXX {$yy}{$gg}{$iw}", $wmoId];

        // Section 1: iR ix h VV
        $ir = (string) ($data['rainfall_indicator_ir'] ?? $this->inferRainfallIndicator($data));
        $ix = (string) ($data['weather_indicator_ix'] ?? (isset($data['present_weather_ww']) && $data['present_weather_ww'] !== '' ? '1' : '2'));
        $hCode = $this->encodeCloudBaseCode($data['cloud_low_base_1'] ?? $data['cloud_layer_1_height_m_hshs'] ?? null);
        $vvCode = isset($data['visibility_vv']) && $data['visibility_vv'] !== ''
            ? str_pad((string) max(0, min(99, (int) $data['visibility_vv'])), 2, '0', STR_PAD_LEFT)
            : '//';

        // N dd ff
        $nCode = isset($data['cloud_cover_oktas_m']) && $data['cloud_cover_oktas_m'] !== ''
            ? substr(trim((string) $data['cloud_cover_oktas_m']), 0, 1)
            : '/';

        [$ddCode, $ffCode, $highWindGroup] = $this->encodeWind(
            $data['wind_dir_deg_dd'] ?? null,
            $data['wind_speed_ff'] ?? null
        );

        $sec1 = [
            "{$ir}{$ix}{$hCode}{$vvCode}",
            "{$nCode}{$ddCode}{$ffCode}",
        ];

        if ($highWindGroup !== null) {
            $sec1[] = $highWindGroup;
        }

        // 1snTTT (Dry bulb)
        if (isset($data['temp_drybulb_c_tttttt']) && $data['temp_drybulb_c_tttttt'] !== '') {
            $sec1[] = '1' . $this->encodeSignedTenths((float) $data['temp_drybulb_c_tttttt']);
        }

        // 2snTdTdTd (Dew point)
        if (isset($data['temp_dewpoint_c_tdtdtd']) && $data['temp_dewpoint_c_tdtdtd'] !== '') {
            $sec1[] = '2' . $this->encodeSignedTenths((float) $data['temp_dewpoint_c_tdtdtd']);
        }

        // 3P0P0P0P0 (QFE)
        if (isset($data['pressure_qfe_mb_derived']) && $data['pressure_qfe_mb_derived'] !== '') {
            $sec1[] = '3' . $this->encodePressureTenths((float) $data['pressure_qfe_mb_derived']);
        }

        // 4PPPP (QFF)
        if (isset($data['pressure_qff_mb_derived']) && $data['pressure_qff_mb_derived'] !== '') {
            $sec1[] = '4' . $this->encodePressureTenths((float) $data['pressure_qff_mb_derived']);
        }

        // 5appp (3-hour pressure tendency)
        if (isset($data['pressure_tend_3h_mb_ppp']) && $data['pressure_tend_3h_mb_ppp'] !== '') {
            $tend = (float) $data['pressure_tend_3h_mb_ppp'];
            $a = $tend > 0 ? '2' : ($tend < 0 ? '7' : '4');
            $ppp = str_pad((string) min(999, (int) round(abs($tend) * 10)), 3, '0', STR_PAD_LEFT);
            $sec1[] = "5{$a}{$ppp}";
        }

        // 6RRRtR (6h / interval precipitation)
        $rain6h = $data['rainfall_6h_rrr'] ?? $data['rainfall_last_mm'] ?? null;
        if (in_array($ir, ['1', '2'], true) && $rain6h !== null && $rain6h !== '') {
            $tr = ((int) $gg % 6 === 0) ? '1' : '2';
            $sec1[] = '6' . $this->encodeRain3Digits((float) $rain6h) . $tr;
        }

        // 7wwW1W2 (Present and past weather)
        if ($ix === '1' && isset($data['present_weather_ww']) && $data['present_weather_ww'] !== '') {
            $ww = str_pad((string) max(0, min(99, (int) $data['present_weather_ww'])), 2, '0', STR_PAD_LEFT);
            $w1 = isset($data['past_weather_w1']) && $data['past_weather_w1'] !== '' ? (string) max(0, min(9, (int) $data['past_weather_w1'])) : '/';
            $w2 = isset($data['past_weather_w2']) && $data['past_weather_w2'] !== '' ? (string) max(0, min(9, (int) $data['past_weather_w2'])) : '/';
            $sec1[] = "7{$ww}{$w1}{$w2}";
        }

        // 8NhCLCMCH (Cloud genera)
        $nh = $data['cloud_low_cover_oktas'] ?? $data['cloud_med_cover_oktas'] ?? null;
        $cl = $data['cloud_low_type_cl'] ?? null;
        $cm = $data['cloud_med_type_cm'] ?? null;
        $ch = $data['cloud_high_type_ch'] ?? null;
        if ($nh !== null || $cl !== null || $cm !== null || $ch !== null) {
            $nhCode = ($nh !== null && $nh !== '') ? substr((string) $nh, 0, 1) : '/';
            $clCode = ($cl !== null && $cl !== '') ? substr((string) $cl, 0, 1) : '/';
            $cmCode = ($cm !== null && $cm !== '') ? substr((string) $cm, 0, 1) : '/';
            $chCode = ($ch !== null && $ch !== '') ? substr((string) $ch, 0, 1) : '/';
            $sec1[] = "8{$nhCode}{$clCode}{$cmCode}{$chCode}";
        }

        // Section 3 (333)
        $sec3 = [];

        if (isset($data['temp_max_c_txtxtx']) && $data['temp_max_c_txtxtx'] !== '') {
            $sec3[] = '1' . $this->encodeSignedTenths((float) $data['temp_max_c_txtxtx']);
        }

        if (isset($data['temp_min_c_tntntn']) && $data['temp_min_c_tntntn'] !== '') {
            $sec3[] = '2' . $this->encodeSignedTenths((float) $data['temp_min_c_tntntn']);
        }

        if (isset($data['evaporation_24hours_mm_eee']) && $data['evaporation_24hours_mm_eee'] !== '') {
            $eee = str_pad((string) min(999, (int) round((float) $data['evaporation_24hours_mm_eee'] * 10)), 3, '0', STR_PAD_LEFT);
            $ie = isset($data['evaporation_eq_indicator_ie']) && $data['evaporation_eq_indicator_ie'] !== ''
                ? (string) max(0, min(9, (int) $data['evaporation_eq_indicator_ie']))
                : '/';
            $sec3[] = "5{$eee}{$ie}";
        }

        if (isset($data['sunshine_h_sss']) && $data['sunshine_h_sss'] !== '') {
            $sss = str_pad((string) min(240, (int) round((float) $data['sunshine_h_sss'] * 10)), 3, '0', STR_PAD_LEFT);
            $sec3[] = "55{$sss}";
        }

        if (isset($data['rainfall_24h_rrrr']) && $data['rainfall_24h_rrrr'] !== '') {
            $sec3[] = '7' . $this->encodeRain24h((float) $data['rainfall_24h_rrrr']);
        }

        for ($layer = 1; $layer <= 4; $layer++) {
            $ns = $data["cloud_layer_{$layer}_amt_oktas_ns"] ?? null;
            $cType = $data["cloud_layer_{$layer}_type_c"] ?? null;
            $hM = $data["cloud_layer_{$layer}_height_m_hshs"] ?? null;

            if ($ns !== null && $ns !== '' && $hM !== null && $hM !== '') {
                $nsDigit = (string) max(0, min(9, (int) $ns));
                $cDigit = $this->mapCloudGenusToDigit($cType);
                $hshs = $this->encodeLayerHeightHshs((int) $hM);
                $sec3[] = "8{$nsDigit}{$cDigit}{$hshs}";
            }
        }

        $lines = [
            implode(' ', $sec0),
            implode(' ', $sec1),
        ];

        if (!empty($sec3)) {
            $lines[] = '333 ' . implode(' ', $sec3);
        }

        return implode("\n", $lines) . '=';
    }

    public function sanitizeEncodedSynop(string $raw): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n"], ' ', $raw)));
        if ($normalized === '') {
            return '';
        }

        $normalized = str_replace(' Z ', "\n", $normalized);
        $normalized = preg_replace('/(?<!\n)\s+333\s+/', "\n333 ", $normalized);
        $normalized = preg_replace('/(?<!\n)\s+555\s+/', "\n555 ", $normalized);

        if (!str_ends_with(rtrim($normalized), '=')) {
            $normalized = rtrim($normalized) . '=';
        }

        return $normalized;
    }

    public function buildGtsMessage(DataSinoptik $record): string
    {
        $utc = $record->data_timestamp
            ? CarbonImmutable::instance($record->data_timestamp)->timezone('UTC')
            : CarbonImmutable::now('UTC');

        $station = $this->getStationConfig();
        $headingList = json_decode((string) $this->getSetting('bmkgsatu_heading_list', '{}'), true) ?: [];

        $hour = (int) $utc->hour;
        $headingKey = match (true) {
            in_array($hour, [0, 6, 12, 18], true) => 'synop_1',
            in_array($hour, [3, 9, 15, 21], true) => 'synop_2',
            default => 'synop_3',
        };

        $heading = trim((string) ($headingList[$headingKey] ?? 'SMID21'));
        $header = "{$heading} {$station['icao_id']} " . $utc->format('dH') . '00';

        $body = !empty($record->encoded_synop)
            ? $this->sanitizeEncodedSynop($record->encoded_synop)
            : $this->encodeSynop($record->toArray());

        return $header . "\n" . $body;
    }

    public function generateOrUpdateGts(DataSinoptik $record): GtsMessage
    {
        $utc = CarbonImmutable::instance($record->data_timestamp)->timezone('UTC');
        $sandiGts = $this->buildGtsMessage($record);

        return GtsMessage::updateOrCreate(
            [
                'type_message' => 'SYNOP',
                'timestamp_data' => $utc->format('Y-m-d H:i:s'),
            ],
            [
                'sandi_gts' => $sandiGts,
            ]
        );
    }

    public function syncMonitoringSinoptik(CarbonInterface $timestampUtc): void
    {
        $utc = CarbonImmutable::instance($timestampUtc)->timezone('UTC');
        $dateStr = $utc->toDateString();
        $hourKey = $utc->format('H');

        $record = MonitoringSinoptik::firstOrCreate(
            ['periode' => $dateStr],
            ['hourly_data' => []]
        );

        $hourly = is_array($record->hourly_data) ? $record->hourly_data : [];
        $hourly[$hourKey] = 1;
        ksort($hourly);

        $record->hourly_data = $hourly;
        $record->save();
    }

    /**
     * Tarik data sinoptik dari server Excel eksternal untuk jam tertentu (format YmdH).
     */
    public function fetchFromExcelServer(string $timestampYmdH, ?string $userId = null): DataSinoptik
    {
        $baseUrl = rtrim((string) $this->getSetting('excel_server_url', ''), '/');
        $token = (string) $this->getSetting('excel_server_token', '');

        if ($baseUrl === '') {
            throw new RuntimeException('Konfigurasi excel_server_url belum diatur pada Pengaturan Sistem.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->get("{$baseUrl}/sinoptik/fetch", array_filter([
                'timestamp' => $timestampYmdH,
                'user_id' => $userId,
            ]));

        if (!$response->successful()) {
            throw new RuntimeException("Gagal menarik data dari server Excel (HTTP {$response->status()}).");
        }

        $payload = $response->json('data') ?? $response->json();
        if (!is_array($payload) || empty($payload)) {
            throw new RuntimeException("Server Excel mengembalikan data kosong untuk timestamp {$timestampYmdH}.");
        }

        $dt = CarbonImmutable::createFromFormat('YmdH', $timestampYmdH, 'UTC')->startOfHour();
        $allowedColumns = Schema::getColumnListing('data_sinoptik');
        $filtered = array_intersect_key($payload, array_flip($allowedColumns));
        unset($filtered['id'], $filtered['created_at'], $filtered['updated_at']);

        $filtered['data_timestamp'] = $dt->format('Y-m-d H:i:s');
        if (!empty($filtered['encoded_synop'])) {
            $filtered['encoded_synop'] = $this->sanitizeEncodedSynop((string) $filtered['encoded_synop']);
        }

        $record = DataSinoptik::updateOrCreate(
            ['data_timestamp' => $dt->format('Y-m-d H:i:s')],
            $filtered
        );

        $this->syncMonitoringSinoptik($dt);

        return $record;
    }

    /**
     * Kirim olahan data sensor AWS pada jam tertentu ke workbook Excel server.
     */
    public function sendAwsToExcelServer(string $timestampYmdH, ?string $userId = null): array
    {
        $baseUrl = rtrim((string) $this->getSetting('excel_server_url', ''), '/');
        $token = (string) $this->getSetting('excel_server_token', '');

        if ($baseUrl === '') {
            throw new RuntimeException('Konfigurasi excel_server_url belum diatur pada Pengaturan Sistem.');
        }

        $dt = CarbonImmutable::createFromFormat('YmdH', $timestampYmdH, 'UTC')->startOfHour();
        $prefill = $this->prefillFromSensors($dt);

        if (empty($prefill['source'])) {
            throw new RuntimeException("Data sensor AWS/AWOS tidak ditemukan di sekitar jam {$dt->format('Y-m-d H:i')} UTC.");
        }

        $payload = array_merge($prefill, [
            'data_timestamp' => $dt->format('Y-m-d H:i:s'),
            'created_by' => $userId,
            'land_cond' => null,
            'land_note' => null,
        ]);
        unset($payload['source']);

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post("{$baseUrl}/sinoptik/input", $payload);

        if (!$response->successful()) {
            throw new RuntimeException("Gagal mengisi Excel dari data AWS (HTTP {$response->status()}).");
        }

        return $response->json() ?? ['status' => 'ok'];
    }

    public function restartExcelServer(): array
    {
        $baseUrl = rtrim((string) $this->getSetting('excel_server_url', ''), '/');
        $token = (string) $this->getSetting('excel_server_token', '');

        if ($baseUrl === '') {
            throw new RuntimeException('Konfigurasi excel_server_url belum diatur pada Pengaturan Sistem.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->get("{$baseUrl}/sinoptik/restart-excel");

        if (!$response->successful()) {
            throw new RuntimeException("Gagal me-restart Excel server (HTTP {$response->status()}).");
        }

        return $response->json() ?? ['status' => 'restarted'];
    }

    /**
     * Kirim satu record DataSinoptik ke BMKGSatu API v21 (POST dengan fallback PUT).
     */
    public function sendToBmkgsatu(DataSinoptik $record, bool $enforce24h = true): array
    {
        $utc = CarbonImmutable::instance($record->data_timestamp)->timezone('UTC');

        if ($enforce24h && $utc->lt(CarbonImmutable::now('UTC')->subHours(24))) {
            throw new RuntimeException('Pengiriman ke BMKGSatu hanya diizinkan untuk pengamatan dalam 24 jam terakhir.');
        }

        $baseUrl = rtrim((string) $this->getSetting('bmkgsatu_base_url', ''), '/');
        $station = $this->getStationConfig();

        if ($baseUrl === '' || $station['bmkgsoft_id'] === '') {
            throw new RuntimeException('Konfigurasi bmkgsatu_base_url atau station_bmkgsoft_id belum lengkap.');
        }

        $token = $this->getBmkgsatuToken($baseUrl);
        $isoDate = $utc->format('Y-m-d\TH:i:s\Z');
        $url = "{$baseUrl}/api/v21/sinoptik/entry/station/{$station['bmkgsoft_id']}/date/{$isoDate}";

        $payload = $this->buildBmkgsatuPayload($record, $station['bmkgsoft_id']);

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(25)
            ->post($url, $payload);

        if (in_array($response->status(), [401, 403], true)) {
            Cache::forget('bmkgsatu_api_token');
            $token = $this->getBmkgsatuToken($baseUrl);
            $response = Http::withToken($token)->acceptJson()->timeout(25)->post($url, $payload);
        }

        $bodyLower = strtolower($response->body());
        if (!$response->successful() && (str_contains($bodyLower, 'exists') || str_contains($bodyLower, 'sudah ada'))) {
            $response = Http::withToken($token)->acceptJson()->timeout(25)->put($url, $payload);
        }

        if (!$response->successful()) {
            throw new RuntimeException("BMKGSatu menolak pengiriman (HTTP {$response->status()}): " . mb_substr($response->body(), 0, 200));
        }

        $this->syncMonitoringSinoptik($utc);

        return $response->json() ?? ['status' => 'sent'];
    }

    private function getBmkgsatuToken(string $baseUrl): string
    {
        return Cache::remember('bmkgsatu_api_token', now()->addHours(47), function () use ($baseUrl) {
            $username = (string) $this->getSetting('bmkgsatu_username', '');
            $password = (string) $this->getSetting('bmkgsatu_password', '');

            if ($username === '' || $password === '') {
                throw new RuntimeException('Kredensial bmkgsatu_username / bmkgsatu_password belum diatur.');
            }

            $res = Http::acceptJson()->timeout(20)->post("{$baseUrl}/api/v21/user/session/login", [
                'username' => $username,
                'password' => $password,
            ]);

            $token = $res->json('token') ?? $res->json('data.token') ?? $res->json('access_token');
            if (!$res->successful() || empty($token)) {
                throw new RuntimeException("Autentikasi BMKGSatu gagal (HTTP {$res->status()}).");
            }

            return (string) $token;
        });
    }

    private function buildBmkgsatuPayload(DataSinoptik $record, string $bmkgsoftId): array
    {
        $utc = CarbonImmutable::instance($record->data_timestamp)->timezone('UTC');
        $raw = $record->getAttributes();
        unset($raw['id'], $raw['created_at'], $raw['updated_at'], $raw['created_by'], $raw['updated_by']);

        $clean = [];
        foreach ($raw as $key => $val) {
            $clean[$key] = ($val === '') ? null : $val;
        }

        $clean['bmkgsoft_id'] = $bmkgsoftId;
        $clean['data_timestamp'] = $utc->format('Y-m-d\TH:i:s\Z');

        return $clean;
    }

    private function inferRainfallIndicator(array $data): string
    {
        $r6 = $data['rainfall_6h_rrr'] ?? $data['rainfall_last_mm'] ?? null;
        if ($r6 === null || $r6 === '') {
            return '4';
        }

        return ((float) $r6 > 0) ? '1' : '3';
    }

    private function encodeCloudBaseCode(mixed $meters): string
    {
        if ($meters === null || $meters === '') {
            return '/';
        }

        $m = (int) $meters;
        return match (true) {
            $m < 50 => '0',
            $m < 100 => '1',
            $m < 200 => '2',
            $m < 300 => '3',
            $m < 600 => '4',
            $m < 1000 => '5',
            $m < 1500 => '6',
            $m < 2000 => '7',
            $m < 2500 => '8',
            default => '9',
        };
    }

    private function encodeWind(mixed $ddRaw, mixed $ffRaw): array
    {
        if ($ffRaw === null || $ffRaw === '') {
            return ['//', '//', null];
        }

        $ff = (int) round((float) $ffRaw);
        if ($ff === 0) {
            return ['00', '00', null];
        }

        if ($ddRaw === null || $ddRaw === '') {
            $ddCode = '//';
        } elseif ((int) $ddRaw === 990 || (int) $ddRaw === 99) {
            $ddCode = '99';
        } else {
            $tens = (int) round(((int) $ddRaw) / 10);
            if ($tens <= 0) {
                $tens = 36;
            }
            $ddCode = str_pad((string) min(36, $tens), 2, '0', STR_PAD_LEFT);
        }

        if ($ff >= 99) {
            $fff = str_pad((string) min(999, $ff), 3, '0', STR_PAD_LEFT);
            return [$ddCode, '99', "00{$fff}"];
        }

        return [$ddCode, str_pad((string) $ff, 2, '0', STR_PAD_LEFT), null];
    }

    private function encodeSignedTenths(float $value): string
    {
        $sn = $value < 0 ? '1' : '0';
        $tenths = min(999, (int) round(abs($value) * 10));

        return $sn . str_pad((string) $tenths, 3, '0', STR_PAD_LEFT);
    }

    private function encodePressureTenths(float $mb): string
    {
        $tenths = ((int) round($mb * 10)) % 10000;

        return str_pad((string) $tenths, 4, '0', STR_PAD_LEFT);
    }

    private function encodeRain3Digits(float $mm): string
    {
        if ((int) $mm === 8888) {
            return '990';
        }
        if ((int) $mm === 9999 || $mm <= 0) {
            return '000';
        }
        if ($mm < 1.0) {
            $tenths = max(1, min(9, (int) round($mm * 10)));
            return "99{$tenths}";
        }

        return str_pad((string) min(989, (int) round($mm)), 3, '0', STR_PAD_LEFT);
    }

    private function encodeRain24h(float $mm): string
    {
        if ((int) $mm === 8888) {
            return '9999';
        }
        if ((int) $mm === 9999 || $mm <= 0) {
            return '0000';
        }

        return str_pad((string) min(9998, (int) round($mm * 10)), 4, '0', STR_PAD_LEFT);
    }

    private function mapCloudGenusToDigit(mixed $genus): string
    {
        $g = strtoupper(trim((string) $genus));

        return match ($g) {
            '0', 'CI' => '0',
            '1', 'CC' => '1',
            '2', 'CS' => '2',
            '3', 'AC' => '3',
            '4', 'AS' => '4',
            '5', 'NS' => '5',
            '6', 'SC' => '6',
            '7', 'ST' => '7',
            '8', 'CU' => '8',
            '9', 'CB' => '9',
            default => '/',
        };
    }

    private function encodeLayerHeightHshs(int $meters): string
    {
        if ($meters <= 1500) {
            $code = (int) round($meters / 30);
            return str_pad((string) max(0, min(50, $code)), 2, '0', STR_PAD_LEFT);
        }

        if ($meters <= 9000) {
            $code = 50 + (int) round($meters / 300);
            return str_pad((string) min(80, $code), 2, '0', STR_PAD_LEFT);
        }

        $code = 80 + (int) round(($meters - 9000) / 1500);

        return str_pad((string) min(89, $code), 2, '0', STR_PAD_LEFT);
    }
}
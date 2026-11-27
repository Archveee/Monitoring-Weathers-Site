<?php

namespace App\Services\Aws;

use App\Models\DataAws;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AwsService
{
    public const MS_TO_KNOT = 1.94384;
    public const DEFAULT_ELEVATION_M = 126.0;

    /**
     * Daftar kolom fisik persis sesuai migration 2025_01_03_031407_create_data_aws_table.php.
     */
    public const DB_COLUMNS = [
        'device_id',
        'data_timestamp',
        'wind_dir_deg_dd',
        'wind_speed_ff',
        'wind_speed_ff_maks',
        'pressure_qfe_mb_derived',
        'pressure_qff_mb_derived',
        'temp_drybulb_c_tttttt',
        'temp_wetbulb_c',
        'temp_dewpoint_c_tdtdtd',
        'relative_humidity_pc',
        'rainfall_last_mm',
        'temp_min_c_txtxtx',
        'temp_max_c_tntntn',
    ];

    public function stationMeta(): array
    {
        return [
            'wmo_id' => config('services.bmkg.wmo_id', '96001'),
            'icao' => config('services.bmkg.icao', 'WITT'),
            'name' => config('services.bmkg.station_name', 'Stasiun Meteorologi Kelas III Maimun Saleh - Sabang'),
            'elevation' => (float) $this->getSetting('station_elevation', config('services.bmkg.elevation', self::DEFAULT_ELEVATION_M)),
            'utc_diff' => (int) config('services.bmkg.utc_diff', 7),
        ];
    }

    /**
     * Lengkapi parameter turunan otomatis & saring hanya kolom yang ada di tabel data_aws.
     */
    public function preparePayload(array $data): array
    {
        $station = $this->stationMeta();
        $data['device_id'] = ! empty($data['device_id']) ? trim((string) $data['device_id']) : 'AWS-96001';

        // Hitung Titik Embun (Td) jika TT & RH tersedia namun Td kosong
        if (
            isset($data['temp_drybulb_c_tttttt'], $data['relative_humidity_pc'])
            && $data['temp_drybulb_c_tttttt'] !== null
            && $data['relative_humidity_pc'] !== null
            && ($data['temp_dewpoint_c_tdtdtd'] ?? null) === null
        ) {
            $data['temp_dewpoint_c_tdtdtd'] = $this->calculateDewPoint(
                (float) $data['temp_drybulb_c_tttttt'],
                (float) $data['relative_humidity_pc']
            );
        }

        // Hitung Suhu Bola Basah (Tw) menggunakan rumus iteratif
        if (
            isset($data['temp_drybulb_c_tttttt'], $data['relative_humidity_pc'], $data['temp_dewpoint_c_tdtdtd'])
            && $data['temp_drybulb_c_tttttt'] !== null
            && $data['relative_humidity_pc'] !== null
            && $data['temp_dewpoint_c_tdtdtd'] !== null
            && ($data['temp_wetbulb_c'] ?? null) === null
        ) {
            $data['temp_wetbulb_c'] = $this->calculateWetBulb(
                (float) $data['temp_drybulb_c_tttttt'],
                (float) $data['relative_humidity_pc'],
                (float) $data['temp_dewpoint_c_tdtdtd']
            );
        }

        // Reduksi QFE -> QFF pada elevasi stasiun
        if (
            isset($data['pressure_qfe_mb_derived'], $data['temp_drybulb_c_tttttt'])
            && $data['pressure_qfe_mb_derived'] !== null
            && $data['temp_drybulb_c_tttttt'] !== null
            && ($data['pressure_qff_mb_derived'] ?? null) === null
        ) {
            $data['pressure_qff_mb_derived'] = $this->convertQfeToQff(
                (float) $data['pressure_qfe_mb_derived'],
                (float) $data['temp_drybulb_c_tttttt'],
                $station['elevation']
            );
        }

        return array_intersect_key($data, array_flip(self::DB_COLUMNS));
    }

    /**
     * Rumus iteratif suhu bola basah (Tw) sesuai standar modul BMKG Sabang.
     */
    public function calculateWetBulb(float $t, float $rh, float $td): ?float
    {
        if (! is_finite($t) || ! is_finite($rh) || ! is_finite($td)) {
            return null;
        }
        if ($rh < 0 || $rh > 100 || $t <= -237.3 || $td <= -237.3) {
            return null;
        }

        $esT = 6.11 * pow(10, (7.5 * $t) / (237.3 + $t));
        if (! is_finite($esT) || $esT == 0.0) {
            return null;
        }

        $tw = $td;
        $iterations = 0;

        while ($iterations < 1000) {
            $esTw = 6.11 * pow(10, (7.5 * $tw) / (237.3 + $tw));
            $rhCalc = (($esTw - 0.7947 * ($t - $tw)) / $esT) * 100.0;

            if (! is_finite($rhCalc)) {
                return null;
            }

            if ($rhCalc >= $rh) {
                return round($tw, 1);
            }

            $tw += 0.1;
            $iterations++;
        }

        return null;
    }

    public function calculateDewPoint(float $tempC, float $rh): float
    {
        $rhClamped = max(1.0, min(100.0, $rh));
        $alpha = log($rhClamped / 100.0) + ((17.625 * $tempC) / (243.04 + $tempC));

        return round((243.04 * $alpha) / (17.625 - $alpha), 1);
    }

    public function convertQfeToQff(float $qfeMb, float $tempC, float $elevationM = self::DEFAULT_ELEVATION_M): float
    {
        if ($qfeMb <= 0 || $tempC <= -273.15) {
            return $qfeMb;
        }

        $factor = 1 + ((0.0065 * $elevationM) / ($tempC + 273.15));

        return round($qfeMb * pow($factor, 5.257), 1);
    }

    public function knotsToMs(?float $knots): ?float
    {
        return $knots !== null ? round($knots / self::MS_TO_KNOT, 2) : null;
    }

    public function msToKnots(?float $ms): ?float
    {
        return $ms !== null ? round($ms * self::MS_TO_KNOT, 1) : null;
    }

    /**
     * Evaluasi Quality Control (QC) in-memory dari kolom-kolom tabel data_aws.
     */
    public function evaluateQc(array $d): array
    {
        $flags = [];
        $severity = 'PASS';

        $addFlag = function (string $field, string $level, string $message) use (&$flags, &$severity) {
            $flags[] = ['field' => $field, 'level' => $level, 'message' => $message];
            if ($level === 'FAIL') {
                $severity = 'FAIL';
            } elseif ($level === 'WARNING' && $severity === 'PASS') {
                $severity = 'WARNING';
            }
        };

        $dd = $d['wind_dir_deg_dd'] ?? null;
        if ($dd !== null && ($dd < 0 || $dd > 360)) {
            $addFlag('wind_dir_deg_dd', 'FAIL', "Arah angin {$dd}° di luar rentang 0–360°.");
        }

        $ff = $d['wind_speed_ff'] ?? null;
        $ffMax = $d['wind_speed_ff_maks'] ?? null;
        if ($ff !== null && ($ff < 0 || $ff > 75)) {
            $addFlag('wind_speed_ff', 'FAIL', "Kecepatan angin {$ff} m/s tidak wajar.");
        }
        if ($ffMax !== null && $ff !== null && $ffMax < $ff) {
            $addFlag('wind_speed_ff_maks', 'WARNING', "Wind gust ({$ffMax} m/s) lebih kecil dari angin rata-rata ({$ff} m/s).");
        }

        $tt = $d['temp_drybulb_c_tttttt'] ?? null;
        $td = $d['temp_dewpoint_c_tdtdtd'] ?? null;
        $tw = $d['temp_wetbulb_c'] ?? null;
        $rh = $d['relative_humidity_pc'] ?? null;

        if ($tt !== null && ($tt < 10 || $tt > 45)) {
            $addFlag('temp_drybulb_c_tttttt', 'WARNING', "Suhu udara {$tt}°C di luar rentang operasional tropis (10–45°C).");
        }
        if ($tt !== null && $td !== null && $td > ($tt + 0.2)) {
            $addFlag('temp_dewpoint_c_tdtdtd', 'FAIL', "Titik embun ({$td}°C) melebihi suhu udara ({$tt}°C).");
        }
        if ($tt !== null && $td !== null && $tw !== null && ($tw < ($td - 0.3) || $tw > ($tt + 0.3))) {
            $addFlag('temp_wetbulb_c', 'WARNING', "Suhu bola basah ({$tw}°C) berada di luar interval Td–TT.");
        }
        if ($rh !== null && ($rh < 0 || $rh > 100)) {
            $addFlag('relative_humidity_pc', 'FAIL', "Kelembapan {$rh}% di luar 0–100%.");
        }

        $qfe = $d['pressure_qfe_mb_derived'] ?? null;
        $qff = $d['pressure_qff_mb_derived'] ?? null;
        if ($qfe !== null && ($qfe < 940 || $qfe > 1045)) {
            $addFlag('pressure_qfe_mb_derived', 'FAIL', "Tekanan QFE {$qfe} mb di luar batas wajar.");
        }
        if ($qfe !== null && $qff !== null && $qff < $qfe) {
            $addFlag('pressure_qff_mb_derived', 'WARNING', "QFF ({$qff} mb) lebih rendah dari QFE ({$qfe} mb) pada elevasi stasiun > 0 m.");
        }

        $rain = $d['rainfall_last_mm'] ?? null;
        if ($rain !== null && ($rain < 0 || $rain > 60)) {
            $addFlag('rainfall_last_mm', 'WARNING', "Curah hujan interval {$rain} mm perlu verifikasi sensor.");
        }

        return [
            'status' => $severity,
            'flags' => $flags,
        ];
    }

    /**
     * Hitung status kesehatan perangkat per device_id dari kolom data_timestamp & created_at.
     */
    public function getDeviceStatuses(): array
    {
        $nowUtc = now('UTC');
        $devices = DataAws::query()
            ->select('device_id')
            ->selectRaw('MAX(data_timestamp) as latest_ts')
            ->selectRaw('MAX(created_at) as latest_ingested')
            ->selectRaw('COUNT(*) as total_records')
            ->groupBy('device_id')
            ->orderByDesc('latest_ts')
            ->get();

        return $devices->map(function ($row) use ($nowUtc) {
            $deviceId = $row->device_id ?: 'AWS-96001';
            $latestUtc = $row->latest_ts ? Carbon::parse($row->latest_ts, 'UTC') : null;
            $ageMinutes = $latestUtc ? (int) $latestUtc->diffInMinutes($nowUtc) : null;

            $status = match (true) {
                $ageMinutes === null => 'OFFLINE',
                $ageMinutes <= 5 => 'ONLINE',
                $ageMinutes <= 30 => 'DELAYED',
                default => 'OFFLINE',
            };

            return [
                'device_id' => $deviceId,
                'status' => $status,
                'latest_utc' => $latestUtc?->format('Y-m-d H:i:s'),
                'age_minutes' => $ageMinutes,
                'total_records' => (int) $row->total_records,
            ];
        })->all();
    }

    /**
     * Sinkronisasi manual dari tabel data_awos sesuai alur AwosToAwsBridgeService.
     */
    public function syncFromAwosBridge(int $limit = 60): array
    {
        if (! Schema::hasTable('data_awos')) {
            throw new \RuntimeException('Tabel sumber data_awos tidak ditemukan di database.');
        }

        $awosRows = DB::table('data_awos')
            ->orderByDesc('data_timestamp')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        if ($awosRows->isEmpty()) {
            return ['synced' => 0];
        }

        $synced = 0;
        foreach ($awosRows as $awos) {
            if (empty($awos->data_timestamp)) {
                continue;
            }

            $ts = Carbon::parse($awos->data_timestamp, 'UTC')->utc();
            $windKt = $awos->wind_spd_10m_kt ?? $awos->wind_spd_2m_kt ?? null;
            $windDir = $awos->wind_dir_10m ?? $awos->wind_dir_2m ?? null;
            $gustKt = $awos->wind_peak_10m_kt ?? $awos->wind_gustav_10m_kt ?? null;

            $prevAwos = DB::table('data_awos')
                ->where('data_timestamp', $ts->copy()->subMinute()->format('Y-m-d H:i:s'))
                ->when(! empty($awos->device_id), fn ($q) => $q->where('device_id', $awos->device_id))
                ->first();

            $rain1m = 0.0;
            if (isset($awos->pp_1h_mm) && $awos->pp_1h_mm !== null) {
                if ($prevAwos && isset($prevAwos->pp_1h_mm) && $prevAwos->pp_1h_mm !== null) {
                    $delta = (float) $awos->pp_1h_mm - (float) $prevAwos->pp_1h_mm;
                    $rain1m = $delta < 0 ? round(max(0.0, (float) $awos->pp_1h_mm), 2) : round($delta, 2);
                }
            }

            $prepared = $this->preparePayload([
                'device_id' => $awos->device_id ?: 'AWOS-BRIDGE',
                'data_timestamp' => $ts->format('Y-m-d H:i:s'),
                'wind_dir_deg_dd' => $windDir !== null ? (int) round((float) $windDir) : null,
                'wind_speed_ff' => $this->knotsToMs($windKt !== null ? (float) $windKt : null),
                'wind_speed_ff_maks' => $this->knotsToMs($gustKt !== null ? (float) $gustKt : ($windKt !== null ? (float) $windKt : null)),
                'pressure_qfe_mb_derived' => $awos->qfe_1m_mb !== null ? (float) $awos->qfe_1m_mb : null,
                'temp_drybulb_c_tttttt' => $awos->at_5m_c !== null ? (float) $awos->at_5m_c : null,
                'temp_dewpoint_c_tdtdtd' => $awos->dp_5m_c !== null ? (float) $awos->dp_5m_c : null,
                'relative_humidity_pc' => $awos->rh_5m !== null ? (int) round((float) $awos->rh_5m) : null,
                'rainfall_last_mm' => $rain1m,
            ]);

            DataAws::updateOrCreate(
                ['data_timestamp' => $prepared['data_timestamp']],
                $prepared
            );
            $synced++;
        }

        return ['synced' => $synced];
    }

    /**
     * Kirim data AWS ke Server Excel Sinoptik (jam H-1 menit ke-50 + agregasi hujan 3 jam).
     */
    public function sendAwsToSinoptikExcel(string $timestampYmdH, int $minute = 50): array
    {
        if (! preg_match('/^\d{10}$/', $timestampYmdH)) {
            throw new \InvalidArgumentException('Format timestamp harus YYYYMMDDHH (10 digit UTC), contoh: 2026111706.');
        }

        $minute = max(0, min(59, $minute));
        $synopTime = Carbon::createFromFormat('YmdH', $timestampYmdH, 'UTC')->minute(0)->second(0);
        $targetAwsTime = $synopTime->copy()->subHour()->minute($minute)->second(0);

        $aws = DataAws::whereBetween('data_timestamp', [
            $targetAwsTime->copy()->subMinutes(2),
            $targetAwsTime->copy()->addMinutes(2),
        ])->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, data_timestamp, ?))', [$targetAwsTime->format('Y-m-d H:i:s')])
          ->first();

        if (! $aws) {
            throw new \RuntimeException("Tidak ditemukan rekaman AWS di sekitar {$targetAwsTime->format('Y-m-d H:i')} UTC.");
        }

        $hour = (int) $synopTime->format('G');
        $rain3h = null;
        if ($hour % 3 === 0) {
            $rain3Start = $targetAwsTime->copy()->subHours(3)->addMinute();
            $rain3h = round((float) DataAws::whereBetween('data_timestamp', [$rain3Start, $targetAwsTime])->sum('rainfall_last_mm'), 1);
        }

        $excelUrl = rtrim((string) config('services.excel_server_url', $this->getSetting('excel_server_url', '')), '/');
        $excelToken = (string) config('services.excel_server_token', $this->getSetting('excel_server_token', ''));

        if ($excelUrl === '') {
            throw new \RuntimeException('URL Excel Server belum dikonfigurasi (EXCEL_SERVER_URL).');
        }

        $payload = [
            'timestamp' => $synopTime->format('Y-m-d H:00:00'),
            'aws_source_timestamp' => $aws->data_timestamp->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
            'wind_dir_deg_dd' => $aws->wind_dir_deg_dd,
            'wind_speed_ff_kt' => $aws->wind_speed_kt,
            'pressure_qfe_mb' => $aws->pressure_qfe_mb_derived,
            'pressure_qff_mb' => $aws->pressure_qff_mb_derived,
            'temp_drybulb_c' => $aws->temp_drybulb_c_tttttt,
            'temp_wetbulb_c' => $aws->temp_wetbulb_c,
            'temp_dewpoint_c' => $aws->temp_dewpoint_c_tdtdtd,
            'relative_humidity_pc' => $aws->relative_humidity_pc,
            'rainfall_3h_mm' => $rain3h,
        ];

        $response = Http::withOptions(['verify' => false])
            ->timeout(15)
            ->withToken($excelToken)
            ->post("{$excelUrl}/sinoptik/input", $payload);

        if (! $response->successful()) {
            throw new \RuntimeException("Excel Server menolak request (HTTP {$response->status()}).");
        }

        return [
            'synop_time' => $synopTime->format('Y-m-d H:00') . ' UTC',
            'aws_time' => $aws->data_timestamp->copy()->timezone('UTC')->format('H:i') . ' UTC',
            'rain_3h' => $rain3h,
        ];
    }

    /**
     * Restart Server AWS sesuai AwsDataHelper::restartAws().
     */
    public function restartAwsServer(): void
    {
        $serverUrl = rtrim((string) $this->getSetting('aws_server_url', config('services.aws_server.url', '')), '/');
        $serverToken = (string) $this->getSetting('aws_server_token', config('services.aws_server.token', ''));

        if ($serverUrl === '') {
            throw new \RuntimeException('URL Server AWS belum dikonfigurasi pada pengaturan sistem (aws_server_url).');
        }

        $response = Http::withOptions(['verify' => false])
            ->timeout(15)
            ->withToken($serverToken)
            ->get("{$serverUrl}/aws/restart");

        if (! $response->successful()) {
            throw new \RuntimeException("Gagal me-restart server AWS (HTTP {$response->status()}).");
        }
    }

    /**
     * Impor file CSV logger AWS ke kolom tabel data_aws yang ada.
     */
    public function importCsvFile(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('File CSV tidak dapat dibaca.');
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = ($firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $headers = fgetcsv($handle, 0, $delimiter);
        if (! is_array($headers) || count($headers) < 2) {
            fclose($handle);
            throw new \RuntimeException('Header file CSV tidak valid.');
        }

        $map = $this->mapCsvHeaders($headers);
        if (! isset($map['data_timestamp'])) {
            fclose($handle);
            throw new \RuntimeException('Kolom waktu (data_timestamp / timestamp / waktu) tidak ditemukan pada CSV.');
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $rawTs = trim((string) ($row[$map['data_timestamp']] ?? ''));
            if ($rawTs === '') {
                $skipped++;
                continue;
            }

            try {
                $utc = Carbon::parse($rawTs, 'UTC')->utc()->second(0);
            } catch (\Throwable) {
                $skipped++;
                continue;
            }

            $attrs = [
                'device_id' => isset($map['device_id']) && trim((string) ($row[$map['device_id']] ?? '')) !== ''
                    ? trim((string) $row[$map['device_id']])
                    : 'AWS-CSV',
                'data_timestamp' => $utc->format('Y-m-d H:i:s'),
            ];

            $floatCols = [
                'wind_speed_ff',
                'wind_speed_ff_maks',
                'pressure_qfe_mb_derived',
                'pressure_qff_mb_derived',
                'temp_drybulb_c_tttttt',
                'temp_wetbulb_c',
                'temp_dewpoint_c_tdtdtd',
                'rainfall_last_mm',
                'temp_min_c_txtxtx',
                'temp_max_c_tntntn',
            ];

            foreach ($floatCols as $col) {
                if (! isset($map[$col])) {
                    continue;
                }
                $val = str_replace(',', '.', trim((string) ($row[$map[$col]] ?? '')));
                if ($val !== '' && is_numeric($val)) {
                    $attrs[$col] = (float) $val;
                }
            }

            foreach (['wind_dir_deg_dd', 'relative_humidity_pc'] as $intCol) {
                if (! isset($map[$intCol])) {
                    continue;
                }
                $val = trim((string) ($row[$map[$intCol]] ?? ''));
                if ($val !== '' && is_numeric($val)) {
                    $attrs[$intCol] = (int) round((float) $val);
                }
            }

            if (isset($map['wind_speed_kt']) && ! isset($attrs['wind_speed_ff'])) {
                $ktVal = str_replace(',', '.', trim((string) ($row[$map['wind_speed_kt']] ?? '')));
                if ($ktVal !== '' && is_numeric($ktVal)) {
                    $attrs['wind_speed_ff'] = $this->knotsToMs((float) $ktVal);
                }
            }

            $prepared = $this->preparePayload($attrs);
            DataAws::updateOrCreate(
                [
                    'device_id' => $prepared['device_id'],
                    'data_timestamp' => $prepared['data_timestamp'],
                ],
                $prepared
            );
            $imported++;
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function mapCsvHeaders(array $headers): array
    {
        $aliases = [
            'data_timestamp' => ['data_timestamp', 'timestamp', 'datetime', 'waktu', 'waktu_utc', 'time'],
            'device_id' => ['device_id', 'device', 'station', 'logger_id'],
            'wind_dir_deg_dd' => ['wind_dir_deg_dd', 'wind_dir', 'wd', 'dd', 'arah_angin'],
            'wind_speed_ff' => ['wind_speed_ff', 'wind_speed', 'wind_speed_ms', 'ws', 'ws_ms'],
            'wind_speed_kt' => ['wind_speed_kt', 'ws_kt', 'ff_kt'],
            'wind_speed_ff_maks' => ['wind_speed_ff_maks', 'wind_gust', 'gust', 'ws_max'],
            'pressure_qfe_mb_derived' => ['pressure_qfe_mb_derived', 'qfe', 'pressure_qfe', 'pressure'],
            'pressure_qff_mb_derived' => ['pressure_qff_mb_derived', 'qff', 'pressure_qff', 'msl'],
            'temp_drybulb_c_tttttt' => ['temp_drybulb_c_tttttt', 'temp', 'tt', 'temp_air_c', 'suhu'],
            'temp_wetbulb_c' => ['temp_wetbulb_c', 'tw', 'wetbulb'],
            'temp_dewpoint_c_tdtdtd' => ['temp_dewpoint_c_tdtdtd', 'td', 'dewpoint'],
            'relative_humidity_pc' => ['relative_humidity_pc', 'rh', 'humidity'],
            'rainfall_last_mm' => ['rainfall_last_mm', 'rain', 'rainfall', 'rr', 'ch'],
            'temp_min_c_txtxtx' => ['temp_min_c_txtxtx', 'tx', 'temp_max'],
            'temp_max_c_tntntn' => ['temp_max_c_tntntn', 'tn', 'temp_min'],
        ];

        $result = [];
        foreach ($headers as $idx => $raw) {
            $norm = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]/', '_', trim($raw, "\xEF\xBB\xBF \t\n\r"))));
            foreach ($aliases as $target => $candidates) {
                if (! isset($result[$target]) && in_array($norm, $candidates, true)) {
                    $result[$target] = $idx;
                }
            }
        }

        return $result;
    }

    private function getSetting(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }

            // 1. Struktur tabel settings 1 baris (nama kolom = nama setting)
            if (Schema::hasColumn('settings', $key)) {
                $val = DB::table('settings')->value($key);

                return ($val !== null && $val !== '') ? $val : $default;
            }

            // 2. Struktur tabel settings key-value
            if (Schema::hasColumn('settings', 'key') && Schema::hasColumn('settings', 'value')) {
                $val = DB::table('settings')->where('setting_name', $key)->value('setting_value');

                return ($val !== null && $val !== '') ? $val : $default;
            }

            // 3. Struktur Spatie Laravel Settings (name / payload)
            if (Schema::hasColumn('settings', 'name') && Schema::hasColumn('settings', 'payload')) {
                $payload = DB::table('settings')->where('name', $key)->value('payload');
                if ($payload !== null) {
                    $decoded = json_decode((string) $payload, true);

                    return json_last_error() === JSON_ERROR_NONE ? ($decoded ?? $default) : $payload;
                }
            }
        } catch (\Throwable) {
            return $default;
        }

        return $default;
    }
}
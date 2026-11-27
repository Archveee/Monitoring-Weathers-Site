<?php

namespace App\Services\Awos;

use App\Models\DataAwos;
use App\Models\DataAws;
use App\Services\Aws\AwsService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AwosService
{
    public const KT_TO_MS = 0.514444;
    public const DEFAULT_ELEVATION_M = 126.0;

    /**
     * Daftar 21 kolom data fisik persis sesuai migration 2025_01_03_045600_create_data_awos_table.php.
     */
    public const DB_COLUMNS = [
        'device_id',
        'data_timestamp',
        'wind_spd_2m_kt',
        'wind_dir_2m',
        'wind_gustav_10m_kt',
        'wind_spdx_2m_kt',
        'wind_spd_10m_kt',
        'wind_dir_10m',
        'wind_dirccw_10m',
        'wind_dircw_10m',
        'wind_peak_10m_kt',
        'at_5m_c',
        'dp_5m_c',
        'rh_5m',
        'sr_6m_j_mncm2',
        'qnh_1m_mb',
        'qfe_1m_mb',
        'bplow_1m_mb',
        'pp_1h_mm',
        'pp_6h_mm',
        'sr_6m_w_m2',
    ];

    public function stationMeta(): array
    {
        return [
            'wmo_id' => config('services.bmkg.wmo_id', '96001'),
            'icao' => config('services.bmkg.icao', 'WITN'),
            'iata' => 'SBG',
            'name' => config('services.bmkg.station_name', 'Stasiun Meteorologi Kelas III Maimun Saleh - Sabang'),
            'elevation' => (float) $this->getSetting('station_elevation', config('services.bmkg.elevation', self::DEFAULT_ELEVATION_M)),
            'utc_diff' => (int) config('services.bmkg.utc_diff', 7),
        ];
    }

    /**
     * Normalisasi satuan, sudut 360->0, dan kalkulasi turunan tanpa mengubah kolom DB.
     */
    public function preparePayload(array $data): array
    {
        $station = $this->stationMeta();
        $data['device_id'] = ! empty($data['device_id']) ? trim((string) $data['device_id']) : 'AWOS-WITN-01';

        // Normalisasi arah angin 360 derajat ke 0 derajat sesuai ICAO PANS-MET
        foreach (['wind_dir_10m', 'wind_dir_2m', 'wind_dirccw_10m', 'wind_dircw_10m'] as $dirCol) {
            if (isset($data[$dirCol]) && $data[$dirCol] !== null && (int) $data[$dirCol] === 360) {
                $data[$dirCol] = 0;
            }
        }

        // Hitung Titik Embun (Td) jika TT (at_5m_c) & RH (rh_5m) tersedia namun dp_5m_c kosong
        if (
            isset($data['at_5m_c'], $data['rh_5m'])
            && $data['at_5m_c'] !== null
            && $data['rh_5m'] !== null
            && ($data['dp_5m_c'] ?? null) === null
        ) {
            $data['dp_5m_c'] = $this->calculateDewPoint((float) $data['at_5m_c'], (float) $data['rh_5m']);
        }

        // Hitung QNH dari QFE menggunakan atmosfer standar ICAO apabila QNH kosong
        if (
            isset($data['qfe_1m_mb'])
            && $data['qfe_1m_mb'] !== null
            && ($data['qnh_1m_mb'] ?? null) === null
        ) {
            $data['qnh_1m_mb'] = $this->calculateQnhFromQfe((float) $data['qfe_1m_mb'], $station['elevation']);
        }

        return array_intersect_key($data, array_flip(self::DB_COLUMNS));
    }

    /**
     * Rumus QNH dari QFE berdasarkan profil atmosfer standar ICAO (h = 126 m).
     */
    public function calculateQnhFromQfe(float $qfeHpa, float $elevationM = self::DEFAULT_ELEVATION_M): float
    {
        if ($qfeHpa <= 0) {
            return $qfeHpa;
        }

        $denominator = pow(1.0 - ((0.0065 * $elevationM) / 288.15), 5.25588);

        return $denominator > 0 ? round($qfeHpa / $denominator, 1) : $qfeHpa;
    }

    public function calculateDewPoint(float $tempC, float $rh): float
    {
        $rhClamped = max(1.0, min(100.0, $rh));
        $alpha = log($rhClamped / 100.0) + ((17.625 * $tempC) / (243.04 + $tempC));

        return round((243.04 * $alpha) / (17.625 - $alpha), 1);
    }

    /**
     * Evaluasi Quality Control (QC) in-memory khusus sensor penerbangan AWOS.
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

        // 1. Arah Angin (0 - 360 deg)
        foreach (['wind_dir_10m' => 'Arah angin 10m', 'wind_dir_2m' => 'Arah angin 2m'] as $col => $label) {
            $val = $d[$col] ?? null;
            if ($val !== null && ($val < 0 || $val > 360)) {
                $addFlag($col, 'FAIL', "{$label} ({$val}°) di luar rentang 0–360°.");
            }
        }

        // 2. Kecepatan Angin & Gust (knot)
        $spd10 = $d['wind_spd_10m_kt'] ?? null;
        $gust10 = $d['wind_gustav_10m_kt'] ?? ($d['wind_peak_10m_kt'] ?? null);
        if ($spd10 !== null && ($spd10 < 0 || $spd10 > 150)) {
            $addFlag('wind_spd_10m_kt', 'FAIL', "Kecepatan angin 10m ({$spd10} kt) tidak wajar.");
        }
        if ($gust10 !== null && $spd10 !== null && $gust10 < $spd10) {
            $addFlag('wind_gustav_10m_kt', 'WARNING', "Gust 10m ({$gust10} kt) lebih rendah dari rata-rata ({$spd10} kt).");
        }

        $spd2 = $d['wind_spd_2m_kt'] ?? null;
        $max2 = $d['wind_spdx_2m_kt'] ?? null;
        if ($spd2 !== null && ($spd2 < 0 || $spd2 > 150)) {
            $addFlag('wind_spd_2m_kt', 'FAIL', "Kecepatan angin 2m ({$spd2} kt) tidak wajar.");
        }
        if ($max2 !== null && $spd2 !== null && $max2 < $spd2) {
            $addFlag('wind_spdx_2m_kt', 'WARNING', "Maksimum angin 2m ({$max2} kt) lebih rendah dari rata-rata ({$spd2} kt).");
        }

        // 3. Suhu, Titik Embun, & RH
        $tt = $d['at_5m_c'] ?? null;
        $td = $d['dp_5m_c'] ?? null;
        $rh = $d['rh_5m'] ?? null;

        if ($tt !== null && ($tt < -80 || $tt > 60)) {
            $addFlag('at_5m_c', 'FAIL', "Suhu udara ({$tt}°C) di luar batas fisik ICAO (-80 s/d +60°C).");
        } elseif ($tt !== null && ($tt < 10 || $tt > 45)) {
            $addFlag('at_5m_c', 'WARNING', "Suhu udara ({$tt}°C) di luar rentang operasional tropis (10–45°C).");
        }

        if ($tt !== null && $td !== null && $td > ($tt + 0.2)) {
            $addFlag('dp_5m_c', 'FAIL', "Titik embun ({$td}°C) melebihi suhu udara ({$tt}°C).");
        }

        if ($rh !== null && ($rh < 0 || $rh > 100)) {
            $addFlag('rh_5m', 'FAIL', "Kelembapan relatif ({$rh}%) di luar rentang 0–100%.");
        }

        // 4. Tekanan Udara Penerbangan (QNH & QFE)
        $qnh = $d['qnh_1m_mb'] ?? null;
        $qfe = $d['qfe_1m_mb'] ?? null;
        if ($qnh !== null && ($qnh < 850 || $qnh > 1060)) {
            $addFlag('qnh_1m_mb', 'FAIL', "Tekanan QNH ({$qnh} hPa) di luar rentang operasional.");
        }
        if ($qfe !== null && ($qfe < 850 || $qfe > 1060)) {
            $addFlag('qfe_1m_mb', 'FAIL', "Tekanan QFE ({$qfe} hPa) di luar rentang operasional.");
        }
        if ($qnh !== null && $qfe !== null && $qnh < $qfe) {
            $addFlag('qnh_1m_mb', 'WARNING', "QNH ({$qnh} hPa) lebih rendah daripada QFE ({$qfe} hPa) pada elevasi > 0 m.");
        }

        // 5. Curah Hujan & Radiasi Matahari
        $pp1 = $d['pp_1h_mm'] ?? null;
        $pp6 = $d['pp_6h_mm'] ?? null;
        if ($pp1 !== null && $pp1 < 0) {
            $addFlag('pp_1h_mm', 'FAIL', "Akumulasi hujan 1 jam bernilai negatif ({$pp1} mm).");
        }
        if ($pp6 !== null && $pp6 < 0) {
            $addFlag('pp_6h_mm', 'FAIL', "Akumulasi hujan 6 jam bernilai negatif ({$pp6} mm).");
        }
        if ($pp1 !== null && $pp6 !== null && ($pp6 + 0.1) < $pp1) {
            $addFlag('pp_6h_mm', 'WARNING', "Akumulasi hujan 6 jam ({$pp6} mm) lebih kecil dari hujan 1 jam ({$pp1} mm).");
        }

        $srW = $d['sr_6m_w_m2'] ?? null;
        if ($srW !== null && ($srW < 0 || $srW > 1500)) {
            $addFlag('sr_6m_w_m2', 'WARNING', "Radiasi matahari ({$srW} W/m²) di luar rentang normal 0–1500 W/m².");
        }

        return [
            'status' => $severity,
            'flags' => $flags,
        ];
    }

    /**
     * Hitung kesehatan perangkat per device_id (ONLINE <= 2m, DELAYED <= 5m, OFFLINE > 5m).
     */
    public function getDeviceStatuses(): array
    {
        $nowUtc = now('UTC');
        $devices = DataAwos::query()
            ->select('device_id')
            ->selectRaw('MAX(data_timestamp) as latest_ts')
            ->selectRaw('MAX(created_at) as latest_ingested')
            ->selectRaw('COUNT(*) as total_records')
            ->groupBy('device_id')
            ->orderByDesc('latest_ts')
            ->get();

        return $devices->map(function ($row) use ($nowUtc) {
            $deviceId = $row->device_id ?: 'AWOS-WITN-01';
            $latestUtc = $row->latest_ts ? Carbon::parse($row->latest_ts, 'UTC') : null;
            $ageMinutes = $latestUtc ? (int) $latestUtc->diffInMinutes($nowUtc) : null;

            $status = match (true) {
                $ageMinutes === null => 'OFFLINE',
                $ageMinutes <= 2 => 'ONLINE',
                $ageMinutes <= 5 => 'DELAYED',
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
     * Tarik data terbaru dari Server AWOS (jika endpoint awos_server_url tersedia).
     */
    public function pullFromAwosServer(): array
    {
        $serverUrl = rtrim((string) $this->getSetting('awos_server_url', config('services.awos_server.url', '')), '/');
        $serverToken = (string) $this->getSetting('awos_server_token', config('services.awos_server.token', ''));

        if ($serverUrl === '') {
            throw new \RuntimeException('URL Server AWOS belum dikonfigurasi pada pengaturan sistem (awos_server_url).');
        }

        $response = Http::withOptions(['verify' => false])
            ->timeout(15)
            ->withToken($serverToken)
            ->get("{$serverUrl}/awos/latest");

        if (! $response->successful()) {
            throw new \RuntimeException("Server AWOS menolak permintaan (HTTP {$response->status()}).");
        }

        $body = $response->json();
        $rows = isset($body['data']) && is_array($body['data'])
            ? (array_is_list($body['data']) ? $body['data'] : [$body['data']])
            : (is_array($body) && array_is_list($body) ? $body : [$body]);

        $saved = 0;
        foreach ($rows as $item) {
            if (! is_array($item) || empty($item['data_timestamp'])) {
                continue;
            }
            $ts = Carbon::parse($item['data_timestamp'], 'UTC')->utc()->second(0);
            $item['data_timestamp'] = $ts->format('Y-m-d H:i:s');
            $prepared = $this->preparePayload($item);

            DataAwos::updateOrCreate(
                [
                    'device_id' => $prepared['device_id'],
                    'data_timestamp' => $prepared['data_timestamp'],
                ],
                $prepared
            );
            $saved++;
        }

        return ['saved' => $saved];
    }

    /**
     * Bridge AWOS -> AWS yang aman: menyaring data FAIL & menggunakan kunci (device_id + data_timestamp).
     */
    public function pushToAwsBridge(int $limit = 60): array
    {
        $awsService = app(AwsService::class);
        $rows = DataAwos::orderByDesc('data_timestamp')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $synced = 0;
        $skippedFail = 0;

        foreach ($rows as $awos) {
            if (! $awos->data_timestamp) {
                continue;
            }

            if ($awos->qc_result['status'] === 'FAIL') {
                $skippedFail++;
                continue;
            }

            $ts = $awos->data_timestamp->copy()->timezone('UTC');
            $windKt = $awos->wind_spd_10m_kt ?? $awos->wind_spd_2m_kt;
            $windDir = $awos->wind_dir_10m ?? $awos->wind_dir_2m;
            $gustKt = $awos->wind_gustav_10m_kt ?? $awos->wind_peak_10m_kt ?? $awos->wind_spdx_2m_kt;

            // Hitung selisih curah hujan 1 menit dengan penjagaan counter reset
            $prev = DataAwos::where('data_timestamp', $ts->copy()->subMinute()->format('Y-m-d H:i:s'))
                ->where('device_id', $awos->device_id)
                ->first();

            $rain1m = 0.0;
            if ($awos->pp_1h_mm !== null && $prev && $prev->pp_1h_mm !== null) {
                $delta = (float) $awos->pp_1h_mm - (float) $prev->pp_1h_mm;
                $rain1m = $delta >= 0 ? round($delta, 2) : 0.0;
            }

            $prepared = $awsService->preparePayload([
                'device_id' => $awos->device_id ?: 'AWOS-WITN-01',
                'data_timestamp' => $ts->format('Y-m-d H:i:s'),
                'wind_dir_deg_dd' => $windDir,
                'wind_speed_ff' => $windKt !== null ? round($windKt * self::KT_TO_MS, 2) : null,
                'wind_speed_ff_maks' => $gustKt !== null ? round($gustKt * self::KT_TO_MS, 2) : null,
                'pressure_qfe_mb_derived' => $awos->qfe_1m_mb,
                'temp_drybulb_c_tttttt' => $awos->at_5m_c,
                'temp_dewpoint_c_tdtdtd' => $awos->dp_5m_c,
                'relative_humidity_pc' => $awos->rh_5m !== null ? (int) round($awos->rh_5m) : null,
                'rainfall_last_mm' => $rain1m,
            ]);

            DataAws::updateOrCreate(
                [
                    'device_id' => $prepared['device_id'],
                    'data_timestamp' => $prepared['data_timestamp'],
                ],
                $prepared
            );
            $synced++;
        }

        return ['synced' => $synced, 'skipped_fail' => $skippedFail];
    }

    /**
     * Impor CSV logger AWOS ke 24 kolom tabel data_awos yang ada.
     */
    public function importCsvFile(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('File CSV AWOS tidak dapat dibaca.');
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
                    ? trim((string) ($row[$map['device_id']] ?? ''))
                    : 'AWOS-CSV',
                'data_timestamp' => $utc->format('Y-m-d H:i:s'),
            ];

            $floatCols = [
                'wind_spd_2m_kt',
                'wind_gustav_10m_kt',
                'wind_spdx_2m_kt',
                'wind_spd_10m_kt',
                'wind_peak_10m_kt',
                'at_5m_c',
                'dp_5m_c',
                'rh_5m',
                'sr_6m_j_mncm2',
                'qnh_1m_mb',
                'qfe_1m_mb',
                'bplow_1m_mb',
                'pp_1h_mm',
                'pp_6h_mm',
                'sr_6m_w_m2',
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

            foreach (['wind_dir_2m', 'wind_dir_10m', 'wind_dirccw_10m', 'wind_dircw_10m'] as $intCol) {
                if (! isset($map[$intCol])) {
                    continue;
                }
                $val = trim((string) ($row[$map[$intCol]] ?? ''));
                if ($val !== '' && is_numeric($val)) {
                    $attrs[$intCol] = (int) round((float) $val);
                }
            }

            $prepared = $this->preparePayload($attrs);
            DataAwos::updateOrCreate(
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
            'wind_spd_10m_kt' => ['wind_spd_10m_kt', 'ws_10m', 'wind_spd_10m', 'ff_10m'],
            'wind_dir_10m' => ['wind_dir_10m', 'wd_10m', 'dd_10m'],
            'wind_gustav_10m_kt' => ['wind_gustav_10m_kt', 'gust_10m', 'wind_gust'],
            'wind_peak_10m_kt' => ['wind_peak_10m_kt', 'peak_10m', 'wind_peak'],
            'wind_dirccw_10m' => ['wind_dirccw_10m', 'dir_ccw', 'wd_min'],
            'wind_dircw_10m' => ['wind_dircw_10m', 'dir_cw', 'wd_max'],
            'wind_spd_2m_kt' => ['wind_spd_2m_kt', 'ws_2m', 'wind_spd_2m'],
            'wind_dir_2m' => ['wind_dir_2m', 'wd_2m'],
            'wind_spdx_2m_kt' => ['wind_spdx_2m_kt', 'ws_max_2m'],
            'at_5m_c' => ['at_5m_c', 'at_5m', 'temp', 'tt'],
            'dp_5m_c' => ['dp_5m_c', 'dp_5m', 'dewpoint', 'td'],
            'rh_5m' => ['rh_5m', 'rh', 'humidity'],
            'qnh_1m_mb' => ['qnh_1m_mb', 'qnh', 'pressure_qnh'],
            'qfe_1m_mb' => ['qfe_1m_mb', 'qfe', 'pressure_qfe'],
            'bplow_1m_mb' => ['bplow_1m_mb', 'bplow'],
            'pp_1h_mm' => ['pp_1h_mm', 'pp_1h', 'rain_1h'],
            'pp_6h_mm' => ['pp_6h_mm', 'pp_6h', 'rain_6h'],
            'sr_6m_w_m2' => ['sr_6m_w_m2', 'sr_w_m2', 'solar_w'],
            'sr_6m_j_mncm2' => ['sr_6m_j_mncm2', 'sr_j_cm2', 'solar_j'],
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
            if (Schema::hasColumn('settings', $key)) {
                $val = DB::table('settings')->value($key);

                return ($val !== null && $val !== '') ? $val : $default;
            }
            if (Schema::hasColumn('settings', 'key') && Schema::hasColumn('settings', 'value')) {
                $val = DB::table('settings')->where('setting_name', $key)->value('setting_value');

                return ($val !== null && $val !== '') ? $val : $default;
            }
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
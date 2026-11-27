<?php

namespace App\Services\AwsMaritim;

use App\Models\DataAwsMaritim;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AwsMaritimService
{
    public const DEFAULT_STATION_ID = '3000000038';
    public const DEFAULT_ENDPOINT = 'http://202.90.199.132/aws-new/data/station/latest/3000000038';

    /**
     * Daftar 16 kolom data fisik persis sesuai migration 2025_02_17_040343_create_data_aws_maritim_table.php.
     */
    public const DB_COLUMNS = [
        'idaws',
        'waktu',
        'windspeed',
        'winddir',
        'temp',
        'rh',
        'pressure',
        'rain',
        'solrad',
        'netrad',
        'watertemp',
        'waterlevel',
        'ta_min',
        'ta_max',
        'pancilevel',
        'pancitemp',
    ];

    public function stationMeta(): array
    {
        return [
            'wmo_id' => config('services.bmkg.wmo_id', '96001'),
            'icao' => config('services.bmkg.icao', 'WITN'),
            'default_idaws' => (string) $this->readSetting('awsmaritim_station_id', self::DEFAULT_STATION_ID),
            'name' => 'Stasiun Meteorologi Maritim Sabang — Selat Malaka / Laut Andaman',
            'utc_diff' => (int) config('services.bmkg.utc_diff', 7),
        ];
    }

    public function windSourceUnit(): string
    {
        $unit = strtolower((string) $this->readSetting('awsmaritim_wind_unit', 'ms'));

        return in_array($unit, ['kt', 'ms'], true) ? $unit : 'ms';
    }

    /**
     * Whitelist & normalisasi payload sebelum disimpan ke tabel data_aws_maritim.
     */
    public function preparePayload(array $data): array
    {
        $data['idaws'] = ! empty($data['idaws'])
            ? trim((string) $data['idaws'])
            : self::DEFAULT_STATION_ID;

        if (isset($data['winddir']) && $data['winddir'] !== null && (int) round((float) $data['winddir']) === 360) {
            $data['winddir'] = 0.0;
        }

        return array_intersect_key($data, array_flip(self::DB_COLUMNS));
    }

    /**
     * Evaluasi Quality Control (QC) in-memory khusus sensor AWS Maritim.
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

        // 1. Arah & Kecepatan Angin
        $dir = $d['winddir'] ?? null;
        if ($dir !== null && ($dir < 0 || $dir > 360)) {
            $addFlag('winddir', 'FAIL', "Arah angin ({$dir}°) di luar rentang 0–360°.");
        }

        $spd = $d['windspeed'] ?? null;
        if ($spd !== null) {
            if ($spd < 0 || $spd > 75) {
                $addFlag('windspeed', 'FAIL', "Kecepatan angin ({$spd}) di luar batas fisik sensor.");
            } elseif ($spd > 50) {
                $addFlag('windspeed', 'WARNING', "Kecepatan angin sangat tinggi ({$spd}) — indikasi gale/storm.");
            }
        }

        // 2. Suhu Udara, Min/Max, & RH
        $temp = $d['temp'] ?? null;
        if ($temp !== null) {
            if ($temp < -20 || $temp > 60) {
                $addFlag('temp', 'FAIL', "Suhu udara ({$temp}°C) di luar batas fisik.");
            } elseif ($temp < 10 || $temp > 45) {
                $addFlag('temp', 'WARNING', "Suhu udara ({$temp}°C) di luar rentang normal perairan tropis.");
            }
        }

        $taMin = $d['ta_min'] ?? null;
        $taMax = $d['ta_max'] ?? null;
        if ($taMin !== null && $taMax !== null && $taMin > $taMax) {
            $addFlag('ta_min', 'FAIL', "Suhu minimum ({$taMin}°C) lebih tinggi dari suhu maksimum ({$taMax}°C).");
        }

        $rh = $d['rh'] ?? null;
        if ($rh !== null && ($rh < 0 || $rh > 100)) {
            $addFlag('rh', 'FAIL', "Kelembapan relatif ({$rh}%) di luar rentang 0–100%.");
        }

        // 3. Tekanan Udara
        $press = $d['pressure'] ?? null;
        if ($press !== null) {
            if ($press < 850 || $press > 1060) {
                $addFlag('pressure', 'FAIL', "Tekanan udara ({$press} hPa) di luar rentang operasional.");
            } elseif ($press < 985 || $press > 1030) {
                $addFlag('pressure', 'WARNING', "Tekanan udara ({$press} hPa) menyimpang dari rata-rata maritim.");
            }
        }

        // 4. Curah Hujan & Radiasi
        $rain = $d['rain'] ?? null;
        if ($rain !== null && $rain < 0) {
            $addFlag('rain', 'FAIL', "Curah hujan bernilai negatif ({$rain} mm).");
        }

        $solrad = $d['solrad'] ?? null;
        if ($solrad !== null) {
            if ($solrad < 0) {
                $addFlag('solrad', 'FAIL', "Radiasi matahari bernilai negatif ({$solrad} W/m²).");
            } elseif ($solrad > 1500) {
                $addFlag('solrad', 'WARNING', "Radiasi matahari ({$solrad} W/m²) melebihi ambang 1500 W/m².");
            }
        }

        $netrad = $d['netrad'] ?? null;
        if ($netrad !== null && ($netrad < -500 || $netrad > 1200)) {
            $addFlag('netrad', 'WARNING', "Radiasi netto ({$netrad} W/m²) di luar rentang normal.");
        }

        // 5. Suhu Air Laut & Level Muka Air
        $wt = $d['watertemp'] ?? null;
        if ($wt !== null) {
            if ($wt < -2 || $wt > 45) {
                $addFlag('watertemp', 'FAIL', "Suhu air ({$wt}°C) di luar batas fisik.");
            } elseif ($wt < 22 || $wt > 35) {
                $addFlag('watertemp', 'WARNING', "Suhu air ({$wt}°C) di luar rentang normal perairan Sabang.");
            }
        }

        $wl = $d['waterlevel'] ?? null;
        if ($wl !== null && ($wl < -10 || $wl > 50)) {
            $addFlag('waterlevel', 'WARNING', "Ketinggian muka air ({$wl} m) berada pada nilai ekstrem.");
        }

        return [
            'status' => $severity,
            'flags' => $flags,
        ];
    }

    /**
     * Kesehatan telemetri per idaws (ONLINE <= 10m, DELAYED <= 30m, OFFLINE > 30m).
     */
    public function getDeviceStatuses(): array
    {
        $nowUtc = now('UTC');
        $devices = DataAwsMaritim::query()
            ->select('idaws')
            ->selectRaw('MAX(waktu) as latest_ts')
            ->selectRaw('MAX(created_at) as latest_ingested')
            ->selectRaw('COUNT(*) as total_records')
            ->groupBy('idaws')
            ->orderByDesc('latest_ts')
            ->get();

        return $devices->map(function ($row) use ($nowUtc) {
            $idaws = $row->idaws ?: self::DEFAULT_STATION_ID;
            $latestUtc = $row->latest_ts ? Carbon::parse($row->latest_ts, 'UTC') : null;
            $ageMinutes = $latestUtc ? (int) $latestUtc->diffInMinutes($nowUtc) : null;

            $status = match (true) {
                $ageMinutes === null => 'OFFLINE',
                $ageMinutes <= 10 => 'ONLINE',
                $ageMinutes <= 30 => 'DELAYED',
                default => 'OFFLINE',
            };

            return [
                'idaws' => $idaws,
                'status' => $status,
                'latest_utc' => $latestUtc?->format('Y-m-d H:i:s'),
                'age_minutes' => $ageMinutes,
                'total_records' => (int) $row->total_records,
            ];
        })->all();
    }

    /**
     * Tarik data terbaru dari server AWS Maritim BMKG dengan konfigurasi dinamis & whitelist kolom.
     */
    public function pullFromServer(): array
    {
        $configuredUrl = trim((string) $this->readSetting('awsmaritim_server_url', ''));
        $token = trim((string) $this->readSetting('awsmaritim_server_token', $this->readSetting('aws_server_token', '')));
        $url = $configuredUrl !== '' ? $configuredUrl : self::DEFAULT_ENDPOINT;

        $request = Http::withOptions(['verify' => false])->timeout(15);
        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $response = $request->get($url);
        if (! $response->successful()) {
            throw new \RuntimeException("Server AWS Maritim menolak permintaan (HTTP {$response->status()}).");
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new \RuntimeException('Respons server AWS Maritim bukan format JSON yang valid.');
        }

        $rows = isset($body['data']) && is_array($body['data'])
            ? (array_is_list($body['data']) ? $body['data'] : [$body['data']])
            : (array_is_list($body) ? $body : [$body]);

        $saved = 0;
        foreach ($rows as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawTime = $item['waktu'] ?? $item['data_timestamp'] ?? $item['timestamp'] ?? null;
            if (empty($rawTime)) {
                continue;
            }

            try {
                $utc = Carbon::parse((string) $rawTime, 'UTC')->utc()->second(0);
            } catch (\Throwable) {
                continue;
            }

            $item['waktu'] = $utc->format('Y-m-d H:i:s');
            $item['idaws'] = $item['idaws'] ?? $item['station_id'] ?? $item['device_id'] ?? self::DEFAULT_STATION_ID;

            $prepared = $this->preparePayload($item);

            DataAwsMaritim::updateOrCreate(
                [
                    'idaws' => $prepared['idaws'],
                    'waktu' => $prepared['waktu'],
                ],
                $prepared
            );
            $saved++;
        }

        if ($saved === 0) {
            throw new \RuntimeException('Tidak ada rekaman valid dengan kolom waktu pada payload server AWS Maritim.');
        }

        return ['saved' => $saved];
    }

    /**
     * Impor file CSV logger AWS Maritim ke 16 kolom fisik data_aws_maritim.
     */
    public function importCsvFile(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('File CSV AWS Maritim tidak dapat dibaca.');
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
        if (! isset($map['waktu'])) {
            fclose($handle);
            throw new \RuntimeException('Kolom waktu (waktu / timestamp / data_timestamp) tidak ditemukan pada CSV.');
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $rawTs = trim((string) ($row[$map['waktu']] ?? ''));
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
                'idaws' => isset($map['idaws']) && trim((string) ($row[$map['idaws']] ?? '')) !== ''
                    ? trim((string) ($row[$map['idaws']] ?? ''))
                    : self::DEFAULT_STATION_ID,
                'waktu' => $utc->format('Y-m-d H:i:s'),
            ];

            $floatCols = [
                'windspeed',
                'winddir',
                'temp',
                'rh',
                'pressure',
                'rain',
                'solrad',
                'netrad',
                'watertemp',
                'waterlevel',
                'ta_min',
                'ta_max',
                'pancilevel',
                'pancitemp',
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

            $prepared = $this->preparePayload($attrs);

            DataAwsMaritim::updateOrCreate(
                [
                    'idaws' => $prepared['idaws'],
                    'waktu' => $prepared['waktu'],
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
            'waktu' => ['waktu', 'waktu_utc', 'data_timestamp', 'timestamp', 'datetime', 'time'],
            'idaws' => ['idaws', 'station_id', 'device_id', 'device', 'station'],
            'windspeed' => ['windspeed', 'wind_speed', 'ff', 'ws'],
            'winddir' => ['winddir', 'wind_dir', 'dd', 'wd'],
            'temp' => ['temp', 'temperature', 't', 'tt', 'air_temp'],
            'rh' => ['rh', 'humidity', 'relative_humidity'],
            'pressure' => ['pressure', 'press', 'p', 'qff', 'mslp'],
            'rain' => ['rain', 'rainfall', 'rrr', 'ch'],
            'solrad' => ['solrad', 'solar_radiation', 'sr'],
            'netrad' => ['netrad', 'net_radiation', 'nr'],
            'watertemp' => ['watertemp', 'water_temp', 'wt', 'sst'],
            'waterlevel' => ['waterlevel', 'water_level', 'wl', 'tide'],
            'ta_min' => ['ta_min', 'tmin', 'tn'],
            'ta_max' => ['ta_max', 'tmax', 'tx'],
            'pancilevel' => ['pancilevel', 'panci_level', 'pan_level'],
            'pancitemp' => ['pancitemp', 'panci_temp', 'pan_temp'],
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

    private function readSetting(string $key, mixed $default = null): mixed
    {
        if (function_exists('setting')) {
            $val = setting($key);
            if ($val !== null && $val !== '') {
                return $val;
            }
        }

        try {
            if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'setting_name')) {
                $val = DB::table('settings')->where('setting_name', $key)->value('setting_value');

                return ($val !== null && $val !== '') ? $val : $default;
            }
        } catch (\Throwable) {
            return $default;
        }

        return $default;
    }
}
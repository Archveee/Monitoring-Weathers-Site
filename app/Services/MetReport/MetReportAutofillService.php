<?php

namespace App\Services\MetReport;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetReportAutofillService
{
    public function getDefaultIcao(): string
    {
        if (Schema::hasTable('settings')) {
            $setting = DB::table('settings')
                ->whereIn('key', ['station_icao', 'icao', 'icao_code'])
                ->value('setting_value');

            if (!empty($setting)) {
                return strtoupper(trim((string) $setting));
            }
        }

        return strtoupper((string) config('app.station_icao', 'WITN'));
    }

    public function getLatestData(?string $icao = null, ?string $targetTimeUtc = null): array
    {
        $resolvedIcao = strtoupper(trim($icao ?: $this->getDefaultIcao()));
        $target = $targetTimeUtc ? Carbon::parse($targetTimeUtc, 'UTC') : now('UTC');

        // 1. Prioritas utama: tabel data_awos
        if (Schema::hasTable('data_awos')) {
            $awos = $this->findNearestRecord('data_awos', $target);
            if ($awos) {
                return $this->mapRecord($awos, 'data_awos', $resolvedIcao, $target);
            }
        }

        // 2. Fallback: tabel data_sinoptik
        if (Schema::hasTable('data_sinoptik')) {
            $sinop = $this->findNearestRecord('data_sinoptik', $target);
            if ($sinop) {
                return $this->mapRecord($sinop, 'data_sinoptik', $resolvedIcao, $target);
            }
        }

        // 3. Fallback default jika kedua tabel kosong
        return [
            'source' => 'default',
            'source_timestamp' => null,
            'age_minutes' => null,
            'is_stale' => true,
            'icao' => $resolvedIcao,
            'report_type' => 'MET REPORT',
            'observed_at' => $target->format('dHi') . 'Z',
            'wind_dir' => '000',
            'wind_speed' => 0,
            'wind_gust' => null,
            'visibility' => 10000,
            'weather' => 'NSW',
            'clouds' => 'FEW018',
            'temperature' => 28.0,
            'dew_point' => 24.0,
            'qnh' => 1010.0,
            'qfe' => null,
            'trend' => 'NOSIG',
            'supplementary' => null,
        ];
    }

    private function findNearestRecord(string $table, Carbon $target): ?object
    {
        $timeColumn = $this->detectTimeColumn($table);

        if ($timeColumn) {
            return DB::table($table)
                ->where($timeColumn, '<=', $target->copy()->addMinutes(15))
                ->orderByDesc($timeColumn)
                ->first();
        }

        return DB::table($table)->orderByDesc('id')->first();
    }

    private function detectTimeColumn(string $table): ?string
    {
        foreach (['observed_at', 'waktu', 'timestamp', 'date_time', 'created_at'] as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }

        return null;
    }

    private function mapRecord(object $row, string $source, string $icao, Carbon $target): array
    {
        $rawTime = $row->observed_at ?? $row->waktu ?? $row->timestamp ?? $row->date_time ?? $row->created_at ?? null;
        $recordTime = $rawTime ? Carbon::parse($rawTime, 'UTC') : $target;
        $ageMinutes = (int) abs($target->diffInMinutes($recordTime));

        return [
            'source' => $source,
            'source_timestamp' => $recordTime->format('Y-m-d H:i') . ' UTC',
            'age_minutes' => $ageMinutes,
            'is_stale' => $ageMinutes > 60,
            'icao' => $icao,
            'report_type' => 'MET REPORT',
            'observed_at' => $recordTime->format('dHi') . 'Z',
            'wind_dir' => (string) ($row->wind_dir ?? $row->arah_angin ?? $row->dd ?? '000'),
            'wind_speed' => (int) ($row->wind_speed ?? $row->kecepatan_angin ?? $row->ff ?? 0),
            'wind_gust' => $row->wind_gust ?? $row->gust ?? null,
            'visibility' => (int) ($row->visibility ?? $row->vis ?? $row->jarak_pandang ?? 10000),
            'weather' => (string) ($row->weather ?? $row->cuaca ?? $row->ww ?? 'NSW'),
            'clouds' => (string) ($row->clouds ?? $row->awan ?? 'FEW018'),
            'temperature' => (float) ($row->temperature ?? $row->suhu ?? $row->tt ?? 28.0),
            'dew_point' => (float) ($row->dew_point ?? $row->titik_embun ?? $row->td ?? 24.0),
            'qnh' => (float) ($row->qnh ?? $row->tekanan_qnh ?? 1010.0),
            'qfe' => isset($row->qfe) ? (float) $row->qfe : (isset($row->tekanan_qfe) ? (float) $row->tekanan_qfe : null),
            'trend' => 'NOSIG',
            'supplementary' => null,
        ];
    }
}
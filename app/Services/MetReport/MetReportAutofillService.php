<?php

namespace App\Services\MetReport;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetReportAutofillService
{
    /**
     * Ambil data terbaru dari AWOS atau Sinoptik untuk autofill form MET REPORT.
     */
    public function getLatestData(string $icao = 'WITT'): array
    {
        $nowUtc = now('UTC');
        $default = [
            'source' => 'default',
            'icao' => strtoupper($icao),
            'report_type' => 'MET REPORT',
            'observed_at' => $nowUtc->format('dHi') . 'Z',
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
            'supplementary' => '',
        ];

        // 1. Cek tabel AWOS jika tersedia
        if (Schema::hasTable('awos')) {
            $awos = DB::table('awos')->latest('id')->first();
            if ($awos) {
                return array_merge($default, [
                    'source' => 'awos',
                    'wind_dir' => $awos->wind_dir ?? $awos->arah_angin ?? $default['wind_dir'],
                    'wind_speed' => $awos->wind_speed ?? $awos->kecepatan_angin ?? $default['wind_speed'],
                    'visibility' => $awos->visibility ?? $awos->visibilitas ?? $default['visibility'],
                    'temperature' => $awos->temperature ?? $awos->suhu ?? $default['temperature'],
                    'dew_point' => $awos->dew_point ?? $awos->titik_embun ?? $default['dew_point'],
                    'qnh' => $awos->qnh ?? $awos->tekanan_qnh ?? $default['qnh'],
                    'qfe' => $awos->qfe ?? $awos->tekanan_qfe ?? $default['qfe'],
                ]);
            }
        }

        // 2. Fallback ke tabel Sinoptik jika tersedia
        if (Schema::hasTable('sinoptiks')) {
            $synop = DB::table('sinoptiks')->latest('id')->first();
            if ($synop) {
                return array_merge($default, [
                    'source' => 'sinoptik',
                    'wind_dir' => $synop->wind_dir ?? $synop->dd ?? $default['wind_dir'],
                    'wind_speed' => $synop->wind_speed ?? $synop->ff ?? $default['wind_speed'],
                    'visibility' => $synop->visibility ?? $synop->vv ?? $default['visibility'],
                    'temperature' => $synop->temperature ?? $synop->tt ?? $default['temperature'],
                    'dew_point' => $synop->dew_point ?? $synop->td ?? $default['dew_point'],
                    'qnh' => $synop->qnh ?? $default['qnh'],
                ]);
            }
        }

        return $default;
    }
}
<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MetarComposer
{
    public function compose(?Carbon $targetUtc = null): ?array
    {
        $target = ($targetUtc ?? now('UTC'))->copy();

        $row = null;
        if (Schema::hasTable('data_awos')) {
            $row = DB::table('data_awos')->orderByDesc('id')->first();
        }
        if (!$row && Schema::hasTable('data_sinoptik')) {
            $row = DB::table('data_sinoptik')->orderByDesc('id')->first();
        }
        if (!$row) {
            return null;
        }

        $icao = strtoupper($this->getSetting(['station_icao', 'icao', 'icao_code'], 'WITN'));
        $heading = $this->getSetting(['gts_metar_heading'], 'SAID31');

        $dd = str_pad((string) ((int) ($row->wind_dir ?? $row->arah_angin ?? 0)), 3, '0', STR_PAD_LEFT);
        $ff = str_pad((string) ((int) ($row->wind_speed ?? $row->kecepatan_angin ?? 0)), 2, '0', STR_PAD_LEFT);
        $vis = (int) ($row->visibility ?? $row->vis ?? 9999);
        $visCode = $vis >= 10000 ? '9999' : str_pad((string) $vis, 4, '0', STR_PAD_LEFT);
        $wx = trim((string) ($row->weather ?? $row->cuaca ?? ''));
        $clouds = trim((string) ($row->clouds ?? $row->awan ?? 'FEW018'));
        $tt = str_pad((string) round((float) ($row->temperature ?? $row->suhu ?? 28)), 2, '0', STR_PAD_LEFT);
        $td = str_pad((string) round((float) ($row->dew_point ?? $row->titik_embun ?? 24)), 2, '0', STR_PAD_LEFT);
        $qnh = str_pad((string) round((float) ($row->qnh ?? $row->tekanan_qnh ?? 1010)), 4, '0', STR_PAD_LEFT);

        $parts = array_filter([
            'METAR',
            $icao,
            $target->format('dHi') . 'Z',
            "{$dd}{$ff}KT",
            $visCode,
            ($wx !== '' && strtoupper($wx) !== 'NSW') ? strtoupper($wx) : null,
            strtoupper($clouds),
            "{$tt}/{$td}",
            "Q{$qnh}",
            'NOSIG=',
        ]);

        return [
            'type' => 'METAR',
            'heading' => $heading,
            'message' => implode(' ', $parts),
            'observed_at' => $target,
        ];
    }

    private function getSetting(array $keys, string $fallback): string
    {
        if (Schema::hasTable('settings')) {
            $val = DB::table('settings')->whereIn('key', $keys)->value('setting_value');
            if (!empty($val)) {
                return trim((string) $val);
            }
        }

        return $fallback;
    }
}
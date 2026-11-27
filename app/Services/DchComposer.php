<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DchComposer
{
    public function compose(?Carbon $targetUtc = null): ?array
    {
        $target = ($targetUtc ?? now('UTC'))->copy();

        if (!Schema::hasTable('data_sinoptik')) {
            return null;
        }

        $wmoId = $this->getSetting(['station_wmo_id', 'wmo_id'], '96001');
        $heading = $this->getSetting(['gts_dch_heading'], 'CDID21');

        $rows = DB::table('data_sinoptik')
            ->whereDate('created_at', $target->toDateString())
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $tAvg = round((float) ($rows->avg('temperature') ?? $rows->avg('suhu') ?? 27.5), 1);
        $rhAvg = round((float) ($rows->avg('humidity') ?? $rows->avg('kelembapan') ?? 80.0), 0);
        $rain = round((float) ($rows->sum('rainfall') ?? $rows->sum('curah_hujan') ?? 0.0), 1);

        $message = sprintf(
            'DCH %s %s TAVG %.1f RHAVG %.0f RR %.1f=',
            $wmoId,
            $target->format('Ymd'),
            $tAvg,
            $rhAvg,
            $rain
        );

        return [
            'type' => 'DCH',
            'heading' => $heading,
            'message' => $message,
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
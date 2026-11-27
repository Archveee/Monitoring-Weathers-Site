<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WxrevComposer
{
    public function compose(?Carbon $targetUtc = null): ?array
    {
        $target = ($targetUtc ?? now('UTC'))->copy();

        if (!Schema::hasTable('data_sinoptik')) {
            return null;
        }

        $wmoId = $this->getSetting(['station_wmo_id', 'wmo_id'], '96001');
        $heading = $this->getSetting(['gts_wxrev_heading'], 'SXID21');

        $rows = DB::table('data_sinoptik')
            ->whereDate('created_at', $target->toDateString())
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $tMax = round((float) ($rows->max('temperature') ?? $rows->max('suhu') ?? 31.0), 1);
        $tMin = round((float) ($rows->min('temperature') ?? $rows->min('suhu') ?? 24.0), 1);
        $rain = round((float) ($rows->sum('rainfall') ?? $rows->sum('curah_hujan') ?? 0.0), 1);

        $message = sprintf(
            'WXREV %s %s TMAX %.1f TMIN %.1f RR %.1f=',
            $wmoId,
            $target->format('Ymd'),
            $tMax,
            $tMin,
            $rain
        );

        return [
            'type' => 'WXREV',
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
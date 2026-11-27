<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SinoptikComposer
{
    public function compose(?Carbon $targetUtc = null): ?array
    {
        $target = ($targetUtc ?? now('UTC'))->copy()->startOfHour();

        if (!Schema::hasTable('data_sinoptik')) {
            return null;
        }

        $row = DB::table('data_sinoptik')
            ->orderByDesc('id')
            ->first();

        if (!$row) {
            return null;
        }

        $wmoId =$this->getSetting(['station_wmo_id', 'wmo_id'], '96001');
        $heading =$this->getSetting(['gts_synop_heading'], 'SMID21');

        // Jika tabel sudah menyimpan kolom sandi SYNOP jadi, pakai langsung
        $existingSynop = trim((string) ($row->synop ?? $row->sandi_synop ?? $row->raw_message ?? ''));

        if ($existingSynop !== '') {
            $message =$existingSynop;
        } else {
            $yygg = $target->format('dH') . '4'; // 4 = wind in knots$dd = str_pad((string) round(((int) ($row->wind_dir ?? $row->dd ?? 0)) / 10), 2, '0', STR_PAD_LEFT);
            $ff = str_pad((string) ((int) ($row->wind_speed ?? $row->ff ?? 0)), 2, '0', STR_PAD_LEFT);
            $tt = $this->encodeTemp((float) ($row->temperature ?? $row->suhu ?? $row->tt ?? 28.0));
            $td = $this->encodeTemp((float) ($row->dew_point ?? $row->titik_embun ?? $row->td ?? 24.0));
            $pppp = $this->encodePressure((float) ($row->qff ?? $row->qnh ?? $row->tekanan ?? 1010.0));

            $message = sprintf(
                'AAXX %s %s 32997 /%s%s 1%s 2%s 4%s=',
                $yygg,
                $wmoId,$dd,
                $ff,$tt,
                $td,$pppp
            );
        }

        return [
            'type' => 'SYNOP',
            'heading' => $heading,
            'message' => $message,
            'observed_at' => $target,
        ];
    }

    private function encodeTemp(float $temp): string
    {
        $sign =$temp < 0 ? '1' : '0';
        $val = str_pad((string) round(abs($temp) * 10), 3, '0', STR_PAD_LEFT);

        return $sign .$val;
    }

    private function encodePressure(float $hpa): string
    {
        $val = (int) round($hpa * 10);

        return substr(str_pad((string) $val, 5, '0', STR_PAD_LEFT), -4);
    }

    private function getSetting(array $keys, string$fallback): string
    {
        if (Schema::hasTable('settings')) {
            $val = DB::table('settings')->whereIn('key',$keys)->value('setting_value');
            if (!empty($val)) {
                return trim((string) $val);
            }
        }

        return $fallback;
    }
}
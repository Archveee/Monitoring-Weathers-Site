<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DataSinoptik extends Model
{
    protected $table = 'data_sinoptik';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'data_timestamp' => 'datetime',
        'observer_id' => 'integer',
        'wind_dir_deg_dd' => 'integer',
        'wind_indicator_iw' => 'integer',
        'wind_speed_ff' => 'float',
        'visibility_vv' => 'integer',
        'weather_indicator_ix' => 'integer',
        'present_weather_ww' => 'integer',
        'past_weather_w1' => 'integer',
        'past_weather_w2' => 'integer',
        'pressure_reading_mb' => 'float',
        'pressure_temp_c' => 'float',
        'koreksi_pressure_qfe_mb_derived' => 'float',
        'koreksi_pressure_qff_mb_derived' => 'float',
        'pressure_qfe_mb_derived' => 'float',
        'pressure_qff_mb_derived' => 'float',
        'pressure_tend_3h_mb_ppp' => 'float',
        'pressure_tend_24h_mb_ppp' => 'float',
        'temp_drybulb_c_tttttt' => 'float',
        'temp_wetbulb_c' => 'float',
        'temp_dewpoint_c_tdtdtd' => 'float',
        'relative_humidity_pc' => 'integer',
        'temp_max_c_txtxtx' => 'float',
        'temp_min_c_tntntn' => 'float',
        'rainfall_indicator_ir' => 'integer',
        'rainfall_last_mm' => 'float',
        'rainfall_6h_rrr' => 'float',
        'rainfall_24h_rrrr' => 'float',
        'evaporation_eq_indicator_ie' => 'integer',
        'evaporation_24hours_mm_eee' => 'float',
        'solar_rad_24h_jcm2_f24' => 'float',
        'sunshine_h_sss' => 'float',
        'land_cond' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (auth()->check() && empty($model->created_by)) {$model->created_by = (string) auth()->id();
            }
            if (auth()->check()) {
                $model->updated_by = (string) auth()->id();
            }
        });

        static::updating(function (self $model): void {
            if (auth()->check()) {
                $model->updated_by = (string) auth()->id();
            }
        });
    }

    protected function rainfallLastMm(): Attribute
    {
        return Attribute::get(fn ($value) => $this->normalizeSentinelRain($value));
    }

    protected function rainfall6hRrr(): Attribute
    {
        return Attribute::get(fn ($value) => $this->normalizeSentinelRain($value));
    }

    protected function rainfall24hRrrr(): Attribute
    {
        return Attribute::get(fn ($value) => $this->normalizeSentinelRain($value));
    }

    private function normalizeSentinelRain(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        $floatVal = (float) $value;

        return match (true) {
            $floatVal === 0.0 => 0,
            $floatVal === 8888.0 => 8888,
            $floatVal === 9999.0 => 9999,
            default => round($floatVal, 1),
        };
    }

    public function isMainSynopHour(): bool
    {
        if (!$this->data_timestamp) {
            return false;
        }

        $hour = (int)$this->data_timestamp->copy()->timezone('UTC')->hour;

        return in_array($hour, [0, 3, 6, 9, 12, 15, 18, 21], true);
    }

    public function scopeMainSynopHours(Builder $query): Builder
    {
        return $query->whereRaw('HOUR(data_timestamp) IN (0, 3, 6, 9, 12, 15, 18, 21)');
    }

    public function scopeIntermediateHours(Builder $query): Builder
    {
        return $query->whereRaw('HOUR(data_timestamp) NOT IN (0, 3, 6, 9, 12, 15, 18, 21)');
    }
}
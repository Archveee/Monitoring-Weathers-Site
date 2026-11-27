<?php

namespace App\Models;

use App\Services\Aws\AwsService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DataAws extends Model
{
    protected $table = 'data_aws';

    protected $fillable = [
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

    protected function casts(): array
    {
        return [
            'data_timestamp' => 'datetime',
            'wind_dir_deg_dd' => 'integer',
            'wind_speed_ff' => 'float',
            'wind_speed_ff_maks' => 'float',
            'pressure_qfe_mb_derived' => 'float',
            'pressure_qff_mb_derived' => 'float',
            'temp_drybulb_c_tttttt' => 'float',
            'temp_wetbulb_c' => 'float',
            'temp_dewpoint_c_tdtdtd' => 'float',
            'relative_humidity_pc' => 'integer',
            'rainfall_last_mm' => 'float',
            'temp_min_c_txtxtx' => 'float',
            'temp_max_c_tntntn' => 'float',
        ];
    }

    protected function windSpeedKt(): Attribute
    {
        return Attribute::get(
            fn () => $this->wind_speed_ff !== null
                ? round($this->wind_speed_ff * 1.94384, 1)
                : null
        );
    }

    protected function windGustKt(): Attribute
    {
        return Attribute::get(
            fn () => $this->wind_speed_ff_maks !== null
                ? round($this->wind_speed_ff_maks * 1.94384, 1)
                : null
        );
    }

    protected function ingestionLagSeconds(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->data_timestamp || ! $this->created_at) {
                return null;
            }

            return max(0, $this->data_timestamp->diffInSeconds($this->created_at, false));
        });
    }

    protected function qcResult(): Attribute
    {
        return Attribute::get(
            fn () => app(AwsService::class)->evaluateQc($this->attributesToArray())
        );
    }

    public function isHourlySlot(): bool
    {
        if (! $this->data_timestamp) {
            return false;
        }

        return (int) $this->data_timestamp->copy()->timezone('UTC')->format('i') === 0;
    }

    public function isMainSynopHour(): bool
    {
        if (! $this->data_timestamp) {
            return false;
        }

        $hour = (int) $this->data_timestamp->copy()->timezone('UTC')->format('G');

        return in_array($hour, [0, 3, 6, 9, 12, 15, 18, 21], true);
    }
}
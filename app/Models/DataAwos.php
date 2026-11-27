<?php

namespace App\Models;

use App\Services\Awos\AwosService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DataAwos extends Model
{
    protected $table = 'data_awos';

    protected $fillable = [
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

    protected function casts(): array
    {
        return [
            'data_timestamp' => 'datetime',
            'wind_spd_2m_kt' => 'float',
            'wind_dir_2m' => 'integer',
            'wind_gustav_10m_kt' => 'float',
            'wind_spdx_2m_kt' => 'float',
            'wind_spd_10m_kt' => 'float',
            'wind_dir_10m' => 'integer',
            'wind_dirccw_10m' => 'integer',
            'wind_dircw_10m' => 'integer',
            'wind_peak_10m_kt' => 'float',
            'at_5m_c' => 'float',
            'dp_5m_c' => 'float',
            'rh_5m' => 'float',
            'sr_6m_j_mncm2' => 'float',
            'qnh_1m_mb' => 'float',
            'qfe_1m_mb' => 'float',
            'bplow_1m_mb' => 'float',
            'pp_1h_mm' => 'float',
            'pp_6h_mm' => 'float',
            'sr_6m_w_m2' => 'float',
        ];
    }

    protected function windSpeed10mMs(): Attribute
    {
        return Attribute::get(
            fn () => $this->wind_spd_10m_kt !== null
                ? round($this->wind_spd_10m_kt * 0.514444, 1)
                : null
        );
    }

    protected function windSpeed2mMs(): Attribute
    {
        return Attribute::get(
            fn () => $this->wind_spd_2m_kt !== null
                ? round($this->wind_spd_2m_kt * 0.514444, 1)
                : null
        );
    }

    protected function effectiveGust10mKt(): Attribute
    {
        return Attribute::get(
            fn () => $this->wind_gustav_10m_kt ?? $this->wind_peak_10m_kt
        );
    }

    protected function qnhInhg(): Attribute
    {
        return Attribute::get(
            fn () => $this->qnh_1m_mb !== null
                ? round($this->qnh_1m_mb / 33.8638867, 2)
                : null
        );
    }

    protected function qnhMetarCode(): Attribute
    {
        return Attribute::get(
            fn () => $this->qnh_1m_mb !== null
                ? 'Q' . str_pad((string) ((int) floor($this->qnh_1m_mb)), 4, '0', STR_PAD_LEFT)
                : null
        );
    }

    protected function dewPointSpread(): Attribute
    {
        return Attribute::get(
            fn () => ($this->at_5m_c !== null && $this->dp_5m_c !== null)
                ? round($this->at_5m_c - $this->dp_5m_c, 1)
                : null
        );
    }

    protected function windVariationCode(): Attribute
    {
        return Attribute::get(function () {
            if ($this->wind_dirccw_10m === null || $this->wind_dircw_10m === null) {
                return null;
            }

            $ccw = (($this->wind_dirccw_10m % 360) + 360) % 360;
            $cw = (($this->wind_dircw_10m % 360) + 360) % 360;
            $spread = ($cw - $ccw + 360) % 360;
            $spd = $this->wind_spd_10m_kt;

            if ($spread >= 180 || ($spread >= 60 && $spd !== null && $spd < 3.0)) {
                return 'VRB';
            }

            if ($spread >= 60 && $spread < 180) {
                return sprintf('%03dV%03d', $ccw, $cw);
            }

            return null;
        });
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
            fn () => app(AwosService::class)->evaluateQc($this->attributesToArray())
        );
    }

    public function isHourlySlot(): bool
    {
        return $this->data_timestamp
            ? (int) $this->data_timestamp->copy()->timezone('UTC')->format('i') === 0
            : false;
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
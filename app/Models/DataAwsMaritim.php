<?php

namespace App\Models;

use App\Services\AwsMaritim\AwsMaritimService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DataAwsMaritim extends Model
{
    protected $table = 'data_aws_maritim';

    protected $fillable = [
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

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'windspeed' => 'float',
            'winddir' => 'float',
            'temp' => 'float',
            'rh' => 'float',
            'pressure' => 'float',
            'rain' => 'float',
            'solrad' => 'float',
            'netrad' => 'float',
            'watertemp' => 'float',
            'waterlevel' => 'float',
            'ta_min' => 'float',
            'ta_max' => 'float',
            'pancilevel' => 'float',
            'pancitemp' => 'float',
        ];
    }

    /**
     * Kecepatan angin dalam knot (default sumber m/s sesuai standar AWS BMKG).
     */
    protected function windSpeedKt(): Attribute
    {
        return Attribute::get(function () {
            if ($this->windspeed === null) {
                return null;
            }

            $unit = app(AwsMaritimService::class)->windSourceUnit();

            return $unit === 'kt'
                ? round($this->windspeed, 1)
                : round($this->windspeed * 1.943844, 1);
        });
    }

    /**
     * Kecepatan angin dalam m/s.
     */
    protected function windSpeedMs(): Attribute
    {
        return Attribute::get(function () {
            if ($this->windspeed === null) {
                return null;
            }

            $unit = app(AwsMaritimService::class)->windSourceUnit();

            return $unit === 'kt'
                ? round($this->windspeed * 0.514444, 1)
                : round($this->windspeed, 1);
        });
    }

    /**
     * Skala Beaufort (0-12) dan deskripsi kondisi angin laut.
     */
    protected function beaufortScale(): Attribute
    {
        return Attribute::get(function () {
            $kt = $this->wind_speed_kt;
            if ($kt === null) {
                return null;
            }

            return match (true) {
                $kt < 1 => ['force' => 0, 'label' => 'Calm'],
                $kt < 4 => ['force' => 1, 'label' => 'Light Air'],
                $kt < 7 => ['force' => 2, 'label' => 'Light Breeze'],
                $kt < 11 => ['force' => 3, 'label' => 'Gentle Breeze'],
                $kt < 17 => ['force' => 4, 'label' => 'Moderate Breeze'],
                $kt < 22 => ['force' => 5, 'label' => 'Fresh Breeze'],
                $kt < 28 => ['force' => 6, 'label' => 'Strong Breeze'],
                $kt < 34 => ['force' => 7, 'label' => 'Near Gale'],
                $kt < 41 => ['force' => 8, 'label' => 'Gale'],
                $kt < 48 => ['force' => 9, 'label' => 'Strong Gale'],
                $kt < 56 => ['force' => 10, 'label' => 'Storm'],
                $kt < 64 => ['force' => 11, 'label' => 'Violent Storm'],
                default => ['force' => 12, 'label' => 'Hurricane'],
            };
        });
    }

    /**
     * Titik embun (Td) turunan menggunakan pendekatan Magnus dari temp & rh.
     */
    protected function dewPointC(): Attribute
    {
        return Attribute::get(function () {
            if ($this->temp === null || $this->rh === null || $this->rh <= 0 || $this->rh > 100) {
                return null;
            }

            $gamma = log($this->rh / 100.0) + ((17.62 * $this->temp) / (243.12 + $this->temp));

            return round((243.12 * $gamma) / (17.62 - $gamma), 1);
        });
    }

    /**
     * Selisih suhu udara dan suhu air laut (Ta - Tw) untuk indikasi stabilitas atmosfer laut.
     */
    protected function airWaterTempDiff(): Attribute
    {
        return Attribute::get(
            fn () => ($this->temp !== null && $this->watertemp !== null)
                ? round($this->temp - $this->watertemp, 1)
                : null
        );
    }

    protected function ingestionLagSeconds(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->waktu || ! $this->created_at) {
                return null;
            }

            return max(0, $this->waktu->diffInSeconds($this->created_at, false));
        });
    }

    protected function qcResult(): Attribute
    {
        return Attribute::get(
            fn () => app(AwsMaritimService::class)->evaluateQc($this->attributesToArray())
        );
    }

    public function isHourlySlot(): bool
    {
        return $this->waktu
            ? (int) $this->waktu->copy()->timezone('UTC')->format('i') === 0
            : false;
    }

    public function isMainSynopHour(): bool
    {
        if (! $this->waktu) {
            return false;
        }

        $hour = (int) $this->waktu->copy()->timezone('UTC')->format('G');

        return in_array($hour, [0, 3, 6, 9, 12, 15, 18, 21], true);
    }
}
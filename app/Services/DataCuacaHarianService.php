<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DataCuacaHarianService
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function getMonthlyData(?int $month = null, ?int $year = null): array
    {
        $now = CarbonImmutable::now('UTC');

        $month ??= $now->month;
        $year ??= $now->year;

        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('Bulan tidak valid.');
        }

        if ($year < 1900 || $year > 2100) {
            throw new InvalidArgumentException('Tahun tidak valid.');
        }

        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'UTC');
        $end = $start->addMonth();
        $daysInMonth = $start->daysInMonth;

        $temperatureRows = $this->dailyHourlyRows('temp_drybulb_c_tttttt', 1, $start, $end);
        $humidityRows = $this->dailyHourlyRows('relative_humidity_pc', 0, $start, $end);
        $pressureRows = $this->dailyPressureRows($start, $end);
        $windRows = $this->dailyWindRows($start, $end);
        $txRows = $this->dailyTxRows($start, $end);
        $tnRows = $this->dailyTnRows($start, $end);
        $rainRows = $this->dailyRainRows($start, $end);
        $windDirectionRows = $this->dailyDominantWindDirection($start, $end);
        $monthlyDominantDirection = $this->monthlyDominantWindDirection($start, $end);

        $days = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $start->setDay($day);
            $dateString = $date->toDateString();

            $temperature = $temperatureRows->get($dateString);
            $humidity = $humidityRows->get($dateString);
            $pressure = $pressureRows->get($dateString);
            $wind = $windRows->get($dateString);
            $txRow = $txRows->get($dateString);
            $tnRow = $tnRows->get($dateString);
            $rain = $rainRows->get($dateString);

            $directionGroup = $windDirectionRows->get($dateString);
            $dominantDirection = $directionGroup ? $directionGroup->first()->arah : null;

            $temperatureHourly = [];
            $humidityHourly = [];
            $pressureHourly = [];
            $windHourly = [];

            for ($hour = 0; $hour <= 23; $hour++) {
                $hourKey = 'jam_' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT);

                $temperatureHourly[] = $this->number($temperature?->{$hourKey}, 1);
                $humidityHourly[] = $this->number($humidity?->{$hourKey}, 0);
                $pressureHourly[] = $this->number($pressure?->{$hourKey}, 1);
                $windHourly[] = $wind ? ($wind->{$hourKey} ?? null) : null;
            }

            $days[] = [
                'date' => $dateString,
                'day' => $day,
                'day_label' => $date->locale('id')->translatedFormat('D d/m'),
                'weekday' => $date->dayOfWeekIso,
                'is_weekend' => $date->isWeekend(),
                'is_extreme' => false,
                'suhu' => [
                    'hourly' => $temperatureHourly,
                    'average' => $this->number($temperature?->rata_rata, 1),
                    'maximum' => $this->number($temperature?->maksimum, 1),
                    'minimum' => $this->number($temperature?->minimum, 1),
                ],
                'rh' => [
                    'hourly' => $humidityHourly,
                    'average' => $this->number($humidity?->rata_rata, 0),
                    'maximum' => $this->number($humidity?->maksimum, 0),
                    'minimum' => $this->number($humidity?->minimum, 0),
                ],
                'pressure' => [
                    'hourly' => $pressureHourly,
                    'qff_average' => $this->number($pressure?->qff_average, 1),
                    'qff_maximum' => $this->number($pressure?->qff_maximum, 1),
                    'qff_minimum' => $this->number($pressure?->qff_minimum, 1),
                    'qfe_average' => $this->number($pressure?->qfe_average, 1),
                    'qfe_maximum' => $this->number($pressure?->qfe_maximum, 1),
                    'qfe_minimum' => $this->number($pressure?->qfe_minimum, 1),
                ],
                'wind' => [
                    'hourly' => $windHourly,
                    'average' => $this->number($wind?->wind_speed_rata_rata, 0),
                    'maximum' => $this->number($wind?->wind_speed_maksimum, 1),
                    'minimum' => $this->number($wind?->wind_speed_minimum, 1),
                    'dominant_direction' => is_numeric($dominantDirection) ? (int) $dominantDirection : null,
                ],
                'tx_tn' => [
                    'tx' => $this->number($txRow?->suhu_maksimum, 1),
                    'tn' => $this->number($tnRow?->suhu_minimum, 1),
                ],
                'rain' => [
                    'rr' => $this->number($rain?->rainfall_24h_rrrr, 1),
                    'evaporation' => $this->number($rain?->evaporation_24hours_mm_eee, 1),
                    'sunshine_hours' => $this->number($rain?->sunshine_h_sss, 1),
                    'sunshine_percent' => $this->number($rain?->sunshine_h_sss_percent, 0),
                ],
            ];
        }

        $temperatureAverages = $this->values($days, 'suhu.average');
        $humidityAverages = $this->values($days, 'rh.average');
        $qffAverages = $this->values($days, 'pressure.qff_average');
        $qfeAverages = $this->values($days, 'pressure.qfe_average');
        $txValues = $this->values($days, 'tx_tn.tx');
        $tnValues = $this->values($days, 'tx_tn.tn');
        $rainValues = $this->values($days, 'rain.rr');
        $evaporationValues = $this->values($days, 'rain.evaporation');
        $sunshineValues = $this->values($days, 'rain.sunshine_hours');
        $windAverages = $this->values($days, 'wind.average');
        $windMaximums = $this->values($days, 'wind.maximum');
        $windMinimums = $this->values($days, 'wind.minimum');

        $temperatureMaximums = $this->values($days, 'suhu.maximum');
        $temperatureMinimums = $this->values($days, 'suhu.minimum');
        $humidityMaximums = $this->values($days, 'rh.maximum');
        $humidityMinimums = $this->values($days, 'rh.minimum');
        $qffMaximums = $this->values($days, 'pressure.qff_maximum');
        $qffMinimums = $this->values($days, 'pressure.qff_minimum');
        $qfeMaximums = $this->values($days, 'pressure.qfe_maximum');
        $qfeMinimums = $this->values($days, 'pressure.qfe_minimum');

        $rainTotal = count($rainValues) > 0 ? round(array_sum($rainValues), 1) : null;
        $rainyDays = count($rainValues) > 0
            ? count(array_filter($rainValues, fn ($value) => $value > 0))
            : null;

        $summary = [
            'temperature_average' => $this->average($temperatureAverages, 1),
            'tx_highest' => $this->maximum($txValues),
            'tn_lowest' => $this->minimum($tnValues),
            'relative_humidity_average' => $this->average($humidityAverages, 0),
            'pressure_qff_average' => $this->average($qffAverages, 1),
            'pressure_qfe_average' => $this->average($qfeAverages, 1),
            'rainfall_total' => $rainTotal,
            'rainy_days' => $rainyDays,
        ];

        $highestRain = $this->maximum($rainValues);
        $highestWind = $this->maximum($windMaximums);

        foreach ($days as &$row) {
            $row['is_extreme'] =
                $this->sameValue($row['tx_tn']['tx'], $summary['tx_highest'])
                || $this->sameValue($row['tx_tn']['tn'], $summary['tn_lowest'])
                || $this->sameValue($row['rain']['rr'], $highestRain)
                || $this->sameValue($row['wind']['maximum'], $highestWind);
        }
        unset($row);

        $footer = [
            'suhu' => [
                'average' => $this->average($temperatureAverages, 1),
                'maximum' => $this->maximum($temperatureMaximums),
                'minimum' => $this->minimum($temperatureMinimums),
            ],
            'rh' => [
                'average' => $this->average($humidityAverages, 0),
                'maximum' => $this->maximum($humidityMaximums),
                'minimum' => $this->minimum($humidityMinimums),
            ],
            'pressure' => [
                'qff_average' => $this->average($qffAverages, 1),
                'qff_maximum' => $this->maximum($qffMaximums),
                'qff_minimum' => $this->minimum($qffMinimums),
                'qfe_average' => $this->average($qfeAverages, 1),
                'qfe_maximum' => $this->maximum($qfeMaximums),
                'qfe_minimum' => $this->minimum($qfeMinimums),
            ],
            'wind' => [
                'average' => $this->average($windAverages, 0),
                'maximum' => $this->maximum($windMaximums),
                'minimum' => $this->minimum($windMinimums),
                'dominant_direction' => is_numeric($monthlyDominantDirection) ? (int) $monthlyDominantDirection : null,
            ],
            'tx_tn' => [
                'tx' => $summary['tx_highest'],
                'tn' => $summary['tn_lowest'],
            ],
            'rain' => [
                'rainfall_total' => $rainTotal,
                'rainfall_maximum' => $highestRain,
                'rainy_days' => $rainyDays,
                'evaporation_total' => count($evaporationValues) > 0 ? round(array_sum($evaporationValues), 1) : null,
                'sunshine_total' => count($sunshineValues) > 0 ? round(array_sum($sunshineValues), 1) : null,
            ],
        ];

        return [
            'filter' => [
                'month' => $month,
                'year' => $year,
                'month_label' => self::MONTHS[$month],
                'days_in_month' => $daysInMonth,
                'timezone' => 'UTC',
            ],
            'summary' => $summary,
            'footer' => $footer,
            'days' => $days,
            'generated_at' => CarbonImmutable::now('UTC')->toIso8601String(),
        ];
    }

    private function dailyHourlyRows(string $field, int $precision, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $query = DB::table('data_sinoptik')
            ->selectRaw('MIN(id) AS id, DATE(data_timestamp) AS tanggal');

        foreach (range(0, 23) as $hour) {
            $alias = 'jam_' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
            $query->selectRaw("MAX(CASE WHEN HOUR(data_timestamp) = {$hour} THEN {$field} END) AS {$alias}");
        }

        $query->selectRaw("
            ROUND(AVG({$field}), {$precision}) AS rata_rata,
            MAX({$field}) AS maksimum,
            MIN({$field}) AS minimum
        ");

        return $query
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(data_timestamp)')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyPressureRows(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $query = DB::table('data_sinoptik')
            ->selectRaw('MIN(id) AS id, DATE(data_timestamp) AS tanggal');

        foreach (range(0, 23) as $hour) {
            $alias = 'jam_' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
            $query->selectRaw("MAX(CASE WHEN HOUR(data_timestamp) = {$hour} THEN pressure_qff_mb_derived END) AS {$alias}");
        }

        $query->selectRaw('
            ROUND(AVG(pressure_qff_mb_derived), 1) AS qff_average,
            MAX(pressure_qff_mb_derived) AS qff_maximum,
            MIN(pressure_qff_mb_derived) AS qff_minimum,
            ROUND(AVG(pressure_qfe_mb_derived), 1) AS qfe_average,
            MAX(pressure_qfe_mb_derived) AS qfe_maximum,
            MIN(pressure_qfe_mb_derived) AS qfe_minimum
        ');

        return $query
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(data_timestamp)')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyWindRows(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $query = DB::table('data_sinoptik')
            ->selectRaw('MIN(id) AS id, DATE(data_timestamp) AS tanggal');

        foreach (range(0, 23) as $hour) {
            $alias = 'jam_' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
            $query->selectRaw("MAX(CASE WHEN HOUR(data_timestamp) = {$hour} THEN CONCAT(wind_dir_deg_dd, '/', wind_speed_ff) END) AS {$alias}");
        }

        $query->selectRaw('
            ROUND(AVG(wind_speed_ff), 0) AS wind_speed_rata_rata,
            MAX(wind_speed_ff) AS wind_speed_maksimum,
            MIN(wind_speed_ff) AS wind_speed_minimum
        ');

        return $query
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(data_timestamp)')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyTxRows(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return DB::table('data_sinoptik')
            ->selectRaw('DATE(data_timestamp) AS tanggal, MAX(temp_max_c_txtxtx) AS suhu_maksimum')
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(data_timestamp)')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyTnRows(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return DB::table('data_sinoptik')
            ->selectRaw('DATE(DATE_SUB(data_timestamp, INTERVAL 1 DAY)) AS tanggal, MIN(temp_min_c_tntntn) AS suhu_minimum')
            ->where('data_timestamp', '>=', $start->addDay()->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->addDay()->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(DATE_SUB(data_timestamp, INTERVAL 1 DAY))')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyRainRows(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $rainExpression = '
            CASE
                WHEN rainfall_24h_rrrr IS NULL THEN 0
                WHEN rainfall_24h_rrrr IN (8888, 9999) THEN NULL
                ELSE rainfall_24h_rrrr
            END
        ';

        return DB::table('data_sinoptik')
            ->selectRaw("
                MIN(id) AS id,
                DATE(DATE_SUB(data_timestamp, INTERVAL 1 DAY)) AS tanggal,
                MAX({$rainExpression}) AS rainfall_24h_rrrr,
                MAX(IFNULL(evaporation_24hours_mm_eee, 0)) AS evaporation_24hours_mm_eee,
                MAX(IFNULL(sunshine_h_sss, 0)) AS sunshine_h_sss,
                LEAST(ROUND(MAX(IFNULL(sunshine_h_sss, 0)) / 8 * 100), 100) AS sunshine_h_sss_percent
            ")
            ->where('data_timestamp', '>=', $start->addDay()->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->addDay()->format('Y-m-d H:i:s'))
            ->groupByRaw('DATE(DATE_SUB(data_timestamp, INTERVAL 1 DAY))')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');
    }

    private function dailyDominantWindDirection(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return DB::table('data_sinoptik')
            ->selectRaw('DATE(data_timestamp) AS tanggal, wind_dir_deg_dd AS arah, COUNT(*) AS frekuensi')
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->whereNotNull('wind_dir_deg_dd')
            ->whereBetween('wind_dir_deg_dd', [0, 360])
            ->where('wind_speed_ff', '>', 0)
            ->groupByRaw('DATE(data_timestamp), wind_dir_deg_dd')
            ->orderBy('tanggal')
            ->orderByDesc('frekuensi')
            ->orderBy('arah')
            ->get()
            ->groupBy('tanggal');
    }

    private function monthlyDominantWindDirection(CarbonImmutable $start, CarbonImmutable $end): mixed
    {
        return DB::table('data_sinoptik')
            ->selectRaw('wind_dir_deg_dd AS arah, COUNT(*) AS frekuensi')
            ->where('data_timestamp', '>=', $start->format('Y-m-d H:i:s'))
            ->where('data_timestamp', '<', $end->format('Y-m-d H:i:s'))
            ->whereNotNull('wind_dir_deg_dd')
            ->whereBetween('wind_dir_deg_dd', [0, 360])
            ->where('wind_speed_ff', '>', 0)
            ->groupBy('wind_dir_deg_dd')
            ->orderByDesc('frekuensi')
            ->orderBy('arah')
            ->value('arah');
    }

    private function number(mixed $value, int $precision = 1): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        return round((float) $value, $precision);
    }

    private function values(array $rows, string $path): array
    {
        $values = [];

        foreach ($rows as $row) {
            $value = data_get($row, $path);
            if ($value !== null && is_numeric($value)) {
                $values[] = (float) $value;
            }
        }

        return $values;
    }

    private function average(array $values, int $precision = 1): ?float
    {
        if (count($values) === 0) {
            return null;
        }

        return round(array_sum($values) / count($values), $precision);
    }

    private function maximum(array $values): ?float
    {
        return count($values) > 0 ? (float) max($values) : null;
    }

    private function minimum(array $values): ?float
    {
        return count($values) > 0 ? (float) min($values) : null;
    }

    private function sameValue(?float $value, ?float $reference): bool
    {
        if ($value === null || $reference === null) {
            return false;
        }

        return abs($value - $reference) < 0.000001;
    }
}
<?php

namespace App\Services\Taf;

use Carbon\Carbon;

class TafParserService
{
    /**
     * Parse raw TAF menjadi struktur terformat (header + base + change groups).
     */
    public function parseTaf(string $rawTaf, ?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ?? now('UTC'))->copy()->utc();
        $clean = trim(preg_replace('/\s+/', ' ', strtoupper($rawTaf)));
        $clean = rtrim($clean, '=');

        $isCorrection = (bool) preg_match('/\b(COR|AMD)\b/', $clean);
        $isInvalid = (bool) preg_match('/\b(NIL|CNL)\b/', $clean) || !str_contains($clean, 'TAF');

        // Ambil periode validitas DDHH/DDHH
        $validFrom = null;
        $validTo = null;
        if (preg_match('/\b(\d{2})(\d{2})\/(\d{2})(\d{2})\b/', $clean, $m)) {
            [$validFrom, $validTo] = $this->resolveCrossMonthPeriod(
                (int) $m[1], (int) $m[2],
                (int) $m[3], (int) $m[4],
                $ref
            );
        } else {
            $isInvalid = true;
        }

        // Pecah grup perubahan: BECMG, TEMPO, INTER, FMxxxxxx, PROB30/40 (opsional diikuti TEMPO/INTER)
        $pattern = '/(?=\b(?:BECMG|TEMPO|INTER|FM\d{6}|PROB[34]0(?:\s+(?:TEMPO|INTER))?)\b)/';
        $segments = preg_split($pattern, $clean, -1, PREG_SPLIT_NO_EMPTY);

        $baseRaw = array_shift($segments) ?? '';
        $groups = [
            [
                'type' => 'BASE',
                'raw' => trim($baseRaw),
                'valid_from' => $validFrom,
                'valid_to' => $validTo,
                'elements' => $this->parseWeatherElements($baseRaw),
            ],
        ];

        foreach ($segments as $seg) {
            $seg = trim($seg);
            $type = 'UNKNOWN';
            $gFrom = $validFrom;
            $gTo = $validTo;

            if (preg_match('/^(PROB[34]0\s+(?:TEMPO|INTER)|BECMG|TEMPO|INTER|PROB[34]0)\b/', $seg, $tm)) {
                $type = preg_replace('/\s+/', ' ', $tm[1]);
                if (preg_match('/\b(\d{2})(\d{2})\/(\d{2})(\d{2})\b/', $seg, $dm)) {
                    [$gFrom, $gTo] = $this->resolveCrossMonthPeriod(
                        (int) $dm[1], (int) $dm[2],
                        (int) $dm[3], (int) $dm[4],
                        $validFrom ?? $ref
                    );
                }
            } elseif (preg_match('/^FM(\d{2})(\d{2})(\d{2})\b/', $seg, $fm)) {
                $type = 'FM';
                $gFrom = $this->resolveSingleDate((int) $fm[1], (int) $fm[2], (int) $fm[3], $validFrom ?? $ref);
                $gTo = $validTo;
            }

            $groups[] = [
                'type' => $type,
                'raw' => $seg,
                'valid_from' => $gFrom,
                'valid_to' => $gTo,
                'elements' => $this->parseWeatherElements($seg),
            ];
        }

        return [
            'raw' => $clean,
            'isCorrection' => $isCorrection,
            'isInvalid' => $isInvalid,
            'valid_from' => $validFrom,
            'valid_to' => $validTo,
            'groups' => $groups,
        ];
    }

    /**
     * Parse raw METAR/SPECI menjadi struktur observasi.
     */
    public function parseObservation(string $rawObs, ?Carbon $referenceDate = null): array
    {
        $ref = ($referenceDate ?? now('UTC'))->copy()->utc();
        $clean = trim(preg_replace('/\s+/', ' ', strtoupper($rawObs)));
        $clean = rtrim($clean, '=');

        $type = str_starts_with($clean, 'SPECI') ? 'SPECI' : 'METAR';
        $isCorrection = (bool) preg_match('/\bCOR\b/', $clean);
        $isInvalid = (bool) preg_match('/\bNIL\b/', $clean);

        $observedAt = null;
        if (preg_match('/\b(\d{2})(\d{2})(\d{2})Z\b/', $clean, $m)) {
            $observedAt = $this->resolveSingleDate((int) $m[1], (int) $m[2], (int) $m[3], $ref);
        } else {
            $isInvalid = true;
        }

        return [
            'raw' => $clean,
            'type' => $type,
            'isCorrection' => $isCorrection,
            'isInvalid' => $isInvalid,
            'observed_at' => $observedAt,
            'elements' => $this->parseWeatherElements($clean),
        ];
    }

    /**
     * FIX P0: Resolusi tanggal lintas bulan (DDHH/DDHH) + penanganan jam 24.
     */
    public function resolveCrossMonthPeriod(
        int $startDay,
        int $startHour,
        int $endDay,
        int $endHour,
        Carbon $ref
    ): array {
        $start = $this->buildCarbonDayHour($ref->year, $ref->month, $startDay, $startHour);

        // Jika selisih dengan tanggal referensi > 15 hari, sesuaikan bulan
        if ($start->diffInDays($ref, false) > 15) {
            $start->addMonthNoOverflow();
        } elseif ($ref->diffInDays($start, false) > 15) {
            $start->subMonthNoOverflow();
        }

        $endMonth = $start->month;
        $endYear = $start->year;

        // Lintas bulan jika endDay < startDay
        if ($endDay < $startDay) {
            $nextMonth = $start->copy()->startOfMonth()->addMonth();
            $endMonth = $nextMonth->month;
            $endYear = $nextMonth->year;
        }

        $end = $this->buildCarbonDayHour($endYear, $endMonth, $endDay, $endHour);

        return [$start, $end];
    }

    private function resolveSingleDate(int $day, int $hour, int $minute, Carbon $ref): Carbon
    {
        $dt = Carbon::create($ref->year, $ref->month, 1, 0, 0, 0, 'UTC')
            ->addDays($day - 1)
            ->setTime($hour, $minute, 0);

        if ($dt->diffInDays($ref, false) > 15) {
            $dt->addMonthNoOverflow();
        } elseif ($ref->diffInDays($dt, false) > 15) {
            $dt->subMonthNoOverflow();
        }

        return $dt;
    }

    private function buildCarbonDayHour(int $year, int $month, int $day, int $hour): Carbon
    {
        $extraDay = 0;
        if ($hour === 24) {
            $hour = 0;
            $extraDay = 1;
        }

        return Carbon::create($year, $month, 1, 0, 0, 0, 'UTC')
            ->addDays($day - 1 + $extraDay)
            ->setTime($hour, 0, 0);
    }

    /**
     * Ekstrak 7 parameter cuaca utama dari segmen TAF atau METAR/SPECI.
     */
    public function parseWeatherElements(string $segment): array
    {
        $windDir = null;
        $windSpeed = null;
        $windGust = null;
        $visibility = null;
        $weather = [];
        $clouds = [];

        // 1. Angin (contoh: 24012G22KT, VRB03KT, 00000KT)
        if (preg_match('/\b(VRB|\d{3})(\d{2,3})(?:G(\d{2,3}))?KT\b/', $segment, $w)) {
            $windDir = $w[1] === 'VRB' ? 'VRB' : (int) $w[1];
            $windSpeed = (int) $w[2];
            $windGust = isset($w[3]) && $w[3] !== '' ? (int) $w[3] : null;
        }

        // 2. Visibility (CAVOK = 10000m, atau 4 digit meter)
        if (preg_match('/\bCAVOK\b/', $segment)) {
            $visibility = 10000;
        } elseif (preg_match('/\b(\d{4})\b/', $segment, $v)) {
            // Pastikan bukan bagian dari DDHH/DDHH atau waktu
            $visibility = (int) $v[1];
        }

        // 3. Weather / Precipitation
        if (preg_match_all('/\b(\+|-|VC)?(MI|PR|BC|DR|BL|SH|TS|FZ)?(DZ|RA|SN|SG|IC|PL|GR|GS|UP|BR|FG|FU|VA|DU|SA|HZ|PO|SQ|FC|SS|DS)+\b/', $segment, $wx)) {
            $weather = array_values(array_unique($wx[0]));
        }

        // 4. Clouds (FEW, SCT, BKN, OVC, VV + ketinggian dalam ratusan kaki)
        if (preg_match_all('/\b(FEW|SCT|BKN|OVC|VV)(\d{3})(CB|TCU)?\b/', $segment, $cl, PREG_SET_ORDER)) {
            foreach ($cl as $c) {
                $clouds[] = [
                    'cover' => $c[1],
                    'height_ft' => ((int) $c[2]) * 100,
                    'type' => $c[3] ?? null,
                ];
            }
        }

        return [
            'wind_dir' => $windDir,
            'wind_speed' => $windSpeed,
            'wind_gust' => $windGust,
            'visibility' => $visibility,
            'weather' => $weather,
            'clouds' => $clouds,
            'ceiling_ft' => $this->extractCeiling($clouds),
        ];
    }

    /**
     * FIX P0: Ceiling HANYA dihitung dari lapisan BKN, OVC, atau VV terendah.
     * FEW dan SCT tidak termasuk ceiling.
     */
    public function extractCeiling(array $clouds): ?int
    {
        $ceilingLayers = array_filter(
            $clouds,
            fn (array $c) => in_array($c['cover'], ['BKN', 'OVC', 'VV'], true)
        );

        if (empty($ceilingLayers)) {
            return null;
        }

        return min(array_column($ceilingLayers, 'height_ft'));
    }
}
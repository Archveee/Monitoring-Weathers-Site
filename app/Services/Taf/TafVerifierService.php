<?php

namespace App\Services\Taf;

use Carbon\Carbon;

class TafVerifierService
{
    /**
     * Pilih observasi terbaik pada satu slot waktu dengan prioritas COR yang konsisten.
     * Prioritas: SPECI COR (4) > SPECI (3) > METAR COR (2) > METAR (1), lalu timestamp terbaru.
     */
    public function selectBestObservation(array $observations): ?array
    {
        $valid = array_filter($observations, fn (array $o) => !($o['isInvalid'] ?? false));
        if (empty($valid)) {
            return null;
        }

        usort($valid, function (array $a, array $b) {
            $prioA = $this->observationPriority($a);
            $prioB = $this->observationPriority($b);

            if ($prioA !== $prioB) {
                return $prioB <=> $prioA;
            }

            $timeA = $a['observed_at'] instanceof Carbon ? $a['observed_at']->timestamp : 0;
            $timeB = $b['observed_at'] instanceof Carbon ? $b['observed_at']->timestamp : 0;

            return $timeB <=> $timeA;
        });

        return $valid[0];
    }

    private function observationPriority(array $obs): int
    {
        $isSpeci = ($obs['type'] ?? 'METAR') === 'SPECI';
        $isCor = (bool) ($obs['isCorrection'] ?? false);

        return match (true) {
            $isSpeci && $isCor => 4,
            $isSpeci => 3,
            !$isSpeci && $isCor => 2,
            default => 1,
        };
    }

    /**
     * Evaluasi 7 parameter (arah angin, kecepatan angin, gust, visibility, precipitation, cloud, ceiling).
     * Mengembalikan skor boolean (1 = sesuai, 0 = meleset, null = tidak berlaku/NA).
     */
    public function scoreSlot(array $forecastElements, array $obsElements): array
    {
        return [
            'wind_dir' => $this->scoreWindDirection($forecastElements, $obsElements),
            'wind_speed' => $this->scoreWindSpeed($forecastElements['wind_speed'], $obsElements['wind_speed']),
            'wind_gust' => $this->scoreWindGust($forecastElements['wind_gust'], $obsElements['wind_gust']),
            'visibility' => $this->scoreVisibility($forecastElements['visibility'], $obsElements['visibility']),
            'precipitation' => $this->scorePrecipitation($forecastElements['weather'], $obsElements['weather']),
            'cloud' => $this->scoreCloud($forecastElements['clouds'], $obsElements['clouds']),
            'ceiling' => $this->scoreCeiling($forecastElements['ceiling_ft'], $obsElements['ceiling_ft']),
        ];
    }

    private function scoreWindDirection(array $fc, array $obs): ?int
    {
        if ($fc['wind_dir'] === null || $obs['wind_dir'] === null) {
            return null;
        }
        // Toleransi ICAO: jika kecepatan angin <= 5 KT atau VRB, arah angin dianggap sesuai
        if (($obs['wind_speed'] ?? 0) <= 5 || $fc['wind_dir'] === 'VRB' || $obs['wind_dir'] === 'VRB') {
            return 1;
        }

        $diff = abs((int) $fc['wind_dir'] - (int) $obs['wind_dir']);
        $diff = min($diff, 360 - $diff);

        return $diff <= 30 ? 1 : 0;
    }

    private function scoreWindSpeed(?int $fcSpeed, ?int $obsSpeed): ?int
    {
        if ($fcSpeed === null || $obsSpeed === null) {
            return null;
        }

        return abs($fcSpeed - $obsSpeed) <= 5 ? 1 : 0;
    }

    private function scoreWindGust(?int $fcGust, ?int $obsGust): ?int
    {
        if ($fcGust === null && $obsGust === null) {
            return null;
        }
        if ($fcGust === null || $obsGust === null) {
            return 0;
        }

        return abs($fcGust - $obsGust) <= 10 ? 1 : 0;
    }

    private function scoreVisibility(?int $fcVis, ?int $obsVis): ?int
    {
        if ($fcVis === null || $obsVis === null) {
            return null;
        }
        // Keduanya >= 5000m dianggap sesuai
        if ($fcVis >= 5000 && $obsVis >= 5000) {
            return 1;
        }

        return abs($fcVis - $obsVis) <= ($obsVis * 0.3) ? 1 : 0;
    }

    private function scorePrecipitation(array $fcWx, array $obsWx): int
    {
        $hasFc = $this->hasPrecipitation($fcWx);
        $hasObs = $this->hasPrecipitation($obsWx);

        return $hasFc === $hasObs ? 1 : 0;
    }

    private function hasPrecipitation(array $wxList): bool
    {
        foreach ($wxList as $wx) {
            if (preg_match('/(DZ|RA|SN|SG|IC|PL|GR|GS|TS|SH)/', $wx)) {
                return true;
            }
        }
        return false;
    }

    private function scoreCloud(array $fcClouds, array $obsClouds): int
    {
        $fcHasSig = !empty($fcClouds);
        $obsHasSig = !empty($obsClouds);

        if (!$fcHasSig && !$obsHasSig) {
            return 1;
        }
        if ($fcHasSig !== $obsHasSig) {
            return 0;
        }

        return $fcClouds[0]['cover'] === $obsClouds[0]['cover'] ? 1 : 0;
    }

    private function scoreCeiling(?int $fcCeiling, ?int $obsCeiling): ?int
    {
        if ($fcCeiling === null && $obsCeiling === null) {
            return 1;
        }
        if ($fcCeiling === null || $obsCeiling === null) {
            return 0;
        }
        // Toleransi ceiling: +/- 200 ft jika < 1000 ft, atau +/- 30% jika >= 1000 ft
        $tolerance = $obsCeiling < 1000 ? 200 : ($obsCeiling * 0.3);

        return abs($fcCeiling - $obsCeiling) <= $tolerance ? 1 : 0;
    }
}
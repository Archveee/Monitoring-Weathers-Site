<?php

namespace App\Http\Controllers;

use App\Services\DataCuacaHarianService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataCuacaHarianController extends Controller
{
    public function __construct(
        private readonly DataCuacaHarianService $service
    ) {}

    public function index(Request $request)
    {
        [$month, $year] = $this->validatedFilters($request);

        $payload = $this->service->getMonthlyData($month, $year);

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return view('dch.index', [
            'payload' => $payload,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$month, $year] = $this->validatedFilters($request);

        $payload = $this->service->getMonthlyData($month, $year);
        $filename = sprintf('DCH-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($payload): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");

            $headers = [
                'Tanggal',
                'TT Rata-rata', 'TT Maksimum', 'TT Minimum',
                'RH Rata-rata', 'RH Maksimum', 'RH Minimum',
                'QFF Rata-rata', 'QFF Maksimum', 'QFF Minimum',
                'QFE Rata-rata', 'QFE Maksimum', 'QFE Minimum',
                'Angin Rata-rata', 'Angin Maksimum', 'Angin Minimum', 'Arah Angin Dominan',
                'TX', 'TN',
                'Curah Hujan RR', 'Penguapan', 'Penyinaran', 'Penyinaran Persen',
            ];

            fputcsv($output, $headers, ',', '"', '');

            foreach ($payload['days'] as $day) {
                fputcsv($output, [
                    $day['date'],
                    $day['suhu']['average'],
                    $day['suhu']['maximum'],
                    $day['suhu']['minimum'],
                    $day['rh']['average'],
                    $day['rh']['maximum'],
                    $day['rh']['minimum'],
                    $day['pressure']['qff_average'],
                    $day['pressure']['qff_maximum'],
                    $day['pressure']['qff_minimum'],
                    $day['pressure']['qfe_average'],
                    $day['pressure']['qfe_maximum'],
                    $day['pressure']['qfe_minimum'],
                    $day['wind']['average'],
                    $day['wind']['maximum'],
                    $day['wind']['minimum'],
                    $day['wind']['dominant_direction'],
                    $day['tx_tn']['tx'],
                    $day['tx_tn']['tn'],
                    $day['rain']['rr'],
                    $day['rain']['evaporation'],
                    $day['rain']['sunshine_hours'],
                    $day['rain']['sunshine_percent'],
                ], ',', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
        ]);

        $now = CarbonImmutable::now('UTC');

        return [
            isset($validated['month']) ? (int) $validated['month'] : $now->month,
            isset($validated['year']) ? (int) $validated['year'] : $now->year,
        ];
    }
}
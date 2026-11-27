<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TafVerificationController extends Controller
{
    public function index(): View
    {
        return view('taf-verification.index');
    }

    public function scrape(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'icao' => ['nullable', 'string', 'max:4'],
            'date' => ['nullable', 'date'],
        ]);

        return response()->json([
            'status' => 'ok',
            'icao' => strtoupper($validated['icao'] ?? 'WITN'),
            'date' => $validated['date'] ?? now('UTC')->toDateString(),
            'taf' => '',
            'metars' => [],
            'message' => 'Endpoint scrape siap dihubungkan ke sumber TAF/METAR.',
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'taf' => ['required', 'string'],
            'metars' => ['required', 'string'],
        ]);

        $metarLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $validated['metars']))
        ));

        return response()->json([
            'status' => 'ok',
            'taf' => trim($validated['taf']),
            'total_metar' => count($metarLines),
            'results' => [],
        ]);
    }

    public function export(Request $request): Response
    {
        $rows = [
            ['Waktu (UTC)', 'METAR', 'Status Verifikasi'],
        ];

        $csv = '';
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn ($v) => '"' . str_replace('"', '""', $v) . '"', $row)) . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="taf-verification-' . now('UTC')->format('Ymd') . '.csv"',
        ]);
    }
}
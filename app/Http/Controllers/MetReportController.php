<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateMetReportRequest;
use App\Services\MetReport\MetReportAutofillService;
use App\Services\MetReport\MetReportImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MetReportController extends Controller
{
    public function __construct(
        private readonly MetReportAutofillService $autofillService,
        private readonly MetReportImageService $imageService,
    ) {}

    public function index()
    {
        return view('met-report.index', [
            'defaultIcao' => 'WITT',
        ]);
    }

    /**
     * Endpoint AJAX untuk autofill form dari data AWOS/Sinoptik terbaru.
     */
    public function autofill(Request $request): JsonResponse
    {
        $icao = strtoupper((string) $request->query('icao', 'WITT'));
        $data = $this->autofillService->getLatestData($icao);

        return response()->json([
            'status' => 'ok',
            'data' => $data,
        ]);
    }

    /**
     * Generate teks atau gambar PNG MET REPORT.
     * Jika request mengirim output=image, langsung download PNG; selain itu kembalikan JSON preview.
     */
    public function generate(GenerateMetReportRequest $request): JsonResponse|BinaryFileResponse
    {
        $data = $request->validated();
        $formattedText = $this->imageService->formatReportText($data);

        if ($request->input('output') === 'image') {
            $filePath = $this->imageService->generateCardImage($data, $formattedText);

            return response()
                ->download($filePath, basename($filePath))
                ->deleteFileAfterSend(true);
        }

        return response()->json([
            'status' => 'ok',
            'data' => [
                'formatted_text' => $formattedText,
            ],
        ]);
    }
}
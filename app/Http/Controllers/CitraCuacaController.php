<?php

namespace App\Http\Controllers;

use App\Services\WeatherImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class CitraCuacaController extends Controller
{
    public function index(WeatherImageService $service): View
    {
        return view('visualisasi.citra-cuaca', [
            'gallery' => $service->getGallery(),
        ]);
    }

    public function refresh(WeatherImageService $service): JsonResponse
    {
        $result = $service->fetchAll();

        return response()->json([
            'status' => 'ok',
            'summary' => $result,
            'gallery' => $service->getGallery(),
        ]);
    }
}
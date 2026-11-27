<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMonitoringService $service
    ) {}

    public function index()
    {
        return view('dashboard.index', [
            'observerState' => $this->service->getObserverDutyState(),
            'gtsMatrix' => $this->service->getGtsMatrixData(),
            'sinoptikMatrix' => $this->service->getSinoptikMatrixData(),
            'equipments' => $this->service->getEquipmentMonitoringData(),
        ]);
    }

    public function gtsMatrix(): JsonResponse
    {
        return response()->json($this->service->getGtsMatrixData());
    }

    public function syncGtsMatrix(): JsonResponse
    {
        try {
            $this->service->syncGtsMatrix();

            return response()->json([
                'message' => 'Matriks pengiriman GTS berhasil disinkronkan.',
                'data' => $this->service->getGtsMatrixData(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Gagal sinkronisasi GTS: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function sinoptikMatrix(): JsonResponse
    {
        return response()->json($this->service->getSinoptikMatrixData());
    }

    public function syncSinoptikMatrix(): JsonResponse
    {
        try {
            $this->service->syncSinoptikMatrix();

            return response()->json([
                'message' => 'Matriks sinoptik diperbarui dari bmkgsatu',
                'data' => $this->service->getSinoptikMatrixData(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Gagal sinkronisasi Sinoptik: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function equipmentMonitoring(): JsonResponse
    {
        return response()->json([
            'items' => $this->service->getEquipmentMonitoringData(),
        ]);
    }

    public function storeObserverDuty(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'observer_id' => ['required'],
        ]);

        $this->service->storeCurrentObserver($validated['observer_id']);

        return response()->json([
            'message' => 'Terima Kasih — Nama observer on duty sudah disimpan.',
            'state' => $this->service->getObserverDutyState(),
        ]);
    }
}
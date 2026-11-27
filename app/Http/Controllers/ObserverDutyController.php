<?php

namespace App\Http\Controllers;

use App\Models\ObserverDuty;
use App\Services\Dashboard\DashboardMonitoringService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ObserverDutyController extends Controller
{
    public function __construct(
        private readonly DashboardMonitoringService $dashboardService
    ) {}

    public function index(Request $request)
    {
        $state = $this->dashboardService->getObserverDutyState();
        $observers = $state['observers'] ?? [];

        $month = $request->string('month')->trim()->toString();
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = CarbonImmutable::now('UTC')->format('Y-m');
        }

        $observerFilter = $request->string('observer_id')->trim()->toString();

        $startOfMonth = CarbonImmutable::createFromFormat('Y-m', $month, 'UTC')->startOfMonth();
        $endOfMonth = $startOfMonth->endOfMonth();

        $query = ObserverDuty::query()
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderByDesc('date');

        if ($observerFilter !== '') {
            $obsId = (int) $observerFilter;
            $query->where(function ($q) use ($obsId) {
                $q->where('observer_1', $obsId)
                  ->orWhere('observer_2', $obsId);
            });
        }

        $duties = $query->paginate(31)->withQueryString();

        // Ringkasan bulan terpilih
        $allMonthDuties = ObserverDuty::query()
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get();

        $stats = [
            'total_days' => $allMonthDuties->count(),
            'complete_days' => $allMonthDuties->filter(fn ($d) => $d->observer_1 && $d->observer_2)->count(),
            'shift1_filled' => $allMonthDuties->whereNotNull('observer_1')->count(),
            'shift2_filled' => $allMonthDuties->whereNotNull('observer_2')->count(),
        ];

        return view('operasional.observer-duty.index', [
            'state' => $state,
            'observers' => $observers,
            'duties' => $duties,
            'month' => $month,
            'observerFilter' => $observerFilter,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'observer_1' => ['nullable', 'integer'],
            'observer_2' => ['nullable', 'integer'],
        ]);

        if (empty($validated['observer_1']) && empty($validated['observer_2'])) {
            return back()
                ->withInput()
                ->withErrors(['observer_1' => 'Pilih minimal satu observer (Periode 1 atau Periode 2).']);
        }

        ObserverDuty::updateOrCreate(
            ['date' => $validated['date']],
            [
                'observer_1' => $validated['observer_1'] ?: null,
                'observer_2' => $validated['observer_2'] ?: null,
            ]
        );

        return redirect()
            ->route('app.ops.observer', ['month' => substr($validated['date'], 0, 7)])
            ->with('success', 'Data Observer on Duty berhasil disimpan.');
    }

    public function update(Request $request, ObserverDuty $observerDuty): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'observer_1' => ['nullable', 'integer'],
            'observer_2' => ['nullable', 'integer'],
        ]);

        if (empty($validated['observer_1']) && empty($validated['observer_2'])) {
            return back()
                ->withInput()
                ->withErrors(['observer_1' => 'Pilih minimal satu observer (Periode 1 atau Periode 2).']);
        }

        $observerDuty->update([
            'date' => $validated['date'],
            'observer_1' => $validated['observer_1'] ?: null,
            'observer_2' => $validated['observer_2'] ?: null,
        ]);

        return redirect()
            ->route('app.ops.observer', ['month' => substr($validated['date'], 0, 7)])
            ->with('success', 'Data Observer on Duty berhasil diperbarui.');
    }

    public function destroy(ObserverDuty $observerDuty): RedirectResponse
    {
        $month = substr((string) $observerDuty->date, 0, 7);
        $observerDuty->delete();

        return redirect()
            ->route('app.ops.observer', ['month' => $month])
            ->with('success', 'Data Observer on Duty berhasil dihapus.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $state = $this->dashboardService->getObserverDutyState();
        $observers = $state['observers'] ?? [];

        $month = $request->string('month')->trim()->toString();
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = CarbonImmutable::now('UTC')->format('Y-m');
        }

        $startOfMonth = CarbonImmutable::createFromFormat('Y-m', $month, 'UTC')->startOfMonth();
        $endOfMonth = $startOfMonth->endOfMonth();

        $rows = ObserverDuty::query()
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('date')
            ->get();

        $filename = "observer-on-duty-{$month}.csv";

        return response()->streamDownload(function () use ($rows, $observers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal (UTC)', 'Periode 1 (00:00-11:59 UTC)', 'Periode 2 (12:00-23:59 UTC)', 'Status']);

            foreach ($rows as $row) {
                $obs1 = $row->observer_1 ? ($observers[(string) $row->observer_1] ?? "Observer #{$row->observer_1}") : '-';
                $obs2 = $row->observer_2 ? ($observers[(string) $row->observer_2] ?? "Observer #{$row->observer_2}") : '-';
                $status = ($row->observer_1 && $row->observer_2) ? 'Lengkap' : 'Belum Lengkap';

                fputcsv($handle, [$row->date, $obs1, $obs2, $status]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
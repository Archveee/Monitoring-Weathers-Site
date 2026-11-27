<?php

namespace App\Http\Controllers;

use App\Http\Requests\Gts\StoreUpdateGtsMessageRequest;
use App\Models\GtsMessage;
use App\Services\Gts\GtsMessageService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GtsMessageController extends Controller
{
    public function __construct(
        private readonly GtsMessageService $gtsService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'all')->toString();
        $type = $request->string('type', 'all')->toString();
        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();
        $q = trim($request->string('q')->toString());
        $perPage = in_array((int) $request->input('per_page', 24), [12, 24, 48, 96], true)
            ? (int) $request->input('per_page', 24)
            : 24;

        $nowUtc = now('UTC');
        $todayStart = $nowUtc->copy()->startOfDay();
        $todayEnd = $nowUtc->copy()->endOfDay();

        $query = GtsMessage::query();

        match ($tab) {
            'sent' => $query->where('is_sent', true),
            'pending' => $query->where(fn ($sub) => $sub->where('is_sent', false)->orWhereNull('is_sent')),
            'today' => $query->whereBetween('timestamp_data', [$todayStart, $todayEnd]),
            '7days' => $query->where('timestamp_data', '>=', $nowUtc->copy()->subDays(7)),
            default => null,
        };

        if ($type !== 'all' && $type !== '') {
            $label = GtsMessage::TYPE_LABELS[$type] ?? $type;
            $query->where(function ($sub) use ($type, $label) {
                $sub->where('type_message', $type)
                    ->orWhere('type_message', $label);
            });
        }

        if ($startDate !== '') {
            $query->where('timestamp_data', '>=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('timestamp_data', '<=', $endDate . ' 23:59:59');
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('sandi_gts', 'like', "%{$q}%")
                    ->orWhere('type_message', 'like', "%{$q}%")
                    ->orWhere('timestamp_data', 'like', "%{$q}%");
            });
        }

        $messages = $query->orderByDesc('timestamp_data')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all' => GtsMessage::count(),
            'sent' => GtsMessage::where('is_sent', true)->count(),
            'pending' => GtsMessage::where(fn ($sub) => $sub->where('is_sent', false)->orWhereNull('is_sent'))->count(),
            'today' => GtsMessage::whereBetween('timestamp_data', [$todayStart, $todayEnd])->count(),
            '7days' => GtsMessage::where('timestamp_data', '>=', $nowUtc->copy()->subDays(7))->count(),
        ];

        $todaySent = GtsMessage::whereBetween('timestamp_data', [$todayStart, $todayEnd])
            ->where('is_sent', true)
            ->count();

        $todayPending = GtsMessage::whereBetween('timestamp_data', [$todayStart, $todayEnd])
            ->where(fn ($sub) => $sub->where('is_sent', false)->orWhereNull('is_sent'))
            ->count();

        $todaySynop = GtsMessage::whereBetween('timestamp_data', [$todayStart, $todayEnd])
            ->whereIn('type_message', ['1', 'SINOPTIK'])
            ->count();

        $todayMetar = GtsMessage::whereBetween('timestamp_data', [$todayStart, $todayEnd])
            ->whereIn('type_message', ['4', 'METAR'])
            ->count();

        $recentUnsentIds = GtsMessage::where(fn ($sub) => $sub->where('is_sent', false)->orWhereNull('is_sent'))
            ->where('timestamp_data', '>=', $nowUtc->copy()->subDays(2))
            ->pluck('id');

        $failedCount = $recentUnsentIds->filter(fn ($id) => Cache::has("gts_last_error_{$id}"))->count();

        $latestSent = GtsMessage::where('is_sent', true)
            ->whereNotNull('timestamp_sent_data')
            ->orderByDesc('timestamp_sent_data')
            ->first();

        return view('gts-messages.index', [
            'messages' => $messages,
            'counts' => $counts,
            'kpis' => [
                'today_total' => $counts['today'],
                'today_target' => 36, // 8 SYNOP + 24 METAR + 4 TAF
                'today_sent' => $todaySent,
                'today_pending' => $todayPending,
                'today_synop' => $todaySynop,
                'today_metar' => $todayMetar,
                'failed_count' => $failedCount,
                'latest_sent_utc' => $latestSent?->timestamp_sent_data
                    ? $latestSent->timestamp_sent_data->copy()->timezone('UTC')->format('H:i') . ' UTC'
                    : null,
            ],
            'bulletinTypes' => GtsMessageService::BULLETIN_TYPES,
            'station' => $this->gtsService->stationMeta(),
            'filters' => [
                'tab' => $tab,
                'type' => $type,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'q' => $q,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $defaultTime = $request->filled('timestamp_data')
            ? $request->string('timestamp_data')->toString()
            : now('UTC')->startOfHour()->format('Y-m-d H:i:00');

        $gtsMessage = new GtsMessage([
            'type_message' => $request->string('type', '1')->toString(),
            'timestamp_data' => $defaultTime,
            'is_sent' => false,
        ]);

        return view('gts-messages.create', [
            'gtsMessage' => $gtsMessage,
            'bulletinTypes' => GtsMessageService::BULLETIN_TYPES,
            'station' => $this->gtsService->stationMeta(),
        ]);
    }

    public function store(StoreUpdateGtsMessageRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $utc = Carbon::parse($validated['timestamp_data'], 'UTC');

        $message = GtsMessage::create([
            'type_message' => $validated['type_message'],
            'timestamp_data' => $utc->format('Y-m-d H:i:s'),
            'sandi_gts' => $this->gtsService->normalizeBulletin($validated['sandi_gts'], $validated['type_message'], $utc),
            'is_sent' => false,
        ]);

        if ($request->boolean('send_immediately')) {
            try {
                $this->gtsService->dispatchMessage($message);

                return redirect()
                    ->route('app.ops.gts')
                    ->with('success', "Bulletin {$message->type_label} berhasil disimpan dan dikirim ke BMKG Satu.");
            } catch (\Throwable $e) {
                return redirect()
                    ->route('app.ops.gts')
                    ->with('error', "Bulletin tersimpan sebagai PENDING, namun pengiriman gagal: {$e->getMessage()}");
            }
        }

        return redirect()
            ->route('app.ops.gts')
            ->with('success', "Bulletin {$message->type_label} berhasil disimpan ke antrian GTS.");
    }

    public function edit(GtsMessage $gtsMessage): View
    {
        return view('gts-messages.edit', [
            'gtsMessage' => $gtsMessage,
            'bulletinTypes' => GtsMessageService::BULLETIN_TYPES,
            'station' => $this->gtsService->stationMeta(),
        ]);
    }

    public function update(StoreUpdateGtsMessageRequest $request, GtsMessage $gtsMessage): RedirectResponse
    {
        $validated = $request->validated();
        $utc = Carbon::parse($validated['timestamp_data'], 'UTC');

        $gtsMessage->update([
            'type_message' => $validated['type_message'],
            'timestamp_data' => $utc->format('Y-m-d H:i:s'),
            'sandi_gts' => $this->gtsService->normalizeBulletin($validated['sandi_gts'], $validated['type_message'], $utc),
        ]);

        Cache::forget("gts_last_error_{$gtsMessage->id}");

        if ($request->boolean('send_immediately')) {
            try {
                $this->gtsService->dispatchMessage($gtsMessage);

                return redirect()
                    ->route('app.ops.gts')
                    ->with('success', "Bulletin {$gtsMessage->type_label} berhasil diperbarui dan dikirim ulang.");
            } catch (\Throwable $e) {
                return redirect()
                    ->route('app.ops.gts')
                    ->with('error', "Bulletin diperbarui, namun pengiriman gagal: {$e->getMessage()}");
            }
        }

        return redirect()
            ->route('app.ops.gts')
            ->with('success', "Bulletin {$gtsMessage->type_label} berhasil diperbarui.");
    }

    public function destroy(GtsMessage $gtsMessage): RedirectResponse
    {
        Cache::forget("gts_last_error_{$gtsMessage->id}");
        $gtsMessage->delete();

        return redirect()
            ->route('app.ops.gts')
            ->with('success', 'Pesan GTS berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids', []), 'is_numeric');
        if (count($ids) > 0) {
            foreach ($ids as $id) {
                Cache::forget("gts_last_error_{$id}");
            }
            GtsMessage::whereIn('id', $ids)->delete();
        }

        return redirect()
            ->route('app.ops.gts')
            ->with('success', count($ids) . ' pesan GTS berhasil dihapus.');
    }

    public function composeAuto(Request $request): JsonResponse
    {
        $request->validate([
            'type_message' => ['required', 'string'],
            'timestamp_data' => ['required', 'date'],
        ]);

        try {
            $utc = Carbon::parse($request->input('timestamp_data'), 'UTC')->utc()->second(0);
            $sandi = $this->gtsService->composeFromStationData(
                $request->string('type_message')->toString(),
                $utc
            );

            return response()->json([
                'sandi_gts' => $sandi,
                'message' => 'Sandi berhasil di-generate dari data pengamatan stasiun.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function sendNow(GtsMessage $gtsMessage): JsonResponse
    {
        try {
            $res = $this->gtsService->dispatchMessage($gtsMessage);

            return response()->json([
                'message' => "Bulletin {$gtsMessage->type_label} berhasil dikirim ke BMKG Satu ({$res['sent_at']} UTC).",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function sendPending(): JsonResponse
    {
        try {
            $res = $this->gtsService->dispatchAllPending();

            if ($res['sent'] === 0 && $res['failed'] === 0) {
                return response()->json(['message' => 'Tidak ada antrian bulletin pending dalam 24 jam terakhir.']);
            }

            return response()->json([
                'message' => "Pengiriman selesai: {$res['sent']} terkirim, {$res['failed']} gagal.",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function syncServer(): JsonResponse
    {
        try {
            $this->gtsService->syncFromServer();

            return response()->json([
                'message' => 'Sinkronisasi bulletin GTS dari BMKG Satu berhasil dijalankan.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = GtsMessage::query()->orderByDesc('timestamp_data');

        if ($request->filled('start_date')) {
            $query->where('timestamp_data', '>=', $request->string('start_date')->toString() . ' 00:00:00');
        }
        if ($request->filled('end_date')) {
            $query->where('timestamp_data', '<=', $request->string('end_date')->toString() . ' 23:59:59');
        }

        $filename = 'gts_messages_96001_' . now('UTC')->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'id',
                'type_code',
                'bulletin_type',
                'wmo_heading',
                'timestamp_data_utc',
                'timestamp_sent_utc',
                'latency_minutes',
                'is_sent',
                'sandi_gts',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->type_message,
                        $r->type_label,
                        $r->wmo_heading,
                        $r->timestamp_data?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->timestamp_sent_data?->copy()->timezone('UTC')->format('Y-m-d H:i:s'),
                        $r->latency_minutes,
                        $r->is_sent ? 1 : 0,
                        preg_replace('/\s+/', ' ', trim((string) $r->sandi_gts)),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportTxt(Request $request): StreamedResponse
    {
        $query = GtsMessage::query()->orderByDesc('timestamp_data')->limit(200);

        if ($request->filled('start_date')) {
            $query->where('timestamp_data', '>=', $request->string('start_date')->toString() . ' 00:00:00');
        }
        if ($request->filled('end_date')) {
            $query->where('timestamp_data', '<=', $request->string('end_date')->toString() . ' 23:59:59');
        }

        $filename = 'gts_bulletins_WITT_' . now('UTC')->format('Ymd_His') . '.txt';

        return response()->streamDownload(function () use ($query) {
            foreach ($query->get() as $row) {
                echo "ZCZC\r\n";
                echo trim((string) $row->sandi_gts) . "\r\n";
                echo "NNNN\r\n\r\n";
            }
        }, $filename, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
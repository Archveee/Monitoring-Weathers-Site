<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class GtsMessage extends Model
{
    protected $table = 'gts_messages';

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'timestamp_data' => 'datetime',
            'timestamp_sent_data' => 'datetime',
            'is_sent' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $actor = Auth::user()?->name ?? (Auth::id() ? (string) Auth::id() : null);

            if ($actor !== null && empty($model->created_by)) {
                $model->created_by = $actor;
            }
            if ($actor !== null && empty($model->updated_by)) {
                $model->updated_by = $actor;
            }
        });

        static::updating(function (self $model): void {
            $actor = Auth::user()?->name ?? (Auth::id() ? (string) Auth::id() : null);

            if ($actor !== null) {
                $model->updated_by = $actor;
            }
        });
    }

    public const TYPE_LABELS = [
        '1' => 'SINOPTIK',
        '4' => 'METAR',
        '5' => 'SPECI',
        '6' => 'TAF',
        '7' => 'CLIMAT',
        '8' => 'WXREV',
        '53' => 'DCH',
    ];

    /**
     * Label nama bulletin dari kode type_message (1, 4, 5, 6, 7, 8, 53) maupun teks.
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(function () {
            $raw = strtoupper(trim((string) $this->type_message));
            if ($raw === '') {
                return 'UNKNOWN';
            }

            return self::TYPE_LABELS[$raw] ?? $raw;
        });
    }

    /**
     * Ekstrak baris pertama WMO Heading (misal: SMID01 WITT 171200).
     */
    protected function wmoHeading(): Attribute
    {
        return Attribute::get(function () {
            $text = trim((string) $this->sandi_gts);
            if ($text === '') {
                return '—';
            }

            $lines = preg_split('/\r\n|\r|\n/', $text);
            $first = trim((string) ($lines[0] ?? ''));

            if (preg_match('/^[A-Z]{4}\d{2}\s+[A-Z]{4}\s+\d{6}/', $first)) {
                return $first;
            }

            return 'TANPA HEADER WMO';
        });
    }

    /**
     * Selisih waktu (menit) antara jam observasi (timestamp_data) dan waktu terkirim.
     */
    protected function latencyMinutes(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->timestamp_data || ! $this->timestamp_sent_data) {
                return null;
            }

            return (int) $this->timestamp_data->diffInMinutes($this->timestamp_sent_data, false);
        });
    }

    /**
     * Pesan error pengiriman terakhir (disimpan di cache tanpa mengubah skema tabel).
     */
    protected function lastError(): Attribute
    {
        return Attribute::get(
            fn () => $this->id ? Cache::get("gts_last_error_{$this->id}") : null
        );
    }

    /**
     * Status operasional gabungan: SENT, FAILED (percobaan terakhir gagal), atau PENDING.
     */
    protected function deliveryStatus(): Attribute
    {
        return Attribute::get(function () {
            if ((bool) $this->is_sent) {
                return 'SENT';
            }

            if ($this->last_error !== null) {
                return 'FAILED';
            }

            return 'PENDING';
        });
    }
}
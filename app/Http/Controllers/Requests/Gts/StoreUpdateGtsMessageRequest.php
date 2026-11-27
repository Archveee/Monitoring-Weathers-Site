<?php

namespace App\Http\Requests\Gts;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreUpdateGtsMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('timestamp_data')) {
            try {
                $utc = Carbon::parse($this->input('timestamp_data'), 'UTC')->utc()->second(0);
                $this->merge([
                    'timestamp_data' => $utc->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                // Biarkan validator menangani error format waktu
            }
        }
    }

    public function rules(): array
    {
        return [
            'type_message' => ['required', 'string', 'max:50'],
            'timestamp_data' => ['required', 'date'],
            'sandi_gts' => ['required', 'string', 'min:10', 'max:10000'],
            'is_sent' => ['nullable', 'boolean'],
            'send_immediately' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'type_message.required' => 'Jenis bulletin WMO wajib dipilih.',
            'timestamp_data.required' => 'Waktu pengamatan (UTC) wajib diisi.',
            'sandi_gts.required' => 'Isi sandi GTS tidak boleh kosong.',
            'sandi_gts.min' => 'Isi sandi GTS terlalu pendek.',
        ];
    }
}
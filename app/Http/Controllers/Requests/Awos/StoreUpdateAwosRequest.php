<?php

namespace App\Http\Requests\Awos;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUpdateAwosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('data_timestamp')) {
            try {
                $utc = Carbon::parse($this->input('data_timestamp'), 'UTC')->utc()->second(0);
                $this->merge([
                    'data_timestamp' => $utc->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                // Biarkan validator menangani error format waktu
            }
        }

        if (! $this->filled('device_id')) {
            $this->merge(['device_id' => 'AWOS-WITN-01']);
        }
    }

    public function rules(): array
    {
        $awosId = $this->route('awos')?->id;
        $deviceId = $this->input('device_id', 'AWOS-WITN-01');

        return [
            'device_id' => ['required', 'string', 'max:255'],
            'data_timestamp' => [
                'required',
                'date',
                Rule::unique('data_awos', 'data_timestamp')
                    ->where(fn ($q) => $q->where('device_id', $deviceId))
                    ->ignore($awosId),
            ],
            'wind_dir_10m' => ['nullable', 'integer', 'min:0', 'max:360'],
            'wind_spd_10m_kt' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'wind_gustav_10m_kt' => ['nullable', 'numeric', 'min:0', 'max:180'],
            'wind_peak_10m_kt' => ['nullable', 'numeric', 'min:0', 'max:180'],
            'wind_dirccw_10m' => ['nullable', 'integer', 'min:0', 'max:360'],
            'wind_dircw_10m' => ['nullable', 'integer', 'min:0', 'max:360'],
            'wind_dir_2m' => ['nullable', 'integer', 'min:0', 'max:360'],
            'wind_spd_2m_kt' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'wind_spdx_2m_kt' => ['nullable', 'numeric', 'min:0', 'max:180'],
            'at_5m_c' => ['nullable', 'numeric', 'min:-80', 'max:60'],
            'dp_5m_c' => ['nullable', 'numeric', 'min:-80', 'max:60'],
            'rh_5m' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'qnh_1m_mb' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'qfe_1m_mb' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'bplow_1m_mb' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'pp_1h_mm' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'pp_6h_mm' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'sr_6m_w_m2' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'sr_6m_j_mncm2' => ['nullable', 'numeric', 'min:0', 'max:50000'],
        ];
    }

    public function messages(): array
    {
        return [
            'data_timestamp.unique' => 'Data AWOS untuk perangkat dan waktu UTC tersebut sudah tersedia.',
        ];
    }
}
<?php

namespace App\Http\Requests\Aws;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUpdateAwsRequest extends FormRequest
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
            $this->merge(['device_id' => 'AWS-96001']);
        }
    }

    public function rules(): array
    {
        $awsId = $this->route('aws')?->id;
        $deviceId = $this->input('device_id', 'AWS-96001');

        return [
            'device_id' => ['required', 'string', 'max:255'],
            'data_timestamp' => [
                'required',
                'date',
                Rule::unique('data_aws', 'data_timestamp')
                    ->where(fn ($q) => $q->where('device_id', $deviceId))
                    ->ignore($awsId),
            ],
            'wind_dir_deg_dd' => ['nullable', 'integer', 'min:0', 'max:360'],
            'wind_speed_ff' => ['nullable', 'numeric', 'min:0', 'max:120'],
            'wind_speed_ff_maks' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'pressure_qfe_mb_derived' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'pressure_qff_mb_derived' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'temp_drybulb_c_tttttt' => ['nullable', 'numeric', 'min:-20', 'max:60'],
            'temp_wetbulb_c' => ['nullable', 'numeric', 'min:-20', 'max:50'],
            'temp_dewpoint_c_tdtdtd' => ['nullable', 'numeric', 'min:-30', 'max:50'],
            'relative_humidity_pc' => ['nullable', 'integer', 'min:0', 'max:100'],
            'rainfall_last_mm' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'temp_min_c_txtxtx' => ['nullable', 'numeric', 'min:-20', 'max:60'],
            'temp_max_c_tntntn' => ['nullable', 'numeric', 'min:-20', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'data_timestamp.unique' => 'Data AWS untuk perangkat dan waktu UTC tersebut sudah tersedia.',
        ];
    }
}
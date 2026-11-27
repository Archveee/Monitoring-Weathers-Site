<?php

namespace App\Http\Requests\AwsMaritim;

use App\Services\AwsMaritim\AwsMaritimService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUpdateAwsMaritimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('waktu')) {
            try {
                $utc = Carbon::parse($this->input('waktu'), 'UTC')->utc()->second(0);
                $this->merge([
                    'waktu' => $utc->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable) {
                // Biarkan validator menangani error format waktu
            }
        }

        if (! $this->filled('idaws')) {
            $this->merge(['idaws' => AwsMaritimService::DEFAULT_STATION_ID]);
        }
    }

    public function rules(): array
    {
        $recordId = $this->route('awsMaritim')?->id;
        $idaws = $this->input('idaws', AwsMaritimService::DEFAULT_STATION_ID);

        return [
            'idaws' => ['required', 'string', 'max:255'],
            'waktu' => [
                'required',
                'date',
                Rule::unique('data_aws_maritim', 'waktu')
                    ->where(fn ($q) => $q->where('idaws', $idaws))
                    ->ignore($recordId),
            ],
            'winddir' => ['nullable', 'numeric', 'min:0', 'max:360'],
            'windspeed' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'temp' => ['nullable', 'numeric', 'min:-20', 'max:60'],
            'rh' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pressure' => ['nullable', 'numeric', 'min:850', 'max:1060'],
            'rain' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'solrad' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'netrad' => ['nullable', 'numeric', 'min:-500', 'max:1500'],
            'watertemp' => ['nullable', 'numeric', 'min:-2', 'max:45'],
            'waterlevel' => ['nullable', 'numeric', 'min:-20', 'max:100'],
            'ta_min' => ['nullable', 'numeric', 'min:-20', 'max:60'],
            'ta_max' => ['nullable', 'numeric', 'min:-20', 'max:60'],
            'pancilevel' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'pancitemp' => ['nullable', 'numeric', 'min:-10', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'waktu.unique' => 'Data AWS Maritim untuk ID stasiun dan waktu UTC tersebut sudah tersedia.',
        ];
    }
}
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateMetReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'icao' => ['required', 'string', 'size:4', 'alpha'],
            'report_type' => ['required', 'in:MET REPORT,SPECIAL'],
            'observed_at' => ['required', 'string', 'max:20'],
            'wind_dir' => ['required', 'string', 'max:10'],
            'wind_speed' => ['required', 'numeric', 'min:0', 'max:200'],
            'wind_gust' => ['nullable', 'numeric', 'min:0', 'max:250'],
            'visibility' => ['required', 'integer', 'min:0', 'max:10000'],
            'weather' => ['nullable', 'string', 'max:50'],
            'clouds' => ['nullable', 'string', 'max:100'],
            'temperature' => ['required', 'numeric', 'min:-50', 'max:60'],
            'dew_point' => ['required', 'numeric', 'min:-50', 'max:60'],
            'qnh' => ['required', 'numeric', 'min:850', 'max:1080'],
            'qfe' => ['nullable', 'numeric', 'min:850', 'max:1080'],
            'trend' => ['nullable', 'string', 'max:50'],
            'supplementary' => ['nullable', 'string', 'max:150'],
            'observer_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
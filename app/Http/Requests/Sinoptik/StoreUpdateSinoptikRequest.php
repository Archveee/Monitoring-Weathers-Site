<?php

namespace App\Http\Requests\Sinoptik;

use App\Models\DataSinoptik;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreUpdateSinoptikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $numericFields = [
            'wind_dir_deg_dd', 'wind_indicator_iw', 'wind_speed_ff', 'visibility_vv',
            'weather_indicator_ix', 'present_weather_ww', 'past_weather_w1', 'past_weather_w2',
            'pressure_reading_mb', 'pressure_temp_c', 'koreksi_pressure_qfe_mb_derived',
            'koreksi_pressure_qff_mb_derived', 'pressure_qfe_mb_derived', 'pressure_qff_mb_derived',
            'pressure_tend_3h_mb_ppp', 'pressure_tend_24h_mb_ppp',
            'temp_drybulb_c_tttttt', 'temp_wetbulb_c', 'temp_dewpoint_c_tdtdtd',
            'relative_humidity_pc', 'temp_max_c_txtxtx', 'temp_min_c_tntntn',
            'rainfall_indicator_ir', 'rainfall_last_mm', 'rainfall_6h_rrr', 'rainfall_24h_rrrr',
            'evaporation_eq_indicator_ie', 'evaporation_24hours_mm_eee',
            'solar_rad_24h_jcm2_f24', 'sunshine_h_sss',
            'cloud_layer_1_height_m_hshs', 'cloud_layer_1_amt_oktas_ns',
            'cloud_layer_2_height_m_hshs', 'cloud_layer_2_amt_oktas_ns',
            'cloud_layer_3_height_m_hshs', 'cloud_layer_3_amt_oktas_ns',
            'cloud_layer_4_height_m_hshs', 'cloud_layer_4_amt_oktas_ns',
            'cloud_low_base_1', 'cloud_low_base_2', 'cloud_low_base_3',
            'cloud_med_base_1', 'cloud_med_base_2', 'cloud_high_base_1', 'cloud_high_base_2',
            'cloud_low_peak_1', 'cloud_low_peak_2',
            'cloud_low_cover_1', 'cloud_low_cover_2', 'cloud_low_cover_3',
            'cloud_med_cover_1', 'cloud_med_cover_2', 'cloud_high_cover_1', 'cloud_high_cover_2',
            'cloud_low_dir_1', 'cloud_low_dir_2', 'cloud_low_dir_3',
            'cloud_med_dir_1', 'cloud_med_dir_2', 'cloud_high_dir_1', 'cloud_high_dir_2',
            'cloud_elevation_angle_ec_1', 'cloud_elevation_angle_ec_2',
            'cloud_low_dir_true_da_1', 'cloud_low_dir_true_da_2',
            'cloud_vertical_vis', 'land_cond', 'observer_id',
        ];

        $cleaned = [];
        foreach ($numericFields as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $cleaned[$field] = null;
            }
        }

        if ($this->filled('data_timestamp')) {
            try {
                $dt = CarbonImmutable::parse((string) $this->input('data_timestamp'), 'UTC');
                $cleaned['data_timestamp'] = $dt->format('Y-m-d H:00:00');
            } catch (\Throwable) {
                // Biarkan aturan 'date' melaporkan error format
            }
        }

        if (!empty($cleaned)) {
            $this->merge($cleaned);
        }
    }

    public function rules(): array
    {
        return [
            'data_timestamp' => ['required', 'date'],
            'observer_id' => ['nullable', 'integer'],

            // Angin, Visibilitas & Cuaca
            'wind_indicator_iw' => ['nullable', 'integer', 'in:0,1,3,4'],
            'wind_dir_deg_dd' => ['nullable', 'integer', 'min:0', 'max:990'],
            'wind_speed_ff' => ['nullable', 'numeric', 'min:0', 'max:250'],
            'visibility_vv' => ['nullable', 'integer', 'min:0', 'max:99'],
            'weather_indicator_ix' => ['nullable', 'integer', 'in:1,2,3,4,5,6,7'],
            'present_weather_ww' => ['nullable', 'integer', 'min:0', 'max:99'],
            'past_weather_w1' => ['nullable', 'integer', 'min:0', 'max:9'],
            'past_weather_w2' => ['nullable', 'integer', 'min:0', 'max:9'],

            // Tekanan Udara
            'pressure_reading_mb' => ['nullable', 'numeric', 'min:850', 'max:1080'],
            'pressure_temp_c' => ['nullable', 'numeric', 'min:-50', 'max:60'],
            'koreksi_pressure_qfe_mb_derived' => ['nullable', 'numeric', 'min:-50', 'max:50'],
            'koreksi_pressure_qff_mb_derived' => ['nullable', 'numeric', 'min:-50', 'max:50'],
            'pressure_qfe_mb_derived' => ['nullable', 'numeric', 'min:850', 'max:1080'],
            'pressure_qff_mb_derived' => ['nullable', 'numeric', 'min:850', 'max:1080'],
            'pressure_tend_3h_mb_ppp' => ['nullable', 'numeric', 'min:-50', 'max:50'],
            'pressure_tend_24h_mb_ppp' => ['nullable', 'numeric', 'min:-50', 'max:50'],

            // Suhu Udara & Kelembapan
            'temp_drybulb_c_tttttt' => ['nullable', 'numeric', 'min:-50', 'max:60'],
            'temp_wetbulb_c' => ['nullable', 'numeric', 'min:-50', 'max:60'],
            'temp_dewpoint_c_tdtdtd' => ['nullable', 'numeric', 'min:-60', 'max:60'],
            'relative_humidity_pc' => ['nullable', 'integer', 'min:0', 'max:100'],
            'temp_max_c_txtxtx' => ['nullable', 'numeric', 'min:-50', 'max:60'],
            'temp_min_c_tntntn' => ['nullable', 'numeric', 'min:-50', 'max:60'],

            // Curah Hujan, Penguapan & Penyinaran
            'rainfall_indicator_ir' => ['nullable', 'integer', 'in:0,1,2,3,4'],
            'rainfall_last_mm' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rainfall_6h_rrr' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'rainfall_24h_rrrr' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'evaporation_eq_indicator_ie' => ['nullable', 'integer', 'min:0', 'max:9'],
            'evaporation_24hours_mm_eee' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'solar_rad_24h_jcm2_f24' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'sunshine_h_sss' => ['nullable', 'numeric', 'min:0', 'max:24'],

            // Perawanan Utama
            'cloud_cover_oktas_m' => ['nullable', 'string', 'max:4'],
            'cloud_low_type_cl' => ['nullable', 'string', 'max:4'],
            'cloud_med_type_cm' => ['nullable', 'string', 'max:4'],
            'cloud_high_type_ch' => ['nullable', 'string', 'max:4'],
            'cloud_low_cover_oktas' => ['nullable', 'string', 'max:4'],
            'cloud_med_cover_oktas' => ['nullable', 'string', 'max:4'],
            'cloud_high_cover_oktas' => ['nullable', 'string', 'max:4'],
            'cloud_vertical_vis' => ['nullable', 'integer', 'min:0', 'max:9999'],

            // Lapisan Awan 1-4
            'cloud_layer_1_type_c' => ['nullable', 'string', 'max:10'],
            'cloud_layer_1_height_m_hshs' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_layer_1_amt_oktas_ns' => ['nullable', 'integer', 'min:0', 'max:9'],
            'cloud_layer_2_type_c' => ['nullable', 'string', 'max:10'],
            'cloud_layer_2_height_m_hshs' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_layer_2_amt_oktas_ns' => ['nullable', 'integer', 'min:0', 'max:9'],
            'cloud_layer_3_type_c' => ['nullable', 'string', 'max:10'],
            'cloud_layer_3_height_m_hshs' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_layer_3_amt_oktas_ns' => ['nullable', 'integer', 'min:0', 'max:9'],
            'cloud_layer_4_type_c' => ['nullable', 'string', 'max:10'],
            'cloud_layer_4_height_m_hshs' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_layer_4_amt_oktas_ns' => ['nullable', 'integer', 'min:0', 'max:9'],

            // Detail Awan Rendah, Menengah, Tinggi
            'cloud_low_type_1' => ['nullable', 'string', 'max:10'],
            'cloud_low_type_2' => ['nullable', 'string', 'max:10'],
            'cloud_low_type_3' => ['nullable', 'string', 'max:10'],
            'cloud_med_type_1' => ['nullable', 'string', 'max:10'],
            'cloud_med_type_2' => ['nullable', 'string', 'max:10'],
            'cloud_high_type_1' => ['nullable', 'string', 'max:10'],
            'cloud_high_type_2' => ['nullable', 'string', 'max:10'],
            'cloud_low_base_1' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_low_base_2' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_low_base_3' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_med_base_1' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_med_base_2' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_high_base_1' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_high_base_2' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_low_peak_1' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_low_peak_2' => ['nullable', 'integer', 'min:0', 'max:30000'],
            'cloud_low_cover_1' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_low_cover_2' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_low_cover_3' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_med_cover_1' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_med_cover_2' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_high_cover_1' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_high_cover_2' => ['nullable', 'integer', 'min:0', 'max:8'],
            'cloud_low_dir_1' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_low_dir_2' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_low_dir_3' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_med_dir_1' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_med_dir_2' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_high_dir_1' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_high_dir_2' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_elevation_angle_ec_1' => ['nullable', 'integer', 'min:0', 'max:90'],
            'cloud_elevation_angle_ec_2' => ['nullable', 'integer', 'min:0', 'max:90'],
            'cloud_low_dir_true_da_1' => ['nullable', 'integer', 'min:0', 'max:360'],
            'cloud_low_dir_true_da_2' => ['nullable', 'integer', 'min:0', 'max:360'],

            // Tanah, Catatan & Sandi SYNOP
            'land_cond' => ['nullable', 'integer', 'min:0', 'max:9'],
            'land_note' => ['nullable', 'string', 'max:255'],
            'encoded_synop' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (!$this->filled('data_timestamp')) {
                return;
            }

            $currentId = $this->route('sinoptik')?->id;
            $exists = DataSinoptik::query()
                ->where('data_timestamp', $this->input('data_timestamp'))
                ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
                ->exists();

            if ($exists) {
                $validator->errors()->add('data_timestamp', 'Data sinoptik untuk jam pengamatan UTC tersebut sudah tercatat.');
            }
        });
    }
}
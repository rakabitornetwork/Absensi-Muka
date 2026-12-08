<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class WorkScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['sat_sun_work' => $this->boolean('sat_sun_work')]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'mon_thu_in' => ['required', 'date_format:H:i'],
            'mon_thu_out' => ['required', 'date_format:H:i', 'after:mon_thu_in'],
            'fri_in' => ['required', 'date_format:H:i'],
            'fri_out' => ['required', 'date_format:H:i', 'after:fri_in'],
            'sat_sun_work' => ['boolean'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mon_thu_in' => 'jam masuk Senin–Kamis',
            'mon_thu_out' => 'jam pulang Senin–Kamis',
            'fri_in' => 'jam masuk Jumat',
            'fri_out' => 'jam pulang Jumat',
            'late_tolerance_minutes' => 'toleransi keterlambatan',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nik' => ['required', 'digits:16', Rule::unique('employees')->ignore($this->route('employee'))],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'division_id' => ['nullable', Rule::exists('divisions', 'id')],
            'work_schedule_id' => ['nullable', Rule::exists('work_schedules', 'id')],
            'position' => ['required', 'string', 'max:100'],
            'employment_type' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nik' => 'NIK', 'name' => 'nama', 'gender' => 'jenis kelamin', 'position' => 'jabatan', 'photo' => 'pas foto'];
    }
}

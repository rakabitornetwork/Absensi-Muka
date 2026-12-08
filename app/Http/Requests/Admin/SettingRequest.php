<?php

namespace App\Http\Requests\Admin;

use App\Models\Device;
use App\Rules\IpList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SettingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'liveness_enabled' => $this->boolean('liveness_enabled') ? '1' : '0',
            'require_registered_device' => $this->boolean('require_registered_device') ? '1' : '0',
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Switching this on with no device would lock every employee out.
                if ($this->input('require_registered_device') === '1' && Device::query()->doesntExist()) {
                    $validator->errors()->add('require_registered_device', 'Daftarkan minimal satu perangkat piket sebelum mewajibkannya.');
                }
            },
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'government_name' => ['required', 'string', 'max:150'],
            'agency_name' => ['required', 'string', 'max:150'],
            'agency_address' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'office_latitude' => ['required', 'numeric', 'between:-90,90'],
            'office_longitude' => ['required', 'numeric', 'between:-180,180'],
            'max_radius_meters' => ['required', 'integer', 'min:0', 'max:100000'],
            'face_match_threshold' => ['required', 'numeric', 'between:0.2,0.7'],
            'liveness_enabled' => ['required', 'in:0,1'],
            'require_registered_device' => ['required', 'in:0,1'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:0', 'max:5000'],
            'office_ip_allowlist' => ['nullable', 'string', 'max:1000', new IpList],
            'head_of_agency_name' => ['required', 'string', 'max:150'],
            'head_of_agency_nip' => ['nullable', 'string', 'max:30'],
            'hr_officer_name' => ['required', 'string', 'max:150'],
            'hr_officer_nip' => ['nullable', 'string', 'max:30'],
        ];
    }
}

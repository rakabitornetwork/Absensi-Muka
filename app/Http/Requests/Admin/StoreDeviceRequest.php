<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['device_name' => ['required', 'string', 'max:100']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['device_name' => 'nama perangkat'];
    }
}

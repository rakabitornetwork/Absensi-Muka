<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivateLicenseRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['activation_code' => ['required', 'string', 'max:200']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['activation_code' => 'kode aktivasi'];
    }
}

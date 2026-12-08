<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FaceEnrollmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $descriptor = $this->input('descriptor');

        if (is_string($descriptor)) {
            $this->merge(['descriptor' => json_decode($descriptor, true)]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'descriptor' => ['required', 'array', 'list', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-2,2'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['descriptor.required' => 'Data wajah belum direkam.'];
    }
}

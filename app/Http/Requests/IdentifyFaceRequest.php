<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IdentifyFaceRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'descriptor' => ['required', 'array', 'list', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-2,2'],
        ];
    }
}

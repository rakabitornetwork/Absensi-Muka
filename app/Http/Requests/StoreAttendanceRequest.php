<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreAttendanceRequest extends IdentifyFaceRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'type' => ['required', Rule::in(['in', 'out'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'challenge' => ['nullable', 'string', 'max:64'],
            'front_yaw' => ['nullable', 'numeric', 'between:-1,1'],
            'turn_yaw' => ['nullable', 'numeric', 'between:-1,1'],
            'turn_descriptor' => ['nullable', 'array', 'list', 'size:128'],
            'turn_descriptor.*' => ['numeric', 'between:-2,2'],
            'photo' => ['required', 'string', 'starts_with:data:image/jpeg;base64,', 'max:700000'],
        ];
    }
}

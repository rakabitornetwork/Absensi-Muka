<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'division_id' => ['nullable', Rule::exists('divisions', 'id')],
            'format' => ['nullable', Rule::in(['csv', 'xls'])],
        ];
    }

    public function month(): Carbon
    {
        return Carbon::parse(($this->validated('month') ?? now()->format('Y-m')).'-01');
    }

    public function divisionId(): ?int
    {
        return $this->validated('division_id') ? (int) $this->validated('division_id') : null;
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClosedDayRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'starts_on' => __('settings.closed-from'),
            'ends_on' => __('settings.closed-until'),
            'reason' => __('settings.closed-reason'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

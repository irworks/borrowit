<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpeningHourPeriodRequest extends FormRequest
{
    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ], OpeningHoursRequest::weekRules());
    }

    public function attributes(): array
    {
        return array_merge([
            'name' => __('settings.period-name'),
            'starts_on' => __('settings.period-from'),
            'ends_on' => __('settings.period-until'),
        ], OpeningHoursRequest::weekAttributes());
    }

    public function authorize(): bool
    {
        return true;
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpeningHoursRequest extends FormRequest
{
    public function rules(): array
    {
        return self::weekRules();
    }

    /**
     * Validation rules for weekly opening hours (hours[1..7][open|close]).
     */
    public static function weekRules(): array
    {
        $rules = ['hours' => ['nullable', 'array']];
        for ($day = 1; $day <= 7; $day++) {
            $rules["hours.$day.open"] = ['nullable', 'date_format:H:i', "required_with:hours.$day.close"];
            $rules["hours.$day.close"] = ['nullable', 'date_format:H:i', "required_with:hours.$day.open", "after:hours.$day.open"];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return self::weekAttributes();
    }

    public static function weekAttributes(): array
    {
        $attributes = [];
        for ($day = 1; $day <= 7; $day++) {
            $attributes["hours.$day.open"] = __('settings.weekday-' . $day) . ' (' . __('settings.opens') . ')';
            $attributes["hours.$day.close"] = __('settings.weekday-' . $day) . ' (' . __('settings.closes') . ')';
        }

        return $attributes;
    }

    public function authorize(): bool
    {
        return true;
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QRSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'show_logo' => ['nullable'],
            'show_subtitle' => ['nullable'],
            'reset_logo' => ['nullable'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

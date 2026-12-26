<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string'],
            'organisation_id' => ['required', 'numeric'],
            'new-password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'locale' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(config('app.available_locales')))],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

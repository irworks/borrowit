<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationOrganisationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'organisation_id' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function authorize(): bool
    {
        return auth()->check();
    }
}

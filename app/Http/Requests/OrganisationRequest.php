<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganisationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('organisations', 'name')->ignore($this->route('organisation'))],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

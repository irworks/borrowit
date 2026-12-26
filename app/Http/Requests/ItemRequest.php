<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['nullable'],
            'notes' => ['nullable'],
            'item_stack_id' => ['required', 'integer'],
            'is_intact' => ['nullable'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

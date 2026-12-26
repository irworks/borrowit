<?php

namespace App\Http\Requests;

use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;

class NotificationSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'notification_email' => ['nullable', 'string', 'max:1000', function ($attribute, $value, $fail) {
                foreach (SettingsService::splitEmails($value) as $email) {
                    if (Validator::make(['email' => $email], ['email' => 'email'])->fails()) {
                        $fail(__('settings.invalid-email', ['email' => $email]));
                    }
                }
            }],
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}

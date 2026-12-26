<?php

namespace App\Services;

use App\Models\RegisterDomain;
use App\Models\Setting;

class SettingsService
{
    public function domains(): \Illuminate\Database\Eloquent\Collection|array|\LaravelIdea\Helper\App\Models\_IH_RegisterDomain_C
    {
        return RegisterDomain::all();
    }

    public function createDomain(string $domainName): void
    {
        RegisterDomain::create(['domain' => \Str::replaceStart('@', '', $domainName), 'active' => true]);
    }

    /**
     * E-mail address(es), which receive notifications about new reservations.
     * Multiple addresses can be separated by comma.
     */
    public function notificationEmail(): ?string
    {
        return Setting::get('notification_email');
    }

    /**
     * @return string[]
     */
    public function notificationEmails(): array
    {
        return self::splitEmails($this->notificationEmail());
    }

    public function setNotificationEmail(?string $emails): void
    {
        $emails = implode(', ', self::splitEmails($emails));
        Setting::set('notification_email', $emails === '' ? null : $emails);
    }

    /**
     * @return string[]
     */
    public static function splitEmails(?string $emails): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $emails ?? ''))));
    }
}

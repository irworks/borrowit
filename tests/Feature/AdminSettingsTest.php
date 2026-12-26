<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\SettingsService;
use App\Services\QR\QRCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    }

    public function testSettingsPageRenders()
    {
        $this->actingAs($this->admin)->get('/settings')->assertOk();
    }

    public function testSettingsPageForbiddenForUsers()
    {
        $this->actingAs(User::factory()->create())->get('/settings')->assertForbidden();
    }

    public function testStoreOpeningHours()
    {
        $this->actingAs($this->admin)->post('/settings/opening-hours', [
            'hours' => [1 => ['open' => '10:00', 'close' => '14:00'], 2 => ['open' => null, 'close' => null]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post('/settings/opening-hours', [
            'hours' => [1 => ['open' => '14:00', 'close' => '10:00']],
        ])->assertSessionHasErrors('hours.1.close');
    }

    public function testStoreNotificationEmail()
    {
        $this->actingAs($this->admin)->post('/settings/notifications', [
            'notification_email' => 'a@example.com; b@example.com',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(['a@example.com', 'b@example.com'], app(SettingsService::class)->notificationEmails());

        $this->actingAs($this->admin)->post('/settings/notifications', [
            'notification_email' => 'not-an-email',
        ])->assertSessionHasErrors('notification_email');
    }

    public function testQrPreviewWithDefaultLogo()
    {
        $response = $this->actingAs($this->admin)->get('/settings/qr/preview')->assertOk();
        $this->assertEquals('image/png', $response->headers->get('Content-Type'));
    }

    public function testUploadAndResetQrLogo()
    {
        Storage::fake('local');

        $this->actingAs($this->admin)->post('/settings/qr', [
            'logo' => UploadedFile::fake()->image('logo.png', 330, 90),
            'show_logo' => '1',
            'show_subtitle' => '1',
        ])->assertSessionHasNoErrors();

        $service = app(QRCodeService::class);
        $this->assertTrue($service->hasCustomLogo());
        $this->assertStringStartsWith(Storage::disk('local')->path('qr'), $service->logoPath());

        $this->actingAs($this->admin)->get('/settings/qr/preview')->assertOk();

        $this->actingAs($this->admin)->post('/settings/qr', ['reset_logo' => '1', 'show_logo' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($service->hasCustomLogo());
        $this->assertFalse($service->showSubtitle());
        $this->assertEquals(config('qr.logo.path'), $service->logoPath());
    }

    public function testInvalidQrLogoIsRejected()
    {
        $this->actingAs($this->admin)->post('/settings/qr', [
            'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('logo');
    }
}

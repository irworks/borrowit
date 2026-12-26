<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\OpeningHoursService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningHoursTest extends TestCase
{
    use RefreshDatabase;

    private OpeningHoursService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->service = new OpeningHoursService();
        // Monday to Friday 10:00 - 14:00
        $hours = [];
        for ($day = 1; $day <= 5; $day++) {
            $hours[$day] = ['open' => '10:00', 'close' => '14:00'];
        }
        $this->service->save($hours);
    }

    public function testNoRestrictionsWithoutOpeningHours()
    {
        $this->service->save([]);
        $this->assertFalse($this->service->isConfigured());
        $this->assertTrue($this->service->isOpenAt(Carbon::parse('2026-12-27 03:00')));
    }

    public function testIsOpenAt()
    {
        // 2026-12-28 is a Monday
        $this->assertTrue($this->service->isOpenAt(Carbon::parse('2026-12-28 10:00')));
        $this->assertTrue($this->service->isOpenAt(Carbon::parse('2026-12-28 14:00')));
        $this->assertFalse($this->service->isOpenAt(Carbon::parse('2026-12-28 14:01')));
        $this->assertFalse($this->service->isOpenAt(Carbon::parse('2026-12-27 12:00')));
    }

    public function testReturnAfterClosingMovesToNextMorning()
    {
        $this->assertEquals('2026-12-29 10:00', $this->service->adjustReturn(Carbon::parse('2026-12-28 18:00'))->format('Y-m-d H:i'));
        // Friday evening -> Monday morning
        $this->assertEquals('2027-01-04 10:00', $this->service->adjustReturn(Carbon::parse('2027-01-01 15:00'))->format('Y-m-d H:i'));
        // before opening -> same morning
        $this->assertEquals('2026-12-28 10:00', $this->service->adjustReturn(Carbon::parse('2026-12-28 08:00'))->format('Y-m-d H:i'));
    }

    public function testReservationIntervalUpdate()
    {
        Carbon::setTestNow('2026-12-27 12:00');
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/reservation/interval', [
            'from' => '2026-12-28T11:00',
            'to' => '2026-12-28T18:00',
        ])->assertOk()
            ->assertJsonPath('to', '2026-12-29T10:00')
            ->assertJsonPath('notice', fn ($notice) => !empty($notice));

        $this->actingAs($user)->patchJson('/reservation/interval', [
            'from' => '2026-12-28T08:00',
            'to' => '2026-12-28T12:00',
        ])->assertStatus(422)->assertJsonValidationErrors('from');

        // beginning in the past
        $this->actingAs($user)->patchJson('/reservation/interval', [
            'from' => '2026-12-22T11:00',
            'to' => '2026-12-28T12:00',
        ])->assertStatus(422)->assertJsonValidationErrors('from');

        Carbon::setTestNow();
    }
}

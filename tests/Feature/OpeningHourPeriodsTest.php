<?php

namespace Tests\Feature;

use App\Models\ClosedDay;
use App\Models\OpeningHourPeriod;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\OpeningHoursService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningHourPeriodsTest extends TestCase
{
    use RefreshDatabase;

    private OpeningHoursService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
        $this->service = app(OpeningHoursService::class);

        // standard: Monday to Friday 10:00 - 14:00
        $this->service->save(array_fill_keys([1, 2, 3, 4, 5], ['open' => '10:00', 'close' => '14:00']));
    }

    private function week(string $open, string $close, array $days = [1, 2, 3, 4, 5]): array
    {
        return array_fill_keys($days, ['open' => $open, 'close' => $close]);
    }

    public function testPeriodOverridesStandardHours()
    {
        // semester break: only Tuesday and Thursday 10:00 - 13:00
        OpeningHourPeriod::create(['name' => 'Vorlesungsfreie Zeit', 'starts_on' => '2027-02-15', 'ends_on' => '2027-04-11',
            'hours' => $this->week('10:00', '13:00', [2, 4])]);

        // Monday 2027-01-04: standard hours
        $this->assertEquals(['open' => '10:00', 'close' => '14:00'], $this->service->hoursForDate(Carbon::parse('2027-01-04')));
        // Monday 2027-02-15: closed within the period
        $this->assertNull($this->service->hoursForDate(Carbon::parse('2027-02-15')));
        // Tuesday 2027-02-16: period hours
        $this->assertEquals(['open' => '10:00', 'close' => '13:00'], $this->service->hoursForDate(Carbon::parse('2027-02-16')));
        $this->assertFalse($this->service->isOpenAt(Carbon::parse('2027-02-16 13:30')));
        // last day of the period is included
        $this->assertEquals('Vorlesungsfreie Zeit', $this->service->periodFor(Carbon::parse('2027-04-11'))?->name);
        $this->assertNull($this->service->periodFor(Carbon::parse('2027-04-12')));
    }

    public function testShorterPeriodWinsOnOverlap()
    {
        OpeningHourPeriod::create(['name' => 'Semester', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'hours' => $this->week('09:00', '15:00')]);
        OpeningHourPeriod::create(['name' => 'Prüfungsphase', 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-14', 'hours' => $this->week('12:00', '13:00')]);

        $this->assertEquals('Semester', $this->service->periodFor(Carbon::parse('2027-02-01'))->name);
        $this->assertEquals('Prüfungsphase', $this->service->periodFor(Carbon::parse('2027-03-02'))->name);
    }

    public function testClosedDays()
    {
        ClosedDay::create(['starts_on' => '2026-12-24', 'ends_on' => '2027-01-01', 'reason' => 'Weihnachten']);

        $this->assertNull($this->service->hoursForDate(Carbon::parse('2026-12-28')));
        $this->assertFalse($this->service->isOpenAt(Carbon::parse('2026-12-28 11:00')));
        // return on a closed day moves to the next opening after the holidays (Monday 2027-01-04)
        $this->assertEquals('2027-01-04 10:00', $this->service->adjustReturn(Carbon::parse('2026-12-30 11:00'))->format('Y-m-d H:i'));

        $calendar = $this->service->calendar(Carbon::parse('2026-12-23'), 3);
        $this->assertEquals('10:00', $calendar['2026-12-23']['open']);
        $this->assertEquals('Weihnachten', $calendar['2026-12-24']['closed']);
    }

    public function testClosedDaysApplyWithoutOpeningHours()
    {
        $this->service->save([]);
        ClosedDay::create(['starts_on' => '2027-01-01', 'ends_on' => '2027-01-01']);

        $this->assertFalse($this->service->isConfigured());
        $this->assertTrue($this->service->isOpenAt(Carbon::parse('2027-01-02 03:00')));
        $this->assertFalse($this->service->isOpenAt(Carbon::parse('2027-01-01 12:00')));
    }

    public function testReservationOnClosedDayIsRejected()
    {
        Carbon::setTestNow('2026-12-20 12:00');
        ClosedDay::create(['starts_on' => '2026-12-24', 'ends_on' => '2027-01-01', 'reason' => 'Weihnachten']);
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/reservation/interval', ['from' => '2026-12-28T11:00', 'to' => '2026-12-28T12:00'])
            ->assertStatus(422)->assertJsonValidationErrors('from');

        // return during the holidays is moved to the next opening
        $this->actingAs($user)->patchJson('/reservation/interval', ['from' => '2026-12-21T11:00', 'to' => '2026-12-28T12:00'])
            ->assertOk()->assertJsonPath('to', '2027-01-04T10:00');

        $this->actingAs($user)->get('/reservation')->assertOk()->assertSee('Weihnachten');
        Carbon::setTestNow();
    }

    public function testAdminCanManagePeriodsAndClosedDays()
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $this->actingAs($admin)->get('/settings/opening-hours')->assertOk();
        $this->actingAs($admin)->get('/settings')->assertOk();

        $this->actingAs($admin)->post('/settings/opening-hours/periods', [
            'name' => 'Vorlesungszeit WiSe', 'starts_on' => '2026-10-12', 'ends_on' => '2027-02-05',
            'hours' => [1 => ['open' => '10:00', 'close' => '14:00']],
        ])->assertSessionHasNoErrors();
        $period = OpeningHourPeriod::firstOrFail();
        $this->assertEquals('10:00', $period->hours[1]['open']);

        // duplicate for the next year
        $this->actingAs($admin)->get("/settings/opening-hours/periods/create?copy={$period->id}")
            ->assertOk()->assertSee('2027-10-12')->assertSee('Vorlesungszeit WiSe');

        $this->actingAs($admin)->patch("/settings/opening-hours/periods/{$period->id}", [
            'name' => 'Vorlesungszeit WiSe 26/27', 'starts_on' => '2026-10-12', 'ends_on' => '2026-10-01',
        ])->assertSessionHasErrors('ends_on');

        $this->actingAs($admin)->get("/settings/opening-hours/periods/{$period->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/settings/opening-hours/periods/{$period->id}")->assertSessionHasNoErrors();
        $this->assertEquals(0, OpeningHourPeriod::count());

        $this->actingAs($admin)->post('/settings/opening-hours/closed-days', ['starts_on' => '2026-12-31', 'reason' => 'Silvester'])
            ->assertSessionHasNoErrors();
        $closedDay = ClosedDay::firstOrFail();
        $this->assertTrue($closedDay->isSingleDay());

        $this->actingAs($admin)->delete("/settings/opening-hours/closed-days/{$closedDay->id}")->assertSessionHasNoErrors();
        $this->assertEquals(0, ClosedDay::count());

        $this->actingAs(User::factory()->create())->get('/settings/opening-hours')->assertForbidden();
    }
}

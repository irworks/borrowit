<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationOrganisationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();
    }

    public function testReservationDefaultsToProfileOrganisation()
    {
        $organisation = Organisation::create(['name' => 'Fachschaft']);
        $user = User::factory()->create();
        $user->organisation_id = $organisation->id;
        $user->save();

        $reservation = app(ReservationService::class)->currentReservationForUser($user);
        $this->assertEquals($organisation->id, $reservation->organisation_id);
    }

    public function testOrganisationCanBeChanged()
    {
        $organisation = Organisation::create(['name' => 'Fachschaft']);
        $other = Organisation::create(['name' => 'Hochschulgruppe']);
        $user = User::factory()->create();
        $user->organisation_id = $organisation->id;
        $user->save();

        $this->actingAs($user)->patchJson('/reservation/organisation', ['organisation_id' => $other->id])
            ->assertOk()->assertJsonPath('organisation_id', $other->id);

        $this->actingAs($user)->patchJson('/reservation/organisation', ['organisation_id' => 0])
            ->assertOk()->assertJsonPath('organisation_id', null);
    }
}

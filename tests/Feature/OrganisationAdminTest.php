<?php

namespace Tests\Feature;

use App\Models\Organisation;
use App\Models\Reservation;
use App\Models\User;
use App\Models\UserRole;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    }

    public function testCrud()
    {
        $this->actingAs($this->admin)->post('/organisations', ['name' => 'Fachschaft'])->assertSessionHasNoErrors();
        $organisation = Organisation::whereName('Fachschaft')->firstOrFail();

        $this->actingAs($this->admin)->get('/organisations')->assertOk()->assertSee('Fachschaft');

        $this->actingAs($this->admin)->patch("/organisations/{$organisation->id}", ['name' => 'Fachschaft Informatik'])->assertSessionHasNoErrors();
        $this->assertEquals('Fachschaft Informatik', $organisation->fresh()->name);

        $member = User::factory()->create(['organisation_id' => $organisation->id]);
        $this->actingAs($this->admin)->delete("/organisations/{$organisation->id}")->assertSessionHasNoErrors();
        $this->assertNull(Organisation::find($organisation->id));
        $this->assertNull($member->fresh()->organisation_id);
    }

    public function testCannotDeleteOrganisationWithReservations()
    {
        $organisation = Organisation::create(['name' => 'Fachschaft']);
        Reservation::create(['user_id' => $this->admin->id, 'organisation_id' => $organisation->id, 'from' => Carbon::now(), 'to' => Carbon::now()]);

        $this->actingAs($this->admin)->delete("/organisations/{$organisation->id}")->assertSessionHasErrors();
        $this->assertNotNull(Organisation::find($organisation->id));
    }

    public function testUsersCannotManageOrganisations()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/organisations')->assertForbidden();
        $this->actingAs($user)->post('/organisations', ['name' => 'X'])->assertForbidden();
    }

    public function testToggleLock()
    {
        $organisation = Organisation::create(['name' => 'Fachschaft']);

        $this->actingAs($this->admin)->patch("/organisations/{$organisation->id}/lock")->assertSessionHasNoErrors();
        $this->assertTrue($organisation->fresh()->is_locked);

        $this->actingAs($this->admin)->patch("/organisations/{$organisation->id}/lock");
        $this->assertFalse($organisation->fresh()->is_locked);
    }
}

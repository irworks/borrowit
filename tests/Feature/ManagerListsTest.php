<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Organisation;
use App\Models\Reservation;
use App\Models\User;
use App\Models\UserRole;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerListsTest extends TestCase
{
    use RefreshDatabase;

    protected User $manager;
    protected User $alice;
    protected User $bob;
    protected Organisation $organisation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->create(['role' => UserRole::Manager->value]);
        $this->alice = User::factory()->create(['name' => 'Alice Example']);
        $this->bob = User::factory()->create(['name' => 'Bob Example']);
        $this->organisation = Organisation::create(['name' => 'Fachschaft']);

        $r1 = Reservation::create(['user_id' => $this->alice->id, 'organisation_id' => $this->organisation->id,
            'from' => Carbon::parse('2027-01-04 10:00'), 'to' => Carbon::parse('2027-01-06 10:00'), 'submitted_at' => now()]);
        $r2 = Reservation::create(['user_id' => $this->bob->id,
            'from' => Carbon::parse('2027-01-10 10:00'), 'to' => Carbon::parse('2027-01-11 10:00'), 'submitted_at' => now(), 'fulfilled_at' => now()]);

        Booking::create(['user_id' => $this->alice->id, 'organisation_id' => $this->organisation->id, 'manager_id' => $this->manager->id, 'reservation_id' => $r1->id,
            'from' => Carbon::parse('2027-01-04 10:00'), 'to' => Carbon::parse('2027-01-06 10:00')]);
        $returned = Booking::create(['user_id' => $this->bob->id, 'manager_id' => $this->manager->id, 'reservation_id' => $r2->id,
            'from' => Carbon::parse('2027-01-10 10:00'), 'to' => Carbon::parse('2027-01-11 10:00')]);
        $returned->returned_at = now();
        $returned->save();
    }

    public function testReservationFilters()
    {
        $this->actingAs($this->manager)->get('/reservations')->assertOk()->assertSee('Alice Example')->assertSee('Bob Example');
        $this->actingAs($this->manager)->get('/reservations?user=alice')->assertSee('Alice Example')->assertDontSee('Bob Example');
        $this->actingAs($this->manager)->get('/reservations?organisation=none')->assertDontSee('Alice Example')->assertSee('Bob Example');
        $this->actingAs($this->manager)->get('/reservations?status=open')->assertSee('Alice Example')->assertDontSee('Bob Example');
        $this->actingAs($this->manager)->get('/reservations?date=2027-01-10')->assertDontSee('Alice Example')->assertSee('Bob Example');
    }

    public function testReservationSorting()
    {
        foreach (['id', 'from', 'to', 'user', 'organisation', 'submitted_at'] as $field) {
            $this->actingAs($this->manager)->get("/reservations?sort=$field&direction=desc")->assertOk();
        }

        $this->actingAs($this->manager)->get('/reservations?sort=user&direction=desc')
            ->assertSeeInOrder(['Bob Example', 'Alice Example']);
        $this->actingAs($this->manager)->get('/reservations?sort=user&direction=asc')
            ->assertSeeInOrder(['Alice Example', 'Bob Example']);
    }

    public function testBookingFilters()
    {
        $this->actingAs($this->manager)->get('/bookings')->assertOk()->assertSee('Alice Example')->assertDontSee('Bob Example');
        $this->actingAs($this->manager)->get('/bookings?status=returned')->assertDontSee('Alice Example')->assertSee('Bob Example');
        $this->actingAs($this->manager)->get('/bookings?status=all&organisation=' . $this->organisation->id)->assertSee('Alice Example')->assertDontSee('Bob Example');

        foreach (['id', 'from', 'to', 'user', 'organisation'] as $field) {
            $this->actingAs($this->manager)->get("/bookings?status=all&sort=$field&direction=desc")->assertOk();
        }
    }
}

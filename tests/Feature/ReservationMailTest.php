<?php

namespace Tests\Feature;

use App\Mail\ReservationConfirmationMail;
use App\Mail\ReservationRequestMail;
use App\Services\SettingsService;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemStack;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationMailTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flushCache();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->create(['is_organisation_required' => false]);
        $itemStack = ItemStack::factory()->create(['category_id' => $this->category->id]);
        Item::factory()->create(['item_stack_id' => $itemStack->id, 'is_intact' => true]);

        $service = app(ReservationService::class);
        $reservation = $service->currentReservationForUser($this->user);
        $reservation->update(['from' => Carbon::now()->addDay(), 'to' => Carbon::now()->addDays(2)]);
        $service->addItemStack($reservation, $itemStack->id, 1);
    }

    public function testConfirmationMailIsSentOnSubmit()
    {
        Mail::fake();

        $this->actingAs($this->user)->post('/reservation')->assertRedirect(route('reservation.done'));

        Mail::assertSent(ReservationConfirmationMail::class, fn ($mail) => $mail->hasTo($this->user->email));
    }

    public function testConfirmationMailRenders()
    {
        $reservation = $this->user->reservations()->first();
        $html = (new ReservationConfirmationMail($reservation))->render();
        $this->assertStringContainsString('#' . $reservation->id, $html);
    }

    public function testRequestMailIsSentToAdminsAndCategoryOverride()
    {
        Mail::fake();
        app(SettingsService::class)->setNotificationEmail('admin@example.com, second@example.com');
        $this->category->update(['notification_email' => 'category@example.com']);

        $this->actingAs($this->user)->post('/reservation')->assertRedirect(route('reservation.done'));

        Mail::assertSent(ReservationRequestMail::class, 3);
        foreach (['admin@example.com', 'second@example.com', 'category@example.com'] as $email) {
            Mail::assertSent(ReservationRequestMail::class, fn ($mail) => $mail->hasTo($email));
        }
    }

    public function testNoRequestMailWithoutRecipients()
    {
        Mail::fake();

        $this->actingAs($this->user)->post('/reservation')->assertRedirect(route('reservation.done'));

        Mail::assertNotSent(ReservationRequestMail::class);
    }

    public function testRequestMailRenders()
    {
        $reservation = $this->user->reservations()->first();
        $html = (new ReservationRequestMail($reservation))->render();
        $this->assertStringContainsString($this->user->name, $html);
    }

    public function testLockedOrganisationPreventsSubmit()
    {
        Mail::fake();
        $organisation = \App\Models\Organisation::create(['name' => 'Gesperrt', 'is_locked' => true]);

        $this->actingAs($this->user)->patchJson('/reservation/organisation', ['organisation_id' => $organisation->id])
            ->assertOk()->assertJsonPath('locked', true);

        $this->actingAs($this->user)->from('/reservation')->post('/reservation')
            ->assertRedirect('/reservation')
            ->assertSessionHasErrors();

        $this->assertNull($this->user->reservations()->first()->submitted_at);
        Mail::assertNothingSent();
    }
}

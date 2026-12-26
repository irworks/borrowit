<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function testGuestLocaleIsStoredInCookie()
    {
        $this->post('/locale', ['locale' => 'en'])->assertCookie('locale', 'en');
    }

    public function testCookieLocaleIsApplied()
    {
        $this->withCookie('locale', 'en')->get('/login')->assertSee('<html lang="en">', false);
        $this->withCookie('locale', 'de')->get('/login')->assertSee('<html lang="de">', false);
    }

    public function testUserLocaleIsStoredInAccount()
    {
        $user = User::factory()->create(['locale' => 'de']);

        $this->actingAs($user)->post('/locale', ['locale' => 'en'])->assertCookie('locale', 'en');
        $this->assertEquals('en', $user->fresh()->locale);

        // the account setting wins over the cookie
        $this->actingAs($user->fresh())->withCookie('locale', 'de')->get('/categories')->assertSee('<html lang="en">', false);
    }

    public function testInvalidLocaleIsRejected()
    {
        $this->post('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD_QUESTION = 'Please enter a password (leave empty to generate one)';

    private const OPTIONS = [
        '--email' => 'admin@example.org',
        '--name' => 'Admin',
        '--phone' => '0123456789',
        '--role' => '3',
    ];

    public function testCreatesUserFromOptions()
    {
        $this->artisan('create:user', self::OPTIONS)
            ->expectsQuestion(self::PASSWORD_QUESTION, 'secret-password')
            ->expectsQuestion('Please repeat the password', 'secret-password')
            ->assertSuccessful();

        $user = User::whereEmail('admin@example.org')->firstOrFail();
        $this->assertSame('Admin', $user->name);
        $this->assertSame('0123456789', $user->phone);
        $this->assertEquals(UserRole::Admin->value, $user->role);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function testAsksForMissingValues()
    {
        $this->artisan('create:user')
            ->expectsQuestion('Please enter an email address', 'bob@example.org')
            ->expectsQuestion('Please enter a name', 'Bob')
            ->expectsQuestion('Please enter a phone number', '0123456789')
            ->expectsQuestion(self::PASSWORD_QUESTION, 'secret-password')
            ->expectsQuestion('Please repeat the password', 'secret-password')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'bob@example.org', 'role' => UserRole::User->value]);
    }

    public function testGeneratesPasswordWithoutInteraction()
    {
        $this->withoutMockingConsoleOutput();

        $exitCode = $this->artisan('create:user', self::OPTIONS + ['--no-interaction' => true]);

        $this->assertSame(0, $exitCode);
        $password = trim(Str::after(Artisan::output(), 'Generated password: '));
        $this->assertTrue(Hash::check($password, User::whereEmail('admin@example.org')->firstOrFail()->password));
    }

    public function testRejectsInvalidValues()
    {
        User::factory()->create(['email' => 'taken@example.org']);

        foreach ([['--email' => 'taken@example.org'], ['--email' => 'invalid'], ['--role' => '4'], ['--role' => 'admin'], ['--phone' => '123']] as $invalid) {
            $this->artisan('create:user', array_merge(self::OPTIONS, $invalid))->assertFailed();
        }

        $this->assertDatabaseCount('users', 1);
    }

    public function testRejectsPasswordMismatch()
    {
        $this->artisan('create:user', self::OPTIONS)
            ->expectsQuestion(self::PASSWORD_QUESTION, 'secret-password')
            ->expectsQuestion('Please repeat the password', 'other-password')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}

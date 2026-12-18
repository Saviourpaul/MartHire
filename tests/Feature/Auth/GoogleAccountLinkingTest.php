<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleUser(string $email, string $id = 'g-123'): void
{
    $google = (new GoogleUser)->map(['id' => $id, 'email' => $email, 'name' => 'Real Owner']);
    $google->user = ['email_verified' => true, 'given_name' => 'Real', 'family_name' => 'Owner'];
    Socialite::shouldReceive('driver->user')->andReturn($google);
}

test('google sign-in ends sessions opened before the owner verified the address', function () {
    $email = 'owner@example.test';

    // Someone registers with the address first and stays signed in.
    $this->post('/register', [
        'first_name' => 'Early', 'last_name' => 'Registrant', 'email' => $email,
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026',
    ]);
    $account = User::query()->where('email', $email)->firstOrFail();
    $earlyVersion = (int) $account->authentication_version;
    $earlyRemember = $account->remember_token;

    // The real owner signs in with Google in another browser.
    $this->app['auth']->forgetGuards();
    $this->flushSession();
    fakeGoogleUser($email);
    $this->get('/auth/google-callback')->assertRedirect();

    $account->refresh();
    expect($account->hasVerifiedEmail())->toBeTrue()
        ->and((int) $account->authentication_version)->toBeGreaterThan($earlyVersion)
        ->and($account->remember_token)->not->toBe($earlyRemember);

    // The early session is now refused.
    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->actingAs($account)->withSession(['auth.version' => $earlyVersion])
        ->get('/client/dashboard')
        ->assertRedirect(route('login'));
});

test('the owner stays signed in after google verifies the account', function () {
    $email = 'owner2@example.test';
    $this->post('/register', [
        'first_name' => 'Early', 'last_name' => 'Registrant', 'email' => $email,
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026',
    ]);

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    fakeGoogleUser($email, 'g-456');
    $this->get('/auth/google-callback');

    $this->assertAuthenticated();
    $this->get('/client/dashboard')->assertOk();
});

test('google sign-in to an already verified account does not sign out its other sessions', function () {
    $user = User::factory()->create(['email' => 'verified@example.test', 'email_verified_at' => now()]);
    $version = (int) $user->authentication_version;

    fakeGoogleUser('verified@example.test', 'g-789');
    $this->get('/auth/google-callback');

    expect((int) $user->fresh()->authentication_version)->toBe($version);
});

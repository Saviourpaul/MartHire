<?php

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\EmailVerificationService;

// "Pending" covers two states: a new account that has not verified its email
// yet, and a verified account an administrator has placed on hold.

test('a verified account on hold cannot sign in', function () {
    $user = User::factory()->applicant()->create(['status' => UserStatus::Pending]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Your account is pending review. Please contact support.']);

    $this->assertGuest();
});

test('a new unverified account can still sign in to finish verification', function () {
    $user = User::factory()->applicant()->unverified()->create(['status' => UserStatus::Pending]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('an administrator placed on hold loses access to admin tools in an existing session', function () {
    $admin = User::factory()->admin()->create(['status' => UserStatus::Pending]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('an organization user placed on hold loses access to the organization workspace', function () {
    [$organization, $owner] = organizationWithOwner();
    $owner->forceFill(['status' => UserStatus::Pending])->save();

    $this->actingAs($owner)->get(route('organisations.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('trusted email verification does not lift an administrative hold', function () {
    $user = User::factory()->applicant()->create(['status' => UserStatus::Pending]);

    $verified = app(EmailVerificationService::class)->verifyTrustedEmail($user, $user->email);

    expect($verified?->status)->toBe(UserStatus::Pending)
        ->and($user->fresh()->status)->toBe(UserStatus::Pending);
});

test('the first trusted email verification activates a new account', function () {
    $user = User::factory()->applicant()->unverified()->create(['status' => UserStatus::Pending]);

    app(EmailVerificationService::class)->verifyTrustedEmail($user, $user->email);

    expect($user->fresh())
        ->status->toBe(UserStatus::Active)
        ->email_verified_at->not->toBeNull();
});

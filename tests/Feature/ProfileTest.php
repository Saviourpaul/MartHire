<?php

use App\Jobs\SendSecurityChallengeEmail;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('an applicant can update their profile information', function () {
    $user = User::factory()->create([
        'profile_image_path' => 'profile-images/existing.jpg',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'email' => $user->email,
            'phone' => '08012345678',
            'address' => '1 Test Street',
            'date_of_birth' => '1995-05-05',
            'country_code' => 'NG',
            'country' => 'Nigeria',
            'state' => 'Lagos',
            'city' => 'Ikeja',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Updated', $user->first_name);
    $this->assertSame('Name', $user->last_name);
    $this->assertSame('+2348012345678', $user->phone);
    $this->assertNotNull($user->location_confirmed_at);
});

test('the email address cannot be changed from the profile form', function () {
    $user = User::factory()->create([
        'profile_image_path' => 'profile-images/existing.jpg',
    ]);

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => 'someone-else@example.com',
            'phone' => $user->phone ?? '08012345678',
            'address' => $user->address ?? '1 Test Street',
            'date_of_birth' => '1995-05-05',
            'country_code' => 'NG',
            'country' => 'Nigeria',
            'state' => 'Lagos',
            'city' => 'Ikeja',
        ])
        ->assertSessionHasErrors('email');

    $this->assertSame($user->email, $user->fresh()->email);
});

test('an applicant must provide a profile image, date of birth, phone, address and location', function () {
    $user = User::factory()->create(['profile_image_path' => null]);

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
        ])
        ->assertSessionHasErrors(['profile_image', 'date_of_birth', 'phone', 'address', 'country_code', 'state', 'city']);
});

test('a non-applicant is not required to fill optional profile fields', function () {
    [, $organizationUser] = organizationWithOwner();

    $this->actingAs($organizationUser)
        ->patch('/profile', [
            'first_name' => $organizationUser->first_name,
            'last_name' => $organizationUser->last_name,
            'email' => $organizationUser->email,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');
});

test('a user can upload a new profile photo to private storage', function () {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->create(['profile_image_path' => null]);

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => '08012345678',
            'address' => '1 Test Street',
            'date_of_birth' => '1995-05-05',
            'country_code' => 'NG',
            'country' => 'Nigeria',
            'state' => 'Lagos',
            'city' => 'Ikeja',
            'profile_image' => UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $path = $user->fresh()->profile_image_path;
    $this->assertNotNull($path);
    Storage::disk('local')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
});

test('email verification status is unchanged when profile information is updated', function () {
    $user = User::factory()->create(['profile_image_path' => 'profile-images/existing.jpg']);

    $this->actingAs($user)
        ->patch('/profile', [
            'first_name' => 'Changed',
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => '08012345678',
            'address' => '1 Test Street',
            'date_of_birth' => '1995-05-05',
            'country_code' => 'NG',
            'country' => 'Nigeria',
            'state' => 'Lagos',
            'city' => 'Ikeja',
        ])
        ->assertSessionHasNoErrors();

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can close their account with the correct password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertTrue(User::withTrashed()->findOrFail($user->id)->trashed());
});

test('correct password must be provided to close the account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertFalse($user->fresh()->trashed());
});

test('a Google-only account closes with an emailed code because it has no password', function () {
    Bus::fake([SendSecurityChallengeEmail::class]);
    Mail::fake();
    $user = User::factory()->create(['google_id' => 'google-123']);

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertSee(route('security-challenges.store'), false)
        ->assertDontSee('id="delete_account_password"', false);

    $this->from('/profile')->post(route('security-challenges.store'), ['purpose' => 'account_close'])
        ->assertRedirect('/profile')->assertSessionHas('security_challenge_id');
    $code = null;
    Bus::assertDispatched(SendSecurityChallengeEmail::class, function (SendSecurityChallengeEmail $job) use (&$code): bool {
        $code = $job->code;
        app()->call([$job, 'handle']); // deliver the email (mail is faked) so the code counts as sent

        return true;
    });
    $challengeId = session('security_challenge_id');
    // The code is bound to this browser session; keep its cookie like a browser would.
    $this->withCookie(config('session.cookie'), session()->getId());

    $this->from('/profile')->delete('/profile', ['challenge_id' => $challengeId, 'code' => $code === '000000' ? '111111' : '000000'])
        ->assertSessionHasErrorsIn('userDeletion', 'code');
    expect($user->fresh()->trashed())->toBeFalse();

    $this->delete('/profile', ['challenge_id' => $challengeId, 'code' => $code])
        ->assertSessionHasNoErrors()->assertRedirect('/');
    $this->assertGuest();
    expect(User::withTrashed()->findOrFail($user->id)->trashed())->toBeTrue();
});

test('password accounts cannot request emailed security codes', function () {
    $this->actingAs(User::factory()->create(['google_id' => null]))
        ->post(route('security-challenges.store'), ['purpose' => 'account_close'])
        ->assertForbidden();
});

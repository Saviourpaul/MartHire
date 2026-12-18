<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/confirm-password');

    $response->assertStatus(200);
});

test('password can be confirmed', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/confirm-password', [
        'password' => 'password',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
});

test('password is not confirmed with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/confirm-password', [
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors();
});

test('password confirmation is rate limited per user, even for the right password', function () {
    $user = User::factory()->create();
    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->post('/confirm-password', ['password' => 'wrong-'.$i])
            ->assertSessionHasErrors('password');
    }

    // The sixth attempt is refused before the password is checked.
    $this->actingAs($user)->post('/confirm-password', ['password' => 'password'])
        ->assertSessionHasErrors('throttle')
        ->assertSessionMissing('auth.password_confirmed_at');
    $this->actingAs($user)->postJson('/confirm-password', ['password' => 'password'])->assertStatus(429);
});

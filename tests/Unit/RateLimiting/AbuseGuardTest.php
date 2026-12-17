<?php

use App\Support\RateLimiting\AbuseGuard;
use Tests\Support\UnavailableCacheStore;

test('AbuseGuard helpers fail open when the shared rate-limit store is unavailable', function () {
    useUnavailableRateLimitStore();

    $guard = app(AbuseGuard::class);
    $cooldownKey = 'test-cooldown';
    $token = 'test-confirmation-token';

    expect($guard->onCooldown($cooldownKey, 60))->toBeFalse()
        ->and($guard->secondsUntilAvailable($cooldownKey))->toBe(0);

    $guard->touchCooldown($cooldownKey, 60);
    $guard->clearTokenFailures($token);
    $guard->recordTokenFailure($token);

    expect($guard->onCooldown($cooldownKey, 60))->toBeFalse()
        ->and($guard->tokenLocked($token, 1))->toBeFalse()
        ->and(UnavailableCacheStore::$attempts)->toBeGreaterThan(0);
});

test('configured decay is in minutes and becomes a window in seconds', function () {
    config([
        'rate_limiting.limits.login.email_ip' => ['max' => 5, 'decay' => 1],
        'rate_limiting.limits.application.hourly' => ['max' => 10, 'decay' => 60],
    ]);
    $guard = app(AbuseGuard::class);

    expect($guard->limit('login.email_ip')->decaySeconds)->toBe(60)
        ->and($guard->limit('login.email_ip')->maxAttempts)->toBe(5)
        ->and($guard->limit('application.hourly')->decaySeconds)->toBe(3600);
});

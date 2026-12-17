<?php

it('defaults production session cookies to secure when no override is set', function () {
    $restore = overrideEnvironment(['APP_ENV' => 'production', 'SESSION_SECURE_COOKIE' => null]);

    try {
        $session = require base_path('config/session.php');

        expect($session['secure'])->toBeTrue()
            ->and($session['http_only'])->toBeTrue()
            ->and($session['same_site'])->toBe('lax');
    } finally {
        $restore();
    }
});

it('allows an explicit session cookie secure override', function () {
    $restore = overrideEnvironment(['APP_ENV' => 'production', 'SESSION_SECURE_COOKIE' => 'false']);

    try {
        $session = require base_path('config/session.php');

        expect($session['secure'])->toBeFalse();
    } finally {
        $restore();
    }
});

/**
 * Laravel's env() reads $_SERVER and $_ENV before getenv(), and PHPUnit
 * populates both from phpunit.xml, so all three sources must be overridden.
 *
 * @param  array<string, string|null>  $values  null unsets the variable
 * @return Closure(): void restores the previous values
 */
function overrideEnvironment(array $values): Closure
{
    $previous = [];

    foreach ($values as $name => $value) {
        $previous[$name] = [
            'getenv' => getenv($name),
            'env' => $_ENV[$name] ?? null,
            'server' => $_SERVER[$name] ?? null,
            'hadEnv' => array_key_exists($name, $_ENV),
            'hadServer' => array_key_exists($name, $_SERVER),
        ];

        if ($value === null) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        } else {
            putenv($name.'='.$value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    return function () use ($previous): void {
        foreach ($previous as $name => $state) {
            $state['getenv'] === false ? putenv($name) : putenv($name.'='.$state['getenv']);

            if ($state['hadEnv']) {
                $_ENV[$name] = $state['env'];
            } else {
                unset($_ENV[$name]);
            }

            if ($state['hadServer']) {
                $_SERVER[$name] = $state['server'];
            } else {
                unset($_SERVER[$name]);
            }
        }
    };
}

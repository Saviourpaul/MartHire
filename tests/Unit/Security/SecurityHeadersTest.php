<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

test('it adds baseline browser security headers without replacing stricter response headers', function () {
    $response = new Response;
    $response->headers->set('Referrer-Policy', 'no-referrer');
    $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");

    $result = (new SecurityHeaders)->handle(Request::create('/'), fn () => $response);

    expect($result->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($result->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($result->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($result->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; sandbox");

    $ordinaryResponse = (new SecurityHeaders)->handle(Request::create('/'), fn () => new Response);

    expect($ordinaryResponse->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'self'");
});

test('only the billing pages may send forms on to Polar checkout and portal', function () {
    $billing = Request::create('/organisations/billing');
    $billing->setRouteResolver(fn () => app('router')->getRoutes()->getByName('organisations.billing.show')->bind($billing));

    $billingCsp = (new SecurityHeaders)->handle($billing, fn () => new Response)->headers->get('Content-Security-Policy');
    $otherCsp = (new SecurityHeaders)->handle(Request::create('/'), fn () => new Response)->headers->get('Content-Security-Policy');

    expect($billingCsp)->toContain("form-action 'self' https://polar.sh https://*.polar.sh")
        ->and($otherCsp)->toContain("form-action 'self';")
        ->and($otherCsp)->not->toContain('polar.sh');
});

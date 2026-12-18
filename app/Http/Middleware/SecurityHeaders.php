<?php

namespace App\Http\Middleware;

use App\Services\VideoRoom\VideoRoomProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = $this->buildCsp($request);
        $permissions = 'camera=(), microphone=(), geolocation=()';

        // The interview room pages alone may use the camera, microphone and screen
        // capture, and connect to the video service.
        if ($this->isRoomPage($request)) {
            $permissions = 'camera=(self), microphone=(self), display-capture=(self), geolocation=()';
            $csp = $this->roomCsp($csp);
        }

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => $permissions,
            'Content-Security-Policy' => $csp,
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ] as $header => $value) {
            if (! $response->headers->has($header)) {
                $response->headers->set($header, $value);
            }
        }

        // Only over HTTPS, so local HTTP development is unaffected. No
        // includeSubDomains: other subdomains may not be served over HTTPS.
        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function isRoomPage(Request $request): bool
    {
        return $request->routeIs('interviews.room.show', 'organisations.interviews.room.show');
    }

    /**
     * Adds the video service to the existing connect-src (browsers honour only the
     * first copy of a directive) and allows local media and the SDK's workers.
     */
    private function roomCsp(string $csp): string
    {
        $host = parse_url(app(VideoRoomProvider::class)->serverUrl(), PHP_URL_HOST);

        if ($host) {
            $csp = preg_replace('/connect-src ([^;]*)/', "connect-src $1 wss://{$host} https://{$host}", $csp, 1);
        }

        return $csp."; media-src 'self' blob:; worker-src 'self' blob:";
    }

    private function buildCsp(Request $request): string
    {
        $isAdmin = $request->routeIs('admin.*') || $request->routeIs('organisations.*') || $request->routeIs('client.*') || $request->routeIs('notifications.*');
        $isPublic = ! $request->user();

        // Alpine.js uses new Function() for expression evaluation; Reverb needs WebSocket connections
        // Hashes for inline theme-handling scripts in app.blade.php and guest.blade.php
        // Plus additional inline script on homepage (likely from Vite/Laravel)
        $inlineScriptHashes = "'sha256-L29LwjcSyWEeRFccZCsJ694IIuP3gSqB1ZVczF8AbDQ=' 'sha256-7T/FUXIAyHDjFHcW7oz6/ZitXke0/3QU+rwq7K0sytI=' 'sha256-zjySGXxP/K+1HCi7+lsi6EIGv0uvIw7MrdT8o1mSJek='";

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-eval' {$inlineScriptHashes}".($isAdmin ? " 'unsafe-inline'" : "").($isPublic ? " https://cdn.jsdelivr.net" : ""),
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
            "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net data:",
            "img-src 'self' data: https: blob:",
            "connect-src 'self'".($isAdmin ? " https://*.pusher.com wss://*.pusher.com ws://localhost:8080 wss://localhost:8080" : " ws://localhost:8080 wss://localhost:8080"),
            "frame-src 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'".$this->billingFormTargets($request),
            "base-uri 'self'",
            "object-src 'none'",
        ];

        if ($isAdmin) {
            // Allow inline scripts/styles for admin panel (Livewire/FluxUI)
            $directives[] = "script-src-elem 'self' 'unsafe-inline' https://cdn.jsdelivr.net";
        }

        // Nonce for inline scripts if needed
        $nonce = $request->attributes->get('csp_nonce');
        if ($nonce) {
            $directives = array_map(fn ($d) => str_replace("'self'", "'self' 'nonce-{$nonce}'", $d), $directives);
        }

        return implode('; ', $directives);

    }

    /**
     * The billing page's Upgrade and Manage subscription forms post to Marthire, which then
     * redirects to Polar's hosted checkout or customer portal. Browsers check form-action against
     * that redirect too, so only the billing pages may send the form on to Polar.
     */
    private function billingFormTargets(Request $request): string
    {
        if (! $request->routeIs('organisations.billing.*')) {
            return '';
        }

        // Covers polar.sh and its sandbox.polar.sh / hosted-checkout subdomains.
        return ' https://polar.sh https://*.polar.sh';
    }
}

<?php

namespace App\Http\Middleware;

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

        foreach ([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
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

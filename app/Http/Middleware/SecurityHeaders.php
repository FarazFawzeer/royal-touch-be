<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Basic browser protections on every response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (! $request->is('api/*')) {
            // The admin panel must never be shown inside another site's frame (click-jacking).
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            // Private staff portal: search engines must not list or cache any page of it.
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }
        if ($request->user()) {
            // Signed-in pages hold business data: don't let the browser keep them after logout.
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}

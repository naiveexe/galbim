<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Header keamanan untuk semua halaman: anti clickjacking, anti sniffing, CSP, HSTS
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $h->remove('X-Powered-By');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (! $h->has('Content-Security-Policy')) {
            $cdn = 'https://cdn.jsdelivr.net https://cdnjs.cloudflare.com';
            $h->set('Content-Security-Policy', implode('; ', array_filter([
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' blob: $cdn https://esm.sh https://static.cloudflareinsights.com",
                "worker-src 'self' blob: $cdn",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com $cdn",
                "font-src 'self' data: https://fonts.gstatic.com $cdn",
                "img-src 'self' data: blob: https:",
                "media-src 'self' data: blob:",
                "connect-src 'self' data: blob: https:",
                "frame-src 'self' blob: data:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
                $request->isSecure() ? 'upgrade-insecure-requests' : null,
            ])));
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk setiap respons.
 * - Tidak boleh ditampilkan dalam iframe situs lain (clickjacking).
 * - Browser tidak menebak jenis file (MIME sniffing).
 * - Mesin pencari tidak mengindeks aplikasi rekam medis (kecuali halaman website publik).
 * - Kamera/mikrofon/lokasi tidak dipakai.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Aplikasi internal tidak diindeks; halaman website publik (public.*) boleh.
        if (! $request->routeIs('public.*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

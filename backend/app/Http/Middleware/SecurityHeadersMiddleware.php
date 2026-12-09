<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 1. Mencegah browser menebak tipe MIME file secara sembarangan (MIME Sniffing)
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // 2. Mencegah situs disisipkan dalam <iframe> situs lain (Anti-Clickjacking)
        $response->headers->set('X-Frame-Options', 'DENY');

        // 3. Membatasi kebocoran URL referrer saat berpindah ke domain eksternal
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 4. Menonaktifkan akses fitur perangkat keras browser yang tidak digunakan
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // 5. Membatasi sumber skrip, gaya, gambar, font, dan koneksi API (Anti-XSS & Clickjacking)
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; object-src 'none'; img-src 'self' data: blob: https:; font-src 'self' data: https:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline'; connect-src 'self' https:;"
        );

        // 6. Memaksa koneksi HTTPS (HSTS) pada lingkungan produksi
        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }
}

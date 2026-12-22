<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTP Security Headers
    |--------------------------------------------------------------------------
    |
    | Header ini dipasang oleh App\Http\Middleware\SecurityHeaders pada setiap
    | response. Jangan memasang header yang sama lagi di web server (Apache /
    | Nginx) agar tidak terjadi duplikasi.
    |
    */

    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
    ],

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | Disusun dari asset yang benar-benar dipakai view Blade:
    | - cdn.tailwindcss.com          : Tailwind Play CDN (menyuntik <style>)
    | - cdn.jsdelivr.net             : Alpine.js (butuh 'unsafe-eval') dan SweetAlert2
    | - cdnjs.cloudflare.com         : Font Awesome 6.4.0 (CSS + webfont)
    | - inline <script>, <style>, onclick/onsubmit : butuh 'unsafe-inline'
    |
    | Default: enforce. Mode ini sudah diuji di browser headless pada 58
    | halaman untuk 4 role tanpa pelanggaran (retest 22 Desember 2026). Jika menambah
    | CDN/asset baru, set CSP_REPORT_ONLY=true sementara lalu cek console browser.
    |
    */

    'csp' => [
        'enabled' => env('CSP_ENABLED', true),
        'report_only' => env('CSP_REPORT_ONLY', false),
        'report_uri' => env('CSP_REPORT_URI'),
        'directives' => [
            'default-src' => ["'self'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'object-src' => ["'none'"],
            'script-src' => [
                "'self'",
                "'unsafe-inline'",
                "'unsafe-eval'",
                'https://cdn.tailwindcss.com',
                'https://cdn.jsdelivr.net',
            ],
            'style-src' => [
                "'self'",
                "'unsafe-inline'",
                'https://cdnjs.cloudflare.com',
            ],
            'font-src' => ["'self'", 'data:', 'https://cdnjs.cloudflare.com'],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'connect-src' => ["'self'"],
            'frame-src' => ["'self'"],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Strict Transport Security
    |--------------------------------------------------------------------------
    |
    | Hanya dikirim pada request HTTPS. Aktifkan di production setelah HTTPS
    | dipastikan berjalan permanen di seluruh domain.
    |
    */

    // Proxy terpercaya (EthioDeploy): "*" atau daftar IP dipisah koma. Kosong = tidak ada.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'hsts' => [
        'enabled' => env('SECURITY_HSTS', false),
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
    ],

];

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
    | Header yang sudah dipasang platform hosting (mis. Nginx EthioDeploy) pada setiap
    | response. Aplikasi tidak mengirimnya lagi agar header tidak ganda.
    | Contoh: SECURITY_PLATFORM_HEADERS="X-Content-Type-Options,X-Frame-Options"
    */
    'platform_headers' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SECURITY_PLATFORM_HEADERS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | Disusun dari asset yang benar-benar dipakai view Blade:
    | - cdn.tailwindcss.com          : Tailwind Play CDN (menyuntik <style>)
    | - cdn.jsdelivr.net             : SweetAlert2
    | - cdnjs.cloudflare.com         : Font Awesome 6.4.0 (CSS + webfont)
    |
    | Skrip: tanpa 'unsafe-inline' dan 'unsafe-eval'. Setiap <script> di Blade wajib
    | memakai nonce="{{ app('csp.nonce') }}"; token "'nonce'" di bawah diganti
    | middleware dengan nonce request. Jangan memakai atribut onclick/onsubmit;
    | pakai data-action (lihat components/ui-actions.blade.php).
    |
    | Style: 'unsafe-inline' masih diperlukan karena Tailwind Play CDN dan
    | SweetAlert2 menyuntik <style> saat runtime (tanpa nonce).
    |
    | Default: enforce. Jika menambah CDN/asset baru, set CSP_REPORT_ONLY=true
    | sementara lalu cek console browser.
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
                "'nonce'",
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

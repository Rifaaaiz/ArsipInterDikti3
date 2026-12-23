<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_login_page_has_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('X-Powered-By');
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $this->assertStringContainsString(
            "frame-ancestors 'self'",
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_csp_can_switch_to_report_only(): void
    {
        config(['security.csp.report_only' => true]);

        $response = $this->get('/login');

        $response->assertHeader('Content-Security-Policy-Report-Only');
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_redirect_for_guest_still_has_security_headers(): void
    {
        $response = $this->get('/super-admin');

        $response->assertRedirect('/login');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['username' => 'tidak-ada', 'password' => 'salah']);
        }

        $this->post('/login', ['username' => 'tidak-ada', 'password' => 'salah'])
            ->assertStatus(429);
    }
    public function test_script_policy_uses_nonce_without_unsafe_inline_or_eval(): void
    {
        $response = $this->get('/login');

        $policy = (string) $response->headers->get('Content-Security-Policy');
        preg_match("/script-src ([^;]+)/", $policy, $scriptSrc);
        $this->assertNotEmpty($scriptSrc);
        $this->assertStringNotContainsString("'unsafe-inline'", $scriptSrc[1]);
        $this->assertStringNotContainsString("'unsafe-eval'", $scriptSrc[1]);
        $this->assertMatchesRegularExpression("/'nonce-([A-Za-z0-9+\/=]{20,})'/", $scriptSrc[1]);

        preg_match("/'nonce-([^']+)'/", $scriptSrc[1], $nonce);
        preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $tags);
        $this->assertNotEmpty($tags[0]);
        foreach ($tags[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$nonce[1].'"', $tag);
        }
    }

    public function test_nonce_changes_per_request(): void
    {
        $first = (string) $this->get('/login')->headers->get('Content-Security-Policy');
        $this->refreshApplication();
        $second = (string) $this->get('/login')->headers->get('Content-Security-Policy');

        preg_match("/'nonce-([^']+)'/", $first, $a);
        preg_match("/'nonce-([^']+)'/", $second, $b);
        $this->assertNotSame($a[1], $b[1]);
    }

    public function test_platform_headers_are_not_sent_twice(): void
    {
        config(['security.platform_headers' => ['X-Content-Type-Options', 'X-Frame-Options']]);

        $response = $this->get('/login');

        $response->assertHeaderMissing('X-Content-Type-Options');
        $response->assertHeaderMissing('X-Frame-Options');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_error_responses_keep_platform_headers_because_nginx_skips_them(): void
    {
        config(['security.platform_headers' => ['X-Content-Type-Options', 'X-Frame-Options']]);

        $response = $this->get('/halaman-yang-tidak-ada');

        $response->assertNotFound();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_no_blade_view_uses_inline_event_handlers_or_unnonced_scripts(): void
    {
        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($views as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $html = file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/\son[a-z]+\s*=\s*["\']/i',
                $html,
                $file->getPathname().' uses an inline event handler; use data-action instead.'
            );
            preg_match_all('/<script\b[^>]*>/i', $html, $tags);
            foreach ($tags[0] as $tag) {
                $this->assertStringContainsString('nonce=', $tag, $file->getPathname().' has a <script> without nonce.');
            }
        }
    }
}

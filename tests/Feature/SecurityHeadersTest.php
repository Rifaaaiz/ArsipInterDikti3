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
}

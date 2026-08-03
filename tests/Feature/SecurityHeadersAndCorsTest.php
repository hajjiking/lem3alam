<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecurityHeadersAndCorsTest extends TestCase
{
    #[Test]
    public function web_pages_emit_security_headers(): void
    {
        $response = $this->get(localized_route('login', [], 'en'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        $response->assertHeader('Content-Security-Policy');

        $contentSecurityPolicy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $contentSecurityPolicy);
        $this->assertStringContainsString("object-src 'none'", $contentSecurityPolicy);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $contentSecurityPolicy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $contentSecurityPolicy);
    }

    #[Test]
    public function api_routes_emit_security_headers(): void
    {
        $response = $this->getJson('/api/v1/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Content-Security-Policy');

        $contentSecurityPolicy = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-", $contentSecurityPolicy);
    }

    #[Test]
    public function cors_preflight_allows_configured_local_origin(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Authorization, Content-Type',
        ]);

        $response->assertSuccessful();
        $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    #[Test]
    public function cors_preflight_rejects_untrusted_shared_host_origin(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.googiehost.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Authorization',
        ]);

        $response->assertSuccessful();
        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }
}

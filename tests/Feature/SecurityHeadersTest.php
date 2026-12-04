<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAppInstalled;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_production_https_gets_hsts_and_a_report_only_policy(): void
    {
        $this->production();
        Route::get('/security-test', fn () => response('<p>Test</p>'));

        $this->get('https://store.example.test/security-test')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=86400')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy-Report-Only')
            ->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_http_redirect_preserves_path_and_query_and_uses_the_configured_origin(): void
    {
        $this->production();

        $this->get('http://store.example.test/cart?step=delivery')
            ->assertStatus(308)
            ->assertRedirect('https://store.example.test/cart?step=delivery')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_only_the_configured_proxy_can_forward_the_https_scheme(): void
    {
        $this->production();
        config(['security.trusted_proxies' => ['192.0.2.10']]);
        Route::get('/security-test', fn () => 'Test');
        $this->withHeaders(['X-Forwarded-Proto' => 'https']);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
            ->get('http://store.example.test/security-test')->assertStatus(308);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get('http://store.example.test/security-test')->assertOk()
            ->assertHeader('Strict-Transport-Security');
    }

    public function test_local_http_still_works_without_hsts(): void
    {
        Route::get('/security-test', fn () => 'Test');
        $this->get('/security-test')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_guest_cannot_open_the_admin_dashboard(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $this->getJson(route('admin.dashboard'))->assertUnauthorized();
    }

    private function production(): void
    {
        $this->app->instance('env', 'production');
        config([
            'app.url' => 'https://store.example.test',
            'security.enforce_https' => true,
            'security.hsts_max_age' => 86400,
            'security.csp_report_only' => true,
        ]);
    }
}

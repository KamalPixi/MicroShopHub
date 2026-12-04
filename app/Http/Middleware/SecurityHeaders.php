<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $isProduction = app()->isProduction();
        $canonicalUrl = (string) config('app.url');
        $httpsOrigin = $isProduction && config('security.enforce_https') && ! $request->isSecure()
            ? $this->httpsOrigin($canonicalUrl)
            : null;

        $response = $httpsOrigin
            ? new RedirectResponse($httpsOrigin.$request->getRequestUri(), 308)
            : $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($isProduction && $request->isSecure() && ($maxAge = (int) config('security.hsts_max_age')) > 0) {
            $headers->set('Strict-Transport-Security', "max-age={$maxAge}");
        }

        if ($isProduction && config('security.csp_report_only') && str_contains((string) $headers->get('Content-Type'), 'text/html')) {
            $headers->set('Content-Security-Policy-Report-Only', "default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
        }

        return $response;
    }

    private function httpsOrigin(string $url): ?string
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            return null;
        }

        return 'https://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}

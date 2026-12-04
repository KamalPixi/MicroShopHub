<?php

return [
    'enforce_https' => env('SECURITY_ENFORCE_HTTPS', false),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
    'hsts_max_age' => env('SECURITY_HSTS_MAX_AGE', 86400),
    'csp_report_only' => env('SECURITY_CSP_REPORT_ONLY', true),
];

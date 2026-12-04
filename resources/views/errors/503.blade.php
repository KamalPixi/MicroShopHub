@php
    $storeName = config('app.name', 'TechParisien');
    $storeSlogan = 'Computers, Mobile & Smart Gadgets.';
    $primaryColor = '#053682';
    $secondaryColor = '#DA1725';
    $supportEmail = '';
    $logoUrl = file_exists(public_path('images/seed/logos/techparisien-logo.jpg'))
        ? asset('images/seed/logos/techparisien-logo.jpg')
        : null;

    try {
        $branding = \App\Support\MailBranding::resolve();
        $storeName = $branding['storeName'] ?: $storeName;
        $storeSlogan = $branding['storeSlogan'] ?: $storeSlogan;
        $primaryColor = $branding['primaryColor'] ?: $primaryColor;
        $secondaryColor = $branding['secondaryColor'] ?: $secondaryColor;
        $supportEmail = $branding['supportEmail'] ?: $supportEmail;
        $logoUrl = $branding['logoUrl'] ?: $logoUrl;
    } catch (\Throwable $e) {
        // Fallback to static brand defaults when database is unavailable during maintenance.
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $storeName }} — Under Maintenance</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: radial-gradient(circle at 85% 15%, rgba(218, 23, 37, 0.08), transparent 42%),
                        radial-gradient(circle at 15% 85%, rgba(5, 54, 130, 0.09), transparent 45%),
                        #f4f6f9;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
            text-align: center;
        }
        .top-bar {
            height: 5px;
            background: linear-gradient(90deg, {{ $primaryColor }} 0%, {{ $secondaryColor }} 100%);
        }
        .card-body {
            padding: 36px 28px 32px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            text-align: left;
        }
        .brand img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            flex-shrink: 0;
        }
        .brand-name {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: {{ $primaryColor }};
            line-height: 1.15;
        }
        .brand-slogan {
            margin-top: 3px;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #64748b;
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 16px;
        }
        .dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: {{ $secondaryColor }};
        }
        h1 {
            margin: 0 0 10px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            line-height: 1.25;
        }
        p.lead {
            margin: 0 auto;
            max-width: 420px;
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
        }
        .support {
            margin-top: 26px;
            padding-top: 20px;
            border-top: 1px solid #f1f5f9;
            font-size: 13px;
            color: #64748b;
        }
        .support a {
            color: {{ $primaryColor }};
            font-weight: 600;
            text-decoration: none;
        }
        .support a:hover {
            text-decoration: underline;
        }
        @media (max-width: 480px) {
            .card-body { padding: 28px 20px 24px; }
            h1 { font-size: 21px; }
        }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="top-bar"></div>
        <div class="card-body">
            <div class="brand">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $storeName }} Logo">
                @endif
                <div>
                    <div class="brand-name">{{ $storeName }}</div>
                    @if($storeSlogan)
                        <div class="brand-slogan">{{ $storeSlogan }}</div>
                    @endif
                </div>
            </div>

            <div>
                <span class="pill">
                    <span class="dot"></span>
                    Scheduled Maintenance
                </span>
            </div>

            <h1>We&rsquo;re making a few upgrades</h1>
            <p class="lead">
                Our storefront is briefly offline for maintenance and improvements. We&rsquo;ll be back online shortly — thank you for your patience.
            </p>

            @if($supportEmail)
                <div class="support">
                    Need urgent help? Contact us at
                    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                </div>
            @endif
        </div>
    </main>
</body>
</html>

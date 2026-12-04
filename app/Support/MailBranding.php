<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MailBranding
{
    public static function resolve(): array
    {
        $settings = Setting::whereIn('key', [
            'shop_name',
            'site_title',
            'shop_logo',
            'branding_color',
            'secondary_color',
            'footer_support_email',
            'footer_copyright_text',
        ])->pluck('value', 'key')->toArray();

        $storeName = trim((string) ($settings['shop_name'] ?? '')) ?: config('app.name', 'TechParisien');
        $storeSlogan = trim((string) ($settings['site_title'] ?? ''));
        $primaryColor = self::sanitizeHex($settings['branding_color'] ?? '#053682', '#053682');
        $secondaryColor = self::sanitizeHex($settings['secondary_color'] ?? '#DA1725', '#DA1725');
        $supportEmail = trim((string) ($settings['footer_support_email'] ?? ''));

        $logoPath = trim((string) ($settings['shop_logo'] ?? ''));
        $logoUrl = null;
        if ($logoPath !== '') {
            if (Str::startsWith($logoPath, ['http://', 'https://'])) {
                $logoUrl = $logoPath;
            } elseif (Storage::disk('media')->exists($logoPath)) {
                $logoUrl = Storage::disk('media')->url($logoPath);
            } else {
                $logoUrl = Storage::url($logoPath);
            }
        } elseif (file_exists(public_path('images/seed/logos/techparisien-logo.jpg'))) {
            $logoUrl = asset('images/seed/logos/techparisien-logo.jpg');
        }

        $copyright = trim((string) ($settings['footer_copyright_text'] ?? ''));
        $copyright = $copyright !== ''
            ? str_replace('{year}', date('Y'), $copyright)
            : '© ' . date('Y') . ' ' . $storeName . '. ' . __('All rights reserved.');

        return [
            'storeName' => $storeName,
            'storeSlogan' => $storeSlogan,
            'logoUrl' => $logoUrl,
            'primaryColor' => $primaryColor,
            'secondaryColor' => $secondaryColor,
            'supportEmail' => $supportEmail,
            'storeUrl' => url('/'),
            'copyright' => $copyright,
        ];
    }

    protected static function sanitizeHex(?string $value, string $fallback): string
    {
        $value = trim((string) $value);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? $value : $fallback;
    }
}

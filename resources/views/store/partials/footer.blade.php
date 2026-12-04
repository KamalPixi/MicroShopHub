@php
    $footerSettings = $footerSettings ?? [];
    $storeName = $storeName ?? __('store.shop_name_default');
    $storeLogo = $storeLogo ?? '';
    $storeSlogan = $storeSlogan ?? '';
    $year = date('Y');
    $footerTitle = $footerSettings['footer_about_title'] ?? $storeName;
    $footerDescription = $footerSettings['footer_about_description'] ?? __('store.support_intro');
    $footerLinksTitle = !empty($footerSettings['footer_links_title']) && $footerSettings['footer_links_title'] !== 'Quick Links'
        ? $footerSettings['footer_links_title']
        : __('store.footer_quick_links');
    $footerSupportTitle = !empty($footerSettings['footer_support_title']) && $footerSettings['footer_support_title'] !== 'Customer Support'
        ? $footerSettings['footer_support_title']
        : __('store.customer_support');
    $footerPolicyTitle = !empty($footerSettings['footer_policy_title']) && $footerSettings['footer_policy_title'] !== 'Policies'
        ? $footerSettings['footer_policy_title']
        : __('store.policies');
    $quickLinks = [
        ['label' => !empty($footerSettings['footer_link_1_label']) && $footerSettings['footer_link_1_label'] !== 'About Us' ? $footerSettings['footer_link_1_label'] : __('store.about_us'), 'url' => $footerSettings['footer_link_1_url'] ?? '/about'],
        ['label' => !empty($footerSettings['footer_link_2_label']) && $footerSettings['footer_link_2_label'] !== 'Contact' ? $footerSettings['footer_link_2_label'] : __('store.contact_us'), 'url' => $footerSettings['footer_link_2_url'] ?? '/contact'],
        ['label' => !empty($footerSettings['footer_link_3_label']) && $footerSettings['footer_link_3_label'] !== 'FAQ' ? $footerSettings['footer_link_3_label'] : __('store.faq'), 'url' => $footerSettings['footer_link_3_url'] ?? '/faq'],
        ['label' => !empty($footerSettings['footer_link_4_label']) && $footerSettings['footer_link_4_label'] !== 'Shipping Info' ? $footerSettings['footer_link_4_label'] : __('store.shipping_info'), 'url' => $footerSettings['footer_link_4_url'] ?? '/shipping'],
    ];
    $policyLinks = [
        ['label' => !empty($footerSettings['footer_policy_1_label']) && $footerSettings['footer_policy_1_label'] !== 'Privacy Policy' ? $footerSettings['footer_policy_1_label'] : __('store.privacy_policy'), 'url' => $footerSettings['footer_policy_1_url'] ?? '/privacy-policy'],
        ['label' => !empty($footerSettings['footer_policy_2_label']) && $footerSettings['footer_policy_2_label'] !== 'Terms of Service' ? $footerSettings['footer_policy_2_label'] : __('store.terms_of_service'), 'url' => $footerSettings['footer_policy_2_url'] ?? '/terms'],
        ['label' => !empty($footerSettings['footer_policy_3_label']) && $footerSettings['footer_policy_3_label'] !== 'Cookie Policy' ? $footerSettings['footer_policy_3_label'] : __('store.cookie_policy'), 'url' => $footerSettings['footer_policy_3_url'] ?? '/cookie-policy'],
        ['label' => !empty($footerSettings['footer_policy_4_label']) && $footerSettings['footer_policy_4_label'] !== 'Refund Policy' ? $footerSettings['footer_policy_4_label'] : __('store.refund_policy'), 'url' => $footerSettings['footer_policy_4_url'] ?? '/refund-policy'],
    ];
    $normalizeSocialUrl = function (?string $url): string {
        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        if (preg_match('/^(https?:)?\\/\\//i', $url) || str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
            return $url;
        }

        return 'https://' . ltrim($url, '/');
    };
    $copyrightText = str_replace('{year}', $year, $footerSettings['footer_copyright_text'] ?? '© {year} ' . $storeName . '. ' . __('store.all_rights_reserved'));
@endphp

<footer class="bg-gray-900 text-white mt-4">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    @if(!empty($storeLogo))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('media')->url($storeLogo) }}" alt="{{ $storeName }}" class="h-10 w-10 shrink-0 rounded-2xl object-cover border border-gray-800 bg-gray-800/20">
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-primary text-white font-bold">
                            {{ strtoupper(substr($storeName, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0 leading-tight">
                        <h3 class="text-lg font-bold text-white leading-tight">{{ $footerTitle }}</h3>
                        @if(!empty($storeSlogan))
                            <p class="mt-0.5 text-[11px] leading-snug uppercase tracking-wider text-gray-300">{{ $storeSlogan ?: __('store.shop_slogan_default') }}</p>
                        @endif
                    </div>
                </div>
                <p class="text-gray-400 text-sm mb-4">{{ $footerDescription }}</p>

                <div class="flex space-x-4">
                    @if(!empty($footerSettings['footer_social_facebook_url'] ?? ''))
                        <a href="{{ $normalizeSocialUrl($footerSettings['footer_social_facebook_url']) }}" target="_blank" rel="noopener noreferrer" class="text-gray-400 hover:text-primary transition-colors" aria-label="Facebook">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.52 1.5-3.9 3.8-3.9 1.1 0 2.25.2 2.25.2v2.48H15.2c-1.25 0-1.63.78-1.63 1.57V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z"/></svg>
                        </a>
                    @endif
                    @if(!empty($footerSettings['footer_social_x_url'] ?? ''))
                        <a href="{{ $normalizeSocialUrl($footerSettings['footer_social_x_url']) }}" target="_blank" rel="noopener noreferrer" class="text-gray-400 hover:text-primary transition-colors" aria-label="X">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M18.9 2H22l-6.93 7.92L23.2 22h-6.35l-4.97-6.43L6.23 22H3.1l7.46-8.52L0.8 2h6.52l4.47 5.8L18.9 2zm-1.12 18h1.72L6.42 3.96H4.57L17.78 20z"/></svg>
                        </a>
                    @endif
                    @if(!empty($footerSettings['footer_social_instagram_url'] ?? ''))
                        <a href="{{ $normalizeSocialUrl($footerSettings['footer_social_instagram_url']) }}" target="_blank" rel="noopener noreferrer" class="text-gray-400 hover:text-primary transition-colors" aria-label="Instagram">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="18" height="18" rx="5" ry="5"></rect>
                                <path d="M8 12a4 4 0 118 0 4 4 0 01-8 0z"></path>
                                <path d="M17.5 6.5h.01"></path>
                            </svg>
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <h4 class="font-semibold mb-4">{{ $footerLinksTitle }}</h4>
                <ul class="space-y-2 text-sm">
                    @foreach($quickLinks as $link)
                        @if(!empty($link['label']))
                            <li><a href="{{ url($link['url']) }}" class="text-gray-400 hover:text-primary">{{ $link['label'] }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </div>

            <div>
                <h4 class="font-semibold mb-4">{{ $footerSupportTitle }}</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    @if(!empty($footerSettings['footer_support_email'] ?? ''))
                        <li>📧 {{ $footerSettings['footer_support_email'] }}</li>
                    @endif
                    @if(!empty($footerSettings['footer_support_phone'] ?? ''))
                        <li>📞 {{ $footerSettings['footer_support_phone'] }}</li>
                    @endif
                    @if(!empty($footerSettings['footer_support_hours_1'] ?? ''))
                        <li>🕒 {{ $footerSettings['footer_support_hours_1'] }}</li>
                    @endif
                    @if(!empty($footerSettings['footer_support_hours_2'] ?? ''))
                        <li>🕒 {{ $footerSettings['footer_support_hours_2'] }}</li>
                    @endif
                </ul>
            </div>

            <div>
                <h4 class="font-semibold mb-4">{{ $footerPolicyTitle }}</h4>
                <ul class="space-y-2 text-sm">
                    @foreach($policyLinks as $link)
                        @if(!empty($link['label']))
                            <li><a href="{{ url($link['url']) }}" class="text-gray-400 hover:text-primary">{{ $link['label'] }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="border-t border-gray-800 mt-8 pt-8 text-center">
            <div class="flex flex-col sm:flex-row justify-between items-center gap-3 text-sm">
                <p class="text-gray-400">{{ $copyrightText }}</p>
            </div>
        </div>
    </div>
</footer>

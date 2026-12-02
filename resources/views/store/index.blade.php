@extends('store.layouts.app')
@section('title', ($siteStoreName ?? config('app.name', 'ShopHub')) . ' - Home')

@section('content')

@php
    $homepageSettings = $homepageSettings ?? [];
    $heroTitle = ($homepageSettings['home_hero_title'] ?? '') === 'Find what fits your life'
        ? __('store.hero_title_default')
        : ($homepageSettings['home_hero_title'] ?? __('store.hero_title_default'));
    $heroSubtitle = ($homepageSettings['home_hero_subtitle'] ?? '') === 'Curated products, fast delivery, and a storefront built for easy browsing.'
        ? __('store.hero_subtitle_default')
        : ($homepageSettings['home_hero_subtitle'] ?? __('store.hero_subtitle_default'));
    $newsletterTitle = ($homepageSettings['home_newsletter_title'] ?? '') === 'Stay Updated'
        ? __('store.stay_updated')
        : ($homepageSettings['home_newsletter_title'] ?? __('store.stay_updated'));
    $newsletterSubtitle = $homepageSettings['home_newsletter_subtitle']
        ?? 'Subscribe for new arrivals, exclusive offers, and restock alerts.';
@endphp

@if($homepageSettings['home_hero_enabled'] ?? true)
<section
    class="relative overflow-hidden rounded-3xl text-white mb-10 border border-white/10 shadow-[0_20px_50px_rgba(15,23,42,0.18)]"
    style="background: radial-gradient(circle at 88% 18%, color-mix(in srgb, var(--color-secondary) 42%, transparent) 0%, transparent 48%), linear-gradient(135deg, #041b44 0%, var(--color-primary) 55%, #071e46 100%);"
>
    <div class="absolute inset-0 opacity-20 pointer-events-none">
        <div class="absolute -top-20 -right-24 h-72 w-72 rounded-full bg-white/20 blur-3xl"></div>
        <div class="absolute -bottom-28 -left-16 h-80 w-80 rounded-full bg-accent blur-3xl opacity-20"></div>
        <div class="absolute left-1/2 top-1/2 h-40 w-40 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white/10 blur-2xl"></div>
    </div>

    @if(($homepageSettings['home_banner_type'] ?? 'split') === 'text_only')
        <div class="relative z-10 grid gap-3 px-6 py-6 md:grid-cols-[1.15fr_0.85fr] md:px-10 md:py-8">
            <div class="flex flex-col justify-center">
                <h1 class="text-2xl md:text-4xl font-extrabold leading-tight tracking-tight">
                    {{ $heroTitle }}
                </h1>
                <p class="mt-2 max-w-3xl text-sm md:text-base leading-5 text-white/82">
                    {{ $heroSubtitle }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <a href="{{ $homepageSettings['home_hero_cta_url'] ?? route('store.search') }}" class="inline-flex items-center rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-primary shadow-sm transition hover:opacity-95">
                        {{ $homepageSettings['home_hero_cta_label'] ?? __('store.shop_now') }}
                    </a>
                    <a href="{{ route('store.search') }}" class="inline-flex items-center rounded-xl border border-white/25 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/15">
                        {{ __('store.browse_store') }}
                    </a>
                </div>

                <div class="mt-3 flex flex-wrap gap-2 text-xs">
                    @foreach(($homepageSettings['home_banner_chips'] ?? []) as $chip)
                        <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1.5">{{ $chip }}</span>
                    @endforeach
                </div>
            </div>

            <div class="self-center">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-sm">
                    <p class="text-[11px] uppercase tracking-[0.18em] text-white/70">{{ __('store.quick_actions') }}</p>
                    <div class="mt-2.5 space-y-2">
                        <a href="{{ route('store.search') }}" class="group flex items-center justify-between rounded-xl bg-white/10 px-3 py-2.5 transition hover:bg-white/15">
                            <div>
                                <p class="text-sm font-semibold">{{ __('store.browse_categories') }}</p>
                                <p class="mt-0.5 text-[11px] text-white/75">{{ __('store.browse_categories_hint') }}</p>
                            </div>
                            <span class="ml-3 inline-flex h-7 w-7 items-center justify-center rounded-full bg-white text-primary font-bold transition group-hover:translate-x-0.5">→</span>
                        </a>
                        <a href="{{ route('store.search', ['sort' => 'newest']) }}" class="group flex items-center justify-between rounded-xl bg-white/10 px-3 py-2.5 transition hover:bg-white/15">
                            <div>
                                <p class="text-sm font-semibold">{{ __('store.see_new_arrivals') }}</p>
                                <p class="mt-0.5 text-[11px] text-white/75">{{ __('store.see_new_arrivals_hint') }}</p>
                            </div>
                            <span class="ml-3 inline-flex h-7 w-7 items-center justify-center rounded-full bg-accent text-slate-900 font-bold transition group-hover:translate-x-0.5">→</span>
                        </a>
                        <a href="#newsletter" class="group flex items-center justify-between rounded-xl bg-white/10 px-3 py-2.5 transition hover:bg-white/15">
                            <div>
                                <p class="text-sm font-semibold">{{ __('store.stay_updated') }}</p>
                                <p class="mt-0.5 text-[11px] text-white/75">{{ __('store.stay_updated_hint') }}</p>
                            </div>
                            <span class="ml-3 inline-flex h-7 w-7 items-center justify-center rounded-full bg-white text-secondary font-bold transition group-hover:translate-x-0.5">→</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @elseif(($homepageSettings['home_banner_type'] ?? 'split') === 'split')
        <div
            class="relative z-10 grid gap-5 p-5 sm:p-6 lg:grid-cols-[1.3fr_0.7fr] js-home-banner-slider"
            data-autoplay="{{ ($homepageSettings['home_banner_autoplay_enabled'] ?? true) ? '1' : '0' }}"
        >
            <div class="relative w-full overflow-hidden rounded-2xl border border-white/15 bg-white/10 h-full shadow-lg" style="min-height: 310px;">
                @foreach($homeBannerSlides as $index => $slide)
                    <a
                        href="{{ $slide['link_url'] ?: '#' }}"
                        data-home-banner-slide
                        data-slide-index="{{ $index }}"
                        class="absolute inset-0 block transition-opacity duration-700 ease-out {{ $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
                    >
                        <img src="{{ $slide['image_url'] }}" alt="{{ $slide['alt'] ?? __('store.homepage_banner') }}" class="h-full w-full object-cover">
                    </a>
                @endforeach

                <div class="absolute inset-0 pointer-events-none" style="background: linear-gradient(to top, rgba(2, 6, 23, 0.45), transparent 45%);"></div>

                <div class="absolute bottom-4 left-4 right-4 flex items-center justify-between gap-3">
                    <div class="flex gap-2">
                        @foreach($homeBannerSlides as $index => $slide)
                            <button
                                type="button"
                                data-home-banner-dot
                                data-slide-index="{{ $index }}"
                                class="h-2.5 rounded-full transition-all duration-300 {{ $index === 0 ? 'w-8 bg-white' : 'w-2.5 bg-white/45' }}"
                                aria-label="Go to slide {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>

                    @if(count($homeBannerSlides) > 1)
                        <div class="flex gap-2">
                            <button type="button" data-home-banner-prev class="inline-flex h-9 w-9 items-center justify-center rounded-full text-white border border-white/15 hover:bg-white/25 transition" style="background: rgba(2, 6, 23, 0.48); backdrop-filter: blur(8px);" aria-label="Previous slide">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </button>
                            <button type="button" data-home-banner-next class="inline-flex h-9 w-9 items-center justify-center rounded-full text-white border border-white/15 hover:bg-white/25 transition" style="background: rgba(2, 6, 23, 0.48); backdrop-filter: blur(8px);" aria-label="Next slide">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-2xl border border-white/15 p-5 sm:p-6 shadow-sm" style="background: rgba(5, 16, 40, 0.48); backdrop-filter: blur(12px);">
                <div>
                    <div class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-white/90">
                        <span class="h-2 w-2 rounded-full bg-secondary"></span>
                        <span>{{ $siteStoreName ?? config('app.name', 'TechParisien') }}</span>
                    </div>

                    <h1 class="mt-3 text-2xl md:text-[1.7rem] font-extrabold leading-tight tracking-tight text-white">
                        {{ $heroTitle }}
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-white/80">
                        {{ $heroSubtitle }}
                    </p>
                </div>

                <div class="mt-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="{{ $homepageSettings['home_hero_cta_url'] ?? route('store.search') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-primary shadow-sm transition hover:opacity-95">
                            <span>{{ $homepageSettings['home_hero_cta_label'] ?? __('store.shop_now') }}</span>
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                            </svg>
                        </a>
                        <a href="{{ route('store.search') }}" class="inline-flex items-center justify-center rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                            {{ __('store.browse_store') }}
                        </a>
                    </div>

                    @if(!empty($homepageSettings['home_banner_chips'] ?? []))
                        <div class="border-t border-white/15 pt-3 flex flex-wrap gap-3 text-xs font-medium text-white/90">
                            @foreach($homepageSettings['home_banner_chips'] as $chip)
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>{{ $chip }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div
            class="relative z-10 w-full js-home-banner-slider"
            data-autoplay="{{ ($homepageSettings['home_banner_autoplay_enabled'] ?? true) ? '1' : '0' }}"
        >
            <div class="relative w-full overflow-hidden rounded-3xl bg-slate-950/30" style="height: clamp(190px, 22vw, 280px);">
                @foreach($homeBannerSlides as $index => $slide)
                    <a
                        href="{{ $slide['link_url'] ?: '#' }}"
                        data-home-banner-slide
                        data-slide-index="{{ $index }}"
                        class="absolute inset-0 block transition-opacity duration-700 ease-out {{ $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
                    >
                        <img src="{{ $slide['image_url'] }}" alt="{{ $slide['alt'] ?? __('store.homepage_banner') }}" class="h-full w-full object-cover">
                    </a>
                @endforeach

                <div class="absolute inset-0 pointer-events-none" style="background: linear-gradient(to top, rgba(2, 6, 23, 0.42), transparent 40%);"></div>

                <div class="absolute bottom-4 left-4 right-4 flex items-center justify-between gap-3">
                    <div class="flex gap-2">
                        @foreach($homeBannerSlides as $index => $slide)
                            <button
                                type="button"
                                data-home-banner-dot
                                data-slide-index="{{ $index }}"
                                class="h-2.5 rounded-full transition-all duration-300 {{ $index === 0 ? 'w-8 bg-white' : 'w-2.5 bg-white/45' }}"
                                aria-label="Go to slide {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>

                    @if(count($homeBannerSlides) > 1)
                        <div class="flex gap-2">
                            <button type="button" data-home-banner-prev class="inline-flex h-9 w-9 items-center justify-center rounded-full text-white border border-white/15 hover:bg-white/25 transition" style="background: rgba(2, 6, 23, 0.48); backdrop-filter: blur(8px);" aria-label="Previous slide">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </button>
                            <button type="button" data-home-banner-next class="inline-flex h-9 w-9 items-center justify-center rounded-full text-white border border-white/15 hover:bg-white/25 transition" style="background: rgba(2, 6, 23, 0.48); backdrop-filter: blur(8px);" aria-label="Next slide">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</section>
@endif

@if(!empty($activeFlashSale) && !empty($flashSaleMap))
    @include('store.partials.flash-sale', ['flashSale' => $activeFlashSale, 'flashSaleMap' => $flashSaleMap])
@endif

<!-- Shop by Category -->
@if($homepageSettings['home_shop_by_category_enabled'] ?? true)
    @include('store.partials.category-home', ['homepageSettings' => $homepageSettings, 'homeCategories' => $homeCategories])
@endif
@if($homepageSettings['home_featured_products_enabled'] ?? true)
    @include('store.partials.featured-products', ['homepageSettings' => $homepageSettings, 'featuredProducts' => $featuredProducts])
@endif
@if($homepageSettings['home_new_arrivals_enabled'] ?? true)
    @include('store.partials.new-arrivals', ['homepageSettings' => $homepageSettings, 'newArrivals' => $newArrivals])
@endif

<!-- Newsletter -->
@if($homepageSettings['home_newsletter_enabled'] ?? true)
<section
    id="newsletter"
    class="rounded-2xl p-6 md:p-8 text-white mb-8 shadow-sm border border-white/10"
    style="background: radial-gradient(circle at 90% 15%, color-mix(in srgb, var(--color-secondary) 38%, transparent) 0%, transparent 45%), linear-gradient(135deg, #041b44 0%, var(--color-primary) 65%, #071e46 100%);"
>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-center">
        <div class="text-left">
            <h2 class="text-2xl font-bold tracking-tight text-white">{{ $newsletterTitle }}</h2>
            <p class="mt-1.5 text-sm leading-relaxed text-white/80">{{ $newsletterSubtitle }}</p>
        </div>
        <div>
            <livewire:store.newsletter-subscribe />
        </div>
    </div>
</section>
@endif

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-home-banner-slider').forEach((slider) => {
            const slides = Array.from(slider.querySelectorAll('[data-home-banner-slide]'));
            const dots = Array.from(slider.querySelectorAll('[data-home-banner-dot]'));
            const prev = slider.querySelector('[data-home-banner-prev]');
            const next = slider.querySelector('[data-home-banner-next]');
            const autoplay = slider.dataset.autoplay === '1';

            if (!slides.length) {
                return;
            }

            let active = 0;
            let timer = null;

            const showSlide = (index) => {
                active = (index + slides.length) % slides.length;
                slides.forEach((slide, slideIndex) => {
                    const visible = slideIndex === active;
                    slide.classList.toggle('opacity-100', visible);
                    slide.classList.toggle('opacity-0', !visible);
                    slide.classList.toggle('pointer-events-none', !visible);
                });
                dots.forEach((dot, dotIndex) => {
                    const visible = dotIndex === active;
                    dot.classList.toggle('w-8', visible);
                    dot.classList.toggle('w-2.5', !visible);
                    dot.classList.toggle('bg-white', visible);
                    dot.classList.toggle('bg-white/45', !visible);
                });
            };

            const nextSlide = () => showSlide(active + 1);
            const prevSlide = () => showSlide(active - 1);

            dots.forEach((dot, dotIndex) => {
                dot.addEventListener('click', () => showSlide(dotIndex));
            });

            if (next) {
                next.addEventListener('click', nextSlide);
            }

            if (prev) {
                prev.addEventListener('click', prevSlide);
            }

            if (autoplay && slides.length > 1) {
                timer = window.setInterval(nextSlide, 3800);

                slider.addEventListener('mouseenter', () => {
                    if (timer) {
                        window.clearInterval(timer);
                        timer = null;
                    }
                });

                slider.addEventListener('mouseleave', () => {
                    if (!timer && slides.length > 1) {
                        timer = window.setInterval(nextSlide, 3800);
                    }
                });
            }

            showSlide(0);
        });
    });
</script>

@endsection

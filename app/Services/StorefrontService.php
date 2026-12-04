<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StorefrontService
{
    public function __construct(
        protected FlashSaleService $flashSaleService
    ) {}

    public function getHomepageData(): array
    {
        $activeFlashSale = $this->flashSaleService->currentSale();
        $flashSaleMap = $activeFlashSale ? $this->flashSaleService->productMap($activeFlashSale) : [];

        $homepageSettings = Setting::whereIn('key', [
            'home_hero_enabled',
            'home_banner_type',
            'home_banner_autoplay_enabled',
            'home_hero_title',
            'home_hero_subtitle',
            'home_hero_cta_label',
            'home_hero_cta_url',
            'home_banner_chips',
            'home_banner_slides',
            'home_category_navbar_enabled',
            'home_shop_by_category_enabled',
            'home_shop_by_category_title',
            'home_featured_products_enabled',
            'home_featured_products_title',
            'home_new_arrivals_enabled',
            'home_new_arrivals_title',
            'home_newsletter_enabled',
            'home_newsletter_title',
            'home_newsletter_subtitle',
        ])->pluck('value', 'key')->toArray();

        $homepageSettings['home_hero_enabled'] = filter_var($homepageSettings['home_hero_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_banner_type'] = $homepageSettings['home_banner_type'] ?? 'split';
        $homepageSettings['home_banner_autoplay_enabled'] = filter_var($homepageSettings['home_banner_autoplay_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_category_navbar_enabled'] = filter_var($homepageSettings['home_category_navbar_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_shop_by_category_enabled'] = filter_var($homepageSettings['home_shop_by_category_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_featured_products_enabled'] = filter_var($homepageSettings['home_featured_products_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_new_arrivals_enabled'] = filter_var($homepageSettings['home_new_arrivals_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $homepageSettings['home_newsletter_enabled'] = filter_var($homepageSettings['home_newsletter_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $rawSlides = $homepageSettings['home_banner_slides'] ?? '[]';
        $bannerSlides = is_string($rawSlides) ? json_decode($rawSlides, true) : $rawSlides;
        $homeBannerSlides = collect(is_array($bannerSlides) ? $bannerSlides : [])
            ->map(fn ($slide) => [
                'image_url' => $this->resolveSettingImageUrl($slide['image'] ?? ''),
                'link_url' => $slide['link_url'] ?? '',
                'alt' => $slide['alt'] ?? 'Homepage banner',
            ])
            ->filter(fn ($slide) => ! empty($slide['image_url']))
            ->values()
            ->all();

        $rawChips = $homepageSettings['home_banner_chips'] ?? '[]';
        $bannerChips = is_string($rawChips) ? json_decode($rawChips, true) : $rawChips;
        $homepageSettings['home_banner_chips'] = collect(is_array($bannerChips) ? $bannerChips : [])
            ->map(fn ($chip) => trim((string) ($chip['label'] ?? '')))
            ->filter()
            ->values()
            ->all();

        if (empty($homeBannerSlides)) {
            $homeBannerSlides = [
                [
                    'image_url' => 'https://placehold.co/1600x600?text=Banner+Slide+1',
                    'link_url' => '',
                    'alt' => 'Banner slide',
                ],
            ];
        }

        $homeCategories = Category::active()
            ->where('show_on_homepage', true)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $featuredProducts = Product::where([
            'status' => 1,
            'featured' => true,
        ])
            ->inRandomOrder()
            ->take(10)
            ->get();

        $newArrivals = Product::where('status', 1)
            ->latest()
            ->take(10)
            ->get();

        return compact(
            'homeCategories',
            'featuredProducts',
            'newArrivals',
            'homepageSettings',
            'homeBannerSlides',
            'activeFlashSale',
            'flashSaleMap'
        );
    }

    public function searchCatalog(Request $request): array
    {
        $activeFlashSale = $this->flashSaleService->currentSale();
        $flashSaleMap = $activeFlashSale ? $this->flashSaleService->productMap($activeFlashSale) : [];

        $query = $request->input('query');
        $categoryId = $request->input('category');
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');
        $sort = $request->input('sort', 'newest');
        $categoryFilterIds = $categoryId ? $this->resolveCategoryFilterIds((int) $categoryId) : [];

        $products = Product::where('status', 1)
            ->when($query, function ($q) use ($query) {
                return $q->where(function ($subQ) use ($query) {
                    $subQ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('description', 'like', '%' . $query . '%');
                });
            })
            ->when(! empty($categoryFilterIds), function ($q) use ($categoryFilterIds) {
                return $q->whereHas('categories', function ($catQ) use ($categoryFilterIds) {
                    $catQ->whereIn('categories.id', $categoryFilterIds);
                });
            })
            ->when($minPrice, fn ($q) => $q->where('price', '>=', $minPrice))
            ->when($maxPrice, fn ($q) => $q->where('price', '<=', $maxPrice))
            ->when($sort, function ($q) use ($sort) {
                return match ($sort) {
                    'price_low' => $q->orderBy('price', 'asc'),
                    'price_high' => $q->orderBy('price', 'desc'),
                    'oldest' => $q->orderBy('created_at', 'asc'),
                    default => $q->orderBy('created_at', 'desc'),
                };
            })
            ->paginate(10)
            ->withQueryString();

        $categories = Category::active()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()])
            ->get();

        return compact(
            'products',
            'categories',
            'query',
            'categoryId',
            'minPrice',
            'maxPrice',
            'sort',
            'activeFlashSale',
            'flashSaleMap'
        );
    }

    public function getFlashSaleData(): array
    {
        $activeFlashSale = $this->flashSaleService->currentSale();
        $flashSaleMap = $activeFlashSale ? $this->flashSaleService->productMap($activeFlashSale) : [];

        return compact('activeFlashSale', 'flashSaleMap');
    }

    public function getProductDetailData(string $slug): array
    {
        $activeFlashSale = $this->flashSaleService->currentSale();
        $flashSaleMap = $activeFlashSale ? $this->flashSaleService->productMap($activeFlashSale) : [];
        $flashSale = $activeFlashSale ? [
            'title' => $activeFlashSale->title,
            'subtitle' => $activeFlashSale->subtitle,
            'description' => $activeFlashSale->description,
            'sale_type' => $activeFlashSale->sale_type,
            'sale_value' => (float) $activeFlashSale->sale_value,
            'starts_at' => $activeFlashSale->starts_at?->toIso8601String(),
            'ends_at' => $activeFlashSale->ends_at?->toIso8601String(),
            'product_ids' => array_keys($flashSaleMap),
        ] : [];

        $product = Product::where('slug', $slug)
            ->where('status', 1)
            ->with(['categories', 'attributes', 'variations'])
            ->firstOrFail();

        $relatedProducts = Product::where('status', 1)
            ->where('id', '!=', $product->id)
            ->whereHas('categories', function ($q) use ($product) {
                $q->whereIn('categories.id', $product->categories->pluck('id'));
            })
            ->take(4)
            ->get();

        return compact('product', 'relatedProducts', 'activeFlashSale', 'flashSaleMap', 'flashSale');
    }

    public function getSitemapUrls(): Collection
    {
        $baseUrl = rtrim(url('/'), '/');

        $urls = collect([
            ['loc' => $baseUrl . '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => $baseUrl . '/about', 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => $baseUrl . '/faq', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => $baseUrl . '/contact', 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => $baseUrl . '/flash-sale', 'changefreq' => 'daily', 'priority' => '0.7'],
            ['loc' => $baseUrl . '/privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/terms', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/refund-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/shipping', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/cookie-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => $baseUrl . '/search', 'changefreq' => 'weekly', 'priority' => '0.7'],
        ]);

        $categoryUrls = Category::active()
            ->select('id', 'updated_at')
            ->orderBy('name')
            ->get()
            ->map(fn ($category) => [
                'loc' => $baseUrl . '/search?category=' . $category->id,
                'changefreq' => 'weekly',
                'priority' => '0.6',
                'lastmod' => optional($category->updated_at)?->toAtomString(),
            ]);

        $productUrls = Product::select('slug', 'updated_at')
            ->where('status', 1)
            ->orderByDesc('updated_at')
            ->take(500)
            ->get()
            ->map(fn ($product) => [
                'loc' => $baseUrl . '/product/' . $product->slug,
                'changefreq' => 'weekly',
                'priority' => '0.8',
                'lastmod' => optional($product->updated_at)?->toAtomString(),
            ]);

        return $urls->merge($categoryUrls)->merge($productUrls);
    }

    public function getContactSupportInfo(): array
    {
        $supportEmail = Setting::where('key', 'footer_support_email')->value('value')
            ?: Setting::where('key', 'email')->value('value');
        $supportPhone = Setting::where('key', 'footer_support_phone')->value('value')
            ?: Setting::where('key', 'phone')->value('value');

        return compact('supportEmail', 'supportPhone');
    }

    public function getStaticPageData(string $titleKey, string $contentKey, string $fallbackTitle, string $fallbackIntro): array
    {
        $pageSettings = Setting::whereIn('key', [$titleKey, $contentKey])
            ->pluck('value', 'key')
            ->toArray();

        return [
            'pageTitle' => $pageSettings[$titleKey] ?? $fallbackTitle,
            'pageContent' => $pageSettings[$contentKey] ?? $fallbackIntro,
        ];
    }

    protected function resolveSettingImageUrl(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        return Storage::disk('media')->url($path);
    }

    protected function resolveCategoryFilterIds(int $categoryId): array
    {
        $categories = Category::select('id', 'parent_id')->get();
        $childrenByParent = [];

        foreach ($categories as $category) {
            $parentKey = $category->parent_id ?? 0;
            $childrenByParent[$parentKey][] = (int) $category->id;
        }

        $ids = [];
        $stack = [$categoryId];

        while (! empty($stack)) {
            $currentId = array_pop($stack);

            if (in_array($currentId, $ids, true)) {
                continue;
            }

            $ids[] = $currentId;

            foreach ($childrenByParent[$currentId] ?? [] as $childId) {
                $stack[] = (int) $childId;
            }
        }

        return $ids;
    }
}

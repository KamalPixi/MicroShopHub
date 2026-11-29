<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CustomerOrderService;
use App\Services\StorefrontService;
use App\Support\StorefrontTheme;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function __construct(
        protected StorefrontService $storefrontService,
        protected CustomerOrderService $customerOrderService
    ) {}

    public function index()
    {
        return view(StorefrontTheme::homepageView(), $this->storefrontService->getHomepageData());
    }

    public function search(Request $request)
    {
        return view('store.search', $this->storefrontService->searchCatalog($request));
    }

    public function flashSale()
    {
        return view('store.flash-sale', $this->storefrontService->getFlashSaleData());
    }

    public function show(string $slug)
    {
        return view('store.product', $this->storefrontService->getProductDetailData($slug));
    }

    public function cart()
    {
        return view('store.cart');
    }

    public function orderSuccess(?string $orderNumber = null)
    {
        $resolvedNumber = trim((string) ($orderNumber ?: session('last_completed_order_number', '')));
        if ($resolvedNumber === '') {
            return redirect()->route('store.index');
        }

        $order = Order::with(['items.product', 'shippingMethod', 'currency', 'shippingAddress'])
            ->where('order_number', $resolvedNumber)
            ->first();

        if (! $order) {
            return redirect()->route('store.index');
        }

        $isSessionOrder = session('last_completed_order_number') === $order->order_number;
        $isOwner = auth()->check() && (int) $order->user_id === (int) auth()->id();

        if (! $isSessionOrder && ! $isOwner) {
            return redirect()->route('store.index');
        }

        $pickupSettings = $order->shippingMethod?->type === 'local_pickup'
            ? $this->customerOrderService->getShopPickupSettings()
            : [];

        return view('store.order-success', compact('order', 'pickupSettings'));
    }

    public function sitemap()
    {
        $xml = view('store.sitemap', ['urls' => $this->storefrontService->getSitemapUrls()])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function about()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_about_title',
            'page_about_content',
            'About Us',
            'Learn more about our store, values, and commitment to customers.'
        ));
    }

    public function faq()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_faq_title',
            'page_faq_content',
            'FAQ',
            'Find answers to common questions about shopping with us.'
        ));
    }

    public function contact()
    {
        return view('store.contact', $this->storefrontService->getContactSupportInfo());
    }

    public function privacyPolicy()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_privacy_title',
            'page_privacy_content',
            'Privacy Policy',
            'We respect your privacy and handle your information carefully.'
        ));
    }

    public function terms()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_terms_title',
            'page_terms_content',
            'Terms of Service',
            'Please read these terms before placing an order.'
        ));
    }

    public function refundPolicy()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_refund_title',
            'page_refund_content',
            'Refund Policy',
            'Read how refunds are handled and when they may apply.'
        ));
    }

    public function shippingInfo()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_shipping_title',
            'page_shipping_content',
            'Shipping Info',
            'Read how shipping, delivery, and tracking work in our store.'
        ));
    }

    public function cookiePolicy()
    {
        return view('store.page', $this->storefrontService->getStaticPageData(
            'page_cookie_title',
            'page_cookie_content',
            'Cookie Policy',
            'This page explains how we use cookies and similar tools.'
        ));
    }
}

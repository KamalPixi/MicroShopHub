<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Services\OrderLedger;
use App\Models\Order;
use App\Models\User;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\SiteAnalyticsPageView;
use App\Models\SiteAnalyticsSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Livewire\WithPagination;

class DashboardAnalytics extends Component
{
    use WithPagination;

    public string $period = 'today';
    public $periodSales = 0;
    public $periodOrders = 0;
    public $periodCustomers = 0;
    public $periodAverageOrderValue = 0;

    public $totalSales;
    public $totalOrders;
    public $ordersToday;
    public $ordersThisMonth;
    public $totalCustomers;
    public $totalProducts;
    public $averageOrderValue;
    public $pendingOrders;
    public $activeShippingMethods;
    public $newCustomersThisMonth;
    public $outOfStockCount;
    public $recentOrdersTotal = 0;
    public $topProductsTotal = 0;
    public $lowStockProductsTotal = 0;
    public $recentProductsTotal = 0;
    public $currencySymbol;
    #[\Livewire\Attributes\Locked]
    public string $currencyCode = '';
    public $shopName;
    public $siteVisitors = 0;
    public $siteSessions = 0;
    public $sitePageViews = 0;
    public $siteBounceRate = 0;
    public $topBrowsers = [];
    public $topReferrers = [];
    public $mostVisitedPages = [];

    public function mount()
    {
        $this->currencyCode = Currency::getActive()->code;
        $this->currencySymbol = $this->currencyCode.' ';
        $settings = Setting::whereIn('key', ['shop_name'])->pluck('value', 'key');
        $this->shopName = trim((string) ($settings['shop_name'] ?? '')) ?: config('app.name', 'Store Name');

        $this->loadOverviewMetrics();
        $this->refreshPeriodMetrics();
        $this->loadSiteAnalytics();
    }

    public function setPeriod(string $period): void
    {
        if (! in_array($period, ['today', 'week', 'month', 'all'], true)) {
            return;
        }

        $this->period = $period;
        $this->refreshPeriodMetrics();
    }

    protected function loadOverviewMetrics(): void
    {
        $ledger = app(OrderLedger::class);
        $orders = $ledger->placedOrders($this->currencyCode);
        $this->totalSales = $ledger->totals($this->currencyCode)['net'];
        $this->totalOrders = (clone $orders)->count();
        $this->ordersToday = (clone $orders)->whereDate('created_at', Carbon::today())->count();
        $this->ordersThisMonth = (clone $orders)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $this->totalCustomers = User::count();
        $this->totalProducts = Product::count();
        $this->averageOrderValue = $this->totalOrders > 0 ? (clone $orders)->sum('total') / $this->totalOrders : 0;
        $this->pendingOrders = (clone $orders)->whereIn('payment_status', ['pending', 'pending_verification'])->count();

        // Active Shipping Methods
        $this->activeShippingMethods = ShippingMethod::where('active', true)->count();

        // New Customers This Month
        $this->newCustomersThisMonth = User::whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ])->count();

        // Out of Stock Count
        $this->outOfStockCount = Product::where('stock', '<=', 0)->count();

        $this->recentOrdersTotal = Order::count();
        $this->topProductsTotal = OrderItem::whereIn('order_id', (clone $orders)->select('orders.id'))
            ->distinct()->count('product_id');
        $this->lowStockProductsTotal = Product::where('stock', '>', 0)
            ->where('stock', '<=', 5)
            ->count();
        $this->recentProductsTotal = Product::count();
    }

    protected function refreshPeriodMetrics(): void
    {
        $ledger = app(OrderLedger::class);
        [$from, $to] = match ($this->period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
            default => [null, null],
        };

        $orders = $ledger->placedOrders($this->currencyCode)
            ->when($from, fn ($query) => $query->whereBetween('created_at', [$from, $to]));
        $this->periodSales = $ledger->totals($this->currencyCode, $from, $to)['net'];
        $this->periodOrders = (clone $orders)->count();
        $this->periodCustomers = User::query()->when($from, fn ($query) => $query->whereBetween('created_at', [$from, $to]))->count();
        $this->periodAverageOrderValue = $this->periodOrders > 0 ? $orders->sum('total') / $this->periodOrders : 0;
    }

    protected function loadSiteAnalytics(): void
    {

        if (Schema::hasTable('site_analytics_sessions') && Schema::hasTable('site_analytics_page_views')) {
            $this->siteSessions = SiteAnalyticsSession::count();
            $this->siteVisitors = SiteAnalyticsSession::query()->distinct()->count('visitor_token');
            $this->sitePageViews = SiteAnalyticsPageView::count();
            $bouncedSessions = SiteAnalyticsSession::where('page_views_count', 1)->count();
            $this->siteBounceRate = $this->siteSessions > 0 ? round(($bouncedSessions / $this->siteSessions) * 100, 1) : 0;

            $this->topBrowsers = SiteAnalyticsSession::query()
                ->select('browser', DB::raw('COUNT(*) as total_sessions'))
                ->groupBy('browser')
                ->orderByDesc('total_sessions')
                ->take(5)
                ->get()
                ->map(function ($row) {
                    return [
                        'label' => $row->browser ?: 'Unknown',
                        'total_sessions' => (int) $row->total_sessions,
                    ];
                });

            $referrerSourceSql = "CASE WHEN referrer_host IS NULL OR referrer_host = '' THEN 'Direct / None' ELSE referrer_host END";
            $this->topReferrers = SiteAnalyticsPageView::query()
                ->selectRaw("{$referrerSourceSql} as source, COUNT(*) as total_views")
                ->groupBy('source')
                ->orderByDesc('total_views')
                ->take(5)
                ->get()
                ->map(function ($row) {
                    return [
                        'label' => $row->source,
                        'total_views' => (int) $row->total_views,
                    ];
                });

            $this->mostVisitedPages = SiteAnalyticsPageView::query()
                ->select('page_title', 'page_path', DB::raw('COUNT(*) as total_views'))
                ->groupBy('page_title', 'page_path')
                ->orderByDesc('total_views')
                ->take(5)
                ->get()
                ->map(function ($row) {
                    return [
                        'label' => $row->page_title ?: $row->page_path,
                        'path' => $row->page_path,
                        'total_views' => (int) $row->total_views,
                    ];
                });
        }
    }

    public function render()
    {
        $recentOrders = Order::with(['user', 'shippingMethod', 'billingAddress'])
            ->orderByDesc('created_at')
            ->paginate(8, ['*'], 'recentOrdersPage');

        $recentOrders->getCollection()->transform(function ($order) {
            return [
                'id' => $order->id,
                'order_number' => $order->order_number ?? $order->id,
                'customer_name' => $order->user?->name ?? ($order->billingAddress?->name ?? 'Guest'),
                'delivery' => $order->shippingMethod?->name ?? 'Standard',
                'payment_method' => $order->payment_method ?? '—',
                'payment_status' => $order->payment_status ?? 'pending',
                'total' => $order->total,
                'currency_code' => $order->currency_code,
                'status' => $order->status,
                'created_at_human' => $order->created_at?->diffForHumans(),
                'created_at_time' => $order->created_at?->format('d M Y, H:i'),
            ];
        });

        $topProducts = OrderItem::whereIn('order_id', app(OrderLedger::class)->placedOrders($this->currencyCode)->select('orders.id'))
            ->selectRaw('MAX(order_items.name) AS name, SUM(order_items.quantity * order_items.price) AS total_sales')
            ->groupBy('order_items.product_id')
            ->orderByDesc('total_sales')
            ->paginate(5, ['*'], 'topProductsPage');

        $topProducts->getCollection()->transform(function ($item) {
            return [
                'name' => $item->name,
                'total_sales' => (float) $item->total_sales,
            ];
        });

        $lowStockProducts = Product::where('stock', '>', 0)
            ->where('stock', '<=', 5)
            ->orderBy('stock', 'asc')
            ->paginate(5, ['*'], 'lowStockPage');

        $recentProducts = Product::orderByDesc('created_at')
            ->paginate(5, ['*'], 'recentProductsPage');

        return view('livewire.admin.dashboard-analytics', compact(
            'recentOrders',
            'topProducts',
            'lowStockProducts',
            'recentProducts'
        ));
    }

    public function clearSiteAnalytics(): void
    {
        if (! Schema::hasTable('site_analytics_sessions') || ! Schema::hasTable('site_analytics_page_views')) {
            session()->flash('message', 'Analytics tables are not available yet.');
            return;
        }

        SiteAnalyticsPageView::query()->delete();
        SiteAnalyticsSession::query()->delete();

        $this->siteVisitors = 0;
        $this->siteSessions = 0;
        $this->sitePageViews = 0;
        $this->siteBounceRate = 0;
        $this->topBrowsers = [];
        $this->topReferrers = [];
        $this->mostVisitedPages = [];

        session()->flash('message', 'Site analytics cleared successfully.');
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAppInstalled;
use App\Livewire\Admin\DashboardAnalytics;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\Reports;
use App\Livewire\Store\CartCheckout;
use App\Models\Currency;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Services\Admin\AdminReportService;
use App\Services\CartService;
use App\Services\OrderSettlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_reprices_and_reserves_stock_before_saving_an_order(): void
    {
        [$product, $method] = $this->catalog('20.00', 1);
        app(CartService::class)->addOrSetBasicProduct($product, 1);
        $checkout = $this->checkout($method);

        $product->update(['price' => '25.00']);
        $checkout->call('placeOrder')->assertHasErrors('cart')->assertSet('total', '30.00');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock);

        $product->update(['stock' => 0]);
        $checkout->call('placeOrder')->assertHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);

        $product->update(['stock' => 1]);
        $checkout->call('placeOrder')->assertHasNoErrors()->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertEquals(30, $order->total);
        $this->assertSame(0, $product->fresh()->stock);

        $product->delete();
        $this->assertSame('Test product', $order->items()->firstOrFail()->name);
        $this->assertEquals(25, app(AdminReportService::class)->buildReport('all')['top_products'][0]['revenue']);
    }

    public function test_checkout_rounds_discount_before_total_and_reconciles_free_shipping(): void
    {
        [$product, $method] = $this->catalog('0.05', 2);
        app(CartService::class)->addOrSetBasicProduct($product, 1);
        Discount::create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'active' => true]);
        Discount::create(['code' => 'SHIPFREE', 'type' => 'free_shipping', 'active' => true]);

        $checkout = $this->checkout($method)->set('couponCode', 'SAVE10')->call('applyCoupon')
            ->assertSet('discountAmount', '0.01')->assertSet('total', '5.04');

        $checkout->set('couponCode', 'SHIPFREE')->call('applyCoupon')
            ->assertSet('shippingCost', '0.00')->assertSet('total', '0.05')
            ->call('placeOrder')->assertHasNoErrors();

        $this->assertDatabaseHas('discount_order', ['applied_value' => 5]);
        $this->assertDatabaseHas('orders', ['subtotal' => 0.05, 'discount' => 0, 'shipping_cost' => 0, 'total' => 0.05]);
    }

    public function test_checkout_rejects_shipping_outside_the_selected_zone(): void
    {
        [$product, $method] = $this->catalog('15.00', 1);
        DB::table('shipping_zone_locations')->insert(['shipping_zone_id' => $method->shipping_zone_id, 'country_code' => 'BE']);
        app(CartService::class)->addOrSetBasicProduct($product, 1);

        $this->checkout($method)->call('placeOrder')->assertHasErrors('selectedShippingMethod');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_stripe_uses_saved_order_and_records_a_single_verified_receipt(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);
        [$product, $method] = $this->catalog('20.00', 2);
        Setting::create(['key' => 'stripe_test_api_key', 'value' => 'stripe-test-key']);
        Setting::create(['key' => 'stripe_test_webhook_secret', 'value' => 'stripe-webhook-secret']);
        app(CartService::class)->addOrSetBasicProduct($product, 1);
        $checkout = $this->checkout($method, 'stripe');

        $checkout->call('proceedToGatewayPayment')->assertHasNoErrors()->assertDispatched('submit-gateway-payment');
        $order = Order::firstOrFail();
        $checkout->call('proceedToGatewayPayment')->assertHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $product->fresh()->stock);

        Setting::create(['key' => 'currency', 'value' => 'USD']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_fixture', 'url' => 'https://checkout.stripe.com/fixture']),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_fixture*' => Http::response([
                'id' => 'cs_test_fixture',
                'client_reference_id' => $order->order_number,
                'amount_total' => 2500,
                'currency' => 'eur',
                'payment_status' => 'paid',
                'payment_intent' => ['id' => 'pi_fixture', 'latest_charge' => ['created' => now()->subDay()->timestamp]],
            ]),
        ]);
        $url = route('payment.pay');
        $this->post($url, ['order_number' => $order->order_number])->assertRedirect('https://checkout.stripe.com/fixture');
        $this->post($url, ['order_number' => $order->order_number])->assertRedirect('https://checkout.stripe.com/fixture');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['line_items[0][price_data][unit_amount]'] === 2500
            && $request['line_items[0][price_data][currency]'] === 'eur');

        $success = route('payment.success', ['gateway' => 'stripe', 'session_id' => 'cs_test_fixture']);
        $this->get($success)->assertRedirect(route('store.order.success', ['orderNumber' => $order->order_number]));
        $this->get($success)->assertRedirect();
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'paid', 'currency_code' => 'EUR', 'amount' => 25]);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame(now()->subDay()->toDateString(), $order->transactions()->firstOrFail()->created_at->toDateString());
    }

    public function test_gateway_callbacks_record_provider_confirmed_receipts(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $this->currencies();
        Currency::create(['code' => 'BDT', 'symbol' => '৳', 'name' => 'Taka', 'active' => true]);
        $config = [
            'sslcommerz_store_id' => 'ssl-store',
            'sslcommerz_api_key' => 'ssl-key',
            'sslcommerz_sandbox' => 'true',
            'portpos_app_key' => 'portpos-id',
            'portpos_secret_key' => 'portpos-key',
            'portpos_sandbox' => 'true',
            'bkash_base_url' => 'https://bkash.example.test',
            'bkash_app_key' => 'bkash-key',
            'bkash_app_secret' => 'bkash-secret',
            'bkash_username' => 'bkash-user',
            'bkash_password' => 'bkash-password',
        ];
        foreach ($config as $key => $value) {
            Setting::create(compact('key', 'value'));
        }

        $ssl = $this->gatewayOrder('sslcommerz', 'EUR');
        $port = $this->gatewayOrder('portpos');
        $bkash = $this->gatewayOrder('bkash');
        $portLink = 'https://payment-sandbox.portpos.com/payment/?invoice=port-fixture';
        Http::preventStrayRequests();
        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/fixture']),
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALIDATED', 'tran_id' => $ssl->order_number, 'currency_amount' => '25.00', 'currency_type' => 'EUR',
                'amount' => '3100.00', 'currency' => 'BDT', 'risk_level' => '0', 'bank_tran_id' => 'ssl-bank-fixture',
            ]),
            'https://api-sandbox.portpos.com/payment/v2/invoice' => Http::response([
                'data' => ['invoice_id' => 'port-fixture', 'action' => ['url' => $portLink]],
            ]),
            'https://api-sandbox.portpos.com/payment/v2/invoice/port-fixture' => Http::response([
                'data' => ['invoice_id' => 'port-fixture', 'reference' => $port->order_number, 'order' => ['status' => 'ACCEPTED'],
                    'transactions' => [
                        ['type' => 'purchase', 'status' => 'ACCEPTED', 'amount' => '25.00', 'currency' => 'BDT'],
                        ['type' => 'fee', 'status' => 'ACCEPTED', 'amount' => '-1.00', 'currency' => 'BDT'],
                    ]],
            ]),
            'https://bkash.example.test/tokenized/checkout/token/grant' => Http::response(['id_token' => 'bkash-token']),
            'https://bkash.example.test/tokenized/checkout/create' => Http::response(['paymentID' => 'bkash-fixture', 'bkashURL' => 'https://bkash.example.test/fixture']),
            'https://bkash.example.test/tokenized/checkout/execute' => Http::response([], 502),
            'https://bkash.example.test/tokenized/checkout/payment/status' => Http::response([
                'paymentID' => 'bkash-fixture', 'trxID' => 'bkash-txn', 'merchantInvoiceNumber' => $bkash->order_number,
                'currency' => 'BDT', 'amount' => '25.00', 'statusCode' => '0000', 'transactionStatus' => 'Completed',
            ]),
        ]);

        foreach ([[$ssl, 'https://sandbox.sslcommerz.com/fixture'], [$port, $portLink], [$bkash, 'https://bkash.example.test/fixture']] as [$order, $url]) {
            $this->withSession(['checkout_token' => $order->checkout_token])->post(route('payment.pay'), [
                'order_number' => $order->order_number,
            ])->assertRedirect($url);
        }

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'gwprocess/v4/api.php')
            && $request['total_amount'] === '25.00' && $request['tran_id'] === $ssl->order_number);
        $this->postJson(route('payment.ipn', ['gateway' => 'sslcommerz']), ['tran_id' => $ssl->order_number, 'val_id' => 'ssl-fixture'])->assertOk();
        $this->postJson(route('payment.ipn', ['gateway' => 'portpos']), ['invoice' => 'port-fixture'])->assertOk();
        $this->get(route('payment.bkash.callback', ['paymentID' => 'bkash-fixture', 'status' => 'success']))->assertRedirect();
        $this->assertDatabaseCount('transactions', 3);
        $this->assertSame(['paid', 'paid', 'paid'], Order::orderBy('id')->pluck('payment_status')->all());
    }

    public function test_stripe_webhook_records_confirmed_payment_and_releases_expired_stock_once(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);
        [$product] = $this->catalog('25.00', 1);
        Setting::create(['key' => 'stripe_test_webhook_secret', 'value' => 'stripe-webhook-secret']);
        $order = $this->gatewayOrder('stripe', 'EUR');
        $item = ['product_id' => $product->id, 'name' => $product->name, 'price' => 25, 'quantity' => 1];
        $order->items()->create($item);
        $order->payment()->create([
            'method' => 'stripe', 'checkout_reference' => 'cs_fixture', 'status' => 'pending', 'amount' => 25, 'currency_code' => 'EUR',
        ]);
        $send = function (string $type, string $status, ?Order $target = null, string $session = 'cs_fixture') use ($order) {
            $payload = json_encode([
                'livemode' => false, 'type' => $type, 'created' => now()->timestamp, 'data' => ['object' => [
                    'id' => $session, 'client_reference_id' => ($target ?? $order)->order_number,
                    'payment_status' => $status, 'amount_total' => 2500, 'currency' => 'eur', 'payment_intent' => 'pi_webhook_fixture',
                ]],
            ]);
            $timestamp = now()->timestamp;
            $signature = hash_hmac('sha256', "$timestamp.$payload", 'stripe-webhook-secret');

            return $this->call('POST', route('payment.ipn', ['gateway' => 'stripe']), [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => "t=$timestamp,v1=$signature",
            ], $payload);
        };
        $send('checkout.session.completed', 'unpaid')->assertOk();
        $this->assertDatabaseCount('transactions', 0);
        $send('checkout.session.expired', 'unpaid')->assertOk();
        $send('checkout.session.expired', 'unpaid')->assertOk();
        $this->assertSame('expired', $order->fresh()->payment_status);
        $this->assertSame(2, $product->fresh()->stock);

        $newOrder = $this->gatewayOrder('stripe', 'EUR');
        $newOrder->payment()->create([
            'method' => 'stripe', 'checkout_reference' => 'cs_paid_fixt', 'status' => 'pending', 'amount' => 25, 'currency_code' => 'EUR',
        ]);
        $send('checkout.session.async_payment_succeeded', 'paid', $newOrder, 'cs_paid_fixt')->assertOk();
        $send('checkout.session.completed', 'paid', $newOrder, 'cs_paid_fixt')->assertOk();
        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame('paid', $newOrder->fresh()->payment_status);
    }

    public function test_admin_records_backdated_cash_and_partial_and_full_refunds(): void
    {
        $this->currencies();
        $order = $this->order('MANUAL', 'EUR', 25);
        $order->forceFill(['created_at' => now()->subDays(3)])->save();
        Livewire::test(OrderShow::class, ['id' => $order->id])
            ->set('paymentDate', now()->subDay()->toDateString())->call('recordManualPayment')->assertHasNoErrors()
            ->set('refundAmount', '10.00')->set('refundReference', 'refund-1')->call('recordRefund')->assertHasNoErrors()
            ->set('refundAmount', '15.00')->set('refundReference', 'refund-2')->call('recordRefund')->assertHasNoErrors();

        $this->assertSame(now()->subDay()->toDateString(), $order->transactions()->where('type', 'credit')->firstOrFail()->created_at->toDateString());
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertEquals(25, $order->transactions()->where('type', 'debit')->sum('amount'));
        $this->assertSame(-25.0, app(AdminReportService::class)->buildReport('today')['summary']['net_receipts']);
    }

    public function test_reports_use_transaction_dates_and_currency_and_refunds_are_bounded(): void
    {
        $this->currencies();
        $settlement = app(OrderSettlement::class);
        $order = $this->order('OLD-EUR', 'EUR', 90);
        $order->forceFill(['created_at' => now()->subMonthNoOverflow()])->save();
        $this->assertTrue($settlement->settle($order->id, 'cod', 9000, 'EUR'));
        $this->assertTrue($settlement->refund($order->id, 2000, 'refund-a'));
        $this->assertTrue($settlement->refund($order->id, 2000, 'refund-a'));
        $this->assertFalse($settlement->refund($order->id, 7100, 'refund-b'));
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);

        $usd = $this->order('USD-ORDER', 'USD', 30);
        $this->assertTrue($settlement->settle($usd->id, 'cod', 3000, 'USD'));
        $pending = $this->order('PENDING-EUR', 'EUR', 25);
        $cancelled = $this->order('CANCEL-EUR', 'EUR', 1000);
        $this->assertTrue($settlement->cancel($cancelled->id));

        $reports = app(AdminReportService::class);
        $summary = $reports->buildReport('today')['summary'];
        $this->assertSame(70.0, $summary['net_receipts']);
        $this->assertSame(25.0, $summary['order_value']);
        $this->assertSame(30.0, $reports->buildReport('today', currency: 'USD')['summary']['net_receipts']);

        $csv = $reports->streamOrdersCsv('today', currency: 'EUR')->getCallback();
        ob_start();
        $csv();
        $body = ob_get_clean();
        $this->assertStringContainsString($pending->order_number, $body);
        $this->assertStringNotContainsString($cancelled->order_number, $body);
        $cash = $reports->streamLedgerCsv('today', null, null, 'EUR')->getCallback();
        ob_start();
        $cash();
        $body = ob_get_clean();
        $this->assertStringContainsString('OLD-EUR', $body);
        $this->assertStringContainsString('-20.00', $body);
        $this->assertStringNotContainsString('USD-ORDER', $body);

        Livewire::test(DashboardAnalytics::class)->assertSet('periodSales', 70.0);
        Livewire::test(Reports::class)->set('currencyCode', 'USD')->assertSee('30.00')
            ->set('customFrom', '2026-12-31')->set('customTo', '2026-12-01')->call('applyCustomRange')->assertHasErrors('customTo');
    }

    public function test_offline_review_and_cancellation_keep_stock_and_payment_state_consistent(): void
    {
        [$product] = $this->catalog('20.00', 3);
        $order = $this->order('OFFLINE', 'EUR', 20);
        $order->update(['payment_method' => 'offline', 'payment_status' => 'pending_verification']);
        $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'price' => 20, 'quantity' => 1]);
        $proof = $order->offlinePayments()->create(['method_name' => 'Bank transfer', 'amount' => 20, 'status' => 'pending']);

        Livewire::test(OrderShow::class, ['id' => $order->id])
            ->call('rejectOfflinePayment', $proof->id)->assertHasNoErrors()
            ->set('statusSelection', 'cancelled')->call('saveOrderAction')->assertHasNoErrors()
            ->set('statusSelection', 'cancelled')->call('saveOrderAction')->assertHasNoErrors();

        $this->assertSame('rejected', $proof->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function catalog(string $price, int $stock): array
    {
        $this->currencies();
        Setting::create(['key' => 'customer_auth_guest_checkout_enabled', 'value' => 'true']);
        Setting::create(['key' => 'cod_enabled', 'value' => 'true']);
        DB::table('countries')->insert(['code' => 'FR', 'name' => 'France', 'active' => true]);
        $zone = DB::table('shipping_zones')->insertGetId(['name' => 'Delivery']);
        $method = ShippingMethod::create(['shipping_zone_id' => $zone, 'name' => 'Standard', 'cost' => 5]);
        $product = Product::create(['name' => 'Test product', 'slug' => 'test-product', 'price' => $price, 'stock' => $stock, 'status' => true]);

        return [$product, $method];
    }

    private function currencies(): void
    {
        Currency::create(['code' => 'EUR', 'symbol' => '€', 'name' => 'Euro', 'active' => true, 'is_default' => true]);
        Currency::create(['code' => 'USD', 'symbol' => '$', 'name' => 'US Dollar', 'active' => true]);
    }

    private function checkout(ShippingMethod $method, string $payment = 'cod')
    {
        return Livewire::test(CartCheckout::class)
            ->set('selectedShippingMethod', $method->id)
            ->set('email', 'customer@example.test')
            ->set('billing.name', 'Test Customer')
            ->set('billing.address_line1', 'Test Street')
            ->set('billing.city', 'Paris')
            ->set('billing.country_code', 'FR')
            ->set('paymentMethod', $payment);
    }

    private function gatewayOrder(string $gateway, string $currency = 'BDT'): Order
    {
        $order = $this->order(Str::random(20), $currency, 25);
        $order->update(['checkout_token' => (string) Str::uuid(), 'payment_method' => $gateway]);
        $order->addresses()->create([
            'type' => 'billing', 'name' => 'Test Customer', 'email' => 'customer@example.test', 'phone' => '1234567890',
            'address_line1' => 'Test Street', 'city' => 'Paris', 'postal_code' => '75001', 'country_code' => 'FR',
        ]);

        return $order;
    }

    private function order(string $number, string $currency, int $amount): Order
    {
        return Order::create(['order_number' => $number, 'currency_code' => $currency, 'payment_method' => 'cod', 'subtotal' => $amount, 'total' => $amount]);
    }
}

<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\OrderSettlement;
use App\Services\CartService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(private OrderSettlement $settlement) {}

    public function pay(Request $request)
    {
        $data = $request->validate(['order_number' => 'required|string|max:64']);
        $order = Order::where('order_number', $data['order_number'])->firstOrFail();
        abort_unless($this->ownsCheckout($order) && in_array($order->payment_method, OrderSettlement::ONLINE_METHODS, true), 404);

        try {
            $url = DB::transaction(function () use ($order) {
                $order = Order::lockForUpdate()->findOrFail($order->id);
                if ($order->status === 'cancelled' || $order->payment_status !== 'pending') {
                    return null;
                }

                if ($url = $order->payment()->value('checkout_url')) {
                    return $url;
                }

                $checkout = match ($order->payment_method) {
                    'stripe' => $this->startStripe($order),
                    'sslcommerz' => $this->startSslCommerz($order),
                    'portpos' => $this->startPortPos($order),
                    'bkash' => $this->startBkash($order),
                };

                if (! $checkout) {
                    return null;
                }

                $order->payment()->create([
                    'method' => $order->payment_method,
                    'amount' => $order->total,
                    'currency_code' => $order->currency_code,
                    'status' => 'pending',
                    'checkout_reference' => $checkout['reference'],
                    'checkout_url' => $checkout['url'],
                ]);

                return $checkout['url'];
            });
        } catch (ConnectionException) {
            Log::warning('Could not reach the payment gateway when starting checkout.', ['order_id' => $order->id]);
            $url = null;
        }

        if ($url) {
            return redirect()->away($url);
        }

        if ($order->refresh()->payment_status === 'paid') {
            return $this->paymentReturn($order);
        }

        return redirect()->route('store.cart.index')->with('error', 'Payment could not be started. Try again from your cart.');
    }

    public function success(string $gateway, Request $request)
    {
        try {
            $order = match ($gateway) {
                'stripe' => $this->verifyStripeReturn($request),
                'sslcommerz' => $this->verifySslCommerz($request),
                'portpos' => $this->verifyPortPos($request),
                default => null,
            };
        } catch (ConnectionException) {
            Log::warning('Could not reach the payment gateway when confirming checkout.', ['gateway' => $gateway]);
            $order = null;
        }

        return $this->paymentReturn($order);
    }

    public function ipn(string $gateway, Request $request)
    {
        if ($gateway === 'stripe') {
            return $this->stripeWebhook($request);
        }

        try {
            $order = match ($gateway) {
                'sslcommerz' => $this->verifySslCommerz($request),
                'portpos' => $this->verifyPortPos($request),
                default => null,
            };
        } catch (ConnectionException) {
            return response()->json(['received' => false], 503);
        }

        return response()->json(['received' => $order !== null], $order ? 200 : 422);
    }

    public function fail(string $gateway)
    {
        return redirect()->route('store.cart.index')->with('error', 'Payment did not complete. You can return to the payment page from your cart.');
    }

    public function cancel(string $gateway)
    {
        return redirect()->route('store.cart.index')->with('warning', 'Payment was interrupted. You can resume from your cart.');
    }

    public function bkashCallback(Request $request)
    {
        $reference = $this->reference($request->input('paymentID'));
        if (! $reference || $request->input('status') !== 'success') {
            return $this->paymentReturn(null);
        }

        $payment = $this->findPayment('bkash', $reference);
        if (! $payment || $payment->order->status === 'cancelled') {
            return $this->paymentReturn(null);
        }
        if ($payment->status === 'paid') {
            return $this->paymentReturn($payment->order);
        }

        try {
            $result = $this->verifyBkash($reference);
        } catch (ConnectionException) {
            return $this->paymentReturn(null);
        }

        $order = null;
        if (data_get($result, 'statusCode') === '0000' && data_get($result, 'transactionStatus') === 'Completed'
            && data_get($result, 'paymentID') === $reference
            && data_get($result, 'merchantInvoiceNumber') === $payment->order->order_number) {
            $order = $this->recordPayment($payment, data_get($result, 'amount'), data_get($result, 'currency'), data_get($result, 'trxID'),
                $this->providerDate(data_get($result, 'paymentExecuteTime'), 'Asia/Dhaka'));
        }

        return $this->paymentReturn($order);
    }

    private function startStripe(Order $order): ?array
    {
        $secret = $this->stripeSecret();
        $units = Money::stripeUnits(Money::cents($order->total), $order->currency_code);
        if (! $secret || ! $units) {
            return null;
        }

        $data = [
            'mode' => 'payment',
            'success_url' => route('payment.success', ['gateway' => 'stripe']).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.cancel', ['gateway' => 'stripe']),
            'client_reference_id' => $order->order_number,
            'line_items[0][price_data][currency]' => strtolower($order->currency_code),
            'line_items[0][price_data][unit_amount]' => $units,
            'line_items[0][price_data][product_data][name]' => 'Order '.$order->order_number,
            'line_items[0][quantity]' => 1,
        ];
        if ($email = $order->billingAddress?->email) {
            $data['customer_email'] = $email;
        }

        $response = Http::timeout(15)->withBasicAuth($secret, '')->withHeaders([
            'Idempotency-Key' => 'checkout-'.$order->order_number,
        ])->asForm()->post('https://api.stripe.com/v1/checkout/sessions', $data);

        return $response->successful() ? $this->checkout($response->json('id'), $response->json('url')) : null;
    }

    private function verifyStripeReturn(Request $request): ?Order
    {
        $reference = $this->reference($request->query('session_id'));
        $secret = $this->stripeSecret();
        if (! $reference || ! $secret || ! $this->findPayment('stripe', $reference)) {
            return null;
        }

        $response = Http::timeout(15)->withBasicAuth($secret, '')
            ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($reference), [
                'expand' => ['payment_intent.latest_charge'],
            ]);

        if (! $response->successful() || $response->json('id') !== $reference) {
            return null;
        }

        $timestamp = $response->json('payment_intent.latest_charge.created');

        return $this->verifyStripeSession($response->json(), $timestamp ? CarbonImmutable::createFromTimestamp($timestamp, config('app.timezone')) : null);
    }

    private function stripeWebhook(Request $request)
    {
        $secret = Setting::where('key', $this->stripeLive() ? 'stripe_webhook_secret' : 'stripe_test_webhook_secret')->value('value');
        $raw = $request->getContent();
        $timestamp = 0;
        $signatures = [];
        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $secret || abs(now()->timestamp - $timestamp) > 300
            || ! collect($signatures)->contains(fn ($signature) => hash_equals(hash_hmac('sha256', "$timestamp.$raw", $secret), $signature))) {
            return response()->json(['received' => false], 401);
        }

        $event = json_decode($raw, true);
        if (! is_array($event) || ($event['livemode'] ?? null) !== $this->stripeLive()) {
            return response()->json(['received' => false], 400);
        }

        $session = data_get($event, 'data.object', []);
        $reference = $this->reference($session['id'] ?? null);
        $payment = $reference ? $this->findPayment('stripe', $reference) : null;
        if ($payment && ($session['client_reference_id'] ?? null) === $payment->order->order_number) {
            $type = $event['type'] ?? null;
            if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
                && ($session['payment_status'] ?? null) === 'paid') {
                $order = $this->verifyStripeSession($session, isset($event['created'])
                    ? CarbonImmutable::createFromTimestamp($event['created'], config('app.timezone')) : null);

                if (! $order) {
                    return response()->json(['received' => false], 422);
                }
            } elseif (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
                $this->settlement->expireUnpaid($payment->order_id, 'stripe',
                    $type === 'checkout.session.expired' ? 'expired' : 'failed', gatewayClosed: true);
            }
        }

        return response()->json(['received' => true]);
    }

    private function verifyStripeSession(array $session, ?CarbonImmutable $paidAt): ?Order
    {
        $reference = $this->reference($session['id'] ?? null);
        if (! $reference || ($session['payment_status'] ?? null) !== 'paid') {
            return null;
        }

        $payment = $this->findPayment('stripe', $reference);
        if (! $payment || ($session['client_reference_id'] ?? null) !== $payment->order->order_number) {
            return null;
        }

        $units = Money::stripeUnits(Money::cents($payment->amount), $payment->currency_code);
        if ($units === null || ($session['amount_total'] ?? null) !== $units
            || strtoupper((string) ($session['currency'] ?? '')) !== $payment->currency_code) {
            return null;
        }

        $transactionId = $session['payment_intent'] ?? null;
        if (is_array($transactionId)) {
            $transactionId = $transactionId['id'] ?? null;
        }

        return $this->recordPayment($payment, $payment->amount, $payment->currency_code, $transactionId, $paidAt);
    }

    private function startSslCommerz(Order $order): ?array
    {
        [$base, $credentials] = $this->sslCommerzConnection();
        $address = $order->billingAddress;
        if (! $credentials || ! $address) {
            return null;
        }

        $response = Http::timeout(15)->asForm()->post($base.'/gwprocess/v4/api.php', $credentials + [
            'total_amount' => Money::decimal(Money::cents($order->total)),
            'currency' => $order->currency_code,
            'tran_id' => $order->order_number,
            'success_url' => route('payment.success', ['gateway' => 'sslcommerz']),
            'fail_url' => route('payment.fail', ['gateway' => 'sslcommerz']),
            'cancel_url' => route('payment.cancel', ['gateway' => 'sslcommerz']),
            'ipn_url' => route('payment.ipn', ['gateway' => 'sslcommerz']),
            'cus_name' => $address->name,
            'cus_email' => $address->email,
            'cus_add1' => $address->address_line1,
            'cus_city' => $address->city,
            'cus_state' => $address->state ?: $address->city,
            'cus_postcode' => $address->postal_code,
            'cus_country' => $address->country_label,
            'cus_phone' => $address->phone,
            'shipping_method' => 'NO',
            'product_name' => 'Order '.$order->order_number,
            'product_category' => 'General',
            'product_profile' => 'general',
        ]);

        return $response->successful() && $response->json('status') === 'SUCCESS'
            ? $this->checkout($order->order_number, $response->json('GatewayPageURL')) : null;
    }

    private function verifySslCommerz(Request $request): ?Order
    {
        $reference = $this->reference($request->input('tran_id'));
        $validationId = $this->reference($request->input('val_id'));
        $payment = $reference ? $this->findPayment('sslcommerz', $reference) : null;
        [$base, $credentials] = $this->sslCommerzConnection();
        if (! $payment || ! $validationId || ! $credentials) {
            return null;
        }

        $response = Http::timeout(15)->get($base.'/validator/api/validationserverAPI.php', $credentials + [
            'val_id' => $validationId,
            'format' => 'json',
        ]);

        if (! $response->successful() || ! in_array($response->json('status'), ['VALID', 'VALIDATED'], true)
            || $response->json('tran_id') !== $reference || (string) $response->json('risk_level') !== '0') {
            return null;
        }

        return $this->recordPayment($payment, $response->json('currency_amount'), $response->json('currency_type'), $response->json('bank_tran_id'),
            $this->providerDate($response->json('tran_date'), 'Asia/Dhaka'));
    }

    private function startPortPos(Order $order): ?array
    {
        [$base, $authorization] = $this->portPosConnection();
        if (! $authorization) {
            return null;
        }

        $response = Http::timeout(15)->withHeaders(['Authorization' => $authorization])->acceptJson()->post($base, [
            'order' => [
                'amount' => Money::decimal(Money::cents($order->total)),
                'currency' => $order->currency_code,
                'redirect_url' => route('payment.success', ['gateway' => 'portpos']),
                'ipn_url' => route('payment.ipn', ['gateway' => 'portpos']),
                'reference' => $order->order_number,
                'validity' => 900,
            ],
            'product' => ['name' => 'Order '.$order->order_number, 'description' => 'Online order'],
        ]);

        return $response->successful()
            ? $this->checkout($response->json('data.invoice_id'), $response->json('data.action.url'))
            : null;
    }

    private function verifyPortPos(Request $request): ?Order
    {
        $reference = $this->reference($request->input('invoice') ?? $request->input('invoice_id') ?? $request->input('invoiceId'));
        $payment = $reference ? $this->findPayment('portpos', $reference) : null;
        [$base, $authorization] = $this->portPosConnection();
        if (! $payment || ! $authorization) {
            return null;
        }

        $response = Http::timeout(15)->withHeaders(['Authorization' => $authorization])->acceptJson()->get($base.'/'.rawurlencode($reference));
        if (! $response->successful() || $response->json('data.invoice_id') !== $reference
            || $response->json('data.reference') !== $payment->order->order_number
            || $response->json('data.order.status') !== 'ACCEPTED') {
            return null;
        }

        $purchase = collect($response->json('data.transactions', []))->first(
            fn ($transaction) => ($transaction['type'] ?? null) === 'purchase' && ($transaction['status'] ?? null) === 'ACCEPTED'
        );

        return $purchase ? $this->recordPayment($payment, $purchase['amount'] ?? null, $purchase['currency'] ?? null, $reference,
            $this->providerDate($purchase['time'] ?? null, 'Asia/Dhaka')) : null;
    }

    private function verifyBkash(string $reference): ?array
    {
        $gateway = $this->bkashConnection();
        if (! $gateway) {
            return null;
        }

        [$base, $headers] = $gateway;
        $client = Http::timeout(12)->withHeaders($headers);
        try {
            $result = $client->post($base.'/execute', ['paymentID' => $reference])->json();
        } catch (ConnectionException) {
            $result = null;
        }

        return data_get($result, 'transactionStatus') === 'Completed'
            ? $result
            : $client->post($base.'/payment/status', ['paymentID' => $reference])->json();
    }

    private function startBkash(Order $order): ?array
    {
        if ($order->currency_code !== 'BDT' || ! ($gateway = $this->bkashConnection())) {
            return null;
        }

        [$base, $headers] = $gateway;
        $response = Http::timeout(15)->withHeaders($headers)->post($base.'/create', [
            'mode' => '0011',
            'payerReference' => $order->order_number,
            'callbackURL' => route('payment.bkash.callback'),
            'amount' => Money::decimal(Money::cents($order->total)),
            'currency' => $order->currency_code,
            'intent' => 'sale',
            'merchantInvoiceNumber' => $order->order_number,
        ]);

        return $response->successful() ? $this->checkout($response->json('paymentID'), $response->json('bkashURL')) : null;
    }

    private function bkashConnection(): ?array
    {
        $settings = Setting::whereIn('key', ['bkash_base_url', 'bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password'])
            ->pluck('value', 'key')->all();
        $base = rtrim($settings['bkash_base_url'] ?? '', '/').'/tokenized/checkout';
        if (count(array_filter($settings)) !== 5) {
            return null;
        }

        $token = Http::timeout(12)->acceptJson()->withHeaders([
            'username' => $settings['bkash_username'],
            'password' => $settings['bkash_password'],
        ])->post($base.'/token/grant', [
            'app_key' => $settings['bkash_app_key'],
            'app_secret' => $settings['bkash_app_secret'],
        ])->json('id_token');

        return $token ? [$base, ['Authorization' => $token, 'X-APP-Key' => $settings['bkash_app_key'], 'Accept' => 'application/json']] : null;
    }

    private function sslCommerzConnection(): array
    {
        $settings = Setting::whereIn('key', ['sslcommerz_store_id', 'sslcommerz_api_key', 'sslcommerz_sandbox'])->pluck('value', 'key');
        $sandbox = filter_var($settings['sslcommerz_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $host = $sandbox ? 'sandbox.sslcommerz.com' : 'securepay.sslcommerz.com';
        $credentials = ['store_id' => $settings['sslcommerz_store_id'] ?? null, 'store_passwd' => $settings['sslcommerz_api_key'] ?? null];

        return ["https://$host", count(array_filter($credentials)) === 2 ? $credentials : []];
    }

    private function portPosConnection(): array
    {
        $settings = Setting::whereIn('key', ['portpos_app_key', 'portpos_secret_key', 'portpos_sandbox'])->pluck('value', 'key');
        $sandbox = filter_var($settings['portpos_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $host = $sandbox ? 'api-sandbox.portpos.com' : 'api.portpos.com';
        $authorization = ! empty($settings['portpos_app_key']) && ! empty($settings['portpos_secret_key'])
            ? 'Bearer '.base64_encode($settings['portpos_app_key'].':'.md5($settings['portpos_secret_key'].time())) : null;

        return ["https://$host/payment/v2/invoice", $authorization];
    }

    private function stripeLive(): bool
    {
        return Setting::where('key', 'stripe_mode')->value('value') === 'production';
    }

    private function stripeSecret(): string
    {
        return trim((string) Setting::where('key', $this->stripeLive() ? 'stripe_api_key' : 'stripe_test_api_key')->value('value'));
    }

    private function findPayment(string $method, string $reference): ?Payment
    {
        return Payment::with('order')->where('method', $method)->where('checkout_reference', $reference)->first();
    }

    private function recordPayment(Payment $payment, mixed $amount, mixed $currency, mixed $transactionId, ?CarbonImmutable $date): ?Order
    {
        $reference = $this->reference($transactionId);
        if (! $reference || ! is_string($currency) || ! is_scalar($amount)
            || ! preg_match('/^\d+(\.\d{1,2})?$/D', (string) $amount)) {
            return null;
        }

        return $this->settlement->settle($payment->order_id, $payment->method, Money::cents($amount), $currency, $reference, $date)
            ? $payment->order->refresh() : null;
    }

    private function providerDate(mixed $value, string $timezone): ?CarbonImmutable
    {
        try {
            return is_string($value) && $value !== ''
                ? CarbonImmutable::parse($value, $timezone)->setTimezone(config('app.timezone'))
                : null;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function checkout(mixed $reference, mixed $url): ?array
    {
        return $this->reference($reference) && is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https'
            ? ['reference' => $reference, 'url' => $url] : null;
    }

    private function reference(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-zA-Z0-9_:-]{1,128}$/D', $value) ? $value : null;
    }

    private function ownsCheckout(Order $order): bool
    {
        return $order->user_id === auth()->id() && $order->checkout_token
            && $order->checkout_token === session('checkout_token');
    }

    private function paymentReturn(?Order $order)
    {
        if (! $order) {
            return redirect()->route('store.cart.index')->with('warning', 'Payment could not be confirmed yet.');
        }
        if (! $this->ownsCheckout($order)) {
            return redirect()->route('store.index')->with('success', 'Payment confirmation received.');
        }

        if ($order->payment_status !== 'paid') {
            return redirect()->route('store.cart.index')->with('warning', 'This order is no longer awaiting payment.');
        }

        $cart = app(CartService::class);
        if (session('checkout_cart_signature') === $cart->signature()) {
            $cart->clearCart();
        }
        session()->forget(['checkout_token', 'checkout_cart_signature', 'guest_checkout', 'auth_checkout', 'guest_coupon', 'auth_coupon']);
        session()->put('last_completed_order_number', $order->order_number);

        return redirect()->route('store.order.success', ['orderNumber' => $order->order_number]);
    }
}

<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;
use App\Models\Order;
use App\Models\Currency; // [NEW] Import Currency Model

class PaymentController extends Controller
{
    // --- 1. INITIATE PAYMENT ---
    public function pay(Request $request)
    {
        $guestAllowed = filter_var(
            Setting::where('key', 'customer_auth_guest_checkout_enabled')->value('value') ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if (! auth()->check() && ! $guestAllowed) {
            return redirect()->back()->with('error', 'Please log in or register before proceeding to payment.');
        }

        $request->validate(['gateway' => 'required|string']);
        $gateway = $request->input('gateway');

        switch ($gateway) {
            case 'sslcommerz':
                return $this->payWithSslCommerz($request);
            
            case 'cod': // Handle COD
                return $this->processCod($request);

            case 'bkash':
                return $this->payWithBkash($request);

            case 'portpos':
                return $this->payWithPortPos($request);

            case 'stripe':
                return $this->payWithStripe($request);

            default:
                return redirect()->back()->with('error', 'Invalid Payment Gateway selected.');
        }
    }

    // --- 2. GATEWAY SPECIFIC LOGIC (SSLCommerz) ---
    
    private function payWithSslCommerz(Request $request)
    {
        // Fetch Settings
        $settings = Setting::whereIn('key', ['sslcommerz_store_id', 'sslcommerz_api_key', 'sslcommerz_sandbox'])->pluck('value', 'key');
        
        $store_id = $settings['sslcommerz_store_id'] ?? null;
        $store_passwd = $settings['sslcommerz_api_key'] ?? null;
        $is_sandbox = filter_var($settings['sslcommerz_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);
        
        if (!$store_id || !$store_passwd) {
            return redirect()->back()->with('error', 'SSLCommerz credentials missing.');
        }

        //  Get Store Currency dynamically
        $currencyCode = Currency::getActive()->code; 

        $api_url = $is_sandbox 
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' 
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

        $post_data = [
            'store_id' => $store_id,
            'store_passwd' => $store_passwd,
            'total_amount' => '100', // Replace with actual Cart Total in production
            'currency' => $currencyCode, // [UPDATED] Use dynamic store currency
            'tran_id' => "TRX-" . uniqid(),
            
            // DYNAMIC CALLBACK URLs
            'success_url' => route('payment.success', ['gateway' => 'sslcommerz']),
            'fail_url'    => route('payment.fail', ['gateway' => 'sslcommerz']),
            'cancel_url'  => route('payment.cancel', ['gateway' => 'sslcommerz']),
            'ipn_url'     => route('payment.ipn', ['gateway' => 'sslcommerz']),

            // Customer Info (Dummy Data - Connect to Auth::user() later)
            'cus_name' => 'John Doe',
            'cus_email' => 'john@example.com',
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_state' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => '01711111111',
            
            'shipping_method' => 'NO',
            'product_name' => 'Online Goods',
            'product_category' => 'General',
            'product_profile' => 'general',
        ];

        $response = Http::asForm()->post($api_url, $post_data);
        $result = $response->json();

        if (isset($result['status']) && $result['status'] == 'SUCCESS') {
            return redirect($result['GatewayPageURL']);
        } else {
            return redirect()->back()->with('error', 'SSLCommerz Error: ' . ($result['failedreason'] ?? 'Unknown error'));
        }
    }

    // --- 3. HANDLE CASH ON DELIVERY ---
    private function processCod(Request $request)
    {
        // Logic to create order with 'pending' payment status
        // Order::create([... 'payment_method' => 'cod', 'payment_status' => 'pending' ...]);

        return redirect()->route('store.index')->with('success', 'Order placed successfully via Cash on Delivery!');
    }

    // --- 3.5. GATEWAY SPECIFIC LOGIC (bKash Checkout URL) ---
    private function payWithBkash(Request $request)
    {
        $settings = Setting::whereIn('key', [
            'bkash_base_url',
            'bkash_app_key',
            'bkash_app_secret',
            'bkash_username',
            'bkash_password',
        ])->pluck('value', 'key');

        $baseUrl = rtrim((string) ($settings['bkash_base_url'] ?? ''), '/');
        $appKey = $settings['bkash_app_key'] ?? null;
        $appSecret = $settings['bkash_app_secret'] ?? null;
        $username = $settings['bkash_username'] ?? null;
        $password = $settings['bkash_password'] ?? null;

        if (! $baseUrl || ! $appKey || ! $appSecret || ! $username || ! $password) {
            return redirect()->back()->with('error', 'bKash credentials are missing.');
        }

        $currencyCode = Currency::getActive()->code;
        $amount = (string) $request->input('amount', 0);
        $payerReference = (string) $request->input('payer_reference', 'customer');

        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Invalid payment amount.');
        }

        $tokenUrl = $baseUrl . '/tokenized/checkout/token/grant';
        $createUrl = $baseUrl . '/tokenized/checkout/create';

        $tokenResponse = Http::withHeaders([
            'username' => $username,
            'password' => $password,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post($tokenUrl, [
            'app_key' => $appKey,
            'app_secret' => $appSecret,
        ]);

        $tokenData = $tokenResponse->json();
        $idToken = $tokenData['id_token'] ?? null;

        if (! $idToken) {
            return redirect()->back()->with('error', 'bKash token grant failed.');
        }

        $createResponse = Http::withHeaders([
            'Authorization' => $idToken,
            'X-APP-Key' => $appKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post($createUrl, [
            'mode' => '0011',
            'payerReference' => $payerReference,
            'callbackURL' => route('payment.bkash.callback'),
            'amount' => $amount,
            'currency' => $currencyCode,
            'intent' => 'sale',
            'merchantInvoiceNumber' => 'INV-' . strtoupper(uniqid()),
        ]);

        $createData = $createResponse->json();
        $bkashUrl = $createData['bkashURL'] ?? null;
        $paymentId = $createData['paymentID'] ?? null;

        if (! $bkashUrl || ! $paymentId) {
            return redirect()->back()->with('error', 'bKash payment creation failed.');
        }

        session()->put("bkash.payment.{$paymentId}", [
            'id_token' => $idToken,
            'app_key' => $appKey,
            'base_url' => $baseUrl,
        ]);

        return redirect()->away($bkashUrl);
    }

    private function payWithPortPos(Request $request)
    {
        $settings = Setting::whereIn('key', [
            'portpos_app_key',
            'portpos_secret_key',
            'portpos_sandbox',
        ])->pluck('value', 'key');

        $appKey = $settings['portpos_app_key'] ?? null;
        $secretKey = $settings['portpos_secret_key'] ?? null;
        $isSandbox = filter_var($settings['portpos_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $appKey || ! $secretKey) {
            return redirect()->back()->with('error', 'PortPos credentials are missing.');
        }

        $amount = (float) $request->input('amount', 0);
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Invalid payment amount.');
        }

        $currencyCode = strtoupper(Currency::getActive()->code ?? 'BDT');
        $timestamp = time();
        $token = md5($secretKey.$timestamp);
        $authorization = 'Bearer '.base64_encode($appKey.':'.$token);
        $baseUrl = $isSandbox ? 'https://api-sandbox.portpos.com' : 'https://api.portpos.com';
        $paymentUrl = $isSandbox ? 'https://payment-sandbox.portpos.com/payment/?invoice=' : 'https://payment.portpos.com/payment/?invoice=';

        $response = Http::withHeaders([
            'Authorization' => $authorization,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post($baseUrl.'/payment/v2/invoice', [
            'order' => [
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $currencyCode,
                'redirect_url' => route('payment.success', ['gateway' => 'portpos']),
                'ipn_url' => route('payment.ipn', ['gateway' => 'portpos']),
                'reference' => 'PORTPOS-'.strtoupper(uniqid()),
                'validity' => 900,
            ],
        ]);

        $result = $response->json();
        $invoiceId = data_get($result, 'data.invoice_id');

        if (! $response->successful() || ! $invoiceId) {
            Log::error('PortPos invoice creation failed.', [
                'status' => $response->status(),
                'response' => $result,
            ]);

            return redirect()->back()->with('error', 'PortPos invoice creation failed.');
        }

        session()->put("portpos.payment.{$invoiceId}", [
            'amount' => $amount,
            'currency' => $currencyCode,
            'sandbox' => $isSandbox,
            'created_at' => now()->toDateTimeString(),
        ]);

        return redirect()->away($paymentUrl.$invoiceId);
    }

    private function resolveStripeSecretKey(): string
    {
        $settings = Setting::whereIn('key', [
            'stripe_mode',
            'stripe_test_api_key',
            'stripe_api_key',
        ])->pluck('value', 'key');

        $mode = ($settings['stripe_mode'] ?? 'test') === 'production' ? 'production' : 'test';

        return $mode === 'test'
            ? trim((string) ($settings['stripe_test_api_key'] ?? ''))
            : trim((string) ($settings['stripe_api_key'] ?? ''));
    }

    private function payWithStripe(Request $request)
    {
        $secretKey = $this->resolveStripeSecretKey();
        if ($secretKey === '') {
            return redirect()->back()->with('error', 'Stripe secret key is not configured.');
        }

        $amount = (float) $request->input('amount', 0);
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Invalid Stripe payment amount.');
        }

        $currency = strtolower((string) Currency::getActive()->code ?: 'eur');
        $unitAmount = (int) round($amount * 100);
        $shopName = Setting::where('key', 'shop_name')->value('value') ?: 'TechParisien';

        $payload = [
            'mode' => 'payment',
            'success_url' => route('payment.success', ['gateway' => 'stripe']) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.cancel', ['gateway' => 'stripe']),
            'line_items[0][price_data][currency]' => $currency,
            'line_items[0][price_data][unit_amount]' => $unitAmount,
            'line_items[0][price_data][product_data][name]' => $shopName . ' Order',
            'line_items[0][quantity]' => 1,
        ];

        $email = trim((string) $request->input('billing_email', ''));
        if ($email !== '') {
            $payload['customer_email'] = $email;
        }

        $orderNumber = trim((string) ($request->input('order_number') ?: session('pending_payment_order_number', '')));
        if ($orderNumber !== '') {
            $payload['client_reference_id'] = $orderNumber;
            $payload['metadata[order_number]'] = $orderNumber;
        }

        $response = Http::withBasicAuth($secretKey, '')
            ->asForm()
            ->timeout(20)
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        $result = $response->json();
        $checkoutUrl = $result['url'] ?? null;

        if (! $response->successful() || ! $checkoutUrl) {
            Log::error('Stripe session creation failed.', [
                'status' => $response->status(),
                'response' => $result,
            ]);

            return redirect()->back()->with('error', 'Stripe error: ' . ($result['error']['message'] ?? 'Unable to create Stripe checkout session.'));
        }

        return redirect()->away($checkoutUrl);
    }

    // --- 4. GLOBAL CALLBACK HANDLERS ---

    public function success($gateway, Request $request)
    {
        if ($gateway == 'sslcommerz') {
            $tran_id = $request->input('tran_id');
            // Update Database Logic Here...
            return redirect()->route('store.index')->with('success', "Payment Successful via SSLCommerz! TRX: $tran_id");
        }

        if ($gateway == 'portpos') {
            $invoiceId = $request->input('invoice') ?? $request->input('invoice_id') ?? $request->input('invoiceId');
            if (! $invoiceId) {
                return redirect()->route('store.index')->with('error', 'Invalid PortPos callback.');
            }

            $sessionKey = "portpos.payment.{$invoiceId}";
            $paymentSession = session()->get($sessionKey, []);
            $amount = (float) ($paymentSession['amount'] ?? $request->input('amount', 0));

            if ($amount <= 0) {
                return redirect()->route('store.index')->with('error', 'PortPos payment amount is missing.');
            }

            $validation = $this->validatePortPosInvoice($invoiceId, $amount);

            if ($validation['ok'] ?? false) {
                session()->forget($sessionKey);

                return redirect()->route('store.index')->with('success', 'PortPos payment successful.');
            }

            if ($validation['pending'] ?? false) {
                return redirect()->route('store.index')->with('warning', 'PortPos payment is pending confirmation.');
            }

            return redirect()->route('store.index')->with('error', 'PortPos payment failed or could not be verified.');
        }

        if ($gateway === 'stripe') {
            $sessionId = trim((string) $request->query('session_id', ''));
            $secretKey = $this->resolveStripeSecretKey();

            if ($sessionId === '' || $secretKey === '') {
                return redirect()->route('store.index')->with('error', 'Invalid Stripe callback.');
            }

            $response = Http::withBasicAuth($secretKey, '')
                ->timeout(15)
                ->get("https://api.stripe.com/v1/checkout/sessions/{$sessionId}");

            $sessionData = $response->json();

            if ($response->successful() && ($sessionData['payment_status'] ?? '') === 'paid') {
                $orderRef = $sessionData['client_reference_id'] ?? ($sessionData['metadata']['order_number'] ?? null);
                if ($orderRef) {
                    $order = Order::where('order_number', $orderRef)->first();
                    if ($order) {
                        $order->update([
                            'payment_method' => 'stripe',
                            'payment_status' => 'paid',
                            'status' => $order->status === 'pending' ? 'processing' : $order->status,
                        ]);
                    }
                }

                session()->forget(['cart', 'pending_payment_order_number', 'guest_checkout', 'auth_checkout', 'guest_coupon', 'auth_coupon']);
                if ($orderRef) {
                    session()->put('last_completed_order_number', $orderRef);
                }

                $msg = $orderRef
                    ? "Stripe payment successful! Order #{$orderRef} confirmed."
                    : 'Stripe payment successful!';

                return redirect()
                    ->route('store.order.success', ['orderNumber' => $orderRef])
                    ->with('success', $msg);
            }

            return redirect()->route('store.index')->with('error', 'Stripe payment could not be verified.');
        }

        return redirect()->route('store.index')->with('error', 'Unknown Payment Gateway.');
    }

    public function fail($gateway, Request $request)
    {
        return redirect()->route('store.index')->with('error', ucfirst($gateway) . ' Payment Failed.');
    }

    public function cancel($gateway, Request $request)
    {
        return redirect()->route('store.index')->with('warning', ucfirst($gateway) . ' Payment Cancelled.');
    }

    public function ipn($gateway, Request $request)
    {
        Log::info("IPN Received from {$gateway}:", $request->all());

        switch ($gateway) {
            case 'sslcommerz':
                return $this->handleSslCommerzIpn($request);

            case 'portpos':
                return $this->handlePortPosIpn($request);
            
            case 'stripe':
                return $this->handleStripeWebhook($request);

            default:
                return response()->json(['status' => 'Unknown Gateway'], 400);
        }
    }

    private function handleStripeWebhook(Request $request)
    {
        $rawPayload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        if ($sigHeader === '') {
            return response()->json(['error' => 'Missing Stripe-Signature header'], 401);
        }

        $secrets = Setting::whereIn('key', [
            'stripe_test_webhook_secret',
            'stripe_webhook_secret',
        ])->pluck('value', 'key')->toArray();

        $candidateSecrets = array_values(array_filter(array_unique([
            trim((string) ($secrets['stripe_test_webhook_secret'] ?? '')),
            trim((string) ($secrets['stripe_webhook_secret'] ?? '')),
        ])));

        if (empty($candidateSecrets)) {
            return response()->json(['error' => 'Stripe webhook secret is not configured'], 401);
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $sigHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            if ($pair[0] === 't') {
                $timestamp = (int) $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }

        if (! $timestamp || empty($signatures) || abs(time() - $timestamp) > 300) {
            return response()->json(['error' => 'Invalid or expired Stripe signature timestamp'], 401);
        }

        $signedPayload = "{$timestamp}.{$rawPayload}";
        $verified = false;
        foreach ($candidateSecrets as $secret) {
            $expected = hash_hmac('sha256', $signedPayload, $secret);
            foreach ($signatures as $sig) {
                if (hash_equals($expected, $sig)) {
                    $verified = true;
                    break 2;
                }
            }
        }

        if (! $verified) {
            Log::warning('Stripe webhook signature mismatch');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = json_decode($rawPayload, true);
        if (! is_array($event)) {
            return response()->json(['error' => 'Invalid JSON payload'], 400);
        }

        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? [];

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true) && is_array($object)) {
            $orderRef = $object['client_reference_id'] ?? ($object['metadata']['order_number'] ?? null);
            if ($orderRef) {
                $order = Order::where('order_number', $orderRef)->first();
                if ($order) {
                    $order->update([
                        'payment_method' => 'stripe',
                        'payment_status' => 'paid',
                        'status' => $order->status === 'pending' ? 'processing' : $order->status,
                    ]);
                }
            }
        }

        return response()->json(['received' => true]);
    }

    private function handleSslCommerzIpn(Request $request)
    {
        $settings = Setting::whereIn('key', ['sslcommerz_store_id', 'sslcommerz_api_key', 'sslcommerz_sandbox'])->pluck('value', 'key');
        $store_id = $settings['sslcommerz_store_id'];
        $store_passwd = $settings['sslcommerz_api_key'];
        $is_sandbox = filter_var($settings['sslcommerz_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $tran_id = $request->input('tran_id');
        $val_id = $request->input('val_id');
        $amount = $request->input('amount');

        if (!$tran_id || !$val_id) {
            return response()->json(['status' => 'Invalid Data'], 400);
        }

        $validator_url = $is_sandbox 
            ? "https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php"
            : "https://securepay.sslcommerz.com/validator/api/validationserverAPI.php";

        $response = Http::get($validator_url, [
            'val_id' => $val_id,
            'store_id' => $store_id,
            'store_passwd' => $store_passwd,
            'format' => 'json'
        ]);

        $result = $response->json();

        if ($result['status'] === 'VALID' || $result['status'] === 'VALIDATED') {
            
            $order = Order::where('transaction_id', $tran_id)->first();

            if ($order) {
                if ((float) $order->grand_total !== (float) $amount) {
                    Log::error("SSLCommerz Fraud Attempt: Amount mismatch for Order #{$order->id}");
                    return response()->json(['status' => 'Fraud Detected'], 400);
                }

                if ($order->payment_status !== 'paid') {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'payment_details' => json_encode($result)
                    ]);
                    Log::info("Order #{$order->id} marked as PAID via SSLCommerz IPN.");
                }
                
                return response()->json(['status' => 'IPN Processed Successfully']);
            }
        }

        return response()->json(['status' => 'Validation Failed'], 400);
    }

    private function handlePortPosIpn(Request $request)
    {
        $invoiceId = $request->input('invoice') ?? $request->input('invoice_id') ?? $request->input('invoiceId');
        $amount = (float) ($request->input('amount') ?? 0);

        if (! $invoiceId || $amount <= 0) {
            return response()->json(['status' => 'Invalid Data'], 400);
        }

        $validation = $this->validatePortPosInvoice($invoiceId, $amount);

        if ($validation['ok'] ?? false) {
            Log::info("PortPos invoice {$invoiceId} validated successfully.");

            return response()->json(['status' => 'IPN Processed Successfully']);
        }

        if ($validation['pending'] ?? false) {
            return response()->json(['status' => 'IPN Pending']);
        }

        return response()->json(['status' => 'Validation Failed'], 400);
    }

    // --- 5. bKash Callback ---
    public function bkashCallback(Request $request)
    {
        $paymentId = $request->input('paymentID');
        $status = strtolower((string) $request->input('status', ''));

        if (! $paymentId) {
            return redirect()->route('store.index')->with('error', 'Invalid bKash callback.');
        }

        if ($status !== 'success') {
            return redirect()->route('store.index')->with('warning', 'bKash payment cancelled or failed.');
        }

        $sessionKey = "bkash.payment.{$paymentId}";
        $paymentSession = session()->get($sessionKey);
        if (! $paymentSession) {
            return redirect()->route('store.index')->with('error', 'bKash session expired.');
        }

        $executeUrl = rtrim($paymentSession['base_url'], '/') . '/tokenized/checkout/execute';
        $executeResponse = Http::withHeaders([
            'Authorization' => $paymentSession['id_token'],
            'X-APP-Key' => $paymentSession['app_key'],
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post($executeUrl, [
            'paymentID' => $paymentId,
        ]);

        $executeData = $executeResponse->json();
        $statusCode = $executeData['statusCode'] ?? null;

        session()->forget($sessionKey);

        if ($statusCode === '0000') {
            return redirect()->route('store.index')->with('success', 'bKash payment successful.');
        }

        return redirect()->route('store.index')->with('error', 'bKash payment execution failed.');
    }

    private function validatePortPosInvoice(string $invoiceId, float $amount): array
    {
        $settings = Setting::whereIn('key', [
            'portpos_app_key',
            'portpos_secret_key',
            'portpos_sandbox',
        ])->pluck('value', 'key');

        $appKey = $settings['portpos_app_key'] ?? null;
        $secretKey = $settings['portpos_secret_key'] ?? null;
        $isSandbox = filter_var($settings['portpos_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $appKey || ! $secretKey) {
            return ['ok' => false, 'pending' => false, 'response' => null];
        }

        $timestamp = time();
        $token = md5($secretKey.$timestamp);
        $baseUrl = $isSandbox ? 'https://api-sandbox.portpos.com' : 'https://api.portpos.com';

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.base64_encode($appKey.':'.$token),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post($baseUrl.'/payment/v2/invoice', [
            'app_key' => $appKey,
            'timestamp' => $timestamp,
            'token' => $token,
            'call' => 'get_invoice',
            'invoice' => $invoiceId,
            'amount' => number_format($amount, 2, '.', ''),
        ]);

        $result = $response->json();
        $status = (int) ($result['status'] ?? 0);
        $invoiceStatus = strtoupper((string) data_get($result, 'data.status', ''));

        return [
            'ok' => $response->successful() && $status === 200 && $invoiceStatus === 'ACCEPTED',
            'pending' => $response->successful() && ($status === 100 || $invoiceStatus === 'PENDING'),
            'status' => $invoiceStatus,
            'response' => $result,
        ];
    }
}

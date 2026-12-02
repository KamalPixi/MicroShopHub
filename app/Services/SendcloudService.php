<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendcloudService
{
    protected string $baseUrl = 'https://panel.sendcloud.sc/api/v2';

    public function getConfig(): array
    {
        $settings = Setting::whereIn('key', [
            'sendcloud_enabled',
            'sendcloud_mode',
            'sendcloud_test_public_key',
            'sendcloud_test_secret_key',
            'sendcloud_public_key',
            'sendcloud_secret_key',
            'sendcloud_default_shipping_method_id',
            'sendcloud_request_label',
            'sendcloud_default_weight',
        ])->pluck('value', 'key')->toArray();

        $mode = ($settings['sendcloud_mode'] ?? 'test') === 'production' ? 'production' : 'test';
        $publicKey = $mode === 'test'
            ? trim((string) ($settings['sendcloud_test_public_key'] ?? ''))
            : trim((string) ($settings['sendcloud_public_key'] ?? ''));
        $secretKey = $mode === 'test'
            ? trim((string) ($settings['sendcloud_test_secret_key'] ?? ''))
            : trim((string) ($settings['sendcloud_secret_key'] ?? ''));

        return [
            'enabled' => filter_var($settings['sendcloud_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'mode' => $mode,
            'public_key' => $publicKey,
            'secret_key' => $secretKey,
            'default_shipping_method_id' => ! empty($settings['sendcloud_default_shipping_method_id'])
                ? (int) $settings['sendcloud_default_shipping_method_id']
                : null,
            'request_label' => filter_var($settings['sendcloud_request_label'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'default_weight' => is_numeric($settings['sendcloud_default_weight'] ?? null)
                ? number_format((float) $settings['sendcloud_default_weight'], 2, '.', '')
                : '1.00',
        ];
    }

    public function isEnabled(): bool
    {
        $config = $this->getConfig();

        return $config['enabled'] && $config['public_key'] !== '' && $config['secret_key'] !== '';
    }

    public function testConnection(?string $publicKey = null, ?string $secretKey = null): array
    {
        try {
            $methods = $this->getShippingMethods($publicKey, $secretKey);
            $carriers = $this->extractCarrierLabels($methods);
            $carrierSummary = ! empty($carriers) ? ' (' . implode(', ', $carriers) . ')' : '';

            return [
                'ok' => true,
                'message' => 'Connected to Sendcloud. Found ' . count($methods) . ' active shipping method(s)' . $carrierSummary . '.',
                'methods_count' => count($methods),
                'carriers' => $carriers,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'methods_count' => 0,
                'carriers' => [],
            ];
        }
    }

    public function getShippingMethods(?string $publicKey = null, ?string $secretKey = null, bool $includeInternal = false): array
    {
        [$pub, $sec] = $this->resolveCredentials($publicKey, $secretKey);

        $query = ['is_return' => 'false'];
        $senderAddressId = $this->getDefaultSenderAddressId($pub, $sec);
        if ($senderAddressId !== null) {
            $query['sender_address'] = $senderAddressId;
        }

        $response = Http::withBasicAuth($pub, $sec)
            ->acceptJson()
            ->timeout(20)
            ->get("{$this->baseUrl}/shipping_methods", $query);

        if (! $response->successful()) {
            throw new \RuntimeException('Sendcloud API error (' . $response->status() . '): ' . ($response->json('error.message') ?? $response->body()));
        }

        $methods = $response->json('shipping_methods', []);
        if (! is_array($methods)) {
            return [];
        }

        return array_values(array_filter($methods, function ($method) use ($includeInternal) {
            if (! is_array($method)) {
                return false;
            }

            $externalId = (string) ($method['id'] ?? '');
            $name = trim((string) ($method['name'] ?? ''));
            if ($externalId === '' || $name === '') {
                return false;
            }

            // Skip Sendcloud's internal pseudo-carrier ("Unstamped letter", id 8) from checkout sync.
            $carrier = strtolower(trim((string) ($method['carrier'] ?? '')));
            if (! $includeInternal && ($carrier === 'sendcloud' || $externalId === '8')) {
                return false;
            }

            return true;
        }));
    }

    public function syncShippingMethods(?string $publicKey = null, ?string $secretKey = null): int
    {
        $result = $this->syncShippingMethodsDetailed($publicKey, $secretKey);

        return $result['synced'];
    }

    public function syncShippingMethodsDetailed(?string $publicKey = null, ?string $secretKey = null): array
    {
        $methods = $this->getShippingMethods($publicKey, $secretKey);
        $defaultZone = ShippingZone::query()->firstOrCreate(['name' => 'Sendcloud']);
        $synced = 0;
        $syncedExternalIds = [];

        foreach ($methods as $method) {
            $externalId = (string) ($method['id'] ?? '');
            $name = trim((string) ($method['name'] ?? ''));
            if ($externalId === '' || $name === '') {
                continue;
            }

            $price = 0.0;
            if (! empty($method['countries']) && is_array($method['countries'])) {
                $firstCountry = $method['countries'][0] ?? [];
                if (isset($firstCountry['price'])) {
                    $price = (float) $firstCountry['price'];
                }
            }

            $existing = ShippingMethod::where('provider', 'sendcloud')
                ->where('external_id', $externalId)
                ->first();

            ShippingMethod::updateOrCreate(
                ['provider' => 'sendcloud', 'external_id' => $externalId],
                [
                    'shipping_zone_id' => $defaultZone->id,
                    'name' => $name,
                    'type' => 'flat_rate',
                    'cost' => $price,
                    'estimated_days' => 3,
                    'active' => $existing ? $existing->active : false,
                ]
            );
            $syncedExternalIds[] = $externalId;
            $synced++;
        }

        // Remove or deactivate Sendcloud methods that are no longer active in the Sendcloud control panel.
        $staleQuery = ShippingMethod::where('provider', 'sendcloud')
            ->when(! empty($syncedExternalIds), fn ($q) => $q->whereNotIn('external_id', $syncedExternalIds));

        $removed = (clone $staleQuery)->doesntHave('orders')->delete();
        $deactivated = (clone $staleQuery)->has('orders')->where('active', true)->update(['active' => false]);

        return [
            'synced' => $synced,
            'removed' => $removed,
            'deactivated' => $deactivated,
            'carriers' => $this->extractCarrierLabels($methods),
        ];
    }

    protected function resolveCredentials(?string $publicKey = null, ?string $secretKey = null): array
    {
        $config = $this->getConfig();
        $pub = trim((string) ($publicKey ?? $config['public_key']));
        $sec = trim((string) ($secretKey ?? $config['secret_key']));

        if ($pub === '' || $sec === '') {
            throw new \RuntimeException('Sendcloud Public Key and Secret Key are required.');
        }

        return [$pub, $sec];
    }

    protected function getDefaultSenderAddressId(string $publicKey, string $secretKey): ?int
    {
        try {
            $response = Http::withBasicAuth($publicKey, $secretKey)
                ->acceptJson()
                ->timeout(10)
                ->get("{$this->baseUrl}/user/addresses/sender");

            if (! $response->successful()) {
                return null;
            }

            $addresses = $response->json('sender_addresses', []);
            if (! is_array($addresses) || empty($addresses)) {
                return null;
            }

            foreach ($addresses as $address) {
                if (! empty($address['is_default']) && ! empty($address['id'])) {
                    return (int) $address['id'];
                }
            }

            return ! empty($addresses[0]['id']) ? (int) $addresses[0]['id'] : null;
        } catch (\Throwable $e) {
            Log::warning('Failed to fetch Sendcloud default sender address', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function extractCarrierLabels(array $methods): array
    {
        $carriers = [];
        foreach ($methods as $method) {
            $carrier = trim((string) ($method['carrier'] ?? ''));
            if ($carrier !== '') {
                $carriers[strtolower($carrier)] = ucwords(str_replace(['_', '-'], ' ', $carrier));
            }
        }

        return array_values($carriers);
    }

    public function createParcel(Order $order, ?int $sendcloudMethodId = null, ?bool $requestLabel = null): array
    {
        $config = $this->getConfig();

        if (! $config['enabled']) {
            throw new \RuntimeException('Sendcloud delivery gateway is currently disabled in Store Settings.');
        }
        if ($config['public_key'] === '' || $config['secret_key'] === '') {
            throw new \RuntimeException('Sendcloud Public Key and Secret Key are missing.');
        }

        $order->loadMissing(['shippingAddress', 'billingAddress', 'shippingMethod', 'user']);
        $address = $order->shippingAddress ?? $order->billingAddress;

        if (! $address) {
            throw new \RuntimeException('Order does not have a shipping or billing address.');
        }

        $methodId = $sendcloudMethodId;
        if (! $methodId && $order->shippingMethod && $order->shippingMethod->provider === 'sendcloud' && ! empty($order->shippingMethod->external_id)) {
            $methodId = (int) $order->shippingMethod->external_id;
        }
        if (! $methodId) {
            $methodId = $config['default_shipping_method_id'];
        }

        $shouldRequestLabel = $requestLabel ?? $config['request_label'];

        $parcelPayload = [
            'name' => $address->name ?: ($order->user?->name ?? 'Customer'),
            'address' => $address->address_line1 ?: '',
            'address_2' => $address->address_line2 ?: '',
            'city' => $address->city ?: '',
            'postal_code' => $address->postal_code ?: '',
            'country' => strtoupper((string) ($address->country_code ?: 'NL')),
            'email' => $address->email ?: ($order->user?->email ?? ''),
            'telephone' => $address->phone ?: '',
            'order_number' => (string) $order->order_number,
            'weight' => $config['default_weight'],
        ];

        if ($config['mode'] === 'test') {
            // Test Mode: never trigger paid carrier labels; use free Unstamped Letter or draft parcel.
            if ($shouldRequestLabel) {
                $parcelPayload['request_label'] = true;
                $parcelPayload['ship_with'] = [
                    'type' => 'shipping_option_code',
                    'properties' => [
                        'shipping_option_code' => 'sendcloud:letter',
                    ],
                ];
            } else {
                $parcelPayload['request_label'] = false;
            }
        } else {
            $parcelPayload['request_label'] = (bool) ($shouldRequestLabel && $methodId);
            if ($methodId) {
                $parcelPayload['shipment'] = ['id' => $methodId];
            }
        }

        if (! empty($order->sendcloud_service_point_id)) {
            $parcelPayload['to_service_point'] = (int) $order->sendcloud_service_point_id;
        }

        $response = Http::withBasicAuth($config['public_key'], $config['secret_key'])
            ->acceptJson()
            ->timeout(20)
            ->post("{$this->baseUrl}/parcels", ['parcel' => $parcelPayload]);

        if (! $response->successful()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new \RuntimeException('Sendcloud parcel creation failed (' . $response->status() . '): ' . $errorMsg);
        }

        $parcel = $response->json('parcel', []);
        $this->updateOrderFromParcel($order, $parcel);

        return $parcel;
    }

    public function getServicePoints(string $countryCode, string $postalCode, ?string $carrier = null): array
    {
        $config = $this->getConfig();
        if ($config['public_key'] === '' || $config['secret_key'] === '') {
            throw new \RuntimeException('Sendcloud API credentials are not configured.');
        }

        $query = [
            'country' => strtoupper(trim($countryCode)),
            'postal_code' => trim($postalCode),
        ];

        if ($carrier) {
            $query['carrier'] = $carrier;
        }

        $response = Http::withBasicAuth($config['public_key'], $config['secret_key'])
            ->acceptJson()
            ->timeout(15)
            ->get('https://servicepoints.sendcloud.sc/api/v2/service-points/', $query);

        if (! $response->successful()) {
            throw new \RuntimeException('Sendcloud Service Points error (' . $response->status() . '): ' . ($response->json('error.message') ?? $response->body()));
        }

        $points = $response->json();
        if (! is_array($points)) {
            return [];
        }

        return collect($points)->take(12)->map(function ($point) {
            return [
                'id' => $point['id'] ?? null,
                'name' => $point['name'] ?? 'Pickup Point',
                'street' => trim(($point['street'] ?? '') . ' ' . ($point['house_number'] ?? '')),
                'postal_code' => $point['postal_code'] ?? '',
                'city' => $point['city'] ?? '',
                'carrier' => $point['carrier'] ?? '',
                'distance' => $point['distance'] ?? null,
                'latitude' => $point['latitude'] ?? null,
                'longitude' => $point['longitude'] ?? null,
            ];
        })->filter(fn ($p) => ! empty($p['id']))->values()->all();
    }

    public function refreshParcel(Order $order): array
    {
        $config = $this->getConfig();
        if ($config['public_key'] === '' || $config['secret_key'] === '') {
            throw new \RuntimeException('Sendcloud API credentials are missing.');
        }
        if (! $order->sendcloud_parcel_id) {
            throw new \RuntimeException('This order does not have a Sendcloud parcel ID yet.');
        }

        $response = Http::withBasicAuth($config['public_key'], $config['secret_key'])
            ->acceptJson()
            ->timeout(15)
            ->get("{$this->baseUrl}/parcels/{$order->sendcloud_parcel_id}");

        if (! $response->successful()) {
            throw new \RuntimeException('Failed to fetch Sendcloud parcel (' . $response->status() . '): ' . ($response->json('error.message') ?? $response->body()));
        }

        $parcel = $response->json('parcel', []);
        $this->updateOrderFromParcel($order, $parcel);

        return $parcel;
    }

    public function hasWebhookSecret(): bool
    {
        return ! empty($this->getCandidateWebhookSecrets());
    }

    public function verifyWebhookSignature(string $rawPayload, string $signature): bool
    {
        foreach ($this->getCandidateWebhookSecrets() as $secret) {
            $expected = hash_hmac('sha256', $rawPayload, $secret);
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    public function syncOrderFromWebhookParcel(array $parcel, string $action): void
    {
        $parcelId = $parcel['id'] ?? null;
        $orderNumber = $parcel['order_number'] ?? null;

        $order = null;
        if ($parcelId) {
            $order = Order::query()->where('sendcloud_parcel_id', $parcelId)->first();
        }
        if (! $order && $orderNumber) {
            $order = Order::query()->where('order_number', $orderNumber)->first();
        }

        if (! $order) {
            Log::info('Sendcloud webhook received for unknown order', [
                'action' => $action,
                'parcel_id' => $parcelId,
                'order_number' => $orderNumber,
            ]);
            return;
        }

        $statusMessage = $parcel['status']['message'] ?? $order->shipping_status;
        $statusId = (int) ($parcel['status']['id'] ?? 0);
        $labelUrl = $parcel['label']['label_printer']
            ?? ($parcel['label']['normal_printer'][0] ?? $order->shipping_label_url);

        $updates = [
            'shipping_provider' => 'sendcloud',
            'sendcloud_parcel_id' => $parcelId ?? $order->sendcloud_parcel_id,
            'tracking_number' => $parcel['tracking_number'] ?? $order->tracking_number,
            'tracking_url' => $parcel['tracking_url'] ?? $order->tracking_url,
            'shipping_label_url' => $labelUrl,
            'shipping_status' => $statusMessage,
        ];

        $normalizedMessage = strtolower((string) $statusMessage);
        if ($statusId === 11 || str_contains($normalizedMessage, 'delivered')) {
            $updates['status'] = 'delivered';
        } elseif ($statusId === 2000 || str_contains($normalizedMessage, 'cancelled')) {
            $updates['status'] = 'cancelled';
        } elseif ($order->status === 'pending' && $statusMessage) {
            $updates['status'] = 'processing';
        }

        $order->update($updates);
    }

    protected function getCandidateWebhookSecrets(): array
    {
        $keys = Setting::whereIn('key', [
            'sendcloud_mode',
            'sendcloud_test_secret_key',
            'sendcloud_secret_key',
            'sendcloud_webhook_secret',
        ])->pluck('value', 'key')->toArray();

        return array_values(array_filter(array_unique([
            trim((string) ($keys['sendcloud_webhook_secret'] ?? '')),
            trim((string) ($keys['sendcloud_test_secret_key'] ?? '')),
            trim((string) ($keys['sendcloud_secret_key'] ?? '')),
        ])));
    }

    protected function updateOrderFromParcel(Order $order, array $parcel): void
    {
        $labelUrl = $parcel['label']['label_printer'] ?? ($parcel['label']['normal_printer'][0] ?? $order->shipping_label_url);

        $order->update([
            'shipping_provider' => 'sendcloud',
            'sendcloud_parcel_id' => $parcel['id'] ?? $order->sendcloud_parcel_id,
            'tracking_number' => $parcel['tracking_number'] ?? $order->tracking_number,
            'tracking_url' => $parcel['tracking_url'] ?? $order->tracking_url,
            'shipping_label_url' => $labelUrl,
            'shipping_status' => $parcel['status']['message'] ?? $order->shipping_status,
        ]);
    }
}

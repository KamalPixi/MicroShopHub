<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Setting;
use App\Models\Currency;
use App\Models\Country;
use App\Jobs\TestQueueJob;
use App\Services\SendcloudService;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class Settings extends Component
{
    use WithFileUploads;

    public $currencies = [];
    public $countries = [];

    public $settings = [
        // General
        'shop_logo' => '',
        'branding_color' => '#000000',
        'secondary_color' => '#6B7280',
        'accent_color' => '#F59E0B',
        'shop_name' => '',
        'site_title' => '',
        'store_default_locale' => 'en',
        'store_language_en_enabled' => true,
        'store_language_bn_enabled' => true,
        
        // SEO
        'social_title' => '',
        'social_description' => '',
        'social_image' => '',
        'meta_description' => '',
        'meta_keywords' => '',
        
        // Social
        'social_facebook' => '',
        'social_twitter' => '',
        'social_instagram' => '',
        'social_linkedin' => '',
        
        // Payment Gateways
        'stripe_mode' => 'test',
        'stripe_test_api_key' => '',
        'stripe_test_webhook_secret' => '',
        'stripe_api_key' => '',
        'stripe_webhook_secret' => '',
        'stripe_label' => '',
        
        'paypal_api_key' => '',
        'paypal_label' => '',
        
        'sslcommerz_store_id' => '',
        'sslcommerz_api_key' => '',
        'sslcommerz_label' => '',
        'sslcommerz_sandbox' => false,

        'portpos_app_key' => '',
        'portpos_secret_key' => '',
        'portpos_label' => '',
        'portpos_sandbox' => false,

        // bKash
        'bkash_base_url' => '',
        'bkash_app_key' => '',
        'bkash_app_secret' => '',
        'bkash_username' => '',
        'bkash_password' => '',
        
        // Cash on Delivery
        'cod_label' => 'Cash on Delivery',
        'cod_enabled' => false,
        'cod_max_items' => 2,

        // Delivery Gateways (Sendcloud)
        'sendcloud_enabled' => false,
        'sendcloud_mode' => 'test',
        'sendcloud_test_public_key' => '',
        'sendcloud_test_secret_key' => '',
        'sendcloud_public_key' => '',
        'sendcloud_secret_key' => '',
        'sendcloud_webhook_secret' => '',
        'sendcloud_default_shipping_method_id' => '',
        'sendcloud_request_label' => true,
        'sendcloud_default_weight' => '1.00',
        'shop_pickup_enabled' => true,
        'shop_pickup_hold_hours' => '24',
        'shop_pickup_address' => '',
        'shop_pickup_hours' => '',
        'shop_pickup_latitude' => '',
        'shop_pickup_longitude' => '',
        
        // Operations
        'currency' => 'BDT',
        'tax_rate' => 0,
        'email' => '',
        'phone' => '',

        // Email (Campaigns)
        'mail_provider' => 'smtp',
        'mail_host' => '',
        'mail_port' => '',
        'mail_username' => '',
        'mail_password' => '',
        'mail_encryption' => 'tls',
        'mail_from_address' => '',
        'mail_from_name' => '',

        // Admin Notifications
        'admin_notify_email_enabled' => false,
        'admin_notify_email_address' => '',
        'admin_notify_telegram_enabled' => false,
        'admin_telegram_bot_token' => '',
        'admin_telegram_chat_id' => '',
        'live_chat_enabled' => false,
        'admin_telegram_webhook_set' => false,
        'pusher_app_id' => '',
        'pusher_app_key' => '',
        'pusher_app_secret' => '',
        'pusher_app_cluster' => 'mt1',

        // Customer Authentication
        'customer_auth_email_otp_enabled' => false,
        'customer_auth_email_password_enabled' => true,
        'customer_auth_guest_checkout_enabled' => false,

        // Queue / Email Execution
        'queue_connection' => 'sync',
    ];

    public $newCurrency = [
        'code' => '',
        'name' => '',
        'symbol' => '',
        'exchange_rate' => 1,
        'active' => true,
    ];

    public $newCountry = [
        'code' => '',
        'name' => '',
        'active' => true,
    ];

    public ?string $editingCountryCode = null;
    public array $editingCountry = [
        'name' => '',
        'active' => true,
    ];

    public $logo;
    public $socialImage;
    public $savedSection = '';
    public array $sectionAlert = [
        'section' => '',
        'type' => 'success',
        'message' => '',
    ];
    public $telegramChatOptions = [];
    public $telegramFetchMessage = '';
    public $telegramWebhookMessage = '';
    public bool $telegramWebhookSet = false;
    public string $queueTestMessage = '';
    public array $offlinePaymentMethods = [];
    public string $backupMessage = '';
    public bool $isBackingUp = false;
    public string $testEmailRecipient = '';
    public string $testEmailStatus = '';
    public string $s3TestStatus = '';
    public string $backupDisk = '';
    public string $backupPath = '';
    public string $backupBucket = '';

    protected $rules = [
        'logo' => 'nullable|image|max:10240',
        'settings.branding_color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        'settings.secondary_color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        'settings.accent_color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        'settings.shop_name' => 'nullable|string|max:255',
        'settings.site_title' => 'nullable|string|max:255',
        'settings.store_default_locale' => 'required|in:en,bn',
        'settings.store_language_en_enabled' => 'boolean',
        'settings.store_language_bn_enabled' => 'boolean',
        'settings.meta_description' => 'nullable|string|max:500',
        'settings.meta_keywords' => 'nullable|string|max:255',
        'settings.social_facebook' => 'nullable|url',
        'settings.social_twitter' => 'nullable|url',
        'settings.social_instagram' => 'nullable|url',
        'settings.social_linkedin' => 'nullable|url',
        
        // Payment Validation
        'settings.stripe_mode' => 'required|in:test,production',
        'settings.stripe_test_api_key' => 'nullable|string|max:255',
        'settings.stripe_test_webhook_secret' => 'nullable|string|max:255',
        'settings.stripe_api_key' => 'nullable|string|max:255',
        'settings.stripe_webhook_secret' => 'nullable|string|max:255',
        'settings.stripe_label' => 'nullable|string|max:255',
        'settings.paypal_api_key' => 'nullable|string|max:255',
        'settings.paypal_label' => 'nullable|string|max:255',
        'settings.sslcommerz_store_id' => 'nullable|string|max:255',
        'settings.sslcommerz_api_key' => 'nullable|string|max:255',
        'settings.sslcommerz_label' => 'nullable|string|max:255',
        'settings.sslcommerz_sandbox' => 'boolean',
        'settings.portpos_app_key' => 'nullable|string|max:255',
        'settings.portpos_secret_key' => 'nullable|string|max:255',
        'settings.portpos_label' => 'nullable|string|max:255',
        'settings.portpos_sandbox' => 'boolean',
        'settings.cod_label' => 'nullable|string|max:255',
        'settings.cod_enabled' => 'boolean',
        'settings.cod_max_items' => 'required|integer|min:1|max:100',
        'settings.bkash_base_url' => 'nullable|string|max:255',
        'settings.bkash_app_key' => 'nullable|string|max:255',
        'settings.bkash_app_secret' => 'nullable|string|max:255',
        'settings.bkash_username' => 'nullable|string|max:255',
        'settings.bkash_password' => 'nullable|string|max:255',
        'settings.sendcloud_enabled' => 'boolean',
        'settings.sendcloud_mode' => 'required|in:test,production',
        'settings.sendcloud_test_public_key' => 'nullable|string|max:255',
        'settings.sendcloud_test_secret_key' => 'nullable|string|max:255',
        'settings.sendcloud_public_key' => 'nullable|string|max:255',
        'settings.sendcloud_secret_key' => 'nullable|string|max:255',
        'settings.sendcloud_webhook_secret' => 'nullable|string|max:255',
        'settings.sendcloud_default_shipping_method_id' => 'nullable|integer|min:1',
        'settings.sendcloud_request_label' => 'boolean',
        'settings.sendcloud_default_weight' => 'nullable|numeric|min:0.01|max:1000',
        'settings.shop_pickup_enabled' => 'boolean',
        'settings.shop_pickup_hold_hours' => 'nullable|integer|min:1|max:720',
        'settings.shop_pickup_address' => 'nullable|string|max:500',
        'settings.shop_pickup_hours' => 'nullable|string|max:255',
        'settings.shop_pickup_latitude' => 'nullable|numeric|between:-90,90',
        'settings.shop_pickup_longitude' => 'nullable|numeric|between:-180,180',
        
        'settings.currency' => 'nullable|string|exists:currencies,code',
        'settings.tax_rate' => 'nullable|numeric|min:0|max:100',
        'settings.email' => 'nullable|email|max:255',
        'settings.phone' => 'nullable|string|max:50',
        'settings.mail_host' => 'nullable|string|max:255',
        'settings.mail_port' => 'nullable|numeric|min:1|max:65535',
        'settings.mail_username' => 'nullable|string|max:255',
        'settings.mail_password' => 'nullable|string|max:255',
        'settings.mail_encryption' => 'nullable|string|in:tls,ssl,none',
        'settings.mail_from_address' => 'nullable|email|max:255',
        'settings.mail_from_name' => 'nullable|string|max:255',
        'settings.admin_notify_email_enabled' => 'boolean',
        'settings.admin_notify_email_address' => 'nullable|email|max:255',
        'settings.admin_notify_telegram_enabled' => 'boolean',
        'settings.admin_telegram_bot_token' => 'nullable|string|max:255',
        'settings.admin_telegram_chat_id' => 'nullable|string|max:255',
        'settings.live_chat_enabled' => 'boolean',
        'settings.admin_telegram_webhook_set' => 'boolean',
        'settings.pusher_app_id' => 'nullable|string|max:255',
        'settings.pusher_app_key' => 'nullable|string|max:255',
        'settings.pusher_app_secret' => 'nullable|string|max:255',
        'settings.pusher_app_cluster' => 'nullable|string|max:255',
        'settings.customer_auth_email_otp_enabled' => 'boolean',
        'settings.customer_auth_email_password_enabled' => 'boolean',
        'settings.customer_auth_guest_checkout_enabled' => 'boolean',
        'settings.queue_connection' => 'required|in:sync,database,redis',
    ];

    public function mount()
    {
        $this->currencies = Currency::query()->orderBy('code')->get();
        $this->countries = Country::query()->orderBy('name')->get();
        $existingSettings = Setting::all()->pluck('value', 'key')->toArray();
        
        foreach ($this->settings as $key => $value) {
            $this->settings[$key] = $existingSettings[$key] ?? $value;
        }

        $rawOffline = $existingSettings['offline_payment_methods'] ?? '[]';
        $decoded = is_string($rawOffline) ? json_decode($rawOffline, true) : $rawOffline;
        $this->offlinePaymentMethods = is_array($decoded) ? $decoded : [];

        // Force Boolean for Checkboxes
        $this->settings['sslcommerz_sandbox'] = filter_var($this->settings['sslcommerz_sandbox'], FILTER_VALIDATE_BOOLEAN);
        $this->settings['stripe_mode'] = in_array($this->settings['stripe_mode'] ?? 'test', ['test', 'production'], true)
            ? $this->settings['stripe_mode']
            : 'test';
        $this->settings['cod_enabled'] = filter_var($this->settings['cod_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN); // [NEW]
        $this->settings['sendcloud_enabled'] = filter_var($this->settings['sendcloud_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['sendcloud_mode'] = in_array($this->settings['sendcloud_mode'] ?? 'test', ['test', 'production'], true)
            ? $this->settings['sendcloud_mode']
            : 'test';
        $this->settings['sendcloud_request_label'] = filter_var($this->settings['sendcloud_request_label'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->settings['shop_pickup_enabled'] = filter_var($this->settings['shop_pickup_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->settings['customer_auth_email_otp_enabled'] = filter_var($this->settings['customer_auth_email_otp_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['customer_auth_email_password_enabled'] = filter_var($this->settings['customer_auth_email_password_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->settings['customer_auth_guest_checkout_enabled'] = filter_var($this->settings['customer_auth_guest_checkout_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['store_default_locale'] = in_array($this->settings['store_default_locale'] ?? 'en', ['en', 'bn'], true) ? $this->settings['store_default_locale'] : 'en';
        $this->settings['store_language_en_enabled'] = filter_var($this->settings['store_language_en_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->settings['store_language_bn_enabled'] = filter_var($this->settings['store_language_bn_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
        if (! $this->settings['store_language_en_enabled'] && ! $this->settings['store_language_bn_enabled']) {
            $this->settings['store_language_en_enabled'] = true;
        }
        if (
            ($this->settings['store_default_locale'] === 'en' && ! $this->settings['store_language_en_enabled']) ||
            ($this->settings['store_default_locale'] === 'bn' && ! $this->settings['store_language_bn_enabled'])
        ) {
            $this->settings['store_default_locale'] = $this->settings['store_language_en_enabled'] ? 'en' : 'bn';
        }
        $this->settings['admin_notify_email_enabled'] = filter_var($this->settings['admin_notify_email_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['admin_notify_telegram_enabled'] = filter_var($this->settings['admin_notify_telegram_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['live_chat_enabled'] = filter_var($this->settings['live_chat_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings['admin_telegram_webhook_set'] = filter_var($this->settings['admin_telegram_webhook_set'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $this->settings['currency'] && $this->currencies->isNotEmpty()) {
            $this->settings['currency'] = $this->currencies->first()->code;
        }

        $this->backupDisk = env('BACKUP_DISK', 'local');
        $this->backupPath = env('BACKUP_PATH');
        if (empty($this->backupPath)) {
            $appName = str_replace([' ', '-', '.'], '_', config('app.name', 'App'));
            $this->backupPath = $appName . '_database_backup';
        }
        $this->backupPath = rtrim($this->backupPath, '/') . '/';
        
        $this->backupBucket = env('BACKUP_BUCKET') ?: env('AWS_BUCKET');
    }

    public function addCountry()
    {
        $this->newCountry['code'] = strtoupper(trim((string) $this->newCountry['code']));
        $this->newCountry['name'] = trim((string) $this->newCountry['name']);

        $validated = $this->validate([
            'newCountry.code' => 'required|string|size:2|alpha|unique:countries,code',
            'newCountry.name' => 'required|string|max:120',
            'newCountry.active' => 'boolean',
        ]);

        Country::query()->create([
            'code' => $validated['newCountry']['code'],
            'name' => $validated['newCountry']['name'],
            'active' => (bool) ($validated['newCountry']['active'] ?? true),
        ]);

        $this->countries = Country::query()->orderBy('name')->get();

        $this->newCountry = [
            'code' => '',
            'name' => '',
            'active' => true,
        ];

        session()->flash('message', 'Country added successfully.');
    }

    public function startCountryEdit(string $code): void
    {
        $country = Country::query()->where('code', strtoupper($code))->firstOrFail();

        $this->editingCountryCode = $country->code;
        $this->editingCountry = [
            'name' => $country->name,
            'active' => (bool) $country->active,
        ];
    }

    public function updateCountry(): void
    {
        if (! $this->editingCountryCode) {
            return;
        }

        $validated = $this->validate([
            'editingCountry.name' => 'required|string|max:120',
            'editingCountry.active' => 'boolean',
        ]);

        Country::query()
            ->where('code', $this->editingCountryCode)
            ->update([
                'name' => $validated['editingCountry']['name'],
                'active' => (bool) ($validated['editingCountry']['active'] ?? true),
            ]);

        $this->countries = Country::query()->orderBy('name')->get();
        $this->cancelCountryEdit();

        session()->flash('message', 'Country updated successfully.');
    }

    public function cancelCountryEdit(): void
    {
        $this->editingCountryCode = null;
        $this->editingCountry = [
            'name' => '',
            'active' => true,
        ];
    }

    public function removeCountry(string $code)
    {
        Country::query()->where('code', strtoupper($code))->delete();
        $this->countries = Country::query()->orderBy('name')->get();

        if ($this->editingCountryCode === strtoupper($code)) {
            $this->cancelCountryEdit();
        }
    }

    public function addCurrency()
    {
        $this->newCurrency['code'] = strtoupper(trim((string) $this->newCurrency['code']));

        $validated = $this->validate([
            'newCurrency.code' => 'required|string|size:3|alpha|unique:currencies,code',
            'newCurrency.name' => 'required|string|max:255',
            'newCurrency.symbol' => 'required|string|max:10',
            'newCurrency.exchange_rate' => 'required|numeric|min:0.0001',
            'newCurrency.active' => 'boolean',
        ]);

        Currency::query()->create([
            'code' => strtoupper($validated['newCurrency']['code']),
            'name' => $validated['newCurrency']['name'],
            'symbol' => $validated['newCurrency']['symbol'],
            'exchange_rate' => $validated['newCurrency']['exchange_rate'],
            'active' => (bool) $validated['newCurrency']['active'],
            'is_default' => false,
        ]);

        $this->currencies = Currency::query()->orderBy('code')->get();
        $this->settings['currency'] = strtoupper($validated['newCurrency']['code']);

        $this->newCurrency = [
            'code' => '',
            'name' => '',
            'symbol' => '',
            'exchange_rate' => 1,
            'active' => true,
        ];

        session()->flash('message', 'Currency added successfully.');
    }

    public function save()
    {
        $this->saveAll();
    }

    public function saveGeneral()
    {
        if (! $this->settings['store_language_en_enabled'] && ! $this->settings['store_language_bn_enabled']) {
            $this->addError('settings.store_language_en_enabled', 'Enable at least one storefront language.');
            $this->savedSection = 'general';
            return;
        }

        if (
            ($this->settings['store_default_locale'] === 'en' && ! $this->settings['store_language_en_enabled']) ||
            ($this->settings['store_default_locale'] === 'bn' && ! $this->settings['store_language_bn_enabled'])
        ) {
            $this->settings['store_default_locale'] = $this->settings['store_language_en_enabled'] ? 'en' : 'bn';
        }

        $this->saveSettings([
            'shop_name',
            'site_title',
            'store_default_locale',
            'store_language_en_enabled',
            'store_language_bn_enabled',
            'branding_color',
            'secondary_color',
            'accent_color',
            'shop_logo',
        ], [
            'logo' => $this->rules['logo'],
            'settings.shop_name' => $this->rules['settings.shop_name'],
            'settings.site_title' => $this->rules['settings.site_title'],
            'settings.store_default_locale' => $this->rules['settings.store_default_locale'],
            'settings.store_language_en_enabled' => $this->rules['settings.store_language_en_enabled'],
            'settings.store_language_bn_enabled' => $this->rules['settings.store_language_bn_enabled'],
            'settings.branding_color' => $this->rules['settings.branding_color'],
            'settings.secondary_color' => $this->rules['settings.secondary_color'],
            'settings.accent_color' => $this->rules['settings.accent_color'],
        ], false, 'general');
    }

    public function saveSeo()
    {
        $this->saveSettings([
            'social_title',
            'social_description',
            'meta_description',
            'meta_keywords',
        ], [
            'settings.social_title' => 'nullable|string|max:120',
            'settings.social_description' => 'nullable|string|max:300',
            'socialImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'settings.meta_description' => $this->rules['settings.meta_description'],
            'settings.meta_keywords' => $this->rules['settings.meta_keywords'],
        ], false, 'seo');
    }

    public function saveAuth()
    {
        $this->saveSettings([
            'customer_auth_email_otp_enabled',
            'customer_auth_email_password_enabled',
            'customer_auth_guest_checkout_enabled',
        ], [
            'settings.customer_auth_email_otp_enabled' => $this->rules['settings.customer_auth_email_otp_enabled'],
            'settings.customer_auth_email_password_enabled' => $this->rules['settings.customer_auth_email_password_enabled'],
            'settings.customer_auth_guest_checkout_enabled' => $this->rules['settings.customer_auth_guest_checkout_enabled'],
        ], true, 'auth');
    }

    public function savePayments()
    {
        $this->saveSettings([
            'cod_label',
            'cod_enabled',
            'cod_max_items',
            'sslcommerz_store_id',
            'sslcommerz_api_key',
            'sslcommerz_label',
            'sslcommerz_sandbox',
            'portpos_app_key',
            'portpos_secret_key',
            'portpos_label',
            'portpos_sandbox',
            'stripe_api_key',
            'stripe_label',
            'paypal_api_key',
            'paypal_label',
            'bkash_base_url',
            'bkash_app_key',
            'bkash_app_secret',
            'bkash_username',
            'bkash_password',
        ], [
            'settings.cod_label' => $this->rules['settings.cod_label'],
            'settings.cod_enabled' => $this->rules['settings.cod_enabled'],
            'settings.cod_max_items' => $this->rules['settings.cod_max_items'],
            'settings.sslcommerz_store_id' => $this->rules['settings.sslcommerz_store_id'],
            'settings.sslcommerz_api_key' => $this->rules['settings.sslcommerz_api_key'],
            'settings.sslcommerz_label' => $this->rules['settings.sslcommerz_label'],
            'settings.sslcommerz_sandbox' => $this->rules['settings.sslcommerz_sandbox'],
            'settings.portpos_app_key' => $this->rules['settings.portpos_app_key'],
            'settings.portpos_secret_key' => $this->rules['settings.portpos_secret_key'],
            'settings.portpos_label' => $this->rules['settings.portpos_label'],
            'settings.portpos_sandbox' => $this->rules['settings.portpos_sandbox'],
            'settings.stripe_api_key' => $this->rules['settings.stripe_api_key'],
            'settings.stripe_label' => $this->rules['settings.stripe_label'],
            'settings.paypal_api_key' => $this->rules['settings.paypal_api_key'],
            'settings.paypal_label' => $this->rules['settings.paypal_label'],
            'settings.bkash_base_url' => $this->rules['settings.bkash_base_url'],
            'settings.bkash_app_key' => $this->rules['settings.bkash_app_key'],
            'settings.bkash_app_secret' => $this->rules['settings.bkash_app_secret'],
            'settings.bkash_username' => $this->rules['settings.bkash_username'],
            'settings.bkash_password' => $this->rules['settings.bkash_password'],
        ], false, 'payments');
    }

    public function saveCodGateway()
    {
        $this->saveSettings([
            'cod_label',
            'cod_enabled',
            'cod_max_items',
        ], [
            'settings.cod_label' => $this->rules['settings.cod_label'],
            'settings.cod_enabled' => $this->rules['settings.cod_enabled'],
            'settings.cod_max_items' => $this->rules['settings.cod_max_items'],
        ], false, 'cod');
    }

    public function saveSslCommerzGateway()
    {
        $this->saveSettings([
            'sslcommerz_store_id',
            'sslcommerz_api_key',
            'sslcommerz_label',
            'sslcommerz_sandbox',
        ], [
            'settings.sslcommerz_store_id' => $this->rules['settings.sslcommerz_store_id'],
            'settings.sslcommerz_api_key' => $this->rules['settings.sslcommerz_api_key'],
            'settings.sslcommerz_label' => $this->rules['settings.sslcommerz_label'],
            'settings.sslcommerz_sandbox' => $this->rules['settings.sslcommerz_sandbox'],
        ], false, 'sslcommerz');
    }

    public function savePortPosGateway()
    {
        $this->saveSettings([
            'portpos_app_key',
            'portpos_secret_key',
            'portpos_label',
            'portpos_sandbox',
        ], [
            'settings.portpos_app_key' => $this->rules['settings.portpos_app_key'],
            'settings.portpos_secret_key' => $this->rules['settings.portpos_secret_key'],
            'settings.portpos_label' => $this->rules['settings.portpos_label'],
            'settings.portpos_sandbox' => $this->rules['settings.portpos_sandbox'],
        ], false, 'portpos');
    }

    public function saveStripeGateway()
    {
        $this->saveSettings([
            'stripe_mode',
            'stripe_test_api_key',
            'stripe_test_webhook_secret',
            'stripe_api_key',
            'stripe_webhook_secret',
            'stripe_label',
        ], [
            'settings.stripe_mode' => $this->rules['settings.stripe_mode'],
            'settings.stripe_test_api_key' => $this->rules['settings.stripe_test_api_key'],
            'settings.stripe_test_webhook_secret' => $this->rules['settings.stripe_test_webhook_secret'],
            'settings.stripe_api_key' => $this->rules['settings.stripe_api_key'],
            'settings.stripe_webhook_secret' => $this->rules['settings.stripe_webhook_secret'],
            'settings.stripe_label' => $this->rules['settings.stripe_label'],
        ], false, 'stripe');
    }

    public function testStripeConnection(): void
    {
        $isTest = ($this->settings['stripe_mode'] ?? 'test') === 'test';
        $key = trim((string) ($isTest ? ($this->settings['stripe_test_api_key'] ?? '') : ($this->settings['stripe_api_key'] ?? '')));

        if ($key === '') {
            $this->setSectionAlert('stripe', 'error', 'Please enter your Stripe ' . ($isTest ? 'Test (Sandbox)' : 'Live') . ' Secret Key first.');
            return;
        }

        try {
            $response = Http::withBasicAuth($key, '')
                ->timeout(15)
                ->get('https://api.stripe.com/v1/balance');

            if ($response->successful()) {
                $modeLabel = $isTest ? 'Test (Sandbox)' : 'Production (Live)';
                $this->setSectionAlert('stripe', 'success', "Connected to Stripe {$modeLabel} successfully.");
            } else {
                $msg = $response->json('error.message') ?? $response->body();
                $this->setSectionAlert('stripe', 'error', 'Stripe API error (' . $response->status() . '): ' . $msg);
            }
        } catch (\Throwable $e) {
            $this->setSectionAlert('stripe', 'error', 'Connection failed: ' . $e->getMessage());
        }
    }

    public function savePaypalGateway()
    {
        $this->saveSettings([
            'paypal_api_key',
            'paypal_label',
        ], [
            'settings.paypal_api_key' => $this->rules['settings.paypal_api_key'],
            'settings.paypal_label' => $this->rules['settings.paypal_label'],
        ], false, 'paypal');
    }

    public function saveBkashGateway()
    {
        $this->saveSettings([
            'bkash_base_url',
            'bkash_app_key',
            'bkash_app_secret',
            'bkash_username',
            'bkash_password',
        ], [
            'settings.bkash_base_url' => $this->rules['settings.bkash_base_url'],
            'settings.bkash_app_key' => $this->rules['settings.bkash_app_key'],
            'settings.bkash_app_secret' => $this->rules['settings.bkash_app_secret'],
            'settings.bkash_username' => $this->rules['settings.bkash_username'],
            'settings.bkash_password' => $this->rules['settings.bkash_password'],
        ], false, 'bkash');
    }

    public function generateSendcloudWebhookSecret(): void
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $special = '!@#$%^&*-_';
        $all = $upper . $lower . $digits . $special;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $special[random_int(0, strlen($special) - 1)],
        ];

        for ($i = 0; $i < 24; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($chars);
        $secret = implode('', $chars);

        $this->settings['sendcloud_webhook_secret'] = $secret;
        Setting::updateOrCreate(['key' => 'sendcloud_webhook_secret'], ['value' => $secret]);
        $this->savedSection = 'sendcloud';
        $this->setSectionAlert('sendcloud', 'success', 'Generated and saved a new Sendcloud Webhook Signature Key.');
    }

    public function saveSendcloudGateway()
    {
        $this->saveSettings([
            'sendcloud_enabled',
            'sendcloud_mode',
            'sendcloud_test_public_key',
            'sendcloud_test_secret_key',
            'sendcloud_public_key',
            'sendcloud_secret_key',
            'sendcloud_webhook_secret',
            'sendcloud_default_shipping_method_id',
            'sendcloud_request_label',
            'sendcloud_default_weight',
        ], [
            'settings.sendcloud_enabled' => $this->rules['settings.sendcloud_enabled'],
            'settings.sendcloud_mode' => $this->rules['settings.sendcloud_mode'],
            'settings.sendcloud_test_public_key' => $this->rules['settings.sendcloud_test_public_key'],
            'settings.sendcloud_test_secret_key' => $this->rules['settings.sendcloud_test_secret_key'],
            'settings.sendcloud_public_key' => $this->rules['settings.sendcloud_public_key'],
            'settings.sendcloud_secret_key' => $this->rules['settings.sendcloud_secret_key'],
            'settings.sendcloud_webhook_secret' => $this->rules['settings.sendcloud_webhook_secret'],
            'settings.sendcloud_default_shipping_method_id' => $this->rules['settings.sendcloud_default_shipping_method_id'],
            'settings.sendcloud_request_label' => $this->rules['settings.sendcloud_request_label'],
            'settings.sendcloud_default_weight' => $this->rules['settings.sendcloud_default_weight'],
        ], false, 'sendcloud');
    }

    public function saveShopPickupSettings()
    {
        $this->saveSettings([
            'shop_pickup_enabled',
            'shop_pickup_hold_hours',
            'shop_pickup_address',
            'shop_pickup_hours',
            'shop_pickup_latitude',
            'shop_pickup_longitude',
        ], [
            'settings.shop_pickup_enabled' => $this->rules['settings.shop_pickup_enabled'],
            'settings.shop_pickup_hold_hours' => $this->rules['settings.shop_pickup_hold_hours'],
            'settings.shop_pickup_address' => $this->rules['settings.shop_pickup_address'],
            'settings.shop_pickup_hours' => $this->rules['settings.shop_pickup_hours'],
            'settings.shop_pickup_latitude' => $this->rules['settings.shop_pickup_latitude'],
            'settings.shop_pickup_longitude' => $this->rules['settings.shop_pickup_longitude'],
        ], false, 'shop_pickup');
    }

    protected function activeSendcloudKeys(): array
    {
        $isTest = ($this->settings['sendcloud_mode'] ?? 'test') === 'test';

        return [
            $isTest ? ($this->settings['sendcloud_test_public_key'] ?? '') : ($this->settings['sendcloud_public_key'] ?? ''),
            $isTest ? ($this->settings['sendcloud_test_secret_key'] ?? '') : ($this->settings['sendcloud_secret_key'] ?? ''),
        ];
    }

    public function testSendcloudConnection(SendcloudService $sendcloud)
    {
        [$pub, $sec] = $this->activeSendcloudKeys();
        $result = $sendcloud->testConnection($pub, $sec);

        $this->setSectionAlert(
            'sendcloud',
            $result['ok'] ? 'success' : 'error',
            $result['message']
        );
    }

    public function syncSendcloudShippingMethods(SendcloudService $sendcloud)
    {
        try {
            [$pub, $sec] = $this->activeSendcloudKeys();
            $result = $sendcloud->syncShippingMethodsDetailed($pub, $sec);
            $carrierSummary = ! empty($result['carriers']) ? ' (' . implode(', ', $result['carriers']) . ')' : '';
            $cleanupParts = [];
            if ($result['removed'] > 0) {
                $cleanupParts[] = "removed {$result['removed']} inactive";
            }
            if ($result['deactivated'] > 0) {
                $cleanupParts[] = "deactivated {$result['deactivated']} discontinued";
            }
            $cleanupSuffix = ! empty($cleanupParts) ? ' — ' . implode(', ', $cleanupParts) : '';

            $this->setSectionAlert(
                'sendcloud',
                'success',
                "Synced {$result['synced']} active Sendcloud shipping method(s){$carrierSummary}{$cleanupSuffix}."
            );
        } catch (\Throwable $e) {
            $this->setSectionAlert('sendcloud', 'error', $e->getMessage());
        }
    }

    public function saveOperations()
    {
        $this->saveSettings([
            'currency',
            'tax_rate',
        ], [
            'settings.currency' => $this->rules['settings.currency'],
            'settings.tax_rate' => $this->rules['settings.tax_rate'],
        ], false, 'operations');
    }

    public function saveSocial()
    {
        $this->saveSettings([
            'email',
            'phone',
            'social_facebook',
            'social_twitter',
            'social_instagram',
            'social_linkedin',
        ], [
            'settings.email' => $this->rules['settings.email'],
            'settings.phone' => $this->rules['settings.phone'],
            'settings.social_facebook' => $this->rules['settings.social_facebook'],
            'settings.social_twitter' => $this->rules['settings.social_twitter'],
            'settings.social_instagram' => $this->rules['settings.social_instagram'],
            'settings.social_linkedin' => $this->rules['settings.social_linkedin'],
        ], false, 'social');
    }

    public function saveEmailSettings()
    {
        if (($this->settings['mail_provider'] ?? null) === 'resend' && trim((string) config('services.resend.key')) === '') {
            $this->addError('settings.mail_provider', 'Set RESEND_API_KEY on the server before enabling Resend.');

            return;
        }

        $this->saveSettings([
            'mail_provider',
            'mail_host',
            'mail_port',
            'mail_username',
            'mail_password',
            'mail_encryption',
            'mail_from_address',
            'mail_from_name',
            'queue_connection',
        ], [
            'settings.mail_provider' => 'required|in:smtp,resend',
            'settings.mail_host' => $this->rules['settings.mail_host'],
            'settings.mail_port' => $this->rules['settings.mail_port'],
            'settings.mail_username' => $this->rules['settings.mail_username'],
            'settings.mail_password' => $this->rules['settings.mail_password'],
            'settings.mail_encryption' => $this->rules['settings.mail_encryption'],
            'settings.mail_from_address' => $this->rules['settings.mail_from_address'].'|required_if:settings.mail_provider,resend',
            'settings.mail_from_name' => $this->rules['settings.mail_from_name'],
            'settings.queue_connection' => $this->rules['settings.queue_connection'],
        ], false, 'email');
    }

    public function saveAdminNotifications()
    {
        $this->resetErrorBag();
        $this->telegramFetchMessage = '';
        if (! empty($this->settings['live_chat_enabled'])) {
            $botToken = trim((string) ($this->settings['admin_telegram_bot_token'] ?? ''));
            $chatId = trim((string) ($this->settings['admin_telegram_chat_id'] ?? ''));
            if ($botToken === '' || $chatId === '') {
                $this->addError('settings.live_chat_enabled', 'Set Telegram Bot Token and Chat ID before enabling Live Chat.');
                $this->savedSection = 'notifications';
                return;
            }

            $pusherId = trim((string) ($this->settings['pusher_app_id'] ?? ''));
            $pusherKey = trim((string) ($this->settings['pusher_app_key'] ?? ''));
            $pusherSecret = trim((string) ($this->settings['pusher_app_secret'] ?? ''));
            if ($pusherId === '' || $pusherKey === '' || $pusherSecret === '') {
                $this->addError('settings.pusher_app_key', 'Set Pusher credentials before enabling Live Chat.');
                $this->savedSection = 'notifications';
                return;
            }
        }

        $this->saveSettings([
            'admin_notify_email_enabled',
            'admin_notify_email_address',
            'admin_notify_telegram_enabled',
            'admin_telegram_bot_token',
            'admin_telegram_chat_id',
            'live_chat_enabled',
        ], [
            'settings.admin_notify_email_enabled' => $this->rules['settings.admin_notify_email_enabled'],
            'settings.admin_notify_email_address' => $this->rules['settings.admin_notify_email_address'],
            'settings.admin_notify_telegram_enabled' => $this->rules['settings.admin_notify_telegram_enabled'],
            'settings.admin_telegram_bot_token' => $this->rules['settings.admin_telegram_bot_token'],
            'settings.admin_telegram_chat_id' => $this->rules['settings.admin_telegram_chat_id'],
            'settings.live_chat_enabled' => $this->rules['settings.live_chat_enabled'],
        ], false, 'notifications');
    }

    public function saveRealtimeSettings()
    {
        $this->saveSettings([
            'pusher_app_id',
            'pusher_app_key',
            'pusher_app_secret',
            'pusher_app_cluster',
        ], [
            'settings.pusher_app_id' => $this->rules['settings.pusher_app_id'],
            'settings.pusher_app_key' => $this->rules['settings.pusher_app_key'],
            'settings.pusher_app_secret' => $this->rules['settings.pusher_app_secret'],
            'settings.pusher_app_cluster' => $this->rules['settings.pusher_app_cluster'],
        ], false, 'realtime');
    }

    public function fetchTelegramChatIds(): void
    {
        $this->telegramFetchMessage = '';
        $this->resetErrorBag('settings.admin_telegram_chat_id');
        $token = $this->settings['admin_telegram_bot_token'] ?? '';
        if (! $token) {
            $this->telegramFetchMessage = 'Enter a bot token first.';
            return;
        }

        if (! empty($this->settings['admin_telegram_webhook_set'])) {
            $this->telegramFetchMessage = 'Webhook is active. Clear webhook before fetching chat IDs.';
            return;
        }

        try {
            $response = Http::get("https://api.telegram.org/bot{$token}/getUpdates", [
                'limit' => 50,
            ]);

            if (! $response->ok()) {
                $this->telegramFetchMessage = 'Unable to fetch updates. Check the token.';
                return;
            }

            $data = $response->json();
            $updates = $data['result'] ?? [];
            $seen = [];
            $options = [];

            foreach ($updates as $update) {
                $chat = $update['message']['chat'] ?? null;
                if (! $chat || ! isset($chat['id'])) {
                    continue;
                }

                $chatId = (string) $chat['id'];
                if (isset($seen[$chatId])) {
                    continue;
                }

                $label = $chat['title'] ?? $chat['username'] ?? $chat['first_name'] ?? 'Chat';
                $options[] = [
                    'id' => $chatId,
                    'label' => $label,
                ];
                $seen[$chatId] = true;
            }

            $this->telegramChatOptions = $options;
            $this->telegramFetchMessage = $options ? 'Select a Chat ID below.' : 'No chats found. Send a message to the bot or in the group, then try again.';
        } catch (\Throwable $e) {
            $this->telegramFetchMessage = 'Error fetching chats. Try again.';
        }
    }

    public function setTelegramWebhook(): void
    {
        $this->telegramWebhookMessage = '';
        $this->telegramWebhookSet = false;
        $token = $this->settings['admin_telegram_bot_token'] ?? '';
        if (! $token) {
            $this->telegramWebhookMessage = 'Enter a bot token first.';
            return;
        }

        $appUrl = rtrim(config('app.url'), '/');
        if (! str_starts_with($appUrl, 'https://')) {
            $this->telegramWebhookMessage = 'APP_URL must be HTTPS and publicly accessible.';
            return;
        }

        try {
            $secret = config('services.telegram.webhook_secret');
            $payload = ['url' => $appUrl.'/telegram/webhook'];
            if ($secret) {
                $payload['secret_token'] = $secret;
            }
            $response = Http::asForm()->post("https://api.telegram.org/bot{$token}/setWebhook", $payload);
            if (! $response->ok()) {
                $this->telegramWebhookMessage = 'Failed to set webhook. Check token and URL.';
                return;
            }
            $data = $response->json();
            $this->telegramWebhookSet = ! empty($data['ok']);
            $this->telegramWebhookMessage = $this->telegramWebhookSet ? 'Webhook set successfully.' : 'Failed to set webhook.';
            if ($this->telegramWebhookSet) {
                Setting::updateOrCreate(['key' => 'admin_telegram_webhook_set'], ['value' => '1']);
                $this->settings['admin_telegram_webhook_set'] = true;
            }
        } catch (\Throwable $e) {
            $this->telegramWebhookMessage = 'Error setting webhook. Try again.';
        }
    }

    public function clearTelegramWebhook(): void
    {
        $this->telegramWebhookMessage = '';
        $this->telegramWebhookSet = false;
        $token = $this->settings['admin_telegram_bot_token'] ?? '';
        if (! $token) {
            $this->telegramWebhookMessage = 'Enter a bot token first.';
            return;
        }

        try {
            $response = Http::asForm()->post("https://api.telegram.org/bot{$token}/deleteWebhook");
            if (! $response->ok()) {
                $this->telegramWebhookMessage = 'Failed to clear webhook.';
                return;
            }
            Setting::updateOrCreate(['key' => 'admin_telegram_webhook_set'], ['value' => '0']);
            $this->settings['admin_telegram_webhook_set'] = false;
            $this->telegramWebhookMessage = 'Webhook cleared. You can fetch chat IDs now.';
        } catch (\Throwable $e) {
            $this->telegramWebhookMessage = 'Error clearing webhook. Try again.';
        }
    }

    public function sendQueueTest(): void
    {
        $this->queueTestMessage = '';
        TestQueueJob::dispatch();
        $this->queueTestMessage = 'Test job queued. Wait 1–2 minutes and refresh to see updated status.';
    }

    public function saveAll()
    {
        $this->saveSettings(array_keys($this->settings), $this->rules, true, 'all');
    }

    public function addOfflinePaymentMethod(): void
    {
        $this->offlinePaymentMethods[] = [
            'name' => '',
            'instructions' => '',
            'active' => true,
        ];
    }

    public function removeOfflinePaymentMethod(int $index): void
    {
        unset($this->offlinePaymentMethods[$index]);
        $this->offlinePaymentMethods = array_values($this->offlinePaymentMethods);
    }

    public function testS3Connection(): void
    {
        $this->s3TestStatus = 'Testing connection...';

        try {
            $disk = Storage::disk('s3');
            
            // Try to write a small test file
            $filename = 'test-connection-' . time() . '.txt';
            $disk->put($filename, 'Connection test successful.');
            
            // Try to read it back
            if ($disk->exists($filename)) {
                $disk->delete($filename);
                $this->s3TestStatus = 'Success! Successfully connected to R2/S3 bucket.';
            } else {
                $this->s3TestStatus = 'Failed: Could not verify written file.';
            }
        } catch (\Exception $e) {
            $this->s3TestStatus = 'Error: ' . $e->getMessage();
        }

        $this->savedSection = 'system';
    }

    public function backupDatabase(): void
    {
        $this->isBackingUp = true;
        $this->backupMessage = 'Starting backup...';

        try {
            $exitCode = \Illuminate\Support\Facades\Artisan::call('app:backup-db');
            $output = \Illuminate\Support\Facades\Artisan::output();
            
            if ($exitCode === 0) {
                $this->backupMessage = 'Backup completed successfully! ' . (str_contains($output, 'Uploading backup to disk: s3') ? '(Uploaded to R2/S3)' : '(Saved locally)');
            } else {
                $this->backupMessage = 'Backup failed: ' . $output;
            }
        } catch (\Exception $e) {
            $this->backupMessage = 'Backup failed: ' . $e->getMessage();
        }

        $this->isBackingUp = false;
        $this->savedSection = 'system';
    }

    public function sendTestEmail(): void
    {
        $this->validate([
            'testEmailRecipient' => 'required|email',
        ]);

        $this->testEmailStatus = 'Sending...';

        try {
            \App\Jobs\SendRawEmail::dispatchSync(
                $this->testEmailRecipient,
                'Test Email from ' . ($this->settings['shop_name'] ?: config('app.name')),
                'Hello! This is a test email to verify your saved email settings are working correctly.'
            );
            $this->testEmailStatus = 'The saved mail provider accepted the test email.';
        } catch (\Exception $e) {
            $this->testEmailStatus = 'Failed to send test email: ' . $e->getMessage();
        }

        $this->savedSection = 'email';
    }

    public function saveOfflinePaymentMethods(): void
    {
        $clean = [];
        foreach ($this->offlinePaymentMethods as $method) {
            $name = trim((string) ($method['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $clean[] = [
                'name' => $name,
                'instructions' => trim((string) ($method['instructions'] ?? '')),
                'active' => ! empty($method['active']),
            ];
        }

        Setting::updateOrCreate(
            ['key' => 'offline_payment_methods'],
            ['value' => json_encode($clean)]
        );

        $this->offlinePaymentMethods = $clean;
        $this->savedSection = 'offline_payments';
        session()->flash('message', 'Offline payment methods updated.');
    }

    protected function setSectionAlert(string $section, string $type, string $message): void
    {
        $this->sectionAlert = [
            'section' => $section,
            'type' => $type,
            'message' => $message,
        ];
    }

    protected function saveSettings(array $keys, array $rules, bool $checkAuth = false, string $sectionKey = ''): void
    {
        $this->validate($rules);

        if ($checkAuth) {
            if (
                ! $this->settings['customer_auth_email_otp_enabled']
                && ! $this->settings['customer_auth_email_password_enabled']
                && ! $this->settings['customer_auth_guest_checkout_enabled']
            ) {
                $this->addError('settings.customer_auth_email_password_enabled', 'Enable at least one customer auth/checkout method.');
                return;
            }
        }

        if (in_array('shop_logo', $keys, true) && $this->logo) {
            $disk = 'media';
            if ($oldLogo = Setting::where('key', 'shop_logo')->value('value')) {
                Storage::disk($disk)->delete($oldLogo);
            }
            $this->settings['shop_logo'] = $this->logo->store('logos', $disk);
            $this->logo = null;
        }

        if ($sectionKey === 'seo' && $this->socialImage) {
            $path = $this->socialImage->store('social', 'media');
            if (! $path || ! Storage::disk('media')->exists($path)) {
                $this->addError('socialImage', 'The share image could not be saved.');

                return;
            }

            $previous = Setting::where('key', 'social_image')->value('value');
            Setting::updateOrCreate(['key' => 'social_image'], ['value' => $path]);
            $this->settings['social_image'] = $path;
            $this->socialImage = null;

            if ($previous && str_starts_with($previous, 'social/')) {
                Storage::disk('media')->delete($previous);
            }
        }

        // Country list is now sourced from the countries table only.
        Setting::where('key', 'supported_countries')->delete();

        foreach ($keys as $key) {
            $value = $this->settings[$key] ?? null;

            if ($key === 'currency') {
                Currency::query()->update(['is_default' => false]);
                Currency::where('code', $value)->update(['is_default' => true]);
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $this->savedSection = $sectionKey;
        $this->setSectionAlert($sectionKey, 'success', 'Settings saved successfully.');
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}

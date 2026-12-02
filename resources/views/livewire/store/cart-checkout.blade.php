<div class="bg-gray-50 min-h-screen pt-4 pb-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        @if (session('error') || session('warning') || session('success'))
            <div class="mb-4 space-y-2">
                @if (session('error'))
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                        {{ session('error') }}
                    </div>
                @endif
                @if (session('warning'))
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800">
                        {{ session('warning') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-xs font-medium text-green-700">
                        {{ session('success') }}
                    </div>
                @endif
            </div>
        @endif
        @error('cart')
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700">
                {{ $message }}
            </div>
        @enderror

        @if(count($cart) > 0)
            <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ __('store.shopping_cart_checkout') }}</h1>
            <div class="lg:grid lg:grid-cols-12 lg:gap-8 lg:items-start">

                <div class="lg:col-span-8 space-y-6">

                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                        <div class="bg-gray-50 px-5 py-4 border-b border-gray-200 flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                </svg>
                                <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">
                                    {{ __('store.items_in_cart') }}</h2>
                            </div>
                            <span
                                class="text-xs font-bold bg-white px-2 py-1 rounded-full border border-gray-200 text-gray-600 shadow-sm">{{ __('store.items_count', ['count' => count($cart)]) }}</span>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            @foreach($cart as $key => $item)
                                <li class="p-5 flex items-center gap-x-6 group hover:bg-gray-50/50 transition-colors">
                                    <div
                                        class="relative flex-shrink-0 w-20 h-20 border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm group-hover:shadow-md transition-shadow mr-4">
                                        @php
                                            $img = !empty($item['thumbnail'])
                                                ? (Str::startsWith($item['thumbnail'], ['http']) ? $item['thumbnail'] : Storage::url($item['thumbnail']))
                                                : 'https://placehold.co/100';
                                        @endphp
                                        <img src="{{ $img }}"
                                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <div class="max-w-[70%]">
                                                <h3
                                                    class="text-sm font-bold text-gray-900 line-clamp-2 hover:text-primary transition-colors cursor-pointer">
                                                    {{ $item['name'] }}</h3>
                                                @if(!empty($item['attributes']))
                                                    <div class="text-[10px] text-gray-500 mt-1.5 flex flex-wrap gap-1.5">
                                                        @foreach($item['attributes'] as $k => $v)
                                                            <span
                                                                class="bg-gray-100 px-2 py-0.5 rounded-md font-medium border border-gray-200/50">{{ $k }}:
                                                                {{ $v }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="text-right">
                                                <p class="text-sm font-black text-gray-900">
                                                    {{ $currencySymbol }}{{ number_format($item['price'], 2) }}
                                                </p>
                                                <p class="text-[10px] text-gray-400 mt-0.5">{{ __('store.per_unit') }}</p>
                                            </div>
                                        </div>
                                        <div class="flex justify-between items-center mt-3">
                                            <div
                                                class="flex items-center bg-gray-100/80 rounded-lg p-0.5 border border-gray-200 shadow-inner">
                                                <button wire:click="decrement('{{ $key }}')"
                                                    class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-primary hover:bg-white rounded-md transition-all text-sm font-bold shadow-sm">-</button>
                                                <input type="text" value="{{ $item['quantity'] }}" readonly
                                                    class="w-9 text-center border-none bg-transparent p-0 text-gray-900 font-black text-xs focus:ring-0">
                                                <button wire:click="increment('{{ $key }}')"
                                                    class="w-7 h-7 flex items-center justify-center text-gray-500 hover:text-primary hover:bg-white rounded-md transition-all text-sm font-bold shadow-sm">+</button>
                                            </div>
                                            <button wire:click="removeItem('{{ $key }}')"
                                                class="flex items-center gap-1.5 text-[11px] font-bold text-red-400 hover:text-red-600 transition-colors uppercase tracking-tight">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m5 0H6">
                                                    </path>
                                                </svg>
                                                {{ __('store.remove') }}
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5">
                        <div class="flex items-center justify-between mb-3 border-b border-gray-100 pb-2">
                            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">
                                {{ __('store.customer_details') }}</h2>
                            @if(auth()->check())
                                <span
                                    class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full font-bold flex items-center">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    {{ __('store.logged_in') }}
                                </span>
                            @endif
                        </div>

                        @if(!auth()->check())
                        <div class="mb-4 space-y-4">
                            @if(!auth()->check() && $authSettings['guest_checkout_enabled'])
                                <div class="rounded-lg border border-primary/20 bg-primary/10 p-4">
                                    <p class="text-sm font-semibold text-primary">{{ __('store.guest_checkout_intro') }}</p>
                                    <p class="text-xs text-primary mt-1">{{ __('store.guest_checkout_no_login_required') }}</p>
                                    @if($authSettings['email_password_enabled'] || $authSettings['email_otp_enabled'])
                                        <p class="text-xs text-primary mt-2">{{ __('store.guest_checkout_faster_checkout') }}</p>
                                        <button wire:click="toggleAuthSection" type="button"
                                            class="mt-3 inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-primary border border-primary/20 hover:bg-primary/10">
                                            {{ $showAuthSection ? __('store.hide_login_register') : __('store.show_login_register') }}
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if(
                                    !auth()->check()
                                    && ($authSettings['email_password_enabled'] || $authSettings['email_otp_enabled'])
                                    && (!$authSettings['guest_checkout_enabled'] || $showAuthSection)
                                )
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800">
                                                {{ $authSettings['guest_checkout_enabled'] ? __('store.optional_account_access') : __('store.login_required') }}
                                            </p>
                                            @if(!$authSettings['guest_checkout_enabled'])
                                                <p class="text-xs text-gray-500">{{ __('store.login_or_register_to_place_order') }}</p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-3">
                                            @if($authSettings['email_password_enabled'])
                                                <div class="inline-flex items-center gap-1 rounded-lg bg-gray-100 p-1 border border-gray-200">
                                                    <button type="button" wire:click="setAuthPanel('login')"
                                                        class="px-4 py-1.5 text-xs rounded-md transition cursor-pointer {{ $authPanel === 'login' ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                                                        {{ __('store.login') }}
                                                    </button>
                                                    <button type="button" wire:click="setAuthPanel('register')"
                                                        class="px-4 py-1.5 text-xs rounded-md transition cursor-pointer {{ $authPanel === 'register' ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                                                        {{ __('store.register') }}
                                                    </button>
                                                </div>
                                            @endif
                                            @if($authSettings['guest_checkout_enabled'])
                                                <button wire:click="toggleAuthSection" type="button"
                                                    class="text-[11px] px-2 py-1 rounded bg-primary/10 text-primary font-semibold hover:bg-primary/20">{{ __('store.hide') }}</button>
                                            @endif
                                        </div>
                                    </div>

                                    @if(session('auth_success'))
                                        <p class="text-xs text-green-700 font-semibold">{{ session('auth_success') }}</p>
                                    @endif

                                    @if($authPanel === 'login')
                                        @if($authSettings['email_password_enabled'] && $authSettings['email_otp_enabled'])
                                            <div class="inline-flex items-center gap-1 rounded-lg bg-gray-100 p-1 border border-gray-200">
                                                <button type="button" wire:click="setAuthMethod('password')"
                                                    class="px-4 py-1.5 text-xs rounded-md transition cursor-pointer {{ $authMethod === 'password' ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                                                    {{ __('store.email_password') }}
                                                </button>
                                                <button type="button" wire:click="setAuthMethod('otp')"
                                                    class="px-4 py-1.5 text-xs rounded-md transition cursor-pointer {{ $authMethod === 'otp' ? 'bg-white text-gray-900 font-semibold shadow-sm' : 'text-gray-600 hover:text-gray-900 font-medium' }}">
                                                    {{ __('store.email_otp') }}
                                                </button>
                                            </div>
                                        @endif

                                        @if($authMethod === 'password' && $authSettings['email_password_enabled'])
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <div>
                                                    <input wire:model="loginEmail" type="email"
                                                        class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                        placeholder="{{ __('store.email_for_login') }}">
                                                    @error('loginEmail') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                                </div>
                                                <div>
                                                    <input wire:model="loginPassword" type="password"
                                                        class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                        placeholder="{{ __('store.password') }}">
                                                    @error('loginPassword') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3 pt-1">
                                                <label class="inline-flex items-center text-xs text-gray-700 cursor-pointer">
                                                    <input wire:model="loginRemember" type="checkbox"
                                                        class="rounded border-gray-300 text-primary focus:ring-primary mr-2">
                                                    {{ __('store.remember_me') }}
                                                </label>
                                                <button wire:click="loginWithPasswordInline" wire:loading.attr="disabled" wire:target="loginWithPasswordInline" type="button"
                                                    class="cursor-pointer inline-flex items-center gap-1.5 bg-primary text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-primary transition disabled:opacity-70 disabled:cursor-not-allowed">
                                                    <span wire:loading.remove wire:target="loginWithPasswordInline">{{ __('store.login') }}</span>
                                                    <span wire:loading.flex wire:target="loginWithPasswordInline" class="items-center gap-1.5">
                                                        <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <span>Logging in...</span>
                                                    </span>
                                                </button>
                                            </div>
                                        @elseif($authMethod === 'otp' && $authSettings['email_otp_enabled'])
                                            <div class="flex flex-col sm:flex-row gap-2">
                                                <div class="flex-1">
                                                    <input wire:model="loginEmail" type="email"
                                                        class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                        placeholder="{{ __('store.email_for_login') }}">
                                                    @error('loginEmail') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                                </div>
                                                @if(!$loginOtpSent)
                                                    <button wire:click="sendLoginOtp" wire:loading.attr="disabled" wire:target="sendLoginOtp" type="button"
                                                        class="cursor-pointer inline-flex items-center gap-1.5 bg-primary text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-primary transition whitespace-nowrap self-start disabled:opacity-70 disabled:cursor-not-allowed">
                                                        <span wire:loading.remove wire:target="sendLoginOtp">{{ __('store.send_otp') }}</span>
                                                        <span wire:loading.flex wire:target="sendLoginOtp" class="items-center gap-1.5">
                                                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                            </svg>
                                                            <span>Sending...</span>
                                                        </span>
                                                    </button>
                                                @else
                                                    <div class="flex gap-2 sm:w-64">
                                                        <input wire:model="loginOtp" type="text" maxlength="6"
                                                            class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3 tracking-widest text-center font-mono"
                                                            placeholder="123456">
                                                        <button wire:click="verifyLoginOtp" wire:loading.attr="disabled" wire:target="verifyLoginOtp" type="button"
                                                            class="cursor-pointer inline-flex items-center gap-1.5 bg-primary text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-primary transition whitespace-nowrap disabled:opacity-70 disabled:cursor-not-allowed">
                                                            <span wire:loading.remove wire:target="verifyLoginOtp">{{ __('store.verify') }}</span>
                                                            <span wire:loading.flex wire:target="verifyLoginOtp" class="items-center gap-1.5">
                                                                <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                                </svg>
                                                                <span>Verifying...</span>
                                                            </span>
                                                        </button>
                                                    </div>
                                                @endif
                                            </div>
                                            @if($loginOtpSent)
                                                @if(session('otp_message'))
                                                    <p class="text-xs text-primary">{{ session('otp_message') }}</p>
                                                @endif
                                                @error('loginOtp') <span class="text-red-500 text-[11px] leading-tight block">{{ $message }}</span> @enderror
                                            @endif
                                        @endif
                                    @else
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                            <div>
                                                <input wire:model="registerName" type="text"
                                                    class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                    placeholder="{{ __('store.full_name') }}">
                                                @error('registerName') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                            </div>
                                            <div>
                                                <input wire:model="registerEmail" type="email"
                                                    class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                    placeholder="{{ __('store.email') }}">
                                                @error('registerEmail') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                            </div>
                                            <div>
                                                <input wire:model="registerPassword" type="password"
                                                    class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3"
                                                    placeholder="{{ __('store.create_password') }}">
                                                @error('registerPassword') <span class="text-red-500 text-[11px] leading-tight block mt-1">{{ $message }}</span> @enderror
                                            </div>
                                        </div>

                                        <div class="flex justify-end pt-1">
                                            <button wire:click="registerInline" wire:loading.attr="disabled" wire:target="registerInline" type="button"
                                                class="cursor-pointer inline-flex items-center gap-1.5 bg-primary text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-primary transition disabled:opacity-70 disabled:cursor-not-allowed">
                                                <span wire:loading.remove wire:target="registerInline">{{ __('store.create_account_continue') }}</span>
                                                <span wire:loading.flex wire:target="registerInline" class="items-center gap-1.5">
                                                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                    </svg>
                                                    <span>Creating Account...</span>
                                                </span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endif

                        </div>
                        @endif

                        @if(auth()->check() || $authSettings['guest_checkout_enabled'])
                        @php
                            $showCustomerSummary = ! $customerInfoEditing && $this->hasCompleteCustomerInfo();
                        @endphp

                        @if($showCustomerSummary)
                            <div class="animate-fade-in">
                                <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-3.5 flex flex-wrap items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-green-100 text-green-700 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-gray-700">
                                            <span class="text-sm font-bold text-gray-900">{{ $billing['name'] }}</span>
                                            <span class="text-gray-400">·</span>
                                            <span class="text-gray-600">{{ $email }}</span>
                                            @if(trim((string) $phone) !== '')
                                                <span class="text-gray-400">·</span>
                                                <span class="text-gray-600">{{ $phone }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <button type="button" wire:click="editCustomerInfo"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-800 shadow-sm cursor-pointer">
                                        Edit
                                    </button>
                                </div>
                            </div>
                        @else
                        <div class="space-y-4 pt-3 animate-fade-in">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.full_name') }}
                                        <span class="text-red-500">*</span></label>
                                    <input wire:model="billing.name" wire:change="saveGuestDraft" type="text"
                                        class="w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3">
                                    @error('billing.name') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.email') }} <span
                                            class="text-red-500">*</span></label>
                                    <input wire:model="email" wire:change="saveGuestDraft" type="email" {{ auth()->check() ? 'disabled' : '' }}
                                        class="w-full text-sm border border-gray-300 {{ auth()->check() ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-white' }} focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3 placeholder-gray-400"
                                        placeholder="you@example.com">
                                    @error('email') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.phone') }} <span
                                            class="text-gray-400">(Optional)</span></label>
                                    <input wire:model="phone" wire:change="saveGuestDraft" type="text"
                                        class="w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3 placeholder-gray-400"
                                        placeholder="+123456789">
                                    @error('phone') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="pt-1 flex justify-end">
                                <button type="button" wire:click="saveCustomerInfo" wire:loading.attr="disabled" wire:target="saveCustomerInfo"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-800 shadow-sm cursor-pointer">
                                    <span wire:loading.remove wire:target="saveCustomerInfo">Save Details</span>
                                    <span wire:loading wire:target="saveCustomerInfo">Saving...</span>
                                </button>
                            </div>
                        </div>
                        @endif
                        @endif
                    </div>

                    <div id="checkout-delivery-section" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 transition-colors">
                        @php
                            $customerReady = (auth()->check() || $authSettings['guest_checkout_enabled']) && $this->hasCompleteCustomerInfo() && ! $customerInfoEditing;
                            $confirmedMethod = collect($shippingMethods)->firstWhere('id', $selectedShippingMethod);
                            $confirmedIsPickup = $confirmedMethod && ($confirmedMethod->type ?? 'flat_rate') === 'local_pickup';
                        @endphp

                        @if(! $customerReady)
                            <div class="flex flex-wrap items-center justify-between gap-3 opacity-75">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide">{{ __('store.delivery_method') }}</h2>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            {{ !auth()->check() && !$authSettings['guest_checkout_enabled'] ? 'Sign in or create an account above to continue.' : 'Save your contact details above to continue.' }}
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">Step 2</span>
                            </div>
                        @elseif($deliveryConfirmed && $confirmedMethod)
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex items-start gap-3">
                                    <div class="w-8 h-8 rounded-full bg-green-100 text-green-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wide">{{ __('store.delivery_method') }}</h2>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-800">Selected</span>
                                        </div>
                                        <p class="text-sm font-semibold text-gray-800 mt-1">
                                            {{ $confirmedMethod->name }}
                                            @if((float) $confirmedMethod->cost <= 0)
                                                <span class="text-emerald-700 font-bold ml-1">· Free</span>
                                            @else
                                                <span class="text-gray-900 font-bold ml-1">· {{ $currencySymbol }}{{ number_format($confirmedMethod->cost, 2) }}</span>
                                            @endif
                                        </p>
                                        @if($selectedServicePointId)
                                            <p class="text-xs text-gray-600 mt-0.5">
                                                Pickup Point: <span class="font-semibold text-gray-800">{{ $selectedServicePointName }}</span> (#{{ $selectedServicePointId }})
                                            </p>
                                        @elseif($confirmedIsPickup)
                                            <p class="text-xs text-gray-600 mt-0.5">
                                                {{ $settings['shop_pickup_address'] ?? 'Collect your order in person from our shop.' }}
                                            </p>
                                        @else
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                Estimated delivery: {{ $confirmedMethod->estimated_days }} {{ __('store.days') }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <button type="button" wire:click="editDeliveryStep"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-800 shadow-sm cursor-pointer">
                                    Change
                                </button>
                            </div>
                        @else
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h2 class="text-sm font-bold text-gray-900 uppercase tracking-wide">
                                        {{ __('store.delivery_method') }}
                                    </h2>
                                    <p class="text-xs text-gray-500 mt-0.5">Choose how you want to receive your order.</p>
                                </div>
                            </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pr-1" style="max-height: 380px; overflow-y: auto;">
                            @foreach($shippingMethods as $method)
                                @php
                                    $isPickup = ($method->type ?? 'flat_rate') === 'local_pickup';
                                    $isSelected = (string) $selectedShippingMethod === (string) $method->id;
                                @endphp
                                <label class="relative cursor-pointer group block">
                                    <input wire:model.live="selectedShippingMethod" type="radio" value="{{ $method->id }}"
                                        class="peer sr-only">

                                    <div
                                        class="h-full p-3.5 rounded-xl border transition-all duration-200 flex items-start justify-between gap-3 {{ $isSelected ? 'border-primary bg-primary/5 ring-1 ring-primary/20' : 'border-gray-200 bg-white hover:border-gray-300' }}">

                                        <div class="flex items-start gap-3 min-w-0">
                                            @php
                                                $carrierIconUrl = $this->resolveCarrierBrand($method);
                                            @endphp
                                            @if($isPickup)
                                                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 mt-0.5 {{ $isSelected ? 'bg-primary text-white' : 'bg-amber-50 text-amber-700' }}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-5h16l1 5M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M9 20v-6h6v6" />
                                                    </svg>
                                                </div>
                                            @elseif($carrierIconUrl)
                                                <div class="w-9 h-9 rounded-lg border border-gray-200 bg-white flex items-center justify-center shrink-0 mt-0.5 p-1">
                                                    <img src="{{ $carrierIconUrl }}" alt="{{ $method->name }}" class="w-full h-full object-contain"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <svg style="display:none;" class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                                    </svg>
                                                </div>
                                            @else
                                                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 mt-0.5 {{ $isSelected ? 'bg-primary text-white' : 'bg-gray-100 text-gray-500 group-hover:text-gray-700' }}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                                    </svg>
                                                </div>
                                            @endif

                                            <div class="min-w-0">
                                                <span class="block text-sm font-bold text-gray-900 leading-snug break-words">{{ $method->name }}</span>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                    @if($method->delivery_mode === 'shop_pickup')
                                                        <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">In-Store Pickup</span>
                                                    @elseif($method->delivery_mode === 'service_point')
                                                        <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700">Pickup Point</span>
                                                    @else
                                                        <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">Home Delivery</span>
                                                    @endif
                                                    @if(!$isPickup)
                                                        <span class="text-xs text-gray-500 flex items-center">
                                                            <svg class="w-3 h-3 mr-1 text-gray-400 shrink-0" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                            </svg>
                                                            {{ $method->estimated_days }} {{ __('store.days') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-right shrink-0">
                                            @if((float) $method->cost <= 0)
                                                <span class="inline-block text-xs font-bold text-green-700 bg-green-100 px-2 py-0.5 rounded-full">Free</span>
                                            @else
                                                <span class="block text-sm font-bold text-gray-900">{{$currencySymbol}}{{ number_format($method->cost, 2) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('selectedShippingMethod') <span class="text-red-500 text-[11px] leading-tight mt-2 block">{{ $message }}</span>
                        @enderror

                        @php
                            $activeMethod = collect($shippingMethods)->firstWhere('id', $selectedShippingMethod);
                            $pickupAddress = trim((string) ($settings['shop_pickup_address'] ?? ''));
                            $pickupHours = trim((string) ($settings['shop_pickup_hours'] ?? ''));
                            $pickupLat = trim((string) ($settings['shop_pickup_latitude'] ?? ''));
                            $pickupLng = trim((string) ($settings['shop_pickup_longitude'] ?? ''));
                            $hasCoords = $pickupLat !== '' && $pickupLng !== '';
                            $googleMapsUrl = $hasCoords
                                ? 'https://www.google.com/maps?q=' . urlencode($pickupLat . ',' . $pickupLng)
                                : ($pickupAddress !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($pickupAddress) : null);
                        @endphp
                        @if($activeMethod && ($activeMethod->type ?? 'flat_rate') === 'local_pickup')
                            <div id="checkout-delivery-details" class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 transition-colors">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-2 flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                                Shop Collection
                                            </span>
                                            <span class="text-xs font-semibold text-gray-800">Pickup Details</span>
                                        </div>

                                        <div class="flex items-start gap-2 text-xs text-gray-700">
                                            <svg class="w-4 h-4 text-gray-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span>{{ $pickupAddress !== '' ? $pickupAddress : 'Collect your order in person from our shop.' }}</span>
                                        </div>

                                        @if($pickupHours !== '')
                                            <div class="flex items-center gap-2 text-xs text-gray-600">
                                                <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>{{ $pickupHours }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    @if($googleMapsUrl)
                                        <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-800 shadow-sm hover:bg-gray-50 hover:border-gray-400 transition shrink-0">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#EA4335"/>
                                                <circle cx="12" cy="9" r="2.5" fill="#FFFFFF"/>
                                            </svg>
                                            <span>Google Maps</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($this->isServicePointMethodSelected())
                            <div id="checkout-delivery-details" class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-3 transition-colors">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-gray-900 uppercase tracking-wide">Pickup Point / Locker (Sendcloud)</p>
                                        <p class="text-xs text-gray-500 mt-0.5">Enter your Country and Postal Code to find a nearby shop or locker.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.country') }} <span class="text-red-500">*</span></label>
                                        <div class="relative">
                                            <select wire:model.live="billing.country_code" wire:change="saveGuestDraft"
                                                class="appearance-none w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 pl-3 pr-10">
                                                @foreach($supportedCountries as $country)
                                                    <option value="{{ $country['code'] }}">{{ $country['name'] }}</option>
                                                @endforeach
                                            </select>
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-500">
                                                <svg class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                                    <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
                                                </svg>
                                            </div>
                                        </div>
                                        @error('billing.country_code') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.zip_postal_code') }} <span class="text-red-500">*</span></label>
                                        <input wire:model="billing.postal_code" wire:change="saveGuestDraft" type="text"
                                            class="w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3"
                                            placeholder="e.g. 75014">
                                        @error('billing.postal_code') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <button type="button" wire:click="findServicePoints" wire:loading.attr="disabled" wire:target="findServicePoints"
                                            class="w-full inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-60 px-4 py-2 text-xs font-semibold text-gray-800 shadow-sm cursor-pointer">
                                            <svg wire:loading wire:target="findServicePoints" class="animate-spin h-3.5 w-3.5 text-gray-600" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            <span wire:loading.remove wire:target="findServicePoints">Find Nearby Points</span>
                                            <span wire:loading wire:target="findServicePoints">Searching...</span>
                                        </button>
                                    </div>
                                </div>

                                @if($servicePointError)
                                    <p class="text-xs text-red-600 font-medium">{{ $servicePointError }}</p>
                                @endif

                                @if($selectedServicePointId)
                                    @php
                                        $selectedPointData = collect($servicePoints)->firstWhere('id', (int) $selectedServicePointId);
                                        $selectedPointMapUrl = (! empty($selectedPointData['latitude']) && ! empty($selectedPointData['longitude']))
                                            ? 'https://www.google.com/maps?q=' . urlencode($selectedPointData['latitude'] . ',' . $selectedPointData['longitude'])
                                            : ($selectedServicePointName !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($selectedServicePointName) : null);
                                    @endphp
                                    <div class="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span class="font-semibold">Selected Pickup Point:</span> {{ $selectedServicePointName }} (#{{ $selectedServicePointId }})
                                        </div>
                                        @if($selectedPointMapUrl)
                                            <a href="{{ $selectedPointMapUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="cursor-pointer inline-flex items-center gap-1 rounded-md border border-green-300 bg-white px-2 py-1 text-[11px] font-semibold text-gray-800 hover:bg-gray-50 shrink-0">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#EA4335"/>
                                                    <circle cx="12" cy="9" r="2.5" fill="#FFFFFF"/>
                                                </svg>
                                                <span>View on Map</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if(!empty($servicePoints))
                                    <div x-data="{ pointQuery: '' }" class="space-y-2">
                                        <input x-model="pointQuery" type="text"
                                            class="w-full text-xs border border-gray-300 bg-white rounded-lg py-1.5 px-3 focus:border-primary focus:ring-primary"
                                            placeholder="Filter pickup points by name or street...">

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pr-1" style="max-height: 240px; overflow-y: auto;">
                                            @foreach($servicePoints as $point)
                                                @php
                                                    $isPointSelected = (int) $selectedServicePointId === (int) $point['id'];
                                                    $searchable = strtolower($point['name'] . ' ' . $point['street'] . ' ' . $point['postal_code'] . ' ' . $point['city']);
                                                    $pointMapUrl = (! empty($point['latitude']) && ! empty($point['longitude']))
                                                        ? 'https://www.google.com/maps?q=' . urlencode($point['latitude'] . ',' . $point['longitude'])
                                                        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim($point['name'] . ', ' . $point['street'] . ', ' . $point['postal_code'] . ' ' . $point['city']));
                                                @endphp
                                                <div role="button" tabindex="0"
                                                    x-show="!pointQuery || @js($searchable).includes(pointQuery.toLowerCase())"
                                                    wire:click="selectServicePoint({{ $point['id'] }}, '{{ addslashes($point['name']) }}')"
                                                    class="text-left p-2.5 rounded-lg border transition cursor-pointer {{ $isPointSelected ? 'border-primary bg-primary/5 ring-1 ring-primary/20' : 'border-gray-200 bg-white hover:border-gray-300' }}">
                                                    <div class="flex items-start justify-between gap-2">
                                                        <span class="text-xs font-bold text-gray-900">{{ $point['name'] }}</span>
                                                        @if($isPointSelected)
                                                            <span class="text-[10px] font-bold text-primary shrink-0">✓ Selected</span>
                                                        @elseif(!empty($point['distance']))
                                                            <span class="text-[10px] text-gray-500 shrink-0">{{ number_format($point['distance'] / 1000, 1) }} km</span>
                                                        @endif
                                                    </div>
                                                    <div class="flex items-end justify-between gap-2 mt-1">
                                                        <p class="text-[11px] text-gray-600">{{ $point['street'] }}, {{ $point['postal_code'] }} {{ $point['city'] }}</p>
                                                        <a href="{{ $pointMapUrl }}" target="_blank" rel="noopener noreferrer" @click.stop
                                                           title="View on Google Maps"
                                                           class="inline-flex items-center gap-1 rounded border border-gray-200 bg-gray-50 hover:bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-700 shrink-0">
                                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#EA4335"/>
                                                                <circle cx="12" cy="9" r="2.5" fill="#FFFFFF"/>
                                                            </svg>
                                                            <span>Map</span>
                                                        </a>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($selectedShippingMethod && ! $this->isShopPickupSelected() && ! $this->isServicePointMethodSelected())
                            <div id="checkout-delivery-details" class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-4 transition-colors">
                                <p class="text-xs font-bold text-gray-900 uppercase tracking-wide">Delivery Address</p>

                                @if(auth()->check() && $savedAddresses && $savedAddresses->count() > 0)
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                        @foreach($savedAddresses as $addr)
                                            <div wire:click="useSavedAddress({{ $addr->id }})"
                                                class="cursor-pointer relative p-2.5 rounded-lg border transition-all duration-200 group h-full flex flex-col justify-between bg-white
                                                                {{ $selectedAddressId == $addr->id ? 'border-primary bg-primary/10 ring-1 ring-primary shadow-sm' : 'border-gray-200 hover:border-primary/50' }}">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="text-[10px] font-bold text-gray-600 bg-gray-100 px-1.5 py-0.5 rounded uppercase">{{ $addr->type ?? 'Home' }}</span>
                                                </div>
                                                <div class="text-xs text-gray-600 leading-snug">
                                                    <p class="font-bold text-gray-900 truncate">{{ $addr->name }}</p>
                                                    <p class="truncate text-gray-500">{{ $addr->address_line1 }}</p>
                                                    <p class="text-[10px] text-gray-400">{{ $addr->city }}, {{ $addr->country_label }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                        <div wire:click="clearAddressSelection"
                                            class="cursor-pointer relative p-2.5 rounded-lg border border-dashed border-gray-300 bg-white hover:border-primary transition-all flex flex-col items-center justify-center text-center min-h-[75px]
                                                        {{ $selectedAddressId === 'new' ? 'border-primary bg-primary/10 ring-1 ring-primary' : '' }}">
                                            <span class="text-xs font-bold text-gray-600">+ New Address</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.country') }} <span class="text-red-500">*</span></label>
                                        <div class="relative">
                                            <select wire:model.live="billing.country_code" wire:change="saveGuestDraft"
                                                class="appearance-none w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 pl-3 pr-10">
                                                @foreach($supportedCountries as $country)
                                                    <option value="{{ $country['code'] }}">{{ $country['name'] }}</option>
                                                @endforeach
                                            </select>
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-500">
                                                <svg class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                                    <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" />
                                                </svg>
                                            </div>
                                        </div>
                                        @error('billing.country_code') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.address_line_1') }} <span class="text-red-500">*</span></label>
                                        <input wire:model="billing.address_line1" wire:change="saveGuestDraft" type="text"
                                            class="w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3"
                                            placeholder="123 Main St, Apt 4B">
                                        @error('billing.address_line1') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.state_province') }}</label>
                                        @if(!empty($this->billingStates))
                                            <div class="relative">
                                                <select wire:model.live="billing.state" wire:change="saveGuestDraft"
                                                    class="appearance-none w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 pl-3 pr-10">
                                                    <option value="">Select state / region</option>
                                                    @foreach($this->billingStates as $stateOption)
                                                        <option value="{{ $stateOption }}">{{ $stateOption }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                                </div>
                                            </div>
                                        @else
                                            <input wire:model="billing.state" wire:change="saveGuestDraft" type="text" class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3" placeholder="State / Region">
                                        @endif
                                    </div>
                                    <div x-data="{ customCity: false }">
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.city') }} <span class="text-red-500">*</span></label>
                                        @if(!empty($this->billingCities))
                                            <div x-show="!customCity" class="relative">
                                                <select wire:model="billing.city" wire:change="saveGuestDraft"
                                                    @change="if ($event.target.value === '__other__') { customCity = true; $wire.set('billing.city', ''); }"
                                                    class="appearance-none w-full text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 pl-3 pr-10">
                                                    <option value="">Select city</option>
                                                    @foreach($this->billingCities as $cityOption)
                                                        <option value="{{ $cityOption }}">{{ $cityOption }}</option>
                                                    @endforeach
                                                    <option value="__other__">Other (type city)...</option>
                                                </select>
                                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                                </div>
                                            </div>
                                            <div x-show="customCity" style="display: none;" class="flex gap-1.5">
                                                <input wire:model="billing.city" wire:change="saveGuestDraft" type="text" class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3" placeholder="Type city name">
                                                <button type="button" @click="customCity = false" class="px-2 text-xs text-gray-500 border border-gray-300 rounded-lg bg-white">↺</button>
                                            </div>
                                        @else
                                            <input wire:model="billing.city" wire:change="saveGuestDraft" type="text" class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3" placeholder="City">
                                        @endif
                                        @error('billing.city') <span class="text-red-500 text-[11px] leading-tight">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-600 mb-1">{{ __('store.zip_postal_code') }}</label>
                                        <input wire:model="billing.postal_code" wire:change="saveGuestDraft" type="text" class="w-full text-sm border border-gray-300 bg-white rounded-lg shadow-sm py-2 px-3" placeholder="e.g. 75001">
                                    </div>
                                </div>
                            </div>
                        @endif

                            <div class="mt-4 pt-3 border-t border-gray-100 flex justify-end">
                                <button type="button" wire:click="confirmDeliveryStep" wire:loading.attr="disabled" wire:target="confirmDeliveryStep"
                                    class="inline-flex items-center gap-1.5 bg-primary hover:bg-primary disabled:opacity-60 text-white rounded-lg px-4 py-2 text-xs font-bold shadow-sm transition cursor-pointer">
                                    <span wire:loading.remove wire:target="confirmDeliveryStep">Confirm Delivery &amp; Continue →</span>
                                    <span wire:loading wire:target="confirmDeliveryStep">Confirming...</span>
                                </button>
                            </div>
                        @endif
                    </div>

                </div>

                <div class="lg:col-span-4 mt-8 lg:mt-0">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 sticky top-24">
                        <h2 class="text-base font-bold text-gray-900 mb-4 border-b border-gray-100 pb-2">
                            {{ __('store.order_summary') }}</h2>

                        <div class="space-y-3 text-sm mb-6">
                            <div class="flex justify-between text-gray-600">
                                <span>{{ __('store.subtotal') }}</span>
                                <span
                                    class="font-bold text-gray-900">{{$currencySymbol}}{{ number_format($subtotal, 2) }}</span>
                            </div>
                            @if($appliedCoupon)
                                <div class="flex justify-between text-green-600">
                                    <span class="flex items-center">
                                        {{ __('store.coupon') }} <button wire:click="removeCoupon"
                                            class="ml-1 text-xs text-red-500 hover:underline">(x)</button>
                                    </span>
                                    <span class="font-bold">-{{$currencySymbol}}{{ number_format($discountAmount, 2) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-gray-600">
                                <span>{{ __('store.shipping') }}</span>
                                @if(! $selectedShippingMethod)
                                    <span class="text-xs font-medium text-gray-400">Select delivery</span>
                                @elseif((float) $shippingCost <= 0)
                                    <span class="font-bold text-emerald-700">Free</span>
                                @else
                                    <span class="font-bold text-gray-900">{{ $currencySymbol }}{{ number_format($shippingCost, 2) }}</span>
                                @endif
                            </div>
                            <div class="border-t border-dashed border-gray-300 pt-3 flex justify-between items-end">
                                <span class="text-base font-bold text-gray-900">{{ __('store.total') }}</span>
                                <span
                                    class="text-xl font-extrabold text-primary">{{$currencySymbol}}{{ number_format($total, 2) }}</span>
                            </div>
                        </div>

                        <div class="mb-6 space-y-3">
                            @if($appliedCoupon)
                                <div class="rounded-xl border border-green-200 bg-green-50 p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-green-800">{{ $appliedCoupon->code }}</p>
                                            <p class="text-xs text-green-700">
                                                @if($appliedCoupon->type === 'free_shipping')
                                                    {{ __('store.free_shipping_applied') }}
                                                @elseif($appliedCoupon->type === 'percentage')
                                                    {{ $appliedCoupon->value }}% {{ __('store.discount_applied') }}
                                                @else
                                                    {{$currencySymbol}}{{ number_format($discountAmount, 2) }}
                                                    {{ __('store.discount_applied') }}
                                                @endif
                                            </p>
                                        </div>
                                        <button wire:click="removeCoupon" type="button"
                                            class="text-xs font-semibold text-red-600 hover:text-red-700">
                                            {{ __('store.remove') }}
                                        </button>
                                    </div>
                                </div>
                            @endif

                            <div class="flex space-x-2">
                                <input wire:model="couponCode" type="text" placeholder="{{ __('store.enter_coupon_code') }}"
                                    class="flex-1 text-sm border border-gray-300 bg-white focus:border-primary focus:ring-primary rounded-lg shadow-sm py-2 px-3 uppercase placeholder-gray-400">
                                <button wire:click="applyCoupon"
                                    class="bg-gray-800 text-white px-3 py-2 rounded-lg text-sm font-bold hover:bg-black transition border border-gray-800 shadow-sm">
                                    {{ __('store.apply') }}
                                </button>
                            </div>
                            @if(!$appliedCoupon)
                                <p class="text-[11px] text-gray-500">{{ __('store.enter_discount_code_apply') }}</p>
                            @endif
                            @error('coupon') <p class="text-red-500 text-[11px] leading-tight mt-1 font-medium">{{ $message }}</p> @enderror
                            @if(session('coupon_success'))
                            <p class="text-green-600 text-xs mt-1 font-bold">{{ session('coupon_success') }}</p> @endif
                        </div>

                        <div id="checkout-payment-section" class="space-y-4 mb-4 p-3 -mx-3 rounded-xl border border-transparent transition-colors">
                            @php
                                $canSelectPayment = (auth()->check() || $authSettings['guest_checkout_enabled'])
                                    && $this->hasCompleteCustomerInfo()
                                    && ! $customerInfoEditing
                                    && $deliveryConfirmed
                                    && (bool) $selectedShippingMethod;
                            @endphp
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-lg font-bold {{ $canSelectPayment ? 'text-gray-900' : 'text-gray-400' }}">{{ __('store.select_payment_method') }}</h3>
                                @if(!$canSelectPayment)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-500">Step 3</span>
                                @endif
                            </div>

                            @if(!$canSelectPayment)
                                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-4 text-xs text-gray-500 flex items-center gap-2.5">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    <span>
                                        @if(!auth()->check() && !$authSettings['guest_checkout_enabled'])
                                            Sign in above to continue with your order.
                                        @elseif(!$this->hasCompleteCustomerInfo() || $customerInfoEditing)
                                            Save your contact details to continue.
                                        @else
                                            Confirm your delivery method first.
                                        @endif
                                    </span>
                                </div>
                            @else
                            <div class="grid grid-cols-1 gap-4">

                                @if($this->isShopPickupSelected())
                                    <button type="button" wire:click="$set('paymentMethod','pay_at_shop')"
                                        class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'pay_at_shop' ? 'border-amber-600 ring-1 ring-amber-200' : 'border-gray-200 hover:border-amber-500' }}">
                                        <div class="flex flex-col items-start text-left">
                                            <div class="h-7 w-7 mb-1 text-amber-700 bg-amber-50 rounded-lg flex items-center justify-center">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-5h16l1 5M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M9 20v-6h6v6" />
                                                </svg>
                                            </div>
                                            <span class="text-sm font-bold text-gray-800 group-hover:text-amber-800 transition-colors">
                                                Pay at Counter (In-Store)
                                            </span>
                                            <span class="text-[10px] text-gray-500">
                                                Pay by card or cash at our shop · Held for {{ max(1, (int) ($settings['shop_pickup_hold_hours'] ?? 24)) }}h before items return to stock
                                            </span>
                                        </div>
                                        @if($paymentMethod === 'pay_at_shop')
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #d97706; color: #ffffff;">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                                @if($codEnabled)
                                    @if($this->isCodAllowedForCart())
                                        <button type="button" wire:click="$set('paymentMethod','cod')"
                                            class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                               {{ $paymentMethod === 'cod' ? 'border-green-600 ring-1 ring-green-200' : 'border-gray-200 hover:border-green-600' }}">
                                            <div class="flex flex-col items-start text-left">
                                                <div
                                                    class="h-7 w-7 mb-1 text-green-600 bg-green-50 rounded-lg flex items-center justify-center">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                                                        </path>
                                                    </svg>
                                                </div>
                                                <span
                                                    class="text-sm font-bold text-gray-800 group-hover:text-green-700 transition-colors">
                                                    {{ $settings['cod_label'] ?? null ?: __('store.cash_on_delivery') }}
                                                </span>
                                                <span
                                                    class="text-[10px] text-gray-500">{{ __('store.pay_when_you_receive') }}</span>
                                            </div>
                                            @if($paymentMethod === 'cod')
                                                <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #16a34a; color: #ffffff;">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                            d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                </div>
                                            @endif
                                        </button>
                                    @else
                                        <div class="w-full flex items-center justify-between p-3 bg-gray-50 border border-gray-200 rounded-xl opacity-70 cursor-not-allowed">
                                            <div class="flex flex-col items-start text-left">
                                                <div class="h-7 w-7 mb-1 text-gray-400 bg-gray-100 rounded-lg flex items-center justify-center">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z">
                                                        </path>
                                                    </svg>
                                                </div>
                                                <span class="text-sm font-bold text-gray-500">
                                                    {{ $settings['cod_label'] ?? null ?: __('store.cash_on_delivery') }}
                                                </span>
                                                <span class="text-[11px] text-amber-700 font-medium mt-0.5">
                                                    Unavailable for orders over {{ $codMaxItems }} {{ $codMaxItems === 1 ? 'item' : 'items' }}
                                                </span>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                @if(!empty($settings['sslcommerz_store_id']))
                                    <button type="button" wire:click="$set('paymentMethod','sslcommerz')"
                                        class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'sslcommerz' ? 'border-primary ring-1 ring-primary/20' : 'border-gray-200 hover:border-primary' }}">
                                        <div class="flex flex-col items-start text-left">
                                            <img src="https://securepay.sslcommerz.com/public/image/sslcommerz.png"
                                                alt="SSLCommerz"
                                                class="h-5 mb-1 opacity-90 group-hover:opacity-100 transition-opacity">
                                            <span
                                                class="text-sm font-bold text-gray-800 group-hover:text-primary transition-colors">
                                                {{ $settings['sslcommerz_label'] ?? null ?: __('store.pay_with_sslcommerz') }}
                                            </span>
                                            <span class="text-[10px] text-gray-500">bKash / Cards / Banking</span>
                                        </div>
                                        @if($paymentMethod === 'sslcommerz')
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #111827; color: #ffffff;">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                                @if($this->isStripeConfigured())
                                    @php
                                        $rawStripeLabel = trim((string) ($settings['stripe_label'] ?? ''));
                                        $stripeTitle = ($rawStripeLabel === '' || strcasecmp($rawStripeLabel, 'stripe') === 0)
                                            ? __('store.credit_debit_card')
                                            : $rawStripeLabel;
                                    @endphp
                                    <button type="button" wire:click="$set('paymentMethod','stripe')"
                                        class="cursor-pointer group w-full flex items-center justify-between gap-3 p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'stripe' ? 'border-indigo-600 ring-1 ring-indigo-200' : 'border-gray-200 hover:border-indigo-600' }}">
                                        <div class="flex items-center gap-3 min-w-0 text-left">
                                            <div class="px-2.5 py-2 rounded-lg bg-indigo-50/70 border border-indigo-100 shrink-0 flex items-center justify-center">
                                                <img src="{{ asset('images/stripe-logo.svg') }}" alt="Stripe" class="h-4 w-auto">
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm font-bold text-gray-800 group-hover:text-indigo-700 transition-colors truncate">
                                                        {{ $stripeTitle }}
                                                    </span>
                                                    @if(($settings['stripe_mode'] ?? 'test') === 'test')
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 shrink-0">Test</span>
                                                    @endif
                                                </div>
                                                <span class="block text-[11px] text-gray-500 truncate">{{ __('store.international') }} · Visa, Mastercard, Apple Pay</span>
                                            </div>
                                        </div>
                                        @if($paymentMethod === 'stripe')
                                            <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0" style="background-color: #4f46e5; color: #ffffff;">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                                @if(!empty($settings['bkash_app_key']) && !empty($settings['bkash_username']))
                                    <button type="button" wire:click="$set('paymentMethod','bkash')"
                                        class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'bkash' ? 'border-pink-600 ring-1 ring-pink-200' : 'border-gray-200 hover:border-pink-600' }}">
                                        <div class="flex flex-col items-start text-left">
                                            <div
                                                class="h-7 w-7 mb-1 text-pink-600 bg-pink-50 rounded-lg flex items-center justify-center font-bold">
                                                bK</div>
                                            <span
                                                class="text-sm font-bold text-gray-800 group-hover:text-pink-700 transition-colors">
                                                bKash
                                            </span>
                                            <span class="text-[10px] text-gray-500">{{ __('store.bkash_wallet') }}</span>
                                        </div>
                                        @if($paymentMethod === 'bkash')
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #db2777; color: #ffffff;">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                                @if(!empty($settings['portpos_app_key']) && !empty($settings['portpos_secret_key']))
                                    <button type="button" wire:click="$set('paymentMethod','portpos')"
                                        class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'portpos' ? 'border-black ring-1 ring-black/10' : 'border-gray-200 hover:border-black' }}">
                                        <div class="flex flex-col items-start text-left">
                                            <div
                                                class="h-7 w-7 mb-1 text-white bg-black rounded-lg flex items-center justify-center font-bold text-[10px]">
                                                PP</div>
                                            <span
                                                class="text-sm font-bold text-gray-800 group-hover:text-black transition-colors">
                                                {{ $settings['portpos_label'] ?? null ?: __('store.pay_with_portpos') }}
                                            </span>
                                            <span
                                                class="text-[10px] text-gray-500">{{ __('store.portpos_invoice_checkout') }}</span>
                                        </div>
                                        @if($paymentMethod === 'portpos')
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #111827; color: #ffffff;">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                                @if(!empty($offlinePaymentMethods))
                                    <button type="button" wire:click="$set('paymentMethod','offline')"
                                        class="cursor-pointer group w-full flex items-center justify-between p-3 bg-white border rounded-xl shadow-sm hover:shadow-md transition-all duration-200 h-full
                                                           {{ $paymentMethod === 'offline' ? 'border-primary ring-1 ring-primary/20' : 'border-gray-200 hover:border-primary' }}">
                                        <div class="flex flex-col items-start text-left">
                                            <div
                                                class="h-7 w-7 mb-1 text-primary bg-blue-50 rounded-lg flex items-center justify-center">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M3 7h18M5 7V5a2 2 0 012-2h10a2 2 0 012 2v2M5 7v12a2 2 0 002 2h10a2 2 0 002-2V7" />
                                                </svg>
                                            </div>
                                            <span
                                                class="text-sm font-bold text-gray-800 group-hover:text-primary transition-colors">
                                                {{ __('store.offline_payment') }}
                                            </span>
                                            <span
                                                class="text-[10px] text-gray-500">{{ __('store.bank_transfer_wallets') }}</span>
                                        </div>
                                        @if($paymentMethod === 'offline')
                                            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0" style="background-color: #111827; color: #ffffff;">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                        d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        @endif
                                    </button>
                                @endif

                            </div>
                            @endif
                        </div>

                        @if($canSelectPayment && $paymentMethod === 'offline')
                            <div class="mb-4 space-y-3">
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-gray-600">{{ __('store.select_method') }}</label>
                                    <div class="relative mt-1">
                                        <select wire:model.live="offlinePaymentMethodId"
                                            class="block w-full appearance-none border border-gray-300 rounded-lg text-sm px-3 py-2 bg-white pr-8 focus:outline-none focus:ring-0 focus:border-gray-300">
                                            <option value="">{{ __('store.select_method') }}</option>
                                            @foreach($offlinePaymentMethods as $index => $method)
                                                <option value="{{ $index }}">{{ $method['name'] }}</option>
                                            @endforeach
                                        </select>
                                        <span
                                            class="pointer-events-none absolute inset-y-0 right-2 flex items-center text-gray-400">
                                            <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd"
                                                    d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.24a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </span>
                                    </div>
                                    @error('offlinePaymentMethodId') <p class="text-red-500 text-[11px] leading-tight mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                @php
                                    $methodIndex = (int) $offlinePaymentMethodId;
                                    $selectedMethod = $offlinePaymentMethods[$methodIndex] ?? null;
                                @endphp
                                @if($selectedMethod)
                                    <div
                                        class="text-[11px] text-gray-600 bg-gray-50 border border-gray-200 rounded-lg p-3 whitespace-pre-line">
                                        {{ $selectedMethod['instructions'] ?? __('store.follow_payment_instructions') }}</div>
                                @endif
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-gray-600">{{ __('store.reference_optional') }}</label>
                                    <input type="text" wire:model="offlineReference"
                                        class="mt-1 block w-full border border-gray-300 rounded-lg text-sm px-3 py-2 focus:outline-none focus:ring-0 focus:border-gray-300"
                                        placeholder="{{ __('store.transaction_id_note') }}">
                                    @error('offlineReference') <p class="text-red-500 text-[11px] leading-tight mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-gray-600 mb-1">{{ __('store.upload_payment_proof_optional') }}</label>

                                    <div x-data="{ isDragging: false }" class="relative group">
                                        <div class="flex flex-col items-center justify-center w-full min-h-[100px] border-2 border-dashed rounded-xl transition-all duration-200
                                                        {{ $offlineProof ? 'border-green-300 bg-green-50' : 'border-gray-300 bg-gray-50 group-hover:bg-gray-100 group-hover:border-primary/50' }}"
                                            :class="isDragging ? 'border-primary bg-primary/5' : ''">
                                            <div class="flex flex-col items-center justify-center py-4 px-4 text-center">
                                                @if($offlineProof)
                                                    <div
                                                        class="flex items-center gap-2 text-green-700 bg-green-100 px-3 py-1.5 rounded-full mb-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M5 13l4 4L19 7"></path>
                                                        </svg>
                                                        <span
                                                            class="text-xs font-bold truncate max-w-[200px]">{{ __('store.file_selected') }}
                                                            {{ $offlineProof->getClientOriginalName() }}</span>
                                                    </div>
                                                    <p class="text-[10px] text-green-600 font-medium">
                                                        {{ __('store.click_to_replace') }}</p>
                                                @else
                                                    <div
                                                        class="h-10 w-10 mb-2 text-gray-400 bg-white rounded-full flex items-center justify-center shadow-sm border border-gray-100">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                                            </path>
                                                        </svg>
                                                    </div>
                                                    <p class="text-xs text-gray-600 font-bold mb-0.5">
                                                        <span class="text-primary">{{ __('store.click_to_upload') }}</span>
                                                        {{ __('store.or_drag_and_drop') }}
                                                    </p>
                                                    <p class="text-[10px] text-gray-400 font-medium">
                                                        {{ __('store.file_formats_limit') }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <input id="offlineProof" type="file" wire:model="offlineProof"
                                            @dragenter="isDragging = true" @dragleave="isDragging = false"
                                            @drop="isDragging = false"
                                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" />

                                        @if($offlineProof)
                                            <button type="button" wire:click="$set('offlineProof', null)"
                                                class="absolute -top-2 -right-2 bg-red-100 text-red-600 rounded-full p-1 hover:bg-red-200 transition-colors shadow-sm border border-red-200 z-20">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M6 18L18 6M6 6l12 12"></path>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                    @error('offlineProof') <p class="text-red-500 text-[11px] leading-tight mt-1.5 font-medium">{{ $message }}</p>
                                    @enderror

                                    <p
                                        class="text-[10px] text-amber-700 mt-3 flex items-center gap-1.5 bg-amber-50 border border-amber-100 rounded-lg px-2 py-1.5">
                                        <svg class="w-3 h-3 flex-shrink-0" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 9v4m0 4h.01M10.29 3.86l-7.1 12.29A1.5 1.5 0 004.5 18h15a1.5 1.5 0 001.31-2.25l-7.1-12.29a1.5 1.5 0 00-2.62 0z">
                                            </path>
                                        </svg>
                                        <span class="font-medium">{{ __('store.provide_reference_or_proof') }}</span>
                                    </p>
                                </div>
                            </div>
                        @endif

                        @if($canSelectPayment && empty($this->availablePaymentGateways()))
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 mb-3">
                                No payment method is available for this delivery option. Please configure a payment gateway (e.g., Stripe, PortPos, or Offline Payment) in Store Settings.
                            </div>
                        @endif
                        @error('paymentMethod') <p class="text-red-500 text-[11px] leading-tight mb-2">{{ $message }}</p> @enderror

                        @if(!auth()->check() && !$authSettings['guest_checkout_enabled'])
                            <button type="button" disabled
                                class="w-full bg-primary text-white py-3 rounded-lg font-bold text-base shadow-md opacity-70 cursor-not-allowed flex justify-center items-center">
                                {{ __('store.log_in_to_order') }}
                            </button>
                        @elseif(!$selectedShippingMethod)
                            <button type="button" disabled
                                class="w-full bg-gray-300 text-gray-600 py-3 rounded-lg font-bold text-base cursor-not-allowed flex justify-center items-center">
                                Select a Delivery Method
                            </button>
                        @elseif($paymentMethod === '')
                            <button type="button" disabled
                                class="w-full bg-gray-300 text-gray-600 py-3 rounded-lg font-bold text-base cursor-not-allowed flex justify-center items-center">
                                Select a Payment Method
                            </button>
                        @elseif($paymentMethod === 'cod' || $paymentMethod === 'offline' || $paymentMethod === 'pay_at_shop')
                            <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder"
                                class="cursor-pointer w-full bg-primary text-white py-3 rounded-lg font-bold text-base shadow-md hover:bg-primary disabled:opacity-60 disabled:cursor-not-allowed transition-all flex justify-center items-center gap-2">
                                <svg wire:loading wire:target="placeOrder" class="animate-spin h-5 w-5 text-white" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span wire:loading.remove wire:target="placeOrder">{{ __('store.complete_order') }}</span>
                                <span wire:loading wire:target="placeOrder">Placing Order...</span>
                            </button>
                        @else
                            <div x-data="{ redirecting: false }"
                                 x-on:pageshow.window="redirecting = false"
                                 x-on:submit-gateway-payment.window="
                                    redirecting = true;
                                    $refs.gatewayOrderNumber.value = $event.detail.orderNumber || '';
                                    $refs.gatewayForm.submit();
                                 "
                                 class="w-full">
                                <form x-ref="gatewayForm" action="{{ route('payment.pay') }}" method="POST" class="hidden">
                                    @csrf
                                    <input type="hidden" name="gateway" value="{{ $paymentMethod }}">
                                    <input type="hidden" name="order_number" x-ref="gatewayOrderNumber" value="">
                                    <input type="hidden" name="amount" value="{{ number_format($total, 2, '.', '') }}">
                                    <input type="hidden" name="payer_reference" value="{{ $phone }}">
                                    <input type="hidden" name="billing_name" value="{{ $billing['name'] }}">
                                    <input type="hidden" name="billing_email" value="{{ $email }}">
                                    <input type="hidden" name="billing_phone" value="{{ $phone }}">
                                    <input type="hidden" name="billing_address" value="{{ $billing['address_line1'] }}">
                                    <input type="hidden" name="billing_city" value="{{ $billing['city'] }}">
                                    <input type="hidden" name="billing_state" value="{{ $billing['state'] }}">
                                    <input type="hidden" name="billing_postal_code" value="{{ $billing['postal_code'] }}">
                                    <input type="hidden" name="billing_country" value="{{ $billing['country_code'] }}">
                                </form>
                                <button type="button" wire:click="proceedToGatewayPayment" wire:loading.attr="disabled" wire:target="proceedToGatewayPayment"
                                    :disabled="redirecting"
                                    class="w-full bg-primary text-white py-3 rounded-lg font-bold text-base shadow-md hover:bg-primary disabled:opacity-60 disabled:cursor-not-allowed transition-all flex justify-center items-center gap-2 cursor-pointer">
                                    <svg x-show="redirecting" x-cloak class="animate-spin h-5 w-5 text-white" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <svg x-show="!redirecting" wire:loading wire:target="proceedToGatewayPayment" class="animate-spin h-5 w-5 text-white" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span x-show="!redirecting" wire:loading.remove wire:target="proceedToGatewayPayment">{{ __('store.proceed_to_payment') }}</span>
                                    <span x-show="!redirecting" wire:loading wire:target="proceedToGatewayPayment">Preparing Payment...</span>
                                    <span x-show="redirecting" x-cloak>Redirecting to Payment...</span>
                                </button>
                            </div>
                        @endif
                        @error('auth') <p class="text-red-500 text-[11px] leading-tight mt-2">{{ $message }}</p> @enderror

                        <div class="mt-4 flex justify-center items-center text-xs text-gray-400 gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z">
                                </path>
                            </svg>
                            <span>{{ __('store.ssl_secure_checkout') }}</span>
                        </div>
                    </div>
                </div>

            </div>
        @else
            <div class="py-12 sm:py-16 px-4 flex flex-col items-center justify-center min-h-[50vh]">
                <h1 class="text-2xl font-bold text-gray-900 mb-8 text-center">{{ __('store.shopping_cart_checkout') }}</h1>
                <div class="max-w-md w-full bg-white rounded-3xl border border-gray-200/80 p-8 sm:p-10 text-center shadow-lg shadow-gray-100 flex flex-col items-center">
                    <div class="relative mb-6 inline-flex">
                        <div class="absolute inset-0 bg-primary/10 rounded-full animate-ping opacity-20"></div>
                        <div
                            class="relative z-10 flex items-center justify-center w-20 h-20 bg-gray-50 rounded-full text-gray-400 border border-gray-100 shadow-inner">
                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                        </div>
                    </div>
                    <h2 class="text-2xl font-extrabold text-gray-900 mb-2 tracking-tight">{{ __('store.your_cart_is_empty') }}</h2>
                    <p class="text-gray-500 text-sm font-medium leading-relaxed mb-8 max-w-xs">Looks like you haven't added anything to
                        your cart yet. Let's find something amazing for you!</p>
                    <a href="{{ route('store.index') }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center bg-gray-900 hover:bg-black text-white px-8 py-3.5 rounded-xl font-bold text-sm uppercase tracking-wider transition-all duration-200 shadow-md hover:shadow-lg group">
                        <span>{{ __('store.start_shopping') }}</span>
                        <svg class="ml-2 w-4 h-4 transition-transform group-hover:translate-x-1" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6">
                            </path>
                        </svg>
                    </a>
                </div>
            </div>
        @endif

        @if (session()->has('order_success'))
            <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" x-data>
                <div class="bg-white rounded-2xl p-8 max-w-sm w-full text-center shadow-2xl border border-gray-100">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">{{ __('store.order_placed_successfully') }}</h3>
                    <p class="text-gray-600 mb-6">{{ session('order_success') }}</p>
                    <div class="grid grid-cols-1 gap-3">
                        <a href="{{ route('store.index') }}"
                            class="block w-full bg-primary text-white py-2 rounded-lg font-bold hover:bg-primary">{{ __('store.continue_shopping') }}</a>
                        <a href="{{ route('customer.dashboard') }}"
                            class="block w-full border border-gray-200 text-gray-700 py-2 rounded-lg font-semibold hover:bg-gray-50">{{ __('store.visit_home') }}</a>
                    </div>
                </div>
            </div>
        @endif

        <style>
            @keyframes checkoutSectionFocus {
                0% {
                    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
                    border-color: #e5e7eb;
                }
                18% {
                    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.35), 0 10px 25px -5px rgba(59, 130, 246, 0.15);
                    border-color: #3b82f6;
                }
                36% {
                    box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.15);
                    border-color: #93c5fd;
                }
                54% {
                    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.32), 0 10px 25px -5px rgba(59, 130, 246, 0.12);
                    border-color: #3b82f6;
                }
                100% {
                    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
                }
            }
            .checkout-step-focus {
                animation: checkoutSectionFocus 1.8s ease-out forwards;
            }
        </style>

        <script>
            (function () {
                const sectionMap = {
                    delivery: 'checkout-delivery-section',
                    'delivery-details': 'checkout-delivery-details',
                    payment: 'checkout-payment-section',
                };

                window.focusCheckoutStep = function (step) {
                    const targetId = sectionMap[step];
                    if (!targetId) return;

                    setTimeout(() => {
                        const el = document.getElementById(targetId);
                        if (!el) return;

                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        el.classList.remove('checkout-step-focus');
                        void el.offsetWidth;
                        el.classList.add('checkout-step-focus');

                        setTimeout(() => {
                            el.classList.remove('checkout-step-focus');
                        }, 1900);
                    }, 90);
                };

                window.addEventListener('checkout-focus-step', function (event) {
                    const step = event?.detail?.step ?? event?.detail?.[0]?.step;
                    if (step) window.focusCheckoutStep(step);
                });

                @if(session('checkout_focus_step'))
                    document.addEventListener('DOMContentLoaded', function () {
                        window.focusCheckoutStep(@json(session('checkout_focus_step')));
                    });
                @endif
            })();
        </script>
    </div>
</div>
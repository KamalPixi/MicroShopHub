<div class="w-full max-w-lg mx-auto">
    @if($successMessage)
        <div role="status" aria-live="polite" class="rounded-xl p-4 flex items-center gap-3 text-white shadow-sm" style="background: rgba(16, 185, 129, 0.24); border: 1px solid rgba(167, 243, 208, 0.45);">
            <div class="h-9 w-9 rounded-full flex items-center justify-center shrink-0" style="background: rgba(16, 185, 129, 0.38);">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <p class="text-sm font-semibold text-white leading-snug text-left">{{ $successMessage }}</p>
        </div>
    @else
        <form wire:submit.prevent="subscribe" novalidate class="rounded-xl bg-white p-1.5 shadow-md flex flex-col sm:flex-row gap-2">
            <div class="flex-1 min-w-0 flex items-center gap-2 px-3">
                <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                <input
                    type="email"
                    wire:model="email"
                    required
                    autocomplete="email"
                    placeholder="{{ __('store.enter_your_email') }}"
                    aria-label="{{ __('store.enter_your_email') }}"
                    class="w-full min-w-0 bg-transparent py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none"
                >
            </div>
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-lg bg-secondary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-95 disabled:opacity-50 shrink-0 cursor-pointer"
            >
                <span wire:loading.remove wire:target="subscribe">{{ __('store.subscribe') }}</span>
                <span wire:loading wire:target="subscribe">Subscribing...</span>
            </button>
        </form>

        @error('email')
            <div role="alert" class="mt-2.5 inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-white" style="background: rgba(218, 23, 37, 0.35); border: 1px solid rgba(254, 202, 202, 0.35);">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"></path>
                </svg>
                <span>{{ $message }}</span>
            </div>
        @enderror

        @if($errorMessage)
            <div role="alert" class="mt-2.5 inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-white" style="background: rgba(218, 23, 37, 0.35); border: 1px solid rgba(254, 202, 202, 0.35);">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"></path>
                </svg>
                <span>{{ $errorMessage }}</span>
            </div>
        @endif

        <p class="mt-2.5 text-xs" style="color: rgba(255, 255, 255, 0.72);">{{ __('store.no_spam') }}</p>
    @endif
</div>

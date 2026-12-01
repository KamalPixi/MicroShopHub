@php
    $saleProducts = $flashSale->products ?? collect();
    $saleEndsAt = $flashSale->ends_at?->toIso8601String();
@endphp

@if($flashSale && $saleProducts->count() > 0)
<section
    class="mb-8 rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-sm relative group"
    style="border-top: 3px solid var(--color-secondary);"
    x-data="{
        scrollAmount: 260,
        scrollLeft() {
            this.$refs.flashContainer.scrollBy({ left: -this.scrollAmount, behavior: 'smooth' });
        },
        scrollRight() {
            this.$refs.flashContainer.scrollBy({ left: this.scrollAmount, behavior: 'smooth' });
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-secondary shrink-0"></span>
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-gray-900">
                    {{ $flashSale->title }}
                </h2>
            </div>
            @if($flashSale->subtitle)
                <p class="mt-0.5 text-xs text-gray-500">{{ $flashSale->subtitle }}</p>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @if($saleEndsAt)
                <div class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs">
                    <span class="text-gray-500 font-medium">{{ __('store.flash_sale_ends_in') }}</span>
                    <span class="font-bold text-secondary" style="font-variant-numeric: tabular-nums;" data-flash-sale-countdown="{{ $saleEndsAt }}">{{ __('store.loading') }}</span>
                </div>
            @endif

            <a href="{{ route('store.flash-sale') }}" class="text-sm font-semibold text-primary hover:underline whitespace-nowrap">
                {{ __('store.view_all') }} →
            </a>
        </div>
    </div>

    <div class="relative">
        <button
            type="button"
            @click="scrollLeft()"
            class="absolute left-0 top-1/2 -translate-y-1/2 -translate-x-3 z-10 bg-white shadow-md border border-gray-200 rounded-full p-2 text-gray-600 hover:text-primary transition opacity-0 group-hover:opacity-100 hidden md:block"
            aria-label="Scroll Left"
        >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
            </svg>
        </button>

        <div x-ref="flashContainer" class="flex gap-3 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-1 no-scrollbar">
            @foreach($saleProducts as $product)
                @php $saleInfo = $flashSaleMap[$product->id] ?? null; @endphp
                @continue(empty($saleInfo))
                <div class="group/card flex-none w-[200px] snap-start rounded-xl border border-gray-100 bg-white p-3 transition hover:border-gray-200 hover:shadow-md cursor-pointer flex flex-col"
                     role="link"
                     tabindex="0"
                     onclick="if (!event.target.closest('button, a, [wire\\:click]')) window.location='{{ route('store.product.show', $product->slug) }}'"
                     onkeydown="if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('button, a, [wire\\:click]')) { event.preventDefault(); window.location='{{ route('store.product.show', $product->slug) }}'; }">
                    <div class="relative overflow-hidden rounded-lg bg-gray-50" style="height: 156px;">
                        @php
                            $imageUrl = 'https://placehold.co/500x500?text=' . urlencode(__('store.no_image'));
                            if ($product->thumbnail) {
                                $imageUrl = \Illuminate\Support\Str::startsWith($product->thumbnail, ['http://', 'https://'])
                                    ? $product->thumbnail
                                    : \Illuminate\Support\Facades\Storage::url($product->thumbnail);
                            }
                        @endphp
                        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="h-full w-full object-cover transition duration-500 group-hover/card:scale-105">
                        @if($saleInfo['discount_percent'] > 0)
                            <span class="absolute left-2 top-2 rounded-md bg-secondary px-2 py-0.5 text-[11px] font-bold text-white shadow-sm">
                                -{{ $saleInfo['discount_percent'] }}%
                            </span>
                        @endif
                    </div>

                    <div class="pt-2.5 flex-1 flex flex-col">
                        <h3 class="text-sm font-semibold text-gray-900 transition group-hover/card:text-primary leading-snug line-clamp-2">
                            {{ $product->name }}
                        </h3>
                        <div class="mt-auto pt-2.5 flex items-end justify-between gap-2">
                            <div class="flex flex-col leading-tight">
                                @if($product->has_variations && empty($product->price))
                                    <span class="text-[10px] font-semibold uppercase text-gray-500">{{ __('store.from') }}</span>
                                @endif
                                <span class="text-xs text-gray-400 line-through">
                                    {{ $product->currency_symbol }}{{ number_format($saleInfo['original_price'], 2) }}
                                </span>
                                <span class="text-base font-bold text-gray-900">
                                    {{ $product->currency_symbol }}{{ number_format($saleInfo['sale_price'], 2) }}
                                </span>
                            </div>
                            @livewire('store.add-to-cart-button', ['productId' => $product->id], key('flash-sale-'.$product->id))
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <button
            type="button"
            @click="scrollRight()"
            class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-3 z-10 bg-white shadow-md border border-gray-200 rounded-full p-2 text-gray-600 hover:text-primary transition opacity-0 group-hover:opacity-100 hidden md:block"
            aria-label="Scroll Right"
        >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
        </button>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-flash-sale-countdown]').forEach((node) => {
            const endsAt = new Date(node.dataset.flashSaleCountdown);
            const pad = (value) => String(value).padStart(2, '0');

            const tick = () => {
                const diff = endsAt.getTime() - Date.now();

                if (diff <= 0) {
                    node.textContent = @js(__('store.ended'));
                    return;
                }

                const totalSeconds = Math.floor(diff / 1000);
                const days = Math.floor(totalSeconds / 86400);
                const hours = Math.floor((totalSeconds % 86400) / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;

                node.textContent = days > 0
                    ? `${days}d ${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`
                    : `${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`;
            };

            tick();
            window.setInterval(tick, 1000);
        });
    });
</script>
@endif

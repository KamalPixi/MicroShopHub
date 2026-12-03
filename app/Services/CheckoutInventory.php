<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

final class CheckoutInventory
{
    public function __construct(private FlashSaleService $sales) {}

    public function price(array $cart): array
    {
        $sale = $this->sales->currentSale();
        ksort($cart, SORT_NATURAL);

        foreach ($cart as $key => &$item) {
            [$productId, $option] = array_pad(explode('-', (string) $key, 2), 2, null);
            $product = Product::where('status', true)->lockForUpdate()->find($productId);
            $variation = $product?->has_variations && ctype_digit((string) $option)
                ? $product->variations()->lockForUpdate()->find($option)
                : null;
            $stockItem = $variation ?? $product;
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if (! $product || ($product->has_variations && ! $variation) || ! $quantity || $stockItem->stock < $quantity) {
                throw ValidationException::withMessages(['cart' => 'Some items are unavailable in the requested quantity. Update your cart to continue.']);
            }

            $base = $stockItem->price;
            if (! is_numeric($base) || $base < 0) {
                throw ValidationException::withMessages(['cart' => 'An item no longer has a valid price.']);
            }

            $salePrice = $sale ? $this->sales->salePriceForProduct($product, $sale, (float) $base) : null;
            $item['price'] = Money::decimal(Money::cents($salePrice ?? $base));
            $item['name'] = $product->name;
            $item['sku'] = $variation?->sku ?? $product->sku;
            $item['product_id'] = $product->id;
            $item['variation_id'] = $variation?->id;
        }

        return $cart;
    }

    public function reserve(Order $order, array $items): void
    {
        foreach ($items as $item) {
            $stock = $item['variation_id']
                ? ProductVariation::whereKey($item['variation_id'])
                : Product::whereKey($item['product_id']);

            if (! $stock->where('stock', '>=', $item['quantity'])->decrement('stock', $item['quantity'])) {
                throw ValidationException::withMessages(['cart' => 'Stock changed during checkout. Update your cart to continue.']);
            }

            $order->items()->create([
                'product_id' => $item['product_id'],
                'product_variation_id' => $item['variation_id'],
                'name' => $item['name'],
                'sku' => $item['sku'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'attributes' => $item['attributes'] ?? [],
            ]);
        }
    }

    public function release(Order $order): void
    {
        foreach ($order->items()->orderBy('product_id')->orderBy('product_variation_id')->get() as $item) {
            $stock = $item->product_variation_id
                ? ProductVariation::whereKey($item->product_variation_id)
                : Product::whereKey($item->product_id);

            $stock->increment('stock', $item->quantity);
        }
    }
}

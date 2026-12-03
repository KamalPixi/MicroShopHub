<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // Catalog IDs identify what was sold even if the catalog record is deleted.
            $table->dropForeign(['product_id']);
            $table->dropForeign(['product_variation_id']);
            $table->string('name')->default('Deleted Product');
            $table->string('sku')->nullable();
        });

        DB::table('order_items')->select(['id', 'product_id'])->chunkById(500, function ($items) {
            $products = DB::table('products')->whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');

            foreach ($items as $item) {
                if ($product = $products->get($item->product_id)) {
                    DB::table('order_items')->where('id', $item->id)->update([
                        'name' => $product->name,
                        'sku' => $product->sku,
                    ]);
                }
            }
        });

        Schema::table('orders', fn (Blueprint $table) => $table->uuid('checkout_token')->nullable()->unique());

        Schema::table('payments', function (Blueprint $table) {
            $table->unique('order_id');
            $table->string('method')->nullable();
            $table->string('checkout_reference')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->unique(['method', 'transaction_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('reference', 128)->nullable();
            $table->unique(['order_id', 'type', 'reference']);
        });
    }

    public function down(): void
    {
        if (DB::table('order_items')->whereNotExists(fn ($query) => $query->selectRaw('1')
            ->from('products')->whereColumn('products.id', 'order_items.product_id'))->exists()
            || DB::table('order_items')->whereNotNull('product_variation_id')->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('product_variations')->whereColumn('product_variations.id', 'order_items.product_variation_id'))->exists()) {
            throw new RuntimeException('Cannot restore catalog foreign keys while historical items reference deleted catalog records.');
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['order_id', 'type', 'reference']);
            $table->dropColumn('reference');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['checkout_token']);
            $table->dropColumn('checkout_token');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['method', 'transaction_id']);
            $table->dropUnique(['checkout_reference']);
            $table->dropUnique(['order_id']);
            $table->dropColumn(['method', 'checkout_reference', 'checkout_url']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['name', 'sku']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('product_variation_id')->references('id')->on('product_variations')->nullOnDelete();
        });
    }
};

<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\FlashSale;
use App\Models\Product;
use Illuminate\Database\Seeder;

class FlashSaleSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = Admin::query()->value('id');

        $flashSale = FlashSale::updateOrCreate(
            ['title' => 'TechParisien Flash Deals'],
            [
                'subtitle' => 'Limited-time savings on top laptops, GPUs, audio & drones',
                'description' => 'Save 20% on hand-picked flagship tech while the countdown lasts.',
                'sale_type' => 'percentage',
                'sale_value' => 20.00,
                'starts_at' => now()->subHours(2),
                'ends_at' => now()->addDays(7),
                'active' => true,
                'created_by' => $adminId,
            ]
        );

        $productIds = Product::query()
            ->whereIn('sku', [
                'TP-LAP-002',
                'TP-MOB-005',
                'TP-GPU-011',
                'TP-KBD-015',
                'TP-AUD-017',
                'TP-DRN-020',
            ])
            ->pluck('id')
            ->all();

        if (! empty($productIds)) {
            $flashSale->products()->sync($productIds);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAppInstalled;
use App\Livewire\Admin\Settings;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SocialSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_share_settings_appear_in_the_storefront_preview(): void
    {
        $disk = Storage::fake('media');

        Livewire::test(Settings::class)
            ->set('settings.social_title', 'Share our shop')
            ->set('settings.social_description', 'Discover our collection.')
            ->upload('socialImage', [UploadedFile::fake()->image('preview.jpg', 1200, 630)])
            ->call('saveSeo')
            ->assertHasNoErrors();

        $image = Setting::where('key', 'social_image')->value('value');
        $disk->assertExists($image);
        $this->withoutMiddleware(EnsureAppInstalled::class)->get('/?utm_source=social')->assertOk()
            ->assertSee('property="og:title" content="Share our shop"', false)
            ->assertSee('property="og:description" content="Discover our collection."', false)
            ->assertSee('property="og:url" content="'.url('/').'"', false)
            ->assertSee('property="og:image" content="'.url($disk->url($image)).'"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
    }

    public function test_product_links_use_product_details(): void
    {
        $product = Product::create([
            'name' => 'Coffee Cup',
            'slug' => 'coffee-cup',
            'description' => '<p>A ceramic cup.</p>',
            'thumbnail' => 'images/products/cup.jpg',
            'price' => 10,
            'stock' => 5,
            'status' => true,
        ]);

        $this->withoutMiddleware(EnsureAppInstalled::class)->get(route('store.product.show', $product->slug))->assertOk()
            ->assertSee('property="og:title" content="Coffee Cup"', false)
            ->assertSee('property="og:description" content="A ceramic cup."', false)
            ->assertSee('property="og:image" content="'.url(Storage::disk('media')->url($product->thumbnail)).'"', false);
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_image_dialog_exposes_all_actions_and_can_save_a_cropped_thumbnail(): void
    {
        config(['filesystems.default' => 'local', 'livewire.temporary_file_upload.disk' => 'local']);
        Storage::fake('public');

        Livewire::test(Categories::class)
            ->assertSee('Edit Category Image')
            ->assertSee('Crop & Use')
            ->assertSee('Use Original')
            ->assertSee('Cancel')
            ->set('name', 'Baked Goods')
            ->upload('thumbnail', [UploadedFile::fake()->image('category-thumbnail.jpg', 800, 450)])
            ->assertHasNoErrors()
            ->assertSee('New (Ready to Save)')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('slug', 'baked-goods')->firstOrFail();
        Storage::disk('public')->assertExists($category->thumbnail);
    }
}

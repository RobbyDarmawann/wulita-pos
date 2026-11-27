<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesImages;
use Tests\TestCase;

class ImageUploadTest extends TestCase
{
    use MakesImages;
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->pemilik()->create();
        Category::factory()->create();
    }

    public function test_svg_file_is_rejected(): void
    {
        // SVG ditolak oleh aturan Livewire temporary upload (mimes) saat set.
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Test SVG')
            ->set('form.image', $this->makeSvgFile())
            ->assertHasErrors('form.image');
    }

    public function test_php_file_is_rejected(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Test PHP')
            ->set('form.image', $this->makePhpFile())
            ->assertHasErrors('form.image');
    }

    public function test_text_disguised_as_jpg_is_rejected(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Test Text')
            ->set('form.image', $this->makeTextAsJpg())
            ->assertHasErrors('form.image');
    }

    public function test_oversized_image_is_rejected(): void
    {
        // File > 2048 KB ditolak oleh aturan Livewire temporary upload (max:2048) saat set.
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Test Besar')
            ->set('form.image', $this->makeOversizedImage())
            ->assertHasErrors('form.image');
    }

    public function test_valid_jpg_is_accepted(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Test Valid')
            ->set('form.image', $this->makeValidJpg())
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Test Valid')->first();
        $this->assertNotNull($category->image);
    }
}

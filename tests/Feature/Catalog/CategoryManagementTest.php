<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->pemilik()->create();
    }

    public function test_owner_can_view_categories_page(): void
    {
        $this->actingAs($this->owner)
            ->get(route('pemilik.kategori'))
            ->assertOk();
    }

    public function test_owner_can_create_category(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Gelang')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Gelang', 'slug' => 'gelang']);
    }

    public function test_category_name_is_required(): void
    {
        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', '')
            ->call('save')
            ->assertHasErrors(['form.name' => 'required']);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Kalung']);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Kalung')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique']);
    }

    public function test_owner_can_update_category(): void
    {
        $category = Category::factory()->create(['name' => 'Gelang']);

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->call('edit', $category->id)
            ->set('form.name', 'Gelang Manik')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Gelang Manik']);
    }

    public function test_owner_can_delete_category(): void
    {
        $category = Category::factory()->create();

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->call('confirmDelete', $category->id)
            ->call('delete');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_owner_can_upload_category_image(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->owner)
            ->test(\App\Livewire\Management\Categories\Index::class)
            ->set('form.name', 'Anting')
            ->set('form.image', UploadedFile::fake()->image('anting.jpg', 200, 200))
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Anting')->first();
        $this->assertNotNull($category->image);
        Storage::disk('public')->assertExists($category->image);
    }
}

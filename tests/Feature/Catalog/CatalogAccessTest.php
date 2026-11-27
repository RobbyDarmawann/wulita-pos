<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_cannot_access_categories_page(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get(route('pemilik.kategori'))
            ->assertForbidden();
    }

    public function test_kasir_cannot_access_products_page(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get(route('pemilik.produk'))
            ->assertForbidden();
    }

    public function test_kasir_cannot_access_add_product_page(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->get(route('pemilik.produk.tambah'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('pemilik.kategori'))
            ->assertRedirect(route('login'));

        $this->get(route('pemilik.produk'))
            ->assertRedirect(route('login'));
    }

    public function test_inactive_owner_is_denied(): void
    {
        $inactive = User::factory()->pemilik()->inactive()->create();

        $this->actingAs($inactive)
            ->get(route('pemilik.kategori'))
            ->assertForbidden();
    }
}

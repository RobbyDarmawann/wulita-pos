<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_displays_public_catalog_for_guest(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Katalog Produk')
            ->assertSee('Masuk')
            ->assertSee('Daftar');
    }
}

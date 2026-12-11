<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_catalog_render_active_products(): void
    {
        $category = Category::factory()->create(['name' => 'Keyboards', 'slug' => 'keyboards']);
        $activeProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Neuron MK-75 Keyboard',
            'is_featured' => true,
            'is_active' => true,
        ]);
        $inactiveProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Hidden Draft Gear',
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('NEURON SHOP')
            ->assertSee('Neuron MK-75 Keyboard')
            ->assertDontSee('Hidden Draft Gear');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Neuron MK-75 Keyboard')
            ->assertDontSee('Hidden Draft Gear')
            ->assertSee('aria-label="Tambah ke Keranjang"', false)
            ->assertDontSee('+ BELI')
            ->assertSee('aria-label="Navigasi Mobile"', false)
            ->assertSee('rounded-2xl', false);

        $this->get(route('catalog.show', $activeProduct))
            ->assertOk()
            ->assertSee('Neuron MK-75 Keyboard')
            ->assertSee('aria-label="Tambah ke Keranjang"', false)
            ->assertDontSee('+ MASUK KERANJANG');

        $this->get(route('catalog.show', $inactiveProduct))
            ->assertNotFound();
    }

    public function test_uploaded_product_image_uses_a_host_relative_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/fixture.webp', 'image');

        $product = Product::factory()->create([
            'image_path' => 'products/fixture.webp',
        ]);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee("activeImage: '/storage/products/fixture.webp'", false)
            ->assertDontSee('localhost:8000/storage/products/fixture.webp');
    }

    public function test_local_proxy_forwarded_https_is_used_for_asset_urls(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('href="https://localhost:8000/build/assets/', false);
    }

    public function test_untrusted_proxy_cannot_set_the_generated_asset_scheme(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->get('/', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('href="http://localhost:8000/build/assets/', false)
            ->assertDontSee('href="https://localhost:8000/build/assets/', false);
    }

    public function test_catalog_filters_and_live_search_work(): void
    {
        $catA = Category::factory()->create(['name' => 'Cyberdecks', 'slug' => 'cyberdecks']);
        $catB = Category::factory()->create(['name' => 'Audio', 'slug' => 'audio']);

        Product::factory()->create([
            'category_id' => $catA->id,
            'name' => 'Terminal-99 Cyberdeck',
            'sku' => 'NRN-CD-099',
            'price' => 2500000,
            'sale_price' => 2000000,
            'stock' => 5,
        ]);

        Product::factory()->create([
            'category_id' => $catB->id,
            'name' => 'KuroTone Headphone',
            'sku' => 'NRN-AU-400',
            'price' => 800000,
            'sale_price' => null,
            'stock' => 0,
        ]);

        $this->get(route('catalog.index', ['category' => 'cyberdecks', 'in_stock' => 1, 'promo' => 1]))
            ->assertOk()
            ->assertSee('Terminal-99 Cyberdeck')
            ->assertDontSee('KuroTone Headphone');

        $this->getJson(route('catalog.search', ['q' => 'Terminal']))
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.sku', 'NRN-CD-099');
    }

    public function test_authenticated_user_can_submit_product_review(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
            ->post(route('catalog.review', $product), [
                'rating' => 5,
                'title' => 'Mantap sekali',
                'comment' => 'Kualitas tinta dan build solid banget!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_reviews', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'rating' => 5,
        ]);
    }

    public function test_customer_cannot_submit_review_for_inactive_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['is_active' => false]);

        $this->actingAs($user)
            ->post(route('catalog.review', $product), [
                'rating' => 5,
                'title' => 'Tidak tersedia',
                'comment' => 'Produk ini tidak boleh diulas.',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('product_reviews', [
            'product_id' => $product->id,
            'user_id' => $user->id,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededRoutesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seeded_storefront_customer_and_admin_routes_render_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@neuronshop.test')->firstOrFail();
        $customer = User::query()->where('email', 'cichan@neuronshop.test')->firstOrFail();
        $product = Product::query()->firstOrFail();
        $category = Category::query()->firstOrFail();
        $order = Order::query()->firstOrFail();

        // Public routes
        $this->get(route('home'))->assertOk()->assertSee('NEURON SHOP');
        $this->get(route('catalog.index'))->assertOk()->assertSee($product->name);
        $this->get(route('catalog.show', $product))->assertOk()->assertSee($product->sku);
        $this->get(route('cart.index'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        // Customer routes
        $this->actingAs($customer)->get(route('account.edit'))->assertOk()->assertSee($customer->name);
        $this->actingAs($customer)->get(route('wishlist.index'))->assertOk();
        $this->actingAs($customer)->get(route('orders.index'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee($order->order_number);
        $this->actingAs($customer)->get(route('orders.invoice', $order))->assertOk()->assertSee('OFFICIAL COMIC INVOICE');

        // Admin routes
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('DASHBOARD OVERVIEW');
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()->assertSee($product->name);
        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.products.edit', $product))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()->assertSee($category->name);
        $this->actingAs($admin)->get(route('admin.categories.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.categories.edit', $category))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($customer->email);
        $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk()->assertSee('NEURON10');
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('NEURON SHOP');
    }
}

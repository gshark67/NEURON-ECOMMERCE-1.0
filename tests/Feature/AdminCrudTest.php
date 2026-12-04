<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVQI12P8//8/AwMDEwMDAwMDAwAkBgMBvR7jugAAAABJRU5ErkJggg==';

    public function test_admin_cannot_save_invalid_coupon_updates(): void
    {
        $admin = User::factory()->admin()->create();
        $coupon = Coupon::factory()->create([
            'code' => 'SAVE20',
            'type' => 'percent',
            'value' => 20,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.coupons.index'))
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'SAVE20',
                'type' => 'percent',
                'value' => 150,
                'min_order' => 100000,
                'max_uses' => 10,
                'is_active' => '1',
                'expires_at' => '2027-12-31 23:59:59',
            ])
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHasErrors('value');

        $this->assertSame(20, $coupon->fresh()->value);
    }

    public function test_admin_can_update_coupon_expiry(): void
    {
        $admin = User::factory()->admin()->create();
        $coupon = Coupon::factory()->create([
            'code' => 'SAVE20',
            'type' => 'fixed',
            'value' => 20000,
            'expires_at' => null,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.coupons.update', $coupon), [
                'code' => 'SAVE20',
                'type' => 'fixed',
                'value' => 25000,
                'min_order' => 100000,
                'max_uses' => 10,
                'is_active' => '1',
                'expires_at' => '2027-12-31 23:59:59',
            ])
            ->assertRedirect();

        $this->assertSame('2027-12-31 23:59:59', $coupon->fresh()->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_manage_products_categories_orders_users_coupons_and_settings(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Keyboards']);

        // Dashboard
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // Create Product with compressed image
        $image = UploadedFile::fake()->createWithContent('kb.png', base64_decode(self::TINY_PNG_B64));
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'CyberKey 65',
            'sku' => 'NRN-CK-065',
            'summary' => 'Compact mechanical keyboard',
            'description' => 'Full gasket mechanical keyboard with manga keycaps.',
            'price' => 950000,
            'sale_price' => 850000,
            'stock' => 15,
            'badge' => 'NEW!',
            'spec_keys' => ['Layout', 'Switch'],
            'spec_values' => ['65%', 'Tactile Ink'],
            'image' => $image,
            'is_active' => '1',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'NRN-CK-065')->firstOrFail();
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertNotFalse(getimagesize(Storage::disk('public')->path($product->image_path)));

        // Cannot delete category while product exists
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Update Order status to cancelled restores stock
        $order = Order::query()->create([
            'order_number' => 'NRN-20261201-TEST',
            'user_id' => $customer->id,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
            'shipping_method' => 'regular',
            'shipping_cost' => 20000,
            'subtotal' => 850000,
            'discount_amount' => 0,
            'total' => 870000,
            'recipient_name' => 'Customer',
            'recipient_phone' => '08123456',
            'shipping_address' => 'Jl. Test 1',
            'shipping_city' => 'Jakarta',
            'shipping_postal_code' => '12345',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => 850000,
            'quantity' => 2,
            'line_total' => 1700000,
        ]);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'status' => 'cancelled',
            'tracking_number' => '',
        ])->assertRedirect();
        $this->assertSame(17, $product->fresh()->stock);

        // Admin cannot demote self
        $this->actingAs($admin)->patch(route('admin.users.update', $admin), [
            'role' => 'customer',
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertSame('admin', $admin->fresh()->role);

        // Coupons CRUD
        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'ADMIN20',
            'type' => 'percent',
            'value' => 20,
            'min_order' => 100000,
            'max_uses' => 50,
        ])->assertRedirect();
        $coupon = Coupon::query()->where('code', 'ADMIN20')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.coupons.destroy', $coupon))->assertRedirect();
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);

        // Store settings
        StoreSetting::query()->create(['key' => 'store_name', 'value' => 'NEURON SHOP', 'label' => 'Store Name', 'group' => 'general']);
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => ['store_name' => 'NEURON MEGA SHOP'],
        ])->assertRedirect();
        $this->assertSame('NEURON MEGA SHOP', StoreSetting::getValue('store_name'));
    }
}

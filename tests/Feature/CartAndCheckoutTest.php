<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVQI12P8//8/AwMDEwMDAwMDAwAkBgMBvR7jugAAAABJRU5ErkJggg==';

    public function test_cart_item_is_removed_when_product_stock_becomes_zero(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 300000,
            'sale_price' => null,
            'stock' => 2,
        ]);

        $this->actingAs($user)->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $cartItem = $user->cartItems()->firstOrFail();
        $product->update(['stock' => 0]);

        $this->actingAs($user)
            ->patch(route('cart.update', $cartItem), ['quantity' => 1])
            ->assertRedirect();

        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_guest_cart_merges_on_login_and_checkout_creates_order(): void
    {
        $product = Product::factory()->create([
            'price' => 500000,
            'sale_price' => null,
            'stock' => 10,
        ]);

        Coupon::factory()->create([
            'code' => 'NEURON10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 100000,
        ]);

        // Guest adds to cart
        $cartResponse = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $sessionCookieName = config('session.cookie');
        $sessionCookie = $cartResponse->getCookie($sessionCookieName, false);

        $user = User::factory()->create(['password' => bcrypt('secret123')]);

        $this->withUnencryptedCookie($sessionCookieName, $sessionCookie->getValue())
            ->post(route('login.submit'), [
                'email' => $user->email,
                'password' => 'secret123',
            ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Validate coupon endpoint
        $this->postJson(route('cart.coupon'), ['code' => 'NEURON10'])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount', 100000);

        // Place order
        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'recipient_name' => 'Cichan Test',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jl. Komik Manga No. 10',
            'shipping_city' => 'Jakarta',
            'shipping_postal_code' => '12345',
            'shipping_method' => 'regular',
            'payment_method' => 'bank_transfer',
            'coupon_code' => 'NEURON10',
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order));

        // Subtotal 1,000,000 + Shipping 20,000 - Discount 100,000 = 920,000
        $this->assertSame(920000, $order->total);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(0, $user->cartItems()->count());
    }

    public function test_customer_can_upload_payment_proof_and_cancel_pending_order(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create(['price' => 300000, 'sale_price' => null, 'stock' => 5]);

        $this->actingAs($user)->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->post(route('checkout.store'), [
            'recipient_name' => 'Cichan',
            'recipient_phone' => '08123456789',
            'shipping_address' => 'Jl. Akihabara 99',
            'shipping_city' => 'Bandung',
            'shipping_postal_code' => '40111',
            'shipping_method' => 'regular',
            'payment_method' => 'bank_transfer',
        ]);

        $order = Order::query()->firstOrFail();
        $this->assertSame(3, $product->fresh()->stock);

        // Other user cannot view order
        $this->actingAs($otherUser)->get(route('orders.show', $order))->assertForbidden();

        // Cancel pending order restores stock
        $this->actingAs($user)->post(route('orders.cancel', $order))->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stock);

        // New order + payment proof upload
        $this->actingAs($user)->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.store'), [
            'recipient_name' => 'Cichan',
            'recipient_phone' => '08123456789',
            'shipping_address' => 'Jl. Akihabara 99',
            'shipping_city' => 'Bandung',
            'shipping_postal_code' => '40111',
            'shipping_method' => 'regular',
            'payment_method' => 'qris',
        ]);

        $paidOrder = Order::query()->latest('id')->firstOrFail();
        $proofFile = UploadedFile::fake()->createWithContent('proof.png', base64_decode(self::TINY_PNG_B64));

        $this->actingAs($user)
            ->post(route('orders.proof', $paidOrder), ['payment_proof' => $proofFile])
            ->assertRedirect();

        $paidOrder->refresh();
        $this->assertSame('paid', $paidOrder->status);
        $this->assertNotNull($paidOrder->payment_proof_path);
        Storage::disk('public')->assertExists($paidOrder->payment_proof_path);
        $this->assertNotFalse(getimagesize(Storage::disk('public')->path($paidOrder->payment_proof_path)));
    }
}

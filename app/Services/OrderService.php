<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly CartService $cartService) {}

    public function resolveShippingCost(string $shippingMethod, int $subtotal): int
    {
        if ($subtotal >= 2000000 && $shippingMethod === 'regular') {
            return 0;
        }

        return match ($shippingMethod) {
            'express' => (int) StoreSetting::getValue('shipping_express_cost', '40000'),
            'instant' => (int) StoreSetting::getValue('shipping_instant_cost', '65000'),
            default => (int) StoreSetting::getValue('shipping_regular_cost', '20000'),
        };
    }

    /**
     * @param  array{
     *   recipient_name: string,
     *   recipient_phone: string,
     *   shipping_address: string,
     *   shipping_city: string,
     *   shipping_postal_code: string,
     *   shipping_method: string,
     *   payment_method: string,
     *   coupon_code?: ?string,
     *   notes?: ?string
     * }  $payload
     */
    public function placeOrder(User $user, array $payload): Order
    {
        return DB::transaction(function () use ($user, $payload): Order {
            $cartItems = $this->cartService->getItems();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang belanja kamu masih kosong.',
                ]);
            }

            $subtotal = 0;
            $preparedLines = [];

            foreach ($cartItems as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);
                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu produk di keranjang sudah tidak tersedia.',
                    ]);
                }

                if ($product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tersisa {$product->stock} unit.",
                    ]);
                }

                $unitPrice = $product->effectivePrice();
                $lineTotal = $unitPrice * $item->quantity;
                $subtotal += $lineTotal;

                $preparedLines[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $discountAmount = 0;
            $appliedCouponCode = null;

            if (! empty($payload['coupon_code'])) {
                $couponCode = strtoupper(trim((string) $payload['coupon_code']));
                $coupon = Coupon::query()->lockForUpdate()->where('code', $couponCode)->first();

                if (! $coupon || ! $coupon->isValidForSubtotal($subtotal)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => 'Kode kupon tidak valid atau belum memenuhi minimal belanja.',
                    ]);
                }

                $discountAmount = $coupon->calculateDiscount($subtotal);
                $appliedCouponCode = $coupon->code;
                $coupon->increment('used_count');
            }

            $shippingCost = $this->resolveShippingCost($payload['shipping_method'], $subtotal);
            $total = max(0, $subtotal + $shippingCost - $discountAmount);

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'status' => 'pending',
                'payment_method' => $payload['payment_method'],
                'shipping_method' => $payload['shipping_method'],
                'shipping_cost' => $shippingCost,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'coupon_code' => $appliedCouponCode,
                'total' => $total,
                'recipient_name' => $payload['recipient_name'],
                'recipient_phone' => $payload['recipient_phone'],
                'shipping_address' => $payload['shipping_address'],
                'shipping_city' => $payload['shipping_city'],
                'shipping_postal_code' => $payload['shipping_postal_code'],
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($preparedLines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_image' => $product->image_path,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $product->decrement('stock', $line['quantity']);
                $product->increment('sold_count', $line['quantity']);
            }

            $this->cartService->clearCurrentCart();

            return $order->load('items');
        });
    }

    public function updateStatus(Order $order, string $newStatus, ?string $trackingNumber = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $trackingNumber): Order {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $previousStatus = $lockedOrder->status;

            if ($newStatus === 'cancelled' && $previousStatus !== 'cancelled') {
                $this->restoreStockForOrder($lockedOrder);
            } elseif ($previousStatus === 'cancelled' && $newStatus !== 'cancelled') {
                $this->deductStockForOrder($lockedOrder);
            }

            $updateData = ['status' => $newStatus];
            if ($trackingNumber !== null) {
                $updateData['tracking_number'] = trim($trackingNumber) !== '' ? trim($trackingNumber) : null;
            }
            if (in_array($newStatus, ['paid', 'processing', 'shipped', 'completed'], true) && $lockedOrder->paid_at === null) {
                $updateData['paid_at'] = now();
            }

            $lockedOrder->update($updateData);

            return $lockedOrder->fresh('items');
        });
    }

    private function restoreStockForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }
            $product = Product::query()->withTrashed()->lockForUpdate()->find($item->product_id);
            if ($product) {
                $product->increment('stock', $item->quantity);
                $newSold = max(0, $product->sold_count - $item->quantity);
                $product->update(['sold_count' => $newSold]);
            }
        }
    }

    private function deductStockForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }
            $product = Product::query()->lockForUpdate()->find($item->product_id);
            if (! $product || $product->stock < $item->quantity) {
                throw ValidationException::withMessages([
                    'status' => "Stok produk {$item->product_name} tidak mencukupi untuk mengaktifkan ulang pesanan.",
                ]);
            }
            $product->decrement('stock', $item->quantity);
            $product->increment('sold_count', $item->quantity);
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $candidate = 'NRN-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}

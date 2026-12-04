<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /**
     * @return Collection<int, CartItem>
     */
    public function getItems(): Collection
    {
        $query = CartItem::query()
            ->with(['product.category'])
            ->whereHas('product', fn ($q) => $q->where('is_active', true));

        if (Auth::check()) {
            $query->where('user_id', Auth::id());
        } else {
            $query->whereNull('user_id')->where('session_id', session()->getId());
        }

        return $query->orderByDesc('id')->get();
    }

    public function getTotalQuantity(): int
    {
        return (int) $this->getItems()->sum('quantity');
    }

    public function getSubtotal(): int
    {
        return (int) $this->getItems()->sum(fn (CartItem $item): int => $item->lineTotal());
    }

    public function addProduct(Product $product, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);
        $maxStock = max(0, $product->stock);

        $attributes = Auth::check()
            ? ['user_id' => Auth::id(), 'product_id' => $product->id]
            : ['user_id' => null, 'session_id' => session()->getId(), 'product_id' => $product->id];

        $existing = CartItem::query()->where($attributes)->first();

        if ($existing) {
            $newQty = min($maxStock, $existing->quantity + $quantity);
            $existing->update(['quantity' => max(1, $newQty)]);

            return $existing->fresh();
        }

        return CartItem::query()->create([
            'user_id' => Auth::id(),
            'session_id' => Auth::check() ? null : session()->getId(),
            'product_id' => $product->id,
            'quantity' => min($maxStock, $quantity),
        ]);
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $product = $item->product;
        if (! $product || ! $product->is_active || $product->stock < 1) {
            $item->delete();

            return;
        }

        $maxStock = $product->stock;
        $item->update(['quantity' => min($maxStock, $quantity)]);
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    public function clearCurrentCart(): void
    {
        if (Auth::check()) {
            CartItem::query()->where('user_id', Auth::id())->delete();

            return;
        }

        CartItem::query()
            ->whereNull('user_id')
            ->where('session_id', session()->getId())
            ->delete();
    }

    public function mergeSessionCartToUser(string $sessionId, User $user): void
    {
        $guestItems = CartItem::query()
            ->with('product')
            ->whereNull('user_id')
            ->where('session_id', $sessionId)
            ->get();

        foreach ($guestItems as $guestItem) {
            if (! $guestItem->product || ! $guestItem->product->is_active || $guestItem->product->stock < 1) {
                $guestItem->delete();

                continue;
            }

            $userItem = CartItem::query()
                ->where('user_id', $user->id)
                ->where('product_id', $guestItem->product_id)
                ->first();

            if ($userItem) {
                $mergedQty = min($guestItem->product->stock, $userItem->quantity + $guestItem->quantity);
                $userItem->update(['quantity' => max(1, $mergedQty)]);
                $guestItem->delete();
            } else {
                $guestItem->update([
                    'user_id' => $user->id,
                    'session_id' => null,
                    'quantity' => min($guestItem->product->stock, $guestItem->quantity),
                ]);
            }
        }
    }

    public function ownsItem(CartItem $item): bool
    {
        if (Auth::check()) {
            return (int) $item->user_id === (int) Auth::id();
        }

        return $item->user_id === null && $item->session_id === session()->getId();
    }
}

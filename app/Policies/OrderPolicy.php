<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || (int) $order->user_id === (int) $user->id;
    }

    public function update(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }

    public function uploadProof(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id
            && in_array($order->status, ['pending', 'paid'], true);
    }

    public function cancel(User $user, Order $order): bool
    {
        return ($user->isAdmin() || (int) $order->user_id === (int) $user->id)
            && $order->status === 'pending';
    }
}

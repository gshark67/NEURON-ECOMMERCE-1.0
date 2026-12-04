<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'order_number',
    'user_id',
    'status',
    'payment_method',
    'shipping_method',
    'shipping_cost',
    'subtotal',
    'discount_amount',
    'coupon_code',
    'total',
    'recipient_name',
    'recipient_phone',
    'shipping_address',
    'shipping_city',
    'shipping_postal_code',
    'notes',
    'payment_proof_path',
    'tracking_number',
    'paid_at',
])]
class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu Bayar',
        'paid' => 'Sudah Dibayar',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'integer',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            'pending' => 'bg-volt text-ink',
            'paid' => 'bg-cyan-ink text-ink',
            'processing' => 'bg-amber-200 text-ink',
            'shipped' => 'bg-indigo-200 text-ink',
            'completed' => 'bg-emerald-ink text-ink',
            'cancelled' => 'bg-crimson text-white',
            default => 'bg-tone text-ink',
        };
    }

    public function paymentProofUrl(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->payment_proof_path);
    }
}

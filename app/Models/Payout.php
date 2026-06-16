<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    protected $fillable = [
        'seller_id',
        'order_id',
        'amount',
        'stripe_payout_id',
        'status',
        'release_at',
        'paid_at',
    ];

    protected $casts = [
        'release_at' => 'datetime',
        'paid_at'    => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getAmountFormattedAttribute(): string
    {
        return '$' . number_format($this->amount / 100, 2);
    }

    public function getHoldRemainingAttribute(): string
    {
        if ($this->status !== 'on_hold') return '—';
        $diff = now()->diffInDays($this->release_at, false);
        return $diff > 0 ? "{$diff} days" : 'Ready';
    }
}

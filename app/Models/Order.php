<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'buyer_id',
        'seller_id',
        'product_id',
        'quantity',
        'amount',
        'application_fee',
        'seller_amount',
        'stripe_payment_intent_id',
        'stripe_charge_id',
        'stripe_transfer_id',
        'status',
        'payout_released',
        'payout_release_at',
        'payout_released_at',
    ];

    protected $casts = [
        'payout_released'    => 'boolean',
        'payout_release_at'  => 'datetime',
        'payout_released_at' => 'datetime',
    ];

    // Amount helpers (cents → dollars)
    public function getAmountFormattedAttribute(): string
    {
        return '$' . number_format($this->amount / 100, 2);
    }

    public function getFeeFormattedAttribute(): string
    {
        return '$' . number_format($this->application_fee / 100, 2);
    }

    public function getSellerAmountFormattedAttribute(): string
    {
        return '$' . number_format($this->seller_amount / 100, 2);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }
}

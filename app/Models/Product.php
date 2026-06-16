<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = [
        'seller_id', 'name', 'description', 'price',
        'stock', 'image', 'category', 'is_active',
    ];

    protected $casts = [
        'price'     => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}


// ─────────────────────────────────────────
// Paste below content into app/Models/Order.php
// ─────────────────────────────────────────

// namespace App\Models;
//
// class Order extends Model
// {
//     protected $fillable = [
//         'order_number', 'buyer_id', 'seller_id', 'product_id',
//         'quantity', 'amount', 'application_fee', 'seller_amount',
//         'stripe_payment_intent_id', 'stripe_charge_id', 'stripe_transfer_id',
//         'status', 'payout_released', 'payout_release_at', 'payout_released_at',
//     ];
//
//     protected $casts = [
//         'payout_released'    => 'boolean',
//         'payout_release_at'  => 'datetime',
//         'payout_released_at' => 'datetime',
//     ];
//
//     public function buyer()    { return $this->belongsTo(User::class, 'buyer_id'); }
//     public function seller()   { return $this->belongsTo(Seller::class); }
//     public function product()  { return $this->belongsTo(Product::class); }
//     public function payout()   { return $this->hasOne(Payout::class); }
// }

<?php

// ═══════════════════════════════════════════
// app/Models/Seller.php
// ═══════════════════════════════════════════

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seller extends Model
{
    protected $fillable = [
        'user_id',
        'stripe_account_id',
        'stripe_access_token',
        'stripe_refresh_token',
        'stripe_publishable_key',
        'onboarding_status',
        'charges_enabled',
        'payouts_enabled',
        'details_submitted',
        'payout_hold_days',
        'payout_interval',
        'total_earnings',
        'pending_balance',
        'available_balance',
    ];

    protected $casts = [
        'charges_enabled'   => 'boolean',
        'payouts_enabled'   => 'boolean',
        'details_submitted' => 'boolean',
        'total_earnings'    => 'decimal:2',
        'pending_balance'   => 'decimal:2',
        'available_balance' => 'decimal:2',
    ];

    protected $hidden = [
        'stripe_access_token',
        'stripe_refresh_token',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function isConnected(): bool
    {
        return ! empty($this->stripe_account_id) && $this->charges_enabled;
    }
}

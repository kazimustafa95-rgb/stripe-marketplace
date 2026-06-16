<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Seller;
use App\Jobs\ReleasePayout;
use Illuminate\Support\Str;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;
use Illuminate\Support\Facades\Log;

class StripeConnectService
{
    protected StripeClient $stripe;
    protected int $feePct;
    protected int $holdDays;

    public function __construct()
    {
        $this->stripe   = new StripeClient(config('stripe.secret'));
        $this->feePct   = (int) config('stripe.application_fee_percent', 10);
        $this->holdDays = (int) config('stripe.payout_hold_days', 7);
    }

    // ─────────────────────────────────────────────────────────────
    // 1. CONNECT ONBOARDING
    // ─────────────────────────────────────────────────────────────

    /**
     * Build the Stripe Connect OAuth URL to redirect the seller.
     */
    public function getOAuthUrl(int $userId): string
    {
        $params = http_build_query([
            'response_type' => 'code',
            'client_id'     => config('stripe.connect.client_id'),
            'scope'         => 'read_write',
            'redirect_uri'  => route('seller.stripe.callback'),
            'state'         => csrf_token(),
            'stripe_user[email]' => auth()->user()->email,
        ]);

        return "https://connect.stripe.com/express/oauth/authorize?{$params}";
    }

    /**
     * Exchange OAuth code for access token & save to seller record.
     */
    public function handleOAuthCallback(Seller $seller, string $code): void
    {
        $response = $this->stripe->oauth->token([
            'grant_type' => 'authorization_code',
            'code'       => $code,
        ]);

        $seller->update([
            'stripe_account_id'      => $response->stripe_user_id,
            'stripe_access_token'    => $response->access_token,
            'stripe_refresh_token'   => $response->refresh_token,
            'stripe_publishable_key' => $response->stripe_publishable_key,
            'onboarding_status'      => 'connected',
        ]);

        // Immediately sync account capabilities
        $this->syncAccountStatus($seller);

        // Set manual payout schedule (we control when payouts happen)
        $this->setManualPayoutSchedule($seller);
    }

    /**
     * Sync Stripe account status (charges_enabled, payouts_enabled, etc.)
     */
    public function syncAccountStatus(Seller $seller): void
    {
        if (! $seller->stripe_account_id) return;

        try {
            $account = $this->stripe->accounts->retrieve($seller->stripe_account_id);

            $seller->update([
                'charges_enabled'   => $account->charges_enabled,
                'payouts_enabled'   => $account->payouts_enabled,
                'details_submitted' => $account->details_submitted,
                'onboarding_status' => $account->charges_enabled ? 'connected' : 'restricted',
            ]);
        } catch (ApiErrorException $e) {
            Log::error("Stripe account sync failed: {$e->getMessage()}", [
                'seller_id' => $seller->id,
            ]);
        }
    }

    /**
     * Set payout schedule to manual so platform controls timing.
     */
    public function setManualPayoutSchedule(Seller $seller): void
    {
        if (! $seller->stripe_account_id) return;

        $this->stripe->accounts->update($seller->stripe_account_id, [
            'settings' => [
                'payouts' => [
                    'schedule' => ['interval' => 'manual'],
                ],
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // 2. DESTINATION CHARGES + APPLICATION FEE
    // ─────────────────────────────────────────────────────────────

    /**
     * Create a Stripe PaymentIntent using destination charge.
     *
     * The charge lives on the platform account; Stripe automatically
     * transfers (amount - application_fee) to the connected account.
     *
     * @param  int     $amountCents   Total buyer pays (e.g. 10000 = $100.00)
     * @param  Seller  $seller        The connected seller account
     * @param  array   $metadata      Extra metadata for the PaymentIntent
     * @return \Stripe\PaymentIntent
     */
    public function createDestinationCharge(
        int $amountCents,
        Seller $seller,
        array $metadata = []
    ): \Stripe\PaymentIntent {
        $applicationFee = $this->calculateFee($amountCents);

        return $this->stripe->paymentIntents->create([
            'amount'               => $amountCents,
            'currency'             => 'usd',
            'application_fee_amount' => $applicationFee,
            'transfer_data'        => [
                'destination' => $seller->stripe_account_id,
            ],
            'automatic_payment_methods' => ['enabled' => true],
            'metadata'             => array_merge($metadata, [
                'seller_id'          => $seller->id,
                'platform'           => 'MarketPay',
                'payout_hold_days'   => $this->holdDays,
            ]),
        ]);
    }

    /**
     * Calculate platform application fee from total amount.
     */
    public function calculateFee(int $amountCents): int
    {
        return (int) round($amountCents * ($this->feePct / 100));
    }

    /**
     * Calculate seller net amount after fee.
     */
    public function calculateSellerAmount(int $amountCents): int
    {
        return $amountCents - $this->calculateFee($amountCents);
    }

    // ─────────────────────────────────────────────────────────────
    // 3. PAYOUT HOLD MANAGEMENT
    // ─────────────────────────────────────────────────────────────

    /**
     * Schedule a payout release job after the hold period.
     * Called after a payment_intent.succeeded webhook fires.
     */
    public function schedulePayoutRelease(Order $order): void
    {
        $releaseAt = now()->addDays($this->holdDays);

        $payout = $order->payout()->create([
            'seller_id'  => $order->seller_id,
            'amount'     => $order->seller_amount,
            'status'     => 'on_hold',
            'release_at' => $releaseAt,
        ]);

        // Dispatch a queued job that fires after the hold period
        ReleasePayout::dispatch($payout)->delay($releaseAt);

        $order->update([
            'payout_release_at' => $releaseAt,
        ]);
    }

    /**
     * Trigger the actual Stripe payout to the seller's bank.
     * Called by ReleasePayout job when hold expires.
     */
    public function releasePayout(\App\Models\Payout $payout): void
    {
        $seller = $payout->seller;

        if (! $seller->stripe_account_id || ! $seller->payouts_enabled) {
            Log::warning("Cannot release payout — seller not payout-enabled", [
                'payout_id' => $payout->id,
                'seller_id' => $seller->id,
            ]);
            return;
        }

        try {
            $stripePayout = $this->stripe->payouts->create([
                'amount'   => $payout->amount,
                'currency' => 'usd',
                'metadata' => [
                    'payout_id' => $payout->id,
                    'order_id'  => $payout->order_id,
                ],
            ], [
                'stripe_account' => $seller->stripe_account_id,
            ]);

            $payout->update([
                'stripe_payout_id' => $stripePayout->id,
                'status'           => 'paid',
                'paid_at'          => now(),
            ]);

            $payout->order->update([
                'payout_released'    => true,
                'payout_released_at' => now(),
            ]);

            // Update cached balance
            $seller->decrement('pending_balance', $payout->amount);

        } catch (ApiErrorException $e) {
            $payout->update(['status' => 'failed']);
            Log::error("Payout release failed: {$e->getMessage()}", [
                'payout_id' => $payout->id,
            ]);
            throw $e;
        }
    }

    /**
     * Admin can manually release a payout before hold expires.
     */
    public function adminReleasePayout(\App\Models\Payout $payout): void
    {
        $this->releasePayout($payout);
    }

    /**
     * Admin can cancel/extend a hold.
     */
    public function cancelPayout(\App\Models\Payout $payout): void
    {
        $payout->update(['status' => 'cancelled']);
    }

    // ─────────────────────────────────────────────────────────────
    // 4. BALANCE RETRIEVAL
    // ─────────────────────────────────────────────────────────────

    /**
     * Get live balance from Stripe for a seller.
     */
    public function getSellerBalance(Seller $seller): array
    {
        if (! $seller->stripe_account_id) {
            return ['available' => 0, 'pending' => 0];
        }

        $balance = $this->stripe->balance->retrieve([], [
            'stripe_account' => $seller->stripe_account_id,
        ]);

        $available = collect($balance->available)->sum('amount');
        $pending   = collect($balance->pending)->sum('amount');

        return [
            'available' => $available,
            'pending'   => $pending,
        ];
    }
}

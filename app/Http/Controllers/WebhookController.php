<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Seller;
use App\Services\StripeConnectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class WebhookController extends Controller
{
    public function __construct(protected StripeConnectService $stripeService) {}

    /**
     * Handle incoming Stripe webhook.
     * Stripe sends webhooks for both platform and connected account events.
     */
    public function handle(Request $request)
    {
        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret    = config('stripe.webhook.secret');

        // ── 1. Verify webhook signature ──────────────────────────
        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed.');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        Log::info("Stripe webhook received: {$event->type}", ['event_id' => $event->id]);

        // ── 2. Route to handler ───────────────────────────────────
        match ($event->type) {
            'payment_intent.succeeded'      => $this->onPaymentSucceeded($event->data->object),
            'payment_intent.payment_failed' => $this->onPaymentFailed($event->data->object),
            'account.updated'               => $this->onAccountUpdated($event->data->object),
            'payout.paid'                   => $this->onPayoutPaid($event->data->object),
            'payout.failed'                 => $this->onPayoutFailed($event->data->object),
            default                         => null,
        };

        return response()->json(['status' => 'ok']);
    }

    // ─────────────────────────────────────────────────────────────
    // Handlers
    // ─────────────────────────────────────────────────────────────

    /**
     * Payment succeeded → mark order paid + schedule payout hold.
     */
    private function onPaymentSucceeded(object $intent): void
    {
        $order = Order::where('stripe_payment_intent_id', $intent->id)->first();

        if (! $order) {
            Log::warning("PaymentIntent {$intent->id} has no matching order.");
            return;
        }

        // Grab the charge ID from the intent
        $chargeId = $intent->latest_charge ?? null;

        $order->update([
            'status'           => 'paid',
            'stripe_charge_id' => $chargeId,
        ]);

        // Update seller cached stats
        $order->seller->increment('total_earnings', $order->seller_amount);
        $order->seller->increment('pending_balance', $order->seller_amount);

        // Decrement stock
        $order->product->decrement('stock', $order->quantity);

        // Schedule payout after hold period
        $this->stripeService->schedulePayoutRelease($order);

        Log::info("Order #{$order->order_number} paid — payout scheduled for {$order->payout_release_at}");
    }

    /**
     * Payment failed → mark order failed.
     */
    private function onPaymentFailed(object $intent): void
    {
        Order::where('stripe_payment_intent_id', $intent->id)
            ->update(['status' => 'failed']);
    }

    /**
     * Connected account updated → sync their capabilities.
     */
    private function onAccountUpdated(object $account): void
    {
        $seller = Seller::where('stripe_account_id', $account->id)->first();

        if (! $seller) return;

        $seller->update([
            'charges_enabled'   => $account->charges_enabled,
            'payouts_enabled'   => $account->payouts_enabled,
            'details_submitted' => $account->details_submitted,
            'onboarding_status' => $account->charges_enabled ? 'connected' : 'restricted',
        ]);
    }

    /**
     * Payout succeeded → update payout record.
     */
    private function onPayoutPaid(object $stripePayout): void
    {
        \App\Models\Payout::where('stripe_payout_id', $stripePayout->id)
            ->update(['status' => 'paid', 'paid_at' => now()]);
    }

    /**
     * Payout failed → update payout record + alert.
     */
    private function onPayoutFailed(object $stripePayout): void
    {
        \App\Models\Payout::where('stripe_payout_id', $stripePayout->id)
            ->update(['status' => 'failed']);

        Log::error("Stripe payout failed: {$stripePayout->id}");
    }
}

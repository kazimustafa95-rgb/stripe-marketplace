<?php

namespace App\Http\Controllers;

use App\Services\StripeConnectService;
use Illuminate\Http\Request;

class StripeConnectController extends Controller
{
    public function __construct(protected StripeConnectService $stripe) {}

    /**
     * Redirect seller to Stripe Connect Express onboarding.
     */
    public function redirect(Request $request)
    {
        $seller = auth()->user()->seller;

        if (! $seller) {
            return redirect()->route('seller.dashboard')
                ->with('error', 'Please complete your seller profile first.');
        }

        if ($seller->onboarding_status === 'connected' && $seller->charges_enabled) {
            return redirect()->route('seller.dashboard')
                ->with('info', 'Your Stripe account is already connected.');
        }

        return redirect($this->stripe->getOAuthUrl(auth()->id()));
    }

    /**
     * Handle Stripe OAuth callback.
     */
    public function callback(Request $request)
    {
        // Verify CSRF state
        if ($request->state !== csrf_token()) {
            return redirect()->route('seller.dashboard')
                ->with('error', 'Invalid state. Please try connecting again.');
        }

        if ($request->has('error')) {
            return redirect()->route('seller.dashboard')
                ->with('error', 'Stripe connection was declined: ' . $request->error_description);
        }

        $seller = auth()->user()->seller;

        try {
            $this->stripe->handleOAuthCallback($seller, $request->code);

            return redirect()->route('seller.dashboard')
                ->with('success', '🎉 Your Stripe account is connected! You can now receive payments.');

        } catch (\Exception $e) {
            return redirect()->route('seller.dashboard')
                ->with('error', 'Failed to connect Stripe account. Please try again.');
        }
    }

    /**
     * Disconnect Stripe account.
     */
    public function disconnect(Request $request)
    {
        $seller = auth()->user()->seller;

        $seller->update([
            'stripe_account_id'      => null,
            'stripe_access_token'    => null,
            'stripe_refresh_token'   => null,
            'stripe_publishable_key' => null,
            'onboarding_status'      => 'pending',
            'charges_enabled'        => false,
            'payouts_enabled'        => false,
        ]);

        return redirect()->route('seller.dashboard')
            ->with('success', 'Stripe account disconnected.');
    }
}

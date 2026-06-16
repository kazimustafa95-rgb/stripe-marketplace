<?php

namespace App\Http\Controllers;

use App\Services\StripeConnectService;
use Illuminate\Http\Request;

class SellerController extends Controller
{
    public function __construct(protected StripeConnectService $stripeService) {}

    public function dashboard()
    {
        $seller = auth()->user()->seller;

        if (! $seller) {
            // Auto-create seller profile on first visit
            $seller = auth()->user()->seller()->create([]);
        }

        $recentOrders = $seller->orders()
            ->with(['product', 'buyer'])
            ->latest()
            ->take(5)
            ->get();

        $pendingPayouts = $seller->payouts()
            ->where('status', 'on_hold')
            ->with('order.product')
            ->latest()
            ->get();

        // Fetch live Stripe balance if connected
        $balance = $seller->isConnected()
            ? $this->stripeService->getSellerBalance($seller)
            : ['available' => 0, 'pending' => 0];

        return view('sellers.dashboard', compact(
            'seller',
            'recentOrders',
            'pendingPayouts',
            'balance'
        ));
    }

    public function orders()
    {
        $seller = auth()->user()->seller;

        $orders = $seller->orders()
            ->with(['product', 'buyer', 'payout'])
            ->latest()
            ->paginate(20);

        return view('sellers.orders', compact('seller', 'orders'));
    }

    public function payouts()
    {
        $seller = auth()->user()->seller;

        $payouts = $seller->payouts()
            ->with('order.product')
            ->latest()
            ->paginate(20);

        return view('sellers.payouts', compact('seller', 'payouts'));
    }
}

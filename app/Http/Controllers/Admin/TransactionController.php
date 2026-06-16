<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payout;
use App\Services\StripeConnectService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(protected StripeConnectService $stripeService) {}

    public function index()
    {
        $orders = Order::with(['buyer', 'seller.user', 'product', 'payout'])
            ->latest()
            ->paginate(30);

        $pendingPayouts = Payout::where('status', 'on_hold')
            ->with(['seller.user', 'order.product'])
            ->latest()
            ->get();

        $stats = [
            'total_volume'   => Order::where('status', 'paid')->sum('amount'),
            'total_fees'     => Order::where('status', 'paid')->sum('application_fee'),
            'pending_hold'   => Payout::where('status', 'on_hold')->sum('amount'),
            'active_sellers' => \App\Models\Seller::where('charges_enabled', true)->count(),
        ];

        return view('admin.transactions', compact('orders', 'pendingPayouts', 'stats'));
    }

    /**
     * Admin manually releases a payout (bypasses hold).
     */
    public function releasePayout(Payout $payout)
    {
        try {
            $this->stripeService->adminReleasePayout($payout);
            return back()->with('success', "Payout #{$payout->id} released — {$payout->amount_formatted} sent to seller.");
        } catch (\Exception $e) {
            return back()->with('error', 'Payout release failed: ' . $e->getMessage());
        }
    }

    /**
     * Admin cancels a payout (seller doesn't get the money).
     */
    public function cancelPayout(Payout $payout)
    {
        $this->stripeService->cancelPayout($payout);
        return back()->with('success', "Payout #{$payout->id} has been cancelled.");
    }
}

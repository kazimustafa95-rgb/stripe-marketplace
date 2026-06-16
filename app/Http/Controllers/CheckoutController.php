<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\StripeConnectService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(protected StripeConnectService $stripe) {}

    /**
     * Show checkout page for a product.
     */
    public function show(Product $product)
    {
        $seller = $product->seller;

        if (! $seller->charges_enabled) {
            return back()->with('error', 'This seller cannot accept payments yet.');
        }

        $fee    = $this->stripe->calculateFee($product->price * 100);
        $seller_gets = $this->stripe->calculateSellerAmount($product->price * 100);

        return view('checkout.show', compact('product', 'fee', 'seller_gets'));
    }

    /**
     * Create a PaymentIntent and return client_secret to frontend.
     * Uses Destination Charge + Application Fee.
     */
    public function createIntent(Request $request, Product $product)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:' . $product->stock,
        ]);

        $quantity    = (int) $request->quantity;
        $totalCents  = (int) ($product->price * 100 * $quantity);
        $seller      = $product->seller;

        // Create pending order
        $order = Order::create([
            'order_number'      => 'ORD-' . strtoupper(Str::random(8)),
            'buyer_id'          => auth()->id(),
            'seller_id'         => $seller->id,
            'product_id'        => $product->id,
            'quantity'          => $quantity,
            'amount'            => $totalCents,
            'application_fee'   => $this->stripe->calculateFee($totalCents),
            'seller_amount'     => $this->stripe->calculateSellerAmount($totalCents),
            'status'            => 'pending',
        ]);

        // Create Stripe PaymentIntent with destination charge
        $intent = $this->stripe->createDestinationCharge($totalCents, $seller, [
            'order_id'   => $order->id,
            'product_id' => $product->id,
            'buyer_id'   => auth()->id(),
        ]);

        // Store PaymentIntent ID on order
        $order->update(['stripe_payment_intent_id' => $intent->id]);

        return response()->json([
            'clientSecret' => $intent->client_secret,
            'orderId'      => $order->id,
            'amount'       => $totalCents,
            'fee'          => $order->application_fee,
            'sellerGets'   => $order->seller_amount,
        ]);
    }

    /**
     * Payment success page (after Stripe redirect).
     */
    public function success(Request $request)
    {
        $order = Order::where('stripe_payment_intent_id', $request->payment_intent)
            ->where('buyer_id', auth()->id())
            ->firstOrFail();

        return view('checkout.success', compact('order'));
    }
}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — {{ $product->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body class="bg-gray-50">

<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">

        <a href="{{ route('products.show', $product) }}" class="text-sm text-indigo-600 hover:underline mb-6 block">← Back to product</a>

        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">

            {{-- Product summary --}}
            <div class="p-6 border-b border-gray-100">
                <div class="flex gap-4 items-start">
                    @if($product->image)
                    <img src="{{ asset('storage/' . $product->image) }}" class="w-16 h-16 rounded-lg object-cover" alt="">
                    @endif
                    <div>
                        <h1 class="font-semibold text-gray-900">{{ $product->name }}</h1>
                        <p class="text-sm text-gray-500 mt-0.5">Sold by {{ $product->seller->user->name }}</p>
                    </div>
                </div>

                {{-- Fee breakdown --}}
                <div class="mt-4 bg-gray-50 rounded-lg p-4 text-sm space-y-2">
                    <div class="flex justify-between text-gray-600">
                        <span>Product price</span>
                        <span>${{ number_format($product->price, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-400 text-xs">
                        <span>Platform fee ({{ config('stripe.application_fee_percent') }}%)</span>
                        <span>-${{ number_format($fee / 100, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-400 text-xs border-t pt-2">
                        <span>Seller receives</span>
                        <span>${{ number_format($seller_gets / 100, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-semibold text-gray-900 border-t pt-2">
                        <span>You pay</span>
                        <span>${{ number_format($product->price, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- Payment form --}}
            <div class="p-6">
                <div id="payment-element" class="mb-5"></div>
                <button id="pay-btn"
                    class="w-full bg-indigo-600 text-white py-3 rounded-xl font-semibold hover:bg-indigo-700 transition disabled:opacity-50">
                    Pay ${{ number_format($product->price, 2) }}
                </button>
                <p id="error-msg" class="text-red-600 text-sm mt-3 hidden"></p>
                <p class="text-xs text-gray-400 text-center mt-4">Secured by Stripe. We never store your card details.</p>
            </div>
        </div>
    </div>
</div>

<script>
(async () => {
    const stripe = Stripe('{{ config('stripe.key') }}');

    // Create PaymentIntent via our API
    const res = await fetch('{{ route('checkout.intent', $product) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ quantity: 1 })
    });

    const { clientSecret } = await res.json();

    // Mount Stripe Elements
    const elements = stripe.elements({ clientSecret });
    const paymentEl = elements.create('payment');
    paymentEl.mount('#payment-element');

    // Handle submit
    document.getElementById('pay-btn').addEventListener('click', async () => {
        const btn = document.getElementById('pay-btn');
        btn.disabled = true;
        btn.textContent = 'Processing...';

        const { error } = await stripe.confirmPayment({
            elements,
            confirmParams: {
                return_url: '{{ route('checkout.success') }}'
            }
        });

        if (error) {
            document.getElementById('error-msg').textContent = error.message;
            document.getElementById('error-msg').classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = 'Pay ${{ number_format($product->price, 2) }}';
        }
    });
})();
</script>
</body>
</html>

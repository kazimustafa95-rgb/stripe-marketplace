<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard — MarketPay</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://js.stripe.com/v3/"></script>
</head>
<body class="bg-gray-50 font-sans">

<nav class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
    <a href="{{ route('home') }}" class="text-xl font-bold text-indigo-600">MarketPay</a>
    <div class="flex items-center gap-4 text-sm">
        <a href="{{ route('seller.orders') }}" class="text-gray-600 hover:text-gray-900">Orders</a>
        <a href="{{ route('seller.payouts') }}" class="text-gray-600 hover:text-gray-900">Payouts</a>
        <a href="{{ route('seller.products.create') }}" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">+ Add Product</a>
    </div>
</nav>

<div class="max-w-6xl mx-auto px-6 py-10">

    {{-- Flash messages --}}
    @foreach(['success', 'error', 'info'] as $type)
        @if(session($type))
            <div class="mb-6 p-4 rounded-lg {{ $type === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : ($type === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200') }}">
                {{ session($type) }}
            </div>
        @endif
    @endforeach

    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Seller Dashboard</h1>
            <p class="text-gray-500 mt-1">Welcome back, {{ auth()->user()->name }}</p>
        </div>

        {{-- Stripe Connect Status --}}
        @if($seller->isConnected())
            <div class="flex items-center gap-2 bg-green-50 border border-green-200 px-4 py-2 rounded-lg">
                <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-sm text-green-700 font-medium">Stripe Connected</span>
            </div>
        @else
            <a href="{{ route('seller.stripe.connect') }}"
               class="bg-indigo-600 text-white px-5 py-2.5 rounded-lg hover:bg-indigo-700 font-medium flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                Connect Stripe to Get Paid
            </a>
        @endif
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-xl p-5 border border-gray-200">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Total Earnings</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">${{ number_format($seller->total_earnings, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl p-5 border border-gray-200">
            <p class="text-xs text-gray-500 uppercase tracking-wide">On Hold</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">${{ number_format($seller->pending_balance, 2) }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ config('stripe.payout_hold_days') }}-day hold</p>
        </div>
        <div class="bg-white rounded-xl p-5 border border-gray-200">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Available (Stripe)</p>
            <p class="text-2xl font-bold text-green-600 mt-1">${{ number_format($balance['available'] / 100, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl p-5 border border-gray-200">
            <p class="text-xs text-gray-500 uppercase tracking-wide">Total Orders</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $seller->orders()->where('status', 'paid')->count() }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Recent Orders --}}
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900">Recent Orders</h2>
                <a href="{{ route('seller.orders') }}" class="text-sm text-indigo-600 hover:underline">View all</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentOrders as $order)
                    <div class="px-5 py-4 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $order->product->name }}</p>
                            <p class="text-xs text-gray-500">{{ $order->order_number }} · {{ $order->created_at->diffForHumans() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900">{{ $order->seller_amount_formatted }}</p>
                            <span class="inline-block text-xs px-2 py-0.5 rounded-full
                                {{ $order->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $order->status }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-gray-400 text-sm">No orders yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Payout Hold Queue --}}
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900">Payout Hold Queue</h2>
                <a href="{{ route('seller.payouts') }}" class="text-sm text-indigo-600 hover:underline">View all</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($pendingPayouts as $payout)
                    <div class="px-5 py-4 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $payout->order->product->name }}</p>
                            <p class="text-xs text-gray-500">Releases {{ $payout->release_at->diffForHumans() }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-amber-600">{{ $payout->amount_formatted }}</p>
                            <p class="text-xs text-gray-400">{{ $payout->hold_remaining }} left</p>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-gray-400 text-sm">No pending payouts.</div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- Stripe Connect Warning --}}
    @if(! $seller->isConnected())
    <div class="mt-6 bg-amber-50 border border-amber-200 rounded-xl p-5">
        <div class="flex gap-3">
            <svg class="w-5 h-5 text-amber-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <p class="text-sm font-medium text-amber-800">Your Stripe account is not connected</p>
                <p class="text-sm text-amber-700 mt-1">You need to connect your Stripe account before you can receive payments from buyers.</p>
                <a href="{{ route('seller.stripe.connect') }}" class="mt-3 inline-block bg-amber-500 text-white text-sm px-4 py-2 rounded-lg hover:bg-amber-600">
                    Connect Stripe Now →
                </a>
            </div>
        </div>
    </div>
    @endif

</div>
</body>
</html>

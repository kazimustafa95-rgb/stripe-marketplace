<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StripeConnectController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\Admin\TransactionController;
use Illuminate\Support\Facades\Route;

// ─── Public routes ────────────────────────────────────────────
Route::get('/', [ProductController::class, 'index'])->name('home');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// ─── Stripe Webhook (no CSRF) ─────────────────────────────────
Route::post('/webhook/stripe', [WebhookController::class, 'handle'])
    ->name('webhook.stripe')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// ─── Auth routes ──────────────────────────────────────────────
// Assumes Laravel Breeze or Jetstream is installed
// Route::middleware('guest')->group(function () { ... });

// ─── Buyer routes ─────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    // Checkout
    Route::get('/checkout/{product}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{product}/intent', [CheckoutController::class, 'createIntent'])->name('checkout.intent');
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
});

// ─── Seller routes ────────────────────────────────────────────
Route::middleware(['auth'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/dashboard', [SellerController::class, 'dashboard'])->name('dashboard');
    Route::get('/orders', [SellerController::class, 'orders'])->name('orders');
    Route::get('/payouts', [SellerController::class, 'payouts'])->name('payouts');

    // Product management
    Route::resource('products', ProductController::class)->except(['index', 'show']);

    // Stripe Connect OAuth
    Route::get('/stripe/connect', [StripeConnectController::class, 'redirect'])->name('stripe.connect');
    Route::get('/stripe/callback', [StripeConnectController::class, 'callback'])->name('stripe.callback');
    Route::delete('/stripe/disconnect', [StripeConnectController::class, 'disconnect'])->name('stripe.disconnect');
});

// ─── Admin routes ─────────────────────────────────────────────
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions');
    Route::post('/payouts/{payout}/release', [TransactionController::class, 'releasePayout'])->name('payouts.release');
    Route::post('/payouts/{payout}/cancel', [TransactionController::class, 'cancelPayout'])->name('payouts.cancel');
});

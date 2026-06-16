<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Stripe Connect
            $table->string('stripe_account_id')->unique()->nullable();   // acct_xxx
            $table->string('stripe_access_token')->nullable();
            $table->string('stripe_refresh_token')->nullable();
            $table->string('stripe_publishable_key')->nullable();

            // Account status
            $table->enum('onboarding_status', [
                'pending',
                'connected',
                'restricted',
                'disabled',
            ])->default('pending');

            $table->boolean('charges_enabled')->default(false);
            $table->boolean('payouts_enabled')->default(false);
            $table->boolean('details_submitted')->default(false);

            // Payout settings
            $table->unsignedTinyInteger('payout_hold_days')->default(7);
            $table->string('payout_interval')->default('manual'); // manual | daily | weekly

            // Stats (cached)
            $table->decimal('total_earnings', 12, 2)->default(0);
            $table->decimal('pending_balance', 12, 2)->default(0);
            $table->decimal('available_balance', 12, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};

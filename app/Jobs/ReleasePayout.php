<?php

namespace App\Jobs;

use App\Models\Payout;
use App\Services\StripeConnectService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReleasePayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of retry attempts before marking as failed.
     */
    public int $tries = 3;

    /**
     * Seconds between retry attempts.
     */
    public int $backoff = 60;

    public function __construct(protected Payout $payout) {}

    /**
     * Execute the job.
     * This fires after the payout hold period (e.g. 7 days).
     */
    public function handle(StripeConnectService $stripeService): void
    {
        // Skip if already released or cancelled
        if (in_array($this->payout->status, ['paid', 'cancelled'])) {
            Log::info("Payout #{$this->payout->id} already resolved, skipping job.");
            return;
        }

        // Skip if order was refunded
        if ($this->payout->order->status === 'refunded') {
            $this->payout->update(['status' => 'cancelled']);
            Log::info("Payout #{$this->payout->id} cancelled — order was refunded.");
            return;
        }

        Log::info("Releasing payout #{$this->payout->id} for seller #{$this->payout->seller_id}");

        $stripeService->releasePayout($this->payout);
    }

    /**
     * Handle job failure.
     */
    public function failed(\Throwable $e): void
    {
        $this->payout->update(['status' => 'failed']);
        Log::error("ReleasePayout job failed: {$e->getMessage()}", [
            'payout_id' => $this->payout->id,
        ]);
    }
}

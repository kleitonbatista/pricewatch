<?php

namespace App\Jobs;

use App\Mail\PriceDropAlertMail;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Services\PriceScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class CheckProductPriceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly Product $product)
    {
    }

    /**
     * Execute the job.
     */
    public function handle(PriceScraperService $scraper): void
    {
        $result = $scraper->checkUpdatedPrice($this->product);
        $this->product->update(['current_price' => $result['current_price'], 'in_stock' => $result['in_stock'], 'last_checked_at' => now()]);

        PriceHistory::create([
            'product_id' => $this->product->id,
            'price' => $result['current_price'],
            'recorded_at' => now(),
        ]);

        if (! $result['in_stock']) {
            return;
        }

        $monitorsToNotify = $this->product->monitors()->with(['user','product'])
            ->where('is_active', true)
            ->whereNull('notified_at')
            ->where('target_price', '>=', $result['current_price'])
            ->get();

        foreach ($monitorsToNotify as $monitor) {
            Mail::to($monitor->user->email)->send(new PriceDropAlertMail($monitor));
            $monitor->update(['notified_at' => now()]);
        }
        //
    }
}

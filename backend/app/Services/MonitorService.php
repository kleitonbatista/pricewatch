<?php

namespace App\Services;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\User;
use App\Models\UserMonitor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonitorService
{
    public function __construct(private readonly PriceScraperService $scraper){}

    public function listUserMonitors(User $user): Collection
    {
        return $user->monitors()
            ->with(['product.priceHistories' => fn ($query) => $query->limit(30)])
            ->latest()
            ->get();
    }

    public function createMonitor(User $user, array $data): UserMonitor
    {
        return DB::transaction(function () use ($user, $data) {
            $store = $this->detectStore($data['url']);

            $product = Product::where('url', $data['url'])->first();

            if (! $product) {
                $scraped = $this->scraper->fetchInitialData(
                    $data['url'],
                    $data['name'] ?? null,
                    isset($data['current_price']) ? (float) $data['current_price'] : null
                );

                $product = Product::create([
                    'url' => $data['url'],
                    'store' => $store,
                    'name' => $scraped['name'],
                    'image_url' => $scraped['image_url'],
                    'current_price' => $scraped['current_price'],
                    'in_stock' => $scraped['in_stock'],
                    'last_checked_at' => now(),
                ]);

                PriceHistory::create([
                    'product_id' => $product->id,
                    'price' => $product->current_price,
                    'recorded_at' => now(),
                ]);
            }

            $alreadyMonitoring = UserMonitor::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();

            if ($alreadyMonitoring) {
                throw ValidationException::withMessages([
                    'url' => ['Você já está monitorando este produto.'],
                ]);
            }

            $monitor = UserMonitor::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'target_price' => $data['target_price'],
                'is_active' => true,
            ]);

            return $monitor->load(['product.priceHistories']);
        });
    }

    public function updateMonitor(UserMonitor $monitor, array $data): UserMonitor
    {
        // Se o usuário reduziu o target_price para um valor menor que o atual, libera nova notificação
        if (isset($data['target_price']) && (float) $data['target_price'] !== (float) $monitor->target_price) {
            $data['notified_at'] = null;
        }

        $monitor->update($data);

        return $monitor->fresh(['product.priceHistories']);
    }

    public function deleteMonitor(UserMonitor $monitor): void
    {
        $monitor->delete();
    }

    private function detectStore(string $url): string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        return match (true) {
            str_contains($host, 'amazon') => 'amazon',
            str_contains($host, 'mercadolivre') || str_contains($host, 'mercadolivre') => 'mercadolivre',
            str_contains($host, 'kabum') => 'kabum',
            str_contains($host, 'magazineluiza') || str_contains($host, 'magalu') => 'magalu',
            str_contains($host, 'aliexpress') => 'aliexpress',
            default => 'outros',
        };
    }
}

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
    public function listByUser(User $user): Collection
    {
        return $user->monitors()
            ->with(['product.priceHistories' => fn ($q) => $q->limit(10)])
            ->latest()
            ->get();
    }

    public function createMonitor(User $user, array $data): UserMonitor
    {
        return DB::transaction(function () use ($user, $data) {
            $store = $this->detectStore($data['url']);

            $product = Product::firstOrCreate(
                ['url' => $data['url']],
                [
                    'name' => $data['name'],
                    'store' => $store,
                    'current_price' => $data['current_price'] ?? null,
                    'last_checked_at' => isset($data['current_price']) ? now() : null,
                ]
            );

            $alreadyMonitoring = UserMonitor::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists();

            if ($alreadyMonitoring) {
                throw ValidationException::withMessages([
                    'url' => ['Você já está monitorando este produto.'],
                ]);
            }

            if (isset($data['current_price']) && $product->wasRecentlyCreated) {
                PriceHistory::create([
                    'product_id' => $product->id,
                    'price' => $data['current_price'],
                    'recorded_at' => now(),
                ]);
            }

            $monitor = UserMonitor::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'target_price' => $data['target_price'],
                'is_active' => true,
            ]);

            return $monitor->load('product');
        });
    }

    public function updateMonitor(UserMonitor $monitor, array $data): UserMonitor
    {
        if (isset($data['target_price']) && (float) $data['target_price'] !== (float) $monitor->target_price) {
            $data['notified_at'] = null;
        }

        $monitor->update($data);

        return $monitor->load('product');
    }

    public function deleteMonitor(UserMonitor $monitor): void
    {
        $monitor->delete();
    }

    private function detectStore(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?? '';

        return match (true) {
            str_contains($host, 'amazon') => 'amazon',
            str_contains($host, 'mercadolivre') => 'mercadolivre',
            str_contains($host, 'kabum') => 'kabum',
            str_contains($host, 'magazineluiza') || str_contains($host, 'magalu') => 'magalu',
            default => 'generic',
        };
    }
}

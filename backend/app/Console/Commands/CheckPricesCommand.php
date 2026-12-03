<?php

namespace App\Console\Commands;

use App\Jobs\CheckProductPriceJob;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pricewatch:check-prices')]
#[Description('CDespacha jobs na fila para verificar preços de todos os produtos com monitoramentos ativos')]
class CheckPricesCommand extends Command
{
    protected $signature = 'pricewatch:check-prices';
    protected $description = 'Despacha jobs na fila para verificar preços de todos os produtos com monitoramentos ativos';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $products = Product::whereHas('monitors', fn($query) => $query->where('is_active', true))->get();

        if ($products->isEmpty()) {
            $this->info('Nenhum produto ativo para monitorar no momento.');

            return self::SUCCESS;
        }

        foreach ($products as $product) {
            CheckProductPriceJob::dispatch($product);
        }

        $this->info("{$products->count()} produto(s) enviado(s) para a fila de verificação.");

        return self::SUCCESS;        //
    }
}

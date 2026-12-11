<?php

namespace App\Console\Commands;

use App\Services\AiCatalogSyncService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ai:sync-catalog')]
#[Description('Synchronize products into the denormalized ai_product_catalog search index')]
class SyncAiCatalogCommand extends Command
{
    public function handle(AiCatalogSyncService $syncService): int
    {
        $count = $syncService->syncAll();

        $this->info("Berhasil menyinkronkan {$count} produk ke ai_product_catalog.");

        return self::SUCCESS;
    }
}

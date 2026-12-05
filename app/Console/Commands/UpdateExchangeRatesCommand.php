<?php

namespace App\Console\Commands;

use App\Services\ExchangeRateService;
use Illuminate\Console\Command;

class UpdateExchangeRatesCommand extends Command
{
    protected $signature = 'rates:update';
    protected $description = 'Fetch latest USD exchange rates from ExchangeRate API and cache them.';

    public function handle(ExchangeRateService $service): int
    {
        $count = $service->fetchAndStoreRates();
        $this->info("Updated {$count} exchange rates.");

        return self::SUCCESS;
    }
}

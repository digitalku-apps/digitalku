<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Console;

use App\Shop\Pesanan\Pesanan;
use Illuminate\Console\Command;

class KedaluwarsaCommand extends Command
{
    protected $signature = 'shop:pesanan-kedaluwarsa';

    protected $description = 'Expire unpaid store orders past their payment deadline and release their stock';

    public function handle(Pesanan $pesanan): int
    {
        $this->info((string) $pesanan->kedaluwarsakan());

        return self::SUCCESS;
    }
}

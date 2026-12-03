<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Console;

use App\Siakad\Pengumuman\Kirim;
use Illuminate\Console\Command;

class KirimCommand extends Command
{
    protected $signature = 'siakad:pengumuman-kirim';

    protected $description = 'Send notifications for announcements whose publish time has come';

    public function handle(Kirim $kirim): int
    {
        $this->info((string) $kirim->jatuhTempo());

        return self::SUCCESS;
    }
}

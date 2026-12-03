<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman;

use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Pengumuman\Notifications\PengumumanBaru;
use Illuminate\Support\Facades\Notification;

/** Notifies the audience once an announcement is published (now, or later by the scheduler). */
class Kirim
{
    public function __construct(private readonly Penerima $penerima) {}

    public function satu(Pengumuman $pengumuman): int
    {
        if ($pengumuman->dikirim_at !== null || $pengumuman->terbit_at->isFuture() || $pengumuman->berakhir?->lt(today())) {
            return 0;
        }
        // Mark first so a parallel run does not send twice.
        $claimed = Pengumuman::withoutDataScope()->whereKey($pengumuman->id)->whereNull('dikirim_at')->update(['dikirim_at' => now()]);
        if ($claimed === 0) {
            return 0;
        }

        $count = 0;
        $this->penerima->akun($pengumuman)->chunkById(200, function ($users) use ($pengumuman, &$count) {
            Notification::send($users, new PengumumanBaru($pengumuman->id, $pengumuman->judul));
            $count += $users->count();
        });

        return $count;
    }

    /** All showing announcements that were not sent yet (expired ones are never sent). */
    public function jatuhTempo(): int
    {
        $count = 0;
        Pengumuman::withoutDataScope()->whereNull('dikirim_at')->tayang()->orderBy('id')
            ->each(function (Pengumuman $p) use (&$count) {
                $count += $this->satu($p);
            });

        return $count;
    }
}

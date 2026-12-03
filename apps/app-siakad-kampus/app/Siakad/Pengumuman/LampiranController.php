<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman;

use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Situs\Publik;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads an announcement attachment. Public announcements: anyone (while
 * shown on the website). Otherwise: the people it is addressed to, and staff
 * who manage announcements within their data scope.
 */
final class LampiranController
{
    public function __invoke(int $pengumuman): StreamedResponse
    {
        $p = Pengumuman::withoutDataScope()->findOrFail($pengumuman);
        abort_unless($p->punyaLampiran() && Storage::disk(Pengumuman::DISK_LAMPIRAN)->exists((string) $p->lampiran), 404);
        abort_unless($this->bolehUnduh($p), auth()->check() ? 403 : 404);

        return Storage::disk(Pengumuman::DISK_LAMPIRAN)->download((string) $p->lampiran, $p->namaLampiran());
    }

    private function bolehUnduh(Pengumuman $p): bool
    {
        if (Publik::pengumuman()->whereKey($p->id)->exists()) {
            return true;
        }
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        return app(Penerima::class)->untuk($user)->whereKey($p->id)->exists()
            || ($user->can('siakad.pengumuman.view') && Pengumuman::query()->whereKey($p->id)->exists());
    }
}

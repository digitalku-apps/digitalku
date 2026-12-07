<?php

declare(strict_types=1);

namespace App\News\Iklan;

use App\News\Iklan\Models\Ad;
use Illuminate\Http\RedirectResponse;

/** /iklan/{id}/klik: counts the click, then sends the reader to the advertiser (spec 40 §8). */
class KlikController
{
    public function __invoke(int $iklan): RedirectResponse
    {
        $a = Ad::query()->tayang()->whereKey($iklan)->where('tipe', Ad::GAMBAR)->first();
        abort_if($a === null || $a->tautan === null || $a->tautan === '', 404);
        Penayang::catat($a->id, 'klik');

        return redirect()->away($a->tautan)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}

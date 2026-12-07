<?php

declare(strict_types=1);

namespace App\News\Iklan;

use App\News\Iklan\Models\Ad;
use App\News\Statistik\Pembaca;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * Serves ads into theme slots (spec 40 §8): one ad per slot per page, picked at random
 * weighted by priority; impressions and clicks are counted per day (bots ignored).
 * Scoped per request.
 */
class Penayang
{
    /** @var Collection<int, Ad>|null */
    private ?Collection $tayang = null;

    /** @var array<string, HtmlString> */
    private array $slot = [];

    /** Rendered ad for a slot ('' when nothing runs there). */
    public function slot(string $slot): HtmlString
    {
        if (! in_array($slot, Ad::SLOT, true)) {
            return new HtmlString('');
        }

        return $this->slot[$slot] ??= $this->tampilkan($slot);
    }

    /** Puts the "dalam_artikel" ad after paragraph $n of the article body (unchanged when the body is shorter). */
    public function sisipkan(string $html, int $n): string
    {
        if ($n < 1 || substr_count(strtolower($html), '</p>') <= $n) {
            return $html;
        }
        $iklan = (string) $this->slot('dalam_artikel');
        if ($iklan === '') {
            return $html;
        }
        $pos = -1;
        for ($i = 0; $i < $n; $i++) {
            $pos = (int) stripos($html, '</p>', $pos + 1);
        }

        return substr($html, 0, $pos + 4).$iklan.substr($html, $pos + 4);
    }

    /** Weighted random pick among the ads running in a slot. */
    public function pilih(string $slot): ?Ad
    {
        $this->tayang ??= Ad::query()->tayang()->get();
        $calon = $this->tayang->where('slot', $slot)
            ->filter(fn (Ad $a) => $a->tipe === Ad::KODE ? trim((string) $a->kode) !== '' : $a->gambar !== null)->values();
        if ($calon->isEmpty()) {
            return null;
        }
        $undian = random_int(1, (int) $calon->sum(fn (Ad $a) => max(1, $a->prioritas)));
        foreach ($calon as $a) {
            $undian -= max(1, $a->prioritas);
            if ($undian <= 0) {
                return $a;
            }
        }

        return $calon->last();
    }

    public static function catat(int $adId, string $kolom): void
    {
        if (! in_array($kolom, ['tayang', 'klik'], true) || Pembaca::bot(request()->userAgent())) {
            return;
        }
        $hari = app(Pembaca::class)->hariIni();
        $baris = DB::table('news_ad_stats')->where('ad_id', $adId)->where('tanggal', $hari);
        if ($baris->increment($kolom) === 0) {
            DB::table('news_ad_stats')->insertOrIgnore(['ad_id' => $adId, 'tanggal' => $hari, 'tayang' => 0, 'klik' => 0]);
            $baris->increment($kolom);
        }
    }

    private function tampilkan(string $slot): HtmlString
    {
        $a = $this->pilih($slot);
        if ($a === null) {
            return new HtmlString('');
        }
        self::catat($a->id, 'tayang');

        $label = '<span class="dk-iklan-label">'.e(__('news::news.iklan.situs.label')).'</span>';
        if ($a->tipe === Ad::KODE) {
            // Raw code is only ever saved by a super-admin (see IklanForm).
            $isi = (string) $a->kode;
        } else {
            $img = '<img src="'.e((string) $a->gambarUrl()).'" alt="'.e($a->nama).'" loading="lazy">';
            $isi = $a->gambar_mobile !== null
                ? '<picture><source media="(max-width: 640px)" srcset="'.e((string) $a->gambarMobileUrl()).'">'.$img.'</picture>'
                : $img;
            if ($a->tautan !== null && $a->tautan !== '') {
                $isi = '<a href="'.e(route('iklan.klik', $a->id)).'" rel="sponsored noopener"'.($a->tab_baru ? ' target="_blank"' : '').'>'.$isi.'</a>';
            }
        }

        return new HtmlString('<div class="dk-iklan dk-iklan-'.e($slot).'" data-iklan-slot="'.e($slot).'" data-iklan="'.$a->id.'">'.$label.$isi.'</div>');
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Profil\Models\Profil;
use App\Desa\Profil\Models\Wilayah;
use Digitalku\Core\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

/** Public profile, government and institution pages (spec 50 §4, §12). */
class ProfilController
{
    public function __construct(private readonly Situs $situs) {}

    public function profil(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_profil'));
        $p = Profil::data();
        $wilayah = Wilayah::query()->orderBy('urutan')->orderBy('nama')->get();

        return view('theme::pages.profil', [
            'profil' => [
                'sejarah' => self::html($p->sejarah),
                'visi' => self::html($p->visi),
                'misi' => self::html($p->misi),
                'foto_kantor' => $p->fotoKantorUrl(),
                'luas_wilayah' => $p->luas_wilayah,
                'batas' => array_filter(['utara' => $p->batas_utara, 'selatan' => $p->batas_selatan, 'timur' => $p->batas_timur, 'barat' => $p->batas_barat]),
                'peta' => Profil::petaAman($p->peta_url) ? $p->peta_url : null,
            ],
            'wilayah' => $wilayah->where('tingkat', Wilayah::DUSUN)->map(fn (Wilayah $d) => [
                'nama' => $d->nama, 'ketua' => $d->ketua,
                'rw' => $wilayah->where('parent_id', $d->id)->count(),
                'rt' => $wilayah->whereIn('parent_id', $wilayah->where('parent_id', $d->id)->pluck('id'))->count(),
            ])->values()->all(),
            'jumlah_wilayah' => collect(array_keys(Wilayah::INDUK))->mapWithKeys(fn ($t) => [$t => $wilayah->where('tingkat', $t)->count()])->all(),
        ]);
    }

    public function pemerintahan(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_pemerintahan'));

        return view('theme::pages.pemerintahan', [
            'sambutan' => self::html(Profil::data()->sambutan),
            'perangkat' => Perangkat::query()->aktif()->orderByDesc('kepala_desa')->orderBy('urutan')->orderBy('nama')->get()
                ->map(fn (Perangkat $p) => $this->situs->perangkatData($p))->all(),
        ]);
    }

    public function lembaga(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_lembaga'));

        return view('theme::pages.lembaga', [
            'lembaga' => Lembaga::query()->aktif()->orderBy('urutan')->orderBy('nama')->get()->map(fn (Lembaga $l) => $this->situs->lembagaKartu($l))->all(),
        ]);
    }

    public function lembagaShow(string $slug): View
    {
        $l = Lembaga::query()->aktif()->where('slug', $slug)->with('pengurus')->firstOrFail();
        page_meta()->title($l->nama);

        return view('theme::pages.lembaga-detail', [
            'lembaga' => $this->situs->lembagaKartu($l) + [
                'deskripsi' => self::html($l->deskripsi),
                'pengurus' => $l->pengurus->map(fn ($p) => $this->situs->pengurusData($p))->all(),
            ],
        ]);
    }

    /** Stored rich text (already sanitized on save) cleaned again on output. */
    public static function html(?string $html): ?HtmlString
    {
        return $html !== null && trim(strip_tags($html, '<img><iframe>')) !== '' ? new HtmlString(HtmlSanitizer::clean($html)) : null;
    }
}

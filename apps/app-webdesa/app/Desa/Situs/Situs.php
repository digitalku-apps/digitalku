<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Halaman\Models\Halaman;
use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Pengurus;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Support\Url;
use Digitalku\Core\Localization\Locales;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * Ready-made data for village themes (spec 50 §12): the shared `$desa` array every page gets
 * and the card shapes. Themes never query the database.
 */
class Situs
{
    /** @var array<string, mixed>|null */
    private ?array $desa = null;

    /**
     * Shared data for every theme page (computed once per request).
     *
     * @return array<string, mixed>
     */
    public function desa(): array
    {
        if ($this->desa !== null) {
            return $this->desa;
        }
        $kepala = Perangkat::kepalaDesa();

        return $this->desa = [
            'nama' => (string) setting('general.identity.name', config('app.name')),
            'jenis' => (string) setting('desa.profil.jenis', 'desa'),
            'jenis_label' => __('desa::desa.settings.profil.jenis_'.setting('desa.profil.jenis', 'desa')),
            'kecamatan' => setting('desa.profil.kecamatan') ?: null,
            'kabupaten' => setting('desa.profil.kabupaten') ?: null,
            'provinsi' => setting('desa.profil.provinsi') ?: null,
            'kode_pos' => setting('desa.profil.kode_pos') ?: null,
            'wilayah' => self::wilayahAdministratif(),
            'kontak' => [
                'alamat' => setting('general.identity.address') ?: null,
                'telepon' => setting('general.identity.phone') ?: null,
                'email' => setting('general.identity.email') ?: null,
                'jam_layanan' => self::terjemahan(setting('desa.profil.jam_layanan')),
            ],
            'kepala_desa' => $kepala !== null ? $this->perangkatData($kepala) : null,
            'tautan' => [
                'beranda' => Url::to('home'),
                'profil' => Url::to('profil'),
                'pemerintahan' => Url::to('pemerintahan'),
                'lembaga' => Url::to('lembaga'),
                'kabar' => Url::to('kabar'),
                'pengumuman' => Url::to('pengumuman'),
                'agenda' => Url::to('agenda'),
                'rss' => Url::to('rss'),
                'potensi' => Url::to('potensi'),
                'umkm' => Url::to('umkm'),
                'galeri' => Url::to('galeri'),
                'transparansi' => Url::to('transparansi'),
                'dokumen' => Url::to('transparansi.dokumen'),
                'statistik' => Url::to('statistik'),
                'layanan' => Url::to('layanan'),
                'pengaduan' => Url::to('pengaduan'),
                'kontak' => Url::to('kontak'),
            ],
            'menu' => [
                ['label' => __('desa::desa.situs.menu_beranda'), 'url' => Url::to('home'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_profil'), 'url' => Url::to('profil'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_pemerintahan'), 'url' => Url::to('pemerintahan'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_lembaga'), 'url' => Url::to('lembaga')],
                ['label' => __('desa::desa.situs.menu_kabar'), 'url' => Url::to('kabar'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_pengumuman'), 'url' => Url::to('pengumuman'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_agenda'), 'url' => Url::to('agenda'), 'utama' => true],
                ['label' => __('desa::desa.situs.menu_potensi'), 'url' => Url::to('potensi')],
                ['label' => __('desa::desa.situs.menu_umkm'), 'url' => Url::to('umkm')],
                ['label' => __('desa::desa.situs.menu_galeri'), 'url' => Url::to('galeri')],
                ['label' => __('desa::desa.situs.menu_transparansi'), 'url' => Url::to('transparansi')],
                ['label' => __('desa::desa.situs.menu_statistik'), 'url' => Url::to('statistik')],
                ['label' => __('desa::desa.situs.menu_layanan'), 'url' => Url::to('layanan')],
                ['label' => __('desa::desa.situs.menu_pengaduan'), 'url' => Url::to('pengaduan')],
                ...Halaman::query()->terbit()->where('tampil_menu', true)->orderBy('urutan')->orderBy('judul')->get(['judul', 'slug'])
                    ->map(fn (Halaman $h) => ['label' => $h->judul, 'url' => Url::to('halaman', ['slug' => $h->slug])])->all(),
                ['label' => __('desa::desa.situs.menu_kontak'), 'url' => Url::to('kontak'), 'utama' => true],
            ],
            'pengumuman_sematan' => Pengumuman::query()->tayang()->where('disematkan', true)->orderByDesc('mulai')->limit(3)->get()
                ->map(fn (Pengumuman $p) => ['judul' => $p->judul, 'url' => Url::to('pengumuman').'#pengumuman-'.$p->id])->all(),
        ];
    }

    /** @return Builder<Kabar> live news with what a card needs */
    public function kabarTayang(): Builder
    {
        return Kabar::query()->tayang()->with(['kategori', 'penulis']);
    }

    public static function kabarUrl(Kabar $k, ?string $locale = null): string
    {
        return Url::to('kabar.show', ['slug' => $k->slug], $locale);
    }

    /**
     * News card for themes.
     *
     * @return array<string, mixed>
     */
    public function kabarKartu(Kabar $k): array
    {
        return [
            'id' => $k->id,
            'judul' => $k->judul,
            'url' => self::kabarUrl($k),
            'ringkasan' => $k->ringkasan,
            'gambar' => $k->gambarUrl(),
            'kategori' => $k->kategori !== null ? ['nama' => $k->kategori->nama, 'url' => Url::to('kabar.kategori', ['slug' => $k->kategori->slug])] : null,
            'penulis' => $k->penulis?->name,
            'waktu' => $k->diterbitkan_at?->toAtomString(),
            'waktu_label' => self::waktu($k->diterbitkan_at),
        ];
    }

    /**
     * @param  iterable<Kabar>  $items
     * @return list<array<string, mixed>>
     */
    public function kabarList(iterable $items): array
    {
        return collect($items)->map(fn (Kabar $k) => $this->kabarKartu($k))->values()->all();
    }

    /** @return array{judul: string, isi: HtmlString|null, mulai: string, selesai: string|null, disematkan: bool, lampiran: string|null, id: int} */
    public function pengumumanData(Pengumuman $p): array
    {
        return [
            'id' => $p->id, 'judul' => $p->judul, 'isi' => ProfilController::html($p->isi), 'disematkan' => $p->disematkan,
            'mulai' => self::tanggal($p->mulai), 'selesai' => $p->selesai !== null ? self::tanggal($p->selesai) : null, 'lampiran' => $p->lampiranUrl(),
        ];
    }

    /** @return array{judul: string, deskripsi: string|null, mulai: string, mulai_iso: string, selesai: string|null, lokasi: string|null, penyelenggara: string|null, hari: string, bulan: string} */
    public function agendaData(Agenda $a): array
    {
        $mulai = $a->mulai->copy()->timezone(self::zona());

        return [
            'judul' => $a->judul, 'deskripsi' => $a->deskripsi, 'lokasi' => $a->lokasi, 'penyelenggara' => $a->penyelenggara,
            'mulai' => self::waktu($a->mulai) ?? '', 'mulai_iso' => $a->mulai->toAtomString(),
            'selesai' => $a->selesai !== null ? self::waktu($a->selesai) : null,
            'hari' => $mulai->format('d'), 'bulan' => $mulai->translatedFormat('M Y'),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $p
     * @return array{ke: int, dari: int, total: int, sebelum: string|null, berikut: string|null}
     */
    public function halaman(LengthAwarePaginator $p): array
    {
        return ['ke' => $p->currentPage(), 'dari' => $p->lastPage(), 'total' => $p->total(), 'sebelum' => $p->previousPageUrl(), 'berikut' => $p->nextPageUrl()];
    }

    public static function zona(): string
    {
        return (string) setting('general.regional.timezone', config('app.timezone'));
    }

    /** "8 Desember 2026, 09.30" in the site's timezone. */
    public static function waktu(?Carbon $t): ?string
    {
        return $t?->copy()->timezone(self::zona())->translatedFormat('j F Y, H.i');
    }

    public static function tanggal(Carbon $t): string
    {
        return $t->translatedFormat('j F Y');
    }

    /** "Kecamatan X, Kabupaten Y, Provinsi Z" */
    public static function wilayahAdministratif(): ?string
    {
        $parts = array_filter([
            ($k = setting('desa.profil.kecamatan')) ? __('desa::desa.situs.kecamatan', ['nama' => $k]) : null,
            setting('desa.profil.kabupaten') ?: null,
            setting('desa.profil.provinsi') ?: null,
        ]);

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /** A translatable setting value in the current language (falls back to the default language). */
    public static function terjemahan(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[app()->getLocale()] ?? $value[Locales::default()] ?? reset($value);
        }

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /** @return array{nama: string, jabatan: string, foto: string|null, nip: string|null, pendidikan: string|null, kepala_desa: bool} */
    public function perangkatData(Perangkat $p): array
    {
        return ['nama' => $p->nama, 'jabatan' => $p->jabatan, 'foto' => $p->fotoUrl(), 'nip' => $p->nip, 'pendidikan' => $p->pendidikan, 'kepala_desa' => $p->kepala_desa];
    }

    /** @return array{nama: string, singkatan: string|null, url: string, logo: string|null} */
    public function lembagaKartu(Lembaga $l): array
    {
        return ['nama' => $l->nama, 'singkatan' => $l->singkatan, 'url' => Url::to('lembaga.show', ['slug' => $l->slug]), 'logo' => $l->logoUrl()];
    }

    /** @return array{nama: string, jabatan: string, foto: string|null} */
    public function pengurusData(Pengurus $p): array
    {
        return ['nama' => $p->nama, 'jabatan' => $p->jabatan, 'foto' => $p->fotoUrl()];
    }
}

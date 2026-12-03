<?php

declare(strict_types=1);

namespace App\Siakad\Situs;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Situs\Models\Halaman;
use Digitalku\Core\Access\Scopes\DataScope;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Support\HtmlSanitizer;
use Digitalku\Core\Support\Label;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Data the public website (themes) receives. Only plain arrays, so a theme
 * never touches models. Contract: themes/theme-siakad-kampus/README.md.
 */
final class Publik
{
    /** @return Builder<Pengumuman> announcements marked public, published and not expired */
    public static function pengumuman(): Builder
    {
        return Pengumuman::withoutDataScope()->where('publik', true)->tayang()->latest('terbit_at')->latest('id');
    }

    /** @return array{id: int, judul: string, ringkas: string, isi: string, tanggal: string, tanggal_iso: string, url: string, gambar: string|null, lampiran: array{url: string, nama: string}|null} */
    public static function item(Pengumuman $p): array
    {
        $terbit = $p->terbit_at->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')));

        return [
            'id' => $p->id,
            'judul' => $p->judul,
            'ringkas' => Str::limit(preg_replace('/\s+/', ' ', $p->isi) ?? '', 180),
            'isi' => $p->isi,
            'tanggal' => $terbit->translatedFormat('j F Y'),
            'tanggal_iso' => $terbit->toIso8601String(),
            'url' => self::url('situs.pengumuman.baca', ['pengumuman' => $p->id]),
            'gambar' => $p->gambarUrl(),
            'lampiran' => $p->punyaLampiran() ? ['url' => route('situs.pengumuman.lampiran', $p->id), 'nama' => $p->namaLampiran()] : null,
        ];
    }

    /** @return list<array{id: int, judul: string, ringkas: string, isi: string, tanggal: string, tanggal_iso: string, url: string, gambar: string|null, lampiran: array{url: string, nama: string}|null}> */
    public static function terbaru(int $limit = 3, ?int $kecuali = null): array
    {
        return self::pengumuman()->when($kecuali, fn (Builder $q) => $q->whereKeyNot($kecuali))->limit($limit)->get()
            ->map(self::item(...))->values()->all();
    }

    /** @return list<array{kode: string, label: string, jenjang: string, nama: string, fakultas: string|null, akreditasi: string|null}> */
    public static function prodi(): array
    {
        return Prodi::withoutDataScope()->where('aktif', true)
            ->with(['fakultas' => fn ($q) => $q->withoutGlobalScope(DataScope::class)])
            ->orderBy('fakultas_id')->orderBy('kode')->get()
            ->map(fn (Prodi $p) => [
                'kode' => $p->kode,
                'label' => $p->label(),
                'jenjang' => $p->jenjang,
                'nama' => (string) $p->getTranslation('nama', app()->getLocale()),
                'fakultas' => $p->fakultas?->getTranslation('nama', app()->getLocale()),
                'akreditasi' => $p->akreditasi,
            ])->values()->all();
    }

    /** @return array{mahasiswa: int, dosen: int, prodi: int} */
    public static function statistik(): array
    {
        return [
            'mahasiswa' => Mahasiswa::withoutDataScope()->where('status', 'aktif')->count(),
            'dosen' => Dosen::withoutDataScope()->where('status', 'aktif')->count(),
            'prodi' => Prodi::withoutDataScope()->where('aktif', true)->count(),
        ];
    }

    /** @return array{beranda: string, pengumuman: string, kontak: string, masuk: string} */
    public static function tautan(): array
    {
        return ['beranda' => self::url('home'), 'pengumuman' => self::url('situs.pengumuman'), 'kontak' => self::url('situs.kontak'), 'masuk' => route('dk.login')];
    }

    /** Hosts whose map embeds may be shown on the contact page. */
    public const PETA_PATTERN = '#^https://(www\.google\.com/maps/embed\?|maps\.google\.com/maps\?.*output=embed|www\.openstreetmap\.org/export/embed\.html\?)#i';

    /** @return Builder<Halaman> published pages, in menu order */
    public static function halamanQuery(): Builder
    {
        return Halaman::query()->terbit()->orderBy('urutan')->orderBy('id');
    }

    /** @return list<array{judul: string, url: string, aktif: bool}> published pages shown in the menu */
    public static function halamanMenu(): array
    {
        $current = request()->route('halaman');

        return self::halamanQuery()->where('tampil_di_menu', true)->get()
            ->map(fn (Halaman $h) => [
                'judul' => (string) $h->getTranslation('judul', app()->getLocale()),
                'url' => self::url('situs.halaman', ['halaman' => $h->slug]),
                'aktif' => $current === $h->slug,
            ])->values()->all();
    }

    /** @return array{judul: string, isi: HtmlString, gambar: string|null, url: string, diperbarui: string|null} */
    public static function halaman(Halaman $h): array
    {
        $locale = app()->getLocale();

        return [
            'judul' => (string) $h->getTranslation('judul', $locale),
            'isi' => new HtmlString(HtmlSanitizer::clean((string) $h->getTranslation('isi', $locale))), // printed as HTML with {{ }}
            'gambar' => $h->gambarUrl(),
            'url' => self::url('situs.halaman', ['halaman' => $h->slug]),
            'diperbarui' => $h->updated_at?->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')))->translatedFormat('j F Y'),
        ];
    }

    /** @return array{nama: string, alamat: string|null, telepon: string|null, email: string|null, website: string|null, whatsapp: string|null, whatsapp_url: string|null, jam: string|null, peta: string|null} */
    public static function kontak(): array
    {
        $text = fn (string $key) => ($v = trim((string) setting($key, ''))) !== '' ? $v : null;
        $jam = setting('kampus.kontak.jam');
        $jam = is_array($jam) ? Label::from($jam)->resolve() : (string) $jam;
        $peta = $text('kampus.kontak.peta');
        $wa = $text('kampus.kontak.whatsapp');
        $waDigits = $wa !== null ? preg_replace('/\D+/', '', (string) preg_replace('/^0/', '62', $wa)) : null;

        return [
            'nama' => (string) (setting('general.identity.name') ?: config('app.name')),
            'alamat' => $text('general.identity.address'),
            'telepon' => $text('general.identity.phone'),
            'email' => $text('general.identity.email'),
            'website' => $text('general.identity.website'),
            'whatsapp' => $wa,
            'whatsapp_url' => $waDigits ? 'https://wa.me/'.$waDigits : null,
            'jam' => trim($jam) !== '' ? trim($jam) : null,
            'peta' => $peta !== null && preg_match(self::PETA_PATTERN, $peta) === 1 ? $peta : null,
        ];
    }

    /**
     * URL of a frontend route in the current language (no prefix for the default language).
     *
     * @param  array<string, mixed>  $params
     */
    public static function url(string $name, array $params = []): string
    {
        $locale = app()->getLocale();

        return $locale === Locales::default() || ! app('router')->has(Locales::ROUTE_PREFIX.$name)
            ? route($name, $params)
            : route(Locales::ROUTE_PREFIX.$name, ['locale' => $locale, ...$params]);
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Situs;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pengumuman\Models\Pengumuman;
use Digitalku\Core\Access\Scopes\DataScope;
use Digitalku\Core\Localization\Locales;
use Illuminate\Database\Eloquent\Builder;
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

    /** @return array{beranda: string, pengumuman: string, masuk: string} */
    public static function tautan(): array
    {
        return ['beranda' => self::url('home'), 'pengumuman' => self::url('situs.pengumuman'), 'masuk' => route('dk.login')];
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

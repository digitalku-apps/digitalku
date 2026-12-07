<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Pengurus;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Support\Url;
use Digitalku\Core\Localization\Locales;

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
            ],
            'menu' => [
                ['label' => __('desa::desa.situs.menu_beranda'), 'url' => Url::to('home')],
                ['label' => __('desa::desa.situs.menu_profil'), 'url' => Url::to('profil')],
                ['label' => __('desa::desa.situs.menu_pemerintahan'), 'url' => Url::to('pemerintahan')],
                ['label' => __('desa::desa.situs.menu_lembaga'), 'url' => Url::to('lembaga')],
            ],
        ];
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

<?php

declare(strict_types=1);

namespace App\Desa\Install;

use App\Desa\Pemerintahan\Models\Perangkat;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Steps\Context;
use Digitalku\Modules\Installer\Steps\Step;
use Digitalku\Modules\Installer\Steps\StepField;

/** Installer step (spec 50 §15): village identity, the village head and the frontend theme. */
class DesaStep extends Step
{
    public const array THEMES = ['asri', 'modern', 'minimal', 'pesisir', 'tani', 'wisata'];

    public function key(): string
    {
        return 'desa_identitas';
    }

    public function label(): string
    {
        return __('desa::desa.install.label');
    }

    public function description(): ?string
    {
        return __('desa::desa.install.description');
    }

    public function fields(Context $context): array
    {
        $t = fn (string $k) => __('desa::desa.install.'.$k);
        $s = fn (string $k) => __('desa::desa.settings.profil.'.$k);

        return [
            StepField::make('jenis', 'select', $s('jenis'))->default(setting('desa.profil.jenis', 'desa'))
                ->options(['desa' => $s('jenis_desa'), 'kelurahan' => $s('jenis_kelurahan')]),
            StepField::make('kecamatan', 'text', $s('kecamatan'))->default(setting('desa.profil.kecamatan')),
            StepField::make('kabupaten', 'text', $s('kabupaten'))->help($s('kabupaten_help'))->default(setting('desa.profil.kabupaten')),
            StepField::make('provinsi', 'text', $s('provinsi'))->default(setting('desa.profil.provinsi')),
            StepField::make('alamat', 'textarea', $t('alamat'))->default(setting('general.identity.address')),
            StepField::make('telepon', 'text', $t('telepon'))->default(setting('general.identity.phone')),
            StepField::make('email', 'email', $t('email'))->help($t('email_help'))->default(setting('general.identity.email')),
            StepField::make('kepala_desa', 'text', $t('kepala_desa'))->help($t('kepala_desa_help'))->default(Perangkat::kepalaDesa()?->nama),
            StepField::make('theme', 'select', $t('theme'))->help($t('theme_help'))->default('asri')
                ->options(array_combine(self::THEMES, array_map(fn (string $n) => $t('theme_'.$n), self::THEMES))),
        ];
    }

    public function rules(Context $context): array
    {
        return [
            'jenis' => ['required', 'in:desa,kelurahan'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'kepala_desa' => ['nullable', 'string', 'max:150'],
            'theme' => ['required', 'in:'.implode(',', self::THEMES)],
        ];
    }

    public function handle(array $input, Context $context): void
    {
        settings()->setMany([
            'desa.profil.jenis' => $input['jenis'],
            'desa.profil.kecamatan' => $input['kecamatan'] ?? null,
            'desa.profil.kabupaten' => $input['kabupaten'] ?? null,
            'desa.profil.provinsi' => $input['provinsi'] ?? null,
            'general.identity.address' => $input['alamat'] ?? null,
            'general.identity.phone' => $input['telepon'] ?? null,
            'general.identity.email' => $input['email'] ?? null,
            'seo.organization.type' => 'GovernmentOrganization',
        ]);

        $nama = trim((string) ($input['kepala_desa'] ?? ''));
        if ($nama !== '') {
            $jabatan = $input['jenis'] === 'kelurahan' ? __('desa::desa.install.jabatan_lurah') : __('desa::desa.install.jabatan_kepala_desa');
            ($kepala = Perangkat::kepalaDesa()) !== null
                ? $kepala->update(['nama' => $nama])
                : Perangkat::query()->create(['nama' => $nama, 'jabatan' => $jabatan, 'kepala_desa' => true, 'aktif' => true]);
        }

        $theme = app(ThemeManager::class)->activate((string) $input['theme']);
        $context->say(__('desa::desa.install.done', ['theme' => $theme->title->resolve(app()->getLocale())]));
    }
}

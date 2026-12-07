<?php

declare(strict_types=1);

namespace App\Desa\Halaman\Livewire;

use App\Desa\Halaman\Models\Halaman;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class HalamanForm extends MasterForm
{
    protected function model(): string
    {
        return Halaman::class;
    }

    protected function permission(): string
    {
        return 'desa.halaman';
    }

    protected function drawerName(): string
    {
        return 'desa-halaman-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.halaman.create' : 'desa::desa.halaman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.halaman.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:150']),
            Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_halaman')->rules(['nullable', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::editor('isi')->label($t('isi'))->rules(['nullable', 'string', 'max:300000']),
            Field::select('layout')->label($t('layout'))->help($t('layout_help'))->options(fn () => $this->layouts())->rules(['nullable', 'string', 'max:40']),
            Grid::make(3, [
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('tampil_menu')->label($t('tampil_menu'))->default(true),
                Field::toggle('terbit')->label($t('terbit'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Halaman::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'halaman', 150);
        }
        parent::fillRecord($record, $data);
    }

    /** @return array<string, string> layouts offered by the active theme */
    private function layouts(): array
    {
        $theme = app(ThemeManager::class)->current();

        return collect($theme !== null ? $theme->layouts : ['default'])->mapWithKeys(fn (string $l) => [$l => $l])->all();
    }
}

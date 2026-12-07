<?php

declare(strict_types=1);

namespace App\News\Halaman\Livewire;

use App\News\Halaman\Models\Page;
use App\News\Support\MasterForm;
use App\News\Support\Slug;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class HalamanForm extends MasterForm
{
    protected function model(): string
    {
        return Page::class;
    }

    protected function permission(): string
    {
        return 'news.halaman';
    }

    protected function drawerName(): string
    {
        return 'news-halaman-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.halaman.create' : 'news::news.halaman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.halaman.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:150']),
            Field::text('slug')->label($t('slug'))->help(__('news::news.slug_help'))->unique('news_pages')->rules(['nullable', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::editor('isi')->label($t('isi'))->rules(['nullable', 'string', 'max:300000']),
            Field::select('layout')->label($t('layout'))->help($t('layout_help'))->options(fn () => $this->layouts())->rules(['nullable', 'string', 'max:40']),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('tampil_redaksi')->label($t('tampil_redaksi'))->help($t('tampil_redaksi_help'))->default(false),
            ]),
            Grid::make(2, [
                Field::toggle('tampil_menu')->label($t('tampil_menu'))->default(true),
                Field::toggle('terbit')->label($t('terbit'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Page::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'halaman', 150);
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

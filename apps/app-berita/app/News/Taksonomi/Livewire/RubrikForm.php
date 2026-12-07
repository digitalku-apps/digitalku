<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Situs\Portal;
use App\News\Support\MasterForm;
use App\News\Support\Slug;
use App\News\Taksonomi\Models\Category;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RubrikForm extends MasterForm
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function permission(): string
    {
        return 'news.rubrik';
    }

    protected function drawerName(): string
    {
        return 'news-rubrik-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.rubrik.create' : 'news::news.rubrik.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.rubrik.'.$k);
        $self = $this->recordId !== null ? (int) $this->recordId : null;

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100']),
            Field::select('parent_id')->label($t('induk'))->help($t('induk_help'))->options(fn () => Category::parentOptions($self))
                ->rules(['nullable', 'integer', 'exists:news_categories,id']),
            Field::text('slug')->label($t('slug'))->help(__('news::news.slug_help'))->unique('news_categories')
                ->rules(['nullable', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(self::terlarang())]),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['max:1000']),
            Grid::make(2, [
                Field::color('warna')->label($t('warna'))->rules(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
            Grid::make(2, [
                Field::toggle('tampil_menu')->label($t('tampil_menu'))->default(true),
                Field::toggle('aktif')->label(__('news::news.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $parent = ($data['parent_id'] ?? null) !== null ? Category::query()->find((int) $data['parent_id']) : null;
        // Two levels only: the parent must be top-level, and a section with sub-sections stays top-level.
        if ($parent !== null && ($parent->parent_id !== null || $parent->getKey() === $record->getKey()
            || ($record->exists && $record instanceof Category && $record->children()->exists()))) {
            throw ValidationException::withMessages(['data.parent_id' => __('news::news.rubrik.dua_tingkat')]);
        }
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Category::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'rubrik');
            if (in_array($data['slug'], self::terlarang(), true)) {
                $data['slug'] = Slug::unique(Category::class, $data['slug'].'-rubrik', $record->getKey(), 'rubrik');
            }
        }
        parent::fillRecord($record, $data);
    }

    /**
     * Slugs taken by fixed routes and language prefixes.
     *
     * @return list<string>
     */
    private static function terlarang(): array
    {
        return [...array_keys(Locales::all()), ...Portal::RESERVED];
    }
}

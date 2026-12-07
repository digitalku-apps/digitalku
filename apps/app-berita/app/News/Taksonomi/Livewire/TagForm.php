<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Support\MasterForm;
use App\News\Support\Slug;
use App\News\Taksonomi\Models\Tag;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Database\Eloquent\Model;

class TagForm extends MasterForm
{
    protected function model(): string
    {
        return Tag::class;
    }

    protected function permission(): string
    {
        return 'news.tag';
    }

    protected function drawerName(): string
    {
        return 'news-tag-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.tag.create' : 'news::news.tag.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.tag.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->unique('news_tags')->rules(['max:80']),
            Field::text('slug')->label($t('slug'))->help(__('news::news.slug_help'))->unique('news_tags')->rules(['nullable', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Tag::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'tag', 90);
        }
        parent::fillRecord($record, $data);
    }
}

<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Support\MasterForm;
use App\News\Support\Media;
use App\News\Support\Slug;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class TopikForm extends MasterForm
{
    protected function model(): string
    {
        return Topic::class;
    }

    protected function permission(): string
    {
        return 'news.topik';
    }

    protected function drawerName(): string
    {
        return 'news-topik-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.topik.create' : 'news::news.topik.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.topik.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:150']),
            Field::text('slug')->label($t('slug'))->help(__('news::news.slug_help'))->unique('news_topics')->rules(['nullable', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['max:2000']),
            Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Topic::DISK, 'berita/topik')->maxSize(2048)->mediaPicker(),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('aktif')->label(__('news::news.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Topic::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'topik', 150);
        }
        if (array_key_exists('gambar', $data) && $record->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($record->getOriginal('gambar'), Topic::DISK);
        }
        parent::fillRecord($record, $data);
    }
}

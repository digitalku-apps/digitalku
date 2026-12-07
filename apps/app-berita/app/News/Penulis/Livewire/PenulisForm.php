<?php

declare(strict_types=1);

namespace App\News\Penulis\Livewire;

use App\Models\User;
use App\News\Penulis\Models\Author;
use App\News\Penulis\Profil;
use App\News\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class PenulisForm extends MasterForm
{
    protected function model(): string
    {
        return Author::class;
    }

    protected function permission(): string
    {
        return 'news.penulis';
    }

    protected function drawerName(): string
    {
        return 'news-penulis-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.penulis.create' : 'news::news.penulis.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.penulis.'.$k);
        $self = $this->recordId !== null ? Author::query()->whereKey($this->recordId)->value('user_id') : null;

        return [
            Field::select('user_id')->label($t('akun'))->help($t('akun_help'))->required()->searchable()
                ->options(fn () => User::query()->whereDoesntHave('newsAuthor', fn ($q) => $q->where('user_id', '!=', $self ?? 0))
                    ->orderBy('name')->get(['id', 'name', 'username'])->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->username})"])->all())
                ->unique('news_authors')->rules(['integer', 'exists:users,id']),
            ...Profil::fields(),
            Field::text('slug')->label($t('slug'))->help(__('news::news.slug_help'))->unique('news_authors')->rules(['nullable', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::text('jabatan')->label($t('jabatan'))->rules(['nullable', 'max:100']),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->help($t('urutan_help'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('tampil_redaksi')->label($t('tampil_redaksi'))->default(true),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        abort_unless(auth()->user()?->can('news.penulis.update') ?? false, 403);
        $author = Author::query()->findOrFail($id);

        return Profil::values($author);
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if ($record instanceof Author) {
            Profil::fill($record, $data);
        }
    }
}

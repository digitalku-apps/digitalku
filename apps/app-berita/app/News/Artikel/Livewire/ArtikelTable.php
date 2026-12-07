<?php

declare(strict_types=1);

namespace App\News\Artikel\Livewire;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Artikel\Redaksi;
use App\News\Taksonomi\Models\Category;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Article list; writers and contributors only see their own articles (spec 40 §3). */
class ArtikelTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('news.artikel.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Article::query()->with(['category', 'author.newsAuthor']);
    }

    protected function scope(Builder $query): Builder
    {
        $u = auth()->user();

        return $u instanceof User && ! $u->can('news.artikel.semua') ? $query->where('author_id', $u->id) : $query;
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('updated_at')->orderByDesc('id');
    }

    protected function exportable(): bool|string
    {
        return 'news.artikel.export';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.artikel.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable()->html(fn (Model $a) => $a instanceof Article
                ? new HtmlString('<a href="'.e(route('dk.news.admin.artikel.edit', $a->id)).'" class="font-medium text-gray-900 hover:text-primary-600 hover:underline dark:text-gray-100" data-news-artikel-link>'.e($a->judul).'</a>'
                    .($a->headline ? ' <span class="text-xs text-primary-600">★</span>' : '').($a->breaking ? ' <span class="text-xs font-semibold text-danger-600">'.e($t('breaking')).'</span>' : ''))
                : new HtmlString('')),
            Column::make('category_id')->label($t('rubrik'))->format(fn ($v, Model $a) => $a instanceof Article ? (string) $a->category?->nama : '')->priority(2),
            Column::make('author_id')->label($t('penulis'))->format(fn ($v, Model $a) => $a instanceof Article ? (string) $a->byline() : '')->priority(2),
            Column::make('status')->label($t('status_kolom'))
                ->badge(collect(Article::WARNA)->mapWithKeys(fn (string $warna, string $s) => [$t('status.'.$s) => $warna])->all())
                ->format(fn ($v, Model $a) => $a instanceof Article ? [$a->statusLabel()] : []),
            Column::make('diterbitkan_at')->label($t('waktu_terbit'))->dateTime()->sortable()->priority(3),
            Column::make('jumlah_baca')->label($t('dibaca'))->alignEnd()->sortable()->priority(3),
            Column::make('updated_at')->label($t('diperbarui'))->dateTime()->sortable()->hidden(),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('news::news.artikel.'.$k);

        return [
            Filter::select('status')->label($t('status_kolom'))
                ->options(collect([Article::DRAF, Article::REVIEW, Article::TERJADWAL, Article::TERBIT, Article::ARSIP])->mapWithKeys(fn ($s) => [$s => $t('status.'.$s)])->all())
                ->query(fn (Builder $q, string $v) => match ($v) {
                    Article::TERJADWAL => $q->where('status', Article::TERBIT)->where('diterbitkan_at', '>', now()),
                    Article::TERBIT => $q->where('status', Article::TERBIT)->where('diterbitkan_at', '<=', now()),
                    default => $q->where('status', $v),
                }),
            Filter::select('category_id')->label($t('rubrik'))->options(fn () => Category::options()),
            Filter::toggle('headline')->label($t('headline')),
            Filter::toggle('breaking')->label($t('breaking')),
            Filter::date('diterbitkan_at')->label($t('waktu_terbit'))->advanced(),
        ];
    }

    protected function actions(): array
    {
        $redaksi = app(Redaksi::class);
        $u = auth()->user();

        return [
            Action::make('edit')->label(__('dk::ui.form.edit'))->icon('pencil')->url(fn (Model $a) => route('dk.news.admin.artikel.edit', $a->getKey())),
            Action::make('delete')->label(__('news::news.delete'))->icon('trash-2')->danger()->confirm(__('news::news.artikel.hapus_confirm'))
                ->can('news.artikel.delete')
                ->visible(fn (Model $a) => $u instanceof User && $a instanceof Article && $redaksi->bolehHapus($u, $a))
                ->handle(function (Model $a) use ($redaksi, $u) {
                    abort_unless($u instanceof User && $a instanceof Article && $redaksi->bolehHapus($u, $a), 403);
                    $a->delete();
                    $this->dispatch('dk-toast', message: __('news::news.artikel.dihapus'), type: 'success');
                }),
        ];
    }
}

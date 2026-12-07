<?php

declare(strict_types=1);

namespace App\News\Komentar\Livewire;

use App\Models\User;
use App\News\Komentar\Models\Block;
use App\News\Komentar\Models\Comment;
use App\News\Komentar\Moderasi;
use App\News\Situs\Portal;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Comment moderation (spec 40 §7): waiting first; approve, spam, delete (also in bulk), block email/IP. */
class KomentarTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('news.komentar.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Comment::query()->with(['article.category.parent', 'parent']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Comment::MENUNGGU])->orderByDesc('created_at')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.komentar.'.$k);

        return [
            Column::make('isi')->label($t('isi'))->searchable()->html(fn (Model $c) => $c instanceof Comment
                ? new HtmlString('<div class="max-w-xl whitespace-normal" data-news-komentar="'.$c->id.'">'
                    .'<p class="text-xs text-gray-500"><span class="font-medium text-gray-900 dark:text-gray-100">'.e($c->nama).'</span> · '.e($c->email).($c->ip ? ' · '.e($c->ip) : '').'</p>'
                    .($c->parent !== null ? '<p class="text-xs text-gray-500">↳ '.e(__('news::news.komentar.membalas', ['nama' => $c->parent->nama])).'</p>' : '')
                    .'<p class="text-sm">'.nl2br(e(Str::limit($c->isi, 400))).'</p></div>')
                : new HtmlString('')),
            Column::make('nama')->label($t('nama'))->searchable()->hidden(),
            Column::make('email')->label($t('email'))->searchable()->hidden(),
            Column::make('article_id')->label($t('artikel'))->priority(2)->html(fn (Model $c) => $c instanceof Comment && $c->article !== null
                ? new HtmlString('<a href="'.e(Portal::artikelUrl($c->article)).'#komentar" target="_blank" rel="noopener" class="hover:underline">'.e(Str::limit($c->article->judul, 60)).'</a>')
                : new HtmlString('')),
            Column::make('status')->label($t('status_kolom'))
                ->badge(collect(Comment::WARNA)->mapWithKeys(fn (string $warna, string $s) => [$t('status.'.$s) => $warna])->all())
                ->format(fn ($v) => [$t('status.'.$v)]),
            Column::make('created_at')->label($t('waktu'))->dateTime()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('news::news.komentar.'.$k);

        return [
            Filter::select('status')->label($t('status_kolom'))->options(collect(Comment::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status.'.$s)])->all()),
            Filter::date('created_at')->label($t('waktu'))->advanced(),
        ];
    }

    protected function actions(): array
    {
        $t = fn (string $k) => __('news::news.komentar.'.$k);
        $m = app(Moderasi::class);

        return [
            Action::make('setujui')->label($t('setujui'))->icon('check')->can('news.komentar.moderasi')
                ->visible(fn (Model $c) => $c instanceof Comment && $c->status !== Comment::TERBIT)
                ->handle(fn (Model $c) => $this->selesai($m->setujui([$c]), 'disetujui')),
            Action::make('spam')->label($t('tandai_spam'))->icon('shield-alert')->can('news.komentar.moderasi')
                ->visible(fn (Model $c) => $c instanceof Comment && $c->status !== Comment::SPAM)
                ->handle(fn (Model $c) => $this->selesai($m->spam([$c]), 'dispam')),
            Action::make('blokir_email')->label($t('blokir_email'))->icon('mail-x')->can('news.komentar.blokir')->confirm($t('blokir_confirm'))
                ->handle(fn (Model $c) => $this->blokir($c, Block::EMAIL)),
            Action::make('blokir_ip')->label($t('blokir_ip'))->icon('ban')->can('news.komentar.blokir')->confirm($t('blokir_confirm'))
                ->visible(fn (Model $c) => $c instanceof Comment && $c->ip !== null)
                ->handle(fn (Model $c) => $this->blokir($c, Block::IP)),
            Action::make('delete')->label(__('news::news.delete'))->icon('trash-2')->danger()->confirm($t('hapus_confirm'))->can('news.komentar.delete')
                ->handle(function (Model $c) {
                    $c->delete();
                    $this->selesai(1, 'dihapus');
                }),
        ];
    }

    protected function bulkActions(): array
    {
        $t = fn (string $k) => __('news::news.komentar.'.$k);
        $m = app(Moderasi::class);

        return [
            BulkAction::make('setujui')->label($t('setujui'))->icon('check')->can('news.komentar.moderasi')
                ->handle(fn (Collection $c) => $this->selesai($m->setujui($c), 'disetujui')),
            BulkAction::make('spam')->label($t('tandai_spam'))->icon('shield-alert')->can('news.komentar.moderasi')
                ->handle(fn (Collection $c) => $this->selesai($m->spam($c), 'dispam')),
            BulkAction::make('delete')->label(__('news::news.delete'))->icon('trash-2')->danger()->confirm($t('hapus_massal_confirm'))->can('news.komentar.delete')
                ->handle(function (Collection $c) {
                    $c->each->delete();
                    $this->selesai($c->count(), 'dihapus');
                }),
        ];
    }

    private function blokir(Model $c, string $jenis): void
    {
        $u = auth()->user();
        abort_unless($c instanceof Comment && $u instanceof User, 403);
        app(Moderasi::class)->blokir($jenis, (string) ($jenis === Block::EMAIL ? $c->email : $c->ip), $u);
        app(Moderasi::class)->spam(Comment::query()->where($jenis === Block::EMAIL ? 'email' : 'ip', $jenis === Block::EMAIL ? $c->email : $c->ip)->get());
        $this->dispatch('dk-toast', message: __('news::news.komentar.diblokir'), type: 'success');
    }

    private function selesai(int $n, string $pesan): void
    {
        $this->dispatch('dk-toast', message: trans_choice('news::news.komentar.'.$pesan, $n, ['n' => $n]), type: 'success');
    }
}

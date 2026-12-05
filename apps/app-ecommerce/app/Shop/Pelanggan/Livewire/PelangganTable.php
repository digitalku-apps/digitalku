<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Livewire;

use App\Shop\Pelanggan\Models\Customer;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Store customers (admin): list, (de)activate, export; the name opens the customer page. */
class PelangganTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('shop.pelanggan.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Customer::query()->withCount('addresses');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'shop.pelanggan.export';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.pelanggan.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable()
                ->html(fn (Model $c): HtmlString => new HtmlString('<a href="'.e(route('dk.shop.admin.pelanggan.show', $c->getKey())).'" class="font-medium hover:underline" data-shop-pelanggan-link>'.e((string) $c->getAttribute('nama')).'</a>')),
            Column::make('email')->label($t('email'))->searchable()->sortable(),
            Column::make('telepon')->label($t('telepon'))->searchable()->priority(3),
            Column::make('email_verified_at')->label($t('verifikasi'))
                ->badge([$t('terverifikasi') => 'success', $t('belum_verifikasi') => 'warning'])
                ->format(fn ($v) => [$v !== null ? $t('terverifikasi') : $t('belum_verifikasi')])->priority(2),
            Column::make('aktif')->label($t('status'))
                ->badge([$t('aktif') => 'success', $t('nonaktif') => 'gray'])
                ->format(fn ($v) => [$v ? $t('aktif') : $t('nonaktif')]),
            Column::make('addresses_count')->label($t('jumlah_alamat'))->alignEnd()->priority(4),
            Column::make('login_terakhir_at')->label($t('login_terakhir'))->dateTime()->sortable()->priority(4),
            Column::make('created_at')->label($t('terdaftar'))->date()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.pelanggan.'.$k);

        return [
            Filter::select('aktif')->label($t('status'))->options(['1' => $t('aktif'), '0' => $t('nonaktif')])
                ->query(fn (Builder $q, $v) => $q->where('aktif', $v === '1')),
            Filter::select('verifikasi')->label($t('verifikasi'))->options(['1' => $t('terverifikasi'), '0' => $t('belum_verifikasi')])
                ->query(fn (Builder $q, $v) => $v === '1' ? $q->whereNotNull('email_verified_at') : $q->whereNull('email_verified_at')),
        ];
    }

    protected function actions(): array
    {
        $t = fn (string $k) => __('shop::shop.pelanggan.'.$k);

        return [
            Action::make('open')->label(__('shop::shop.produk.open'))->icon('square-arrow-out-up-right')->url(fn (Model $c) => route('dk.shop.admin.pelanggan.show', $c->getKey())),
            Action::make('nonaktifkan')->label($t('nonaktifkan'))->icon('user-x')->danger()->confirm($t('nonaktifkan_confirm'))
                ->can('shop.pelanggan.update')->visible(fn (Model $c) => $c instanceof Customer && $c->aktif)
                ->handle(fn (Model $c) => $this->setAktif($c, false)),
            Action::make('aktifkan')->label($t('aktifkan'))->icon('user-check')
                ->can('shop.pelanggan.update')->visible(fn (Model $c) => $c instanceof Customer && ! $c->aktif)
                ->handle(fn (Model $c) => $this->setAktif($c, true)),
        ];
    }

    private function setAktif(Model $c, bool $aktif): void
    {
        if (! $c instanceof Customer) {
            return;
        }
        // Deactivating also ends "remember me" sessions on the next request (middleware checks aktif).
        $c->forceFill(['aktif' => $aktif, 'remember_token' => $aktif ? $c->getRememberToken() : null])->save();
        $this->dispatch('dk-toast', message: __('shop::shop.pelanggan.'.($aktif ? 'diaktifkan' : 'dinonaktifkan')), type: 'success');
    }
}

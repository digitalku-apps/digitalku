<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Livewire;

use App\Shop\Katalog\Models\Product;
use App\Shop\Laporan\Laporan;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Unduhan\Models\Download;
use App\Shop\Unduhan\Unduhan;
use App\Shop\Wishlist\Models\Wishlist;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Customer page (admin): profile, spending, addresses, orders, wishlist and downloads. */
class PelangganDetail extends Component
{
    #[Locked]
    public int $customerId;

    public function mount(int $customerId): void
    {
        abort_unless(auth()->user()?->can('shop.pelanggan.view') ?? false, 403);
        $this->customerId = $customerId;
    }

    public function setAktif(bool $aktif): void
    {
        abort_unless(auth()->user()?->can('shop.pelanggan.update') ?? false, 403);
        $c = $this->customer();
        abort_if($c->trashed(), 403);
        // Deactivating also ends "remember me" sessions on the next request (middleware checks aktif).
        $c->forceFill(['aktif' => $aktif, 'remember_token' => $aktif ? $c->getRememberToken() : null])->save();
        $this->dispatch('dk-toast', message: __('shop::shop.pelanggan.'.($aktif ? 'diaktifkan' : 'dinonaktifkan')), type: 'success');
    }

    public function render(): View
    {
        $c = $this->customer();
        $terjual = Order::query()->where('customer_id', $c->id)->whereIn('status', Laporan::TERJUAL);
        $jumlahTerjual = (clone $terjual)->count();
        $belanja = (int) (clone $terjual)->sum('total');

        return view('shop::livewire.pelanggan-detail', [
            'c' => $c,
            'ringkasan' => [
                'pesanan' => Order::query()->where('customer_id', $c->id)->count(),
                'belanja' => $belanja,
                'rata' => $jumlahTerjual > 0 ? intdiv($belanja, $jumlahTerjual) : 0,
                'terakhir' => Order::query()->where('customer_id', $c->id)->max('created_at'),
            ],
            'alamat' => $c->addresses()->get(),
            'pesanan' => Order::query()->where('customer_id', $c->id)->latest('id')->limit(20)->get(),
            'wishlist' => Product::withTrashed()->whereIn('id', Wishlist::query()->where('customer_id', $c->id)->select('product_id'))->get(),
            'unduhan' => Download::query()->whereHas('order', fn ($q) => $q->where('customer_id', $c->id))->with(['item.product', 'order'])->latest('id')->get(),
            'unduhStatus' => fn (Download $d) => app(Unduhan::class)->status($d),
        ]);
    }

    private function customer(): Customer
    {
        return Customer::withTrashed()->findOrFail($this->customerId);
    }
}

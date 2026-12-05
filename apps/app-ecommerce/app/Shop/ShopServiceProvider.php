<?php

declare(strict_types=1);

namespace App\Shop;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Payment\PaymentRegistry;
use Digitalku\Modules\Seo\Sitemap\SitemapEntry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

/**
 * E-commerce domain (spec 30). Lives in the app, but plugs into core like a
 * module: views/lang under "shop::", admin routes under /admin/shop
 * (dk.shop.admin.*), migrations in app/Shop/database.
 */
class ShopServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['manajer-toko', 'staf-gudang', 'kasir', 'cs'];

    public function name(): string
    {
        return 'shop';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(Stok\Stok::class);
        $this->app->singleton(Katalog\Katalog::class);
        $this->app->singleton(Keranjang\Keranjang::class);
        $this->app->singleton(Pesanan\Pesanan::class);
        $this->app->singleton(Pesanan\Transfer::class);
        $this->app->singleton(Promo\Kupon::class);
        $this->app->singleton(Kasir\Kasir::class);
        $this->app->singleton(Laporan\Laporan::class);
        $this->app->singleton(Laporan\Dasbor::class);
        $this->app->scoped(Situs\Etalase::class);
        // module-shipping (spec 30 §9) when enabled, else the simple rates from Settings → Toko → Pengiriman.
        $this->app->bindIf(Pesanan\Pengiriman\PenyediaOngkir::class, fn ($app) => Pesanan\Pengiriman\Resi::modulAktif()
            ? $app->make(Pesanan\Pengiriman\OngkirModul::class)
            : $app->make(Pesanan\Pengiriman\OngkirSederhana::class));
        $this->app->singleton(Pesanan\Pengiriman\Resi::class);
    }

    public function boot(): void
    {
        parent::boot();
        $this->app->make(Router::class)->aliasMiddleware('shop.pelanggan', Pelanggan\Http\Pelanggan::class);

        if ($this->app->runningInConsole()) {
            $this->commands([Pesanan\Console\KedaluwarsaCommand::class]);
        }
        // Unpaid orders past the deadline release their stock.
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('shop:pesanan-kedaluwarsa')->everyFiveMinutes()->withoutOverlapping());

        // Every store page gets the shared $toko data (name, links, cart count, categories); themes never query.
        View::composer(['theme::*', 'frontend.*'], fn ($view) => $view->with('toko', $this->app->make(Situs\Etalase::class)->toko()));
        // Installer (module-installer): store details + theme, shipping origin, demo store (spec 30 §15).
        $this->callAfterResolving(InstallerRegistry::class, fn (InstallerRegistry $installer) => $installer
            ->add(new Install\TokoStep, after: 'identity')
            ->add(new Install\AsalKirimStep, after: 'shop_toko')
            ->demo(Install\DemoSeeder::class));
        // Sitemap (module-seo): products and categories.
        $this->callAfterResolving(SitemapRegistry::class, fn (SitemapRegistry $sitemap) => $sitemap
            ->add('shop.produk', fn () => Katalog\Models\Product::query()->terbit()->select(['id', 'slug', 'updated_at'])->lazy()
                ->map(fn (Katalog\Models\Product $p) => SitemapEntry::route('produk.lihat', ['slug' => $p->slug])->lastModified($p->getAttribute('updated_at'))->priority(0.8)))
            ->add('shop.kategori', fn () => Katalog\Models\Category::query()->where('aktif', true)->select(['id', 'slug', 'updated_at'])->lazy()
                ->map(fn (Katalog\Models\Category $k) => SitemapEntry::route('kategori', ['slug' => $k->slug])->lastModified($k->getAttribute('updated_at'))->priority(0.6))));

        // Online payment of orders (module-payment, Midtrans); offered at checkout only while it is enabled.
        $this->callAfterResolving(PaymentRegistry::class, fn (PaymentRegistry $payments) => $payments
            ->payable(Pesanan\Pembayaran\BayarOnline::TYPE, Pesanan\Pembayaran\BayarOnline::class, 'shop::shop.pesanan.bayar_online_tipe'));

        foreach ([
            'kategori-table' => Katalog\Livewire\KategoriTable::class, 'kategori-form' => Katalog\Livewire\KategoriForm::class,
            'merek-table' => Katalog\Livewire\MerekTable::class, 'merek-form' => Katalog\Livewire\MerekForm::class,
            'atribut-table' => Katalog\Livewire\AtributTable::class, 'atribut-form' => Katalog\Livewire\AtributForm::class,
            'produk-table' => Katalog\Livewire\ProdukTable::class, 'produk-form' => Katalog\Livewire\ProdukForm::class,
            'produk-detail' => Katalog\Livewire\ProdukDetail::class, 'varian-form' => Katalog\Livewire\VarianForm::class,
            'stok-table' => Stok\Livewire\StokTable::class, 'stok-form' => Stok\Livewire\StokForm::class,
            'mutasi-table' => Stok\Livewire\MutasiTable::class,
            'pelanggan-table' => Pelanggan\Livewire\PelangganTable::class,
            'pelanggan-detail' => Pelanggan\Livewire\PelangganDetail::class,
            'kasir' => Kasir\Livewire\Kasir::class,
            'laporan' => Laporan\Livewire\LaporanToko::class,
            'kupon-table' => Promo\Livewire\KuponTable::class, 'kupon-form' => Promo\Livewire\KuponForm::class,
            'pesanan-table' => Pesanan\Livewire\PesananTable::class,
            'pesanan-detail' => Pesanan\Livewire\PesananDetail::class,
        ] as $name => $class) {
            Livewire::component('shop-'.$name, $class);
        }
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "shop::shop.permissions.{$k}";
        $crud = ['view', 'create', 'update', 'delete', 'export'];

        $permissions->group('shop', $l('group'))
            ->resource('produk', $crud, $l('produk'))
            ->resource('kategori', $crud, $l('kategori'))
            ->resource('merek', $crud, $l('merek'))
            ->resource('atribut', $crud, $l('atribut'))
            ->resource('stok', ['view', 'update', 'export'], $l('stok'))
            ->resource('pelanggan', ['view', 'update', 'export'], $l('pelanggan'))
            ->resource('pesanan', ['view', 'update', 'cancel', 'export'], $l('pesanan'))
            ->resource('kupon', $crud, $l('kupon'))
            ->resource('pos', ['use', 'discount', 'refund'], $l('pos'))
            ->resource('laporan', ['view', 'export'], $l('laporan'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "shop::shop.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'shop.*')
            ->grant('manajer-toko', ['shop.*'])
            ->grant('staf-gudang', ['shop.produk.view', 'shop.kategori.view', 'shop.stok.*', 'shop.pesanan.view', 'shop.pesanan.update'])
            ->grant('kasir', ['shop.produk.view', 'shop.stok.view', 'shop.pesanan.view', 'shop.pos.use'])
            ->grant('cs', ['shop.produk.view', 'shop.stok.view', 'shop.pelanggan.view', 'shop.pesanan.view', 'shop.pesanan.update']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('toko', 'shop::shop.menu.group_toko', 90)
            ->group('katalog', 'shop::shop.menu.group_katalog', 100)
            ->group('toko-laporan', 'shop::shop.menu.group_laporan', 120);

        $items = [
            // key => [icon, route, permission, group, order]
            'kasir' => ['scan-barcode', 'kasir', 'shop.pos.use', 'toko', 5],
            'pesanan' => ['shopping-bag', 'pesanan', 'shop.pesanan.view', 'toko', 10],
            'kupon' => ['ticket-percent', 'kupon', 'shop.kupon.view', 'toko', 30],
            'pelanggan' => ['users', 'pelanggan', 'shop.pelanggan.view', 'toko', 50],
            'produk' => ['package', 'produk', 'shop.produk.view', 'katalog', 10],
            'kategori' => ['folder-tree', 'kategori', 'shop.kategori.view', 'katalog', 20],
            'merek' => ['badge', 'merek', 'shop.merek.view', 'katalog', 30],
            'atribut' => ['sliders-horizontal', 'atribut', 'shop.atribut.view', 'katalog', 40],
            'stok' => ['warehouse', 'stok', 'shop.stok.view', 'katalog', 50],
            'mutasi' => ['history', 'stok.riwayat', 'shop.stok.view', 'katalog', 60],
            'laporan' => ['chart-column', 'laporan', 'shop.laporan.view', 'toko-laporan', 10],
        ];
        foreach ($items as $key => [$icon, $route, $permission, $group, $order]) {
            $menu->item('shop-'.$key)->label("shop::shop.menu.{$key}")->icon($icon)
                ->route("dk.shop.admin.{$route}")->can($permission)->group($group)->order($order);
        }
    }

    public function widgets(WidgetRegistry $widgets): void
    {
        $widgets->widget('shop.pesanan')->view('shop::widgets.pesanan')->width(2)->order(4)->can('shop.pesanan.view');
        $widgets->widget('shop.grafik')->view('shop::widgets.grafik')->width(2)->order(5)->can('shop.laporan.view');
        $widgets->widget('shop.stok')->view('shop::widgets.stok')->width(2)->order(6)->can('shop.stok.view');
    }

    public function notifications(NotificationRegistry $notifications): void
    {
        $notifications->type('shop.pesanan.baru', 'shop::shop.pesanan.notify.type_baru')->group('toko');
        $notifications->type('shop.pesanan.bukti', 'shop::shop.pesanan.notify.type_bukti')->group('toko');
        $notifications->type('shop.stok.menipis', 'shop::shop.stok.notify.type')->group('toko');
        $notifications->type('shop.pesanan.online', 'shop::shop.pesanan.notify.type_online')->group('toko');
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "shop::shop.settings.{$k}";

        $settings->category('toko', $l('label'))->icon('store')->order(15)->permission('shop.settings.update')
            ->card('kontak', $l('kontak.label'), function (Card $c) use ($l) {
                $c->description($l('kontak.description'));
                $c->text('whatsapp')->label($l('kontak.whatsapp'))->help($l('kontak.whatsapp_help'))->rules(['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/']);
                $c->textarea('jam')->label($l('kontak.jam'))->help($l('kontak.jam_help'))->translatable()->rules('nullable');
                $c->keywords(['toko', 'store', 'kontak', 'contact', 'whatsapp', 'jam buka']);
            })
            ->card('pesanan', $l('pesanan.label'), function (Card $c) use ($l) {
                $c->description($l('pesanan.description'));
                $c->number('batas_bayar_jam')->label($l('pesanan.batas_bayar_jam'))->help($l('pesanan.batas_bayar_jam_help'))
                    ->default(24)->rules('required|integer|min:1|max:720');
                $c->toggle('checkout_tamu')->label($l('pesanan.checkout_tamu'))->help($l('pesanan.checkout_tamu_help'))->default(true);
                $c->toggle('registrasi')->label($l('pesanan.registrasi'))->help($l('pesanan.registrasi_help'))->default(true);
                $c->text('format_nomor')->label($l('pesanan.format_nomor'))->help($l('pesanan.format_nomor_help'))
                    ->default('INV/{Ymd}/{urut}')->rules(['required', 'string', 'max:40', 'regex:/\{urut\}/']);
                $c->keywords(['pesanan', 'order', 'checkout', 'tamu', 'guest', 'invoice']);
            })
            ->card('pembayaran', $l('pembayaran.label'), function (Card $c) use ($l) {
                $c->description($l('pembayaran.description'));
                $c->textarea('rekening')->label($l('pembayaran.rekening'))->help($l('pembayaran.rekening_help'))->rules('nullable|string|max:2000');
                $c->toggle('cod')->label($l('pembayaran.cod'))->help($l('pembayaran.cod_help'))->default(false);
                $c->toggle('online')->label($l('pembayaran.online'))->help($l('pembayaran.online_help'))->default(true);
                $c->keywords(['pembayaran', 'payment', 'rekening', 'bank', 'transfer', 'cod', 'online', 'midtrans']);
            })
            ->card('pajak', $l('pajak.label'), function (Card $c) use ($l) {
                $c->description($l('pajak.description'));
                $c->toggle('aktif')->label($l('pajak.aktif'))->default(false);
                $c->text('nama')->label($l('pajak.nama'))->default('PPN')->rules(['required', 'string', 'max:20']);
                $c->number('tarif')->label($l('pajak.tarif'))->help($l('pajak.tarif_help'))->default(11)->rules('required|numeric|min:0|max:100');
                $c->toggle('termasuk')->label($l('pajak.termasuk'))->help($l('pajak.termasuk_help'))->default(true);
                $c->toggle('ongkir')->label($l('pajak.ongkir'))->help($l('pajak.ongkir_help'))->default(false);
                $c->keywords(['pajak', 'tax', 'ppn', 'vat']);
            })
            ->card('kasir', $l('kasir.label'), function (Card $c) use ($l) {
                $c->description($l('kasir.description'));
                $c->text('format_nomor')->label($l('kasir.format_nomor'))->help($l('pesanan.format_nomor_help'))
                    ->default('POS/{Ymd}/{urut}')->rules(['required', 'string', 'max:40', 'regex:/\{urut\}/']);
                $c->number('batas_diskon')->label($l('kasir.batas_diskon'))->help($l('kasir.batas_diskon_help'))->default(10)->rules('required|numeric|min:0|max:100');
                $c->select('struk_lebar')->label($l('kasir.struk_lebar'))->options(['58' => '58 mm', '80' => '80 mm'])->default('58')->rules('required|in:58,80');
                $c->toggle('struk_logo')->label($l('kasir.struk_logo'))->help($l('kasir.struk_logo_help'))->default(true);
                $c->textarea('struk_header')->label($l('kasir.struk_header'))->rules('nullable|string|max:300');
                $c->textarea('struk_footer')->label($l('kasir.struk_footer'))->help($l('kasir.struk_footer_help'))->rules('nullable|string|max:300');
                $c->keywords(['kasir', 'pos', 'struk', 'receipt', 'thermal', 'diskon']);
            })
            ->card('pengiriman', $l('pengiriman.label'), function (Card $c) use ($l) {
                $c->description($l('pengiriman.description'));
                $c->toggle('kirim')->label($l('pengiriman.kirim'))->default(true);
                $c->number('tarif_flat')->label($l('pengiriman.tarif_flat'))->help($l('pengiriman.tarif_flat_help'))->default(15000)->rules('required|integer|min:0|max:100000000');
                $c->number('gratis_di_atas')->label($l('pengiriman.gratis_di_atas'))->help($l('pengiriman.gratis_di_atas_help'))->default(0)->rules('required|integer|min:0|max:1000000000');
                $c->toggle('ambil_di_toko')->label($l('pengiriman.ambil_di_toko'))->help($l('pengiriman.ambil_di_toko_help'))->default(false);
                $c->keywords(['pengiriman', 'shipping', 'ongkir', 'kurir', 'ambil di toko', 'pickup']);
            })
            ->card('stok', $l('stok.label'), function (Card $c) use ($l) {
                $c->description($l('stok.description'));
                $c->number('menipis')->label($l('stok.menipis'))->help($l('stok.menipis_help'))->default(5)->rules('required|integer|min:0|max:100000');
                $c->keywords(['stok', 'stock', 'menipis', 'low stock', 'gudang']);
            });
    }
}

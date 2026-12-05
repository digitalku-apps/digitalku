<?php

declare(strict_types=1);

namespace App\Shop\Install;

use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Models\Attribute;
use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Keranjang\Baris;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Promo\Kupon;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Support\Kabar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo store (spec 30 §15): 5 categories (2 sub-categories), 3 brands, 20 products
 * (6 with size/colour variants, a few on sale, one sold out, one low on stock) with
 * generated pictures, coupon DEMO10, 3 customers and 8 orders over the last two weeks.
 * Deterministic (fixed random seed) and silent (no notifications). Records are created in
 * dependency order so "remove demo data" (newest first) works; product pictures are deleted
 * with their products.
 */
class DemoSeeder extends Seeder
{
    public const string KUPON = 'DEMO10';

    /** Category key => [name id, name en, colour of the generated pictures, parent key]. */
    private const KATEGORI = [
        'pakaian' => ['Pakaian', 'Clothing', [99, 102, 241], null],
        'kaos' => ['Kaos', 'T-shirts', [79, 70, 229], 'pakaian'],
        'kemeja' => ['Kemeja', 'Shirts', [124, 58, 237], 'pakaian'],
        'aksesoris' => ['Aksesoris', 'Accessories', [217, 119, 6], null],
        'rumah' => ['Rumah & Dapur', 'Home & Kitchen', [5, 150, 105], null],
        'elektronik' => ['Elektronik', 'Electronics', [2, 132, 199], null],
    ];

    private const MEREK = ['nusa' => 'Nusa Wear', 'rumahku' => 'Rumahku', 'volta' => 'Volta'];

    /**
     * [name id, name en, summary id, summary en, category, brand, price, strike price|null, stock, weight g, featured, variants]
     * variants: null (simple) or attribute key => values.
     */
    private const PRODUK = [
        ['Kaos Polos Premium', 'Premium Plain T-shirt', 'Katun combed 30s, adem dan tidak mudah melar.', 'Combed cotton 30s, cool and keeps its shape.', 'kaos', 'nusa', 89000, 119000, 12, 200, true, ['warna' => ['Hitam', 'Putih', 'Navy'], 'ukuran' => ['S', 'M', 'L', 'XL']]],
        ['Kaos Grafis Nusantara', 'Nusantara Graphic Tee', 'Sablon motif batik modern, tinta ramah lingkungan.', 'Modern batik print, eco-friendly ink.', 'kaos', 'nusa', 99000, null, 10, 220, false, ['ukuran' => ['S', 'M', 'L', 'XL']]],
        ['Kaos Polo Pique', 'Pique Polo Shirt', 'Kerah rapi untuk kerja maupun santai.', 'A neat collar for work or weekends.', 'kaos', 'nusa', 149000, null, 8, 250, false, ['warna' => ['Hitam', 'Navy'], 'ukuran' => ['M', 'L', 'XL']]],
        ['Kemeja Flanel Kotak', 'Checked Flannel Shirt', 'Flanel lembut dengan motif kotak klasik.', 'Soft flannel in a classic check.', 'kemeja', 'nusa', 189000, 229000, 6, 350, true, ['ukuran' => ['M', 'L', 'XL']]],
        ['Kemeja Linen Lengan Panjang', 'Long-sleeve Linen Shirt', 'Linen ringan yang bernapas di cuaca panas.', 'Light linen that breathes in hot weather.', 'kemeja', 'nusa', 210000, null, 5, 300, false, ['ukuran' => ['M', 'L']]],
        ['Hoodie Basic', 'Basic Hoodie', 'Fleece tebal dengan saku kanguru.', 'Thick fleece with a kangaroo pocket.', 'pakaian', 'nusa', 249000, null, 7, 600, true, ['warna' => ['Hitam', 'Abu-abu'], 'ukuran' => ['M', 'L', 'XL']]],
        ['Topi Baseball', 'Baseball Cap', 'Topi katun dengan pengatur ukuran logam.', 'Cotton cap with a metal strap.', 'aksesoris', 'nusa', 45000, null, 30, 100, false, null],
        ['Tas Kanvas Serbaguna', 'Everyday Canvas Tote', 'Muat laptop 14 inci, kanvas tebal 12 oz.', 'Fits a 14-inch laptop, heavy 12 oz canvas.', 'aksesoris', 'nusa', 79000, 99000, 25, 300, true, null],
        ['Dompet Kulit Lipat', 'Leather Bifold Wallet', 'Kulit sapi asli, 6 slot kartu.', 'Genuine leather, 6 card slots.', 'aksesoris', null, 159000, null, 15, 120, false, null],
        ['Kaus Kaki Katun (3 Pasang)', 'Cotton Socks (3 Pairs)', 'Nyaman dipakai seharian.', 'Comfortable all day long.', 'aksesoris', 'nusa', 35000, null, 40, 150, false, null],
        ['Jam Tangan Minimalis', 'Minimalist Watch', 'Tali kulit, tahan percikan air.', 'Leather strap, splash resistant.', 'aksesoris', null, 329000, null, 9, 150, false, null],
        ['Mug Keramik 350 ml', 'Ceramic Mug 350 ml', 'Aman untuk microwave dan mesin cuci piring.', 'Microwave and dishwasher safe.', 'rumah', 'rumahku', 55000, null, 35, 400, false, null],
        ['Tumbler Baja 500 ml', 'Steel Tumbler 500 ml', 'Menjaga minuman tetap dingin 12 jam.', 'Keeps drinks cold for 12 hours.', 'rumah', 'rumahku', 119000, 139000, 20, 350, true, null],
        ['Lilin Aromaterapi Lavender', 'Lavender Aromatherapy Candle', 'Lilin kedelai, menyala hingga 30 jam.', 'Soy wax, burns up to 30 hours.', 'rumah', 'rumahku', 65000, null, 18, 300, false, null],
        ['Talenan Kayu Jati', 'Teak Cutting Board', 'Kayu jati utuh, tahan lama.', 'Solid teak, built to last.', 'rumah', 'rumahku', 89000, null, 12, 900, false, null],
        ['Set Piring Stoneware (6)', 'Stoneware Plate Set (6)', 'Glasir matte warna tanah.', 'Earthy matte glaze.', 'rumah', 'rumahku', 199000, null, 0, 2500, false, null],
        ['Earbuds Nirkabel', 'Wireless Earbuds', 'Bluetooth 5.3, baterai total 24 jam.', 'Bluetooth 5.3, 24 hours total battery.', 'elektronik', 'volta', 279000, 349000, 14, 150, true, null],
        ['Power Bank 10.000 mAh', 'Power Bank 10,000 mAh', 'Pengisian cepat 20 W, dua port.', '20 W fast charging, two ports.', 'elektronik', 'volta', 189000, null, 16, 250, false, null],
        ['Kabel USB-C 1 m', 'USB-C Cable 1 m', 'Anyaman nilon, mendukung 60 W.', 'Braided nylon, supports 60 W.', 'elektronik', 'volta', 39000, null, 3, 60, false, null],
        ['Lampu Meja LED', 'LED Desk Lamp', 'Tiga tingkat terang, lengan bisa ditekuk.', 'Three brightness levels, flexible arm.', 'elektronik', 'volta', 149000, null, 11, 800, false, null],
    ];

    private const ATRIBUT = ['warna' => ['Warna', 'Colour'], 'ukuran' => ['Ukuran', 'Size']];

    private const PELANGGAN = [['Rina Kartika', 'rina'], ['Budi Santoso', 'budi'], ['Sari Wulandari', 'sari']];

    public function run(): void
    {
        mt_srand(305);
        Kabar::senyap(function () {
            $kategori = DB::transaction(fn () => $this->kategori());
            $merek = DB::transaction(fn () => $this->merek());
            $atribut = DB::transaction(fn () => $this->atribut());
            $produk = [];
            foreach (self::PRODUK as $i => $p) {
                $produk[] = $this->produk($p, $i, $kategori, $merek, $atribut);
            }
            $this->kupon();
            $pelanggan = DB::transaction(fn () => $this->pelanggan());
            $this->pesanan($produk, $pelanggan);
        });
    }

    /** @return array<string, Category> */
    private function kategori(): array
    {
        $kategori = [];
        foreach (self::KATEGORI as $key => [$id, $en, , $induk]) {
            $kategori[$key] = Category::query()->create([
                'nama' => ['id' => $id, 'en' => $en],
                'slug' => Str::slug($key === 'rumah' ? 'rumah-dapur' : $key),
                'parent_id' => $induk !== null ? $kategori[$induk]->id : null,
            ]);
        }

        return $kategori;
    }

    /** @return array<string, Brand> */
    private function merek(): array
    {
        return collect(self::MEREK)->map(fn (string $nama, string $slug) => Brand::query()->create(['nama' => $nama, 'slug' => $slug]))->all();
    }

    /** @return array<string, Attribute> */
    private function atribut(): array
    {
        $atribut = [];
        foreach (self::ATRIBUT as $kode => [$id, $en]) {
            $atribut[$kode] = Attribute::query()->create(['nama' => ['id' => $id, 'en' => $en], 'kode' => $kode]);
        }
        foreach ($atribut as $kode => $a) {
            $semua = array_values(array_unique(array_merge(...array_map(fn (array $v) => $v[$kode] ?? [], array_filter(array_column(self::PRODUK, 11))))));
            foreach ($semua as $i => $v) {
                $a->values()->create(['nilai' => $v, 'urutan' => $i]);
            }
        }

        return $atribut;
    }

    /**
     * @param  array<int, mixed>  $p
     * @param  array<string, Category>  $kategori
     * @param  array<string, Brand>  $merek
     * @param  array<string, Attribute>  $atribut
     */
    private function produk(array $p, int $i, array $kategori, array $merek, array $atribut): Product
    {
        [$id, $en, $ringkasId, $ringkasEn, $kat, $brand, $harga, $coret, $stok, $berat, $unggulan, $varian] = $p;
        $katalog = app(Katalog::class);
        $slug = Str::slug($id);
        $gambar = $this->gambar($slug, self::KATEGORI[$kat][2], $i);

        $product = $katalog->buat([
            'tipe' => $varian === null ? Product::SEDERHANA : Product::BERVARIASI,
            'nama' => ['id' => $id, 'en' => $en],
            'ringkasan' => ['id' => $ringkasId, 'en' => $ringkasEn],
            'deskripsi' => ['id' => '<p>'.e($ringkasId).'</p><ul><li>Garansi 7 hari tukar barang</li><li>Dikirim 1×24 jam pada hari kerja</li></ul>', 'en' => '<p>'.e($ringkasEn).'</p><ul><li>7-day exchange guarantee</li><li>Ships within 24 hours on working days</li></ul>'],
            'brand_id' => $brand !== null ? $merek[$brand]->id : null,
            'status' => 'terbit',
            'unggulan' => $unggulan,
            'gambar' => $gambar,
            'categories' => [$kategori[$kat]->id],
            'sku' => 'DEMO-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
            'harga' => $harga,
            'berat' => $berat,
            'stok_awal' => $stok,
        ]);

        if ($varian === null) {
            $product->variants()->first()?->update(['harga_coret' => $coret, 'harga_modal' => (int) round($harga * 0.6)]);

            return $product;
        }

        $pilihan = [];
        foreach ($varian as $kode => $nilai) {
            $pilihan[$atribut[$kode]->id] = $atribut[$kode]->values()->whereIn('nilai', $nilai)->pluck('id')->all();
        }
        $katalog->aturVarian($product, $pilihan);
        foreach ($product->variants()->with('values')->get() as $v) {
            /** @var Variant $v */
            $xl = $v->values->contains('nilai', 'XL');
            $v->update(['harga' => $harga + ($xl ? 10000 : 0), 'harga_coret' => $coret !== null ? $coret + ($xl ? 10000 : 0) : null, 'harga_modal' => (int) round($harga * 0.6), 'berat' => $berat]);
            $jumlah = max(0, $stok + mt_rand(-3, 6));
            if ($jumlah > 0) {
                app(Stok::class)->ubah($v, $jumlah, StockMovement::AWAL);
            }
        }

        return $product;
    }

    /**
     * Simple generated product picture (PNG): category colour, soft shapes, no text.
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function gambar(string $slug, array $rgb, int $i): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }
        $size = 720;
        $img = imagecreatetruecolor($size, $size);
        $mix = fn (float $t) => imagecolorallocate($img, (int) ($rgb[0] + (255 - $rgb[0]) * $t), (int) ($rgb[1] + (255 - $rgb[1]) * $t), (int) ($rgb[2] + (255 - $rgb[2]) * $t));
        imagefill($img, 0, 0, $mix(.86));
        imagefilledellipse($img, (int) ($size * (.3 + ($i % 3) * .2)), (int) ($size * .32), (int) ($size * .7), (int) ($size * .7), $mix(.7));
        imagefilledellipse($img, (int) ($size * .5), (int) ($size * .9), (int) ($size * .9), (int) ($size * .18), $mix(.78));
        $w = (int) ($size * (.34 + ($i % 4) * .04));
        $h = (int) ($size * (.42 - ($i % 3) * .05));
        $x = (int) (($size - $w) / 2);
        $y = (int) ($size * .86) - $h;
        imagefilledrectangle($img, $x, $y, $x + $w, $y + $h, $mix(0));
        imagefilledrectangle($img, $x, $y, $x + $w, $y + (int) ($h * .22), $mix(.25));
        imagefilledellipse($img, $x + (int) ($w / 2), $y + (int) ($h * .6), (int) ($w * .34), (int) ($w * .34), $mix(.55));
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();

        $path = 'toko/produk/demo-'.$slug.'.png';
        Storage::disk(Product::DISK)->put($path, $png);

        return $path;
    }

    private function kupon(): void
    {
        Coupon::query()->create([
            'kode' => self::KUPON,
            'deskripsi' => 'Diskon 10% belanja min. Rp150.000 (demo)',
            'jenis' => Coupon::PERSEN,
            'nilai' => 10,
            'maks_potongan' => 50000,
            'min_belanja' => 150000,
            'aktif' => true,
        ]);
    }

    /** @return list<Customer> */
    private function pelanggan(): array
    {
        return array_map(fn (array $c) => Customer::query()->create([
            'nama' => $c[0],
            'email' => $c[1].'@demo.test',
            'telepon' => '0812'.mt_rand(10000000, 99999999),
            'password' => Str::password(16),
        ]), self::PELANGGAN);
    }

    /**
     * Orders through the normal checkout code (prices, stock, coupon), then moved along the
     * status flow and dated back over the last 14 days. Skipped when no payment method is set.
     *
     * @param  list<Product>  $produk
     * @param  list<Customer>  $pelanggan
     */
    private function pesanan(array $produk, array $pelanggan): void
    {
        $metode = Pesanan::metodeBayar()[0] ?? null;
        if ($metode === null || $metode === Order::ONLINE) {
            return;
        }
        $pesanan = new Pesanan(app(Stok::class), new OngkirSederhana, app(Kupon::class));
        $alur = [
            [Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM, Order::SELESAI],
            [Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM, Order::SELESAI],
            [Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM, Order::SELESAI],
            [Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM],
            [Order::DIBAYAR, Order::DIPROSES],
            [Order::DIBAYAR],
            [Order::DIBATALKAN],
            [],
        ];
        $tersedia = array_values(array_filter($produk, fn (Product $p) => $p->variants()->where('aktif', true)->get()->contains(fn (Variant $v) => $v->available())));

        foreach ($alur as $n => $status) {
            $c = $pelanggan[$n % count($pelanggan)];
            $baris = collect();
            foreach ((array) array_rand($tersedia, 1 + $n % 3) as $k) {
                $v = $tersedia[$k]->variants()->where('aktif', true)->get()->first(fn (Variant $v) => $v->available() && ($v->stok ?? 99) >= 2);
                if ($v instanceof Variant) {
                    $baris->push(new Baris($v, 1 + mt_rand(0, 1)));
                }
            }
            if ($baris->isEmpty()) {
                continue;
            }
            $order = $pesanan->buat($baris, [
                'nama' => $c->nama, 'email' => $c->email, 'telepon' => $c->telepon,
                'alamat' => ['penerima' => $c->nama, 'telepon' => $c->telepon, 'alamat' => 'Jl. Contoh No. '.($n + 1), 'provinsi' => 'Jawa Barat', 'kota' => 'Bandung', 'kecamatan' => 'Coblong', 'kode_pos' => '40132'],
                'pengiriman' => 'flat',
                'metode_bayar' => $metode,
                'kupon' => $n === 0 ? self::KUPON : null,
            ], $c);
            foreach ($status as $ke) {
                $pesanan->ubahStatus($order, $ke, null, 'sistem');
            }
            $this->mundurkan($order, 13 - $n * 2);
        }
    }

    /** Move an order and its history back by $hari days (for the dashboard chart and reports). */
    private function mundurkan(Order $order, int $hari): void
    {
        if ($hari <= 0) {
            return;
        }
        $kolom = ['created_at', 'updated_at', 'dibayar_at', 'dikirim_at', 'selesai_at', 'dibatalkan_at', 'batas_bayar_at'];
        $ubah = [];
        foreach ($kolom as $k) {
            if ($order->getAttribute($k) !== null) {
                $ubah[$k] = $order->getAttribute($k)->copy()->subDays($hari);
            }
        }
        $order->forceFill($ubah)->saveQuietly();
        foreach ($order->histories()->get() as $h) {
            $h->forceFill(['created_at' => $h->getAttribute('created_at')->copy()->subDays($hari)])->saveQuietly();
        }
    }
}

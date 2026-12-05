# 30 — E-commerce (toko online + kasir)

Status: draf · 2026-12-05 (keputusan default §16 — belum dikonfirmasi pemilik)

App: `apps/app-ecommerce`. Toko online mirip WooCommerce **plus** kasir (POS) dengan stok yang sama.
Bukan integrasi WooCommerce. Gratis, single-tenant, rilis zip siap pasang (sama seperti Siakad).
Memakai semua fitur core + modul Fase 2, `module-payment` (Midtrans, sudah ada) dan
`module-shipping` (baru, §9).

---

## 1. Lingkup MVP (1.0)

| Area | Isi |
|---|---|
| Katalog | kategori (bertingkat), merek, produk sederhana & bervariasi (atribut → varian), SKU, barcode, berat & dimensi, galeri (module-media), harga coret, produk digital (unduhan) |
| Stok | stok per varian, kelola/tidak kelola stok, batas stok menipis, riwayat mutasi (masuk, keluar, penyesuaian, penjualan, retur), stok opname |
| Toko online | beranda, katalog + filter (kategori, harga, merek, atribut), pencarian, detail produk, keranjang, checkout (tamu atau akun), cek status pesanan |
| Pelanggan | daftar mandiri (email + verifikasi), login, alamat tersimpan, riwayat pesanan, wishlist, unduhan produk digital |
| Pesanan | status (§7), pembayaran online (Midtrans) atau transfer manual + konfirmasi bukti, invoice PDF, catatan, pembatalan & pengembalian stok, refund manual |
| Pengiriman | `module-shipping`: tarif manual (flat, per zona, per berat, ambil di toko) + driver API (Biteship) opsional; nomor resi & lacak |
| Promo | kupon (persen/nominal, gratis ongkir, minimal belanja, batas pakai total & per pelanggan, periode, produk/kategori tertentu) |
| Pajak | PPN opsional (harga termasuk/belum termasuk pajak), satu tarif global di MVP |
| Kasir (POS) | layar penuh, scan barcode, cari produk, keranjang, diskon per baris/total, pelanggan opsional, bayar tunai/QRIS/transfer/kartu (dicatat), kembalian, struk thermal 58/80 mm, shift buka/tutup + setor kas, retur |
| Laporan | penjualan per hari/produk/kategori/kanal (online vs kasir), stok, kupon, kas per shift; ekspor (module-import-export) |
| Frontend | 3 theme bawaan (`classic`, `modern`, `minimal`) di `themes/theme-ecommerce/`; kontrak data di README theme |
| Installer | identitas toko, mata uang (IDR), alamat asal pengiriman, data demo (produk contoh) |

Di luar MVP: multi gudang/cabang, marketplace multi-penjual, langganan/produk berulang,
poin/loyalti, ulasan produk berfoto, tarif pajak per wilayah, multi mata uang, sinkron marketplace.

## 2. Struktur kode

Sama dengan Siakad: kode domain di dalam app (`app/Shop/...`, namespace `App\Shop\...`), per area
`Katalog`, `Stok`, `Pelanggan`, `Keranjang`, `Pesanan`, `Promo`, `Kasir`, `Laporan`, `Support`.

- Tabel: prefix `shop_` (mis. `shop_products`, `shop_orders`).
- Permission: `shop.{resource}.{action}`, mis. `shop.products.update`, `shop.pos.sell`.
- Route admin `/admin/shop/*` (nama `dk.shop.admin.*`); frontend lewat theme (§12).
- Bahasa: `app/Shop/lang/{id,en,ar}/shop.php`, kunci sama persis di ketiga bahasa.
- `module-shipping` paket terpisah (dipakai app lain kelak); bergantung hanya pada core + kontrak.

## 3. Peran

| Role | Ringkas |
|---|---|
| `super-admin`, `admin` | dari core |
| `manajer-toko` | katalog, stok, pesanan, promo, laporan, pengaturan toko |
| `staf-gudang` | stok, opname, proses & kirim pesanan (resi) |
| `kasir` | POS: jual, retur (dibatasi), buka/tutup shift sendiri |
| `cs` | lihat pesanan & pelanggan, ubah status terbatas, catatan |

Pelanggan **bukan** user admin (§6).

## 4. Katalog

- **Kategori**: nama (translatable), slug, induk, gambar, urutan, aktif.
- **Merek**: nama, slug, logo.
- **Atribut** global (Warna, Ukuran) dengan nilai; produk bervariasi memilih atribut → kombinasi varian.
- **Produk**: tipe `sederhana` | `bervariasi` | `digital`; nama, slug, deskripsi (Tiptap, translatable),
  ringkasan, kategori (banyak), merek, status (`draf`, `terbit`, `arsip`), unggulan, SEO (module-seo).
- **Varian** (produk sederhana = 1 varian bawaan): SKU unik, barcode unik, harga, harga coret,
  harga modal (untuk laba), berat (gram), dimensi, stok, kelola stok ya/tidak, izinkan pesan saat habis.
- **Produk digital**: file privat (disk non-publik) atau URL; batas unduh & masa berlaku tautan;
  tautan bertanda tangan per item pesanan.
- Impor/ekspor produk & stok (Excel/CSV) lewat module-import-export.

## 5. Stok

- Mutasi tercatat di `shop_stock_movements` (varian, jumlah ±, jenis, referensi pesanan/opname/retur, user).
  Stok varian = hasil mutasi; tidak pernah diubah langsung tanpa mutasi.
- Stok **dipesan** saat pesanan dibuat (status `menunggu-bayar`), dilepas otomatis bila pesanan kedaluwarsa
  (batas bayar default 24 jam, setting) atau dibatalkan.
- Kasir mengurangi stok saat transaksi selesai.
- Stok menipis → notifikasi ke manajer & widget dasbor.
- Stok opname: hitung fisik per varian → selisih jadi mutasi `penyesuaian`.
- Penguncian baris (`lockForUpdate`) saat checkout agar stok tidak minus pada pembelian bersamaan.

## 6. Pelanggan

- Tabel `shop_customers` + guard `customer` terpisah (session), login di `/akun/masuk`.
- Daftar mandiri dengan email + verifikasi email; lupa password; bisa dimatikan di setting (tamu saja).
- Checkout tamu diizinkan (setting); pesanan tamu bisa ditautkan ke akun saat daftar dengan email yang sama.
- Alamat tersimpan (banyak, satu utama), riwayat pesanan, wishlist, unduhan.
- Admin: daftar pelanggan, detail (pesanan, total belanja), nonaktifkan akun, ekspor.
- Data pribadi: pelanggan bisa hapus akun (pesanan tetap ada dengan data anonim).

## 7. Keranjang, checkout & pesanan

- Keranjang di session (tamu) / DB (pelanggan login), digabung saat login.
- Checkout: alamat → metode kirim (§9) → kupon → metode bayar → ringkasan → buat pesanan.
- Harga, ongkir, diskon & pajak dihitung ulang di server saat pesanan dibuat; pesanan menyimpan salinan
  (nama produk, SKU, harga) agar tidak berubah bila produk diedit.
- Nomor pesanan: `INV/{YYYYMMDD}/{urut}` (format di setting).
- **Status**: `menunggu-bayar` → `dibayar` → `diproses` → `dikirim` → `selesai`;
  cabang: `dibatalkan`, `kedaluwarsa`, `dikembalikan`. Produk digital/ambil di toko melewati `dikirim`.
  Setiap perubahan dicatat (riwayat + audit) dan memicu email ke pelanggan.
- Pembatalan oleh pelanggan hanya saat `menunggu-bayar`; admin kapan pun sebelum `selesai` (stok kembali).
- Invoice/nota PDF (dompdf yang sudah dipakai core/Siakad).
- Cek status pesanan untuk tamu: nomor pesanan + email.

## 8. Pembayaran

- **Online**: `module-payment` (Midtrans Snap). App mendaftarkan resolver `shop.order`:
  akses = pemilik pesanan (pelanggan login) atau token rahasia pesanan (tamu); jumlah = total belum dibayar;
  `paid()` → status `dibayar`; `failed()`/kedaluwarsa → lepas stok.
- **Transfer manual**: daftar rekening di setting; pelanggan unggah bukti; admin verifikasi → `dibayar`.
- **COD**: opsional (setting), dibayar saat `selesai`.
- Kasir mencatat pembayaran di transaksi POS (tidak lewat gateway); QRIS dinamis via Midtrans opsional.

## 9. `module-shipping` (paket baru)

Kontrak umum agar app lain bisa memakai:

- `ShippingDriver` (interface): `rates(Origin, Destination, Parcel): list<Rate>`, opsional
  `CreatesShipments` (buat pengiriman → resi) dan `TracksShipments` (lacak resi).
- Driver bawaan:
  - **Manual** (selalu ada): flat, per zona (provinsi/kota), per berat (kelipatan kg), gratis di atas nominal,
    **ambil di toko**.
  - **Biteship** (opsional, aktif bila API key diisi; mode sandbox): ongkir banyak kurir, buat order + resi, lacak.
- Data wilayah Indonesia (provinsi/kota/kecamatan/kode pos) untuk alamat & zona: dari driver API bila aktif,
  dan tabel wilayah bawaan (dataset terbuka, dikemas di modul) untuk tarif manual.
- Settings: alamat asal, kurir yang ditampilkan, API key (terenkripsi, tidak pernah ke log), markup ongkir.
- Pesanan menyimpan kurir, layanan, ongkir, resi; halaman lacak untuk pelanggan.

## 10. Promo

- Kupon: kode, jenis (persen / nominal / gratis ongkir), nilai, maksimal potongan, minimal belanja,
  produk/kategori yang berlaku atau dikecualikan, batas pakai total & per pelanggan, periode, aktif.
- Satu kupon per pesanan di MVP. Validasi ulang saat pesanan dibuat.
- Harga coret per varian (dengan periode opsional).

## 11. Kasir (POS)

- Halaman layar penuh di admin (`/admin/shop/kasir`), dioptimalkan untuk keyboard + scanner barcode
  (scanner = input keyboard), layar sentuh, dan tablet.
- Wajib buka shift (modal awal kas) sebelum jual; tutup shift: hitung kas fisik → selisih tercatat.
- Transaksi: tambah item (scan/cari), ubah qty, diskon baris/total (batas % per role), pelanggan opsional,
  pembayaran campuran (tunai + non-tunai), kembalian.
- Struk: cetak lewat dialog print browser (CSS 58/80 mm), logo & footer struk dari setting; cetak ulang.
- Retur kasir: pilih transaksi → item → stok kembali + kas keluar (butuh izin `shop.pos.refund`).
- Transaksi kasir tercatat sebagai pesanan kanal `kasir` (status langsung `selesai`) agar laporan menyatu.
- Offline penuh **tidak** di MVP (butuh koneksi ke server).

## 12. Frontend & theme

- Paket `themes/theme-ecommerce/` berisi `classic`, `modern`, `minimal` (presentation-only, spec 05).
- Halaman: beranda (banner, kategori, produk unggulan/terbaru), katalog, kategori, pencarian, detail produk,
  keranjang, checkout, status pesanan, akun (masuk, daftar, alamat, pesanan, wishlist, unduhan),
  halaman statis, kontak.
- Theme menerima data siap pakai (view model) — tidak query sendiri; kontrak di README theme.
- SEO: meta/OG produk & kategori, sitemap, data terstruktur `Product` (JSON-LD).
- Footer atribusi dari core (tidak dihapus/dikaburkan).

## 13. Notifikasi

- Pelanggan: pesanan dibuat, menunggu bayar (pengingat), dibayar, dikirim (resi), selesai, dibatalkan.
- Admin/manajer: pesanan baru, bukti transfer masuk, stok menipis.
- Email (SMTP core); kanal lain menyusul.

## 14. Settings → Toko

Identitas toko (nama, alamat, telepon, email), mata uang & format, pajak, batas bayar, checkout tamu,
registrasi pelanggan, rekening transfer, COD, format nomor pesanan, struk kasir (logo, footer, lebar),
batas diskon kasir, stok menipis default.

## 15. Installer & data demo

Langkah installer: identitas toko, alamat asal pengiriman, data demo (± 20 produk contoh dengan varian,
kategori, kupon, pelanggan & pesanan contoh) yang bisa dihapus (spec 07).

## 16. Keputusan default (perlu konfirmasi)

1. Pelanggan: tabel & guard terpisah (`shop_customers`, guard `customer`), daftar mandiri + checkout tamu.
2. Ongkir: tarif manual selalu ada + driver API **Biteship** opsional; driver lain bisa ditambah.
3. MVP termasuk **kasir**, **kupon**, **produk digital**. Multi gudang/cabang di luar MVP.
4. Mata uang IDR saja di MVP; pajak satu tarif global.
5. Kode domain di app (`App\Shop`, tabel `shop_`), bukan modul; `module-shipping` modul terpisah.

## 17. Urutan pengerjaan

1. Skeleton `apps/app-ecommerce` (salin pola app-siakad-kampus: core, modul, CI matrix, split) + role & settings.
2. Katalog (kategori, merek, atribut, produk & varian, media) + stok & mutasi.
3. Pelanggan (guard, daftar, verifikasi, alamat).
4. Keranjang & checkout + pesanan + transfer manual.
5. `module-shipping` (manual + wilayah) → integrasi checkout; driver Biteship.
6. Pembayaran online (resolver `shop.order`).
7. Kupon & pajak.
8. Kasir (shift, transaksi, struk, retur).
9. Laporan & dasbor.
10. Theme `classic`/`modern`/`minimal` + installer & data demo.
11. Rilis `app-ecommerce-v1.0.0`.

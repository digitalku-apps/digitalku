# Theme E-commerce

Frontend theme for [Digitalku E-commerce](https://github.com/digitalku-apps/app-ecommerce).
One folder = one theme. The theme contract: `docs/spec/05-branding-theme.md` in the monorepo.

| Theme | Description |
|---|---|
| `classic` | A department store: a dark top bar, a large search box, a brand-coloured category bar, bordered cards |
| `modern` | A sticky transparent header, a brand-gradient hero, rounded controls, cards with soft shadows |
| `minimal` | Black-and-white and airy: the store name centred, hairlines, large typography, photos without frames |
| `atelier` | Fashion: a centred wordmark, an oversized serif headline beside one portrait product, categories as a typographic index, tall 3:4 photos; porcelain, aubergine and oxblood |
| `voltage` | Tech and gadgets: a dark command-bar header, a hero spotlighting one product on grid paper, categories as a filter bar, spec-sheet cards; graphite, signal blue and amber |
| `pasar` | Food and everyday goods: a green sticker-style hero, round photo category chips, the price on a yellow tag stuck to the photo; leaf green, chilli and turmeric |
| `bloom` | Beauty and skincare: soft pastel surfaces, the featured product in an arch frame, tinted category pills, arch-topped cards with centred text; plum, mulberry and sage |
| `nest` | Home and furniture: a showroom hero with a gallery-style product tag, room-tile categories, landscape cards with a short description; concrete, walnut and brass |

The category themes (`atelier`, `voltage`, `pasar`, `bloom`, `nest`) ship their own palette and offer the `brand_colors` option to use the store brand colours instead.

Short rules: no PHP (only Blade, CSS, JS, images), no `@php`. Plain CSS with no build step, logical properties only (RTL).
Allowed helpers: `setting()`, `theme_option()`, `asset_theme()`, `theme_layout()`, `menu()`, `__()`,
and the components `<x-dk::...>`. A layout must call `<x-dk::theme.head />` in `<head>` and `<x-dk::theme.body />` before `</body>`,
and the footer must contain `<x-dk::credit />`.

Theme options (Settings → Appearance): `hero_judul`, `hero_tagline`, `hero_image`, `show_keunggulan`, `show_announcement_bar`, `announcement`.

## Page data contract (app-ecommerce)

Every theme view receives `$toko`:

| Key | Contents |
|---|---|
| `nama` | The store name |
| `tautan` | URLs: `beranda, produk, cari, keranjang, akun, pesanan, masuk, daftar, keluar, cek_pesanan, wishlist, unduhan` (following the active language) |
| `keranjang` | The number of items in the cart (int) |
| `pelanggan` | The signed-in customer's name or `null` |
| `wishlist` | The number of products in the customer's wishlist (0 for guests) |
| `kategori` | The category menu: a list of `nama, url, gambar` (a URL or `null`), `anak` (a list of `nama, url`) |
| `whatsapp`, `whatsapp_url` | The store's WhatsApp number and its `wa.me` link, or `null` |

Text uses the keys `shop::shop.situs.*` and `shop::shop.keranjang.*`.

**A product card** (used on the home page, catalogue, related products): `id, nama, ringkasan, url, gambar` (a URL or `null`), `harga` (a label, e.g. "Rp 50.000" or a range),
`harga_coret` (a label or `null`), `diskon` (a percentage or `null`), `tersedia` (bool), `unggulan` (bool), `merek` (a name or `null`).

| Page | View | Data |
|---|---|---|
| Home `/` | `pages/home` | `$intro`, `$kategori` (a list of `nama, url, gambar, jumlah`), `$unggulan`, `$terbaru` (lists of cards), `$tautan` (`masuk, akun, produk`) |
| Catalogue `/produk`, category `/kategori/{slug}`, search `/produk?q=` | `pages/products` | `$judul`, `$q`, `$filter` (`q, merek, min, max, urut, tersedia`), `$aksi` (the GET URL of this list), `$kategori` (`nama, url, gambar, deskripsi, induk` (`nama, url` or `null`), `anak`; or `null`), `$opsi` (`merek`: a list of `slug, nama`; `urut`: code => label), `$produk` (a list of cards), `$jumlah`, `$halaman` (`ke, dari, sebelum, berikut`), `$paginator` |
| Product `/produk/{slug}` | `pages/product` | `$produk` (a card + `deskripsi`, `galeri` (a list of URLs, the main image first), `digital` (bool), `kategori` (a list of `nama, url`)), `$varian` (a list of `id, label, sku, harga, harga_coret, tersedia, stok` (`null` = not tracked)), `$terkait` (a list of cards), `$aksi` (the cart POST URL), `$wishlist` (`aktif`, `aksi` (the POST URL to save/remove; `null` for guests), `masuk` (the sign-in URL for guests)) |
| Wishlist `/akun/wishlist` | `pages/account-wishlist` | `$menuAkun` (a list of `label, url, aktif`), `$produk` (a list of cards + `hapus`: the POST URL to remove), `$belanja` |
| Cart `/keranjang` | `pages/cart` | `$baris` (a list of `variant_id, nama, varian, sku, gambar, url, harga, qty, subtotal, masalah, hapus`), `$subtotal`, `$bisaCheckout`, `$checkout`, `$belanja` |

A product's and category's `deskripsi` are already sanitised and are `HtmlString`s: print them with `{{ }}` (they are not escaped).

Forms that must be kept:
- Add to cart: `method="post"` to `$aksi`, `@csrf`, the fields `variant_id` (a radio/select when there is more than 1 variant, hidden when there is one) and `qty` (except for digital products).
- Update the cart: a `PUT` form to the cart URL (`@csrf @method('PUT')`) with the input `qty[variant_id]`; remove a row: a `DELETE` form to `hapus`.
- Catalogue filter: `method="get"` to `$aksi` with the fields `q, merek, min, max, urut, tersedia`.

Other pages (checkout, order status, account, sign-in/register, addresses, downloads, order tracking) use the app's default views inside the theme layout;
the theme only needs to give basic styling to form elements, tables and messages (`[role=alert]`, `[role=status]`).
Keep the `data-*` attributes (`data-wishlist`, `data-wishlist-form`, `data-wishlist-masuk`, `data-wishlist-kosong`, `data-home-*`, `data-filter-produk`, `data-produk`, `data-harga`, `data-tambah-keranjang`, `data-keranjang`, `data-baris`, `data-subtotal`, `data-checkout`, `data-keranjang-kosong`) so the tests keep working.

## License
AGPL-3.0-only. See `LICENSE`.

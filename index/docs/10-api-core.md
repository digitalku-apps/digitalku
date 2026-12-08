# 10 — API core: membangun halaman admin & fitur

Panduan praktis memakai API `digitalku-apps/core` dari domain app (`app/{Domain}/`) atau modul. Semua contoh
diambil dari kode nyata, terutama `apps/app-webdesa/app/Desa` (provider `DesaServiceProvider`, folder `Kabar/`,
`Surat/`, `Install/`). Kerangka app/modul: lihat [05](05-membuat-app.md) dan [06](06-membuat-modul.md).

Hampir semua registrasi dilakukan lewat **hook** di provider turunan `Digitalku\Core\Modules\ModuleServiceProvider`.
Core memanggilnya sendiri saat `boot()`:

| Hook | Registry | Bagian |
|---|---|---|
| `permissions()` | `Access\PermissionRegistry` | [1](#1-izin--role) |
| `scopes()` | `Access\Scopes\ScopeRegistry` | [1](#1-izin--role) |
| `menus()` | `Menu\MenuRegistry` | [2](#2-menu-sidebar) |
| `settings()` | `Settings\SettingsRegistry` | [3](#3-settings) |
| `widgets()` | `Dashboard\WidgetRegistry` | [7](#7-widget-dasbor) |
| `notifications()` | `Notifications\NotificationRegistry` | [8](#8-notifikasi) |
| `health()` | `Health\HealthRegistry` | [11](#11-audit-health-check-command-palette) |
| `commandPalette()` | `UI\Commands\CommandRegistry` | [11](#11-audit-health-check-command-palette) |
| `profile()` | `Users\Profile\ProfileRegistry` | bagian tambahan di halaman profil |

Registry milik **modul** (installer, importer, sitemap) didaftarkan dengan `callAfterResolving()` di `boot()`,
supaya app tetap jalan bila modulnya tidak terpasang. Contoh kode di bawah menghilangkan `use` agar ringkas.

## 1. Izin & role

Izin berformat `{grup}.{resource}.{aksi}`. Role bawaan core: `super-admin`, `admin`, `user`
(`PermissionRegistry::SUPER_ADMIN|ADMIN|USER`). Super Admin lolos semua pengecekan.

```php
public function permissions(PermissionRegistry $permissions): void
{
    $crud = ['view', 'create', 'update', 'delete'];
    $permissions->group('desa', 'desa::desa.permissions.group')
        ->resource('kabar', [...$crud, 'semua', 'terbit'], 'desa::desa.permissions.kabar')
        ->resource('penduduk', [...$crud, 'export'], 'desa::desa.permissions.penduduk');
    $permissions->role('operator', 'desa::desa.roles.operator');   // role sistem (tak bisa dihapus di UI)
    $permissions->grant(PermissionRegistry::ADMIN, 'desa.*')       // pola wildcard
        ->grant('operator', ['desa.kabar.*'], except: ['desa.kabar.terbit']);
}
```

| Cek izin di | Cara |
|---|---|
| Route | `->middleware('can:desa.kabar.view')` |
| Blade | `@can('desa.kabar.create') … @endcan`, `@canany([...])` |
| Livewire / kode | `abort_unless(auth()->user()?->can('desa.kabar.view') ?? false, 403);` |
| Aturan per baris | kelas kecil berisi `$user->can(...)` + syarat data, mis. `App\Desa\Kabar\Akses::bolehUbah($user, $kabar)` |

Setelah menambah izin: `php artisan dk:permissions:sync` (opsi `--prune` menghapus izin yang tak terdaftar lagi).
Mengaktifkan modul menjalankan sinkron otomatis.

> **Jebakan:** `grant()` hanya diterapkan ke izin yang **baru dibuat** saat sinkron. Mengubah grant untuk izin yang
> sudah ada tidak mengubah role di instalasi lama (admin mungkin sengaja mengubahnya). Perlu menambah izin ke role
> lama? Pakai migrasi, seperti `2026_12_03_000400_grant_import_to_baak.php` di app Siakad.

### Data scope

Membatasi baris menurut cakupan user (prodi, fakultas, milik sendiri). Core menyediakan tipe `self`.
```php
// provider (contoh nyata: SiakadServiceProvider)
public function scopes(ScopeRegistry $scopes): void
{
    $scopes->type('prodi', 'siakad::siakad.scopes.prodi')->options(fn () => Prodi::options());
    $scopes->forRole('kaprodi', ['prodi'])->forRole('mahasiswa', [ScopeRegistry::SELF]);
}

class Mahasiswa extends Model   // model
{
    use HasDataScope;
    public function dataScopeColumns(): array { return ['prodi' => 'prodi_id', 'self' => 'user_id']; }   // tipe → kolom
}
```
Query model otomatis tersaring. Pekerjaan sistem (job, laporan global): `Mahasiswa::withoutDataScope()`.
Di policy/aturan: `$record->isWithinDataScope($user)`. Hierarki: `->expandsTo('prodi', fn (array $ids) => ...)`.

## 2. Menu sidebar

```php
public function menus(MenuRegistry $menu): void
{
    $menu->group('desa-situs', 'desa::desa.menu.group_situs', 100);   // key, label, urutan
    $menu->item('desa-kabar')->label('desa::desa.menu.kabar')->icon('newspaper')
        ->route('dk.desa.admin.kabar')->can('desa.kabar.view')->group('desa-situs')->order(10);
}
```
- `icon()` = nama ikon [Lucide](https://lucide.dev/icons) (kebab-case).
- `can()` menerima string atau array (tampil bila punya **salah satu**). `when(fn ($user) => ...)` untuk syarat
  tambahan (berlaku juga bagi Super Admin).
- `badge(fn () => ...)` mengembalikan angka/teks atau `null` (contoh: `module-updater`).
- Submenu: `->parent('tools')`. Grup core: `main` (0) dan `system` (1000).

## 3. Settings

Struktur: **kategori** (halaman di Pengaturan) → **card** (disimpan bersama) → **field**. Kunci lengkap
`{kategori}.{card}.{field}`.
```php
public function settings(SettingsRegistry $settings): void
{
    $l = fn (string $k) => "desa::desa.settings.{$k}";
    $settings->category('desa', $l('label'))->icon('landmark')->order(15)->permission('desa.settings.update')
        ->card('kabar', $l('kabar.label'), function (Card $c) use ($l) {
            $c->description($l('kabar.description'));
            $c->toggle('terbit_sendiri')->label($l('kabar.terbit_sendiri'))->help($l('kabar.terbit_sendiri_help'))->default(false);
            $c->number('per_halaman')->label($l('kabar.per_halaman'))->default(9)->rules('required|integer|min:3|max:60');
            $c->keywords(['kabar', 'berita', 'news']);   // untuk pencarian settings & command palette
        });
}
```

Tipe field (`Settings\Field::TYPES`): `text`, `textarea`, `number`, `email`, `url`, `toggle`, `select`,
`multiselect`, `radio`, `color`, `image`, `file`, `secret`, `json`, `key-value`, `repeater`, `timezone`, `locale`,
`currency`, `code`, `custom`. Pengubah umum: `label`, `help`, `default`, `rules`, `options`,
`visibleWhen('field', nilai)`, `readonly`, `translatable` (input per bahasa), `userOverridable` (boleh diubah per user).
Tipe dengan tanda hubung dibuat lewat `$c->field('nama', 'key-value')`; tipe lain lewat `$c->{tipe}('nama')`.

- **Kredensial** pakai `secret()`: disimpan terenkripsi, tak pernah ditampilkan ulang, nilai kosong saat simpan =
  pertahankan yang lama, dan disamarkan di log audit. Contoh: `$c->secret('api_key')` di `module-shipping`.
- Card bisa diberi `permission()`, `confirmPassword()`, `action($name, $label, HandlerClass::class)`, `saved(fn ($values) => ...)`.

Membaca dan menulis:
```php
setting('desa.kabar.per_halaman');                  // nilai tersimpan atau default field
settings()->setMany(['desa.profil.jenis' => 'desa', 'general.identity.phone' => $telp]);
preference('general.regional.timezone');            // nilai user bila field userOverridable(), lalu sistem
app(\Digitalku\Core\Settings\Preferences::class)->set($user, 'general.regional.timezone', 'Asia/Makassar');
```

> **Jebakan:** field `translatable()` dikembalikan sebagai array per bahasa (`['id' => …, 'en' => …]`). Pilih
> bahasa aktif sendiri (lihat `Situs::terjemahan()` di app-webdesa). Ubah default field milik paket lain setelah
> semua provider boot: `$this->app->booted(fn () => app(SettingsRegistry::class)->field('seo.organization.type')?->default('…'))`.

## 4. Route & halaman admin

`routes/admin.php` di folder domain/modul dimuat otomatis dengan prefix `/admin/{nama}`, nama `dk.{nama}.admin.*`,
dan middleware `web` + `auth` + `dk.locale` + `dk.2fa`. Cukup tambahkan izin per route:

```php
// app/Desa/routes/admin.php
Route::view('kabar', 'desa::admin.master', ['master' => 'kabar', 'izin' => 'kabar'])
    ->middleware('can:desa.kabar.view')->name('kabar');                 // → dk.desa.admin.kabar
```
Middleware lain: `dk.password.confirm` (minta ulang kata sandi). `routes/web.php` mendapat `web` dan nama
`dk.{nama}.*`; `routes/api.php` hanya aktif bila modul API terpasang. Halaman memakai layout admin; tidak ada
komponen header terpisah, judul/deskripsi/breadcrumb/tombol adalah prop dan slot layout:
```blade
<x-dk::layouts.admin :title="__('desa::desa.kabar.title')" :description="__('desa::desa.kabar.description')"
                     :breadcrumbs="[__('desa::desa.menu.group_situs') => null, __('desa::desa.kabar.title') => null]">
    @can('desa.kabar.create')
        <x-slot:actions>
            <x-dk::button icon="plus" @click="$dispatch('dk-drawer-open', { name: 'desa-kabar-form' })"
                          data-help="{{ __('desa::desa.kabar.help.create') }}">{{ __('desa::desa.kabar.create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ __('desa::desa.kabar.help.table') }}">@livewire('desa-kabar-table')</div>

    <x-slot:drawers>
        @canany(['desa.kabar.create', 'desa.kabar.update']) @livewire('desa-kabar-form') @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
```
Komponen Livewire didaftarkan di `boot()` provider: `Livewire::component('desa-kabar-table', Kabar\Livewire\KabarTable::class);`
(awali dengan nama paket agar tidak bentrok).

## 5. Tabel Livewire (`DataTable`)

Turunkan `Digitalku\Core\UI\Table\DataTable`. Wajib `query()` dan `columns()`; sisanya opsional. Pencarian,
sortir, paginasi, pemilih kolom (diingat per user), filter, state di URL, dan tampilan kartu di ponsel sudah ada.
```php
class KabarTable extends DataTable
{
    public function mount(): void { abort_unless(auth()->user()?->can('desa.kabar.view') ?? false, 403); parent::mount(); }

    protected function query(): Builder { return Kabar::query()->with(['kategori', 'penulis']); }

    protected function columns(): array
    {
        return [
            Column::make('judul')->label(__('desa::desa.kabar.judul'))->searchable(),
            Column::make('kategori.nama')->label(__('desa::desa.kabar.kategori'))->priority(2),   // relasi
            Column::make('status')->label(__('desa::desa.kabar.status'))->badge(['draf' => 'gray', 'terbit' => 'success']),
            Column::make('diterbitkan_at')->label(__('desa::desa.kabar.diterbitkan_at'))->dateTime()->sortable(),
        ];
    }

    protected function filters(): array
    {
        return [Filter::select('kategori_id')->label(__('desa::desa.kabar.kategori'))->options(fn () => Kategori::options())];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('edit', 'desa-kabar-form')->label(__('dk::ui.form.edit'))->icon('pencil')->can('desa.kabar.update'),
            Action::make('delete')->label(__('desa::desa.delete'))->icon('trash-2')->danger()
                ->confirm(__('desa::desa.delete_confirm'))->can('desa.kabar.delete')
                ->handle(function (Model $k) {
                    $k->delete();
                    $this->dispatch('dk-toast', message: __('desa::desa.deleted'), type: 'success');
                }),
        ];
    }

    protected function exportable(): bool|string { return 'desa.kabar.view'; }
}
```

| Bagian | API |
|---|---|
| Kolom | `searchable`, `sortable`, `priority(1–3)` (2 = sembunyi di bawah 1024px, 3 = di bawah 1280px), `hidden`, `notToggleable`, `badge`, `boolean`, `date`, `dateTime`, `format(fn ($v, $row) => …)`, `html(…)`, `alignEnd`, `exportUsing`, `notExportable` |
| Filter | `Filter::select/toggle/text/date`, `options`, `query(fn ($q, $value) => …)`, `advanced()` (masuk drawer filter) |
| Aksi baris | `Action::make`, `Action::drawer($nama, $drawer)`, `url(fn ($row) => …)`, `handle`, `confirm`, `danger`, `can`, `visible(fn ($row) => …)` |
| Aksi massal | `bulkActions()` mengembalikan `BulkAction`; handler menerima Collection |
| Lainnya | `scope($query)` (pembatasan tambahan), `defaultOrder()`, `exportTitle()`, `emptyMessage()` |

- **Aksi > 3** yang diizinkan otomatis digabung ke satu menu (ikon hamburger), aksi `danger()` di paling bawah.
  Jangan membuat menu sendiri.
- **Ekspor** (Excel/CSV/PDF) muncul bila `exportable()` mengembalikan `true` atau nama izin **dan**
  `module-import-export` terpasang. Ekspor data pribadi: catat ke audit (lihat `PendudukTable::runExport()`).
- **`data-help`**: kotak cari, filter, dan tombol bawaan tabel sudah punya. Tambahkan pada pembungkus tabel dan
  tombol fitur baru, teksnya lewat `__()`.

> **Jebakan:** aksi baris diperiksa ulang di server (`can()` + `visible()`, baris dicari lewat `query()` tabel),
> tetapi aksi massal hanya memeriksa `can()` tanpa baris. Aturan per baris di aksi massal harus dicek di handler.

## 6. Form drawer (`DrawerForm`)

Form tambah/ubah selalu di drawer kanan. Turunkan `Digitalku\Core\UI\Form\DrawerForm`; wajib `schema()` dan `save()`.
```php
class KategoriForm extends DrawerForm
{
    protected function drawerName(): string { return 'desa-kategori-form'; }   // default: kebab nama kelas
    protected function schema(): array
    {
        return [
            Field::text('nama')->label(__('desa::desa.kategori.nama'))->required()->rules(['max:100']),
            Field::text('slug')->label(__('desa::desa.kategori.slug'))->unique('desa_kabar_kategori')->rules(['nullable', 'max:120']),
            Grid::make(2, [
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
                Field::datetime('mulai')->label(__('desa::desa.mulai'))->visibleWhen('aktif', true),
            ]),
        ];
    }

    protected function load(string|int $id): array      // nilai awal saat edit
    {
        abort_unless(auth()->user()?->can('desa.kategori.update') ?? false, 403);
        return Kategori::query()->findOrFail($id)->attributesToArray();
    }

    protected function save(array $data): mixed         // $data sudah tervalidasi
    {
        abort_unless(auth()->user()?->can($this->isCreating() ? 'desa.kategori.create' : 'desa.kategori.update') ?? false, 403);
        $record = $this->isCreating() ? new Kategori : Kategori::query()->findOrFail($this->recordId);
        $record->fill($data)->save();
        return $record;
    }
}
```

- Field: `text`, `email`, `password`, `number`, `url`, `tel`, `textarea`, `select`, `multiselect`, `checkbox`,
  `toggle`, `radio`, `date`, `datetime`, `time`, `color`, `code`, `file`, `image`, `editor`.
- Pengubah: `required`, `requiredOnCreate`, `rules`, `default`, `options`, `searchable`, `help`, `placeholder`,
  `translatable` (input per bahasa), `visibleWhen`, `unique($tabel)` (otomatis mengecualikan record yang diedit),
  `disabled`, `columnSpan`, `rows`, upload: `disk($disk, $folder)`, `accept([...])`, `maxSize($kb)`, `mediaPicker(false)`.
- Tata letak: `Grid::make(2, [...])`, `Section::make($judul, [...])`, `Tabs::make([Tab::make($judul, [...]), ...])`.
- Validasi berjalan otomatis (realtime saat field kehilangan fokus, lalu saat simpan). Setelah `save()`: toast
  "tersimpan", event `dk-form-saved` (tabel me-refresh sendiri), drawer ditutup.
- Membuka: dari tabel dengan `Action::drawer('edit', 'desa-kategori-form')` (mengirim id baris); dari tombol dengan
  `$dispatch('dk-drawer-open', { name: 'desa-kategori-form' })` atau dengan id: `params: { id: 5 }`.
- **Konfirmasi** = modal tengah: `Action::confirm($pesan)` di tabel, `dk.confirm({ title, message, danger: true })`
  (Promise) di Alpine, atau atribut `data-confirm="…"` pada `<form>`/`<a>`.
- Untuk CRUD sederhana, app-webdesa punya basis `Support\MasterForm`/`MasterTable` (izin, terjemahan, tanggal).

> **Jebakan:** `dk.drawer.open('nama')` hanya membuka panel tanpa memanggil `open()` milik form, jadi isian
> sebelumnya bisa tertinggal. Event `dk-drawer-open` memanggil `open()` dan mengosongkan form ke mode tambah.
> `recordId` dikunci (`#[Locked]`), tapi `load()`/`save()` tetap harus memeriksa izin.

## 7. Widget dasbor

```php
public function widgets(WidgetRegistry $widgets): void
{
    $widgets->widget('desa.layanan')->view('desa::widgets.layanan')->width(2)->order(4)
        ->can(['desa.surat.view', 'desa.pengaduan.view']);          // salah satu izin cukup
    // atau ->livewire('nama-komponen', [...]) untuk widget interaktif
}
```
`width()` 1–4 kolom. Isi widget memakai `<x-dk::card>` atau stat-card. Stat-card selalu solid; pakai `variant`
**berbeda** untuk tiap kartu dalam satu baris (`primary`, `secondary`, `accent`, `success`, `warning`, `danger`, `info`):

```blade
<x-dk::stat-card variant="info" icon="inbox" :label="__('desa::desa.surat.ringkasan_diajukan')" :value="$menunggu" />
<x-dk::stat-card variant="accent" icon="pen-line" :label="__('desa::desa.surat.ringkasan_ttd')" :value="$ttd" />
```
Prop lain: `trend` (angka, positif = naik) dan `trendLabel`.

## 8. Notifikasi

Daftarkan tipe (user bisa memilih kanal per tipe di profil), lalu buat kelas turunan `DkNotification`:
```php
public function notifications(NotificationRegistry $notifications): void
{
    $notifications->type('desa.surat.masuk', 'desa::desa.surat.notify.type_masuk')->group('desa');
    // ->channels(['database', 'mail']) kanal default, ->mandatory() tak bisa dimatikan, ->description(...)
}

class SuratMasuk extends DkNotification
{
    public function __construct(public readonly int $jumlah) {}
    public function type(): string { return 'desa.surat.masuk'; }
    public function title(): string { return __('desa::desa.surat.notify.masuk_title'); }
    public function lines(): array { return [trans_choice('desa::desa.surat.notify.masuk_body', $this->jumlah, ['n' => $this->jumlah])]; }
    public function url(): ?string { return route('dk.desa.admin.surat'); }
    public function icon(): string { return 'file-text'; }     // Lucide
    public function level(): string { return 'warning'; }      // danger|warning|success|info|primary
}
```
Kanal, entri lonceng, dan email bermerek dibangun dari `title()/lines()/url()`; dikirim lewat antrean.
Kirim ke pemegang izin (core belum punya helper; pola app-webdesa `Support\Kode::pemegang()`):
```php
$petugas = User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can('desa.surat.proses'))->values();
rescue(fn () => Notification::send($petugas, new SuratMasuk($jumlah)));
```

> **Jebakan:** seeder demo tidak boleh mengirim notifikasi. Bungkus pengiriman dengan `rescue()` agar galat surel
> tidak menggagalkan aksi warga.

## 9. Media, SEO, importer

**Media picker & upload.** Field `image()`/`file()` mengunggah ke `disk()` yang ditentukan. Tombol "pilih dari
media" muncul otomatis bila `module-media` terpasang dan user punya `media.files.view` (matikan per field dengan
`->mediaPicker(false)`). Nilai dari picker berupa URL, dari upload berupa path:

```php
Field::image('gambar')->label(__('desa::desa.kabar.gambar'))->disk('public', 'desa/kabar')->maxSize(3072),
$url = MediaPicker::isUrl($value) ? $value : Storage::disk('public')->url($value);   // Digitalku\Core\UI\MediaPicker
```
Hanya hapus berkas bila nilainya path (bukan URL milik pustaka media); lihat `App\Desa\Support\Media`.

**SEO (`module-seo`).** Model dengan halaman publik sendiri memakai trait `Digitalku\Modules\Seo\HasSeo`
(override `seoDefaults()`, mis. `['title' => $this->judul]`). Di form: `SeoFields::section($record)` di `schema()`,
`+ SeoFields::values($record)` di `load()`, `SeoFields::save($record, $data)` di `save()`; di controller:
`$halaman->applySeo()`. App yang ada saat ini mengisi `page_meta()` langsung (bagian 12).

**Importer (`module-import-export`).** Turunkan `Import\Importer` (`key`, `label`, `columns`, `create`; opsional
`permission`, `keyColumn`, `find`, `update`, `authorizeRow`, `instructions`), lalu daftarkan:
```php
$this->callAfterResolving(ImporterRegistry::class, fn (ImporterRegistry $r) => $r->add(Transparansi\ApbdesImporter::class));
// kolom: ImportColumn::make('tahun')->label(...)->required()->number()->rules([...])->example('2026')->aliases(['year'])
```
Role yang boleh mengimpor juga perlu izin `import-export.imports.create`.

## 10. Installer & data demo

Ringkas; detail di [05 — Membuat app](05-membuat-app.md#4-installer--data-demo).
```php
$this->callAfterResolving(InstallerRegistry::class, fn (InstallerRegistry $installer) => $installer
    ->add(new Install\DesaStep, after: 'identity')
    ->demo(Install\DemoSeeder::class));
```
`Step`: `key()`, `label()`, `fields(Context)`, `rules(Context)`, `handle(array $input, Context $context)`.
Field: `StepField::make('nama', 'select', $label)->options([...])->default(...)->help(...)`; `->secret()` untuk sandi,
`->visibleWhen('field', nilai)`. Di `handle()` simpan dengan `settings()->setMany([...])`, beri pesan `$context->say(...)`.

Seeder demo dijalankan oleh `Demo::install()` di dalam `recording()`: setiap model yang dibuat lewat **Eloquent**
dicatat ke `dk_demo_records` sehingga "hapus data demo" tuntas. Seeder harus deterministik, diam (tanpa
notifikasi), dan memakai data fiktif.

> **Jebakan:** baris yang dibuat dengan `DB::table()->insert()` atau `Model::insert()` tidak tercatat dan tidak
> ikut terhapus. Penghapusan memanggil `$model->delete()`, jadi berkas milik baris demo dibersihkan lewat event
> `deleted` model (contoh: `Kabar::booted()` menghapus gambar; `InstallTest` app-webdesa memeriksanya).

## 11. Audit, health check, command palette

**Audit.** Tambahkan trait `Digitalku\Core\Audit\Auditable` ke model: buat/ubah/hapus tercatat, hanya atribut yang
berubah; kunci sensitif (`password`, `secret`, `token`, `api_key`, …) disamarkan. Peristiwa non-model:
```php
Audit::record('desa.penduduk.lihat_nik', $penduduk->auditLogName(), $penduduk, [], [], auth()->user());
// argumen: event, log, subject, properties, changes, causer
```

**Health check** (Alat → Kesehatan, juga `dk:health:check`):
```php
public function health(HealthRegistry $health): void
{
    $health->check('storage_link', 'folders', 'media::media.health.link', fn (): Result => is_link(public_path('storage'))
        ? Result::ok(__('media::media.health.link_ok'))
        : Result::failed(__('media::media.health.link_missing'), 'php artisan storage:link'), 30);   // key, grup, label, cek, urutan
}
```
Grup core: `server`, `folders`, `security`, `schedule`, `email`, `storage`, `license`; grup baru via
`$health->group($key, $label, $order)`. `Result::ok|warning|failed|skipped` (warning/failed: `$hint`, `$actionUrl`).

**Command palette.** Menu dan settings sudah otomatis masuk. Sumber tambahan berupa generator:
```php
public function commandPalette(CommandRegistry $commands): void
{
    $commands->source('desa-penduduk', function (string $query, ?Authenticatable $user) {
        if ($query === '' || ! ($user instanceof Authorizable && $user->can('desa.penduduk.view'))) { return; }
        foreach (Penduduk::query()->where('nama', 'like', "%{$query}%")->limit(8)->get() as $p) {
            yield new Command($p->nama, __('desa::desa.menu.penduduk'), route('dk.desa.admin.penduduk.show', $p), 'contact');
        }
    });
}
```
Maksimal 8 hasil per sumber. `CommandRegistry::matches($query, ...$teks)` untuk pencocokan sederhana.

## 12. Frontend publik

Theme hanya menampilkan; **data disiapkan controller** dan view composer.
```php
// routes/web.php app: bahasa default tanpa prefix, bahasa lain di /{locale}/…
Route::dkLocalized(function () {
    Route::get('kabar/{slug}', [KabarController::class, 'show'])->name('kabar.show');
});

// provider boot(): data bersama untuk semua halaman publik
View::composer(['theme::*', 'frontend.*'], fn ($view) => $view->with('desa', app(Situs\Situs::class)->desa()));

// controller
page_meta()->title($kabar->judul)->description($kabar->ringkasan)->image($kabar->gambarUrl())
    ->type('article')->canonical($url)->dates($kabar->diterbitkan_at, $kabar->updated_at);
return view('theme::pages.kabar', ['kabar' => $this->situs->kabarKartu($kabar)]);
```
- `theme::` mencari di theme aktif dulu, lalu cadangan `resources/views/frontend/` app; sediakan
  `frontend/pages/*.blade.php` untuk setiap halaman. Halaman: `@extends(theme_layout($layout ?? null, 'kabar'))`.
- Helper lain: `theme_option()`, `asset_theme()`, `menu('header')`; `page_meta()` juga punya `noindex()`, `with()`.
- Footer setiap layout theme wajib memuat `<x-dk::credit />`. Detail theme: [07](07-membuat-theme.md).

> **Jebakan:** jangan kirim model Eloquent mentah ke theme; kirim array siap tampil. Theme tidak boleh query.

## 13. Bahasa

Semua teks lewat `__()`. Berkas di `lang/{id,en,ar}/{nama}.php` (domain app: `app/{Domain}/lang/...`), dibaca
dengan namespace paket:
```php
__('desa::desa.kabar.title');
trans_choice('desa::desa.surat.notify.masuk_body', $n, ['n' => $n]);
```
Label registry (izin, menu, settings, notifikasi) cukup diberi **kunci** string; core menerjemahkannya saat tampil.
Tambahkan kunci di ketiga bahasa sekaligus; `ar` ditampilkan RTL, jadi CSS memakai properti logis (`ms-`, `pe-`,
`start-`, `text-start`).

- Test paritas: pola `core/tests/Feature/LangFilesTest.php` (kunci dan placeholder `:nama` sama di semua bahasa).
  App Siakad juga punya `RawLangKeysTest` yang memeriksa tidak ada kunci mentah tampil di halaman admin.
- Cek cepat: `php artisan dk:lang:missing en` (bandingkan dengan bahasa default).

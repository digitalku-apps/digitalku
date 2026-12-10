# 10 — Core API: building admin pages & features

A practical guide to using the `digitalku-apps/core` API from an app domain (`app/{Domain}/`) or a module. Every example
comes from real code, mainly `apps/app-webdesa/app/Desa` (the `DesaServiceProvider` provider and the `Kabar/`,
`Surat/` and `Install/` folders). For app/module skeletons see [05](05-creating-an-app.md) and [06](06-creating-a-module.md).

Almost all registration happens through **hooks** in a provider that extends `Digitalku\Core\Modules\ModuleServiceProvider`.
Core calls them itself during `boot()`:

| Hook | Registry | Section |
|---|---|---|
| `permissions()` | `Access\PermissionRegistry` | [1](#1-permissions--roles) |
| `scopes()` | `Access\Scopes\ScopeRegistry` | [1](#1-permissions--roles) |
| `menus()` | `Menu\MenuRegistry` | [2](#2-sidebar-menu) |
| `settings()` | `Settings\SettingsRegistry` | [3](#3-settings) |
| `widgets()` | `Dashboard\WidgetRegistry` | [7](#7-dashboard-widgets) |
| `notifications()` | `Notifications\NotificationRegistry` | [8](#8-notifications) |
| `health()` | `Health\HealthRegistry` | [11](#11-audit-health-checks-command-palette) |
| `commandPalette()` | `UI\Commands\CommandRegistry` | [11](#11-audit-health-checks-command-palette) |
| `profile()` | `Users\Profile\ProfileRegistry` | extra sections on the profile page |

Registries owned by **modules** (installer, importer, sitemap) are registered with `callAfterResolving()` in `boot()`,
so the app keeps working when the module is not installed. The code samples below omit `use` lines for brevity.

## 1. Permissions & roles

Permissions have the format `{group}.{resource}.{action}`. Core's built-in roles: `super-admin`, `admin`, `user`
(`PermissionRegistry::SUPER_ADMIN|ADMIN|USER`). The Super Admin passes every check.

```php
public function permissions(PermissionRegistry $permissions): void
{
    $crud = ['view', 'create', 'update', 'delete'];
    $permissions->group('desa', 'desa::desa.permissions.group')
        ->resource('kabar', [...$crud, 'semua', 'terbit'], 'desa::desa.permissions.kabar')
        ->resource('penduduk', [...$crud, 'export'], 'desa::desa.permissions.penduduk');
    $permissions->role('operator', 'desa::desa.roles.operator');   // system role (cannot be deleted in the UI)
    $permissions->grant(PermissionRegistry::ADMIN, 'desa.*')       // wildcard pattern
        ->grant('operator', ['desa.kabar.*'], except: ['desa.kabar.terbit']);
}
```

| Check a permission in | How |
|---|---|
| Route | `->middleware('can:desa.kabar.view')` |
| Blade | `@can('desa.kabar.create') … @endcan`, `@canany([...])` |
| Livewire / code | `abort_unless(auth()->user()?->can('desa.kabar.view') ?? false, 403);` |
| Per-row rule | a small class holding `$user->can(...)` + a data condition, e.g. `App\Desa\Kabar\Akses::bolehUbah($user, $kabar)` |

After adding permissions: `php artisan dk:permissions:sync` (the `--prune` option removes permissions that are no longer registered).
Enabling a module runs the sync automatically.

> **Pitfall:** `grant()` is applied only to permissions **newly created** during the sync. Changing a grant for an
> existing permission does not change roles in older installations (an admin may have changed them on purpose). Need to add a permission to an
> existing role? Use a migration, like `2026_12_03_000400_grant_import_to_baak.php` in the Siakad app.

### Data scope

Restricts rows by the user's scope (study programme, faculty, own records). Core provides the `self` type.
```php
// provider (real example: SiakadServiceProvider)
public function scopes(ScopeRegistry $scopes): void
{
    $scopes->type('prodi', 'siakad::siakad.scopes.prodi')->options(fn () => Prodi::options());
    $scopes->forRole('kaprodi', ['prodi'])->forRole('mahasiswa', [ScopeRegistry::SELF]);
}

class Mahasiswa extends Model   // model
{
    use HasDataScope;
    public function dataScopeColumns(): array { return ['prodi' => 'prodi_id', 'self' => 'user_id']; }   // type → column
}
```
Model queries are filtered automatically. System work (jobs, global reports): `Mahasiswa::withoutDataScope()`.
In policies/rules: `$record->isWithinDataScope($user)`. Hierarchy: `->expandsTo('prodi', fn (array $ids) => ...)`.

## 2. Sidebar menu

```php
public function menus(MenuRegistry $menu): void
{
    $menu->group('desa-situs', 'desa::desa.menu.group_situs', 100);   // key, label, order
    $menu->item('desa-kabar')->label('desa::desa.menu.kabar')->icon('newspaper')
        ->route('dk.desa.admin.kabar')->can('desa.kabar.view')->group('desa-situs')->order(10);
}
```
- `icon()` = a [Lucide](https://lucide.dev/icons) icon name (kebab-case).
- `can()` accepts a string or an array (shown when the user has **any one**). `when(fn ($user) => ...)` for an extra
  condition (applies to the Super Admin too).
- `badge(fn () => ...)` returns a number/text or `null` (example: `module-updater`).
- Submenu: `->parent('tools')`. Core groups: `main` (0) and `system` (1000).

## 3. Settings

Structure: **category** (a page in Settings) → **card** (saved together) → **field**. The full key is
`{category}.{card}.{field}`.
```php
public function settings(SettingsRegistry $settings): void
{
    $l = fn (string $k) => "desa::desa.settings.{$k}";
    $settings->category('desa', $l('label'))->icon('landmark')->order(15)->permission('desa.settings.update')
        ->card('kabar', $l('kabar.label'), function (Card $c) use ($l) {
            $c->description($l('kabar.description'));
            $c->toggle('terbit_sendiri')->label($l('kabar.terbit_sendiri'))->help($l('kabar.terbit_sendiri_help'))->default(false);
            $c->number('per_halaman')->label($l('kabar.per_halaman'))->default(9)->rules('required|integer|min:3|max:60');
            $c->keywords(['kabar', 'berita', 'news']);   // for settings search & the command palette
        });
}
```

Field types (`Settings\Field::TYPES`): `text`, `textarea`, `number`, `email`, `url`, `toggle`, `select`,
`multiselect`, `radio`, `color`, `image`, `file`, `secret`, `json`, `key-value`, `repeater`, `timezone`, `locale`,
`currency`, `code`, `custom`. Common modifiers: `label`, `help`, `default`, `rules`, `options`,
`visibleWhen('field', value)`, `readonly`, `translatable` (one input per language), `userOverridable` (may be changed per user).
Hyphenated types are created with `$c->field('name', 'key-value')`; other types with `$c->{type}('name')`.

- **Credentials** use `secret()`: stored encrypted, never shown again, an empty value on save =
  keep the old one, and masked in the audit log. Example: `$c->secret('api_key')` in `module-shipping`.
- A card can have `permission()`, `confirmPassword()`, `action($name, $label, HandlerClass::class)`, `saved(fn ($values) => ...)`.

Reading and writing:
```php
setting('desa.kabar.per_halaman');                  // the stored value or the field default
settings()->setMany(['desa.profil.jenis' => 'desa', 'general.identity.phone' => $phone]);
preference('general.regional.timezone');            // the user's value if the field is userOverridable(), then the system value
app(\Digitalku\Core\Settings\Preferences::class)->set($user, 'general.regional.timezone', 'Asia/Makassar');
```

> **Pitfall:** a `translatable()` field is returned as an array per language (`['id' => …, 'en' => …]`). Pick the
> active language yourself (see `Situs::terjemahan()` in app-webdesa). To change the default of a field owned by another package, do it after
> all providers have booted: `$this->app->booted(fn () => app(SettingsRegistry::class)->field('seo.organization.type')?->default('…'))`.

## 4. Admin routes & pages

`routes/admin.php` in a domain/module folder is loaded automatically with the prefix `/admin/{name}`, the name `dk.{name}.admin.*`,
and the middleware `web` + `auth` + `dk.locale` + `dk.2fa`. Just add a permission per route:

```php
// app/Desa/routes/admin.php
Route::view('kabar', 'desa::admin.master', ['master' => 'kabar', 'izin' => 'kabar'])
    ->middleware('can:desa.kabar.view')->name('kabar');                 // → dk.desa.admin.kabar
```
Other middleware: `dk.password.confirm` (asks for the password again). `routes/web.php` gets `web` and the name
`dk.{name}.*`; `routes/api.php` is active only when the API module is installed. Pages use the admin layout; there is no
separate header component — title/description/breadcrumbs/buttons are props and slots of the layout:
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
Livewire components are registered in the provider's `boot()`: `Livewire::component('desa-kabar-table', Kabar\Livewire\KabarTable::class);`
(prefix with the package name to avoid collisions).

## 5. Livewire tables (`DataTable`)

Extend `Digitalku\Core\UI\Table\DataTable`. `query()` and `columns()` are required; the rest is optional. Search,
sorting, pagination, a column picker (remembered per user), filters, URL state and the card layout on phones are built in.
```php
class KabarTable extends DataTable
{
    public function mount(): void { abort_unless(auth()->user()?->can('desa.kabar.view') ?? false, 403); parent::mount(); }

    protected function query(): Builder { return Kabar::query()->with(['kategori', 'penulis']); }

    protected function columns(): array
    {
        return [
            Column::make('judul')->label(__('desa::desa.kabar.judul'))->searchable(),
            Column::make('kategori.nama')->label(__('desa::desa.kabar.kategori'))->priority(2),   // relation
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

| Part | API |
|---|---|
| Columns | `searchable`, `sortable`, `priority(1–3)` (2 = hidden below 1024px, 3 = below 1280px), `hidden`, `notToggleable`, `badge`, `boolean`, `date`, `dateTime`, `format(fn ($v, $row) => …)`, `html(…)`, `alignEnd`, `exportUsing`, `notExportable` |
| Filters | `Filter::select/toggle/text/date`, `options`, `query(fn ($q, $value) => …)`, `advanced()` (goes into the filter drawer) |
| Row actions | `Action::make`, `Action::drawer($name, $drawer)`, `url(fn ($row) => …)`, `handle`, `confirm`, `danger`, `can`, `visible(fn ($row) => …)` |
| Bulk actions | `bulkActions()` returns `BulkAction`s; the handler receives a Collection |
| Other | `scope($query)` (extra restriction), `defaultOrder()`, `exportTitle()`, `emptyMessage()` |

- **More than 3 actions** that are allowed are merged automatically into one menu (hamburger icon), with `danger()` actions at the bottom.
  Do not build your own menu.
- **Export** (Excel/CSV/PDF) appears when `exportable()` returns `true` or a permission name **and**
  `module-import-export` is installed. When exporting personal data, record it in the audit log (see `PendudukTable::runExport()`).
- **`data-help`**: the table's built-in search box, filters and buttons already have it. Add it to the table wrapper and to
  buttons of new features, with the text going through `__()`.

> **Pitfall:** row actions are re-checked on the server (`can()` + `visible()`, the row is looked up through the table's `query()`),
> but bulk actions only check `can()` without a row. Per-row rules in bulk actions must be checked in the handler.

## 6. Drawer forms (`DrawerForm`)

Add/edit forms always live in the right drawer. Extend `Digitalku\Core\UI\Form\DrawerForm`; `schema()` and `save()` are required.
```php
class KategoriForm extends DrawerForm
{
    protected function drawerName(): string { return 'desa-kategori-form'; }   // default: kebab-case of the class name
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

    protected function load(string|int $id): array      // initial values when editing
    {
        abort_unless(auth()->user()?->can('desa.kategori.update') ?? false, 403);
        return Kategori::query()->findOrFail($id)->attributesToArray();
    }

    protected function save(array $data): mixed         // $data is already validated
    {
        abort_unless(auth()->user()?->can($this->isCreating() ? 'desa.kategori.create' : 'desa.kategori.update') ?? false, 403);
        $record = $this->isCreating() ? new Kategori : Kategori::query()->findOrFail($this->recordId);
        $record->fill($data)->save();
        return $record;
    }
}
```

- Fields: `text`, `email`, `password`, `number`, `url`, `tel`, `textarea`, `select`, `multiselect`, `checkbox`,
  `toggle`, `radio`, `date`, `datetime`, `time`, `color`, `code`, `file`, `image`, `editor`.
- Modifiers: `required`, `requiredOnCreate`, `rules`, `default`, `options`, `searchable`, `help`, `placeholder`,
  `translatable` (one input per language), `visibleWhen`, `unique($table)` (automatically excludes the record being edited),
  `disabled`, `columnSpan`, `rows`, uploads: `disk($disk, $folder)`, `accept([...])`, `maxSize($kb)`, `mediaPicker(false)`.
- Layout: `Grid::make(2, [...])`, `Section::make($title, [...])`, `Tabs::make([Tab::make($title, [...]), ...])`.
- Validation runs automatically (live on blur, then on save). After `save()`: a "saved" toast, the `dk-form-saved` event
  (tables refresh themselves), and the drawer closes.
- Opening: from a table with `Action::drawer('edit', 'desa-kategori-form')` (sends the row id); from a button with
  `$dispatch('dk-drawer-open', { name: 'desa-kategori-form' })` or with an id: `params: { id: 5 }`.
- **Confirmation** = a centred modal: `Action::confirm($message)` in tables, `dk.confirm({ title, message, danger: true })`
  (a Promise) in Alpine, or the `data-confirm="…"` attribute on a `<form>`/`<a>`.
- For simple CRUD, app-webdesa has the base classes `Support\MasterForm`/`MasterTable` (permissions, translations, dates).

> **Pitfall:** `dk.drawer.open('name')` only opens the panel without calling the form's `open()`, so earlier input
> may remain. The `dk-drawer-open` event calls `open()` and resets the form to create mode.
> `recordId` is locked (`#[Locked]`), but `load()`/`save()` must still check permissions.

## 7. Dashboard widgets

```php
public function widgets(WidgetRegistry $widgets): void
{
    $widgets->widget('desa.layanan')->view('desa::widgets.layanan')->width(2)->order(4)
        ->can(['desa.surat.view', 'desa.pengaduan.view']);          // any one permission is enough
    // or ->livewire('component-name', [...]) for an interactive widget
}
```
`width()` is 1–4 columns. Widget content uses `<x-dk::card>` or a stat card. Stat cards are always solid; use a **different**
`variant` for each card in one row (`primary`, `secondary`, `accent`, `success`, `warning`, `danger`, `info`):

```blade
<x-dk::stat-card variant="info" icon="inbox" :label="__('desa::desa.surat.ringkasan_diajukan')" :value="$menunggu" />
<x-dk::stat-card variant="accent" icon="pen-line" :label="__('desa::desa.surat.ringkasan_ttd')" :value="$ttd" />
```
Other props: `trend` (a number, positive = up) and `trendLabel`.

## 8. Notifications

Register the type (users can choose channels per type in their profile), then create a subclass of `DkNotification`:
```php
public function notifications(NotificationRegistry $notifications): void
{
    $notifications->type('desa.surat.masuk', 'desa::desa.surat.notify.type_masuk')->group('desa');
    // ->channels(['database', 'mail']) default channels, ->mandatory() cannot be turned off, ->description(...)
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
Channels, the bell entry and the branded email are built from `title()/lines()/url()`; they are sent through the queue.
Send to permission holders (core has no helper yet; the app-webdesa pattern is `Support\Kode::pemegang()`):
```php
$staff = User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can('desa.surat.proses'))->values();
rescue(fn () => Notification::send($staff, new SuratMasuk($count)));
```

> **Pitfall:** demo seeders must not send notifications. Wrap sending in `rescue()` so an email error
> does not break a citizen's action.

## 9. Media, SEO, importers

**Media picker & upload.** `image()`/`file()` fields upload to the `disk()` you specify. A "choose from media" button
appears automatically when `module-media` is installed and the user has `media.files.view` (turn it off per field with
`->mediaPicker(false)`). A value from the picker is a URL, from an upload it is a path:

```php
Field::image('gambar')->label(__('desa::desa.kabar.gambar'))->disk('public', 'desa/kabar')->maxSize(3072),
$url = MediaPicker::isUrl($value) ? $value : Storage::disk('public')->url($value);   // Digitalku\Core\UI\MediaPicker
```
Delete a file only when the value is a path (not a URL owned by the media library); see `App\Desa\Support\Media`.

**SEO (`module-seo`).** A model with its own public page uses the trait `Digitalku\Modules\Seo\HasSeo`
(override `seoDefaults()`, e.g. `['title' => $this->judul]`). In the form: `SeoFields::section($record)` in `schema()`,
`+ SeoFields::values($record)` in `load()`, `SeoFields::save($record, $data)` in `save()`; in the controller:
`$halaman->applySeo()`. The current apps fill `page_meta()` directly (section 12).

**Importers (`module-import-export`).** Extend `Import\Importer` (`key`, `label`, `columns`, `create`; optional
`permission`, `keyColumn`, `find`, `update`, `authorizeRow`, `instructions`), then register it:
```php
$this->callAfterResolving(ImporterRegistry::class, fn (ImporterRegistry $r) => $r->add(Transparansi\ApbdesImporter::class));
// columns: ImportColumn::make('tahun')->label(...)->required()->number()->rules([...])->example('2026')->aliases(['year'])
```
Roles allowed to import also need the permission `import-export.imports.create`.

## 10. Installer & demo data

In brief; details in [05 — Creating an app](05-creating-an-app.md#4-installer--demo-data).
```php
$this->callAfterResolving(InstallerRegistry::class, fn (InstallerRegistry $installer) => $installer
    ->add(new Install\DesaStep, after: 'identity')
    ->demo(Install\DemoSeeder::class));
```
`Step`: `key()`, `label()`, `fields(Context)`, `rules(Context)`, `handle(array $input, Context $context)`.
Fields: `StepField::make('name', 'select', $label)->options([...])->default(...)->help(...)`; `->secret()` for passwords,
`->visibleWhen('field', value)`. In `handle()` save with `settings()->setMany([...])` and report with `$context->say(...)`.

The demo seeder is run by `Demo::install()` inside `recording()`: every model created through **Eloquent**
is recorded in `dk_demo_records`, so "remove demo data" is complete. A seeder must be deterministic, silent (no
notifications), and use fictional data.

> **Pitfall:** rows created with `DB::table()->insert()` or `Model::insert()` are not recorded and are not
> removed. Removal calls `$model->delete()`, so files owned by demo rows are cleaned up through the model's `deleted`
> event (example: `Kabar::booted()` deletes the image; app-webdesa's `InstallTest` checks it).

## 11. Audit, health checks, command palette

**Audit.** Add the trait `Digitalku\Core\Audit\Auditable` to a model: create/update/delete are recorded, only changed
attributes; sensitive keys (`password`, `secret`, `token`, `api_key`, …) are masked. Non-model events:
```php
Audit::record('desa.penduduk.lihat_nik', $penduduk->auditLogName(), $penduduk, [], [], auth()->user());
// arguments: event, log, subject, properties, changes, causer
```

**Health checks** (Tools → System Health, also `dk:health:check`):
```php
public function health(HealthRegistry $health): void
{
    $health->check('storage_link', 'folders', 'media::media.health.link', fn (): Result => is_link(public_path('storage'))
        ? Result::ok(__('media::media.health.link_ok'))
        : Result::failed(__('media::media.health.link_missing'), 'php artisan storage:link'), 30);   // key, group, label, check, order
}
```
Core groups: `server`, `folders`, `security`, `schedule`, `email`, `storage`, `license`; new groups via
`$health->group($key, $label, $order)`. `Result::ok|warning|failed|skipped` (warning/failed: `$hint`, `$actionUrl`).

**Command palette.** Menus and settings are included automatically. Extra sources are generators:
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
At most 8 results per source. `CommandRegistry::matches($query, ...$texts)` for simple matching.

## 12. Public frontend

A theme only displays; **the controller and view composers prepare the data**.
```php
// the app's routes/web.php: default language without a prefix, other languages under /{locale}/…
Route::dkLocalized(function () {
    Route::get('kabar/{slug}', [KabarController::class, 'show'])->name('kabar.show');
});

// provider boot(): data shared with all public pages
View::composer(['theme::*', 'frontend.*'], fn ($view) => $view->with('desa', app(Situs\Situs::class)->desa()));

// controller
page_meta()->title($kabar->judul)->description($kabar->ringkasan)->image($kabar->gambarUrl())
    ->type('article')->canonical($url)->dates($kabar->diterbitkan_at, $kabar->updated_at);
return view('theme::pages.kabar', ['kabar' => $this->situs->kabarKartu($kabar)]);
```
- `theme::` looks in the active theme first, then falls back to the app's `resources/views/frontend/`; provide
  `frontend/pages/*.blade.php` for every page. Pages: `@extends(theme_layout($layout ?? null, 'kabar'))`.
- Other helpers: `theme_option()`, `asset_theme()`, `menu('header')`; `page_meta()` also has `noindex()`, `with()`.
- The footer of every theme layout must contain `<x-dk::credit />`. Theme details: [07](07-creating-a-theme.md).

> **Pitfall:** do not pass raw Eloquent models to a theme; pass display-ready arrays. A theme must not query.

## 13. Languages

All text goes through `__()`. Files live in `lang/{id,en,ar}/{name}.php` (app domain: `app/{Domain}/lang/...`) and are read
with the package namespace:
```php
__('desa::desa.kabar.title');
trans_choice('desa::desa.surat.notify.masuk_body', $n, ['n' => $n]);
```
Registry labels (permissions, menus, settings, notifications) are simply given a string **key**; core translates it when displayed.
Add the key in all three languages at once; `ar` is displayed RTL, so CSS uses logical properties (`ms-`, `pe-`,
`start-`, `text-start`).

- Parity test: the pattern in `core/tests/Feature/LangFilesTest.php` (keys and `:name` placeholders are the same in every language).
  The Siakad app also has `RawLangKeysTest`, which checks that no raw keys appear on admin pages.
- Quick check: `php artisan dk:lang:missing en` (compares against the default language).

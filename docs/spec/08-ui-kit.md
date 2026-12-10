# 08 — Admin UI Kit

Status: agreed · 2026-12-01
Location: `core/resources/views/components/`, `core/src/UI/` · Style: see [05 §6](05-branding-theme.md)
Stack: Blade + Livewire 4 + Alpine + Tailwind v4

## 1. Principles
- Every modal = a **drawer** (the end side: right in LTR, left in RTL), except **confirmation** (a centred modal).
- **Must be responsive**, mobile-first.
- Only Tailwind logical properties (`ms-`, `pe-`, `start-`, …) so RTL is automatically correct.
- Accessible: keyboard navigation, visible focus, ARIA attributes, WCAG AA contrast.
- All text goes through `__()`.
- Colours only through tokens (`--dk-primary-*`, etc.), no hard-coded colours.

## 2. Admin layout
```
┌──────────┬───────────────────────────────────────────┐
│          │ Topbar: ☰  [Search… Ctrl+K]  🌐 🔔 🌙 👤  │
│ Sidebar  ├───────────────────────────────────────────┤
│ (logo,   │ Breadcrumb                                │
│  menu    │ Page title                 [Action] [Action] │
│  from    │ ┌──────────┐ ┌──────────┐ ┌──────────┐    │
│  Menu    │ │  Card    │ │  Card    │ │  Card    │    │
│ Registry)│ └──────────┘ └──────────┘ └──────────┘    │
│          │                                           │
│          │ Footer: credit (core)                     │
└──────────┴───────────────────────────────────────────┘
```
- Sidebar: menu groups, icons, number badges, submenus. Can be collapsed to icons (the choice is remembered per user).
- System banners above the content (in order): impersonate (red) → maintenance → 2FA not active (yellow) → demo mode.
- Other layouts: `auth` (login, 2FA), `installer`, `blank` (print).

## 3. Responsive
| Width | Behaviour |
|---|---|
| < 768px (phone) | The sidebar becomes off-canvas (the ☰ button). The drawer is **full width**. Tables appear as **cards**. Page action buttons go into a "⋯" menu. Touch targets of at least 44px. |
| 768–1279px (tablet) | The sidebar is collapsed to icons by default. The drawer is 80% wide. Tables stay tables, low-priority columns are hidden. |
| ≥ 1280px (desktop) | Full layout. |

- Every table column has a priority (`priority(1..3)`) that decides which columns are hidden on small screens.
- Tested at 360px, 768px, 1280px.

## 4. Components
### Basic
`button`, `icon-button`, `link`, `badge`, `avatar`, `alert`, `toast`, `tooltip`, `dropdown`, `tabs`, `accordion`, `card`, `stat-card`, `empty-state`, `skeleton`, `spinner`, `progress`, `breadcrumb`, `pagination`, `kbd`, `divider`, `timeline`

### Form
| Component | Notes |
|---|---|
| `input`, `textarea`, `number`, `password` (show/hide) | |
| `select` | with search, server-side options for large data |
| `multiselect`, `tags` | |
| `checkbox`, `radio`, `toggle` | |
| `date`, `datetime`, `time`, `daterange` | follow the user's format & time zone |
| `file`, `image` | drag & drop, preview, through the media manager |
| `color` | |
| `editor` | **Tiptap** (see section 7) |
| `code` | a code editor (custom CSS/JS) |
| `translatable` | a field wrapper with language tabs |
| `field-group` | label, help, error message |

### Overlay
| Component | Notes |
|---|---|
| `drawer` | sizes `sm` / `md` / `lg` / `xl`. Header & footer pinned. Can be stacked (max. 3). Close via X, Esc, overlay click (with a warning if there are unsaved changes). Optionally bound to the URL (`?drawer=user-edit&id=5`) so it can be refreshed / shared. |
| `confirm` | a centred modal. A `danger` variant for deletion. A "type to confirm" option for big actions. |
| `confirm-password` | a centred modal for sensitive actions |

### Data
- `chart`: **Chart.js** (MIT) — line, bar, area, doughnut, pie, radar; follows the brand colours and dark mode.
  > Revision 2026-12-01: ApexCharts v4+ is no longer MIT (it may not be bundled in a distributed product without an OEM licence; organisations with ≥ $2 million must pay), so it was replaced by Chart.js.
- `description-list`: a record detail view (label–value).

## 5. Table builder (Livewire)
```php
class UsersTable extends DataTable
{
    public function query(): Builder { return User::query()->with('roles'); }

    public function columns(): array
    {
        return [
            Column::make('name')->searchable()->sortable()->priority(1),
            Column::make('username')->searchable()->priority(1),
            Column::make('roles.name')->badge()->priority(2),
            Column::make('last_login_at')->dateTime()->sortable()->priority(3),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('role')->options(fn () => Role::pluck('name', 'id')),
            Filter::toggle('is_active'),
        ];
    }

    public function actions(): array    // per row
    {
        return [
            Action::drawer('edit', UserForm::class)->can('core.users.update'),
            Action::confirm('delete')->danger()->can('core.users.delete'),
        ];
    }

    public function bulkActions(): array
    {
        return [ BulkAction::export(), BulkAction::confirm('deactivate') ];
    }
}
```
Features:
- search, sort, pagination (choose the page size)
- quick filters above the table + advanced filters in a drawer
- active filters shown as chips
- choose the visible columns (remembered per user)
- bulk actions, export (via `module-import-export`)
- automatically follows permissions and **data scope**
- state (filters, sort, page) is kept in the URL
- a card view on phones
- empty state & skeleton loading

## 6. Form builder
```php
class UserForm extends DrawerForm
{
    public function schema(): array
    {
        return [
            Grid::make(2, [
                Field::text('name')->required(),
                Field::text('username')->required()->unique(User::class),
                Field::email('email'),
                Field::password('password')->requiredOnCreate(),
            ]),
            Field::multiselect('roles')->options(...),
        ];
    }

    public function save(array $data): void { ... }
}
```
- Shown in a drawer (default) or a full page.
- Realtime validation (when a field is left) + server validation on save.
- A responsive grid (1 column on phones).
- Sections and tabs for long forms.
- A warning when closing a form with unsaved changes.
- `translatable` fields automatically appear with language tabs.

## 7. Text editor (Tiptap)
- Only **MIT-licensed** extensions (not Tiptap Pro).
- Features: headings, bold/italic/underline/strike, lists, quotes, code, links, tables, images & files (via the media manager), YouTube embeds, text alignment, undo/redo.
- The HTML output is **sanitised on the server** (a tag & attribute allowlist) before saving.
- Supports RTL.
- Modules/apps can add extensions (e.g. a special news block).

## 8. Command palette
- Open with **Ctrl/Cmd + K** or by clicking the search box in the topbar.
- Result sources:
  - admin menus (according to permission)
  - settings (using the search from [04](04-settings.md))
  - quick actions (create a user, change language, dark mode, logout)
  - data from modules/apps through `CommandRegistry` (e.g. find a student by NIM)
- Keyboard navigation (↑ ↓ Enter Esc), recently used history.

### Shortcuts
| Key | Action |
|---|---|
| `Ctrl/Cmd + K` | Command palette |
| `/` | Focus the search on the page (table / settings) |
| `Ctrl/Cmd + S` | Save the open form/drawer |
| `Esc` | Close the drawer/modal |
| `?` | List of shortcuts |

## 9. PWA (optional per app)
- Core provides PWA support: a manifest, icons (from the branding icon logo), a service worker, an "Install app" button.
- **Off by default**. An app turns it on for the areas that need it:
  - Siakad: the student & lecturer portal
  - Ecommerce: the point of sale
- The service worker only caches static assets and a simple offline page ("You are offline").
- A full offline mode (e.g. the point of sale keeps working without internet) is **outside core's scope**. If needed, it is built in the app.

## 10. Notifications in the UI
- **Toast**: the result of an action (success/failure), disappears automatically, can be dismissed.
- **Bell** in the topbar: in-app notifications, unread count, mark as read. Details in [09](09-operasional.md).

## 11. Component demo page
- `/admin/dev/ui`: all components with their variants, including RTL & dark mode.
- Only active when `APP_ENV=local`.

## 12. Assets
- Core's CSS/JS is built through Vite and is included in the release zip.
- Core's Tailwind preset (`core/resources/css/preset.css`) is used by apps & modules so the tokens are the same.
- JS libraries: Alpine (from Livewire), Tiptap, Chart.js, Lucide icons (Blade SVG). Tiptap & Chart.js are loaded on demand (separate chunks), installed in the app's `package.json`.
- Editor HTML sanitising: `symfony/html-sanitizer` (allowlist) through `Digitalku\Core\Support\HtmlSanitizer`.

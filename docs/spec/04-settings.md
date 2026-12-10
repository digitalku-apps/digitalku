# 04 — Settings Registry

Status: agreed · 2026-11-30
Location: `core/src/Settings/`

## 1. Structure
**Category → Card → Field**

Core's built-in categories:

| Category | Cards |
|---|---|
| General | Identity (institution name, address, contact), Regional (time zone, date format, currency) |
| Branding | Logo & favicon, Colours, Font |
| Appearance | Frontend theme, Footer |
| Security | Password, Two-Factor, Session, Login (see [02](02-auth-2fa.md)) |
| Email | SMTP, Sender, Send test |
| Language | Default language, Active languages |
| Notifications | Default channel per notification type |
| System | Maintenance, Logs |

Modules and apps add their own categories or cards, e.g. Academic (Siakad) or Payment (`module-payment`).

### What does **not** belong in settings (stays in `.env`)
- `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`
- Database credentials
- Cache/session/queue drivers

SMTP and similar settings override the Laravel config at boot.

## 2. Registration
```php
public function settings(SettingsRegistry $s): void
{
    $s->category('payment', ['id' => 'Pembayaran', 'en' => 'Payment'])
      ->icon('credit-card')
      ->order(50)
      ->permission('payment.settings.update')
      ->card('midtrans', ['id' => 'Midtrans', 'en' => 'Midtrans'], function (Card $c) {
          $c->description(['id' => 'Kunci API Midtrans', 'en' => 'Midtrans API keys']);
          $c->toggle('enabled')->label([...])->default(false);
          $c->select('mode')->options(['sandbox', 'production'])->default('sandbox')
            ->visibleWhen('enabled', true);
          $c->secret('server_key')->rules('required_if:enabled,true');
          $c->action('test', ['id' => 'Tes koneksi', 'en' => 'Test connection'], TestMidtrans::class);
          $c->keywords(['gateway', 'api key']);          // for search
      });
}
```
The final key: `{category}.{card}.{field}`, e.g. `payment.midtrans.server_key`.

## 3. Field types
| Type | Notes |
|---|---|
| `text`, `textarea`, `number`, `email`, `url` | |
| `toggle` | |
| `select`, `multiselect`, `radio` | static options or a closure |
| `color` | with a preview |
| `image`, `file` | stored through the media manager |
| `secret` | encrypted, never shown again (only "already set") |
| `json`, `key-value`, `repeater` | |
| `timezone`, `locale`, `currency` | built-in lists |
| `custom` | your own Livewire component |

Every field can be given:
- `label`, `help` (multi-language)
- `default`
- `rules` (Laravel validation)
- `visibleWhen` (shown depending on another field)
- `readonly`
- `userOverridable` (see section 5)

## 4. Storage & access
### Table `dk_settings`
| Column | Notes |
|---|---|
| `key` | unique, `{category}.{card}.{field}` |
| `value` | JSON |
| `is_encrypted` | |
| `updated_by` | |
| `updated_at` | |

- **Only changed values are stored.** Default values come from the registry. Resetting to default = deleting the row.
- All settings are loaded once per request from the cache, and the cache is cleared every time something is saved.

### Access in code
```php
setting('general.identity.name');
setting('payment.midtrans.enabled', false);
settings()->set('general.identity.name', 'Universitas X');
```

## 5. Per-user preferences
- A field marked `userOverridable` has a global value (the default) and **may be overridden by each user**.
- Core's built-in per-user preferences:

| Preference | Default taken from |
|---|---|
| Language | `language.default.locale` |
| Display mode (light/dark/follow system) | `branding.colors.mode` |
| Time zone | `general.regional.timezone` |
| Date format | `general.regional.date_format` |
| Table density (compact/normal) | `appearance.admin.density` |
| Notifications (channel per type) | `notifications.defaults.*` |

- Modules/apps may add their own preferences.
- The user sets them in **Profile → Preferences**, with a "use system default" button per item.

### Table `dk_user_settings`
| Column | Notes |
|---|---|
| `user_id` | |
| `key` | same as the global settings key |
| `value` | JSON |

### Access
```php
preference('general.regional.timezone');           // signed-in user → global fallback
preference('general.regional.timezone', $user);
```

## 6. The settings page
- Left: the list of categories (filtered by permission). Right: the cards of the selected category.
- **Each card has its own Save button** and its own validation.
- An "unsaved" indicator appears when there are changes.
- The three-dot menu on each card contains **Restore defaults** (with a centred modal confirmation).
- Card actions (e.g. "Send test email") are shown as buttons in the card. The result appears in a toast.

### Search
- A search box above the category list. Shortcut: `/`.
- Searches category, card, and field labels, help text, and `keywords`, in all active languages.
- The results are a list of `Category › Card › Field`. Click → switch to that category, scroll to the card, and highlight the field.
- Only shows settings the user may access.

## 7. Export & import
### Export
- Choose the categories to export (default: all) → a `settings-{date}.json` file.
- **Secrets are not exported by default**, because they are encrypted with the source installation's `APP_KEY`.
- An "include secrets" option: requires password confirmation. Secrets are exported in clear text with a warning that the file must be protected.

Format:
```json
{
  "format": "digitalku-settings",
  "version": 1,
  "app": "app-siakad-kampus",
  "core": "1.0.0",
  "exported_at": "2026-11-30T10:00:00+07:00",
  "settings": {
    "general.identity.name": "Universitas X",
    "branding.colors.primary": "#1d4ed8"
  }
}
```

### Import
- Upload a JSON file → a **diff preview** in the right-hand drawer (old value → new value) with a checkbox per item.
- Validated with each field's own rules. Unknown keys (module not installed) are shown and skipped.
- Applied after confirmation, then recorded in the audit log.

## 8. Security & audit
- Access rights per category (e.g. `core.settings.security`, `core.settings.email`).
- Every change is recorded in the audit log: key, old value, new value, who changed it. **Secret values are not recorded**, only "changed".
- The Security & System categories require password confirmation before saving.

## 9. CLI commands
| Command | Purpose |
|---|---|
| `dk:settings:get {key}` | View a value |
| `dk:settings:set {key} {value}` | Change a value |
| `dk:settings:export {file}` | Export |
| `dk:settings:import {file}` | Import |
| `dk:settings:cache-clear` | Clear the cache |

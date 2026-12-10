# 03 — Roles, Permissions, Data Scope & Impersonate

Status: agreed · 2026-11-30
Location: `core/src/Access/` · Basis: `spatie/laravel-permission`

## 1. Roles
### Core built-in roles
| Role | Rights | Rules |
|---|---|---|
| `super-admin` | Everything (bypasses all permissions & scopes) | Cannot be deleted/changed. At least 1 active user. |
| `admin` | Everything except: manage modules, backup/restore, manage Super Admins | Cannot be deleted. Permissions can be changed. |
| `user` | Profile & dashboard | The default role for new accounts. |

- An app adds its own roles through the registry. Campus Siakad example: `baak`, `kaprodi`, `dosen`, `mahasiswa`, `keuangan`.
- Roles from an app/module are marked `is_system`: they cannot be deleted, but an admin may change their permissions.
- An admin can create custom roles from the UI.
- **One user may have many roles.** The effective rights = the union of all roles.

## 2. Permissions
- Format: `{module}.{resource}.{action}`
  - `core.users.create`
  - `payment.transactions.view`
  - `siakad.nilai.update`
- Standard actions: `view`, `create`, `update`, `delete`, `export`, `import`. Special actions may be added (e.g. `siakad.krs.approve`).

### Registration
```php
public function permissions(PermissionRegistry $p): void
{
    $p->group('payment', ['id' => 'Pembayaran', 'en' => 'Payment'])
      ->resource('transactions', ['view', 'export'])
      ->resource('gateways', ['view', 'update']);

    $p->grant('admin', 'payment.*');   // default for a role
}
```

### Sync
- Runs when a module is enabled/updated and through `php artisan dk:permissions:sync`.
- Adds new permissions and gives defaults to roles.
- Permissions that belong to an uninstalled module are removed too.
- **Does not overwrite** changes an admin has made.

### UI
- The role page: a list of roles and the number of users per role.
- Edit role (right-hand drawer): a checkbox matrix grouped by module → resource → action, with a checkbox per group.

## 3. Data scope
Limits **which data** may be seen, apart from **which actions** may be done.

### Concept
- **Scope types** are registered by the app.
  - Campus Siakad: `fakultas`, `prodi`
  - School Siakad: `kelas`
  - Village website: `dusun`
- A **scope assignment** is attached to a user + role pair.
  - User A, role `kaprodi`, scope `prodi` = [Informatika]
  - User A, role `dosen`, no scope (= everything the role allows)
- The **`self` scope** (built into core): only one's own data. Example: a student only sees their own KRS.

### Registering scope types
```php
$scopes->type('prodi', ['id' => 'Program Studi', 'en' => 'Study Program'])
       ->options(fn () => Prodi::pluck('nama', 'id'));

$scopes->type('fakultas', ['id' => 'Fakultas', 'en' => 'Faculty'])
       ->options(fn () => Fakultas::pluck('nama', 'id'))
       ->expandsTo('prodi', fn (array $ids) =>               // hierarchy
           Prodi::whereIn('fakultas_id', $ids)->pluck('id')->all());
```

### Use in a model
```php
class Mahasiswa extends Model
{
    use HasDataScope;

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];   // scope type → column
    }

    // optional: only roles that hold this permission are counted
    public function dataScopePermission(): ?string
    {
        return 'siakad.mahasiswa.view';
    }
}
```
- A global scope automatically filters queries according to the signed-in user's scopes.
- Several roles: the result is the union (OR) of all scopes.
- A role with no scope for that model = not restricted.
- `super-admin` always bypasses.
- Can be turned off temporarily for system processes (jobs, CLI): `Mahasiswa::withoutDataScope()`.
- Policies/gates also check the scope for a single record (e.g. editing the grades of a student in another study programme → denied).

### Schema
`dk_role_scopes`

| Column | Notes |
|---|---|
| `user_id` | |
| `role_id` | |
| `scope_type` | `prodi`, `fakultas`, `self`, ... |
| `scope_ids` | a JSON array, e.g. `[3, 7]` |

### UI
- When giving a role to a user (right-hand drawer), a scope choice appears if that role uses scopes.
- Example: the Kaprodi role → choose the study programme.

## 4. Impersonate (log in as another user)
### Rules
- Requires the `core.users.impersonate` permission. By default only `super-admin` and `admin`.
- **Cannot** impersonate a `super-admin`.
- An `admin` cannot impersonate another `admin`.
- Requires password confirmation before starting.
- Does not pass through the target user's 2FA challenge (the admin is already verified with their own 2FA).
- Stops automatically after 30 minutes.

### While impersonating
- A permanent red banner: "You are signed in as {name} — Back to my account".
- **Blocked** actions:
  - changing the password/email
  - changing 2FA
  - viewing recovery codes
  - impersonating again
  - managing roles
- The audit log records every action with `causer` = the target user and `impersonator_id` = the original admin.
- The start and end of impersonation are also recorded in the audit log.
- The new-device login notification is not sent to the target user.

## 5. Pages
| Page | Form |
|---|---|
| Role list | Table |
| Create/edit role + permission matrix | Right-hand drawer (wide) |
| Delete role | Confirmation (centred modal) |
| Give a role + scope to a user | Right-hand drawer (from the user page) |
| Start impersonating | Password confirmation (centred modal) |

## 6. CLI commands
| Command | Purpose |
|---|---|
| `dk:permissions:sync` | Sync permissions from the registry |
| `dk:role:assign {username} {role}` | Give a role (emergency / scripts) |

# 16 — Roadmap & status

Detailed source: [`TODO.md`](https://github.com/digitalku-apps/digitalku/blob/main/TODO.md) in the monorepo. Updated: 2026-12-08.

## Done

| Phase | Contents |
|---|---|
| 0 — Repo foundation | Monorepo, split, CI, build scripts, license |
| 1 — Core | Modules, permissions, menu, settings, UI kit, auth + 2FA, users, audit, multi-language, notifications, theme engine, system |
| 2 — Shared modules | installer, updater, backup, media, import-export, seo, api |
| 3 — Campus Academic System | MVP + extensions (lecturer evaluation, admissions, graduation, alumni, self-service attendance, online payment, Feeder) — release 1.0.1 |
| 4 — Further apps | Online Store 1.0.0, News Portal 1.0.0, Village Website 1.0.0 |

## Next

| Plan | Status |
|---|---|
| `app-siakad-sekolah` + `module-dapodik` | Not started |
| Full population records for the Village Website (birth/death/move-out/move-in mutations, family cards & members, social aid) | Needed; spec first |
| Multilingual content (translations of news articles & village site content) | Approved, to be done later |
| Official electronic signatures (BSrE) for village letters, optional per village | To be done later |
| Official theme registry + downloading themes from inside the app | Planned |
| Premium theme support (entitlements in the registry) | Planned |
| `module-elearning` (materials, assignments, quizzes; for the Campus & School systems) | Planned |
| Release automation: a module release triggers a patch of the apps that use it; the manifest lists the bundled versions | Planned (spec 09 §5) |
| Upgrade to Laravel 14 | Planned |
| Packagist for core & modules (automatic sync) | Waiting for OAuth permission from the org owner |

## Not included (decisions)

- WhatsApp notifications.
- Multi-tenancy (one installation = one institution).
- A payment gateway in core (only through `module-payment`).
- Softaculous/Installatron packages.

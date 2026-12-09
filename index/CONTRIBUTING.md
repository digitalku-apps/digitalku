# Contributing

Thank you for wanting to help. Every contribution goes through the **monorepo**
[`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku). The `core`, `app-*`, `module-*`,
`theme-*` and `index` repos are read-only copies; pull requests there are not processed.

## Before you start

- Bugs: describe the app version, steps to reproduce, the expected result, and the log (`storage/logs/laravel.log`, without personal data).
- Features: open a discussion/issue first. A large feature needs a specification in `docs/spec/` and the owner's approval.
- Security vulnerabilities: **do not** use issues. Use Security Advisories (see `SECURITY.md`).
- Official themes are made by the project owner; submit design ideas as a request.

## Pull request flow

1. Fork the monorepo and branch from `main`: `fix/webdesa-nomor-surat`, `feat/berita-arsip`.
2. Set up your environment: [docs/04-alur-kerja-development.md](docs/04-alur-kerja-development.md).
3. Keep the change small and focused, and include tests.
4. Run the checks for the changed package (or `tools/build/check.sh`).
5. Open a PR to `main` describing the problem, the solution, how to test it, and screenshots for UI changes.
6. CI must be green (PHP 8.4/8.5 × SQLite/MySQL/MariaDB/PostgreSQL).

## Commit format

```
<package>: <summary in Indonesian>

<explanation if needed>
```
Example: `app-webdesa: nomor surat di PostgreSQL — kunci baris urut tertinggi alih-alih MAX()`.
Packages: `core`, `module-x`, `app-x`, `theme-x`, `index`, `tools`, `ci`.

## PR checklist

- [ ] Pest test for new behaviour/fix
- [ ] `pint --test`, `phpstan`, `pest` pass
- [ ] New text goes through `__()` in id, en, ar
- [ ] CSS uses logical properties only (RTL)
- [ ] Admin UI follows the rules (right drawer, `data-help`, row actions, stat cards)
- [ ] Portable across the 4 databases
- [ ] No new dependencies (or approved by the owner, with a redistributable license)
- [ ] No secrets, `.env` or personal data in the commit
- [ ] Spec/`index/` documentation updated when behaviour or usage changes (user guides in both languages)

## Contribution license

By submitting a contribution you agree that it is licensed under AGPL-3.0-only according to `LICENSE`.

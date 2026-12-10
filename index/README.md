# Digitalku Apps — Index

The entry point to the documentation of the whole **Digitalku Apps** system: a family of open-source Laravel
applications (Campus Academic System, Online Store, News Portal, Village Website, and more to come) built on a single
`core` package.

This repository is for **humans and AI**. It explains the repository map, how to install and update, how to build a
new app, module or theme, and what the organization owner has to do.

> This repository is a read-only copy produced by an automatic split from the monorepo
> [`digitalku-apps/digitalku`](https://github.com/digitalku-apps/digitalku) (the `index/` folder).
> Change the documentation in the monorepo, not here.

**Languages:** the documentation is in English. The [user guides](panduan/README.md) are available in
[English](panduan/en/README.md) and [Indonesian](panduan/id/README.md) (Bahasa Indonesia).

## Start here

| I want to… | Read |
|---|---|
| **Learn to use an app (staff, operators, citizens)** | **[User guides](panduan/en/README.md)** ([Indonesian](panduan/id/README.md)) |
| Understand the repository and package layout | [Repository structure](docs/01-struktur-repository.md) |
| Install an app on a server / hosting | [Installation](docs/02-instalasi.md) |
| Update an installation, or publish a new release | [Updates & releases](docs/03-update-dan-rilis.md) |
| Set up a development environment | [Development workflow](docs/04-alur-kerja-development.md) |
| Build a new app | [Creating an app](docs/05-membuat-app.md) |
| Build a new module | [Creating a module](docs/06-membuat-modul.md) |
| Build a new theme | [Creating a theme](docs/07-membuat-theme.md) |
| Look up a `php artisan dk:*` command | [CLI reference](docs/08-referensi-cli.md) |
| Build admin pages with the core API | [Core API](docs/10-api-core.md) |
| Fix a problem | [Troubleshooting & FAQ](docs/11-troubleshooting.md) |
| Prepare a server (cPanel, Nginx, Apache, workers) | [Hosting guide](docs/12-hosting.md) |
| Back up, restore, move servers | [Operator guide](docs/13-panduan-operator.md) |
| Understand security & privacy (Indonesian PDP Law) | [Security & privacy](docs/14-keamanan-privasi.md) |
| See the system diagrams | [Architecture](docs/15-arsitektur.md) |
| See what is planned | [Roadmap](docs/16-roadmap.md) |
| Look up a term (KRS, APBDes, SKU…) | [Glossary](docs/17-glosarium.md) |
| Find the core/module versions in each release | [Version matrix](docs/18-matriks-versi.md) |
| Install apps from a hosting panel (stdin, schema, catalog, `dk:about --json`) | [Hosting panel integration](docs/19-integrasi-panel-hosting.md) |
| Manage the GitHub org, secrets, release keys | [Owner tasks](docs/09-tugas-owner.md) |
| Contribute | [CONTRIBUTING.md](CONTRIBUTING.md) |
| Work as an AI agent | [AGENTS.md](AGENTS.md) and [llms.txt](llms.txt) |

> File names in `docs/` and `panduan/` keep their Indonesian names (`panduan` = guide) so that existing links keep working.

## Repository map in the `digitalku-apps` org

Every repository below is generated automatically from the monorepo. Issues and pull requests are accepted only in the monorepo.

### Monorepo
| Repo | Contents |
|---|---|
| [`digitalku`](https://github.com/digitalku-apps/digitalku) | Source of all code, specifications (`docs/spec/`), build scripts, CI |

### Applications (releases are ready-to-install zips)
| Repo | Contents | Version |
|---|---|---|
| [`app-siakad-kampus`](https://github.com/digitalku-apps/app-siakad-kampus) | University academic information system + Neo Feeder PDDikti | 1.0.1 |
| [`app-ecommerce`](https://github.com/digitalku-apps/app-ecommerce) | Online store + point of sale (POS) | 1.0.0 |
| [`app-berita`](https://github.com/digitalku-apps/app-berita) | News portal with an editorial workflow | 1.0.0 |
| [`app-webdesa`](https://github.com/digitalku-apps/app-webdesa) | Official village website + online letter & complaint services | 1.0.0 |
| `app-siakad-sekolah` | School (grades 1–12) academic system + Dapodik | planned |

### Foundation & modules (Composer packages)
| Repo | Contents |
|---|---|
| [`core`](https://github.com/digitalku-apps/core) | Auth + 2FA, roles & permissions, settings, branding, multi-language, admin UI kit, theme engine, module manager, audit, notifications, health, maintenance, logs |
| [`module-installer`](https://github.com/digitalku-apps/module-installer) | Web, CLI and answers-file installer + demo data |
| [`module-updater`](https://github.com/digitalku-apps/module-updater) | Self-update from signed releases, with rollback |
| [`module-backup`](https://github.com/digitalku-apps/module-backup) | Database and file backup & restore (local, S3/R2) |
| [`module-media`](https://github.com/digitalku-apps/module-media) | Media manager (folders, WebP, public/private) |
| [`module-import-export`](https://github.com/digitalku-apps/module-import-export) | Excel/CSV/PDF export, Excel/CSV import |
| [`module-seo`](https://github.com/digitalku-apps/module-seo) | Meta, Open Graph, JSON-LD, sitemap, robots |
| [`module-api`](https://github.com/digitalku-apps/module-api) | Personal API tokens + OpenAPI documentation |
| [`module-payment`](https://github.com/digitalku-apps/module-payment) | Online payment (Midtrans) |
| [`module-shipping`](https://github.com/digitalku-apps/module-shipping) | Shipping rates & delivery (manual rates, Biteship) |
| [`module-feeder`](https://github.com/digitalku-apps/module-feeder) | Neo Feeder PDDikti sync |
| [`module-attendance`](https://github.com/digitalku-apps/module-attendance) | Self-service attendance with code/QR |

### Themes (public frontend look, no PHP)
| Repo | Themes inside |
|---|---|
| [`theme-siakad-kampus`](https://github.com/digitalku-apps/theme-siakad-kampus) | classic, modern, minimal, portal, executive, admission |
| [`theme-ecommerce`](https://github.com/digitalku-apps/theme-ecommerce) | classic, modern, minimal, atelier, voltage, pasar, bloom, nest |
| [`theme-berita`](https://github.com/digitalku-apps/theme-berita) | portal, magazine, minimal, pulse, harian, sorot |
| [`theme-webdesa`](https://github.com/digitalku-apps/theme-webdesa) | asri, modern, minimal |

## Principles in brief

- **One monorepo, many read-only repos.** Development happens in `digitalku`; each folder is split into its own repo.
- **Modular.** A module depends only on `core` or other modules, never on an app.
- **Single-tenant.** One installation per institution.
- **Shared-hosting ready.** Users receive a zip containing core, modules, `vendor/` and built assets. The server needs no Composer, Node or Git.
- **Database:** MySQL 8+/MariaDB 10.6+/PostgreSQL 14+/SQLite 3.35+. **PHP** 8.4+. **Laravel** 13.
- **Languages:** Indonesian, English, Arabic (RTL).

## Specifications

The full specifications live in the monorepo, folder [`docs/spec/`](https://github.com/digitalku-apps/digitalku/tree/main/docs/spec). They are written in Indonesian:

| Spec | Topic |
|---|---|
| [00](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/00-keputusan.md) | Platform decisions summary |
| [01](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/01-fondasi.md) | Technical foundation: versions, naming, module contract, registry |
| [02](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/02-auth-2fa.md) | Auth & 2FA |
| [03](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/03-role-permission.md) | Roles, permissions, data scope, impersonation |
| [04](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/04-settings.md) | Settings registry |
| [05](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/05-branding-theme.md) | Branding & theme contract |
| [06](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/06-multi-bahasa.md) | Multi-language |
| [07](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/07-installer.md) | Installer |
| [08](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/08-ui-kit.md) | Admin UI kit |
| [09](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/09-operasional.md) | Operations: audit, notifications, backup, update, health, media, API |
| [10](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/10-atribusi.md) | Credit footer |
| [20](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/20-siakad-kampus.md), [22](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/22-siakad-lanjutan.md) | Campus Academic System |
| [30](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/30-ecommerce.md) | Online store + POS |
| [40](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/40-berita.md) | News portal |
| [50](https://github.com/digitalku-apps/digitalku/blob/main/docs/spec/50-webdesa.md) | Village website |

## Security

Report security vulnerabilities privately through GitHub Security Advisories on the monorepo, not through public issues.
See [`SECURITY.md`](https://github.com/digitalku-apps/digitalku/blob/main/SECURITY.md).

## License

AGPL-3.0-only. See `LICENSE`.

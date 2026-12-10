# 50 — Village Website (Web Desa)

Status: draft · 2026-12-07 (the default decisions in §16 — not yet confirmed by the owner)

App: `apps/app-webdesa`. The official website of a village/sub-district government: a profile & public information (village news, government,
potential & MSMEs, gallery, agenda, APBDes transparency, statistics) plus resident services (online letter requests,
complaints) with minimal population data for verification.
Free, single-tenant (one village per installation), a ready-to-install zip release (the same as the other apps).
Uses all core features + the Phase 2 modules (installer, updater, backup, media, import-export, seo, api).

Indonesian administrative terms are kept where the product uses them: desa (village), kelurahan (urban sub-district), dusun/RW/RT (hamlet/neighbourhood units), APBDes (village budget), Perdes (village regulation), RPJMDes/RKPDes (village development plans), NIK (national ID number), KK (family card), UMKM (MSMEs), BPD (village consultative body). Code identifiers (statuses, tables, routes, permissions) are Indonesian where the product uses them.

---

## 1. MVP scope (1.0)

| Area | Contents |
|---|---|
| Village profile | identity (village name, sub-district (kecamatan), regency (kabupaten), province, Kemendagri village code, postal code), history, vision & mission, geography (area, boundaries, embedded map), administrative regions (dusun/RW/RT), logo & office photo |
| Government | village officials (name, position, photo, optional NIP/NIPD, order, term), BPD & village institutions (LPM, PKK, Karang Taruna, etc.) with their board, organisation structure |
| Village news | articles (title, slug, Tiptap body, image, category, draft/published status, scheduled publishing), announcements (with a display period, can be pinned), activity agenda (date, time, location) |
| Potential & MSMEs | village potential (tourism, agriculture, etc. — title, category, photo, body, location), residents' MSME stalls (products, price, photo, owner, a WhatsApp button — no transactions) |
| Gallery | photo albums (from module-media) and videos (YouTube embed) |
| Transparency | the APBDes per year (revenue, spending per field, financing; budget vs realisation) with infographics; public documents (Perdes, RPJMDes, RKPDes, reports, SK — PDF upload, category, year) |
| Statistics | aggregate population statistics (count, sex, age group, dusun, education, occupation, religion, marital status) calculated automatically from the population data — **no** personal data in public; can be hidden per category |
| Population | minimal data for services: NIK (encrypted), KK number, name, sex, place & date of birth, address (dusun/RW/RT), religion, education, occupation, marital status, alive/moved status; import from Excel (module-import-export) |
| Letter services | letter types with templates (population data placeholders & extra fields), online requests by residents (NIK + date of birth verification), the flow requested → processing → completed/rejected, an automatic letter number, a PDF with letterhead + the village head's signature + a verification QR code, a public letter authenticity check, creating a letter directly at the office |
| Complaints | a public form (name, contact, category, body, photo), a ticket code to check status, officer replies, optional public display (identity masked), officer notifications |
| Frontend | home, profile, government, news/announcements/agenda, potential, MSMEs, gallery, transparency, statistics, services (request & check a letter, complaints), static pages, contact |
| SEO | meta/OG per page, `GovernmentOrganization` + `NewsArticle` JSON-LD, sitemap, village news RSS |
| Frontend themes | 3 bundled themes (`asri`, `modern`, `minimal`) in `themes/theme-webdesa/`; the data contract is in the theme README |
| Installer | village identity, village head, theme choice, demo data |

Outside the MVP: full civil registration (births/deaths/moves in/out, KK history), resident accounts, social assistance,
village finance (SISKEUDES), interactive GIS maps, Dapodik/Prodeskel/SIAK integration, certified electronic
signatures (BSrE), service queues, an SMS/WhatsApp gateway, multi-village.

## 2. Code structure

The same as the other apps: the domain code lives inside the app (`app/Desa/...`, namespace `App\Desa\...`), per area
`Profil`, `Pemerintahan`, `Kabar`, `Potensi`, `Galeri`, `Transparansi`, `Penduduk`, `Statistik`, `Surat`,
`Pengaduan`, `Halaman`, `Situs`, `Install`, `Support`.

- Tables: prefix `desa_` (e.g. `desa_penduduk`, `desa_surat`, `desa_pengaduan`, `desa_apbdes`).
- Permissions: `desa.{resource}.{action}`, e.g. `desa.surat.proses`, `desa.penduduk.view`.
- Admin routes `/admin/desa/*` (named `dk.desa.admin.*`); the frontend goes through themes (§12).
- Language: `app/Desa/lang/{id,en,ar}/desa.php`, with exactly the same keys in all three languages.

## 3. Roles

| Role | Summary |
|---|---|
| `super-admin`, `admin` | from core |
| `kepala-desa` (village head) | views everything, approves & signs letters, reports; not required to manage content |
| `sekretaris` (secretary) | all village features (content, government, transparency, population, letters, complaints, village settings) |
| `operator` | site content (news, announcements, agenda, potential, MSMEs, gallery, documents), profile & government |
| `pelayanan` (service) | population (view/edit), letters (process), complaints (respond) |
| `penulis` (writer) | their own village news (draft; published if the setting allows) |

Population data can only be seen by holders of `desa.penduduk.view`; population export has a separate permission
(`desa.penduduk.export`) and is audited.

## 4. Profile & government

- Profile: one set of data (the "Village profile" settings card) + pages for history, vision-mission, geography (Tiptap content).
- Regions: dusun → RW → RT (name, head); used by resident addresses and statistics per dusun.
- Village officials: name, position, photo, NIP/NIPD, education, start/end of term, order, active; one
  is marked **village head** (used in letter signatures).
- Institutions: name, abbreviation, description, logo, board (name, position, photo).

## 5. News, announcements, agenda

- Articles: title, slug (unique; the old slug is redirected 301), summary, body (HTML sanitised by core), main image +
  caption, category (one level), status `draf`/`terbit` (+ a future `diterbitkan_at` = scheduled), author.
- Announcements: title, body, start/end display, pinned (shown on the home page/ticker), an optional attachment.
- Agenda: title, description, start/end (date-time), location, organiser; a past agenda item is still shown in the archive.

## 6. Potential & MSMEs

- Potential: title, slug, category (tourism, agriculture, livestock, fisheries, crafts, other — extendable),
  summary, body, photo gallery, location (text + a map link), active.
- MSMEs: business name, owner, category, description, photo, WhatsApp number, address, products (name, price, photo);
  shown in a public catalogue, with an "Order via WhatsApp" button — no cart/payment.

## 7. Gallery

- Albums: title, description, cover, photos (module-media, ordering, captions), activity date.
- Videos: title, YouTube/Vimeo URL (a safe embed, the same as app-berita).

## 8. Transparency

- The APBDes per budget year: `pendapatan` (revenue)/`belanja` (spending)/`pembiayaan` (financing) rows with a group/field, description, budget,
  realisation; status `rancangan` (draft)/`ditetapkan` (set)/`perubahan` (amended); import from Excel.
- Public: a summary (total revenue, spending, surplus/deficit, % realisation), a chart per field (Chart.js), a detailed
  table, a year selector.
- Public documents: title, category (Perdes, Perkades, RPJMDes, RKPDes, APBDes, LPPD, SK, other), year, number,
  a PDF file, publish date; downloads are counted.

## 9. Population

- The columns in §1. The NIK is stored **encrypted** (the `encrypted` cast) + an HMAC hash column for search & uniqueness;
  shown masked (`3201********0001`) except when opened by a permission holder.
- Excel/CSV import (validating a 16-digit NIK, a 16-digit KK, the date of birth), export with a special permission.
- Status: `hidup` (alive), `meninggal` (deceased), `pindah` (moved) (no movement history in the MVP); only `hidup` is counted in statistics
  and can request letters.
- Search and filters (dusun, RT, sex, age); a detail page with the letter history.

## 10. Letter services

- Letter types: name, code (for the number), a content template (Tiptap) with placeholders `{nama}`, `{nik}`, `{ttl}`,
  `{alamat}`, `{pekerjaan}`, … and extra fields per type (e.g. purpose, business name), requirements (text),
  can be requested online (yes/no), needs the village head's approval (yes/no), active.
  Defaults: Domicile Certificate, Business Certificate, Poverty Certificate, SKCK Cover Letter,
  Birth Certificate Statement, Death Certificate Statement, Marriage Cover Letter (N1), General Statement.
- Online request: the resident enters the NIK + date of birth (matched with the living population data), chooses a type,
  fills in the fields & attachments; a honeypot + rate limit; gets a tracking code. No personal data is
  shown before the NIK & date of birth match.
- Flow: `diajukan` (requested) → `diproses` (processing; an officer checks, can change the fields) → [`menunggu_ttd` (awaiting signature) if approval is needed] →
  `selesai` (completed; a number is assigned, the PDF is generated) / `ditolak` (rejected; with a reason). A public status check by code (no personal data
  other than the letter type name & status).
- Letter number: the format is in settings, e.g. `{code}/{sequence}/{roman_month}/{year}`, the sequence per year per type or global.
- PDF: the village letterhead (logo, name, address), the filled template content, date, the village head's position + name (or on behalf of/acting),
  an optional signature & stamp image, a QR code to `/surat/cek/{code}` that shows authenticity (type, number,
  date, masked name). A completed letter can be downloaded by the resident through the tracking code + date of birth.
- Direct letter (the resident comes to the office): an officer chooses the resident & type → immediately `selesai`.
- An outgoing letter archive with filters & export; the core audit records status changes.

## 11. Complaints

- Public form: name, contact (phone/email), category (infrastructure, service, security, social, other),
  title, body, photos (max. 3), show publicly (yes/no); a honeypot + rate limit; a ticket code.
- Status `baru` (new) → `diproses` (processing) → `selesai` (completed)/`ditolak` (rejected); officer responses (shown to the reporter through the ticket code).
- A public list (optional per complaint and setting): title, body, response, status — the name is masked, the contact is not shown.
- A summary notification to officers (`pelayanan`, `sekretaris`) for new complaints & letter requests.

## 12. Frontend & themes

- The `themes/theme-webdesa/` package contains `asri` (green, friendly, a village feel — a big photo banner, service icons),
  `modern` (clean, cards, gradients of the brand colour), `minimal` (light, text first, fast on cheap phones).
  Presentation-only (spec 05).
- Pages: home (the village head's greeting, announcements, latest news, agenda, brief statistics, potential, quick
  services, gallery), profile (history, vision-mission, geography, regions), government, institutions, news (list/category/detail),
  announcements, agenda, potential, MSMEs, gallery, transparency (APBDes, documents), statistics, services (request a letter, check
  status, check authenticity, complaints), static pages, contact.
- A theme receives ready-to-use data (a view model) — it does not query itself; the contract is in the theme README.
- The attribution footer comes from core (not removed/obscured).

## 13. Notifications

- Officers: a new letter request, a new complaint (a summary, at most once an hour); the village head: letters awaiting signature.
- Residents: no account — the status is checked by code; an optional email if the resident fills in an email (letter completed/rejected,
  complaint responded to).
- Email (core SMTP) + core in-app notifications.

## 14. Settings → Village

The village profile (name, type village/sub-district, kecamatan, kabupaten, province, village code, postal code, office address, phone,
email, service hours, embedded map), the village head's greeting, services (online letter requests enabled, letter number format,
number sequence per type/global, signature & stamp), complaints (enabled, shown publicly), statistics (which categories are shown),
news (per page, writers may publish on their own).

## 15. Installer & demo data

Installer steps: village identity (name, kecamatan, kabupaten, province), village head, theme choice, demo data
(3 dusun regions, village officials, institutions, about 15 news items, announcements, agenda, potential, MSMEs, gallery, 2 years of APBDes,
documents, about 200 fictional residents with fictional NIKs, some letters & complaints) that can be deleted (spec 07).

## 16. Default decisions (need confirmation)

1. Scope: a **profile site + services** (online letters, complaints) with minimal population data; full civil registration
   (movements, KK, social assistance) is outside the MVP.
2. The domain code lives in the app (`App\Desa`, tables `desa_`, permissions `desa.*`), not a module.
3. Population statistics are calculated automatically from the population data (aggregates only in public).
4. Residents without accounts: letter requests are verified by NIK + date of birth, and tracked with a code.
5. The NIK is encrypted + a hash for search; shown masked.
6. Letter signature: a signature image + a verification QR code (not a certified electronic signature).
7. Roles: `kepala-desa`, `sekretaris`, `operator`, `pelayanan`, `penulis`.
8. Bundled themes: `asri`, `modern`, `minimal`.
9. Content is single language (the site's default language); the interface is id/en/ar.

## 17. Build order

Each of stages 2–8 covers the admin **and** the fallback public pages (`resources/views/frontend`) for that area.

1. The `apps/app-webdesa` skeleton (copy the app-berita pattern: core, modules, CI matrix, split) + roles & settings + home.
2. Village profile, regions, officials & institutions.
3. News, announcements, agenda (+ RSS).
4. Potential, MSMEs, gallery.
5. Transparency (APBDes + public documents).
6. Population (+ import/export) + statistics.
7. Letter services (types & templates, online requests, flow, number, PDF + QR, authenticity check).
8. Complaints.
9. Static pages & contact + SEO (meta, JSON-LD, sitemap).
10. Reports & the village dashboard.
11. The `asri`/`modern`/`minimal` themes + installer & demo data.
12. Release `app-webdesa-v1.0.0`.

# 40 — News Portal

Status: draft · 2026-12-07 (the default decisions in §15 — not yet confirmed by the owner)

App: `apps/app-berita`. A news/online media portal for small–medium newsrooms: writing with an editorial workflow,
sections, tags, ads, moderated comments, reading statistics, news SEO (Google News, RSS).
Free, single-tenant, a ready-to-install zip release (the same as Siakad & E-commerce).
Uses all core features + the Phase 2 modules (installer, updater, backup, media, import-export, seo, api).

Code identifiers (statuses, table names, routes, permissions) are Indonesian where the product uses them; they are glossed in English where first mentioned.

---

## 1. MVP scope (1.0)

| Area | Contents |
|---|---|
| Content | articles of type `standar` (standard), `foto` (gallery), `video` (YouTube/Vimeo embed); title, slug, SEO title, summary, body (Tiptap), main image + caption & photo credit, dateline (location), source, section (rubrik), tags, topics, author & editor |
| Editorial | status `draf` (draft) → `review` → `terjadwal` (scheduled)/`terbit` (published) → `arsip` (archived); send to the editor, return with a note, scheduled publishing, revision history + restore, edit lock (one active editor) |
| Markers | headline (home slider), breaking news (ticker), editor's pick, articles pinned per section |
| Taxonomy | nested sections (colour, order, shown in the menu), tags, topics/special coverage (their own page + a cover image) |
| Authors | author profiles from admin users (display name, photo, bio, social media), an author page; a guest byline (free name) for outside submissions |
| Comments | built in, no reader account (name + email), moderation (hold/publish/spam), honeypot + rate limit, 1-level replies, open/close per article, auto-close after N days |
| Ads | fixed slots (header, sidebar, in-article, below article, optional popup/bottom sticky); an image banner + link or HTML code (super-admin only); display period, priority, count views & clicks |
| Statistics | read count per article (unique per visitor/day, bots ignored), most read for the day/week/month, a newsroom dashboard (production per author, articles read) |
| Frontend | home, section, tag, topic, author, article detail (share, read also, related), search, index by date, static pages (about, newsroom, cyber media guidelines, contact), RSS |
| SEO | meta/OG/Twitter per article, `NewsArticle` + `BreadcrumbList` JSON-LD, a sitemap + **Google News sitemap** (the last 48 hours), RSS per section, canonical, `max-image-preview:large` |
| Reports | articles per author/section per period, most read, ads (views, clicks, CTR); export (module-import-export) |
| Frontend themes | 3 bundled themes (`portal`, `magazine`, `minimal`) in `themes/theme-berita/`; the data contract is in the theme README |
| Installer | media identity (name, tagline, newsroom address, contact), theme choice, demo data |

Outside the MVP: reader accounts & subscriptions/paywall, newsletter, AMP, push notifications, multi-language content
(article translation), live blog/live report, polls, reader-submitted articles (UGC), automatic social media
integration (auto-post), podcasts.

## 2. Code structure

The same as the other apps: the domain code lives inside the app (`app/News/...`, namespace `App\News\...`), per area
`Artikel`, `Taksonomi`, `Redaksi`, `Penulis`, `Komentar`, `Iklan`, `Statistik`, `Halaman`, `Situs`, `Laporan`,
`Install`, `Support`.

- Tables: prefix `news_` (e.g. `news_articles`, `news_categories`, `news_comments`, `news_ads`).
- Permissions: `news.{resource}.{action}`, e.g. `news.articles.publish`, `news.comments.moderate`.
- Admin routes `/admin/news/*` (named `dk.news.admin.*`); the frontend goes through themes (§11).
- Language: `app/News/lang/{id,en,ar}/news.php`, with exactly the same keys in all three languages.

## 3. Roles

| Role | Summary |
|---|---|
| `super-admin`, `admin` | from core |
| `pemimpin-redaksi` (editor-in-chief) | all content & markers, publish, sections/tags/topics, ads, comments, reports, news settings |
| `editor` | edit & publish all articles, markers, tags/topics, comment moderation |
| `penulis` (writer) | create & edit their **own** articles, send to review; publish on their own only if the setting allows |
| `kontributor` (contributor) | create their own drafts & send to review; cannot publish / edit after publication |
| `iklan` (ads) | manage ads & view ad reports |

Ownership through permission: without `news.artikel.semua`, a user only sees & edits their own articles (`author_id`).

## 4. Articles

- Main columns: type, title, slug (unique, changeable; the old slug is redirected 301), SEO title, summary, body (HTML
  sanitised by core), main image (module-media) + caption + credit, gallery (photo type), video URL (video type),
  dateline, source (text + URL), main section + extra sections, tags, topics, author (user) or guest byline,
  editor, `diterbitkan_at` (published at), the shown `diperbarui_at` (updated at), comments open, markers (headline, breaking, pick),
  optional `noindex`.
- Public URL: `/{section}/{slug}` or `/berita/{yyyy}/{mm}/{dd}/{slug}` (chosen in settings; default `/{section}/{slug}`),
  with a 301 redirect if the section/slug changes.
- Body: a "Read also" insert (choose an article), embeds (YouTube, X/Twitter, Instagram) through safe blocks (an iframe
  whitelist), images from media.
- Revisions: every save creates a revision (max. N per article, default 30); compare & restore.
- Edit lock: when an article was opened by someone else within the last 2 minutes, a warning + take over is shown.
- Scheduled: not a stored status — a `terbit` article with a future `diterbitkan_at`; it goes live automatically when the time arrives
  (the public query `status = terbit AND diterbitkan_at <= now`), without depending on cron.

## 5. Editorial workflow

| From → to | Who |
|---|---|
| draft → review | the owner (writer/contributor) |
| review → draft (return + note) | editor, editor-in-chief |
| draft/review → published / scheduled | editor, editor-in-chief; a writer if `news.redaksi.terbit_sendiri` |
| published → archive / draft (take down) | editor, editor-in-chief |
| delete (soft delete, trash for 30 days) | the owner for drafts; editor and above for all |

Editorial notes per article (internal, not shown publicly). The core audit records status changes.

## 6. Taxonomy & authors

- **Sections (rubrik)**: name, slug, parent (2 levels), description, colour, order, shown in the menu, active.
- **Tags**: name, slug; merged & cleaned up (those without articles).
- **Topics**: title, slug, description, cover image, active, order; an article can belong to many topics.
- **Author profile**: 1–1 with an admin user (`news_authors`): display name, slug, photo, bio, social links,
  shown on the newsroom page.

## 7. Comments

- Form: name, email (not shown), body; 1-level replies; plain text (no HTML, links are made inactive
  or `rel="nofollow ugc"`).
- Setting modes: `nonaktif` (off) | `moderasi` (moderation; default: everything held first) | `langsung` (published immediately, except banned words).
- Anti-spam: a honeypot, a rate limit per IP, a banned-word list, mark as spam, block an email/IP.
- Bulk moderation (approve, spam, delete); a moderator notification for new comments.
- Personal data: the email & IP are stored for moderation; automatically deleted for spam comments > 30 days.

## 8. Ads

- Fixed slots known to themes: `header`, `sidebar`, `dalam_artikel` (in-article, after the Nth paragraph), `bawah_artikel` (below the article),
  `beranda_tengah` (home middle), `sticky_bawah` (bottom sticky).
- An ad: name, slot, type `gambar` (image: a desktop + mobile image, link, open in a new tab) or `kode` (raw HTML/JS —
  super-admin only, because it can carry scripts), start/end, priority, active.
- Several ads in one slot → rotated (random weighted by priority).
- Count views (aggregated per day) and clicks (through `/iklan/{id}/klik` then redirected; `rel="sponsored"`).

## 9. Reading statistics

- A per-article counter through a light request after the page loads (it does not block page caching);
  unique per visitor per day (a cookie/IP+UA hash, without storing the raw IP); bot user agents are ignored.
- A daily aggregate `news_article_views (article_id, tanggal, jumlah)` + the total on the article.
- Most read: calculated from the 1/7/30-day aggregates, cached.
- Showing the read count publicly is optional (a setting).

## 10. Static pages

- A page: title, slug, body (Tiptap), theme layout (spec 05), shown in the footer menu, active.
- The installer creates: About Us, Newsroom (an automatic list of authors), Cyber Media Guidelines, Contact (a form that emails
  the newsroom with a honeypot + rate limit), Privacy Policy.

## 11. Frontend & themes

- The `themes/theme-berita/` package contains `portal` (dense, many sections — like a national portal), `magazine`
  (large images, editorial typography), `minimal` (clean, one column, fast). Presentation-only (spec 05).
- Pages: home (headline, breaking ticker, latest, a block per section, most read, editor's picks, topics), section,
  tag, topic, author, article detail, search, date index, static pages, contact.
- A theme receives ready-to-use data (a view model) — it does not query itself; the contract is in the theme README.
- Fast display: `loading="lazy"` images + WebP sizes from module-media, public page caching for guests
  (cleared when an article changes).
- The attribution footer comes from core (not removed/obscured).

## 12. Notifications

- Editor/editor-in-chief: an article sent to review; new comments awaiting moderation (a summary, not per comment).
- Writer: an article published, returned (with a note), scheduled.
- Email (core SMTP) + core in-app notifications.

## 13. Settings → News

Media identity (name, tagline, newsroom address, phone, email, name for Google News), article URL format,
articles per page, writers may publish on their own, comments (mode, close after N days, banned words),
show the read count, revision limit, ad position in the article (the Nth paragraph), which share buttons are shown.

## 14. Installer & demo data

Installer steps: media identity + theme choice, demo data (sections, tags, topics, 3 authors, about 30 articles
with GD-generated images, comments, sample ads, static pages) that can be deleted (spec 07).

## 15. Default decisions (need confirmation)

1. The domain code lives in the app (`App\News`, tables `news_`, permissions `news.*`), not a module.
2. Article content is **single language** (the site's default language); the interface stays id/en/ar. Article translation is outside the MVP.
3. **Built-in** comments with moderation, no reader accounts (no Disqus/third-party service).
4. **Built-in** ads (an image banner + HTML code for super-admin only).
5. Newsroom roles: `pemimpin-redaksi`, `editor`, `penulis`, `kontributor`, `iklan`.
6. RSS + the Google News sitemap are in the MVP; AMP is outside the MVP.
7. Bundled themes: `portal`, `magazine`, `minimal`.
8. The default article URL `/{section}/{slug}`.

## 16. Build order

1. The `apps/app-berita` skeleton (copy the app-ecommerce pattern: core, modules, CI matrix, split) + roles & settings.
2. Taxonomy (sections, tags, topics) + author profiles.
3. Articles (editor, media, gallery/video, revisions, edit lock, scheduling) + the editorial workflow & notifications.
4. The fallback frontend (home, section, tag, topic, author, article, search, index) + static pages & contact
   + SEO (meta, JSON-LD, sitemap, Google News sitemap, RSS).
5. Reading statistics + most read + the newsroom dashboard.
6. Comments + moderation.
7. Ads.
8. Reports.
9. The `portal`/`magazine`/`minimal` themes + installer & demo data.
10. Release `app-berita-v1.0.0`.

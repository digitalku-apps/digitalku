# News Portal guide

This guide is for newsroom teams using the **News Portal** app: editor-in-chief, editors, writers, contributors,
ad managers, and admins. It covers how to use the app, not how to develop it.

What is the same in every app (signing in, 2FA, profile, users, roles & permissions, general settings, themes, media, backup,
updates, system health, demo data) is in the [General admin guide](00-general-admin.md). Read that guide first.

![Newsroom dashboard](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-dasbor.png)

---

## Contents

1. [Introduction](#1-introduction)
2. [Built-in roles](#2-built-in-roles)
3. [Getting started](#3-getting-started)
4. [Guide per menu](#4-guide-per-menu)
5. [Main workflows](#5-main-workflows)
6. [The reader side of the site](#6-the-reader-side-of-the-site)
7. [Settings → News](#7-settings--news)
8. [Notifications](#8-notifications)
9. [FAQ & common problems](#9-faq--common-problems)

---

## 1. Introduction

The News Portal is an online-media app for small to medium newsrooms. It contains:

- **Writing with an editorial workflow**: writers write drafts and send them to an editor, and the editor publishes or
  returns them with a note. Articles can be scheduled.
- **Content organisation**: sections (two levels), tags, topics (special coverage), and author profiles.
- **Markers**: headline, breaking news, editor's pick, and articles pinned in a section.
- **Reader comments** without accounts, with moderation and sender blocking.
- **Ads** in the theme's fixed slots, with a display schedule, priority, and impression and click counts.
- **Reading statistics** and **Newsroom reports** that can be exported to Excel.
- **News SEO**: RSS, a Google News sitemap, and article structured data.

The app's menus are in the admin sidebar in three groups:

| Group | Menus |
|---|---|
| **News** | Articles, Sections, Tags, Topics, Authors, Comments |
| **Site** | Pages, Ads |
| **News reports** | Newsroom reports |

The app-specific settings are in **System → Settings → News** (see [section 7](#7-settings--news)).

---

## 2. Built-in roles

The app comes with five newsroom roles. **Super Admin** and **Admin** (from core) have all news permissions. Each role's permissions
can be changed in **System → Roles & Permissions** (see the [General admin guide](00-general-admin.md)).

| Role | Can do |
|---|---|
| **Editor in chief** | All news features: all articles, publishing, markers, sections/tags/topics, authors, comments, pages, ads, reports & export, and **Settings → News** |
| **Editor** | View, edit, publish, unpublish and archive **all** articles; set markers; export the article list; manage tags and topics; view sections and the author list; moderate & block comments |
| **Writer** | Write and edit **their own** articles, send them to an editor, delete their own drafts, add new tags. Can publish on their own **only if** the setting *Writers may publish on their own* is turned on |
| **Contributor** | Write their own drafts and send them to an editor. Cannot publish, cannot add new tags, and cannot edit an article after it is published |
| **Ad manager** | Manage ads (image banners), and view and export ad reports only |

Important details of the app's rules:

| Rule | Explanation |
|---|---|
| Article ownership | Without the *all articles* permission, a user only sees articles whose author is themselves. This applies to writers and contributors |
| Editing after publishing | Writers/contributors can edit their articles while they are **Draft** or **Awaiting review**. After publishing, an article is read-only (except for writers who may publish on their own) |
| Deleting | Writers/contributors can only delete their own **drafts**. Editors and above can delete all articles |
| Markers | Headline, Breaking news, Editor's pick and Pin in section only appear for editors, the editor in chief and admins |
| HTML-code ads | Only the **Super Admin** can create, open, edit or delete ads of the HTML code type, because that code can contain scripts. The editor in chief and ad managers can only use image banners |
| Own author profile | The editor in chief, editors, writers and contributors can fill in their own author profile on the **Profile** page |
| Dashboard widgets | The newsroom widgets on the Dashboard only appear for users who can see all articles (editors and above) |

> An account only needs one newsroom role. Create the account in **System → Users**, then choose its role.

---

## 3. Getting started

### During installation

During installation, the installer shows the **Publication identity** step with: Tagline, Newsroom address, Newsroom phone,
Newsroom email (the destination of messages from the Contact page), Name in Google News, and the **Site theme** (Portal, Magazine, Minimal, Pulse, Harian, Sorot,
Ledger, Arena or Lokal). All of these can be changed later. If you choose demo data, the app fills in sample sections, tags,
topics, three demo authors, articles with images, comments, two sample ads, and several pages. Remove the demo data
when you have finished trying things out (see the [General admin guide](00-general-admin.md)).

### Setup order after installation

Work through these in order; each step is used by the next.

| No | Step | Where |
|---|---|---|
| 1 | Fill in the publication name, address, phone and newsroom email | **Settings → General → Identity** |
| 2 | Fill in the tagline and the name in Google News | **Settings → News → Publication** |
| 3 | Set the logo and primary colour | **Settings → Branding** |
| 4 | Set the newsroom rules, comments and ad positions | **Settings → News** |
| 5 | Create sections (and sub-sections if needed) | **News → Sections** |
| 6 | Create the commonly used tags (optional; tags can also be created while writing) | **News → Tags** |
| 7 | Create special-coverage topics (optional) | **News → Topics** |
| 8 | Create the newsroom team's accounts and give them roles | **System → Users** |
| 9 | Create an author profile for each account that writes | **News → Authors** |
| 10 | Create static pages: About Us, Newsroom, Cyber Media Guidelines, Privacy Policy | **Site → Pages** |
| 11 | Choose the theme and set its options | **Settings → Appearance → Theme** |
| 12 | Set up email (SMTP) so notifications and the Contact form are delivered | **Settings → Email** |

### About the site menus

This app has no separate menu-management page. The site menus are built automatically from:

- **The top menu (section navigation)**: sections that are **Active** and **Show in menu**, ordered by the **Order** column.
  Sub-sections appear as child menus.
- **The bottom menu (footer)**: pages that are **Published** and **Show in footer menu**, ordered by **Order**,
  plus the Index, Contact the newsroom and RSS links from the theme.

---

## 4. Guide per menu

Every admin table has a search box, filters, a column picker and, when permitted, an **Export** button. The add/edit forms
of master data (sections, tags, topics, authors, pages, ads) open as a panel on the right. The **Help** button
(the question-mark icon in the top bar) highlights an explanation of each part of the page.

### 4.1 Articles

**News → Articles** contains all writings with their statuses.

![Article list](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-artikel.png)

**The article list**

- Columns: Title, Section, Author, Status, Publication time, Views. A ★ means a headline; a red *Breaking news*
  label means a breaking article.
- Filters: Status (Draft, Awaiting review, Scheduled, Published, Archived), Section, Headline, Breaking news, and Publication time
  (in the advanced **Filters**).
- Click the title or the pencil icon to open the editor. The trash icon moves the article to the trash.
- The **Export** button appears for those with the article-export permission (editors and above).

**Article statuses**

| Status | Meaning |
|---|---|
| **Draft** | Still being written, not yet on the site |
| **Awaiting review** | Sent to an editor |
| **Scheduled** | Published with a publication time in the future; it goes live automatically when the time comes |
| **Published** | Live on the site |
| **Archived** | No longer shown on the site |

#### Writing an article

1. Click **Write article**.
2. Fill in the **Content** tab:
   - **Article type**: *News* (standard), *Photo* (gallery) or *Video*.
   - **Title** (required) and **Section** (required, the main section).
   - **Summary**: one or two sentences for article lists and the search-engine description.
   - For the **Video** type: fill in the **Video URL** (required, an `https` YouTube or Vimeo link).
   - For the **Photo** type: fill in the **Photo gallery** (see below).
   - **Article body** in the text editor.
3. The **Image** tab: **Main image** (upload or choose from media, max. 4 MB; a 16:9 ratio and a minimum width of 1200 px
   are recommended), **Image caption** and **Photo credit** (e.g. *ANTARA/Photographer Name*).
4. The **Classification** tab:
   - **Extra sections**: the article also appears in these sections besides the main one.
   - **Tags** (choose existing ones) and **New tags** (type, separated by commas; a tag whose name already exists is reused).
     The New tags field only appears for those who may add tags (not contributors).
   - **Topics**: an article can belong to several topics.
   - **Author**: only appears for editors and above, to set the article's author.
   - **Guest byline**: for outside submissions; this name replaces the author's name on the article.
   - **Dateline**: the location of the event, e.g. *JAKARTA*. Shown in bold at the start of the first paragraph.
   - **Source** and **Source URL**.
5. The **SEO & options** tab:
   - **SEO title**: the title for search engines and social media (leave empty to use the article title).
   - **Slug**: the URL part. Leave empty to generate it from the title. Lowercase letters, digits and hyphens only.
   - **Publication time**: only appears for those who may publish (see [scheduling](#52-scheduling-an-article)).
   - **Comments open** and **Hide from search engines** (noindex; the article can still be opened through its link).
   - Markers (editors and above): **Headline**, **Breaking news**, **Editor's pick**, **Pin in section**.
6. Click **Save** in the **Status & publishing** panel (right). A new article is saved as a **Draft**.

#### The Status & publishing panel

The right-hand panel of the editor shows Status, Author, Publication time, Editor and Updated, plus buttons that match
your permissions and the article's status:

| Button | Appears when | What it does |
|---|---|---|
| **Save** | You may edit the article | Saves without changing the status |
| **Send to editor** | Status Draft (or a new article) | Saves, then changes the status to Awaiting review and notifies the editors |
| **Publish** | You may publish | Saves, then publishes now, or schedules if the Publication time is set to a future time |
| **Save & update** | The article is already published | Saves changes to an article that is live |
| **Unpublish** | The article is published and you may publish | The article comes off the site and goes back to Draft |
| **Archive** | The article is published, for editors and above | The article is no longer shown on the site |
| **View on site** / **Preview** | The article is saved | Opens the article on the site. An article that is not yet live opens as a preview visible only to the newsroom |

If you open an article you may not change (e.g. your own article that is already published), the message
*"You can only read this article. Ask an editor if changes are needed."* appears and the save button is not shown.

#### Photo gallery (Photo type)

1. Choose **Article type** = *Photo*. The **Photo gallery** field appears in the Content tab.
2. Click **Add photo**, then choose an image from the Media library.
3. Fill in the **Photo caption** for each photo.
4. Set the order with the up/down arrow buttons; delete with the trash icon.

A gallery holds at most 60 photos. The Add photo button uses the Media library, so the Media module must be active.

#### Newsroom notes

The **Newsroom notes** card holds internal notes (not shown on the site). Write in the note box then click
**Add note**. Every status change is also recorded automatically (e.g. *Status: Draft → Awaiting review*). Return
notes from an editor have a yellow background.

#### Revision history

- Every time the article is saved and something changed, the app creates a new revision. The **Revision history** card shows the
  time, the name of the person who saved, and the title of each revision; the top revision is marked **Current**.
- Click **Restore** on an older revision to return the article content to that revision. The current content stays in the
  history, and the restore itself becomes a new revision.
- What is restored: title, body, type, summary, image, gallery, video, dateline, source, sections, tags, topics,
  author, byline, markers and options. An old slug is not restored if another article already uses it. The publication time and
  status do not change.
- The number of revisions per article is limited by the **Revision limit per article** setting (default 30); the oldest revisions are
  deleted automatically.

#### Edit lock

So that two people do not overwrite each other:

- When you open an article, the app records you as the active editor. While the editor page is open, that record
  is refreshed every minute.
- If someone else opens the same article within 2 minutes of your last activity, they see the warning
  *"[name] is editing this article. Changes may overwrite each other."* with a **Take over** button.
- This warning does not lock the save button. Agree with your colleague first before pressing **Take over** or
  saving.

#### Markers: headline, breaking news, editor's pick, pin

| Marker | Shown on the site |
|---|---|
| **Headline** | The home page's main slider/block (the 5 latest headline articles) |
| **Breaking news** | The scrolling ticker at the top of the site. Only breaking articles published in the **last 48 hours**, at most 5 |
| **Editor's pick** | The *Editor's picks* block on the home page (the latest 4) |
| **Pin in section** | At the very top of that article's section page |

Markers can only be changed by editors, the editor in chief and admins. When a writer saves an article, the markers an
editor already set do not change.

#### Slug and old addresses

- If the slug is changed after the article is published, the old address is redirected to the new one automatically.
- The slug must be unique. A slug that another article has used (including articles in the trash) is rejected with the message
  *"This slug is already used by another article."*

**Tips**
- Fill in the **Summary** and **Main image**; both are used in news cards, social media and Google.
- Use **Preview** to check the look before publishing.
- Save as often as possible; revisions can be restored if you make a mistake.

### 4.2 Sections

**News → Sections**: dividing the news by field (e.g. National, Economy), at most two levels.

**Adding a section**
1. Click **Add section**.
2. Fill in the **Section name**. Choose a **Parent section** if this is a sub-section (leave empty for a main section).
3. The **Slug** can be left empty (generated from the name).
4. Fill in the **Description**, **Colour** (the section label colour on the site) and **Order**.
5. Set **Show in menu** and **Active**, then save.

**Important rules**
- Only two levels: the parent must be a main section, and a section that already has sub-sections cannot become a
  sub-section.
- A section that still has sub-sections cannot be deleted. Move or delete the sub-sections first.
- Some slugs are reserved for the site's fixed addresses and cannot be used by a section, including: `berita`, `cari`,
  `halaman`, `iklan`, `indeks`, `kontak`, `penulis`, `rss`, `tag`, `topik`, `admin`, `api`, `sitemap`, `feed`, and
  language codes (e.g. `id`, `en`, `ar`).
- An **inactive** section is not shown in the menu and its page cannot be opened.
- A main section's page also shows articles from its sub-sections.
- The home page shows blocks for at most 6 main sections that are active and shown in the menu (in order).

### 4.3 Tags

**News → Tags**: free keywords across sections.

1. Click **Add tag**, fill in the **Tag name** (unique) and **Slug** (may be empty), then save.
2. To rename, search for the tag then click the pencil icon (**Edit record**).

Writers can also create tags directly from the **New tags** field while writing. Writers can only add tags, not
change or delete them; editors and above can do everything.

### 4.4 Topics

**News → Topics**: special coverage that gathers articles on one page with a cover.

1. Click **Add topic**.
2. Fill in the **Topic title**, **Slug** (may be empty), **Description**, **Cover image** (max. 2 MB; shown on the topic
   page and the topic block on the home page), **Order** and **Active**.
3. Put articles into the topic from the article editor (Classification tab → **Topics**).

An inactive topic is not shown on the site. The home page shows the top 4 active topics in order.

### 4.5 Authors

**News → Authors**: public profiles shown in article bylines and on the newsroom page.

1. Click **Add author profile**.
2. Choose the **User account** (an account has only one author profile).
3. Fill in the **Display name** (the name in the byline), **Photo** (max. 1 MB), **Short bio**, the **Website** link,
   **X (Twitter)**, **Facebook**, **Instagram**, **LinkedIn**, **Slug** and **Position**.
4. Set the **Order on the newsroom page** (a small number is shown first) and **Show on the newsroom page**, then save.

Authors can edit their own profile on the **Profile** page (the account menu at the top right), in the **Author profile** card:
display name, photo, bio and social links. If the profile does not exist yet, saving this card creates it.

**Important rules**
- An article's byline uses this order: Guest byline → the author profile's Display name → the account name.
- An author page on the site (`/penulis/slug`) only exists for accounts that have an author profile, and only contains
  their articles that do not use a guest byline.

### 4.6 Comments & moderation

**News → Comments** (editors, the editor in chief, admins).

- Comments with the status **Pending** are shown at the top. Each row contains the name, email, IP, text and the article
  (click the article title to open it on the site). Replies are labelled *replying to [name]*.
- Filters: Status (**Pending**, **Visible**, **Spam**) and Time.

| Row action | What it does |
|---|---|
| **Approve** | The comment appears on the site |
| **Mark as spam** | The comment is hidden as spam |
| **Block email** / **Block IP** | All comments from that email/IP are marked spam, and its new comments go straight to spam |
| **Delete** | Deletes the comment together with its replies |

Tick several rows to **Approve**, **Mark as spam** or **Delete** at once.

The **Blocked senders** section below the table lists the blocked emails/IPs. Click **Unblock** if it was a mistake
(old comments already marked as spam do not automatically become visible again; approve them manually if needed).

**Important rules**
- Spam comments are deleted automatically after 30 days (together with their email and IP). This needs cron/the scheduler to be running.
- Comments from a signed-in newsroom account with the moderation permission appear immediately, and are labelled
  **Newsroom** on the site.

### 4.7 Ads

**Site → Ads** (editor in chief, ad managers, admins).

**Ad slots** (fixed positions in the theme):

| Slot | Position |
|---|---|
| **Header** | The top of the site |
| **Sidebar** | The side column |
| **Inside article** | Inserted into the article body after the Nth paragraph (see [Settings → Ads](#the-ads-card)) |
| **Below article** | After the article body |
| **Home middle** | The middle of the home page |
| **Sticky bottom** | Stuck to the bottom of the screen; readers can close it |

All three bundled themes provide every slot.

**Placing an image banner ad**
1. Click **Add ad**.
2. Fill in the **Ad name**, choose the **Slot**, and **Type** = *Image banner*.
3. Upload the **Image (desktop)** (required; JPG/PNG/WebP, max. 2 MB) and, if available, the **Image (mobile)** for narrow screens.
4. Fill in the **Target link** (`http`/`https`) and set **Open in new tab**.
5. Set **Starts** and **Ends** (leave empty for no limit).
6. Fill in the **Priority** 1–10 (default 5) and turn on **Active**, then save.

**Important rules**
- When several ads are active in the same slot, each page load shows one ad in random rotation;
  the higher the priority, the more often it appears.
- The **Status** in the table: **Running**, **Scheduled** (the start time has not been reached), **Ended** (past the end time),
  **Disabled** (Active turned off).
- **Impressions** are counted each time an ad is shown; **Clicks** are counted when a reader clicks the banner (only if the Target link
  is filled in). Robot/bot visits are not counted. **CTR** = clicks ÷ impressions.
- The ads table shows total impressions, clicks and CTR since the ad was created. For figures per period, open
  **Newsroom reports → Ads**.
- The **HTML code** type (code from an ad network) is only available to the Super Admin. Other users do not see the
  edit/delete buttons on code-type ads.
- Deleting an ad also deletes its statistics.

### 4.8 Pages

**Site → Pages**: fixed pages such as About Us, Newsroom, Cyber Media Guidelines and Privacy Policy.

1. Click **Add page**.
2. Fill in the **Title**, **Slug** (may be empty) and **Content**.
3. **Layout**: a choice of layouts from the active theme (leave empty for the default).
4. Set **Order**, **Show the newsroom staff** (the list of authors marked *Show on the newsroom page* appears below the
   content — suitable for the Newsroom page), **Show in footer menu** and **Published**, then save.
5. The **View on site** action on a table row opens the page on the site.

A page whose **Published** is turned off cannot be opened by visitors. You do not need to create a **Contact** page: the address
`/kontak` is provided by the app (see [section 6](#6-the-reader-side-of-the-site)).

### 4.9 Newsroom reports

**News reports → Newsroom reports**.

![Newsroom reports](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/admin-laporan.png)

1. Choose the period with **From** and **To**, or the quick buttons **Today**, **7 days**, **30 days** (default),
   **This month**, **Last month**. The period is at most about one year.
2. Choose a tab:

| Tab | Contents |
|---|---|
| **Summary** | The cards Articles published, Readers, Comments, Ad clicks (out of impressions), and the chart *Readers & published articles per day* |
| **By author** | Articles published, readers and visible comments per author |
| **By section** | Articles published and readers by main section |
| **Most read** | The articles with the most readers in the period (max. 50) |
| **Ads** | Impressions, clicks and CTR of each ad in the period |

3. Click **Export XLSX** to download the tab that is currently open as an Excel file.

**Important rules**
- Ad managers only see the **Ads** tab. Editors do not get this menu by default.
- The **Export XLSX** button is only for those with the report-export permission (editor in chief, ad manager, admin).
- All figures are counted per day according to the site's time zone.

### 4.10 Dashboard widgets

Editors and above see the following widgets on the **Dashboard**:

- **Newsroom**: Published today, Awaiting review (click to open the list of articles waiting), Comments waiting
  (click to open moderation), Readers today, and the 7-day Readers figure. The **Open articles** link opens the
  article list.
- **Most read (7 days)**: the five most-read articles.
- **Output per author (30 days)**: the number of published articles per author.

---

## 5. Main workflows

### 5.1 From draft to published

```mermaid
flowchart LR
    A[Draft] -->|Send to editor| B[Awaiting review]
    B -->|Return to writer + note| A
    B -->|Publish| C[Published]
    A -->|Publish| C
    C -->|Unpublish| A
    C -->|Archive| D[Archived]
    D -->|Publish| C
```

**Writer / contributor**
1. **Write article**, complete the Content, Image and Classification tabs, then **Save**.
2. Check it with **Preview**.
3. Click **Send to editor**. The status becomes **Awaiting review**; every user who may publish gets the
   notification *Article awaiting review*.
4. While waiting, you can still edit and **Save**.

**Editor / editor in chief**
1. Open **Dashboard → Awaiting review** or filter the article list with Status = *Awaiting review*.
2. Open the article, edit it if needed, and set markers in the **SEO & options** tab.
3. Choose one:
   - **Publish**: the article goes live now (or is scheduled). Your name is recorded as the Editor. The writer gets the
     notification *Article published*.
   - **Return to writer**: write the reason in the **Newsroom notes** box (required), then click
     **Return to writer**. The status goes back to **Draft** and the writer gets a notification containing that note.

**If returned**: the writer reads the note (with a yellow background) in the Newsroom notes card, fixes the article,
then presses **Send to editor** again.

**Writers who may publish on their own**: when the setting *Writers may publish on their own* is on, the Writer role
sees the **Publish** button and the **Publication time** field for their own articles, and can still edit them after
publishing. Contributors can never publish.

**After publishing**
- Changes are saved with **Save & update**. The publication time does not change unless you change the Publication time field.
- **Unpublish** takes the article down to Draft; **Archive** hides it as Archived.
- The site shows the note *Updated [time]* if the article was changed more than 10 minutes after publishing.

### 5.2 Scheduling an article

1. Open the article and go to the **SEO & options** tab.
2. Fill in the **Publication time** with a future date and time (in your time zone).
3. Click **Publish**. The message *"The article is scheduled to be published."* appears and the status becomes **Scheduled**.
4. The article goes live automatically when its time comes, without pressing anything. The writer gets the notification *Article
   scheduled* when it is scheduled.

Notes:
- The Publication time field is only saved through the **Publish**/**Save & update** buttons, not through **Save**.
- Leave the Publication time empty to publish now. A time in the past makes the article go live immediately with that date
  as its publication time.
- To cancel a schedule, open the scheduled article and click **Unpublish**.

### 5.3 Moderating comments

1. When a new comment is held, moderators get the notification *Comments awaiting moderation* (a summary of the
   count, at most once an hour).
2. Open **News → Comments** (or the **Comments waiting** card on the Dashboard).
3. Read the top comment (status Pending).
4. **Approve** the suitable ones, **Mark as spam** the unsuitable ones, or **Delete**. Tick several rows for bulk actions.
5. For senders who keep sending spam, use **Block email** or **Block IP**.

When a comment appears immediately and when it is held:

| Condition | Result |
|---|---|
| The sender's email/IP is blocked | Goes to **Spam** without telling the sender |
| Sent by a newsroom account with the moderation permission | **Visible** immediately |
| The *Show instantly* mode and no banned words | **Visible** immediately |
| The *Show instantly* mode but it contains banned words | **Pending** |
| The *Moderate first* mode | **Pending** |

### 5.4 Placing and monitoring ads

1. Prepare the banner image to fit the slot (e.g. a wide version for Header and a small version for phones).
2. **Site → Ads → Add ad**, fill it in following [section 4.7](#47-ads), and set Starts/Ends according to the contract.
3. Open the site to make sure the ad appears in its slot (status **Running**).
4. For the **Inside article** slot, make sure the **In-article ad after paragraph** setting is not 0.
5. Monitor the figures in **Newsroom reports → Ads** for the contract period, then **Export XLSX** for a report to the
   advertiser.
6. After the contract ends, the ad becomes **Ended** by itself; turn off **Active** or delete it if it is no longer
   used (deleting also deletes its statistics).

---

## 6. The reader side of the site

![Site home page](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/home.png)

| Page | Address | Contents |
|---|---|---|
| **Home** | `/` | Headlines, Latest (12), a block per section (4 articles per section), Most read, Editor's picks, Featured topics, the breaking-news ticker |
| **Section** | `/section-slug` | That section's articles, its sub-sections, and articles that use it as an extra section; pinned articles at the very top |
| **Article** | `/section-slug/article-slug` or `/berita/yyyy/mm/dd/article-slug` (according to the setting) | Title, image/gallery/video, body, source, tags, topics, author profile, share buttons, Related news, comments |
| **Search** | `/cari?q=word` | Searches article titles and summaries (at least 2 letters) |
| **Index** | `/indeks` | A list of news per date, filterable by section; *Previous day* / *Next day* buttons |
| **Author** | `/penulis/slug` | The author's profile and articles |
| **Tag** | `/tag/slug` | Articles with that tag |
| **Topic** | `/topik/slug` | The topic page with cover, description and its articles |
| **Static page** | `/halaman/slug` | The page content (and the newsroom staff if enabled) |
| **Contact the newsroom** | `/kontak` | The newsroom's address, phone, email and a *Send message* form |
| **RSS** | `/rss` and `/rss/section-slug` | The 30 latest articles (all or per main section) |
| **Google News sitemap** | `/sitemap-news.xml` | Articles published in the last 48 hours (max. 1000) |

![Article page](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/artikel.png)

Good to know:

- **The article page**
  - Share buttons: WhatsApp, Facebook, X, Telegram, Email.
  - **Related news**: the 4 latest articles from the same main section.
  - **Most read**: the 5 most-read articles in 7 days (refreshed every few minutes); if there is too little data, it is topped up with
    the latest articles.
  - The view count is shown when the **Show view count** setting is on.
  - Old addresses (an old slug or an old URL format) are redirected automatically to the right address.
- The **view count** is counted once per visitor per article per day, after the page has finished loading. Search-engine
  robots and social-media link previews are not counted. Visitor IPs are not stored.
- **Comments**: readers fill in Name, Email (not shown) and Comment (3–3,000 characters), can choose
  **Reply to** a comment that is already visible (replies are one level deep), then **Post comment**. Comments are plain text.
  A visitor is limited to 5 submissions per 10 minutes. A comment cannot be posted when the comment mode is *Disabled*,
  **Comments open** on the article is turned off, or the article has passed its closing day limit; the message
  *"Comments on this article are closed."* appears.
- The **Contact form** sends email to the address in **Settings → General → Identity → Email** and needs working SMTP.
  If the email is not filled in, the form shows *"The contact form cannot be used yet: the newsroom email has not been set."*
  The limit is 5 submissions per 10 minutes.
- A **noindex article** (*Hide from search engines*) is not included in RSS, the sitemap or the Google News sitemap.
- The **Google News sitemap** uses the **Name in Google News** (or the site name) and is also off if site indexing
  is turned off in **Settings → SEO**. The general sitemap contains articles, sections, topics, authors and pages.
- **Language**: an article's content is in one language. The site interface follows the active language.

![Phone view](https://raw.githubusercontent.com/digitalku-apps/app-berita/main/docs/screenshots/mobile.png)

### Theme choices

Change the theme in **Settings → Appearance → Theme** (see the [General admin guide](00-general-admin.md)). The content does not change
when the theme is switched.

| Theme | Style |
|---|---|
| **Portal** | A classic news portal: date bar, brand-coloured section menu, breaking-news ticker, big headline, most-read column on the side |
| **Magazine** | An editorial magazine: a centred serif masthead, a mosaic of large photos with the headline over the picture, a three-column grid |
| **Minimal** | Text first: one narrow column, a text menu, headline lists instead of photo grids, fast to read on phones |
| **Pulse** | A digital newsroom: dark header, pulsing ticker, the latest stories as a timeline with the time up front |
| **Harian** | A daily newspaper: centred nameplate, three-column front page, sections as ruled columns |
| **Sorot** | Photo-led: a wide hero with the headline on the picture, a wall of tall photo cards |
| **Ledger** | Business & finance: a three-column board, serif headlines, a dark ticker; navy and emerald |
| **Arena** | Sports: a blue header, a numbered scoreboard strip of top stories, section headings on an orange ribbon |
| **Lokal** | Regional & community news: a warm feel, a pill-shaped section menu, sections on softly tinted panels |

Options shared by all three themes (the **Theme options** card):

| Option | Meaning |
|---|---|
| **Show today's date** | Shows the date at the top of the site |
| **Show the breaking-news ticker** (in Minimal: *Show breaking news*) | Shows the row of breaking news |
| **About the publication (footer)** | A short sentence in the footer; leave empty to use the tagline |

---

## 7. Settings → News

Open **System → Settings**, the **News** tab (editor in chief and admin). Each card is saved on its own.
The publication name, address and newsroom contacts are set in **General → Identity**, not here.

### The Publication card

| Field | Meaning |
|---|---|
| **Tagline** | A short sentence under the publication name and in the footer. Can be filled in per language |
| **Name in Google News** | The publication name in the Google News sitemap. Leave empty to use the site name |

### The Newsroom card

| Field | Default | Meaning |
|---|---|---|
| **Writers may publish on their own** | Off | When off, a writer's article must be approved by an editor before publishing. When on, the Writer role can publish, schedule and unpublish their own articles |
| **Article URL format** | `/{section}/{slug}` | The other choice: `/berita/{yyyy}/{mm}/{dd}/{slug}`. Changing the format does not break old links: the old address is redirected to the new one |
| **Articles per page** | 12 | The number of articles per page in section, tag, topic, author and search lists (4–60). The Index is always 30 per page |
| **Show view count** | Off | The reader count is shown on the article page and news cards |
| **Revision limit per article** | 30 | 1–200. The oldest revisions are deleted when the count goes over this limit |

### The Comments card

| Field | Default | Meaning |
|---|---|---|
| **Comment mode** | Moderate first | **Disabled**: comments are not shown and cannot be posted. **Moderate first**: all comments are held until approved. **Show instantly**: shown at once unless they contain banned words |
| **Close comments after (days)** | 0 | New comments are rejected after this many days since the article was published. 0 = never closed |
| **Banned words** | empty | One word/phrase per line or separated by commas. A comment containing them is always held (matched as whole words, case-insensitive) |

### The Ads card

| Field | Default | Meaning |
|---|---|---|
| **In-article ad after paragraph** | 3 | The position of the *Inside article* slot ad. 0 = do not insert an ad inside the body. Shorter articles get no insertion |

---

## 8. Notifications

Notifications appear on the admin bell and can be sent by email when SMTP is set up. Every user can choose their notification
channels (see the [General admin guide](00-general-admin.md)). The app's notification types are in the **News** group:

| Type | Recipients | When |
|---|---|---|
| **Article awaiting review** | Users who may publish (editors, editor in chief, admins), except the sender | An article is sent to an editor |
| **Article returned to the writer** | The article's writer | An editor returns the article; the note text is sent along |
| **Article published or scheduled** | The article's writer | Someone else publishes or schedules their article (not sent if the writer publishes on their own) |
| **Comments awaiting moderation** | Users who may moderate comments | A new comment is held. It contains the number of comments waiting; at most once an hour |

Click a notification to open the related article or moderation page. When a scheduled article actually goes live, there is
no extra notification.

---

## 9. FAQ & common problems

**The Publish button does not appear.**
Your role may not publish. Contributors never can; Writers only if **Settings → News →
Newsroom → Writers may publish on their own** is on. Use **Send to editor**.

**The Send to editor button does not appear.**
This button only exists for articles with the status **Draft**. An article that is already *Awaiting review* does not need to be sent again.

**I cannot edit my article that is already published.**
That is intentional: after publishing, changes by writers/contributors must go through an editor. Write the request in the
**Newsroom notes** or contact an editor.

**I cannot delete an article.**
Writers/contributors can only delete their own drafts. Other articles can only be deleted by editors and above.

**A deleted article — can it be restored?**
A deleted article is moved to the trash (it does not vanish from the database straight away), but the app does not yet provide a
page to restore it. Contact an admin; consider **Unpublish** or **Archive** if you only want to
hide the article.

**A scheduled article does not go live on time.**
Check the time zone in **Settings → General → Regional** and your profile's time zone. The publication time is entered in your
time zone. Going live does not depend on cron, but a page stored in the cache can take time before it
changes.

**Breaking news does not appear in the ticker.**
The ticker only shows breaking articles **published in the last 48 hours** (at most 5). Also check the theme option
*Show the breaking-news ticker*.

**I do not see the Headline/Breaking news toggles.**
Markers are only for editors, the editor in chief and admins.

**A warning "... is editing this article" appears.**
Someone else is (or was within the last 2 minutes) editing that article. Coordinate first. The **Take over** button
makes you the active editor, but it does not merge changes; whoever saves last overwrites.

**A section slug is rejected.**
That slug is reserved for site addresses (e.g. `berita`, `cari`, `tag`, `kontak`) or is a language code. Use another slug.

**A section cannot be deleted.**
The section still has sub-sections. Move or delete the sub-sections first. Note: when a section is deleted, articles
that used it lose their main section; their address switches to the date format and the editor will ask for a new section when the
article is saved again.

**Reader comments do not appear.**
In the *Moderate first* mode, comments wait for approval in **News → Comments**. Also check whether the comment
went to spam (the sender is blocked, or it hit a banned word in the *Show instantly* mode — the latter goes to
*Pending*).

**The comment/contact form rejects submissions.**
There is a limit of 5 submissions per 10 minutes per visitor. Try again later.

**Messages from the Contact page do not arrive.**
Make sure **Settings → General → Identity → Email** is filled in and the SMTP in **Settings → Email** has been tested.

**An ad does not appear.**
Check the status in the table: it must be **Running** (Active on, the start time has passed, the end time has not passed).
An image banner must have an Image (desktop). For the *Inside article* slot, the paragraph setting must be above 0 and
the article must have more paragraphs than that number.

**Ad clicks do not increase.**
A click is only counted if the **Target link** is filled in. Clicks and impressions from robots are not counted.

**I cannot open a particular ad.**
An ad of the **HTML code** type can only be opened by the Super Admin.

**Newsroom reports are not in my menu.**
By default this menu is for the editor in chief, admins and ad managers (the Ads tab only). Ask an admin to add the
*Reports* permission if needed.

**My author page does not exist.**
Create the author profile first (**News → Authors** by an admin/editor in chief, or the **Author profile** card on your
Profile page). Articles with a guest byline do not appear on the author page.

**An article does not appear in the Google News sitemap.**
This sitemap only contains articles published in the last 48 hours and not hidden from search engines.
Make sure site indexing is on in **Settings → SEO**.

**Photo gallery: the Add photo button does not react.**
This button uses the Media library. Make sure the Media module is active and the photo has been uploaded to Media.

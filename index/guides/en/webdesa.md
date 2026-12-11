# Village Website user guide

A guide to using the **Village Website** (Web Desa) app for village officials (village head, secretary, site operator, service
officers, news writers) and for citizens who use the village site.

The features that are the same in every app — signing in, 2FA, account profile, users, roles & permissions, general settings, themes,
media, import & export, backup, updates and system health — are in the [General admin guide](00-general-admin.md).
This guide does not repeat them.

![Village site home page](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/home.png)

## Contents

1. [Introduction](#1-introduction)
2. [Built-in roles](#2-built-in-roles)
3. [Getting started](#3-getting-started)
4. [Guide per menu](#4-guide-per-menu)
5. [Main workflows](#5-main-workflows)
6. [The citizen side of the site](#6-the-citizen-side-of-the-site)
7. [Village-specific settings](#7-village-specific-settings)
8. [Notifications](#8-notifications)
9. [Citizens' data privacy](#9-citizens-data-privacy)
10. [FAQ and common problems](#10-faq-and-common-problems)

---

## 1. Introduction

The Village Website is the official site of a village (desa) or urban ward (kelurahan) that is also an online service office. It contains:

- **The public site**: village profile, government, institutions, news, announcements, events, local potential, local businesses (UMKM), gallery,
  budget transparency (the village budget and public documents), population statistics, and contact.
- **Citizen services**: citizens request letters from home, follow their status, download finished letters,
  verify a letter's authenticity with a QR code, and submit complaints.
- **The village admin**: area data, officials, residents, letter types and their templates, processing letters through to a
  numbered PDF, responses to complaints, and service reports.

The admin is opened at `/admin`. The village-specific menus are in the **Village**, **Site**, **Transparency**,
**Services** and **Village reports** groups of the sidebar. The menus shown follow your role's permissions.

![Village admin dashboard](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-dasbor.png)

The dashboard shows two village-specific cards (according to permission):

- **Village services**: *Letters to process*, *Awaiting signature*, *New complaints*, and the number of *Residents*.
- **Site content**: *News published this month*, *News drafts*, *Upcoming events*, and the **Open news** link.

## 2. Built-in roles

The app installs five village roles. In addition there are the system roles **Admin** and **Super Admin**; both hold
all village permissions. Roles can be adjusted in **Roles & Permissions** (see the [General admin guide](00-general-admin.md)).

| Role | Who it is for | What it can do |
|---|---|---|
| **Village head** | The village head / lurah | See almost all data (areas, officials, institutions, all news, announcements, events, potential, local businesses, gallery, village budget, documents, residents, letters, letter types, complaints, pages). **Approve & sign letters**. See and export **Village reports**. Does not change content. |
| **Village secretary** | The secretary | **All village features**: content, government, transparency, residents (including export and import), letters (including approval), complaints, reports, and **Settings → Village**. |
| **Site operator** | The site manager | **Village profile**, areas, officials, institutions & boards, news (all writers, including publishing), news categories, announcements, events, potential, local businesses, gallery, public documents, pages. Does not handle the village budget, residents, letters or complaints. |
| **Service officer** | Counter staff | See areas; see, add, edit and **import** residents (cannot delete or export); see, create and **process** letters; see letter types; see and **respond to** complaints; see Village reports. |
| **News writer** | A news contributor | Write, edit and delete **their own news**; see news categories. Publishing only when allowed in the settings (see [§7](#7-village-specific-settings)). |

Good to know:

- The **Approve & sign** button appears for anyone with the letter-signing permission (village head,
  secretary, admin). The name, position and signature image on the PDF always belong to the official marked
  **Village head** in the Village officials menu, not to the person who pressed the button.
- The Village head role does **not** have permission to process letters, so it cannot refuse a letter. If the village head does not
  agree, ask an officer or the secretary to refuse it with a reason.
- Changing the theme and editing **General → Identity** (name, address, phone, office email) needs the
  system-settings permission, which by default only the Admin has.

## 3. Getting started

### During installation

The installer asks the **Village & look** step: type (Village/Ward), sub-district (kecamatan), regency/city, province,
office address, phone, office email (the destination of messages from the Contact page), the **name of the village head / lurah**, and the
**site theme** (Asri, Modern, Minimal, Pesisir, Tani or Wisata). The village head's name is immediately created as an official marked
*Village head* (position "Kepala Desa" or "Lurah") so letters can be signed. The installer can also fill in
demo data; how to remove it is in the general admin guide.

### Setup order after installation

Follow this order because some data depends on earlier data.

1. **Identity and administrative area.** The admin opens **Settings → General → Identity** (village name,
   address, phone, email), then **Settings → Village → Village profile** (sub-district, regency, province, village
   code, postal code, service hours). Upload the **Document logo** in **Settings → Branding → Logos & favicon** for the
   letterhead.
2. **Village profile** (menu *Village → Village profile*): welcome, history, vision, mission, area, boundaries, office
   photo, stamp image, map link.
3. **Areas** (*Village → Areas*): create the hamlets first, then the RW in each hamlet, then the RT in each RW.
4. **Village officials**: complete the village head's data (photo, NIP, **signature image**), then the other officials.
5. **Institutions** and **Institution boards**: BPD, LPM, PKK, Karang Taruna, and so on.
6. **Residents** (*Services → Residents*): import from Excel (see [§4.12](#412-residents)). The areas must already exist.
7. **Letter types** (*Services → Letter types*): review the eight built-in letter types and adjust the template, fields and
   requirements. Set the number format in **Settings → Village → Letter service**.
8. **News categories** (*Site → News categories*), for example Development, Health, Education.
9. **Pages** (*Site → Pages*): for example "About the site" and "Privacy policy"; tick *Show in menu*.
10. **Theme & theme options**: the Admin opens **Settings → Appearance → Theme**, presses **Preview**, then
    **Activate**. Theme options (banner title, banner image, the "About the village" footer text) are filled in on the
    **Theme options: …** card. See the [General admin guide](00-general-admin.md#7-themes--site-appearance).
11. Fill in the initial content (news, announcements, events, potential, local businesses, gallery, village budget, documents), then open the site
    and check every menu.

> Tip: the **Help** button (question-mark icon) in the top bar highlights and explains the important parts of every
> admin page.

## 4. Guide per menu

Most menus are a **table + a drawer on the right**. The general pattern:

1. Click the **Add …** button at the top right, fill in the form in the drawer, then **Save**.
2. To change data, click **Edit record** (pencil icon) on a table row.
3. To delete, click **Delete** and confirm. A "Delete this record? This action cannot be undone."
   message appears; data that is still in use cannot be deleted.
4. Tables can be searched, filtered (**Filters**), have their columns set (**Columns**) and be exported (**Export**) according to permission.

The **Slug** field (part of the page address) may be left empty; the slug is generated from the title or name.

### 4.1 Village profile

*Menu: Village → Village profile.* Can be opened by the Site operator, Secretary and Admin.

This page holds the text shown on the site's **Profile** and **Government** pages.

- **Profile texts**: *Village head's welcome* (shown on the home page and the Government page together with the village
  head's name & photo), *Village history*, *Vision*, *Mission*. Empty text is not displayed.
- **Geography**: *Area (ha)*, *Village office photo*, *Stamp image*, *North/South/East/West boundary*,
  *Map link (embed)*.

Important rules:

- The **map link** must be an *embed* link, from Google Maps (Share → Embed a map → copy the address
  in `src="…"`, which starts with `https://www.google.com/maps/embed?…`) or from OpenStreetMap
  (`https://www.openstreetmap.org/export/embed.html?…`). Other links are rejected.
- **Stamp image**: a PNG with a transparent background, max 1 MB, stored privately. This image is placed beside the
  signature on letter PDFs.
- The office photo also becomes the home page banner image when the theme option *Banner image* is left empty.

### 4.2 Areas

*Menu: Village → Areas.* The division of areas: hamlet (dusun), RW, RT. Used for residents' addresses and statistics per hamlet.

1. Click **Add area**.
2. Choose the **Level**: Hamlet, RW or RT.
3. For RW and RT, choose **Located in** (an RW is in a hamlet, an RT is in an RW).
4. Fill in the **Name** without the words "Dusun"/"RW"/"RT", e.g. "Krajan" or "01". Fill in *Head* and *Order*
   if needed.

Important rules:

- The level cannot be changed once the area has sub-areas.
- An area cannot be deleted while it still has sub-areas or is still used by resident data.

### 4.3 Village officials

*Menu: Village → Village officials.* The village head, secretary, section heads (kaur, kasi) and hamlet heads shown on the
Government page.

Fields: *Name* (with titles), *Position*, *Photo*, *Employee no. (NIP/NIPD)*, *Highest education*, *Took office*,
*Left office*, **Village head**, **Signature image**, *Order*, *Active*.

Important rules:

- Only **one** official can be marked **Village head**. Marking a new official automatically removes the mark
  from the old one.
- The official marked Village head **and active** becomes the letter signatory. If there is none, letters cannot be
  issued and the message "Mark the village head first in the Village officials menu" appears.
- **Signature image**: a PNG/JPG with a transparent background, max 1 MB, stored privately. It is only used when
  that official is the village head.
- Inactive officials are not shown on the site. A smaller *Order* is shown first.

### 4.4 Institutions and Institution boards

*Menu: Village → Institutions* and *Village → Institution boards.*

1. **Add institution**: *Institution name*, *Abbreviation*, *Slug*, *Institution profile*, *Logo*, *Order*, *Active*.
2. **Add board member**: choose the *Institution*, fill in *Name*, *Position*, *Order*, *Photo*.

Rule: deleting an institution also deletes all of its board members. The board list can be filtered per institution.

### 4.5 Village news and News categories

*Menu: Site → Village news* and *Site → News categories.*

Writing news:

1. Click **Write news**.
2. Fill in *Title*, *Category*, *Summary* (leave empty to take it from the start of the body), *Body*, *Main image*
   (max 3 MB, can be chosen from the media library), and *Image caption*.
3. Choose the **Status**: *Draft* or *Published*.
4. If *Published*, fill in the **Publish time**: leave empty to publish now, or enter a future time to
   schedule it (shown as *Scheduled*).
5. **Save**.

Important rules:

- A **News writer** only sees and edits their own news. Their status choice is only *Draft*, unless the
  setting **Writers may publish on their own** is turned on. A writer's news is published by the Site operator
  or the Secretary.
- News that is not yet live can be opened on the site as a **preview** by people who may edit it
  (with the note "Preview: this news is not yet live to the public.").
- If a news slug is changed, the old address is redirected to the new one automatically.
- Deleting a category does not delete its news.
- The number of news items per page on the site is set in **Settings → Village → Village news**.

Tip: to find a writer's drafts, filter the table with **Status: Draft**.

### 4.6 Announcements

*Menu: Site → Announcements.* Announcements for citizens with a display period.

Fields: *Title*, *Body*, **Show from** (required), **Show until** (leave empty for no limit),
**Pinned**, *Attachment* (PDF, image or Word, max 5 MB).

- The *Status* column in the table shows *Showing* or *Not showing* for today.
- **Pinned** announcements appear at the top of every site page during their display period.

### 4.7 Events

*Menu: Site → Events.* A schedule of activities: consultative meetings, posyandu, community work days, and so on.

Fields: *Event*, *Description*, *Starts* (required), *Ends*, *Location*, *Organiser*. Upcoming events are shown
on the home page; past events stay in the archive of the Events page.

### 4.8 Village potential and Potential categories

*Menu: Site → Village potential* and *Site → Potential categories.*

1. Create the categories first (**Add category**): *Name*, *Icon* (an icon name from lucide.dev, e.g. `mountain`,
   `wheat`, `fish`), *Order*.
2. **Add potential**: *Title*, *Category*, *Summary*, *Description*, *Main image*, *Photo gallery* (chosen from the
   media library, ordered with the arrow buttons), *Location*, *Map link* (an ordinary Google Maps link, opened in a
   new tab), *Order*, *Active*.

Inactive potential is not shown on the site. Deleting a category does not delete its potential.

### 4.9 Local businesses (UMKM) and Business products

*Menu: Site → Local businesses* and *Site → Business products.* A catalogue of citizens' businesses; buyers make contact through WhatsApp.

1. **Add business**: *Business name*, *Owner*, *Category* (Culinary, Crafts, Farm produce, Fashion, Services,
   Other), *Description*, *Business photo*, **WhatsApp number**, *Address*, *Active*.
2. **Add product**: choose the *Business*, fill in *Product name*, *Price* (rupiah; leave empty if it depends on the order),
   *Unit* (pcs, kg, pack), *Description*, *Photo*, *Order*.

The site shows the **Contact via WhatsApp** and **Order via WhatsApp** buttons, which use the business's number. There is no
cart or online payment. Deleting a business also deletes its products.

### 4.10 Photo albums and Videos

*Menu: Site → Photo albums* and *Site → Videos.*

- **Add album**: *Title*, *Activity date*, *Description*, *Active*, then **Add photo from media**. The first
  photo becomes the cover. Each photo can have a caption and be moved up/down.
- **Add video**: *Title*, **Video link**, *Date*, *Active*. The link must be from YouTube
  (`youtube.com/watch?v=…` or `youtu.be/…`) or Vimeo; videos are not uploaded to the server.

### 4.11 Pages

*Menu: Site → Pages.* Static pages such as about the site, the privacy policy, or service information.

Fields: *Title*, *Slug*, *Body*, *Layout* (from the active theme; leave empty for the default), *Order*,
**Show in menu**, **Published**. A page that is published and marked *Show in menu* appears in the site's main menu
(before the Contact menu) in order. The **View on site** action opens the page.

### 4.12 Residents

*Menu: Services → Residents.* Resident data for the letter service and statistics.

![Resident list with masked NIK](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-penduduk.png)

**Adding one resident**: click **Add resident**, fill in *NIK (ID number)* (16 digits), *Family card no.*, *Full name*,
*Sex*, *Place of birth*, *Date of birth*, **Area (RT)**, *Address*, *Religion*, *Education*,
*Occupation*, *Marital status* and **Status** (Living, Deceased, Moved away).

**Importing from Excel** (Secretary, Service officer, Admin):

1. Make sure the hamlets, RW and RT have been created in the Areas menu.
2. Click **Import Excel**. The import wizard opens with the steps *Upload → Match columns → Preview → Result*.
3. **Download the template** and fill in the *Data* sheet (instructions are in the *Instructions* sheet).
4. Format the NIK and Family card no. columns as **Text** in Excel so they do not turn into `3.2E+15`.
5. Upload the file (.xlsx or CSV), match the columns, then choose the mode:
   - **Add new only**: NIKs that already exist are skipped.
   - **Add + update existing**: residents with the same NIK are updated.
6. Check the **Preview** (problem rows are always shown), then click **Import … rows**.

Import rules: Hamlet, RW and RT are matched by name ("01" equals "1"). Sex, religion,
education, occupation and marital status accept common spellings such as "Laki-laki", "SLTA/Sederajat",
"Kawin". Wizard details are in the [General admin guide](00-general-admin.md#10-import--export).

**Searching and filtering**: type a name, or type a 16-digit NIK for an exact search. Filters: *Status*,
*Sex*, *Hamlet*, *Age* (Toddler 0–4, Child 5–17, Adult 18–59, Elderly 60+), and in the advanced filters
*RT*, *Religion*, *Education*, *Occupation*.

**Resident details**: click **Details** (eye icon). It shows personal data and the members of the **Same family card**. The NIK and
family card no. are shown masked; the **Show numbers** button shows the full numbers, and that action is recorded in the
audit log.

Important rules:

- The NIK must be unique ("This NIK is already registered").
- Only residents with the status **Living** can request letters and are counted in statistics.
- A resident who has a letter history **cannot be deleted**; change their status to Deceased or Moved away.
- **Export** is only for holders of the resident-export permission (Secretary, Admin) and is recorded in the audit
  log. The export file contains the **full NIK**, so store the file securely.
- Full population mutations (birth/death/move-out/move-in history, family card history) are **not yet available**; there is
  only the status column.

### 4.13 Letter types

*Menu: Services → Letter types.* The template, extra fields and requirements of each letter type.

Built-in letter types (can be changed):

| Letter type | Code | Needs village head approval |
|---|---|---|
| Residence Certificate (Surat Keterangan Domisili) | SKD | No |
| Business Certificate (Surat Keterangan Usaha) | SKU | No |
| Low-Income Certificate (Surat Keterangan Tidak Mampu) | SKTM | Yes |
| Police Clearance Cover Letter (Surat Pengantar SKCK) | SKCK | No |
| Birth Certificate Letter (Surat Keterangan Kelahiran) | SKL | No |
| Death Certificate Letter (Surat Keterangan Kematian) | SKM | No |
| Marriage Cover Letter (Surat Pengantar Nikah, N1) | N1 | Yes |
| General Certificate (Surat Keterangan Umum) | SKET | Yes |

Creating or editing a letter type:

1. Click **Add letter type** (or **Edit record**).
2. Fill in the *Name* and the **Code** (used in the letter number, e.g. SKD; only letters, digits, dots and hyphens).
3. Write the **Body template**. Insert placeholders that are replaced automatically when the letter is made:
   - Resident data: `{nama}` `{nik}` `{no_kk}` `{ttl}` `{tempat_lahir}` `{tanggal_lahir}` `{umur}`
     `{jenis_kelamin}` `{agama}` `{pekerjaan}` `{pendidikan}` `{status_perkawinan}` `{alamat}` `{rt}` `{rw}`
     `{dusun}`
   - Village data: `{desa}` `{kecamatan}` `{kabupaten}` `{provinsi}` `{wilayah_desa}` (for example "Sukamaju,
     Kecamatan Ciawi, Kabupaten Bogor")
   - Letter data: `{nomor}` `{tanggal}`
4. Add **Extra fields** with **Add field**: *Label*, type (*Text*, *Long text*, *Date*,
   *Number*), and *Required*. The key is generated from the label (for example "Keperluan" becomes `{keperluan}`) and
   can be used in the template. At most 20 fields.
5. Write the **Requirements**, one per line (shown on the site's service page).
6. Set the switches: **Can be requested online**, **Needs village head approval**, **Active**, and *Order*.

Important rules:

- A field key must not be empty, duplicated, or the same as a built-in placeholder.
- A letter type that has been used cannot be deleted; deactivate it instead.
- A letter type that is inactive or cannot be requested online is not shown in the public service. A letter type that is
  active but not online can still be made by an officer through **Make a counter letter**.
- **Needs village head approval** only applies to online requests. A letter made directly at the office is always issued
  immediately.

### 4.14 Letters

*Menu: Services → Letters.* Letter requests from citizens and the archive of outgoing letters.

![Letters page in the admin](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/admin-surat.png)

Above the table the **New requests** and **Awaiting signature** cards appear when there are any. The table shows *Code*,
*Received*, *Letter type*, *Applicant*, *Source* (Online/Office), *Status* and *Number*. Filters: *Status*,
*Letter type*, *Source*, and *Year* in the advanced filters.

**Letter statuses**:

| Status | Meaning |
|---|---|
| Submitted | Just received from the site, not yet touched by an officer |
| In progress | Being checked by an officer |
| Awaiting signature | Waiting for the village head's approval & signature |
| Done | Numbered and the PDF has been made |
| Refused | Refused with a reason the applicant can see |

The **Manage drawer** (click **Manage** on a row) shows the applicant (name and masked NIK, a **Details** link if
you may see residents), the applicant's contact, *Attachments* and *Fields*. The buttons available depend on the
status and your permissions:

| Button | When it appears | Who |
|---|---|---|
| **Start processing** | Submitted | Holders of the processing permission (service officer, secretary) |
| **Save fields** | Submitted / In progress, when the letter type has fields | Holders of the processing permission |
| **Finish & number** | Submitted / In progress, letter type without approval | Holders of the processing permission |
| **Send to village head** | Submitted / In progress, letter type needs approval | Holders of the processing permission |
| **Approve & sign** | Awaiting signature | Holders of the signing permission (village head, secretary) |
| **Refuse** (with *Reason for refusal*) | Submitted / In progress / Awaiting signature | Holders of the processing permission |
| **Rebuild PDF** | Done | Holders of the processing permission |
| **Download PDF** | Done | Everyone who can see the letter |

Important rules:

- If the applicant's status is not "living", the drawer shows a warning; check it before processing.
- A reason for refusal is required (at least 5 letters) and will be seen by the applicant.
- The **letter number** is given when the letter is issued (*Done*), following the format in
  **Settings → Village → Letter service**. The default is `{kode}/{urut}/{bulan_romawi}/{tahun}`, for example
  `SKD/001/XII/2026`. The sequence number restarts every year, per letter type (the default) or as one sequence for
  all letters.
- The **letter date** is the date of issue.
- The **signatory** on the PDF is the official marked Village head when the letter is issued (name, position, NIP,
  signature image). This data is stored with the letter, so changing the village head later does not change older
  letters.
- The **PDF** contains the village letterhead (document logo, "PEMERINTAH KABUPATEN …", "KECAMATAN …", village name, address, phone,
  postal code), the filled-in template body, place and date, the signatory with the signature image and
  stamp (if uploaded), and a **QR code** "Scan to verify authenticity" that leads to the verification page.
- **Rebuild PDF** is used after fixing the template or the stamp image. The number does not change.
- The signature on the PDF is a signature **image** + a verification QR code. A certified electronic signature
  (TTE/BSrE) is **not yet available**.
- Every status change is recorded in the audit log.

**Make a counter letter** (a citizen comes to the office): see [§5.2](#52-counter-letters-at-the-office).

### 4.15 Complaints

*Menu: Services → Complaints.* Complaints from citizens together with the officers' responses.

The table shows *Ticket code*, *Received*, *Title*, *Category* (Infrastructure, Service, Security, Social,
Other), *Reporter*, *Status* (New, In progress, Done, Refused) and *Public*. New complaints are at the very
top.

Responding to a complaint:

1. Click **Respond** on the row. The drawer shows the complaint text, name, phone, email and photo.
2. Choose the **Status**. Opening a complaint does not change its status; choose *In progress* yourself.
3. Write the **Response**. A response is **required** before choosing *Done* or *Refused*.
4. Tick **Show on the public complaint list** if the complaint is suitable to be shown.
5. Click **Save**.

Important rules:

- The response can be seen by the reporter through the ticket code, and on the public list if shown. If the reporter filled in an
  email, they receive an email every time the response changes.
- The public list only shows complaints with the status *In progress* or *Done*; names are masked; contacts and photos
  are never shown.
- Deleting a complaint can only be done by holders of the delete permission (Secretary, Admin).

### 4.16 Village budget (APBDes) and Budget lines

*Menu: Transparency → Village budget* and *Transparency → Budget lines.* Can be managed by the Secretary and Admin;
the Village head can only view.

1. **Add fiscal year**: *Fiscal year*, *Status* (Draft, Adopted, Amended), *Regulation number*,
   *Adoption date*, *Notes*, **Show on site**.
2. Fill in lines through **Budget lines → Add line**: choose the year, *Type* (Income, Spending,
   Financing — receipts, Financing — expenditure), *Account code* (optional, e.g. 2.1.1),
   *Group / field* (e.g. "Village Development Field"), *Description*, *Budget*, *Realised*, *Order*.
3. Or click **Import Excel** on the village budget page to import lines from Excel/CSV (download the template on the
   import page). Fill the *Type* column with Income, Spending, Financing - Receipts, or Financing - Expenditure.

Important rules:

- Turn **Show on site** off while the figures are still being prepared.
- A year that does not exist yet during an import is created automatically with the status *Draft* and is **not shown** on the site yet;
  publish it from the village budget menu.
- The *Account code* is used to match lines when re-importing (the add + update mode).
- Deleting a fiscal year also deletes all of its lines.
- The village budget table shows the totals *Income*, *Spending* and *Spending realised*.

### 4.17 Public documents

*Menu: Transparency → Public documents.* Village regulations (Perdes), village head regulations (Perkades), RPJMDes, RKPDes and other documents for citizens.

**Add document**: *Title*, *Category* (Village Regulation, Village Head Regulation, RPJMDes, RKPDes, APBDes, LPPD,
Decree, Other), *Number*, *Year*, *Issue date*, *Notes*, **PDF file** (required, max.
20 MB), *Active*. The number of downloads is counted and shown in the table.

### 4.18 Village reports

*Menu: Village reports → Village reports.* A summary of services per period.

1. Choose the period with *From* and *To*, or the quick buttons **30 days**, **This month**, **Last month**,
   **This year**.
2. Open a tab:
   - **Summary**: letters received, letters completed (with the average time to complete), complaints received (with the average
     time to respond), news published, and a chart of letters & complaints per day.
   - **Letters by type**: received, online, office, done, refused, average completion (days).
   - **Outgoing-letter register**: a list of numbered letters issued in that period (number, date, type, applicant,
     source, signatory).
   - **Complaints**: per category with status and average response time.
3. Click **Export to Excel** to download the tab that is currently open.

The letter tabs are only shown to those who may see letters; the complaint tab to those who may see complaints.
**Export to Excel** is only for the Village head, Secretary and Admin.

## 5. Main workflows

### 5.1 An online letter from citizen to completion

```mermaid
flowchart LR
  A[Citizen: verify NIK + date of birth] --> B[Submitted]
  B --> C[In progress]
  C -->|no approval needed| E[Done: number + PDF]
  C -->|approval needed| D[Awaiting signature]
  D -->|Approve & sign| E
  B & C & D -->|Refuse + reason| F[Refused]
```

1. The **citizen** requests a letter on the site (see [§6.2](#62-requesting-a-letter-online)) and keeps the **tracking
   code**.
2. The **service officer** gets a "Letter request waiting" notification, opens **Services → Letters**, then
   filters **Status: Submitted**.
3. Click **Manage**. Check the applicant, attachments and fields. Click **Start processing**.
4. Correct the fields if needed, then **Save fields**.
5. If the data does not meet the requirements: write the *Reason for refusal*, click **Refuse**, then confirm.
6. If it is complete:
   - a letter type **without** approval: click **Finish & number**. The letter is immediately *Done*.
   - a letter type **with** approval: click **Send to village head**. The status becomes *Awaiting signature* and the village
     head gets a notification.
7. The **village head** (or secretary) opens the letter with the status *Awaiting signature*, checks it, then clicks
   **Approve & sign**. The number and PDF are made.
8. If the citizen filled in an email, they receive an email that the letter is done (or refused, with the reason).
9. The citizen downloads the letter on the **Check letter status** page with the tracking code and date of birth, or
   collects it at the office (the officer prints from **Download PDF**).

### 5.2 Counter letters at the office

1. Open **Services → Letters**, click **Make a counter letter**.
2. Look up the applicant: type at least 3 letters of the name or a 16-digit NIK. Only residents with the living status appear.
   Pick the person (click **Change** to choose again).
3. Choose the **Letter type** (all active types, including those that are not online).
4. Fill in the extra fields.
5. Click **Make & issue**. The letter is immediately *Done* with a number and PDF, and the message "Letter issued
   with number …" appears.
6. Open **Manage** or the download icon on the letter row to **Download PDF** and print.

A counter letter does not go through village head approval even if its letter type is marked *Needs approval*.
If approval is still required, ask the citizen to request it online, or make sure the village head has agreed
before issuing.

### 5.3 A complaint through to its response

1. The **citizen** fills in the **Submit a complaint** form on the site and keeps the **ticket code**.
2. The **officer** gets a "New complaint received" notification, opens **Services → Complaints**, then clicks
   **Respond** on a complaint with the status *New*.
3. Change the status to *In progress*, write an initial response (for example "Forwarded to the Development Section Head"), then
   **Save**.
4. After follow-up, change the status to *Done* (or *Refused*) with a final response, then **Save**.
5. The citizen sees the response in **Check a complaint** with the ticket code, and receives an email if they filled one in.
6. If the reporter agrees and the complaint is suitable, tick **Show on the public complaint list**.

### 5.4 Publishing news

1. The **writer** opens **Site → Village news → Write news**, writes, then saves it as a *Draft*.
2. The **Site operator** or **Secretary** filters **Status: Draft**, opens the news with **Edit record**,
   edits it if needed, changes the status to *Published* (with or without a *Publish time*), then **Save**.
3. The news appears on the home page, the News page, categories and RSS. Scheduled news appears automatically at its time.

If **Writers may publish on their own** is turned on, a writer can choose *Published* straight away.

### 5.5 Updating the village budget

1. At the start of the year: **Transparency → Village budget → Add fiscal year** with the status *Draft*, with **Show on
   site** off.
2. Fill in the lines (manually or **Import Excel**).
3. After the Perdes is adopted: change the status to *Adopted*, fill in the *Regulation number* and *Adoption date*, turn on
   **Show on site**.
4. Periodically: update the *Realised* column per line, or re-import with the mode **Add + update existing**
   (lines are matched by account code).
5. If there is an amended budget, change the status to *Amended* and adjust the amounts.
6. Upload a copy of the budget Perdes in **Public documents** (category APBDes).

## 6. The citizen side of the site

### 6.1 Public pages

The site's main menu: **Home, Profile, Government, Institutions, News, Announcements, Events, Potential, Local businesses, Gallery,
Transparency, Statistics, Services, Complaints**, the static pages shown in the menu, and **Contact**.

![The site on a phone](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/mobile.png)

| Page | Contents |
|---|---|
| Home | The village head's welcome, latest news, announcements, upcoming events, a population summary, potential, gallery, and **Quick services** (Request a letter, Check letter status, Submit a complaint, Transparency, Statistics, Contact) |
| Profile | History, vision & mission, geographic data, map, number of hamlets/RW/RT |
| Government | The welcome, the village head, and the active village officials |
| Institutions | A list of institutions and a detail page with their boards |
| News | The news list, per category, news details, and an RSS feed |
| Announcements, Events | Announcements currently showing; upcoming and past events |
| Potential, Local businesses, Gallery | Potential per category; a business catalogue with WhatsApp buttons; photo albums and videos |
| Transparency | The published village budget (income, spending, realisation, surplus/deficit, net financing, spending per field, budget lines) and downloadable **Public documents** |
| Statistics | Total residents, males, females, heads of family, and charts per category |
| Services | A list of online letter types with their requirements, the **Request a letter** and **Check letter status** buttons |
| Complaints | The **Submit a complaint** and **Check a complaint** buttons, and the list of citizens' complaints (if enabled) |
| Contact | Address, phone, email, service hours, map, and a **Send message** form to the office email |

Site interface labels are available in several languages (visitors can switch language at the top), but the
content (news, pages, profile and so on) is written in one language. Content translation is **not yet
available**.

### 6.2 Requesting a letter online

![Letter request verification form](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/surat.png)

1. Open **Services**, read the letter type's requirements, then click **Request a letter**.
2. Choose the **Letter type**, fill in the **NIK** and **Date of birth** as in the village's population data, then click **Continue**.
3. If they match, "Requesting as (your name)" appears. If it is not you, click **Not me / change**.
4. Fill in the letter fields, **Email** (optional, to be notified when the letter is done), **Phone/WhatsApp** and **Attachments**
   (max. 3 PDF/JPG/PNG files, 2 MB each).
5. Click **Send request**.
6. **Keep the tracking code** that appears. This code is used to check the status and download the letter.

What citizens need to know:

- If "Data does not match the resident data" appears, check the NIK and date of birth, or contact the village office.
  The same message appears for every error so that the existence of a NIK cannot be guessed.
- Only living residents registered in the village can request.
- After verification, the form must be sent within **20 minutes**. After that, "Session expired" appears and you need to
  verify again.
- Attempts are limited to 10 per 10 minutes for each form.
- If the village has closed online requests, the message "Online requests are not open right now. Please visit the
  village office." appears.

### 6.3 Checking the status and downloading a letter

1. Open **Services → Check letter status**, enter the **Tracking code**, click **Check**.
2. The letter type, status, date submitted, date completed, and the reason if refused are shown. Personal data is not
   displayed.
3. If it is **Done**, enter the applicant's **Date of birth** and click **Download the letter** to download the PDF.

### 6.4 Verifying a letter's authenticity

Anyone who receives the letter (for example a police station, a bank or a school) can scan the **QR code** on the letter.
The **Verify a letter** page shows "This letter is genuine and was issued by the village government" together with the letter
type, number, date, the applicant's masked name (for example "Siti A*****"), and the signatory. If
"Letter not found" appears, the letter may be forged or has been cancelled.

### 6.5 Submitting and following a complaint

1. Open **Complaints → Submit a complaint**.
2. Fill in *Name*, **Phone or email** (one is required; contacts are never shown), *Category*, *Title*
   (min. 5 letters), *Complaint* (min. 10 letters) and *Photos* (max. 3 JPG/PNG/WEBP photos, 2 MB each).
3. If you wish, tick "May be shown on the public complaint list". This option only appears if the village
   has enabled the public list.
4. Click **Send complaint** and **keep the ticket code**.
5. Follow it in **Check a complaint** with the ticket code: the status and the **Staff response** (or "No response yet").

### 6.6 Statistics

![Population statistics page](https://raw.githubusercontent.com/digitalku-apps/app-webdesa/main/docs/screenshots/statistik.png)

The **Statistics** page shows a summary (residents, males, females, heads of family) and charts per
category: sex, age group, per hamlet, education, occupation, religion, marital status. Only aggregate figures for
living residents are shown. The categories shown are set in
**Settings → Village → Statistics**.

### 6.7 Themes and theme options

| Theme | Characteristics |
|---|---|
| **Asri** | Green and friendly: a large village-office photo banner, quick-service icons, picture news cards |
| **Modern** | Blue and bold: a dark header, a split banner, population figures below the banner, square service cards |
| **Minimal** | Text first: no banner photo, news as a list of headlines, light on a weak signal |
| **Pesisir** | Coastal villages: a wave-edged photo banner, service icons floating below it, population figures in large tiles |
| **Tani** | Farming villages: a split banner, a bold strip of village figures, services as outlined stamps |
| **Wisata** | Tourism villages: a full-width photo banner, attractions first in a photo mosaic, news as a clean list |

Theme options in **Settings → Appearance → Theme options: …**:

- **Home banner title**: leave empty for "Welcome to the official site of …".
- **Banner image** (Asri and Modern): leave empty to use the office photo from the Village profile.
- **About the village (footer)**: a short text in the footer.

A theme only changes the look; data does not change when the theme is switched.

## 7. Village-specific settings

*Menu: Settings → Village.* Can be changed by the Secretary and Admin.

| Card | Fields | Meaning |
|---|---|---|
| **Village profile** | Type (Village/Ward), Sub-district, Regency/city, Province, Village code, Postal code, Office service hours | The administrative area shown on the site, on the letterhead, and read by search engines. Write the regency/city in full ("Kabupaten Bandung", "Kota Bogor"). The village code is the Ministry of Home Affairs area code (10–13 characters of digits and dots, e.g. 32.04.12.2001). The postal code is 5 digits. Service hours, for example "Monday–Friday, 08.00–15.00". The office name, address, phone and email are set in **General → Identity**. |
| **Village news** | Writers may publish on their own; News per page | When the switch is off (the default), news from writers must be published by the operator or secretary. News per page is 3–60 (default 9). |
| **Letter service** | Accept online requests; Letter number format; Sequence; Sequence digits | Turn off online requests if citizens are only served at the office. The number format uses the placeholders `{kode}` `{urut}` `{bulan}` `{bulan_romawi}` `{tahun}` `{kode_desa}`, for example `470/{urut}/{bulan_romawi}/{tahun}` (default `{kode}/{urut}/{bulan_romawi}/{tahun}`). Sequence: *Per letter type* (the default) or *One sequence for all letters*; both restart every year. Digits 1–6 (default 3, so 001). |
| **Complaints** | Accept online complaints; Show the public complaint list | If online complaints are turned off, the form on the site is closed. The public list only contains complaints marked public that have been handled; names are masked, contacts and photos are not shown. |
| **Statistics** | A switch per category: Sex, Age group, Per hamlet, Education, Occupation, Religion, Marital status | The categories shown on the site's Statistics page (all shown by default). |

Tip: change the letter number format **before** issuing the first letter of the year so the numbering stays tidy.

## 8. Notifications

| Notification | Recipients | When |
|---|---|---|
| **New online letter request** ("Letter request waiting") | Everyone with the permission to process letters (service officer, secretary, admin) | When an online request arrives; at most once an hour, containing the number of requests waiting |
| **Letter awaiting the village head's signature** | Everyone with the signing permission (village head, secretary, admin) | When an officer presses **Send to village head** |
| **New complaint** ("New complaint received") | Everyone with the permission to respond to complaints (service officer, secretary, admin) | When a complaint arrives; at most once an hour, containing the number of new complaints |
| Email to citizens: letter done / refused | An online applicant who filled in an email | When the letter is issued or refused (contains the code and a **Check status** link, no personal data) |
| Email to the reporter: complaint responded to | A reporter who filled in an email | Every time the response changes |
| Contact message email | The office email in **General → Identity** | When a visitor sends the Contact form |

Notifications for staff appear on the bell icon and/or by email, according to each user's channel choices
(see the [General admin guide](00-general-admin.md#9-notifications)). Because the summary is sent at most once an
hour, still check the cards on the Dashboard and the Letters/Complaints pages regularly. Notifications by SMS or WhatsApp are
**not yet available**.

## 9. Citizens' data privacy

The Village Website stores citizens' personal data and is designed to protect it:

- **NIK and family card no. are stored encrypted** in the database. NIK searches use a hash, not the real number.
- In the admin, NIK and family card no. are **shown masked** (for example `3201********0184`). Showing the full number with
  **Show numbers** and **exporting** resident data are recorded in the **audit log**.
- Resident data can only be seen by holders of the view-residents permission (village head, secretary, service
  officer, admin). The site operator and news writers cannot see it.
- The public site **only shows aggregate figures** (statistics of living residents). There is no list of residents' names on the
  site.
- Public services do not leak data before verification: the letter form only shows a name after the NIK and
  date of birth match; the status check only shows the type and status of the letter; the authenticity check and the complaint list
  use masked names; complaint contacts and photos are never shown.
- Letter attachments, complaint photos, letter PDFs, signature images and stamp images are stored in **private
  storage** and can only be downloaded through the admin (or by the applicant with the code + date of birth).
- Public forms use attempt limits and a bot trap.

The village's responsibilities:

- Give roles according to duties; do not share accounts.
- Keep resident export files somewhere safe, and delete them when they are no longer needed.
- Make sure the server administrator keeps a copy of the application key (`APP_KEY`). Without that key, the encrypted NIK
  can no longer be read. See the [Operator guide](../../docs/13-operator-guide.md) and
  [Security & privacy](../../docs/14-security-privacy.md).

## 10. FAQ and common problems

**A letter cannot be issued: "Mark the village head first in the Village officials menu".**
Open **Village → Village officials**, edit the village head, turn on **Village head** and **Active**, then save.

**A citizen fails verification although the NIK is correct.**
Check in **Residents** (search with the 16-digit NIK) that the date of birth is exactly the same and the status is *Living*.
Also check that the chosen letter type is still *Active* and *Can be requested online*.

**A letter type does not appear on the site.**
The letter type must be *Active* **and** *Can be requested online*, and **Accept online requests** in
**Settings → Village → Letter service** must be on.

**The letter number does not match the village's format.**
Change **Letter number format**, **Sequence** and **Sequence digits** in **Settings → Village → Letter
service**. The numbers of letters already issued do not change.

**There is a typo in the template after the letter was issued.**
Fix the template in **Letter types**, then open the letter and click **Rebuild PDF**. The letter number stays the same, and
the signatory stays the one recorded when the letter was issued.

**The signature or stamp does not appear on the PDF.**
Upload the **Signature image** on the village head's official record and the **Stamp image** in the **Village profile** (a transparent
PNG). For an already issued letter, the signature image follows the one stored at issue time; the stamp
follows the current profile after **Rebuild PDF**.

**The village head wants to refuse a letter that is awaiting signature.**
The Village head role can only approve. Ask a service officer or the secretary to refuse it with a reason, or
add the letter-processing permission to the village head role in **Roles & Permissions**.

**Resident import fails: "Area not found".**
Create the hamlets, RW and RT in the **Areas** menu first, with the same names as in the Excel file.

**The NIK in Excel turns into 3.2E+15.**
Format the NIK and family card no. columns as **Text** before typing or pasting data, then import again.

**A resident cannot be deleted.**
A resident with a letter history must not be deleted. Change their status to *Deceased* or *Moved away*.

**An area or letter type cannot be deleted.**
An area that still has sub-areas or residents, and a letter type that has been used, indeed cannot be
deleted. Move the data first, or deactivate the letter type.

**A writer cannot publish news.**
That is the default behaviour. The site operator or secretary publishes, or turn on **Writers may publish on their own**
in **Settings → Village → Village news**.

**The Contact form shows "The contact form is not ready".**
An admin needs to fill in the office email in **Settings → General → Identity**.

**The map link is rejected in the Village profile.**
Use an *embed* link (Google Maps: Share → Embed a map → copy the address in `src`), not an ordinary link.

**An imported village budget does not appear on the site.**
A new year created by an import has the status *Draft* with *Show on site* off. Open **Transparency → Village budget**, edit the
year, and turn on **Show on site**.

**A citizen forgot the tracking code or ticket code.**
The code cannot be recovered through the site. An officer can find the letter in **Services → Letters** (by the applicant's
name) or the complaint in **Services → Complaints** (by the reporter's name) and tell them its status.

**Are there citizen accounts, service queues, social aid, a GIS map, or SIAK/Prodeskel synchronisation?**
Not yet available. The same applies to full population mutations, certified electronic signatures
(BSrE) and multilingual content.

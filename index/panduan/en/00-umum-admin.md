# General admin guide (applies to all apps)

Every Digitalku app (Campus Academic System, Online Store, News Portal, Village Website) uses the same admin panel. This guide
explains the parts that are the same in every app. Features specific to each app are in its own guide:

| App | Guide |
|---|---|
| Campus Academic System | [siakad-kampus.md](siakad-kampus.md) |
| Online Store | [ecommerce.md](ecommerce.md) |
| News Portal | [berita.md](berita.md) |
| Village Website | [webdesa.md](webdesa.md) |

The menus you see depend on your account's permissions. If a menu in this guide does not appear, your account has not been given its permission.

---

## 1. Signing in to the admin

1. Open `https://your-site/admin/login`.
2. Enter your **Username** and **Password**, then press **Sign in**.
3. If 2FA is on, enter the 6-digit code from your authenticator app (or the code from email). Lost your phone? Use one of your
   **recovery codes**.

Notes:
- You sign in with your **username**, not your email.
- Several wrong passwords lock the account temporarily. Wait, or ask an admin to unlock it.
- Forgot your password: use the "Forgot password?" link (needs email & SMTP to be active), or ask an admin to set a new password.

## 2. Getting to know the admin

| Part | What it does |
|---|---|
| Left sidebar | Feature menus, grouped (Main, the app's menus, System). Collapse it with **Collapse menu** |
| The **Search…** box (Ctrl K) | Command palette: quickly find pages, data or commands |
| The **Help** button (question-mark icon) | A tour that highlights the features on the current page one by one |
| Language picker | Indonesia, English, العربية (right-to-left layout) |
| Moon/sun icon | Light / dark mode |
| Bell | Notifications for you |
| Your name (top right) | Profile, account security, sign out |
| Footer | The support contact if something goes wrong |

**Data tables** work the same on every page:
- **Search…** above the table to search.
- Quick filters (e.g. status) and **Filters** for advanced filtering.
- **Columns**: choose which columns are shown; your choice is remembered.
- **Export**: download the table's data to Excel/CSV/PDF (if you have permission). Large exports are processed in the background and the link is sent as a notification.
- Tick several rows for a bulk action.
- Icons at the end of a row = actions (view, edit, delete). When there are more than three actions, the icons become one menu (≡).
- On a phone, tables appear as cards.

**Add/edit forms** open as a panel from the right (a drawer). Press **Save** to save, or close the panel
to cancel. Dangerous actions (delete) always ask for confirmation.

## 3. Profile & account security

Click your name → **Profile**:
- **Personal details**: name, email, profile photo (JPG/PNG/WebP, max 1 MB).
- **Preferences**: your personal language and time zone.

Click your name → **Security** (Manage security):
- **Change password** (asks for the current password; all sessions on other devices are signed out).
- **Two-step verification (2FA)**:
  1. Choose a method: an authenticator app (recommended) or a code by email.
  2. Scan the QR code with the app (Google Authenticator, Authy, etc.) and enter the code to confirm.
  3. **Save the 8 recovery codes** somewhere safe. Each code can be used only once.
- **Active sessions**: a list of devices that are signed in; sign out other devices if anything looks suspicious.

Sensitive actions (changing 2FA, viewing recovery codes, backup, changing roles, etc.) ask you to retype your password.
This confirmation is valid for 15 minutes.

## 4. Users

Menu **System → Users**.

| Task | Steps |
|---|---|
| Add a user | **Add user** → fill in Name, Username, Email, Password → the **Access** tab: choose a Role (more than one is allowed) and a data scope if any → **Save** |
| Change details | The **Edit** action on the row |
| Set a password | The **Set password** action; tick **Sign out of all devices** if needed |
| Deactivate | The **Deactivate** action (the user cannot sign in, their data stays). Not possible for your own account |
| Reset 2FA | The **Reset 2FA** action, e.g. when the user's phone is lost |
| Log in as | The **Log in as** action to see the admin from that user's point of view (max. 30 minutes, recorded in the audit log). Return with **Back to my account** in the banner |
| Delete | The **Delete** action (permanent) |

**Data scope**: for certain roles you can limit the data the user sees (e.g. only one study programme or
one hamlet). Leave every scope empty for no restriction.

## 5. Roles & permissions

Menu **System → Roles & Permissions**.
- Every app comes with default roles (described in the app's guide). You can change their permissions or create new roles.
- Permissions are grouped per feature (view, create, update, delete, export, etc.). Tick what is needed, then **Save**.
- You cannot grant a permission you do not have, and you cannot change your own account's role.
- The **Super Admin** always has every permission.

## 6. Settings

Menu **System → Settings**. Settings are divided by category (tabs), and each category contains cards. Each card
is saved on its own with the **Save** button on that card. The search box at the top helps you find a setting.

| Category | Cards | Contents |
|---|---|---|
| General | Identity, Regional | Institution name, address, contacts; time zone, date format |
| Branding | Logos & favicon, Colors, Fonts | Light/dark logo, favicon, primary colour (other colours are computed automatically), fonts |
| Appearance | Theme, Admin, Public website | Choose the site theme and its options, admin settings, custom site CSS/JS |
| Security | Password, Two-factor authentication, Session, Login | Password rules, mandatory 2FA per role, session lifetime, failed-login limit |
| Email | SMTP, Sender | Email server + a send-test button; sender name & address |
| Language | Languages | Default language and the active languages |
| System | Maintenance mode, Schedule & queue, Data retention, Backup | Maintenance page; cron status; how long logs/notifications are kept; backup schedule, contents & retention |
| SEO | General, Indexing, Verification, Structured data | Site title & description, robots/sitemap, Google/Bing verification codes, organization data |
| Storage | Remote disk, Media | S3/R2 connection; where media files are stored |

Apps add their own categories (e.g. Academic, Store, News, Village) — see the app's guide.

Some cards have a **Reset** button to return to the default values. Settings can also be exported/imported
as a JSON file (to move to another installation).

## 7. Themes & site appearance

**Settings → Appearance → Theme**:
1. Choose a theme (each app comes with three themes). See the preview image.
2. Save. The site changes look immediately; the content does not change.
3. The **Theme options** card appears according to the theme (e.g. banner title, banner image, footer text).

The primary colour and logo come from **Branding**. The site menus are managed from the app's menu page (see the app's guide).

## 8. Media

Menu **Media**: the file library for all features.
- Upload with the upload button or drag files in. Images automatically get a small version (WebP).
- Organize files in folders.
- **Public** files can be used on the site; **private** files can only be opened through a special link.
- When filling an image field in a form, the choose-media button opens this library.

A file over the size limit is rejected immediately with a message stating the limit.

## 9. Notifications

The bell at the top right shows notices (a new submission, a task waiting for you, an export finished, an update
available, etc.). Click one to open the related page. The same notifications can be sent by email when SMTP is set up.

## 10. Import & export

- **Export** is on tables that support it (the **Export** button).
- **Import** (e.g. users, students, residents) through the **Import & Export** menu or the **Import** button on the data page:
  1. Download the Excel template.
  2. Fill in the data according to the columns.
  3. Upload, match columns if asked, and check the preview and the rows with errors.
  4. Run the import. The result and errors per row are shown.

## 11. System

| Menu | What it does |
|---|---|
| **System Health** | A list of checks (cron, email, backup, disk space, PHP version, etc.). Fix anything yellow/red |
| **Backup** | Make a backup now, see the history, download, restore. Set the schedule in Settings → System → Backup |
| **Updates** | Check for a new version, read the release notes, press **Update**. A backup is made automatically before the update |
| **Modules** | Enable / disable / uninstall modules. Disabling does not delete data |
| **Audit Log** | Who did what and when, including before/after values |
| **Translations** | Change display text per language without touching files |
| **Email Log**, **System Logs** | History of sent emails and the application's error log |
| **API tokens** | Tokens for integrating other applications, with limited permissions |
| **About** | Versions of the application, core and modules |

**Maintenance mode** (Settings → System): visitors see a maintenance page while admins can keep working.

## 12. Demo data

If you chose demo data during installation, a "Demo mode: the application contains sample data." banner appears at the top. When you have finished trying things out, press
**Remove demo data**. All sample data (and its files) is deleted; data you created yourself stays.

## 13. Good habits

- Turn on 2FA, especially for the Super Admin and Admins. Require it per role in Settings → Security.
- One person, one account; do not share accounts.
- Grant only the permissions needed; review users and roles every month.
- Make sure backups run and are stored off the server.
- Apply updates when they are available.
- Need help? Press **Help** on the page you have open, or contact the support address in the admin footer.

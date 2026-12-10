# 14 — Security & privacy model

## Authentication

- Login with **username** + password. There is no public registration for admins (accounts are created by an admin).
- **2FA**: TOTP (authenticator app) or email OTP, 8 single-use recovery codes. It can be required per role
  (Settings → Security). Recommended as mandatory for the Super Admin and Admins.
- Temporary account lockout after several failed logins.
- Sessions are stored in the database: a list of active devices in Profile → Security, and a button to sign out other devices.
- Login from a new device → a notification.
- **Password re-confirmation** (valid for 15 minutes) before sensitive actions: changing email/password, changing 2FA, viewing recovery
  codes, backup/restore, changing roles/permissions, module actions.
- Changing the password → all other sessions are signed out.
- Online-store customers use a guard separate from the admin.

## Authorization

- Roles + granular permissions `{package}.{resource}.{action}`; menus, routes and buttons are filtered by permission.
- **Data scope**: a user only sees data within their scope (e.g. study programme, area, own records).
- No escalation: a user cannot grant a permission they do not have, and cannot change their own role.
- **Impersonation** for support: restricted (cannot reach security/role pages), expires after 30 minutes, recorded in the audit log.
- API tokens: limited permissions per token, rate limit, expiry, revocable.

## Data protection

| Data | Treatment |
|---|---|
| Passwords, email OTP | Hashed |
| 2FA secrets, third-party credentials (Feeder, Midtrans, Biteship, SMTP) | Encrypted (`APP_KEY`), never written to logs |
| NIK, family card number (Village Website) | Encrypted + a hash for searching, displayed masked (`3201********0184`) |
| Citizen data on the public site | Aggregates only; names in the letter-status check and the complaint list are masked |
| Private files (documents, attachments) | Private disk, accessed through signed links |
| Exports | Signed links, expire after 24 hours |

Demo data is always fictional (NIK with area code 3201 99).

## Web application

- Protection against CSRF, XSS (editor content is sanitized with `symfony/html-sanitizer`) and SQL injection (query builder/Eloquent).
- File type validation with `finfo`, not just the extension.
- Rate limits on login, OTP and public forms (complaints, contact, letter requests).
- Themes contain no PHP; custom frontend CSS/JS is only for the Super Admin and can be turned off in an emergency (`dk:custom-code:disable`).
- Releases are Ed25519-signed; updates reject a zip whose signature or checksum does not match.

## Audit

Important actions are recorded (who, when, what, before/after values): login, data changes, permissions, settings, backup,
updates, impersonation. Default retention is 365 days.

## Compliance with the Indonesian PDP Law (Law 27/2022)

The application provides tools; compliance remains the responsibility of the managing institution (the data controller).

| Principle | Application support |
|---|---|
| Minimization | Public forms only ask for the data that is needed |
| Security | Encryption, 2FA, permissions, audit, backup |
| Access restriction | Roles, permissions, data scope |
| Retention | Retention periods are configurable, with automatic deletion |
| Transparency | The operator can create a static Privacy Policy page |
| Data subject rights | Data can be exported, corrected and deleted by an admin |

Recommendations for operators: appoint a person responsible for data, fill in the privacy policy, require 2FA for admins, keep
encrypted backups off the server, review access periodically.

## Reporting a vulnerability

Privately through GitHub Security Advisories on the monorepo (Security tab → Report a vulnerability). Not through
public issues. Aim to respond within 3 working days.

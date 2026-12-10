# 02 — Auth & 2FA

Status: agreed · 2026-11-30
Location: `core/src/Auth/` · Basis: in-house implementation + `pragmarx/google2fa` + `bacon/bacon-qr-code`

> Revision 2026-12-01: Fortify is not used. Email OTP, forced setup per role, and routes inside the core package are simpler to write in-house. The TOTP/QR libraries are the same ones Fortify uses.

## 1. Login
- Login with **username + password**.
- No public registration. Accounts are created by an admin, through import, or by a module/app (e.g. Siakad creates student accounts).
- An app may define the username format. Example: Siakad uses the NIM for students and the NIP/NIDN for lecturers.
- The username is unique, lowercase, `[a-z0-9._-]`, 3–50 characters.
- A "remember me" option.
- An account with `is_active = false` cannot log in.

### Rate limit
- 5 failed attempts per minute per username + IP combination.
- Over the limit: locked for 1 minute, increasing step by step.
- Failed attempts are recorded in the audit log.

### Forgot password
- Reset by email: enter the username, and a reset link is sent to the user's email.
- Only possible if the user has an email **and** SMTP is configured. Otherwise show a "contact the admin" message.
- An admin can reset a user's password from the user management page.

## 2. Two-Factor Authentication
### Methods
| Method | How it works |
|---|---|
| **TOTP** | An authenticator app (Google Authenticator, Authy, etc.). Set up via QR code + code confirmation. |
| **Email OTP** | A 6-digit code is sent to the user's email at login. |

- The user chooses one of the methods.
- Both methods give **8 single-use recovery codes**, which can be regenerated.
- Email OTP is only available if the user has a verified email and SMTP is configured.
- The recommendation shown in the UI: TOTP is more secure, because email OTP is compromised along with the user's email if that is hacked.

### Email OTP rules
- A 6-digit code, valid for 10 minutes.
- Stored as a hash.
- At most 5 wrong attempts, after which the code expires and a new one must be requested.
- Resend: a 60-second delay, at most 5 times per 15 minutes.

### Required 2FA
- Configured per role in Settings → Security.
- Default: **not required** for any role (including Super Admin); an admin can require it per role.
- A required user who has not set it up: after login they are sent straight to the 2FA setup page and cannot open any other page until it is done.

### Warning
- There is no banner while 2FA is not active (2FA is optional); the status and a prompt to enable it are in Profile → Security.

### Resetting 2FA
- An admin can reset another user's 2FA. It requires the admin's password confirmation and is recorded in the audit log.
- Only a Super Admin can reset the 2FA of another Admin or Super Admin.
- Emergency (all Super Admins locked out): `php artisan dk:2fa:reset {username}`.

## 3. Session security
- Session driver: `database`, so the list of active sessions can be shown.
- The profile page shows active devices/sessions (browser, OS, IP, last active) and a "log out other devices" button.
- Login from a new device: an email notification (if the user has an email and SMTP is active) + an in-app notification.
- Password re-confirmation (valid for 15 minutes) before sensitive actions:
  - changing the email or password
  - changing or disabling 2FA
  - viewing recovery codes
  - backup & restore
  - changing a role or permission
  - module actions (enable, disable, uninstall)
- Changing the password: all other sessions are logged out automatically.

## 4. Settings
The **Security** category:

| Card | Field | Default |
|---|---|---|
| Password | Minimum length | 8 |
| | Require uppercase / digit / symbol | yes / yes / no |
| | Reject leaked passwords (HIBP) | no (needs internet) |
| Two-Factor | Roles that require 2FA | (empty — not required) |
| | Allowed methods | TOTP, Email |
| Session | Session lifetime (minutes) | 120 |
| | New-device login notification | yes |
| Login | Failed-attempt limit / minute | 5 |

## 5. Data schema
### `users` (extra columns)
| Column | Type | Notes |
|---|---|---|
| `username` | string(50), unique | login identity |
| `email` | string, unique, **nullable** | for password reset & email OTP |
| `email_verified_at` | timestamp, nullable | |
| `two_factor_method` | enum(`totp`, `email`), nullable | null = not active |
| `two_factor_secret` | text, encrypted, nullable | TOTP only |
| `two_factor_recovery_codes` | text, encrypted, nullable | |
| `two_factor_confirmed_at` | timestamp, nullable | |
| `is_active` | boolean | |
| `locale` | string(10), nullable | the user's chosen language |
| `last_login_at`, `last_login_ip` | | |

### `dk_user_devices`
| Column | Notes |
|---|---|
| `user_id` | |
| `fingerprint` | a hash of the user agent + IP subnet |
| `user_agent` | |
| `ip` | |
| `first_seen_at`, `last_seen_at` | |

Email OTP codes are stored in the cache (hash + attempt count + expiry time). No table is needed.

## 6. Login flow
```
username + password
  ├─ wrong → rate limit, audit log
  └─ correct
       ├─ inactive account → reject
       ├─ 2FA active
       │    ├─ TOTP  → ask for an authenticator code / recovery code
       │    └─ Email → send OTP → ask for a code / recovery code
       │         └─ correct → sign in
       └─ 2FA not active
            ├─ role requires 2FA → force to the 2FA setup page
            └─ not required → sign in + warning banner
  after sign-in: record the device → new device? send a notification
```

## 7. Pages
| Page | Form |
|---|---|
| Login, 2FA challenge, forgot password, reset password | Auth layout (no sidebar) |
| 2FA setup (choose method, QR, confirmation, recovery codes) | Full page |
| Profile → Security (password, 2FA, devices) | A page, edit actions in the right-hand drawer |
| Password confirmation | Auth page (centred modal to follow) |

## 8. CLI commands
| Command | Purpose |
|---|---|
| `dk:2fa:reset {username}` | Reset 2FA (emergency) |
| `dk:user:password {username}` | Set a new password |
| `dk:user:unlock {username}` | Clear the rate-limit lock |

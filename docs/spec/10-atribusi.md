# 10 — Credit Footer (Attribution)

Status: agreed · 2026-12-01
Location: `core/src/Attribution/`

## 1. Credit content
| | Value |
|---|---|
| Text | **Powered by Digitalku** |
| Link | **https://www.digitalku.com** |
| Shown on | **web pages only**: admin, frontend, login/auth, installer, error/maintenance pages |
| Not shown on | email, PDF/export |

## 2. Rendering
- Rendered by **core** in every layout. The theme does not control it and cannot remove it.
- The style (colour, size) adapts to the theme so it blends with the design. **The text and link stay fixed.**
- A theme provides a footer position slot. If the slot is missing, core inserts the credit at the end of the page.

## 3. Legal basis
- The licence is **AGPL-3.0 + an additional term under Section 7(b)**: the "Powered by Digitalku" attribution and its link must be kept in all copies and derivatives, in the footer of every web page.
- The text of this term is in the `LICENSE` of every repo.

## 4. Staged enforcement
If the credit is removed, hidden, or changed:

| Time | Consequence |
|---|---|
| When detected | A red banner in the admin: the credit is missing/changed, restore it within 3 days |
| During the 3 days | The application keeps running normally, the banner stays visible. A notification to the Super Admin |
| After 3 days | **The application stops serving** and shows a 503 page "licence attribution violation" |
| Credit restored | The application is immediately normal again, the count is reset |

- The attribution status appears on the Health page ([09](09-operasional.md) §6).
- Events (detected, restored, 503) are recorded in the audit log.

## 5. Notice to users (mandatory, transparent)
The consequences above are **clearly communicated before and during use**, so nobody is surprised:

| Place | Content |
|---|---|
| `LICENSE` | The Section 7(b) attribution term |
| `README.md` of every repo | An "Attribution" section: the credit is required, and **changing or removing it makes the application show a warning and then stop serving after 3 days** |
| Documentation (`docs/`) | A "License & Attribution" page with a full explanation and FAQ |
| Installer, step 1 | A licence summary + the same sentence, with an **"I understand and agree" checkbox** before continuing |
| Admin → System → About | Version, licence, and attribution terms |
| The violation banner | Explains what happens, when the deadline is, and how to recover |

## 6. Notes
- Because the code is open source, the technical safeguards can be removed by someone who does so deliberately. **The main protection is the licence**; technical enforcement is an extra layer.
- The enforcement implementation details are documented in the code, not in this spec.

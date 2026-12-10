# License & Attribution

All Digitalku software (core, apps, modules, themes) is released under **AGPL-3.0-only** plus one additional term
under Section 7(b): the attribution credit must be kept.

## What is required
- Every web page (admin and public site) shows **"Powered by Digitalku"** with a link to https://www.digitalku.com.
- The credit is rendered automatically by core in all bundled layouts. A theme only needs to call `<x-dk::theme.body />`.
- Emails, PDFs, Excel exports, and API responses are **not** required to carry the credit.

## What is allowed
- Using, modifying, and redistributing the software for free, including for commercial use.
- Changing the logo, application name, colours, and theme.
- Moving the credit or adjusting its style (size, colour) as long as it stays visible and legible.

## What is not allowed
- Removing, hiding, or altering the credit text or link.
- Removing the licence notices from the source code.

## What happens if the credit is missing
1. The application detects a page without the credit, records it in the Audit log, and notifies the Super Admin.
2. Admins see a warning banner with a deadline; the status is also shown under **Tools → Health**.
3. If it is not fixed within **3 days**, the affected part (public site or admin) stops serving and shows a
   503 page explaining why. The other part keeps running so that an admin can fix the problem.
4. As soon as the credit is shown again, the application recovers automatically without contacting anyone.

These consequences are explained in `LICENSE`, the README, the **About** page, and the approval step of the installer.

## FAQ
**Is there any tracking or data sent to Digitalku?**
No. All checks run locally on your server. No data is sent out.

**The credit is missing because I built my own theme. How do I fix it?**
Make sure the layout calls `<x-dk::theme.body />` before `</body>`, or `<x-dk::credit />` in the footer.

**Can the credit be removed with special permission?**
Contact Digitalku through https://www.digitalku.com to ask about a separate licence.

**Does the code I modify also have to be published?**
Yes, under AGPL-3.0: if a modified application is run for users over a network, its source code must be
available to those users.

# 09 — Owner tasks

Things that only (or preferably only) the **owner of the `digitalku-apps` org** and the release-key holder can do.
Regular maintainers only need to work in the monorepo.

## GitHub org

| Task | When | How |
|---|---|---|
| Require 2FA for all members | Once | Org Settings → Authentication security |
| Manage members & roles | When someone joins/leaves | Org Settings → People. A maintainer only needs to be a *member* with write access to the monorepo |
| Allow the **Packagist** OAuth app | Once (still pending) | Org Settings → Third-party access → Packagist → Grant. Afterwards a maintainer runs "Retry hook synchronization" on Packagist |
| Approve fine-grained PATs | When requested | Org Settings → Personal access tokens → Pending requests |
| Create a new package repo | For every new app/module/theme | A **public** repo named as in `split.json`; immediately create one initial commit (README) so the split can push. Org members can create repos too |
| Configure split repos | When the repo is created | Turn off Issues, Wiki, Projects; description: "Read-only split of digitalku-apps/digitalku" |
| Protect the monorepo `main` branch | Once | Require green CI before merging a PR; forbid force-push |
| Respond to security reports | When one arrives | Security tab → Advisories in the monorepo; aim to respond within 3 working days |

## GitHub Actions secrets (monorepo)

| Secret | For | Notes |
|---|---|---|
| `SPLIT_TOKEN` | `split.yml` pushing to the read-only repos | A classic token (scope `repo`) of an account with write access, or a fine-grained one (approved by the owner) with *Contents: read & write* on all target repos. **Renew it before it expires**; if the split fails with "authentication", replace the token |

Replace a secret: monorepo → Settings → Secrets and variables → Actions → `SPLIT_TOKEN` → Update.

## Release signing key

Every app release is Ed25519-signed. Installations reject an update whose signature does not match.

- The current **public key** (safe to share): `CZToKWzd7KvFVHX/mc+kWgXsvLui742A/CHxwCfabOo=`
  — embedded in `apps/*/config/dk-updater.php`.
- The **secret key**: held only by the owner/release holder, stored in a password manager. Used only through the environment
  variable `DK_SIGNING_KEY` when running `tools/build/release.sh`. Never write it to a file, commit, chat, issue or log.

### Key rotation (if leaked, or periodically)

1. Create a new pair: `php tools/build/sign.php keygen`.
2. Replace `public_key` in every app's `config/dk-updater.php` with the new public key.
3. Publish a transition release of every app **signed with the old key** (old installations only trust the old key). This version carries the new public key.
4. The next releases are signed with the new key.
5. Destroy the old secret key; update the public key in this document.

If the old key is suspected to have leaked, do this as soon as possible and announce it in the release notes so users update quickly.

## Releases

- Approve and publish the GitHub Release in the app repo (steps in [03 — Updates & releases](03-updates-and-releases.md)).
- Make sure every release has `.zip`, `.zip.sha256`, `.zip.sig`, `.json`, and that its signature verifies.
- After a module release (e.g. a security fix), make sure all apps that use it publish a patch.

## Packagist (optional)

- `digitalku-apps/core` is already registered. Modules can be registered too so they can be used outside the monorepo.
- Needs the Packagist OAuth permission from the owner (see the Org table) so versions sync automatically.

## Product decisions

The owner decides what maintainers cannot: new apps, official themes, the default decisions in each spec
("Default decisions" section), new third-party dependencies, and license changes.

## Periodic checklist

- [ ] Monthly: `SPLIT_TOKEN` is not close to expiry; CI and Split are green on `main`.
- [ ] Monthly: Security advisories and Dependabot alerts in the monorepo are reviewed.
- [ ] Per release: signature verified, release notes complete, version table in the index README updated.
- [ ] Yearly: consider rotating the release key; review org members.

# LX-SEC-01 Header Remediation Plan (PROPOSAL ONLY)

Date: 20 December 2026 (WIB)
Author: Hermes, acting Project Lead (owner handoff)
Status: PROPOSAL ONLY — no production change applied. Requires owner GO before any edit to `public_html/.htaccess` or PHP settings.

## 1. Observed state (live `https://luxuryelite.web.id/`, 20 Dec 2026)

| Header | Current value | Note |
|---|---|---|
| `Strict-Transport-Security` | absent | no HSTS |
| `Content-Security-Policy` | `upgrade-insecure-requests; frame-src 'self' https://www.tiktok.com; frame-ancestors 'self'` | no `default-src` / `script-src` / `style-src` / `object-src` / `base-uri` |
| `X-Content-Type-Options` | `nosniff` | OK |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | OK |
| `X-Frame-Options` | absent | covered by CSP `frame-ancestors 'self'` |
| `X-Powered-By` | `PHP/8.3.38` | leaks PHP version |

Source: Hostinger account file `domains/luxuryelite.web.id/public_html/.htaccess` (lines 2-5, dated 13 Dec 13:05). The repo's `public/.htaccess` holds rewrite rules only, so these headers are set outside the repo and are not carried by a deploy.

## 2. Proposed changes

Apply in this order, each verified and reversible on its own. Back up `.htaccess` first (`cp .htaccess .htaccess.bak-YYYYMMDD`).

1. **HSTS** — add `Header always set Strict-Transport-Security "max-age=15552000"`.
   - No `includeSubDomains`, no `preload` in the first step.
   - Rollback: remove the line. Browsers cache HSTS for `max-age`; start with a small value (e.g. `300`) for one hour of smoke, then raise to `15552000` only if HTTPS redirect is confirmed for all paths.
2. **Remove `X-Powered-By`** — `Header always unset X-Powered-By` in `public_html/.htaccess`, and/or `expose_php = Off` through hPanel PHP settings if the toggle is available.
   - Check that no app code, cron job, or smoke script reads `X-Powered-By`.
3. **CSP tightening** — replace the current policy with an explicit one:
   `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; frame-src https://www.tiktok.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'; upgrade-insecure-requests`
   - `'unsafe-inline'` for styles kept because Inertia/Vue pages commonly use inline styles; drop it only after checking the built CSS.
   - If any inline script exists in the Blade shell, allow it by hash/nonce rather than `'unsafe-inline'`.
   - Iterate: if a page logs a CSP violation, allow the specific origin rather than reverting to no policy.

## 3. Verification after each change

- `curl -sS -D - -o /dev/null https://luxuryelite.web.id/` and confirm the changed header (plus `/login` and one admin page).
- Browser smoke with console open: home, login, admin dashboard, Scrim Center management view — no CSP violations, no broken styles/scripts.
- Rollback: restore `.htaccess.bak-YYYYMMDD` and reload.

## 4. Acceptance (for LX-SEC-01 closure)

- HSTS present on HTTPS responses; `X-Powered-By` absent; CSP contains `default-src`/`script-src`/`style-src`/`object-src`/`base-uri`.
- No CSP console errors on the four smoke pages above.
- Evidence recorded in `docs/LX_PROJECT_STATE.md`.

## 5. Open questions for owner

1. Can CSP/HSTS move into the repo (Laravel middleware or `public/.htaccess`) so deploys carry them, or must they stay in Hostinger `public_html/.htaccess`? Keeping them only in hPanel means every host migration loses them silently.
2. Is `expose_php = Off` available in hPanel PHP configuration for this account? If not, rely on `Header always unset`.
3. Confirm HSTS `max-age` target (`300` first then `15552000`) is acceptable.

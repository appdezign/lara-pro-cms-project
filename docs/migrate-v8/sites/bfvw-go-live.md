# friesevogelwachten.nl: go-live checklist (main app)

v8.2.46 (`bfvw8246`, theme `bfvw`) → v10 (`bfvw10742`, Lara CMS 10.7.42, theme `bfvw`). The only multi-tenant site: this document covers **Phase 1, the main app** (`www.friesevogelwachten.nl`). The sub app (the lokale sites, `{subdomain}.friesevogelwachten.nl`, theme `bfvwlokaal`) follows in Phase 2 with its own repo and checklist. General steps: runbook step 18 (with its Deploy lessons). Status 2026-12-03: **staging done** (plan task 16), `https://www.friesevogelwacht.nl`. **No go-live in Phase 1.**

Plan with every decision: `bfvw8246/.ai/plans/2026-12-03-migrate-v8-to-v10-bfvw-multi-tenant.md`; inventory: `sites/bfvw-inventory.md`; text and visual passes and scripts: `bfvw8246/.ai/plans/bfvw-compare/`.

## Live (checked 2026-12-03)

- **Behind Cloudflare** (NS `beau`/`jo.ns.cloudflare.com`; root, `www` and the wildcard `*.friesevogelwachten.nl` proxied), unlike earlier sites. Origin: the Cloudways server `95.179.176.155` (also nsd, sd-fryslan, …). Quick request series get **521**; rate limiting was paused by the user for the compare passes and re-enabled the same day (2026-12-03).
- Cloudflare **email obfuscation** rewrites addresses in live's HTML (`[email protected]`): expected differences in every compare.
- Redirects (Cloudflare or Cloudways): `http://` and non-www → `https://www.friesevogelwachten.nl/` 301 **without the path** (the query kept); `/` → `/nl` 302; `/en` 404 (English not in use). An unknown path shows a page with 200 (v8 catch-all); v10 answers 404.
- `robots.txt`: `User-agent: *` / `Allow: /`. **No sitemap**: `/sitemap.xml` → `/nl/sitemap.xml`, which is the catch-all page (200, HTML). v10 generates one (832 URLs locally): submit it in Search Console after go-live (user).
- **Mail:** `friesevogelwachten.nl` has no mail (`MX 0 .`, no SPF/DMARC). The site sends as **`info@bfvw.nl`** (`company_email`; the form mails' sender in v8 and v10, `FormController` `$maildata->from`). `bfvw.nl`: MX Microsoft 365, SPF `v=spf1 a mx include:servers.mcsv.net include:authsmtp.com include:spf.protection.outlook.com ~all` (**`authsmtp.com` included**), DMARC **`p=reject`** (EasyDMARC). Production v8 sends through AuthSMTP (`mail.authsmtp.com:25`): keep it, so SPF and DMARC stay as today.

## Repositories

- **`appdezign/friesevogelwachten-nl`, branch `v10`**: the main app. The project at 10.7.42 with the migration tooling, the generated `laracms/app` (13 site content types; `product` and `classicform` skipped), `laracms/themes/bfvw`, `lang/vendor`, the `subsites` connection and its read models (`Subsite`, `Coordinates2`, `Person2`, front `MapsController`, `tests/Feature/Site`), `v8-overrides.php` (English unpublished), `config/filarank.php` (title separator ` | `), `config/google-fonts.php` (`bfvw`: Lato + Open Sans), the built assets. Not in git: `storage/app/public` (media), `public/storage`, `public/vendor`, `public/sitemap.xml`. After go-live (Phase 3): `main`/`develop`, a version tag, Cloudways "Deployment via Git" on `main`.
- **`appdezign/lokaal-friesevogelwachten-nl`**: the sub app (Phase 2; empty).
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/bfvw10742-tooling`). bfvw changes: `b717447` (v8 tag SEO columns, menu roots without a type).

## Open before staging

- [x] **Staging app and database** (user, 2026-12-03): `https://www.friesevogelwacht.nl`, a v10 Cloudways app on the same server as live, database **`ebqadevbxj`**; the alias `friesevogelwacht.nl` removed from the live main app. The zone is **on Cloudflare too** (proxied), so staging also obfuscates e-mail addresses and caches `robots.txt`.
- [x] **Other apps with friesevogelwacht(en) domains** (user, 2026-12-03: none) (nsd lesson: an alias-only app also listed `www`): check in Cloudways (user).
- [x] **Subsites connection on staging:** `DB_SUBSITES_HOST=localhost`, `DB_SUBSITES_DATABASE=srxjkarcey` (the live v8 sub app's database, same server) with the credentials live v8 main uses (`DB_USERNAME2`/`DB_PASSWORD2` in its `.env`). Read-only by code (`ReadsSubsitesDatabase` refuses saving and deleting), not by grant (Cloudways has one user per database). `SUBSITES_DOMAIN=friesevogelwachten.nl` (the map links to the live lokale sites; `friesevogelwacht.nl` only once Phase 2 staging exists).
- [ ] **Google Maps key** (map page, Kievitseieren 2026, contact): referrer-restricted to live's domains; **add `www.friesevogelwacht.nl`** in Google Cloud (user), otherwise the maps show "Sorry". Keys `GOOGLE_MAPS_API_KEY`, `GOOGLE_MAPS_GEOCODING_API_KEY` from the v8 `.env`.
- [ ] **reCAPTCHA** (the forms; compare: contactformulier, lid worden, lid worden (vogelwachten), abonneren Vanellus): the v8 keys (`GOOGLE_RECAPTCHA_*`). Only checked with `APP_ENV=production`; add `www.friesevogelwacht.nl` to the key's domains if the box should be tested on staging (user).
- [ ] **GA:** `CONSENT_GA4_ID=G-PM6GVYGQZD` (v8 setting `ga4_id`; staging then counts in the live property). Dashboard: `ANALYTICS_PROPERTY_ID=461479891` plus the service-account file (manual step).
- [x] **`APP_NAME="Bond Friese VogelWachten"`** (user; the v8 server has `Lara6`): page title suffix (`Aarts | Bond Friese VogelWachten`) and `og:site_name`. With the quotes on the server.
- [ ] **Timezone** (2026-12-03): `APP_TIMEZONE=Europe/Amsterdam` in the staging server's `.env` (then `config:cache`); in `bfvw-deploy/staging.env` and the local `.env` already. v8 stores Amsterdam times; without it v10 reads them as UTC (runbook Gotchas).
- [x] **Languages** (user): Dutch only; English unpublished by override (`/en` 404, as live). `APP_LOCALE=nl`, `APP_FALLBACK_LOCALE=nl`.
- [x] **Mail**: production AuthSMTP as v8 (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`), `MAIL_FROM_ADDRESS=info@bfvw.nl`, `MAIL_FROM_NAME="Bond Friese VogelWachten"`. Staging: the `dev` mailer (`MAIL_DEV_*`) for the webmaster copy.
- [x] **Page titles:** live shows the page title only; v10 always appends the site name (Filarank, until v3): separator ` | ` (user, 2026-12-03).
- [x] **Month names:** Dutch everywhere (live shows English on event detail pages; user, 2026-12-03).
- [ ] **Not ported (Phase 2):** the API `nl/api/{blog|event}` (`auth:api`, `LARA_API_TOKEN`) that the live v8 sub app reads for the central content. While v8 sub runs it reads from **v8 main**: at go-live of v10 main (Phase 3) the v8 sub's central import stops, unless v10 main serves the API by then (plan Phase 2–3).

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `bfvw10742`, on `v10`): `lara:v8:verify -v`, then the dump and the media archive into **`__migrate/bfvw-deploy/`** (`bfvw10742.sql`, `bfvw10742-media.tgz` from `storage/app/public` without `_fonts` and `._*`, `staging.env` with secrets as `{...}` placeholders, `backups/`). The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons), as sd-fryslan: Pull `v10`; `storage/framework/{cache/data,sessions,views}`; `composer install --no-dev -o`; `.env` from `staging.env` (`APP_ENV=staging`, `APP_URL=https://www.friesevogelwacht.nl`, `LARA_CLIENT_THEME=bfvw`, `QUEUE_CONNECTION=deferred`, `DB_SUBSITES_*`, `SUBSITES_DOMAIN`, keys, GA; no `LARA_V8_*`), `key:generate`; database via **TablePlus**; media via **SFTP in PhpStorm** and `tar`; `storage:link`; no pending migrations; `google-fonts:fetch` (Lato, Open Sans); caches and `lara:route:cache`; scheduler cron; sitemap once; `robots.txt` blocked with `printf` (again after each Pull); the GA file.

**Done (2026-12-03, guided):** PHP 8.4.28 with the three functions; Pull `v10`; `storage/framework/*`, `storage/logs`; `composer install --no-dev -o`; `.env` from `staging.env`, `key:generate`; database `ebqadevbxj` (TablePlus); media 1,689 files (archive byte-identical), `storage:link`; no pending migrations; `google-fonts:fetch`; caches + `lara:route:cache`; scheduler cron; sitemap 832 URLs; `robots.txt` blocked (+ Cloudflare purge); GA file: dashboard works. Checked from here: 154 URLs = local (only Cloudflare's e-mail obfuscation), images, the map page (103 polygons, 51 links from the live sub database). User: four forms with mails, admin saves. Fixed on the way: the forms' sent message stayed hidden (`d-none` vs `hidden`); events newest first in the admin (site override + `2026-12-03-events-sort-desc.sql` on staging; front order as v8 through `lara-app.override_front_entity_objects['events']`).

**After every Pull:** `printf` the blocked `robots.txt` **and purge `https://www.friesevogelwacht.nl/robots.txt` in Cloudflare** (cached for a year). Open the staging site on `www` only: without `www` the web fonts fail (CORS; v10's www redirect runs only in production).

Checks: the compare URLs against local; **the map page with the live territories** (103 polygons, 51 links to `*.friesevogelwachten.nl`); the four forms with both mails (a real address of the user's); admin saves of a page, news item, event; dashboard.

## Switch (Phase 3, not now)

As sd-fryslan (runbook step 18 "Switch"), plus: the domains `friesevogelwachten.nl` and `www` move in Cloudways from the v8 to the v10 app (no DNS change: Cloudflare keeps pointing at the same server); `DB_SUBSITES_*` to the v10 sub database; Cloudflare cache purge; rate limiting on. The v8 app stays as the fallback (no domains, crons off, `MAIL_MAILER=log`).

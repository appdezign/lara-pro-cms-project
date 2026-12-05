# friesevogelwachten.nl: go-live checklist (sub app, the lokale sites)

v8.2.47 (`bfvwsub8246`, theme `bfvwlokaal`) → v10 (`bfvwsub10743`, Lara CMS 10.7.44, theme `bfvwlokaal`). The sub app serves the lokale sites `{subdomain}.friesevogelwachten.nl` (110 subsites: 37 published on the app, 73 with their own website through `urlextern`) and the central host `lokaal.friesevogelwachten.nl` (the list of vogelwachten). The main app (`www.`) has its own checklist: `sites/bfvw-go-live.md`. General steps: runbook step 18 (with its Deploy lessons). Status 2026-12-05: **live** (plan task 28, together with the main app), on the former staging app (`bfvwsub10743`, Lara CMS 10.7.46; staging domains `lokaal.` and `*.friesevogelwacht.nl` removed).

Plan with every decision: `bfvw8246/.ai/plans/2026-12-03-migrate-v8-to-v10-bfvw-multi-tenant.md` (tasks 17–26); inventory: `sites/bfvwsub-inventory.md`.

## How the sub app works (v10)

- **Tenancy by owner, as v8:** each lokale site has a user `lokaal-{wachtid:3}` (role `vogelwacht`) who owns its pages, news, events, albums, sliders, widgets and media (Curator folder `lokaal-{wachtid:3}/`); central content belongs to user `centraal`. Middleware `CheckSubdomain` (project app) sets the site from the host; an unknown subdomain → 302 `BFVW_MAIN_URL`; a site with `urlextern` → its own website (front only, not the admin).
- **Front:** the menu's central pages are shown as the site's copy `{user}-{slug}` (created on the first visit, as v8's `LocalContent`); lists and widgets show own + central; news sticky first. Per site: the GA4 tag (`ga4tagid`, 29 sites; else `CONSENT_GA4_ID`) and the page title suffix (the vogelwacht's name: "Nieuws | VW. Makkum"; accepted by the user 2026-12-03).
- **Admin:** below level 90 (`lara-bfvw.admin_full_level`) a webmaster sees and edits only their own records and media; central news and events are read-only. `SubsiteResource` (level ≥ 90): saving a new token sets the password of the site's user, as v8.
- **Forms** (contact, join, nazorg): mailed to the site's `sharedmailbox` (all `@bfvw.nl`), sender the company address.
- **Scheduled (Laravel scheduler, one cron):** `bfvw:import-central` hourly (central news and events from main's API, when `BFVW_CENTRAL_SYNC=true`) and `bfvw:sync-territories` daily at 01:xx (when `BFVW_TERRITORY_SYNC=true`). **Both off until the switch.** v8 scheduled only the events import (its news import last ran by hand on 2026-03-09), so live shows no central news after spring 2025; v10 imports both.

## Live (checked 2026-12-03/04)

- **Behind Cloudflare** (the wildcard `*.friesevogelwachten.nl` proxied); origin the same Cloudways server as main. `http://` → `https://` 301 with the path; the central host `/` → `/nl` 302; an unknown subdomain → `https://www.friesevogelwachten.nl/` 302. Cloudflare email obfuscation: expected difference in every compare.
- `robots.txt`: `meta-externalagent` disallowed, the rest allowed: **in the repo as live** (`1019abe`).
- **Sitemap:** live serves one static file on every host (673 URLs, all `lokaal.friesevogelwachten.nl`). v10's generator (`routes/console.php`, `google-sitemap`) writes one with `APP_URL`: same as v8.
- **Mail:** as main: production v8 sends through AuthSMTP from `info@bfvw.nl` (`bfvw.nl`: SPF includes `authsmtp.com`, DMARC `p=reject`). Keep it.

## Repositories

- **`appdezign/lokaal-friesevogelwachten-nl`, branch `v10`** (pushed 2026-12-03: `c41ff7c` generated code and translations, `c3562cf` theme, lokale sites, central content, settings, `ae51f41` built assets admin/base/bfvwlokaal; `1019abe` robots.txt, local until pushed with OK). Not in git: `.env`, `storage/app/public` (media), `public/storage`, `public/vendor` (composer copies it), `public/sitemap.xml`, `v8-fields.php`. After go-live: `main`/`develop`, a version tag, Cloudways "Deployment via Git" on `main`.
- **`appdezign/friesevogelwachten-nl`, branch `v10`** (main app, 10.7.44 since `73a2313`; `2df98f6` adds `api/events` for the central import).
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: tooling and runbook. Sub changes: `440ba72` (media folder per owner, `LARA_V8_OWNER_MEDIA_PREFIX`), `7e52ab0` (timezone).

## Open before staging

- [ ] **Staging app and database** (user): a v10 Cloudways app on the same server, domain **`*.friesevogelwacht.nl` plus `lokaal.friesevogelwacht.nl`**: wildcard DNS record and a wildcard certificate (Cloudflare: proxied wildcard; Cloudways: the alias `*.friesevogelwacht.nl`). Check that no other app lists a `friesevogelwacht(en)` domain (nsd lesson).
- [ ] **Media:** 4,471 files, **11 GB** in 110 lokale folders (`storage/app/public`): too big for one archive upload; per folder in parts via SFTP in PhpStorm, then checked by count and size from here.
- [ ] **Central import on staging:** `BFVW_CENTRAL_API_URL=https://www.friesevogelwacht.nl` (v10 main staging, which already has `api/blogs` and `api/events` once main staging has Pulled `2df98f6`), `BFVW_CENTRAL_API_TOKEN` = the token of main's user `API` (as local; from the sub `.env`, never printed). Run `bfvw:import-central` once by hand; `BFVW_CENTRAL_SYNC` stays false.
- [ ] **Territory sync:** `BFVW_TERRITORY_SYNC=false` on staging (the live v8 sub keeps syncing until the switch); the key `BFVW_TERRITORY_KEY` copied without printing. The registration host refused connections from here: test one `--dry-run` from the server.
- [ ] **Google Maps / reCAPTCHA keys:** the same as main (v8 sub `.env` = main's); add the staging domains to the keys' allowed domains if they should work on staging (user). reCAPTCHA only with `APP_ENV=production`.
- [ ] **GA:** `CONSENT_GA4_ID=G-PM6GVYGQZD` (sites without their own tag); the per-site tags come from the database. **Dashboard:** the sub `.env` has no `ANALYTICS_PROPERTY_ID` yet (v8: `461479891`, the same as main): add it, plus the service-account file (manual step).
- [x] **`APP_NAME="Bond Friese VogelWachten"`** (user), with the quotes.
- [x] **Timezone:** `APP_TIMEZONE=Europe/Amsterdam` (local; also in `staging.env`).
- [x] **Canonical host:** `APP_CANONICAL_REDIRECT=false` (else every lokale site 301s to `APP_URL`; user's decision 2026-12-03; the template change is the user's).
- [x] **Fonts:** a `fonts` disk with the relative URL `/storage` (`config/filesystems.php`, `google-fonts.disk`): fonts stay same-origin on every subdomain. Run `google-fonts:fetch` on the server once.

## Staging (plan task 26)

**Manual server steps first** (they are in no repo; remind the user again before the first deploy):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `bfvwsub10743`, on `v10`): `lara:v8:verify -v`, then into **`__migrate/bfvwsub-deploy/`**: the dump (`bfvwsub10743.sql`; holds password hashes and tokens: never in a repo or the home folder), `staging.env` (secrets as `{...}` placeholders), the media per folder, `backups/`.

`staging.env` beyond main's list: `APP_URL=https://lokaal.friesevogelwacht.nl`, `LARA_CLIENT_THEME=bfvwlokaal`, `SUBSITES_DOMAIN=friesevogelwacht.nl`, `BFVW_MAIN_URL=https://www.friesevogelwacht.nl/`, `APP_CANONICAL_REDIRECT=false`, `APP_TIMEZONE=Europe/Amsterdam`, `BFVW_CENTRAL_SYNC=false`, `BFVW_CENTRAL_API_URL`, `BFVW_CENTRAL_API_TOKEN`, `BFVW_TERRITORY_SYNC=false`, `BFVW_TERRITORY_KEY`, `QUEUE_CONNECTION=deferred`; no `LARA_V8_*`.

On the server, guided one step at a time (as main): Pull `v10`; `storage/framework/{cache/data,sessions,views}`, `storage/logs`; `composer install --no-dev -o`; `.env`, `key:generate`; database via **TablePlus**; media via **SFTP in PhpStorm**; `storage:link`; no pending migrations; `google-fonts:fetch`; caches and `lara:route:cache` (never `route:cache`); scheduler cron; sitemap once; `robots.txt` blocked with `printf` (again after each Pull, and purge it in Cloudflare).

Checks from here: home + every home link of all published sites (as locally: 371 URLs 200), a sample against local (makkum, terschelling, heerenveen, leeuwarden, balk, bergum, arum, the central list); an unknown subdomain → main staging; a site with `urlextern` → its website; the central import (two 2026 news items). User: a form per type with mail (a real address of the user's), the admin as one lokale site (`vogelwacht`: only its own records and media) and as admin.

## Admin rules for lokale sites (decided with the user, 2026-12-04)

- **Lists:** every admin list shows the owner as "vogelwacht" (`LARA_ADMIN_OWNER_COLUMN=true`, core 10.7.45; translation `lara-admin::default.tablecolumn.user_id`).
- **Media only through the pickers:** no Curator media page (app `MediaPolicy::viewAny`), no cache page (core 10.7.46), no Custom Blogs (`config/lara-admin.php`, force-added: the template ignores `/config/lara-*`), no editor file upload (`attachFiles`). Pickers open in `lokaal-{id}/{type}`; uploads land there.
- **Upload limits:** per item featured 1 + gallery: news 10, events 10, albums 24, pages 5 (no hero, videos, files); documents 1 file (entity settings in the database). 10 MB per image and file on the server (`lara.uploads.max_size`, Livewire rule, `FileUpload`); one picker upload at most the item's free places; at most 50 unattached images per site (`lara-bfvw.max_unattached_media`). Admins: the same per-item limits, no unattached cap.
- **Over the limits:** 24 items (8 albums, 9 news, 7 pages) cannot be saved until thinned out: `__migrate/bfvwsub-deploy/over-limit-items.tsv`, for the owner.

## Open for the client

- **Territory host (solved 2026-12-04):** the registration moved to `app26.bfvwregistraasje.frl/api/wacht` (app24 refuses every connection); v10's default URL is app26. Its list holds three active entries without a lokale site (0 BFVW, 1002 Lopikerwaard, 2000 Belgie): v10 skips them with a warning, v8 stops on them. At the switch: `BFVW_TERRITORY_SYNC=true` in SUB production after a passing `bfvw:sync-territories --dry-run`; the v8 crons off.

## Switch (Phase 4, together with main, 2026-12-05)

Content freeze on both v8 apps; final sub dump and `lara:v8:sync` (it reports the changed media limits of events and albums as differences: keep them, never `--update`); dump with `--skip-tz-utc`; `bfvw:import-coordinates` again (or the territory sync first); the domains `lokaal.friesevogelwachten.nl` and `*.friesevogelwachten.nl` move in Cloudways from the v8 to the v10 sub app (no DNS change); then `BFVW_CENTRAL_SYNC=true` and `BFVW_TERRITORY_SYNC=true` in v10, and the v8 sub app as the fallback (no domains, **crons off, so its territory sync stops**, `MAIL_MAILER=log`). Main's `DB_SUBSITES_*` to the v10 sub database (Phase 3). Blog 394 links main's v8 media path (`/assets/media/doc/20251113180637-bfvw-2025-jaarbericht-def.pdf`): change it to the v10 URL at the switch. Cloudflare cache purge. Then git cleanup.

**Done (2026-12-05, guided, in one session with main; details in the plan, task 28):** final dump `bfvwsub8246-05122026.sql` (14:25): two new news items of `lokaal-058` (v8 blogs 446/447, 12 images), contact entries 748–750. Locally: `lara:v8:sync` (no `--update`: the media limits kept), `bfvw:import-coordinates` (20,983 points), `bfvw:import-central --force` from local main (the central items that had taken ids 446/447 came back as 448/449), blog 394's PDF link → main's v10 URL, `verify` ok 23, warning 21 (explained). `bfvwsub10743-production.sql` (`--skip-tz-utc`) into `tpdaepccxy` (staging database saved first in `bfvwsub-deploy/backups/2026-12-05-staging/`), media delta 47 files (`bfvwsub10743-media-delta.tar`, Python `tarfile`), sessions emptied; `.env` production (`APP_ENV=production`, `APP_URL=https://lokaal.friesevogelwachten.nl`, `SUBSITES_DOMAIN=friesevogelwachten.nl`, `BFVW_MAIN_URL`/`BFVW_CENTRAL_API_URL` = www, AuthSMTP, `APP_CANONICAL_REDIRECT=false`); `robots.txt` = repo (`meta-externalagent` disallowed). Domains: `lokaal.friesevogelwachten.nl` (primary) and `*.friesevogelwachten.nl` moved from the v8 app, staging domains removed, no certificate (the origin's `*.cloudwaysapps.com` behind Cloudflare Full). Then fonts, caches, `lara:route:cache`, sitemap 673 URLs on `lokaal.` (as v8), Cloudflare Purge Everything. Syncs on after passing dry runs against production (central 34 + 3 unchanged; territories: the three known wachten skipped): `BFVW_CENTRAL_SYNC=true` (hourly), `BFVW_TERRITORY_SYNC=true` (daily 01:01). The v8 app: no domains, crons removed (its territory sync stops), `MAIL_MAILER=log`. Checked from here: 445 lokale pages (37 sites) against local: 369 the same, 73 only the reCAPTCHA hint (production only) on contact and join pages, 3 only Cloudflare's e-mail markup; unknown subdomain → www; `urlextern` (bolsward, drogeham) → their websites. User: a lokale form with reCAPTCHA and mail; admin as `lokaal-066` and as admin.

**Left after go-live:** the 48 unattached central images in `blogs/` (copies from repeated central imports): remove them (SQL + SFTP) and check `CentralContentImport`'s clean-up of replaced images; the 24 items over the image limits (`over-limit-items.tsv`) for their owners; per-site sitemaps (v8 had one for all, on `lokaal.`) if wanted; keep the v8 app a few weeks as the fallback.

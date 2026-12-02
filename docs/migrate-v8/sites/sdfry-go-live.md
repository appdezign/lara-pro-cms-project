# sd-fryslan.nl: go-live checklist

v8.2.46 (`sdfry8246`, theme `sdfryslan`) → v10 (`sdfry10739`, Lara CMS 10.7.39, theme `sdfryslan`). General steps: runbook step 18 (with its Deploy lessons). Status 2026-12-02: **live** (switched in the afternoon; the v8 app is the fallback without domains, crons and mail).

Live: https://www.sd-fryslan.nl on the Cloudways server at `95.179.176.155` (the same server as nsd-labelling.com, dezuidlanden.nl, hwn, gain, …), nginx, not behind Cloudflare. DNS at `ns1|2|3.webhost.company`; the root `95.179.176.155`, `www` a CNAME to the root; **`v10.sd-fryslan.nl` already resolves** (A record to `95.179.176.155`) and answers **403** (an app without an index yet, 2026-12-01). `http://www` → `https://www` 301 with the path; `sd-fryslan.nl/*` → `https://www.sd-fryslan.nl/` 301 **without the path** (Cloudways' www redirect). `/` → `/nl`; `/en` 404 (live is Dutch only). An unknown path shows the home page with 200 (v8 catch-all). `robots.txt` `Allow: /`; sitemap `/sitemap.xml` with 107 URLs. Plan with every decision: `sdfry8246/.ai/plans/2026-12-01-migrate-v8-to-v10-sdfry.md`; inventory: `sites/sdfry-inventory.md`; text pass and scripts: `sdfry8246/.ai/plans/sdfry-compare/`.

Mail: MX Microsoft 365 (`sdfryslan-nl0e.mail.protection.outlook.com`), SPF `v=spf1 include:spf.protection.outlook.com include:authsmtp.com ~all` (**`authsmtp.com` already included**), DMARC `p=none` (checked 2026-12-01).

## Repositories

- **`appdezign/sd-fryslan-nl`, branch `v10`** (pushed 2026-12-01, `77ee0e2`): the site. The project at 10.7.39, the migration tooling, the generated `laracms/app` (site content types: blog, event, story, doc, gallery, video, contactform; team, portfolio, sponsor, product, inviteform skipped), `laracms/themes/sdfryslan` (Profile Pro as a web font, Font Awesome), `lang/vendor`, `v8-overrides.php` (English unpublished; doc 552 a readable slug), `config/filarank.php` (title separator ` | `), the built assets. No site PHP code, no `v8-fields.php` (no field settings needed). Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer copies it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/sdfry10739-tooling`). No tooling changes for sd-fryslan.
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed.

## Open before staging

- [x] **Staging app and database** (user, 2026-12-02): `https://v10.sd-fryslan.nl` (DNS exists). A v10 Cloudways app on the same server (it becomes production at the switch). Database **`fcwehttbzc`**.
- [x] **Other apps with sd-fryslan domains** (nsd lesson: an alias-only app also listed `www`): none (user, 2026-12-02).
- [x] **reCAPTCHA keys** (contact form): take over the v8 keys (`__cloudways/sd-fryslan.nl_cloudways/.env`). reCAPTCHA is only checked with `APP_ENV=production` (staging shows no widget; check right after the switch). The key covers `v10.sd-fryslan.nl` and the production domain (user, 2026-12-02).
- [x] **Other keys**: Google Maps, Geocoding and Translate keys exist in the v8 `.env`; no sd-fryslan page uses a map: take them over anyway (as earlier sites). GA4: `CONSENT_GA4_ID=G-QC1HP5NEE4` (v8 setting); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=436922940` with the service-account file.
- [x] **Mail**: the contact form is in use (641 entries, last 2026-01-28). Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Sender: `MAIL_FROM_ADDRESS=noreply@sd-fryslan.nl` (= `company_email`; user, 2026-12-02), `MAIL_FROM_NAME="SD Fryslân"` (= `APP_NAME`). The webmaster copy goes to `company_email` (v8 setting; the v8 setting "Company Contact CC" was used by no code). Staging: the `dev` mailer (`MAIL_DEV_*`); the webmaster copy goes there, the visitor's confirmation with the default mailer.
- [x] **`APP_NAME="SD Fryslân"`** (user; the v8 server has `Lara8`): page title suffix (`Agenda | SD Fryslân`) and `og:site_name`. On the server with the quotes (Deploy lessons).
- [x] **Languages** (user): Dutch only; English unpublished (`/en` 404, as live). `APP_LOCALE=nl`, `APP_FALLBACK_LOCALE=nl`.
- [x] **www redirect**: `RedirectToCanonicalHost` (project) answers `sd-fryslan.nl/<path>?<query>` with a 301 to `APP_URL` + path + query, only with `APP_ENV=production` (live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates the same 107 URLs as live (doc 552 under its new slug `bijeenkomst-06-02-2019`; its old numeric URL was unreachable on live too). Submit it in Search Console after the switch (user).
- [x] **Cookie banner**: v10's consent banner (package look, as nsd). GA4 loads only after consent. The footer's Twitter timeline and the Facebook SDK load as in v8 (user, 2026-12-01).
- [x] **404**: v8's own 404 page ("Oeps, de pagina die u zoekt, is niet gevonden") in the site layout (user, 2026-12-01; live: the home page with 200).

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `sdfry10739`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 26, warning 1: v10's own superadmin (user 3)
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_sdfry > ../sdfry-deploy/sdfry10739.sql
python3 -c 'import tarfile; t = tarfile.open("../sdfry-deploy/sdfry10739-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") or i.name.split("/")[-1].startswith("._") else i); t.close()'
```

The deploy files live in **`__migrate/sdfry-deploy/`**: `sdfry10739.sql`, `sdfry10739-media.tgz` (`storage/app/public` without `_fonts`; about 139 MB, 190 files), `staging.env` (secrets as `{...}` placeholders) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons):

1. Code: Cloudways "Deployment via Git", repo `appdezign/sd-fryslan-nl`, branch `v10`, Pull. `php -v` (8.4), `composer install --no-dev -o`. Create `storage/framework/{cache/data,sessions,views}` (not in git; nsd lesson).
2. `.env` (keep the server's DB settings; `key:generate`): `APP_NAME="SD Fryslân"`, `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL=https://v10.sd-fryslan.nl`, `APP_LOCALE=nl`, `APP_FALLBACK_LOCALE=nl`, `LARA_CLIENT_THEME=sdfryslan`, `QUEUE_CONNECTION=deferred`, `MAIL_DEV_*`, the keys above, `CONSENT_GA4_ID=G-QC1HP5NEE4`, `ANALYTICS_PROPERTY_ID=436922940`; no `LARA_V8_*`. Template: `sdfry-deploy/staging.env`.
3. Database: the user imports `sdfry-deploy/sdfry10739.sql` with **TablePlus** (name the database and the file; check a page from here right after).
4. Media: the user uploads `sdfry10739-media.tgz` with **SFTP in PhpStorm** to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/sdfry10739-media.tgz -C storage/app` and removes the archive; check the file count (190), no `._*`.
5. `rm -f public/storage && php artisan storage:link`, `php artisan migrate:status | grep -i pending` (expected: nothing). No Google fonts (Profile Pro is in the theme).
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1`.
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 107 URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front: home (slider, stories, CTA, logos), "Wat is SD Fryslan", news list and an item, the agenda (list, an item; the footer dates "27 jan."), stories, documents (a detail with its download), photo albums (the lightbox), contact (**submit with a real address of the user's: both mails**; the message must be visible), search, the 404 page, `/en` 404.
12. Admin: open and save a page, a news item, an event, a document; the front still identical afterwards (an empty rich-text field saved as `<p></p>`: nsd lesson).

**Done (2026-12-02, guided):** PHP 8.4.28 with the three functions; Pull `v10`; `storage/framework/{cache/data,sessions,views}` created before `composer install --no-dev -o`; `.env` from `staging.env`, `key:generate`; database `fcwehttbzc` (TablePlus); media 191 files, `storage:link`; no pending migrations; caches + `lara:route:cache`; scheduler cron; sitemap 107 URLs; `robots.txt` blocked; GA service-account file: dashboard works. Checked from here: all 110 compare URLs = local. User: contact form and both mails, admin saves of a page, news item, event and document. **After the saves** the event and the document showed an empty table row (v10's editor saves an empty field as `<p></p>`): `sdf_has_text()`/`sdf_rich()` in 13 views (`73dc630`), proved locally by putting `<p></p>` in all 350 empty rich-text fields; pulled, staging = local again.

## Switch

(As nsd, runbook step 18 "Switch".) Content freeze on v8; final sync from a fresh production dump and media (`lara:v8:sync --dry-run`, `lara:v8:sync`; backups first in `sdfry-deploy/backups/`), the new `sdfry10739.sql` via TablePlus, caches. In Cloudways move the domains `sd-fryslan.nl` and `www.sd-fryslan.nl` from the v8 app to the v10 app (no DNS change), SSL; `.env`: `APP_ENV=production`, `APP_URL=https://www.sd-fryslan.nl`, the AuthSMTP mailer and `MAIL_FROM_*`; caches again after the domain move, sitemap again; `robots.txt` from the repo (`Allow: /`). The v8 app stays as the fallback: no domains, crons off, `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/nl`, `/en` 404, the contact form with reCAPTCHA and both mails, `/admin/login`, the sitemap on the live host, Search Console (user).

**Done (2026-12-02 afternoon, guided):** final dump (15:10) compared per table with the first: no content change (one user's login; system timestamps); no new media copy; backups in `sdfry-deploy/backups/` (local v10 and v8, the first staging dump, staging before the switch); sync: only user 2 `updated_at`, verify ok 26, warning 1; the new `sdfry10739.sql` into `fcwehttbzc` (TablePlus); staging = local (110/110). v10 `.env` production values (`APP_ENV=production`, `APP_URL` www, AuthSMTP); v8 app (composer version `8.1.7`): `MAIL_MAILER=log` + `config:clear`, crons off, domains removed; v10 app: primary `www.sd-fryslan.nl`, alias `sd-fryslan.nl`, `v10.` removed; right after the move nginx still served the v8 app's certificate (issued that morning), so Let's Encrypt installed in the v10 app (both names, auto-renew, until 2027-03-02); caches + `lara:route:cache` + `google-fonts:fetch`; sitemap 107 www URLs (105 × 200, 2 × 302 parent items); `robots.txt` open (= repo). Checked from here: http/non-www → www with the path, `/` → `/nl`, `/en` 404, `/admin` → login; 110 URLs = local except the reCAPTCHA line on contact. User: contact form with reCAPTCHA, mails through AuthSMTP; admin and dashboard. **Left to the user:** the sitemap in Search Console; keep the v8 app a few weeks without domains, crons and mail; the DNS record `v10.sd-fryslan.nl` can go; the old URL `/nl/documenten/06022019.html` (unreachable on v8 too) now 404s.

## Updates

- **1.0.1, Lara CMS 10.7.40 (2026-12-02):** the three packages pinned to 10.7.40 (from 10.7.39), site version 1.0.1; `web.php` and `consent.php` the project's 10.7.40; `showroot` flipped in both headers (its meaning was inverted in 10.7.40: the menus stay the same); the search excerpt on whole characters, as base. Release `v1.0.1` (`main` `83910e4`); deployed (manual backup, Pull, `composer install`, no pending migrations, caches, `lara:route:cache`, sitemap). Checked: 111 URLs vs the before-snapshot identical apart from the search excerpts (whole words, no ` ...`) and `/en/` (the site's 404 page); the menu links identical; consent loaded from `/vendor/consent/consent.js`; admin 10.7.40; sitemap 107 www (105×200, the 2 known menu 302s); www redirect with path and query; `robots.txt` open. User: the cookie banner works, a page saved.

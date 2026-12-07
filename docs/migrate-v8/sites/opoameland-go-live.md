# opo-ameland.nl: go-live checklist

v8.2.46 (`opoame8246`, theme `opo`) → v10 (`opoame10746`, Lara CMS 10.7.47, theme `opo`). General steps: runbook step 18 (with its Deploy lessons). The third of the three sites of Openbaar Primair Onderwijs Ameland, after ienster-ameland.nl and deschakel-ameland.nl (both live 2026-12-06; `sites/schakel-go-live.md` is the model for this one). Unlike the two schools, opo's v8 theme differs: the `opo` theme is schakel's `schakel` theme renamed and ported to v8 opo (two-row header with social icons, home welcome and three blocks, the card landing page, vacancies, no Brevo). Status 2026-12-07: **live** (switched in the afternoon; the v8 app is the fallback without domains, crons and mail).

Live: https://www.opo-ameland.nl on the Cloudways server at `95.179.176.155` (the same server as the two schools), nginx, not behind Cloudflare. DNS at `ns1|2|3.webhost.company`; the root `95.179.176.155`, `www` a CNAME to the root; **`v10.opo-ameland.nl` already resolves** (A record to `95.179.176.155`) and answers **403** (checked 2026-12-07). `http://www` → `https://www` 301 with path and query; `opo-ameland.nl/*` → `https://www.opo-ameland.nl/` 301 **without the path** (keeps the query; Cloudways' www redirect). `/` → `/nl` (302); **`/en` 500** on live (v10: 404, English unpublished). An unknown path shows the home page with 200 (v8 catch-all; v10: the site's 404 page). `robots.txt` empty (200); sitemap `/sitemap.xml` with 214 URLs. Plan with every decision: `opoame8246/.ai/plans/2026-12-07-migrate-v8-to-v10-opoameland.md`; inventory: `sites/opoameland-inventory.md`; screenshots, text pass and scripts: `opoame8246/.ai/plans/opoameland-compare/`.

Mail: MX Microsoft 365 (`opoameland-nl0i.mail.protection.outlook.com`), SPF `v=spf1 a mx include:spf.protection.outlook.com include:authsmtp.com ~all`, DMARC `p=none`. The form mail is sent from `company_email` = `directie@opo-ameland.nl` through AuthSMTP (the same AuthSMTP account as the schools; `mail.authsmtp.com`, port 25); the domain's SPF includes `authsmtp.com`.

## Repositories

- **`appdezign/opo-ameland-nl`, branch `v10`** (pushed 2026-12-07, `417c372`): the site. The project at 10.7.47, the migration tooling, the generated `laracms/app` (blog, team, event, doc, gallery, video, link, job, card, contactform; portfolio, faq, location, classicform skipped), `laracms/themes/opo` (Roboto, Kalam and Caveat from Google Fonts), `lang/vendor`, `v8-overrides.php` (English unpublished; home widgets 601 and 603 published, as live shows them), `config/google-fonts.php` (key `opo`), the built assets. No Brevo (opo has no newsletters). Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer copies it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/opoame10746-tooling`). Tooling fix for opo: case-insensitive model classes in `ObjectImporter` (v8 stored `Eve\models\Doc`; `e348f64`, pushed). Core fix: related documents without a file are left out (`FrontObjectRepository::getFrontRelated`; released in 10.7.47).
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed.

## Open before staging

- [x] **Staging app and database** (user, 2026-12-07: database `mycszmvqtc`): a v10 Cloudways app on the same server for `https://v10.opo-ameland.nl` (it becomes production at the switch), Let's Encrypt for `v10.`; the database name is in `staging.env`.
- [x] **Other apps with opo-ameland.nl domains**: none (user, 2026-12-07).
- [x] **Google keys**: the opo v8 app uses **the same reCAPTCHA and Maps keys as the schools** (compared 2026-12-07). On the schools the Maps key allowed `v10.` and reCAPTCHA worked after the switch; still to check that both keys cover the opo domains (or right after the switch). reCAPTCHA is only checked with `APP_ENV=production`.
- [x] **GA4**: `CONSENT_GA4_ID=G-3PH9P5QDTW` (v8 setting `ga4_id`); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=443612521` (v8 `.env`) with the service-account file.
- [x] **Mail**: the contact form is in use (68 entries, last 2026-11-03). Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Form mail from `company_email` (`directie@opo-ameland.nl`, as v8). `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` `directie@opo-ameland.nl` / `"OPO Ameland"` (in `staging.env`). Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="OPO Ameland"`** (user). **`APP_TIMEZONE=Europe/Amsterdam`** in `staging.env` (as the local `.env`; the schools' `staging.env` lacks it, so their apps run in UTC unless it was added on the server: to check there).
- [x] **Languages**: Dutch only; English unpublished by `v8-overrides.php` (`/en` 404; live 500).
- [x] **www redirect**: `RedirectToCanonicalHost` keeps path and query (only with `APP_ENV=production`; live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates 207 URLs, live 214. The differences are expected: `/en/` (unpublished), the five menu parents that redirect (`/nl/bestuurscommissie`, `/nl/gmr`, `/nl/informatie`, `/nl/scholen`, `/nl/vacatures`), and `/nl/informatie/veel-gestelde-vragen` (see FAQ). Submit it in Search Console after the switch (user).
- [x] **FAQ** (skipped by decision): live still answers `/nl/informatie/veel-gestelde-vragen` with 200 and lists it in the sitemap, but it is the 2016 demo page ("Faq Index Module Page", "Vraag nr 1–3") and its menu item is unpublished; nothing links to it. v10: 404.
- [x] **Card landing page** `/nl/vacatures/schooldirecteur-met-eilandgevoel` (page 1115, the 2020 director vacancy): kept reachable (user), with its empty header ("Terug") and footer, the nine cards and both modals. v8's hard-coded redirect of the job `/nl/vacatures/vacaturelijst/schooldirecteur` to it is a row in **`seo_redirects`** (302, in the dump; managed in the admin under SEO → Redirects). An `import-menus --fresh` would remove it.
- [x] **Missing media** (task 6): 8 files are missing in production too (docs 230–234, pages 17, 18, 21: 2024 agendas, decision lists, the 2023 audit statement). Live links them to a 302; v10 leaves them out. To restore by the client if wanted.
- [x] **Cookie banner**, **404 page**, **fonts**: as the schools (`php artisan google-fonts:fetch` on the server after `APP_URL` is set, again after the switch; Caveat is new for opo).

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `opoame10746`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 28, warning 2 (widgets override, the seo_redirects row)
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_opoame > ../opoame-deploy/opoame10746.sql
python3 -c 'import tarfile; t = tarfile.open("../opoame-deploy/opoame10746-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") or i.name.split("/")[-1].startswith("._") else i); t.close()'
```

The deploy files live in **`__migrate/opoame-deploy/`** (made 2026-12-07): `opoame10746.sql` (466 KB, with the `seo_redirects` row), `opoame10746-media.tgz` (`storage/app/public` without `_fonts`; 121 MB, 266 files), `staging.env` (written; the database name and user as `{...}` placeholders) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; the schools' order worked):

1. Code: Cloudways "Deployment via Git", repo `appdezign/opo-ameland-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o` **interactively** (filarank credentials).
2. `.env` from `opoame-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `opoame-deploy/opoame10746.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `opoame10746-media.tgz` with **SFTP in PhpStorm** from `__migrate/opoame-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/opoame10746-media.tgz -C storage/app` and removes the archive; check the file count (266), no `._*`.
5. `public/storage` as a **relative** link (`cd public && rm -f storage && ln -s ../storage/app/public storage`; the absolute one from `storage:link` was not served: Deploy lessons), `php artisan migrate:status | grep -i pending` (expected: nothing), `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 207 URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local (`opoameland-compare/scripts`): all 26 menu URLs, text pass, screenshots (home 1440 and 390, the landing page with its hover layer and modals, the mobile menu); the news item, a team member, the documents and a download, the vacancy list and details, the `schooldirecteur` redirect, the empty agenda, contact (the map; **submit with a real address of the user's: both mails**), the 404 page, `/en` 404; all 154 detail pages.
12. Admin: open and save a page, a document, a vacancy; the front still identical afterwards.

**Done (2026-12-07, guided):** PHP 8.4 with the three functions and the GA service-account file (user, before the Pull); Pull `v10` (`417c372`); `storage/framework/*`; `composer install --no-dev -o`; `.env` from `staging.env` (database `mycszmvqtc`), `key:generate`; database (TablePlus), 0 pending; media 266 files, no `._*`; relative `public/storage`; fonts; caches + `lara:route:cache`; scheduler cron; sitemap 207 staging URLs; `robots.txt` blocked. Checked from here: 185 URLs same status as local, 31 then 182 page texts identical, 25 images and 38 downloads 200, home and landing page screenshots = local, card hover and modals, the mobile menu, the map on `v10.`. User: dashboard with figures, contact form, a page, a document and a vacancy saved; afterwards all 182 pages unchanged.

## Switch

**No final sync** (user, 2026-12-07: content freeze on v8 in place; the production dump of 2026-12-05 20:15 is the final one). Backups first in `opoame-deploy/backups/` (the staging database before the switch). In Cloudways move the domains `opo-ameland.nl` and `www.opo-ameland.nl` from the v8 app to the v10 app (no DNS change), then Let's Encrypt in the v10 app (both names; check the issue date); `.env`: `APP_ENV=production`, `APP_URL=https://www.opo-ameland.nl`, the AuthSMTP mailer; **`optimize:clear` after the `.env` change**; `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch`; caches again after the domain move, `lara:route:cache`, sitemap again; `robots.txt` from the repo. The v8 app stays as the fallback: no domains, crons off, `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/nl`, `/en` 404, an unknown path 404, the contact form with reCAPTCHA and both mails, `/admin/login`, the sitemap on the live host, Search Console (user). The DNS record `v10.opo-ameland.nl` can go afterwards.

**Done (2026-12-07 afternoon, guided, no sync):** backup `opoame-deploy/backups/mycszmvqtc-before-switch.sql`; v8 app: `MAIL_MAILER=log` + `config:clear`, crons off (only `schedule:run`), domains removed; v10 app: primary `www.opo-ameland.nl`, alias `opo-ameland.nl`, `v10.` removed; Let's Encrypt (both names, issued 2026-12-07 12:40 UTC, until 2027-03-07); production `.env` + `optimize:clear`; fonts refetched (www), caches, `lara:route:cache`; `robots.txt` = repo; sitemap 207 www URLs. Checked from here: http and non-www → `https://www` with path and query, `/` → `/nl`, `/en` and an unknown path 404, `/admin` → login, the `schooldirecteur` redirect, reCAPTCHA loaded; 185 URLs same status as local, 182 page texts identical, 38 downloads and 13 images 200.

## Updates

(none yet)

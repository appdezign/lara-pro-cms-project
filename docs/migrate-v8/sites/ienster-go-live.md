# ienster-ameland.nl: go-live checklist

v8.2.46 (`opoienst8246`, theme `ienster`) → v10 (`opoienst10746`, Lara CMS 10.7.46, theme `ienster`). General steps: runbook step 18 (with its Deploy lessons). Status 2026-12-06: **local migration done, staging not started**. The first of three almost identical sites of the same school board (Openbaar Primair Onderwijs Ameland): deschakel-ameland.nl (`oposcha8246`, theme `schakel`) and opo-ameland.nl (`opoame8246`, theme `opo`) follow, each with its own repo and plan.

Live: https://www.ienster-ameland.nl on the Cloudways server at `95.179.176.155` (the same server as sd-fryslan.nl, nsd-labelling.com, …), nginx, not behind Cloudflare. DNS at `ns1|2|3.webhost.company`; the root `95.179.176.155`, `www` a CNAME to the root; **`v10.ienster-ameland.nl` already resolves** (A record to `95.179.176.155`) and answers **403** (an app without an index yet, 2026-12-06). `http://www` → `https://www` 301; `ienster-ameland.nl/*` → `https://www.ienster-ameland.nl/` 301 **without the path** (Cloudways' www redirect). `/` → `/nl` (302); **`/en` 500** on live (v10: 404, English unpublished). An unknown path shows the home page with 200 (v8 catch-all; v10: the site's 404 page). `robots.txt` `Allow: /`; sitemap `/sitemap.xml` with 449 URLs (418 unique). Plan with every decision: `opoienst8246/.ai/plans/2026-12-06-migrate-v8-to-v10-ienster.md`; inventory: `sites/ienster-inventory.md`; screenshots, text pass and scripts: `opoienst8246/.ai/plans/ienster-compare/`.

Mail: the site's own domain has MX Zoho (`mx.zohomail.com`), SPF `v=spf1 include:sendinblue.com ~all`, no DMARC. **The form mail is not sent from that domain**: v8 and v10 send it from `company_email` = `ienster@opo-ameland.nl`, through AuthSMTP (v8 `.env`: `mail.authsmtp.com`, port 25). `opo-ameland.nl`: MX Microsoft 365, SPF `v=spf1 a mx include:spf.protection.outlook.com include:authsmtp.com ~all` (**`authsmtp.com` included**), DMARC `p=none` (checked 2026-12-06).

## Repositories

- **`appdezign/ienster-ameland-nl`, branch `v10`** (pushed 2026-12-06, `71621fc`): the site. The project at 10.7.46, the migration tooling, the generated `laracms/app` (site content types: blog, team, event, doc, gallery, video, link, job, newsletter, contactform; portfolio, faq, location, classicform skipped), the Brevo newsletter sync (`laracms/app/Brevo`, `config/brevo.php`, hourly in `routes/console.php`, tests in `tests/Feature/Site`), `laracms/themes/ienster` (Roboto and Kalam from Google Fonts), `lang/vendor`, `v8-overrides.php` (English unpublished), `config/google-fonts.php` (key `ienster`), the built assets. No `v8-fields.php`. Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer copies it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/opoienst10746-tooling`). No tooling changes for ienster.
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed.

## Open before staging

- [ ] **Staging app and database** (user): `https://v10.ienster-ameland.nl` (DNS exists). A v10 Cloudways app on the same server (it becomes production at the switch). Database name: to fill in.
- [ ] **Other apps with ienster domains** (nsd lesson: an alias-only app also listed `www`): to check by the user. The sibling sites have their own apps and domains.
- [ ] **reCAPTCHA keys** (contact form): take over the v8 keys (`GOOGLE_RECAPTCHA_*` in the v8 app's `.env`). reCAPTCHA is only checked with `APP_ENV=production` (staging shows no widget; check right after the switch). To confirm (user): does the key cover the production domain (and `v10.` for later tests)?
- [ ] **Google Maps key** (the contact page map): the v8 key. Locally the map shows "for development purposes only" (the key is restricted to its domains): to confirm (user) that `v10.ienster-ameland.nl` is allowed, or accept the warning on staging only. Geocoding and Translate keys: take them over as earlier sites.
- [x] **GA4**: `CONSENT_GA4_ID=G-45RSSV1MY1` (v8 setting); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=446480863` with the service-account file.
- [x] **Brevo**: `BREVO_API_KEY` = the v8 `SENDINBLUE_API_KEY`; `BREVO_FORM_URL` = the v8 `SENDINBLUE_FORM_URL` (the sign-up form in the footer; already in `staging.env`). The sync calls `https://api.brevo.com/v3/emailCampaigns` (v8: the old `api.sendinblue.com`). On live **no successful sync since 2026-08-12** (cause unknown: key, host or no campaigns): the first hourly run on staging logs Brevo's answer (`storage/logs`, "Brevo" warning) and writes `system.last_brevo_sync` on success. Staging and production use the same key (read-only calls); staging then adds newsletters to its own database only. The sync never republishes or recreates newsletters an editor trashed or unpublished (v8 did: 394 rows for 135 campaigns).
- [x] **Mail**: the contact form is in use (11 entries, last 2026-09-24). Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Form mail is sent from `company_email` (`ienster@opo-ameland.nl`, as v8). `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` (other mail, such as password resets) `ienster@opo-ameland.nl` / `"OBS 't Ienster"` (user, 2026-12-06; v8 had no value: Laravel's default `beheer@firmaq.nl`, "Firmaq Media"). Staging: the `dev` mailer (`MAIL_DEV_*`); the webmaster copy goes there, the visitor's confirmation with the default mailer (`log` on staging).
- [x] **`APP_NAME="OBS 't Ienster"`** (user): page title suffix and `og:site_name`. On the server with the quotes (Deploy lessons). The `company_name` setting stays "OBS t Ienster" (as live, without the apostrophe; footer and contact).
- [x] **Languages**: Dutch only; English unpublished by `v8-overrides.php` (`/en` 404; live 500). `APP_LOCALE=nl`, `APP_FALLBACK_LOCALE=nl`.
- [x] **www redirect**: `RedirectToCanonicalHost` (project) answers `ienster-ameland.nl/<path>?<query>` with a 301 to `APP_URL` + path + query, only with `APP_ENV=production` (live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates 446 URLs (415 unique), live 449 (418 unique). The differences are expected: `/en/` (unpublished), `/nl/informatie` and `/nl/nieuws` (menu parents that redirect). Submit it in Search Console after the switch (user).
- [x] **Duplicate event slugs** (known, as v8): 7 slugs are shared by published past events (e.g. `voortgangsgesprekken-1` 13 ×, `rapport-mee-10` 6 ×); both sitemaps list them once per event (31 duplicate entries); one URL shows one event, as on live. Not changed.
- [x] **Cookie banner**: v10's consent banner (package look, as sd-fryslan). GA4 loads only after consent.
- [x] **404**: v10 answers an unknown URL with 404 and the site's 404 page (title "Oops", "De pagina die u zoekt, is niet gevonden.", a link to the home page; the v8 404 page body is empty). Live shows the home page with 200.
- [x] **Fonts**: Roboto and Kalam through `spatie/laravel-google-fonts`: `php artisan google-fonts:fetch` on the server after `APP_URL` is set, again after the switch.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `opoienst10746`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 28, warning 12: old links in trashed blogs only
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_opoienst > ../ienster-deploy/opoienst10746.sql
python3 -c 'import tarfile; t = tarfile.open("../ienster-deploy/opoienst10746-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") or i.name.split("/")[-1].startswith("._") else i); t.close()'
```

The deploy files live in **`__migrate/ienster-deploy/`**: `opoienst10746.sql`, `opoienst10746-media.tgz` (`storage/app/public` without `_fonts`; about 370 MB, 153 files), `staging.env` (written; secrets as `{...}` placeholders) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons):

1. Code: Cloudways "Deployment via Git", repo `appdezign/ienster-ameland-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` (not in git; nsd lesson), then `composer install --no-dev -o`.
2. `.env` from `ienster-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`): `APP_NAME="OBS 't Ienster"`, `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL=https://v10.ienster-ameland.nl`, `APP_LOCALE=nl`, `LARA_CLIENT_THEME=ienster`, `QUEUE_CONNECTION=deferred`, `MAIL_DEV_*`, the Google keys, `CONSENT_GA4_ID=G-45RSSV1MY1`, `ANALYTICS_PROPERTY_ID=446480863`, `BREVO_API_KEY`, `BREVO_FORM_URL`; no `LARA_V8_*`.
3. Database: the user imports `ienster-deploy/opoienst10746.sql` with **TablePlus** (name the database and the file; check a page from here right after).
4. Media: the user uploads `opoienst10746-media.tgz` with **SFTP in PhpStorm** from `__migrate/ienster-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/opoienst10746-media.tgz -C storage/app` and removes the archive; check the file count (153), no `._*`.
5. `rm -f public/storage && php artisan storage:link`, `php artisan migrate:status | grep -i pending` (expected: nothing), `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, Brevo sync hourly, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 446 URLs on the staging host. Brevo once: `php artisan schedule:test --name=brevo-newsletters`, then the log and `last_brevo_sync`.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local (`ienster-compare/scripts`: all menu URLs, text pass, screenshots): home (slider, welcome, the three columns), over ons and het team (a member), agenda (list and an event), belangrijke documenten (the tables, a download page, the file), schoolgids (the files block), nieuwsbrieven (links to Brevo, pagination), leuke en leerzame sites, vacatures (the no-vacancies text), contact (the map; **submit with a real address of the user's: both mails**; the message must be visible), the footer sign-up form (submits to Brevo: test with a real address, or leave it to the user), the 404 page, `/en` 404.
12. Admin: open and save a page, an event, a document, a newsletter; the front still identical afterwards (an empty rich-text field saved as `<p></p>`: nsd lesson; sd-fryslan needed a fix for it).

## Switch

(As sd-fryslan, runbook step 18 "Switch".) Content freeze on v8; final sync from a fresh production dump and media (`lara:v8:sync --dry-run`, `lara:v8:sync`; backups first in `ienster-deploy/backups/`), the new `opoienst10746.sql` via TablePlus, caches. In Cloudways move the domains `ienster-ameland.nl` and `www.ienster-ameland.nl` from the v8 app to the v10 app (no DNS change), then Let's Encrypt in the v10 app (both names; check the issue date: sd-fryslan lesson); `.env`: `APP_ENV=production`, `APP_URL=https://www.ienster-ameland.nl`, the AuthSMTP mailer and `MAIL_FROM_*`; `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch`; caches again after the domain move, sitemap again; `robots.txt` from the repo (`Allow: /`). The v8 app stays as the fallback: no domains, crons off (**also its hourly Brevo sync**), `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/nl`, `/en` 404, an unknown path 404, the contact form with reCAPTCHA and both mails, the footer sign-up form, `/admin/login`, the sitemap on the live host, the Brevo sync in the log, Search Console (user).

## Updates

(none yet)

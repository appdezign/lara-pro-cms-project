# nsd-labelling.com: go-live checklist

v8.2.46 (`nsd8246`, theme `nsdlab`) → v10 (`nsd10737`, Lara CMS 10.7.38, theme `nsdlab`). General steps: runbook step 18 (with its Deploy lessons). Status 2026-12-01: **live on v10** (the former staging app); the v8 app is the fallback.

Live: https://www.nsd-labelling.com on the Cloudways server at `95.179.176.155` (the same server as dezuidlanden.nl, hwn, gain, macgyverbouw, doormode and inventiverepair), nginx, not behind Cloudflare. DNS at TransIP (`ns0.transip.net`, `ns1.transip.nl`, `ns2.transip.eu`); the root `95.179.176.155`, `www` a CNAME to the root; **`v10.nsd-labelling.com` already resolves** (A record to `95.179.176.155`) and answers **403** (an app without an index yet, 2026-12-01). `http://www` → `https://www` 301; `nsd-labelling.com/*` → `https://www.nsd-labelling.com/` 301 **without the path** (query kept; Cloudways' www redirect). `/` → `/en`; `/nl`, `/de`, `/fr`, `/cs` and everything under them → `/en` (v8 `EveServiceProvider`, 302). `robots.txt` `Allow: /`; sitemap `/sitemap.xml` with 137 URLs (91 en, 44 nl, 1 de, 1 fr). Plan with every decision: `nsd8246/.ai/plans/2026-12-01-migrate-v8-to-v10-nsd.md`; inventory: `sites/nsd-inventory.md`; text pass: `nsd8246/.ai/plans/nsd-compare/`.

Mail: MX Barracuda (`d329949.a|b.ess.de.barracudanetworks.com`), SPF `v=spf1 include:spf.protection.outlook.com include:authsmtp.com include:spf.afas.online -all` (**`authsmtp.com` already included**), DMARC `p=none` (checked 2026-12-01).

## Repositories

- **`appdezign/nsd-labelling-com`, branch `v10`** (pushed 2026-12-01, `8e2b547`): the site. The project at 10.7.38, the migration tooling, the generated `laracms/app` (site content types: maingroup, productgroup, product, solution, solutionproduct, location, blog, doc, gallery, contactform, downloadform; team, event, portfolio, video, sponsor, classicform, story, testimonial, city, service, technology skipped), `DownloadformsController` (the document as attachment to the visitor; site code), `routes/web.php` (the old nl/de/fr/cs URLs → `/en`, 301) and its test, `laracms/themes/nsdlab` (Flama Semicond, Font Awesome, the home video), `lang/vendor`, `v8-fields.php` (the page lead as the field `intro`; `bgcolor` as Color Swatches with the 12 brand colours; `productwidget` a select of the module widgets), `v8-overrides.php` (the 2026 privacy policy link in the Legal widget; nl, de, fr, cs unpublished with their menu items), `config/filarank.php` (title separator ` | `), the built assets. Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer copies it), `public/sitemap.xml` (generated). No `main`/`develop` yet: create them from `v10` at the go-live.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/nsd10737-tooling`), merged into `v10`.
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed (runbook gotcha "After go-live, make the site repo the only remote").

## Open before staging

- [x] **Staging app and database** (user, 2026-12-01): `https://v10.nsd-labelling.com` (DNS exists). A v10 Cloudways app on the same server (it becomes production at the switch). Database **`ytbettezqq`**.
- [x] **reCAPTCHA keys** (contact form, download form): take over the v8 keys (`__cloudways/nsd-labelling.com_cloudways/.env`); the key covers `*.nsd-labelling.com` (user, 2026-12-01). reCAPTCHA is only checked with `APP_ENV=production` (staging shows no widget; check right after the switch).
- [x] **Other keys**: Google Maps, Geocoding and Translate keys exist in the v8 `.env`, but no nsd page uses a map (checked 2026-12-01): take them over anyway (as earlier sites). GA4: `CONSENT_GA4_ID=G-K9F92SK381` (v8 setting); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=443244875` with the service-account file.
- [x] **Mail**: the contact form (149 entries) and the download form (157 entries, the document as attachment) are in use. Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Sender: `MAIL_FROM_ADDRESS=customerservice@nsd-labelling.com` (= `company_email`; user, 2026-12-01), `MAIL_FROM_NAME="NSD Labelling"` (= `APP_NAME`). Staging: the `dev` mailer (`MAIL_DEV_*`); the webmaster copy goes there, the visitor's confirmation with the default mailer.
- [x] **`APP_NAME="NSD Labelling"`** (user, task 5; the v8 server has `Lara6`): page title suffix and `og:site_name`. On the server with the quotes (Deploy lessons).
- [x] **Languages** (user): English only; `/nl`, `/de`, `/fr`, `/cs` and their URLs → `/en` with a 301 (site route). `APP_LOCALE=en`, `APP_FALLBACK_LOCALE=en` on the server too.
- [x] **www redirect**: `RedirectToCanonicalHost` (project) answers `nsd-labelling.com/<path>?<query>` with a 301 to `APP_URL` + path + query, only with `APP_ENV=production` (live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates the same 91 English URLs as live (live also lists 46 nl/de/fr URLs, which now redirect). Submit it in Search Console after the switch (user).
- [x] **Cookie banner**: v10's consent banner (package look; user 2026-12-01). GA4 loads only after consent.
- [x] **404**: v10's 404 page in the site layout ("Page not found", user 2026-12-01; live: Laravel's bare "Not Found").

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `nsd10737`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 40, warning 2: both the v10 404 page (page 1652), which v10 creates itself
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_nsd > ../nsd-deploy/nsd10737.sql
python3 -c 'import tarfile; t = tarfile.open("../nsd-deploy/nsd10737-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") else i); t.close()'
```

The deploy files live in **`__migrate/nsd-deploy/`**: `nsd10737.sql`, `nsd10737-media.tgz` (`storage/app/public` without `_fonts`; about 446 MB, 386 files), `staging.env` (secrets as `{...}` placeholders) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18):

1. Code: Cloudways "Deployment via Git", repo `appdezign/nsd-labelling-com`, branch `v10`, Pull. `php -v` (8.4), `composer install --no-dev -o`.
2. `.env` (keep the server's DB settings; `key:generate`): `APP_NAME="NSD Labelling"`, `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL=https://v10.nsd-labelling.com`, `APP_LOCALE=en`, `APP_FALLBACK_LOCALE=en`, `LARA_CLIENT_THEME=nsdlab`, `MAIL_DEV_*`, the keys above, `CONSENT_GA4_ID=G-K9F92SK381`, `ANALYTICS_PROPERTY_ID=443244875`; no `LARA_V8_*`. Template: `nsd-deploy/staging.env`.
3. Database: the user imports `nsd-deploy/nsd10737.sql` with **TablePlus** (name the database and the file; check a page from here right after).
4. Media: the user uploads `nsd10737-media.tgz` with **SFTP in PhpStorm** to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/nsd10737-media.tgz -C storage/app` and removes the archive; check the file count (386), no `._*`.
5. `rm -f public/storage && php artisan storage:link`, `php artisan migrate:status | grep -i pending` (expected: nothing). No Google fonts (Flama is in the theme).
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1`.
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 91 URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front: home (slider, video lightbox, product cards), the product-group pages, the food-safety solutions and products, downloads (a document detail, the download form: **submit with a real address of the user's: the confirmation must carry the PDF**), contact (the form and both mails), search, the 404 page, `/nl/…` → `/en` (301).
12. Admin: open and save a page (with its `intro`), a news item (`bgcolor` swatches, `productwidget`), a product group (swatches), a solution; the front still identical afterwards.

**Done (2026-12-01, guided):** PHP 8.4.28 with the three functions; `composer install`; `.env` from `staging.env`; GA service-account file; database `ytbettezqq` (TablePlus); `cache:clear` failed until `storage/framework/{cache/data,sessions,views}` existed (not in git: create them on a fresh app); media 386 files; `storage:link`, no pending migrations; scheduler cron; `robots.txt` blocked. Fixed after the first checks, each pushed and pulled: the scheduled sitemap built the Dutch one (`routes/console.php` `['nl']` → `['en']`); the download form mailed the visitor the webmaster mail without the PDF (the `deferred` queue builds mailables after the response; shared mail data: site fix, and core 10.7.39 for every form); the download confirmation had no text (the email page's v8 lead is v10's `intro`); both forms showed no message (Tailwind's `collapse` utility hid the opened Bootstrap collapse, `hidden` vs `d-none`, v8's button id); an admin save of "About us" showed the home's body2 twice (v10's editor saves `<p></p>` in an empty field: `nsd_has_text()`/`nsd_rich()` in the theme). Checked from here: 94 URLs = local, sitemap 91 URLs, interactive parts. User: dashboard, both forms with their mails and the PDF, saves of a page, news item, product group and solution.

## Switch

(As zuidland, runbook step 18 "Switch".) Content freeze on v8; final sync from a fresh production dump and media (`lara:v8:sync --dry-run`, `lara:v8:sync`; backups first in `nsd-deploy/backups/`), the new `nsd10737.sql` via TablePlus, caches. In Cloudways move the domains `nsd-labelling.com` and `www.nsd-labelling.com` from the v8 app to the v10 app (no DNS change), SSL; `.env`: `APP_ENV=production`, `APP_URL=https://www.nsd-labelling.com`, the AuthSMTP mailer and `MAIL_FROM_*`; caches again after the domain move, sitemap again; `robots.txt` from the repo (`Allow: /`). The v8 app stays as the fallback: no domains, crons off, `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/en`, `/nl/…` → `/en`, the contact form with reCAPTCHA and both mails, the download form (PDF attached), `/admin/login`, the sitemap on the live host, Search Console (user).

**Done (2026-12-01 evening, guided):** final dump (18:56) compared per field with the first: no content change (one new download entry; two rows only locked in the v8 admin; image cache timestamps); backups in `nsd-deploy/backups/`; sync: verify ok 42; the new `nsd10737.sql` into `ytbettezqq` (TablePlus); staging = local. v10 `.env` production values (`APP_ENV=production`, `APP_URL` www, AuthSMTP); v8 app: `MAIL_MAILER=log` + `config:clear`, crons and domains removed; v10 app: primary `www.nsd-labelling.com`, alias `nsd-labelling.com`, `v10.` removed, Let's Encrypt (until 2027-03-01); caches + `lara:route:cache`; `robots.txt` open (= repo); sitemap 91 www URLs. **A third app holds the alias domains** (primary `nsdlabelling.com`: about 40 domains such as `labellord.*`, `nsd-labels.*`, `aqualabel.eu`, each with www, its own certificate; they redirect to `https://www.nsd-labelling.com/en`). Its Domain Management also listed `www.nsd-labelling.com` (not its certificate), so after the move `www` landed there and looped; removed by the user, `www` on v10 within a minute. Checked from here: `http://`/non-www → www with path and query, `/` → `/en`, `/nl/…` → `/en` (301), the alias domains redirect, 404, admin 200; 94 URLs = local except the reCAPTCHA line on the 14 form pages (production only); only www hosts; interactive parts. User: contact and download forms with reCAPTCHA, mails through AuthSMTP, PDF attached. **Left to the user:** the sitemap in Search Console; keep the v8 app a few weeks without domains, crons and mail; the DNS record `v10.nsd-labelling.com` can go.

## Updates

- **1.0.1, Lara CMS 10.7.40 (2026-12-02):** the three packages pinned to 10.7.40 (from 10.7.39), site version 1.0.1; `web.php` and `consent.php` the project's 10.7.40; `showroot` flipped in the header (its meaning was inverted in 10.7.40); the search excerpt on whole characters; related modules link to their route (they had an empty `href`); the retired-locales redirect opts out of core's `RejectUnpublishedLocale` (it answered `/nl/…` with a 404), its test limits the locales as on the site. Release `v1.0.1` (`main` `d44f1a9`); deployed (manual backup, Pull, `composer install`, no pending migrations, caches, `lara:route:cache`, sitemap). Checked: 96 URLs vs before: only the search (a result whose link was a 404 left out), the HACCP product ("Productgroup", an unpublished menu item, left out) and `/en/downloadform-en` (its fields now render); `/nl`, `/de`, `/fr`, `/cs` 301 → `/en`; consent external; admin 10.7.40; sitemap 91 www; www redirect with path and query; `robots.txt` open. User: the cookie banner works.
- **Other languages removed (2026-12-02, user):** a page save failed ("The selected taal parent is invalid": `language_parent` values from v8 that v10's admin cannot accept). The never-published nl/de/fr/cs content (nl an untranslated copy of the English) was removed with everything attached, and `language_parent` cleared everywhere: `__migrate/nsd-deploy/remove-other-languages.sql` (TablePlus; production backup `nsd-deploy/backups/nsd-prod-before-remove-languages.sql`). Checked: all 96 URLs identical before and after, redirects, sitemap 91. User: page 1528 and a product group saved.

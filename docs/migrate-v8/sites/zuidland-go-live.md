# dezuidlanden.nl: go-live checklist

v8.2.46 (`zuidland8246`, theme `zuidlanden`) → v10 (`zuidland10735`, Lara CMS 10.7.35, theme `zuidlanden`). General steps: runbook step 18 (with its Deploy lessons). Status 2026-11-30: **live on v10** (the former staging app `meycnnmjts`); the v8 app (`rfnswdegak`) is the fallback.

Live: https://www.dezuidlanden.nl on the Cloudways server at `95.179.176.155` (the same server as hwn, gain, macgyverbouw, doormode and inventiverepair), nginx, **not behind Cloudflare**. DNS at webhost.company (`ns1–3.webhost.company`); the root `95.179.176.155`, `www` a CNAME to the root; **`v10.dezuidlanden.nl` already resolves** (an A record to `95.179.176.155`) and answers **403** (an app without an index yet, 2026-11-30). `http://www` → `https://www` 301 with the path; `dezuidlanden.nl/*` (http and https) → `https://www.dezuidlanden.nl/` 301 **without the path** (the query is kept: Cloudways' own www redirect, as hwn and gain). `/` → `/nl` 302. `robots.txt` `Allow: /`; sitemap `/sitemap.xml` with 416 URLs (`/nl/sitemap.xml` 404). Plan with every decision: `zuidland8246/.ai/plans/2026-11-29-migrate-v8-to-v10-zuidland.md`; inventory: `sites/zuidland-inventory.md`; text pass: `zuidland8246/.ai/plans/zuidland-compare/`.

Mail: `dezuidlanden.nl` MX Microsoft 365 (`dezuidlanden-nl.g-v1.mx.microsoft`), SPF `v=spf1 a mx include:spf.protection.outlook.com include:authsmtp.com -all` (`authsmtp.com` added by the user 2026-11-30; the v8 app already sent through AuthSMTP), **no DMARC record** (checked 2026-11-30).

## Repositories

- **`appdezign/dezuidlanden-nl`, branch `v10`** (pushed 2026-11-30, `17949b7`): the site. The project at 10.7.35, the migration tooling, the generated `laracms/app` (site content types: agent, area, areablog, blog, breaking, callout, contactform, coordinate, doc, gallery, phase, project, service, video; event, location, portfolio and team skipped), `ProjectsController::map()` (the interactive project map; site code) and its test, `laracms/themes/zuidlanden` (the two home videos included), `lang/vendor`, `v8-fields.php` (the page lead as the field `intro`, widget rules `align` (blockimage), `alignvideo` (blockvideo, new), `customtags` (feature)), `v8-overrides.php` (phone number, English unpublished, the empty "Project Index Block" pages trashed, two clean doc slugs), `config/consent.php` `policy_url` `/nl/privacy`, `THEME_NAME = 'zuidlanden'`, Google fonts `open-sans` and `open-sans-condensed`, `public/maps` (the map markers), and the built assets (`public/assets/admin`, `public/assets/themes/{base,zuidlanden}`, `public/assets/filament/img`; runbook "Built assets in git"). Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/sitemap.xml` (generated). No `main`/`develop` yet: create them from `v10` at the go-live.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook. Tooling changes go there first (worktree `__migrate/zuidland10735-tooling`), then merged into `v10`.
- After go-live: make the site repo the only remote, `main`/`develop`, a version tag; remove the project tags and the tooling worktree once everything is pushed (runbook gotcha "After go-live, make the site repo the only remote").

## Open before staging

- [x] **Staging app and database** (user, 2026-11-30): **https://v10.dezuidlanden.nl** (DNS exists; the app answers 403). A v10 Cloudways app on the same server (it becomes production at the switch). Database **`meycnnmjts`**. PhpStorm SFTP project: at task 16.
- [x] **Google Maps key** (user, 2026-11-30: the key covers `v10.dezuidlanden.nl`): the area pages, the interactive project map and the services map need `GOOGLE_MAPS_API_KEY` (v10: `config('lara.google_maps_api_key')`). Take over the v8 key (`__cloudways/dezuidlanden.nl_cloudways/.env`). If the key is restricted to HTTP referrers in the Google Cloud console, **add `v10.dezuidlanden.nl`** (or `*.dezuidlanden.nl`), or the maps show "development purposes only" / an error on staging.
- [x] **Other keys**: the v8 `.env` also holds `GOOGLE_MAPS_GEOCODING_API_KEY`, reCAPTCHA and Translate keys: take them over (as hwn and gain), though no front form uses them (the contact form has no menu item). AWS keys: only Laravel's default `s3` disk, unused: leave out. Newsletter: the Mailchimp forms post straight to `list-manage.com` (no key). GA4: `CONSENT_GA4_ID=G-W5L4QPEV6H` (v8 setting); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=401950436` (in the server's v8 `.env`) with the service-account file.
- [x] **Mail** (user, 2026-11-30: sender `info@dezuidlanden.nl`; SPF now includes `authsmtp.com`): no front form, so only system mails (password reset, notifications). Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Sender: `MAIL_FROM_ADDRESS=info@dezuidlanden.nl` (= `company_email`), `MAIL_FROM_NAME="De Zuidlanden"` (= `APP_NAME`; v8 has no `MAIL_FROM_*`). SPF: `include:authsmtp.com` added by the user (2026-11-30; v8's AuthSMTP mails failed SPF before). Staging: dev mailer.
- [x] **`APP_NAME="De Zuidlanden"`** (user, task 6; the v8 server has `Lara6`): page title suffix and `og:site_name`. On the server with the quotes (Deploy lessons).
- [x] **www redirect**: `RedirectToCanonicalHost` (project) answers `dezuidlanden.nl/<path>?<query>` with a 301 to `APP_URL` + path + query, only with `APP_ENV=production` (live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates 412 URLs locally; live lists 416: v10 leaves out `/en/` (English unpublished) and the three expired news items (`de-stove`, `afwezigheid-projectbureau-de-zuidlanden-1`, `woonrijp-maken-molkenkelder`: 302 to `/nl/blog` on live and v10). Otherwise the same list. v10 serves it at `/sitemap.xml`, as live. Submit it in Search Console after the switch (user).
- [x] **Cookie banner**: v10's consent banner (package look; user 2026-11-30: need not match v8's), privacy link `/nl/privacy`. GA4 loads only after consent (live loads it before any choice).
- [x] **Home videos** (user): shown on v10 until the switch; **just before the final sync, unpublish widgets 600 and 601 by site override** (`v8-overrides.php`, `publish 0`; the mp4s stay in the theme). Plan task 17.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `zuidland10735`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 31, warning 14 (the dead internal links of the v8 content, left as they are)
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_zuidland > ../zuidland-deploy/zuidland10735.sql
# --skip-tz-utc: the TIMESTAMP dates as the local site shows them (= v8); without it the UTC server shows them 1-2 h early (midnight items a day early)
python3 -c 'import tarfile; t = tarfile.open("../zuidland-deploy/zuidland10735-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") else i); t.close()'
# not macOS tar: NFD file names and ._* files (seerden)
```

The deploy files live in **`__migrate/zuidland-deploy/`**: `zuidland10735.sql` (the v10 database), `zuidland10735-media.tgz` (`storage/app/public` without `_fonts`; **about 3.6 GB**, 958 files: the v8 photos at full size, news 1.7 GB; much larger than gain's 650 MB, so the SFTP upload takes a while), `staging.env` (secrets as `{...}` placeholders) and `backups/` (dumps before the final sync). The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18: one command or setting, wait for the result, check it from here):

1. Code: Cloudways "Deployment via Git", repo `appdezign/dezuidlanden-nl`, branch `v10`, Pull (it runs no composer, build or artisan). `php -v` (8.4), `composer install --no-dev -o`.
2. `.env` (keep the server's DB settings; `key:generate`): `APP_NAME="De Zuidlanden"`, `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL=https://v10.dezuidlanden.nl`, `LARA_CLIENT_THEME=zuidlanden`, `MAIL_DEV_*`, the keys above, `CONSENT_GA4_ID=G-W5L4QPEV6H`, `ANALYTICS_PROPERTY_ID=401950436`; no `LARA_V8_*`. Template: `zuidland-deploy/staging.env`.
3. Database: the user imports `zuidland-deploy/zuidland10735.sql` into the app's database with **TablePlus** (name the database and the file at every step; check a page from here right after).
4. Media: the user uploads `zuidland10735-media.tgz` with **SFTP in PhpStorm** to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/zuidland10735-media.tgz -C storage/app` and removes the archive; check the file count against the archive (958), no `._*`, names NFC.
5. `rm -f public/storage && php artisan storage:link` (check `ls -l public/storage`), `php artisan google-fonts:fetch` (after `APP_URL`; Open Sans, Open Sans Condensed), `php artisan migrate:status | grep -i pending` (expected: nothing).
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan lara:route:cache` (after every database import).
7. Scheduler (Cloudways Cron Job Management): `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1`.
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; `ls -l public/sitemap.xml`; every URL on the staging host (412).
9. Block indexing of staging (`robots.txt` `Disallow: /`; a dashboard pull restores the repo `robots.txt`, so block again after each pull, with `printf`).
10. GA service-account file (manual step above); the admin dashboard.
11. Front: the three maps (areas, the interactive project map with "Toon/verberg alles", the services map) with the Maps key on the staging host; the home (slider, latest news, the two videos with their modals); the newsletter forms (post to Mailchimp: do not submit a real address); search (`/nl/searchresult`); the news filter and tag pages; a gallery lightbox; the breaking-news bar and callout pop-up stay away (both unpublished).
12. Admin: open and save a page (with its `intro`), a news item (its tags), an area, a project, a service, and a widget of type blockimage (`align`) and blockvideo (`alignvideo`); the front URLs still identical afterwards.

Checks:

- [x] Server: PHP 8.4 with `tmpfile`, `highlight_file`, `fpassthru`; GA service-account file, admin dashboard; scheduler cron.
- [x] Every URL of the text pass (`zuidland-compare/urls.txt`, 421 URLs) identical to `zuidland10735`; Glide images 200; `/admin/login` 200; no local or `http://` references.
- [x] The header and menus (desktop and the mobile offcanvas), the footer, the three maps, the home.

**Done (2026-11-30, guided):** PHP 8.4.28 with the three functions; `composer install`; `.env` from `staging.env`; GA service-account file; database `meycnnmjts` (TablePlus) **dumped with `--skip-tz-utc`** (the first, plain dump showed midnight news dates a day early: Deploy lessons); media 958 files; `storage:link`, fonts, no pending migrations; scheduler cron; sitemap 412 URLs on the staging host; `robots.txt` blocked. Checked from here: all 421 URLs identical to local (`zuidland-compare/staging-pass.md`), fonts, Glide images and assets 200, no local or `http://` references, the three maps with the key. User: admin dashboard, page/news/area/project/service saves, blockimage/blockvideo widgets fine. After staging: Coordinates hidden from the admin menu (`60e892a`), search snippets with a space between paragraphs (`5f9720f`), both pulled.

## Switch

(As hwn and gain, runbook step 18 "Switch".) **Hide the home videos first** (`v8-overrides.php`: widgets 600 and 601 `publish 0`; commit, pull). Final sync of the content changed on live since the dump (`lara:v8:sync` against a fresh production dump and media; backups first in `zuidland-deploy/backups/`), the new `zuidland10735.sql` via TablePlus, caches. In Cloudways move the domains `dezuidlanden.nl` and `www.dezuidlanden.nl` from the v8 app to the v10 app (no DNS change), with SSL; `.env`: `APP_ENV=production`, `APP_URL=https://www.dezuidlanden.nl`, the AuthSMTP mailer and `MAIL_FROM_*`; caches again after the domain move, sitemap again; `robots.txt` from the repo (`Allow: /`). The v8 app stays as the fallback: no domains, crons off, `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/nl`, a news item, the three maps on the live host (Maps key), `/admin/login`, the sitemap on the live host, Search Console (user).

**Done (2026-11-30 evening, guided):** final dump (17:24) compared per field with the first: only timestamps, no content change; the sync ran anyway to apply the override that hides the home videos (widgets 600, 601), plus a theme fix: only published widgets render (core does not check `publish` for page and global widgets). Final dump with `--skip-tz-utc` into `meycnnmjts` (TablePlus); staging pass 421 identical. v10 `.env` production values (`APP_ENV=production`, `APP_URL` www, AuthSMTP, `MAIL_FROM_*`); v8 app `rfnswdegak`: `MAIL_MAILER=log` + `config:clear`, crons removed, domains removed; v10 app: primary `www.dezuidlanden.nl`, aliases `dezuidlanden.nl`, `zuidlanden.nl`, `www.zuidlanden.nl`, `v10.` removed; Let's Encrypt (until 2027-02-28); caches + `lara:route:cache`; `rm -rf storage/app/public/_fonts && google-fonts:fetch`; sitemap 412 www URLs; `robots.txt` open (= repo). Checked from here: `http://` → https, non-www and `zuidlanden.nl` → www with path and query (301), `/` → `/nl`, `/en` 404, no staging/local hosts, sitemap on www, fonts, images and assets 200, production pass 421 URLs identical to local (`zuidland-compare/production-pass.md`), the three maps with the key. User: the password-reset mail through AuthSMTP arrived. **Left to the user:** the sitemap in Search Console; keep the v8 app a few weeks without domains, crons and mail; the DNS record `v10.dezuidlanden.nl` can go.

## Updates

- **1.0.1, Lara CMS 10.7.40 (2026-12-02):** the three packages pinned to 10.7.40 (from 10.7.35), site version 1.0.1 (was the project's 10.7.35); the consent assets published on `composer install` (`post-autoload-dump`, `/public/vendor/` ignored) and loaded as external files by the theme's head and footer (base 10.7.36); `web.php` the project's 10.7.40; `consent.php` the GA4 preset off without an id (its `policy_url` kept); `showroot` flipped in the classic header (its meaning was inverted in 10.7.40); the search excerpt as base (decoded, whitespace collapsed, `Str::limit`), keeping the site's space after a block end. `language_parent` cleared on every table (`__migrate/zuidland-deploy/language-parent-null.sql`, TablePlus; nothing to clear locally). Release `v1.0.1` (`main` `5a800a6`); deployed (manual backup, Pull, `composer install`, no pending migrations, the `.sql`, caches, `lara:route:cache`, sitemap). Checked: 78 URLs (`__migrate/_notes/update-10.7.40/zuidland-urls.txt`) vs before identical apart from the search excerpts and `/en/` (the site's 404 page instead of a bare "Not Found"); identical to local; consent external; admin 10.7.40; sitemap 412 www (every 8th: 51×200, one parent item 302 to its first child); www redirect with path and query; `robots.txt` open. User: the cookie banner works, a page saved.

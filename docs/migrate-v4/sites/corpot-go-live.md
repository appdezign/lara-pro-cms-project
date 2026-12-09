# corpotfotografie.nl: go-live checklist

CMS v4.9.00 (`corpot490`, theme `corpot-337`) → v10 (`corpot10748`, Lara CMS 10.7.48, theme `corpot`). The first v4 site (runbook `docs/migrate-v4/RUNBOOK.md`; everything after the import as the v8 runbook, step 18 and its Deploy lessons). Photographer's portfolio: 240 albums (237 published, 3,756 photos), 3 pages, 15 sliders, a contact form. Status: **live since the evening of 2026-12-09** on the Cloudways app `pahvjqmdxg` (the staging app; domains `www.corpotfotografie.nl` primary, `corpotfotografie.nl` and `v10.corpotfotografie.nl` aliases), Lara CMS core 10.7.50; the Plesk host is the fallback until DNS has settled.

**Not a Cloudways switch.** The v4 site runs on a Plesk host at mijn.host (`217.180.14.64`, reverse `h64.mijn.host`, LiteSpeed), not on Cloudways. Go-live is a **DNS change** at the DNS host, with the old host as the fallback until DNS has settled; then the user ends the old hosting. The v10 staging app on Cloudways (`95.179.176.155`, nginx) becomes production by adding the live domains to it.

Live: https://www.corpotfotografie.nl. DNS at `ns1|2|3.webhost.company` (TTL 900 s): the root an A record `217.180.14.64`; `www`, `mail`, `smtp`, `pop`, `ftp` and `webmail` CNAMEs **to the root**; **`v10.corpotfotografie.nl` already an A record to `95.179.176.155`**, answering 200 with its own Let's Encrypt certificate and the default Laravel page (an empty Cloudways Laravel app, checked 2026-12-09). Live redirects: `http://` → `https://` → `https://www.` → `/nl/` (301s, the path kept by the non-www redirect); an unknown path shows the home page with 200 (v10: 404); `/nl/q/zoeken.html` and `/nl/q/sitemap.html` 500 (not linked; v10 404). `robots.txt` disallows `/plesk-stat/`, `/admin/`, `/_pma/`; `/sitemap.xml` lists 4 URLs (v10: 241). Certificate: Let's Encrypt for the root, `www`, `ftp`, `mail`, `pop`, `smtp`. Plan with every decision: `corpot490/.ai/plans/2026-12-09-migrate-v4-to-v10-corpot.md`; inventory: `sites/corpot-inventory.md`; screenshots, text pass and scripts: `corpot490/.ai/plans/corpot-compare/`.

Mail: MX **Google Workspace** (`aspmx.l.google.com` and the alternates), SPF `v=spf1 include:_spf.google.com include:authsmtp.com ~all`, DMARC `p=none`. **Mail is not touched by the switch** (MX and TXT records stay). The v4 contact form sends with PHPMailer through **AuthSMTP** (`USE_SMTP` true, `mail.authsmtp.com`, port 25, the credentials in `cms/config/config.php`), from `standard_email` = `info@corpotfotografie.nl`, to that address and a copy to the visitor. v10 does the same from `company_email` (`info@corpotfotografie.nl`); the SPF already includes `authsmtp.com`.

## Repositories

- **`appdezign/corpotfotografie-nl`, branch `v10`** (pushed 2026-12-09; live at `a393d55`): the site. The project at 10.7.48, the migration tooling, `laracms/app` with the types the site uses (galleries, videos, contactforms; blogs and docs as standard), `laracms/themes/corpot` (Roboto and Montserrat from Google Fonts), `v4-site.php`, `config/google-fonts.php`, `config/consent.php` (banner in the site blue), the built assets. Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer publishes it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and both runbooks (worktree `__migrate/corpot10748-tooling`). corpot's tooling commits are pushed (`320c1e6`).
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed.

## Open before staging

- [ ] **Staging app and database** (user): the Cloudways app behind `v10.corpotfotografie.nl` (an empty Laravel app answers there now) and its database name; it becomes production at the switch.
- [ ] **Other apps or hosts with corpot names** (user): none expected on the Cloudways server; the Plesk host keeps `mail.`/`smtp.`/`pop.`/`ftp.`/`webmail.` (see Switch).
- [x] **Google keys**: the local `.env` has **no** Maps and reCAPTCHA keys (the local map shows `ApiProjectMapError`). Staging and production use **corpot's own v4 keys** (`cms/config/config.php`: `GOOGLE_MAPS_API_KEY`, `GOOGLE_MAPS_GEOCODE_API_KEY`, `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET`; reCAPTCHA v2 checkbox, as the base form). To check on staging: the Maps key's referrer restrictions allow `v10.corpotfotografie.nl` (else add it in the Google Cloud console, user); reCAPTCHA covers subdomains, but is only checked with `APP_ENV=production`, so it is tested right after the switch.
- [x] **GA4** (user, 2026-12-09): `CONSENT_GA4_ID=G-JHRQ1VT6VR` (blank in the local `.env` since task 15, so local visits do not count; staging then counts in the live property), `ANALYTICS_PROPERTY_ID=366158244` with the service-account file. Live still loads the old Universal Analytics tag `UA-99226532-1` as well; v10 does not.
- [x] **Mail**: production through AuthSMTP with the v4 credentials (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`), `MAIL_FROM_ADDRESS="info@corpotfotografie.nl"`, `MAIL_FROM_NAME="Cor Pot Fotografie"`. Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="Cor Pot Fotografie"`** (user).
- [x] **Redirects**: 11 in `seo_redirects` (from the import and `v4-site.php`): the four menu pages (`/nl/home.html` → `/nl`, `/nl/portfolio.html`, `/nl/opdrachtgevers.html`, `/nl/contact.html`), `/nl/video.html` → `/nl` (unpublished video), the hidden page `/nl/portfolio/reisfotografie.html` → `/nl/portfolio`, album 105's v4 slug with its trailing dash, page 43 (`/nl/contactgegevens.html`, `/nl/contact/contactgegevens.html`, `/nl/contact/contactgegevens`) → `/nl/contact`, and the call-me form's own page `/nl/contact/belmij` → `/nl/contact`. Album URLs keep their v4 form `/nl/portfolio/{slug}.html`. `lara:v4:verify` requests all 244 old v4 URLs (ok locally); run it again against staging with `--base-url`.
- [x] **www redirect**: `RedirectToCanonicalHost` keeps path and query (only with `APP_ENV=production`); `/` → `/nl` (302; live 301 to `/nl/`).
- [x] **Sitemap**: v10 generates 241 URLs (home, portfolio, opdrachtgevers, contact and 237 albums; unpublished items and page 43 left out); live lists 4. Submit it in Search Console after the switch (user).
- [x] **robots.txt**: the repo version (`Allow: /`) in production; staging blocked with `printf` after every Pull.
- [x] **Theme decisions** (user 2026-12-09, plan): (1) "Bel mij" opens a call-me popup (name, phone) as in v4: the form type `callmeforms` from macgyver, routed by the unpublished menu item `contact/belmij` from `v4-site.php` `menu_items`; requests in the admin under "belmij" (webmaster may see them), mail to `info@` as the contact form; (2) the footer's Facebook page box loads only after marketing consent (service `facebook` in `config/consent.php`), until then a link; (3) the home grid shows the first 3 photos of each album in album order (live's choice was MySQL's, so the photos differ: to tell the client); (4) the contact form as live: name, e-mail, message (all required), "Verstuur". The changes to the database (the call-me type's rows, the contact form's fields and translations) are in the local database and reach the server in the dump; the import does not touch them.
- [x] **Media**: only what v10 uses goes to the server: the 3,771 files of the media library (`galleries/` 3,756, `sliders/` 15; 3.37 GB) and `images/logo_cor_pot_fotografie_180.png` (linked in the contact text). The demo install's leftovers in `storage/app/public` (blogs, teams, pages, … and 24 unreferenced demo files in `galleries/` and `sliders/`) stay out of the archive.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 18):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `corpot10748`, on `v10`):

```bash
php artisan lara:v4:verify                       # ok 10
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_corpot > ../corpot-deploy/corpot10748.sql
# the media archive: only the files v10 references (media library + the one text link), paths as stored (NFC)
mysql -h127.0.0.1 -uroot -N v10_corpot -e "select path from curator" > ../corpot-deploy/media-files.txt
echo images/logo_cor_pot_fotografie_180.png >> ../corpot-deploy/media-files.txt   # 3,772 lines
python3 -c 'import tarfile; t = tarfile.open("../corpot-deploy/corpot10748-media.tgz", "w:gz"); [t.add("storage/app/public/" + p, arcname="public/" + p) for p in (l.strip() for l in open("../corpot-deploy/media-files.txt")) if p]; t.close()'
```

The deploy files live in **`__migrate/corpot-deploy/`**: `corpot10748.sql`, `corpot10748-media.tgz` (about 3.4 GB, 3,772 files; the photos are JPEGs, so the archive is barely smaller than the files), `staging.env` (written 2026-12-09; secrets as `{...}` placeholders, filled in on the server) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; deschakel's order worked):

1. Code: Cloudways "Deployment via Git", repo `appdezign/corpotfotografie-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o` **interactively** (filarank credentials, Deploy lessons).
2. `.env` from `corpot-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `corpot-deploy/corpot10748.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `corpot10748-media.tgz` with **SFTP in PhpStorm** from `__migrate/corpot-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/corpot10748-media.tgz -C storage/app` and removes the archive; check the file count (3,772) and size, no `._*`. With 3.4 GB, check the disk space of the server first (`df -h`).
5. `public/storage` as a **relative** link: `rm -f public/storage && ln -s ../storage/app/public public/storage` (Deploy lessons); `php artisan migrate:status | grep -i pending` (expected: nothing); `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, media sync hourly, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 241 URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local (`corpot-compare/scripts`): the 4 menu URLs, text pass, screenshots at 1440 and 390; the sample albums (order by file name, `order.cjs`), the lightbox; every album 200; `lara:v4:verify --only=urls --base-url=https://v10.corpotfotografie.nl` (the 244 old URLs); the map on `v10.` (the Maps key); contact: **submit with a real address of the user's: both mails** (dev mailer); "Bel mij" from another page: the mail to the webmaster and the request in the admin; the Facebook box after "Alles accepteren".
12. Admin: open and save a page and an album; the front still identical afterwards.

## Switch

1. **Final sync** (plan task 19): content freeze on the v4 admin; a fresh production dump into `corpot490/.lara/dbdump/` and the production media into `corpot490/.lara/production_switch/media` (user); locally `v4_corpot` reloaded, `lara:v4:import --dry-run`, then `lara:v4:import` and `lara:v4:verify`; new albums since 2026-12-09 added to the media archive (or the whole archive again); a new dump for the server (backup of the staging database first in `corpot-deploy/backups/`).
2. **Cloudways**: add `www.corpotfotografie.nl` (primary) and `corpotfotografie.nl` (alias) to the v10 app; `.env`: `APP_ENV=production`, `APP_URL=https://www.corpotfotografie.nl`, the AuthSMTP mailer; `php artisan optimize:clear` first (Deploy lessons), then caches and `lara:route:cache`.
3. **DNS at webhost.company** (user): the root A record to **`95.179.176.155`**; `www` stays a CNAME to the root. `mail`, `smtp`, `pop`, `ftp` and `webmail` stay CNAMEs to the root and so follow it to Cloudways (user 2026-12-09: not used; mail is at Google, the v4 form sends through `mail.authsmtp.com`, FTP to the old host by its IP `217.180.14.64`; delete them later). MX, SPF, DMARC and the Google verification TXT unchanged. TTL 900 s: settled within about 15 minutes for most visitors.
4. **Let's Encrypt** in the v10 app for both names once DNS points to Cloudways (check the issue date and the names: `openssl s_client -servername www.corpotfotografie.nl -connect 95.179.176.155:443 | openssl x509 -noout -dates -ext subjectAltName`).
5. `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch` (the fonts stylesheet held the staging URL); sitemap again; `robots.txt` from the repo (`Allow: /`).
6. Old host: stays as the fallback until DNS has settled (a few days); the v4 contact form there keeps sending through AuthSMTP meanwhile. Then the user ends the website part of the hosting (the mail is at Google, not at mijn.host; check that nothing else of corpot uses the Plesk host before ending it).

After the switch: `http://`, non-www and `https://www` → `https://www.corpotfotografie.nl/…` with path and query, `/` → `/nl`, an unknown path 404, the 11 redirects and the 244 old URLs (`lara:v4:verify --only=urls --base-url=https://www.corpotfotografie.nl`), the contact form and the "Bel mij" popup with reCAPTCHA (first test of reCAPTCHA: only checked in production) and their mails through AuthSMTP, the map, `/admin/login`, the sitemap on the live host, Search Console (user); `v10.corpotfotografie.nl` removed from the app or redirected, and its DNS record can go.

## Updates

- 2026-12-09: theme decisions 1–4 done (see Open before staging); new tooling: `v4-site.php` `menu_items`, and the import keeps the e-mail and module pages core creates. After a form's first submit, `lara:v4:verify` warns about 1 page's menu fields until the import (or the admin Pages list) numbers core's new e-mail page: expected.
- 2026-12-09, staging (plan task 18): as listed under Staging; `lara:v4:verify --only=urls` on `v10.` ok (247 URLs); both forms with the dev mailer (Mailtrap); the Facebook box only after consent. The sitemap had an empty `<lastmod>` for an item without dates (fixed in the tooling's `GoogleSitemapGenerator`, `12502d0`).
- 2026-12-09, switch (plan task 19): **final sync skipped** (the dump was from that morning, the live albums matched, nothing changed in the v4 admin: user); the test rows removed with `corpot-deploy/staging-remove-test-rows.sql`; the domains on the app, `.env` production (AuthSMTP with `MAIL_ENCRYPTION=null`: the project's `config/mail.php` defaults to `tls`), `robots.txt` from the repo; **only the root A record changed**: `mail`, `smtp`, `pop`, `ftp` and `webmail` stay CNAMEs and follow the root (user: unused; FTP to the old host by IP); Let's Encrypt for the three names (until 2027-03-09); fonts and sitemap again.
- 2026-12-09, after the switch: the first live form submit failed with `Class "Lara\Front\Rules\ReCaptcha" not found`: the rule was in the v8 cores but **never in the v10 core** (up to 10.7.49), so every v10 site with a reCAPTCHA key in production had broken forms. Fixed in core **10.7.50** (`src/front/Rules/ReCaptcha.php`); corpot `a393d55`. Then both forms on live with reCAPTCHA, all mails through AuthSMTP (user); `lara:v4:verify --only=urls --base-url=https://www.corpotfotografie.nl` ok (247); the map and `/admin/login` (user). A 404 logged `no "admin" user found, serving an unsaved error page`: core stores error pages under a user named `admin`, corpot has `superadmin` and `webmaster`; the 404 page created once by tinker with `superadmin` as owner.
- After DNS has settled (open): Search Console sitemap (user); the `v10.` alias and its DNS record removed; the website part of the hosting at mijn.host ended (user).

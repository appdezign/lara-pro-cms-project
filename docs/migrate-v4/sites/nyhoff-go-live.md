# erwinnyhoff.nl: go-live checklist

CMS v4.9.00 (`nyhoff490`, theme `nyhoff54`, table prefix `next_`) → v10 (`nyhoff10751`, Lara CMS 10.7.51, theme `nyhoff`). The second v4 site after corpot (runbook `docs/migrate-v4/RUNBOOK.md`; everything after the import as the v8 runbook, step 18 and its Deploy lessons, and `sites/corpot-go-live.md`). Musician's site: 67 news items, 857 events (41 upcoming; the tour lists them, no event pages), 21 releases with 107 files (tracks and the like), 23 videos, 35 photo albums (34 published, 513 photos), 7 sliders, 6 pages, a contact form. Status: **on staging** since 2026-12-10 (Cloudways app with database `dtssqqurym`, `v10.erwinnyhoff.nl`).

**Not a Cloudways switch.** As corpot, the v4 site runs on the Plesk host at mijn.host (`217.180.14.64`, LiteSpeed). Go-live is a **DNS change** at the DNS host, with the old host as the fallback until DNS has settled; then the user ends the old hosting. The v10 staging app on Cloudways (`95.179.176.155`, corpot's server) becomes production by adding the live domains to it.

Live: https://www.erwinnyhoff.nl. DNS at `ns1|2|3.webhost.company` (TTL 900 s): the root an A record `217.180.14.64`; `www`, `mail`, `smtp`, `pop` and `ftp` CNAMEs **to the root** (no `webmail`); **`v10.erwinnyhoff.nl` already an A record to `95.179.176.155`**, answering 200 with the default Laravel page (an empty Cloudways Laravel app, checked 2026-12-10). Live redirects: `http://` → `https://` with the host kept; **the root without www is served as well (200, no redirect)**; `/` → `/nl/` (301); an unknown path shows the home page with 200 (v10: 404). The canonical host is `www` (`og:url`, sitemap). `robots.txt` disallows `/plesk-stat/`, `/admin/`, `/_pma/`; `/sitemap.xml` lists 9 URLs (v10: 153). Certificate: Let's Encrypt for the root, `www`, `ftp`, `mail`, `pop`, `smtp` (until 2027-02-24). Plan with every decision: `nyhoff490/.ai/plans/2026-12-10-migrate-v4-to-v10-nyhoff.md`; inventory: `sites/nyhoff-inventory.md`; screenshots, text pass and scripts: `nyhoff490/.ai/plans/nyhoff-compare/`.

Mail: MX **Zoho** (`mx.zoho.com`, `mx2`, `mx3`), SPF `v=spf1 a mx include:zohomail.com include:authsmtp.com ~all`, DMARC `p=none`; no DKIM record found at the usual Zoho selectors (`zmail`, `zoho`, `default`): whatever Zoho uses stays as it is. **Mail is not touched by the switch** (MX and TXT records stay). Note: the SPF's `a` follows the root A record, so after the switch it authorises the Cloudways server instead of the Plesk host; nothing sends from either (the forms use AuthSMTP), so this changes nothing in practice. The v4 contact form sends with PHPMailer through **AuthSMTP** (`USE_SMTP` true, `mail.authsmtp.com`, port 25, the credentials in `cms/config/config.php`; **the same AuthSMTP account as corpot**) from `standard_email` = `info@erwinnyhoff.nl`. v10 does the same from `company_email` (`info@erwinnyhoff.nl`).

## Repositories

- **`appdezign/erwinnyhoff-nl`, branch `v10`** (pushed 2026-12-10 at `1622266`): the site. The project at 10.7.51 (with the reCAPTCHA rule corpot needed, 10.7.50), the migration tooling, `laracms/app` with the types the site uses (blogs, docs, galleries, videos, events, contactforms, and the site type `releases`), `laracms/themes/nyhoff` (Cabin Condensed and Ruda from Google Fonts), `v4-site.php`, `scripts/site-types.php`, `config/google-fonts.php`, `config/consent.php` (cookie dialog in the site red, service `facebook`), the built assets. Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer publishes it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and both runbooks (worktree `__migrate/nyhoff10751-tooling`).

## Open before staging

- [x] **Staging app and database** (user): the Cloudways app behind `v10.erwinnyhoff.nl`, database and user `dtssqqurym`; it becomes production at the switch.
- [ ] **Other apps or hosts with nyhoff names** (user): none expected on the Cloudways server; the Plesk host keeps the CNAMEs `mail.`/`smtp.`/`pop.`/`ftp.` until they follow the root (see Switch).
- [x] **Google keys**: reCAPTCHA v2 (checkbox, as the base form) with the keys of the v4 `cms/config/config.php`: **the same Firmaq keys as corpot**, whose domain list must hold `erwinnyhoff.nl` (the live v4 form uses them, so it does; reCAPTCHA covers subdomains). Only checked with `APP_ENV=production`, so tested right after the switch. **No Maps key**: the contact page has no map (live has none; the settings have no address).
- [x] **GA4** (user, 2026-12-10): `CONSENT_GA4_ID=G-R1J2H68MCM`, `ANALYTICS_PROPERTY_ID=365455345` with the service-account file. v4 still loads the old Universal Analytics tag `UA-34821432-1`; v10 does not.
- [x] **Mail**: production through AuthSMTP with the v4 credentials (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, **`MAIL_ENCRYPTION=null`**: the project's `config/mail.php` defaults to `tls`, corpot lesson), `MAIL_FROM_ADDRESS="info@erwinnyhoff.nl"`, `MAIL_FROM_NAME="Erwin Nyhoff"`. Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="Erwin Nyhoff"`** (user).
- [x] **Redirects**: 93 in `seo_redirects` (from the import and `v4-site.php`): the menu pages (`/nl/nieuws.html` → `/nl/nieuws`, …), the record URLs whose v4 slug differs (dashes, `..`), the unpublished page Contactgegevens (`/nl/contactgegevens.html`, `/nl/contact/contactgegevens`) → `/nl/contact`, and the 7 press-kit files `/downloads/pers/…` → `/storage/downloads/pers/…`. News, album and release URLs keep their v4 form where it fits (`{slug}.html` only for types with tags: news and albums). `lara:v4:verify --only=urls` requests every old v4 URL (165, ok locally); run it again against staging with `--base-url`.
- [x] **www redirect**: `RedirectToCanonicalHost` sends the root to `https://www.` with path and query (only with `APP_ENV=production`; live serves both hosts); `/` → `/nl` (302; live 301 to `/nl/`).
- [x] **Sitemap**: v10 generates 153 URLs (the menu pages, 67 news items, 34 albums, 23 videos, 21 releases; no event pages: the events' show view is unpublished by `scripts/site-types.php`, and the generator lists detail pages only with a published show view, tooling `2dcdbc4`); live lists 9. Submit it in Search Console after the switch (user). The event detail routes still answer (core registers them from the controller), but nothing links them.
- [x] **robots.txt**: the repo version (`Allow: /`) in production; staging blocked with `printf` after every Pull.
- [x] **Theme decisions** (user 2026-12-10, plan): the Twitter box dropped; the Facebook box (sidebar and home) loads Facebook's page plugin only after marketing consent (service `facebook`), until then a link; no news comments; the metro tiles left out; Colofon and Bio English reachable but not in the menu; the contact form as live (name, e-mail, comment; no telephone); no map. To tell the client: album and release titles are shown whole (live cuts them at 40 characters), the home's "Laatste foto's" are the covers of the 6 newest albums (v4 picked featured photos by date), the cookie dialog differs from live's bar.
- [x] **No `admin` user** (`superadmin` and `webmaster`): core stores its error pages under a user named `admin`, so the 404 page is created once after the switch (corpot lesson: tinker with `superadmin` as owner), else a 404 logs `no "admin" user found, serving an unsaved error page`.
- [x] **Media**: only what v10 uses goes to the server: **709 files, 564 MB** (`media-files.txt`): the 589 files of the media library (albums, news, sliders, release covers, pages), the 107 files of the records (release tracks as mp3, documents) and 14 files linked in the texts (the press kit under `downloads/pers/` and its zip). An event's ticket link to `cafedeamer.nl/storage/…` is another site's, not ours. The demo install's leftovers in `storage/app/public` (127 files: UUID names, test PDFs) and `_fonts` (fetched on the server) stay out of the archive.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 21):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `nyhoff10751`, on `v10`):

```bash
php artisan lara:v4:verify                       # ok 16
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_nyhoff > ../nyhoff-deploy/nyhoff10751.sql
# the media archive: the files v10 references (media library, record files, text links), paths as stored
python3 …   # the list from curator.path, lara_object_files.entity_files and /storage/… in the texts (plan task 20)
python3 -c 'import tarfile; t = tarfile.open("../nyhoff-deploy/nyhoff10751-media.tgz", "w:gz"); [t.add("storage/app/public/" + p, arcname="public/" + p) for p in (l.strip() for l in open("../nyhoff-deploy/media-files.txt")) if p]; t.close()'
```

The deploy files live in **`__migrate/nyhoff-deploy/`**: `nyhoff10751.sql` (1 MB), `nyhoff10751-media.tgz` (556 MB, 709 files, no `._*`), `media-files.txt`, `staging.env` (written 2026-12-10; the database and dev-mailer values as `{...}` placeholders, filled in on the server). The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; corpot's order):

1. Code: Cloudways "Deployment via Git", repo `appdezign/erwinnyhoff-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o` **interactively** (filarank credentials, Deploy lessons).
2. `.env` from `nyhoff-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `nyhoff-deploy/nyhoff10751.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `nyhoff10751-media.tgz` with **SFTP in PhpStorm** from `__migrate/nyhoff-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/nyhoff10751-media.tgz -C storage/app` and removes the archive; check the file count (709) and size (564 MB), no `._*`.
5. `public/storage` as a **relative** link: `rm -f public/storage && ln -s ../storage/app/public public/storage` (Deploy lessons); `php artisan migrate:status | grep -i pending` (expected: nothing; the site migration that drops `location_id` from events is in the dump's migrations table); `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, media sync hourly, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 153 URLs on the staging host, none under `/nl/tour/`.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local (`nyhoff-compare/scripts`): the menu URLs, the text pass and screenshots at 1440 and 390; the tour (41 upcoming dates, as live), a release with the player (a track plays, the next follows), an album with the lightbox, a news item with its audio; `lara:v4:verify --only=urls --base-url=https://v10.erwinnyhoff.nl` (the old URLs and the press-kit redirects: on nginx they reach Laravel, unlike Herd); `scripts/interact.cjs`; contact: **submit with a real address of the user's** (dev mailer); the Facebook box after "Alles accepteren".
12. Admin: open and save a page, a news item, an event and a release (upload an mp3: `audio/mpeg` is accepted); the front still identical afterwards.

## Switch

1. **Final sync** (plan task 22): above all new tour dates. Content freeze on the v4 admin; a fresh production dump into `nyhoff490/.lara/dbdump/` and the production media into `nyhoff490/.lara/production_switch/media` (user); locally `v4_nyhoff` reloaded, `lara:v4:import --dry-run`, then `lara:v4:import` and `lara:v4:verify`; `scripts/site-types.php` again; new files added to the media archive (or the whole archive again); a new dump for the server (backup of the staging database first in `nyhoff-deploy/backups/`). Test rows from staging (form submits) removed with a `.sql` file in `nyhoff-deploy/`.
2. **Cloudways**: add `www.erwinnyhoff.nl` (primary) and `erwinnyhoff.nl` (alias) to the v10 app; `.env`: `APP_ENV=production`, `APP_URL=https://www.erwinnyhoff.nl`, the AuthSMTP mailer (`MAIL_ENCRYPTION=null`); `php artisan optimize:clear` first (Deploy lessons), then caches and `lara:route:cache`.
3. **DNS at webhost.company** (user): the root A record to **`95.179.176.155`**; `www` stays a CNAME to the root. `mail`, `smtp`, `pop` and `ftp` stay CNAMEs to the root and so follow it to Cloudways (as corpot: check with the user that they are unused: mail is at Zoho, the form sends through `mail.authsmtp.com`; FTP to the old host by its IP). MX, SPF, DMARC and any Zoho TXT records unchanged. TTL 900 s.
4. **Let's Encrypt** in the v10 app for both names once DNS points to Cloudways (check: `openssl s_client -servername www.erwinnyhoff.nl -connect 95.179.176.155:443 | openssl x509 -noout -dates -ext subjectAltName`).
5. `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch` (the fonts stylesheet held the staging URL); sitemap again; `robots.txt` from the repo (`Allow: /`); the 404 page (no `admin` user, above).
6. Old host: stays as the fallback until DNS has settled (a few days); the v4 form there keeps sending through AuthSMTP meanwhile. Then the user ends the website part of the hosting (check that nothing else of nyhoff uses the Plesk host).

After the switch: `http://`, non-www and `https://www` → `https://www.erwinnyhoff.nl/…` with path and query, `/` → `/nl`, an unknown path 404, the redirects and the old URLs (`lara:v4:verify --only=urls --base-url=https://www.erwinnyhoff.nl`), the contact form with reCAPTCHA (first test of reCAPTCHA: only checked in production) and its mails through AuthSMTP, the Facebook box after consent, `/admin/login`, the sitemap on the live host, Search Console (user); `v10.erwinnyhoff.nl` removed from the app or redirected, and its DNS record can go.

## Updates

- 2026-12-10, plan task 20: deploy files written; the sitemap left out the 835 event URLs after the generator change (`2dcdbc4`) and `scripts/site-types.php` (`f74b94c`).
- 2026-12-10, staging (plan task 21): as listed under Staging. PHP 8.4.28, Laravel 13.39.0; media 709 files (540M); sitemap 153 URLs; `lara:v4:verify --only=urls --base-url=https://v10.erwinnyhoff.nl` ok (165) and the 7 press-kit redirects 200; text, interactions and screenshots equal to local; the contact form's two mails in Mailtrap; the admin dashboard, saves and an mp3 upload (user). **Events sort (user):** the admin lists the newest first, the front stays ascending, as on the v8 sites (`scripts/site-types.php` `e1eeb6a`; staging by `nyhoff-deploy/2026-12-10-events-sort-desc.sql`). The contact test row is removed at the switch.

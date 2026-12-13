# swvzofriesland.nl: go-live checklist

CMS v4.9.00 (`swvzo490`, theme `swvzof55`, table prefix `next_`) → v10 (`swvzo10753`, Lara CMS 10.7.53, theme `swvzo`). The fifth v4 site after corpot, nyhoff, vdmeulen and hagel, and the largest (runbook `docs/migrate-v4/RUNBOOK.md`; everything after the import as the v8 runbook, step 18 and its Deploy lessons, and `sites/hagel-go-live.md`). The site of Samenwerkingsverband Zuidoost-Friesland VO: 49 pages (with the Ouders and Scholen sections), a month-calendar agenda (440 events), 114 documents, 25 school boards with their schools on a Google map, the team, pilots, vacancies and the contact form. Status: **on its way to staging** (plan task 19).

**Not a Cloudways switch.** As the other v4 sites, the v4 site runs on the host at mijn.host (`217.180.14.64`). Go-live is a **DNS change** at mijn.host; the v10 staging app on Cloudways (`95.179.176.155`, the server of corpot, nyhoff, vdmeulen and hagel) becomes production by adding the live domains to it. **The old hosting stays**: the intranet (`intranet.swvzofriesland.nl`, a separate application) keeps running there, untouched.

Live: https://www.swvzofriesland.nl. DNS at `ns1|2|3.mijn.host` (TTL 900 s), checked 2026-12-13: the root an A record `217.180.14.64`; **`www`, `intranet` and `mail` CNAMEs to the root**; `autodiscover` a CNAME to `autodiscover.outlook.com`; **`v10.swvzofriesland.nl` an A record to `95.179.176.155`** (200). Live redirects: `http://` → `https://` with the host kept; `https://swvzofriesland.nl/` and `https://www.…/` → `https://www.swvzofriesland.nl/nl/` (301), but **`https://swvzofriesland.nl/nl/` answers 200** on the root host; an unknown path under `/nl/` answers 200 with "Oeps: pagina niet gevonden", any other unknown path 302 → `/nl/q/` (the sitemap page; v10: 404 for both); `/admin` → `/admin/` → `/admin/v4.9.00/`. The canonical host is `www`. `robots.txt` 200 (`Disallow: /admin/`); `sitemap.xml` static with 19 URLs. Certificate on the old host: `*.swvzofriesland.nl` and the root, **until 2027-02-17** (it keeps serving the intranet). Plan with every decision: `swvzo490/.ai/plans/2026-12-12-migrate-v4-to-v10-swvzo.md`; inventory: `sites/swvzo-inventory.md`; screenshots and scripts: the session scratchpad `swvzo-compare/` (not kept).

Mail: **Microsoft 365** (MX `swvzofriesland-nl.mail.protection.outlook.com`, `autodiscover` at Microsoft), SPF `v=spf1 include:spf.protection.outlook.com include:authsmtp.com -all`, DMARC `p=quarantine`. **MX, SPF, DMARC and autodiscover are not touched.** v4's contact form sent through AuthSMTP (the account in `cms/config/config.php`, the same Firmaq account as corpot, nyhoff, vdmeulen and hagel; compared 2026-12-13) from `standard_email`; **v10 sends the same way from `info@swvzofriesland.nl`**, which the SPF already allows.

## Repositories

- **`appdezign/swvzofriesland-nl`, branch `v10`** (`f621765`; pushed up to `a8b43eb`): the site. The project at 10.7.53, the migration tooling, `laracms/app` with the site types **`boards`**, **`jobs`** and **`pilots`** and the demo types extended (events, locations, team; `scripts/site-types.php`), `laracms/themes/swvzo` (the swvzof55 look in Tailwind 4), `v4-site.php`, `v8-overrides.php` (English unpublished, the title of home widget 3), the built assets. Not in git: `storage/app/public` (media), `public/storage` (run the link), `public/vendor` (composer publishes it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`** (`b1a255c`): the tooling and both runbooks (worktree `__migrate/swvzo10753-tooling`). New for this site: `V4Map` site types (`school` → `boards`, `schoolloc` → `locations`, `jobs`, `innov` → `pilots`), meta tags (`event_type` → tag "Vakanties"), events with unique slugs, `module_text`, `as_widget`, related items from v4 attachments with module 99 (a menu item), plain-text leads as a paragraph.

## Open before staging

- [ ] **Staging database** (user): the database name and user of the Cloudways app behind `v10.swvzofriesland.nl` (for `staging.env`).
- [ ] **`mail.swvzofriesland.nl`** (user): a CNAME to the root, so it would follow the root to Cloudways. The MX and autodiscover are at Microsoft and `https://mail.…` gives a certificate error, so it looks unused. **Proposal:** give it its own A record `217.180.14.64` together with `intranet`, so nothing changes for it; it can be removed later.
- [ ] **Google Maps key referrers** (user): the map (boards list "kaart", board pages, contact) uses the Maps key of the v4 config. Its HTTP referrers in the Google Cloud console must allow `v10.swvzofriesland.nl` and `www.swvzofriesland.nl`; checked on staging (the map shows its markers, 39 as live).
- [ ] **GA service-account file** (user, manual server step): it needs read access to GA4 property 361307900.
- [x] **GA4** (user, 2026-12-13): `CONSENT_GA4_ID=G-KTM8WDR500`, `ANALYTICS_PROPERTY_ID=361307900`; the setting `ga4_id` set by `scripts/site-types.php` (the import writes it only from `CONSENT_GA4_ID`, blank locally). v4 loads a dead Universal Analytics tag; v10 does not.
- [x] **Google keys**: reCAPTCHA v2 (checkbox) and Maps with the keys of the v4 config: **the same Firmaq keys as the other v4 sites** (compared 2026-12-13). reCAPTCHA covers subdomains and is checked only with `APP_ENV=production`, so the hint text is tested right after the switch. The local `.env` has no Google keys (the map is empty locally).
- [x] **Mail**: production through AuthSMTP (`production.env-changes.txt`: `MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, **`MAIL_ENCRYPTION=null`**: the project's `config/mail.php` defaults to `tls`, corpot lesson), from `info@swvzofriesland.nl`, name "SWV Zuidoost-Friesland". The contact form mails `company_email` (`info@swvzofriesland.nl`) and the visitor's confirmation. Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="SWV Zuidoost-Friesland"`** (user).
- [x] **Intranet** (user, 2026-12-12): before the root A record moves, `intranet` gets its **own A record `217.180.14.64`** (instead of the CNAME to the root), so it keeps working untouched. The home "Login" tile links to `https://intranet.swvzofriesland.nl/`.
- [x] **Redirects**: 387 in `seo_redirects` (every v4 `.html` URL, the event URLs with their dates, the cleaned trailing-dash slugs, the Tekstblokken pages to the vacancies and pilots lists, `/nl/over-ons*.html` → Onze organisatie). `lara:v4:verify --only=urls` requests every old v4 URL (480, all end in a 200 locally); run it again against staging with `--base-url`.
- [x] **www redirect**: `RedirectToCanonicalHost` sends the root to `https://www.` with path and query (only with `APP_ENV=production`; this also ends live's 200 on `https://swvzofriesland.nl/nl/`); `/` → `/nl`.
- [x] **The old admin path**: `ClearV4AdminRedirect` answers `/admin/v4.9.00/` with the "Het beheer is vernieuwd" page (200 locally).
- [x] **Unknown URLs**: the theme's 404 page with v4's texts ("Oeps: pagina niet gevonden"); English is unpublished (`v8-overrides.php`), so `/en/…` is a plain 404.
- [x] **Sitemap**: generated by v10 (live: 19 static URLs; v10 lists every published page, including the Ouders and Scholen sections, and the detail pages); check the count on staging. Submit it in Search Console after the switch (user).
- [x] **robots.txt**: the repo version (`Allow` all) in production; staging blocked with `printf` after every Pull.
- [x] **Theme decisions** (user 2026-12-12: the live look): measured against live at 1440, 1024, 768 and 390 (plan tasks 13 and 14: 61 page pairs, heights within 150 px, no horizontal overflow at 320). **To tell the client**: the cookie dialog is new; an unknown URL gives a 404 page (live: 200 with the same text, or a redirect to the sitemap page); the Ouders and Scholen sections show as unpublished folders in the admin while their pages are live (an exact copy of the v4 menu; switching a folder changes nothing); the agenda shows the events of the month (all 438 past events are kept, none in the future); the two newsletters of 2026 in Documentatie have no file (as live); the vacancies list is empty (all 17 imported unpublished).
- [x] **The 404 page and the reCAPTCHA hint**: `scripts/site-types.php` creates the 404 page and the `form.error_recaptcha_not_checked` translation; both are in the dump.
- [x] **Users**: `superadmin` and the four client users of v4 (Emile, Elles, EllesD, Joelle; their v4 password hashes). v4's `admin`, `firmaq`, `Cora` and the deleted users left out.
- [x] **Admin save** (plan task 16): two pages (lists, image and gallery), a news item, an event, a document, a team member, a board, a location, a pilot and both home widgets save, and the front stays the same (text and heights) after the theme fixes and the plain-text-lead import fix. Home widget 3 got the title "Welkom" (the admin requires one; the home hides it). **Core bug for laracms10**: a type without a status section (locations) writes its hidden `publish_from` back shifted by the UTC offset on every save; nothing visible.
- [x] **Media**: only what v10 uses goes to the server: **180 files, 231 MB** (`media-files.txt`): the 27 files of the media library (board logos, news images, sliders, pilots), the 148 document files (unpublished documents keep theirs) and 5 files linked in the texts (`images/…`). The old `schools` logos, the demo install's leftovers and `_fonts` (fetched on the server) stay out.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 19):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file`, `fpassthru` and `putenv`** (disabled by default).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `swvzo10753`, on `v10`):

```bash
php artisan lara:v4:verify                       # ok 19, warning 5 (the site script's changes after the import, the 404 page, two links to unpublished vacancies)
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_swvzo > ../swvzo-deploy/swvzo10753.sql
# media-files.txt: curator.path, the doc_filename of lara_object_files and /storage/… links in the texts (scratchpad medialist.py)
python3 -c 'import tarfile; t = tarfile.open("../swvzo-deploy/swvzo10753-media.tgz", "w:gz"); [t.add("storage/app/public/" + p, arcname="public/" + p) for p in (l.rstrip("\n") for l in open("../swvzo-deploy/media-files.txt")) if p]; t.close()'
```

The deploy files live in **`__migrate/swvzo-deploy/`**: `swvzo10753.sql` (0.8 MB; after the admin-save check and its cleanup, no form submissions, no edit locks), `swvzo10753-media.tgz` (219 MB, 180 files, no `._*`), `media-files.txt`, `staging.env` (the database and dev-mailer values as `{...}` placeholders, filled in on the server), `production.env-changes.txt` (the lines for the switch, with the AuthSMTP credentials). The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; hagel's order):

1. Code: Cloudways "Deployment via Git", repo `appdezign/swvzofriesland-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o` **interactively** (filarank credentials, Deploy lessons).
2. `.env` from `swvzo-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `swvzo-deploy/swvzo10753.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `swvzo10753-media.tgz` with **SFTP in PhpStorm** from `__migrate/swvzo-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/swvzo10753-media.tgz -C storage/app` and removes the archive; check the file count (180) and size (231 MB), no `._*`.
5. `public/storage` as a **relative** link: `rm -f public/storage && ln -s ../storage/app/public public/storage` (Deploy lessons); `php artisan migrate:status | grep -i pending` (expected: nothing); `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, media sync hourly, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; check the URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local: the menu pages, a news item, the agenda (a month with events and holidays), Documentatie (a download), Ons team, Scholen & besturen (list and **kaart**: the map with 39 markers), a board page, the pilots, the vacancies, Contact (the map); text pass and screenshots at 1440 and 390; an unknown URL (404 page), `/admin/v4.9.00/` (the old-admin page); `lara:v4:verify --only=urls --base-url=https://v10.swvzofriesland.nl`; **submit the contact form with a real address of the user's** (dev mailer).
12. Admin: the user logs in, opens the contact form requests and saves a page; the front stays the same.

## Switch

1. **Final sync** (plan task 20) if the v4 admin changed since the dump of 2026-12-12: content freeze on the v4 admin; a fresh production dump into `swvzo490/.lara/production_switch/dbdump/` and the production media into `swvzo490/.lara/production_switch/media` (user); locally `v4_swvzo` reloaded, `lara:v4:import --dry-run`, then `lara:v4:import --fresh`, **`scripts/site-types.php` again** (the fresh import removes the 404 page; the site script sets the module page titles, the editor-safe markup, the telephone and GA4 settings), `lara:route:cache`, `lara:v4:verify`; new files added to the media archive; a new dump for the server (backup of the staging database first in `swvzo-deploy/backups/`). Test rows from staging (form submits) removed with a `.sql` file in `swvzo-deploy/`.
2. **DNS at mijn.host, first** (user): **`intranet` an A record `217.180.14.64`** instead of the CNAME (and `mail` as decided); check that `https://intranet.swvzofriesland.nl/` still answers from the old host before going on.
3. **Cloudways**: add `www.swvzofriesland.nl` (primary) and `swvzofriesland.nl` (alias) to the v10 app; `.env`: the lines of `swvzo-deploy/production.env-changes.txt`; `php artisan optimize:clear` first (Deploy lessons), then caches and `lara:route:cache`.
4. **DNS at mijn.host** (user): the root A record to **`95.179.176.155`**; `www` stays a CNAME to the root and follows it. **MX, SPF, DMARC and `autodiscover` stay as they are.** TTL 900 s.
5. **Let's Encrypt** in the v10 app for `www` and the root (and `v10.` until cleanup) once DNS points to Cloudways (check: `openssl s_client -servername www.swvzofriesland.nl -connect 95.179.176.155:443 | openssl x509 -noout -dates -ext subjectAltName`).
6. `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch` (the fonts stylesheet held the staging URL); sitemap again; `robots.txt` from the repo.
7. Old host: keeps the intranet (and is the fallback for the website until DNS has settled). Ending that hosting is the user's call, after the intranet has a new home.

After the switch: `http://`, non-www and `https://www` → `https://www.swvzofriesland.nl/…` with path and query, `/` → `/nl`, an unknown path 404, the redirects and the old URLs (`lara:v4:verify --only=urls --base-url=https://www.swvzofriesland.nl`), the old admin path, **the intranet still on the old host**, the map, the contact form checks **without mail to the client** (v8 runbook "Live form checks": a rejected submit from here, 422 for `g-recaptcha-response` with the Dutch hint; one mail through the production `smtp` mailer to the user's own address; never a real submit of the live form), `/admin/login` and the dashboard (GA), the sitemap on the live host, Search Console (user); `v10.swvzofriesland.nl` removed from the app or redirected, and its DNS record can go.

## Updates

- 2026-12-13, plan task 18: deploy files written (`swvzo10753.sql`, `swvzo10753-media.tgz` 180 files, `media-files.txt`, `staging.env`, `production.env-changes.txt`); live DNS, redirects, certificate and mail records checked; the v4 keys and the AuthSMTP account compared with hagel's (the same); GA4 from the user.

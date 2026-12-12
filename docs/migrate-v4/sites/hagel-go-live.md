# hagelbestendigdak.com: go-live checklist

CMS v4.9.00 (`hagel490`, theme `hagel54`, table prefix `next_`) → v10 (`hagel10752`, Lara CMS 10.7.52, theme `hagel`). The fourth v4 site after corpot, nyhoff and vdmeulen (runbook `docs/migrate-v4/RUNBOOK.md`; everything after the import as the v8 runbook, step 18 and its Deploy lessons, and `sites/vdmeulen-go-live.md`). A one-page landing site of Inventive Repair (inventiverepair.nl): the home page with a hero ("Bel mij" opens a call-me pop-up, "Offerte" links to the quote form), three text blocks and the footer, and the quote form at `/nl/offerte`. Status: **on its way to staging** (plan task 19).

**Not a Cloudways switch.** As corpot, nyhoff and vdmeulen, the v4 site runs on the host at mijn.host (LiteSpeed, `217.180.14.64`). Go-live is a **DNS change** at mijn.host, with the old host as the fallback until DNS has settled; then the user ends the old hosting. The v10 staging app on Cloudways (`95.179.176.155`, the server of inventiverepair.nl, corpot, nyhoff and vdmeulen) becomes production by adding the live domains to it.

Live: https://www.hagelbestendigdak.com. DNS at `ns1|2|3.mijn.host` (TTL 900 s), checked 2026-12-12: the root an A record `217.180.14.64`; `www`, **`mail`**, `pop`, `smtp` and `ftp` CNAMEs **to the root**; **`v10.hagelbestendigdak.com` already an A record to `95.179.176.155`** (200, an empty app). Live redirects: `http://` → `https://` with the host kept; the root → `www` (301); `https://www.…/` → `/nl/` (301); an unknown path gives **500** (v10: 404); `/nl/home.html` and `/nl/offerte.html` 200; `/admin` → `/admin/` → `/admin/v4.9.00/`. The canonical host is `www`. `robots.txt` 200; `sitemap.xml` static with 1 URL. Certificate on the old host: `www`, root, `mail`, `pop`, `smtp`, `ftp`, **until 2027-02-24** (only matters for the fallback and the mail). Plan with every decision: `hagel490/.ai/plans/2026-12-12-migrate-v4-to-v10-hagel.md`; inventory: `sites/hagel-inventory.md`; screenshots and scripts: the session scratchpad `hagel-compare/` (not kept).

Mail: **MX `mail.hagelbestendigdak.com`, a CNAME to the root: the mail of this domain is at the old host**, so moving the root moves the mail host too (see Switch, step 3). No SPF, no DMARC. v4's forms sent with PHPMailer `IsMail()` (no SMTP) from and to `info@inventiverepair.nl`. **v10 sends through AuthSMTP from `info@inventiverepair.nl`** (`MAIL_HOST=mail.authsmtp.com`, the account of the inventiverepair.nl app, the same as corpot's, nyhoff's and vdmeulen's); inventiverepair.nl's SPF (`include:authsmtp.com`) covers it, so hagelbestendigdak.com needs no SPF for the forms.

## Repositories

- **`appdezign/hagelbestendigdak-com`, branch `v10`** (`e0f3e42`): the site. The project at 10.7.52, the migration tooling, `laracms/app` with the types the site uses (pages, the demo's blogs/docs/galleries, and the form types **`callmeforms`** and **`quoteforms`** built by `scripts/site-types.php`), `laracms/themes/hagel` (Roboto from Google Fonts, served locally), `v4-site.php`, `config/google-fonts.php`, the built assets. Not in git: `storage/app/public` (media), `public/storage` (run the link), `public/vendor` (composer publishes it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`** (`097668a`): the tooling and both runbooks (worktree `__migrate/hagel10752-tooling`). New for this site: `V4Map` kind `site-form` (`quoteform` → `quoteforms`), the `users` e-mail map in `v4-site.php`, no link text on a widget without a link, widgets get the hook (the v4 area) and type `text` the admin requires.

## Open before staging

- [ ] **Staging database** (user): the database name and user of the Cloudways app behind `v10.hagelbestendigdak.com` (for `staging.env`).
- [ ] **GA service-account file** (user, manual server step): it needs read access to GA4 property 569434832.
- [x] **Google keys**: reCAPTCHA v2 (checkbox) with the keys of the v4 `cms/config/config.php`: **the same Firmaq keys as corpot, nyhoff and vdmeulen** (compared 2026-12-12). reCAPTCHA covers subdomains and is only checked with `APP_ENV=production`, so it is tested right after the switch. The site shows no map (the Maps keys are in `staging.env` for completeness). The local `.env` has no Google keys.
- [x] **GA4** (user, 2026-12-12): a property of its own, `CONSENT_GA4_ID=G-ZTSYJTST7H`, `ANALYTICS_PROPERTY_ID=569434832`. v4 loads a dead Universal Analytics tag; v10 does not.
- [x] **Mail**: production through AuthSMTP (`production.env-changes.txt`: `MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, **`MAIL_ENCRYPTION=null`**: the project's `config/mail.php` defaults to `tls`, corpot lesson), from `info@inventiverepair.nl`, name "Inventive Repair". Both forms mail `company_email` (`info@inventiverepair.nl`) and the visitor's confirmation. Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="Inventive Repair"`** (user).
- [x] **Redirects**: 3 in `seo_redirects`: `/nl/home.html` → `/nl`, `/nl/offerte.html` → `/nl/offerte`, `/nl/belmij` → `/nl` (the call-me form's route; only the pop-up posts to it). `lara:v4:verify --only=urls` requests every old v4 URL (3, ok locally); run it again against staging with `--base-url`.
- [x] **www redirect**: `RedirectToCanonicalHost` sends the root to `https://www.` with path and query (only with `APP_ENV=production`); `/` → `/nl`.
- [x] **The old admin path**: `ClearV4AdminRedirect` answers `/admin/v4.9.00/` (live sends `/admin` there with a 301) with the "Het beheer is vernieuwd" page (200 locally).
- [x] **Sitemap**: generated by v10 (live: 1 static URL); check the count on staging. Submit it in Search Console after the switch (user).
- [x] **robots.txt**: the repo version (`Allow: /`) in production; staging blocked with `printf` after every Pull.
- [x] **Theme decisions** (user 2026-12-12: the live look): measured against live at 1440, 1024, 768 and 390 (within 3 px; content heights equal). **No menu bar**, as live (hagel54 has a menu template, live includes it nowhere). The home blocks are the widgets on the hooks `home1`–`home3`; the hero is the slider in category `home`. **To tell the client** (or decide): the cookie dialog is new (live has none); an unknown URL gives a 404 page (live: 500); the call-me pop-up and the quote form show their messages in the page (live reloads).
- [x] **Dead external links** in the widgets rewritten to the current inventiverepair.nl URLs (`scripts/site-types.php`), and the slider's link to `https://www.inventiverepair.nl/nl/contact`.
- [x] **The 404 page and the reCAPTCHA hint**: `scripts/site-types.php` creates the 404 page (superadmin as owner) and the `form.error_recaptcha_not_checked` translation; both are in the dump.
- [x] **Users**: `superadmin` and `webmaster` (**`info@inventiverepair.nl`**, user; v4's `admin` left out).
- [x] **Admin save** (plan task 16): Home, the three widgets and the slider save, and the front stays the same (text and layout). The editor drops link `title`s and the empty `alt`, and adds inline width/height on the logo in block 3; nothing visible.
- [x] **Media**: only what v10 uses goes to the server: **5 files, 2.4 MB** (`media-files.txt`): the 4 files of the media library (the slider and the three widget photos) and `images/InventiveRepair1.jpg` (linked in block 3). The 14 orphan slider files of another site and the demo install's leftovers stay out.

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 19):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (done by the user, 2026-12-12).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `hagel10752`, on `v10`):

```bash
php artisan lara:v4:verify                       # ok 10, warning 4 (the changes scripts/site-types.php makes after the import)
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_hagel > ../hagel-deploy/hagel10752.sql
# the media archive: the files v10 references (curator.path and /storage/… in the texts), paths as stored
python3 -c 'import tarfile; t = tarfile.open("../hagel-deploy/hagel10752-media.tgz", "w:gz"); [t.add("storage/app/public/" + p, arcname="public/" + p) for p in (l.strip() for l in open("../hagel-deploy/media-files.txt")) if p]; t.close()'
```

The deploy files live in **`__migrate/hagel-deploy/`**: `hagel10752.sql` (0.2 MB; the database before the admin-save test, without the local test submission), `hagel10752-media.tgz` (2.4 MB, 5 files, no `._*`), `media-files.txt`, `staging.env` (the database and dev-mailer values as `{...}` placeholders, filled in on the server), `production.env-changes.txt` (the lines for the switch, with the AuthSMTP credentials). The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; vdmeulen's order):

1. Code: Cloudways "Deployment via Git", repo `appdezign/hagelbestendigdak-com`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o` **interactively** (filarank credentials, Deploy lessons).
2. `.env` from `hagel-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `hagel-deploy/hagel10752.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `hagel10752-media.tgz` with **SFTP in PhpStorm** from `__migrate/hagel-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/hagel10752-media.tgz -C storage/app` and removes the archive; check the file count (5) and size (2.4 MB), no `._*`.
5. `public/storage` as a **relative** link: `rm -f public/storage && ln -s ../storage/app/public public/storage` (Deploy lessons); `php artisan migrate:status | grep -i pending` (expected: nothing); `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, media sync hourly, GA).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; check the URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local: `/nl` and `/nl/offerte` (text pass, screenshots at 1440 and 390), the call-me pop-up, an unknown URL (404 page), `/admin/v4.9.00/` (the old-admin page; nginx answers `….php` itself); `lara:v4:verify --only=urls --base-url=https://v10.hagelbestendigdak.com`; **submit both forms with a real address of the user's** (dev mailer).
12. Admin: the user opens the form requests (Bel-mij and Offerte) and saves a page and a widget; the front stays the same.

## Switch

1. **Final sync** (plan task 20) if the v4 admin changed since the dump of 2026-12-11: content freeze on the v4 admin; a fresh production dump into `hagel490/.lara/production_switch/dbdump/` and the production media into `hagel490/.lara/production_switch/media` (user); locally `v4_hagel` reloaded, `lara:v4:import --dry-run`, then `lara:v4:import --fresh`, **`scripts/site-types.php` again** (the fresh import removes the 404 page and brings back the v4 links), `lara:v4:verify`; new files added to the media archive; a new dump for the server (backup of the staging database first in `hagel-deploy/backups/`). Test rows from staging (form submits) removed with a `.sql` file in `hagel-deploy/`.
2. **Cloudways**: add `www.hagelbestendigdak.com` (primary) and `hagelbestendigdak.com` (alias) to the v10 app; `.env`: the lines of `hagel-deploy/production.env-changes.txt`; `php artisan optimize:clear` first (Deploy lessons), then caches and `lara:route:cache`.
3. **DNS at mijn.host** (user): **first the mail decision** (ask the user: are `@hagelbestendigdak.com` mailboxes used?).
   - **Used:** before the root moves, give `mail` (and `pop`, `smtp`, `ftp`) an **A record `217.180.14.64`** instead of the CNAME to the root, so the MX keeps pointing at the old host; check with `dig +short mail.hagelbestendigdak.com` on every name server; the old host then has to stay for the mail (do not end that part of the hosting).
   - **Not used:** they may follow the root to Cloudways, as on vdmeulen (the MX then points at a server without mail; nothing is lost).
   Then the root A record to **`95.179.176.155`**; `www` stays a CNAME to the root and follows it. TTL 900 s.
4. **Let's Encrypt** in the v10 app for `www` and the root (and `v10.` until cleanup) once DNS points to Cloudways (check: `openssl s_client -servername www.hagelbestendigdak.com -connect 95.179.176.155:443 | openssl x509 -noout -dates -ext subjectAltName`).
5. `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch` (the fonts stylesheet held the staging URL); sitemap again; `robots.txt` from the repo (`Allow: /`).
6. Old host: stays as the fallback until DNS has settled (a few days). Then the user ends the website part of the hosting (and the mail part only when the mailboxes are not used).

After the switch: `http://`, non-www and `https://www` → `https://www.hagelbestendigdak.com/…` with path and query, `/` → `/nl`, an unknown path 404, the redirects and the old URLs (`lara:v4:verify --only=urls --base-url=https://www.hagelbestendigdak.com`), the old admin path (`/admin/v4.9.00/` → the "Het beheer is vernieuwd" page), the form checks **without mail to the client** (v8 runbook "Live form checks": a rejected submit of each form from here, 422 for `g-recaptcha-response` with the Dutch hint; one mail through the production `smtp` mailer to the user's own address; never a real submit of a live form), the MX and the mail if kept, `/admin/login` and the dashboard, the sitemap on the live host, Search Console (user); `v10.hagelbestendigdak.com` removed from the app or redirected, and its DNS record can go.

## Updates

- 2026-12-12, plan task 18: deploy files written (`hagel10752.sql`, `hagel10752-media.tgz` 5 files, `media-files.txt`, `staging.env`, `production.env-changes.txt`); live DNS, redirects, certificate and mail records checked; the v4 keys compared with vdmeulen's (the same); the AuthSMTP account is inventiverepair.nl's.

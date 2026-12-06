# deschakel-ameland.nl: go-live checklist

v8.2.46 (`oposcha8246`, theme `schakel`) → v10 (`oposcha10746`, Lara CMS 10.7.46, theme `schakel`). General steps: runbook step 18 (with its Deploy lessons). The second of three almost identical sites of Openbaar Primair Onderwijs Ameland, after ienster-ameland.nl (live 2026-12-06; its go-live list `sites/ienster-go-live.md` is the model for this one); opo-ameland.nl (`opoame8246`, theme `opo`) follows. **Contract: the sites must be identical**: the `schakel` theme is ienster's `ienster` theme renamed, apart from the logo (fixes found here were brought back to ienster, `371e23e`). Status 2026-12-06: **live** (switched in the evening; the v8 app is the fallback without domains, crons and mail).

Live: https://www.deschakel-ameland.nl on the Cloudways server at `95.179.176.155` (the same server as ienster-ameland.nl), nginx, not behind Cloudflare. DNS at `ns1|2|3.webhost.company`; the root `95.179.176.155`, `www` a CNAME to the root; **`v10.deschakel-ameland.nl` already resolves** (A record to `95.179.176.155`) and answers **403** (checked 2026-12-06). `http://www` → `https://www` 301 with path and query; `deschakel-ameland.nl/*` → `https://www.deschakel-ameland.nl/` 301 **without the path** (Cloudways' www redirect). `/` → `/nl` (302); **`/en` 500** on live (v10: 404, English unpublished). An unknown path shows the home page with 200 (v8 catch-all; v10: the site's 404 page). `robots.txt` `Allow: /`; sitemap `/sitemap.xml` with 614 URLs (587 unique). Plan with every decision: `oposcha8246/.ai/plans/2026-12-06-migrate-v8-to-v10-schakel.md`; inventory: `sites/schakel-inventory.md`; screenshots, text pass and scripts: `oposcha8246/.ai/plans/schakel-compare/`.

Mail: the site's own domain has MX Zoho (`mx.zohomail.com`), SPF `v=spf1 include:sendinblue.com ~all`, no DMARC. **The form mail is not sent from that domain**: v8 and v10 send it from `company_email` = `schakel@opo-ameland.nl`, through AuthSMTP (the same AuthSMTP account as ienster; `mail.authsmtp.com`, port 25). `opo-ameland.nl`'s SPF includes `authsmtp.com` (checked 2026-12-06).

## Repositories

- **`appdezign/deschakel-ameland-nl`, branch `v10`** (pushed 2026-12-06, `daa79c5`): the site. The project at 10.7.46, the migration tooling, the generated `laracms/app` (identical to ienster's: blog, team, event, doc, gallery, video, link, job, newsletter, contactform; portfolio, faq, location, classicform skipped), the Brevo newsletter sync (as ienster: `laracms/app/Brevo`, `config/brevo.php`, hourly in `routes/console.php`, tests in `tests/Feature/Site`), `laracms/themes/schakel` (Roboto and Kalam from Google Fonts), `lang/vendor`, `v8-overrides.php` (English unpublished), `config/google-fonts.php` (key `schakel`), the built assets. No `v8-fields.php`. Not in git: `storage/app/public` (media), `public/storage` (run `storage:link`), `public/vendor` (composer copies it), `public/sitemap.xml` (generated). After go-live: `main`/`develop` from `v10`, tag `v1.0.0`; Cloudways "Deployment via Git" on `main`.
- **`appdezign/lara-pro-cms-project`, branch `v8-migration`**: the tooling and the runbook (worktree `__migrate/oposcha10746-tooling`). No tooling changes for deschakel.
- After go-live: the site repo the only remote, `main`/`develop`, a version tag; project tags and the tooling worktree removed.

## Open before staging

- [x] **Staging app and database** (user, 2026-12-06: database `dsxqgvrptq`): a v10 Cloudways app on the same server for `https://v10.deschakel-ameland.nl` (it becomes production at the switch), Let's Encrypt for `v10.`; the database name goes into `staging.env`.
- [x] **Other apps with deschakel domains**: none (user, 2026-12-06).
- [x] **Google keys**: the deschakel v8 app uses **the same reCAPTCHA and Maps keys as ienster** (compared 2026-12-06). On ienster the Maps key allowed `v10.` and reCAPTCHA worked after the switch; to check that both keys also cover the deschakel domains (user, in the Google consoles; or right after the switch). reCAPTCHA is only checked with `APP_ENV=production`.
- [x] **GA4**: `CONSENT_GA4_ID=G-FQDZQG1QZ9` (v8 setting); staging then counts in the live property. Dashboard: `ANALYTICS_PROPERTY_ID=446486619` with the service-account file.
- [x] **Brevo**: as ienster: the sync in the code, **`BREVO_API_KEY` empty** on staging and production (the account's IP allow-list refuses the server; the sites will be replaced in 2027). deschakel has **no newsletters** (the v8 sync never stored one; `last_brevo_sync` 2024-06-17); the list shows "Er zijn (nog) geen nieuwsbrieven beschikbaar", as live. `BREVO_FORM_URL` = deschakel's own v8 `SENDINBLUE_FORM_URL` (the footer sign-up form; in `staging.env`).
- [x] **Mail**: the contact form is in use (74 entries, last 2026-10-29). Production: AuthSMTP as the v8 app (`MAIL_MAILER=smtp`, `MAIL_HOST=mail.authsmtp.com`, `MAIL_PORT=25`, `MAIL_ENCRYPTION=null`, username/password from the v8 `.env`). Form mail from `company_email` (`schakel@opo-ameland.nl`, as v8). `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME` `schakel@opo-ameland.nl` / `"OBS De Schakel"` (as ienster's choice; in `staging.env`). Staging: the `dev` mailer for the webmaster copy, `log` for the rest.
- [x] **`APP_NAME="OBS De Schakel"`** (user).
- [x] **Languages**: Dutch only; English unpublished by `v8-overrides.php` (`/en` 404; live 500).
- [x] **www redirect**: `RedirectToCanonicalHost` keeps path and query (only with `APP_ENV=production`; live drops the path). Check after the switch.
- [x] **Sitemap**: v10 generates 611 URLs (584 unique), live 614 (587 unique). The differences are expected, the same three as ienster: `/en/` (unpublished), `/nl/informatie` and `/nl/nieuws` (menu parents that redirect). Submit it in Search Console after the switch (user).
- [x] **Duplicate event slugs** (known, as v8): 4 slugs shared by 31 published past events; one URL shows one event, as on live.
- [x] **Past events**: there are no upcoming events (the newest 2026-08-10), the agenda list is empty on both. A past event URL redirects (302) to the agenda on live and answers 404 in v10; nothing links to them.
- [x] **News** (new against ienster: 221 published posts): the theme's news views as v8 (the text of 194 posts is in the lead; the detail shows it when the body is empty).
- [x] **Cookie banner**, **404 page**, **fonts**: as ienster (`php artisan google-fonts:fetch` on the server after `APP_URL` is set, again after the switch).

## Staging

**Manual server steps first** (they are in no repo; remind the user again before the first deploy, plan task 16):

- Cloudways PHP **8.4**, and enable **`tmpfile`, `highlight_file` and `fpassthru`** (Application Settings → PHP: remove them from `disable_functions`).
- Upload the Google Analytics service-account file by hand to **`storage/app/analytics/service-account-lara-dash.json`**; without it the admin dashboard errors on the first deploy.

Locally (in `oposcha10746`, on `v10`):

```bash
php artisan lara:v8:verify -v                    # ok 28, no warnings
mysqldump -h127.0.0.1 -uroot --single-transaction --routines --skip-tz-utc v10_oposcha > ../oposcha-deploy/oposcha10746.sql
python3 -c 'import tarfile; t = tarfile.open("../oposcha-deploy/oposcha10746-media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") or i.name.split("/")[-1].startswith("._") else i); t.close()'
```

The deploy files live in **`__migrate/oposcha-deploy/`**: `oposcha10746.sql`, `oposcha10746-media.tgz` (`storage/app/public` without `_fonts`; about 450 MB, 390 files), `staging.env` (written; secrets as `{...}` placeholders) and `backups/`. The dump holds user password hashes: never in a repo or the home folder.

On the server, guided one step at a time (runbook step 18 and its Deploy lessons; ienster's order worked):

1. Code: Cloudways "Deployment via Git", repo `appdezign/deschakel-ameland-nl`, branch `v10`, Pull. `php -v` (8.4). Create `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics` (not in git), then `composer install --no-dev -o`.
2. `.env` from `oposcha-deploy/staging.env` (fill in the `{...}` values; keep the server's DB settings; `key:generate`).
3. Database: the user imports `oposcha-deploy/oposcha10746.sql` with **TablePlus** (check a page from here right after).
4. Media: the user uploads `oposcha10746-media.tgz` with **SFTP in PhpStorm** from `__migrate/oposcha-deploy/` to `public_html/storage/app/`, then `rm -rf storage/app/public && tar -xzf storage/app/oposcha10746-media.tgz -C storage/app` and removes the archive; check the file count (390), no `._*`.
5. `rm -f public/storage && php artisan storage:link`, `php artisan migrate:status | grep -i pending` (expected: nothing), `php artisan google-fonts:fetch`.
6. Caches: `php artisan optimize:clear && php artisan responsecache:clear && php artisan cache:clear && php artisan lara:route:cache`.
7. Scheduler cron: `* * * * * cd {app root} && php artisan schedule:run >> /dev/null 2>&1` (sitemap daily, GA; the Brevo task does nothing without a key).
8. Sitemap once: `php artisan schedule:test --name=google-sitemap`; 611 URLs on the staging host.
9. Block indexing of staging (`robots.txt` `Disallow: /`, with `printf`; again after each Pull).
10. GA service-account file (manual step above); the admin dashboard.
11. Front, checked from here against local (`schakel-compare/scripts`): all menu URLs, text pass, screenshots; the news list and a news item, a team member, the documents and a download, the empty agenda and newsletter lists, vacatures, contact (the map; **submit with a real address of the user's: both mails**), the 404 page, `/en` 404; every news, team and document detail page.
12. Admin: open and save a page, a news item, a document; the front still identical afterwards.

**Done (2026-12-06, guided):** PHP 8.4 with the three functions; Pull `v10` (`daa79c5`); `storage/framework/{cache/data,sessions,views}` and `storage/app/analytics`; `composer install --no-dev -o` **interactively** (filarank credentials, Deploy lessons); `.env` from `staging.env`, `key:generate`; database `dsxqgvrptq` (TablePlus); media 390 files, no `._*`; **`public/storage` as a relative link** (the absolute one from `storage:link` was not served: Deploy lessons); fonts; caches + `lara:route:cache`; scheduler cron; sitemap 611 staging URLs; `robots.txt` blocked; GA service-account file, dashboard with figures. Checked from here: 23 menu URLs same status as local, text pass of 26 pages identical, 253 detail pages 200, home and contact screenshots = local, the map works on `v10.` (the shared Maps key). User: contact form, both mails; saved Over ons, a news item and a document: all 254 pages unchanged.

## Switch

**No final sync** (user, 2026-12-06: content freeze on v8 in place; the first production dump of 2026-12-05 20:16 is the final one). Backups first in `oposcha-deploy/backups/` (the staging database before the switch). In Cloudways move the domains `deschakel-ameland.nl` and `www.deschakel-ameland.nl` from the v8 app to the v10 app (no DNS change), then Let's Encrypt in the v10 app (both names; check the issue date); `.env`: `APP_ENV=production`, `APP_URL=https://www.deschakel-ameland.nl`, the AuthSMTP mailer; `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch`; caches again after the domain move, sitemap again; `robots.txt` from the repo (`Allow: /`). The v8 app stays as the fallback: no domains, crons off (also its hourly Brevo sync), `MAIL_MAILER=log`.

After the switch: the www redirect with the path, `/` → `/nl`, `/en` 404, an unknown path 404, the contact form with reCAPTCHA and both mails, the footer sign-up form, `/admin/login`, the sitemap on the live host, Search Console (user).

**Done (2026-12-06 evening, guided, no sync):** backup `oposcha-deploy/backups/dsxqgvrptq-before-switch.sql`; v8 app: `MAIL_MAILER=log` + `config:clear`, crons off, domains removed; v10 app: primary `www.deschakel-ameland.nl`, alias `deschakel-ameland.nl`, `v10.` removed; Let's Encrypt in the v10 app (both names, issued 2026-12-06 16:57 UTC, until 2027-03-06); production `.env`; **`optimize:clear` needed after the `.env` change** (the cached staging config kept the non-www host at 200: Deploy lessons); fonts refetched (www), caches, `lara:route:cache`; `robots.txt` = repo; sitemap 611 www URLs. Checked from here: non-www and http → `https://www` with path and query, `/` → `/nl`, `/en` and an unknown path 404, `/admin` → login, reCAPTCHA loaded; 23 menu URLs, 26 texts, 253 detail pages, 23 images and files = local. User: contact form with reCAPTCHA, both mails through AuthSMTP; admin and dashboard; v8 crons off. **Left to the user:** the sitemap in Search Console; keep the v8 app a few weeks as fallback; the DNS record `v10.deschakel-ameland.nl` can go.

## Updates

(none yet)

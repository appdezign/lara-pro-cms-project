# Lara CMS v4 → v10 migration runbook

For the plain-PHP sites on **CMS v4.9.00** (Smarty, no composer, no git, PHP 7.4) that stayed behind when the v8 sites moved to v10. Five in December 2026: corpotfotografie.nl (first), autobedrijfvandermeulen.nl, erwinnyhoff.nl, hagelbestendigdak.com, swvzofriesland.nl. Do not assume they are identical: run the inventory on each.

Everything lives on the `v8-migration` branch of `lara-pro-cms-project`, next to the v8 tooling:

- `app/Console/Commands/LaraV4/`: the `lara:v4:*` commands (`inventory`, `prepare-target`, `import`, `verify`)
- `tests/Feature/LaraV4/`, `tests/Unit/LaraV4/`: their tests, on a v4 fixture (`tests/Fixtures/LaraV4/v4_fixture.sql`: the real v4.9.00 schema with made-up rows); `V4SourceConnectionTest` is skipped without a v4 source
- `config/v4-migration.php` and the `lara_v4` connection in `config/database.php`
- `v4-site.example.php`: the per-site decisions file
- this runbook; per site `docs/migrate-v4/sites/{site}-inventory.md`

The v10 writing side is shared with the v8 tooling: `SyncsRows` (write only what differs, `--fresh`), `DemoStandardTypes` (keep demo types through the rebuild), `SiteOverrides`. A fix there must keep the LaraV8 tests green.

The **v8 runbook** (`docs/migrate-v8/RUNBOOK.md`) still applies to everything after the import: client theme (step 14), site overrides (16), go-live and its deploy lessons (18), built assets in git, the local clone after go-live. This runbook only covers what differs for v4.

## Local setup per site

The user prepares the v4 side: `__migrate/{site}490` (a working copy of the live v4 site, served on PHP 7.4, with its local database), a production dump in `{site}490/.lara/dbdump/`, the production media in `{site}490/.lara/production_switch/media` (the v4 `cms/media` folder: `{module}/{language}/{media id}_{name}` plus editor uploads such as `images/`), and the empty site repository. Claude sets up the v10 side as in the v8 runbook (step 1: clone of `v8-migration` as `{site}{v10 release}`, branch `v10`, worktree `../{site}{release}-tooling` on `v8-migration` with its own `composer install` and `.env` copy, demo install, three Vite builds, Herd with PHP 8.4, `composer test`), then:

```bash
# v4 snapshot (the dump is MariaDB: utf8mb3 is unknown to MySQL 5.7)
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE v4_{site} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
sed 's/utf8mb3/utf8/g' {dump}.sql | mysql -h127.0.0.1 -uroot v4_{site}

# read-only user lara_v4_ro (once per machine), a GRANT per site
mysql -h127.0.0.1 -uroot -e "GRANT SELECT ON \`v4_{site}\`.* TO 'lara_v4_ro'@'127.0.0.1'; GRANT SELECT ON \`v4_{site}\`.* TO 'lara_v4_ro'@'localhost'; FLUSH PRIVILEGES"
```

```dotenv
APP_TIMEZONE=Europe/Amsterdam
LARA_V4_DB_DATABASE=v4_{site}
LARA_V4_DB_USERNAME=lara_v4_ro
LARA_V4_DB_PASSWORD={password}
LARA_V4_MEDIA_PATH=/absolute/path/to/{site}490/.lara/production_switch/media
LARA_V4_LANGUAGE=nl
LARA_V4_SITE_HOSTS=example.nl          # comma-separated, without www.
```

Check: `php artisan test --compact tests/Feature/LaraV4` (the connection test runs, not skipped).

| What | corpotfotografie.nl |
| --- | --- |
| v4 reference site (user, never written) | `__migrate/corpot490`, db `corpot490` |
| v4 snapshot (read-only) | db `v4_corpot` |
| v10 target | `__migrate/corpot10748`, db `v10_corpot` |
| deploy files | `__migrate/corpot-deploy/` |

## Steps

### 1. Inventory

```bash
php artisan lara:v4:inventory              # console
php artisan lara:v4:inventory --markdown   # save as docs/migrate-v4/sites/{site}-inventory.md
```

Modules with records (published/unpublished), records of small modules, album summary (sort order, photo counts, captions), categories, the menu tree with URLs, media rows against files (missing, orphans), SEO and layout rows, links in the text, settings, users, other tables, and **findings**. Click through the reference site for what the data does not show (what a page includes, what an unknown URL does). Agree the leave-outs with the user and write them into `v4-site.php`.

### 2. Site decisions: `v4-site.php`

Copy `v4-site.example.php` to `v4-site.php` in the site root (another path: `LARA_V4_SITE`). Site data: commit it to `v10`, never to `v8-migration`.

- `skip`: records left out per v4 module (ids, or `'*'` for the module), and `'categories'`.
- `unpublish`: records published in v4 but not reachable there (an unpublished menu item), imported unpublished.
- `users`: the v4 user names that get a v10 account.
- `redirects`: extra 301s (old path => new path), e.g. for a skipped page.
- `order`: records v4 sorts as equal (same `sort`), in the order the live site shows them, e.g. `'categories' => [516, 518, 504]`. v4 leaves ties to MySQL; the objects step reports unlisted ties.

### 3. Prepare the target

```bash
php artisan lara:v4:prepare-target --force
```

Destructive: removes the demo code and rebuilds the database with the core migrations and the essential seed. It keeps the standard types (blog, doc, gallery) and the demo types the v4 modules need (`V4Map` kind `demo`/`form`: video → `videos`, contactform → `contactforms`), with their code, entity rows, views and permissions (`DemoStandardTypes`). Never run it in the tooling worktree.

### 4. Import

```bash
php artisan lara:v4:import --dry-run
php artisan lara:v4:import                       # all steps
php artisan lara:v4:import content menus --fresh  # some steps; --fresh removes v10 rows v4 does not have
```

Steps, in this order (each depends on the ones before): **users, content, media, objects, menus, settings, urls**. Every step writes only what differs, so a rerun changes nothing; after the menus it runs `lara:menu:refresh-routenames` and `lara:route:cache` (`--no-routes` to skip). Run the first full import, then once with `--fresh` to remove the essential seed's pages and menu items (check the dry run: only seed ids). `-v` shows the info lines (what was left out and why).

What each step does (details in the class doc blocks):

- **users** (`V4UserImporter`): the names in `v4-site.php`, matched on email; role webmaster (v4 `isadmin` → superadmin); a new user gets a random password: send a reset link.
- **content** (`V4ContentImporter`): pages, albums, sliders, videos keep their v4 id; owner by email, else the first superadmin; `date_created` → `publish_from`. A record without any date gets its oldest media date (else 2000-01-01). Pages: lead + body → body; a **module page** per module menu item (id 900000 + menu id) for its SEO. Sliders as the v4 hero shows them. The gallery type is set to sort on `publish_from desc` and to hold the largest album (`media_max_gallery`). The column shortcodes `[kolom_1van2]` … become grid columns; a form's module page gets the text of page `contactgegevens` (corpot-337 shows it above the form).
- **media** (`V4MediaImporter`): files copied to `{resource slug}/{v4 file name}` on the entity's image disk, Curator rows, image links in v4 order; YouTube codes → `lara_object_videos`.
- **objects** (`V4ObjectImporter`): categories → tags (taxonomy default, per resource, nested set), links → taggables, `object_titles` → SEO, `menu_titles` → SEO of the module page; layout rows only reported.
- **menus** (`V4MenuImporter`): menu group 1 → menu 1 (folder → parent, pagina → page, module → entity or form); the first top-level page is home; the pages' home flag, position and menu route; **redirects** for every URL that changes.
- **settings** (`V4SystemImporter`): `V4Map::SETTINGS`, `ga4_id` from `CONSENT_GA4_ID`, languages published as active in v4.
- **urls** (`V4UrlRewriter`): `/cms/media/…` and `/cms/image/?src=…` → `/storage/…` (files outside the record media copied to the public disk), links to v4 pages → their redirect target, own absolute URLs → root-relative.

### 5. Verify

```bash
php artisan lara:v4:verify            # problems only
php artisan lara:v4:verify -v         # every check
php artisan lara:v4:verify --only=albums --only=urls --base-url=https://staging.example.nl
```

Changes nothing; exits with an error code on an error. Checks: **counts** (v4 minus the site's skips against v10), **sync** (every step as a dry run), **albums** (photo count, v4 order from its own query, featured image), **media** (files on disk, image links), **links** (v4 URLs left in the text), **urls** (every old v4 URL requested over HTTP with redirects followed; must end in a 200). Run it after the import, after the final sync and against staging (`--base-url`).

### 6. Theme, staging and go-live

As the v8 runbook, steps 14–18. Differences:

- The v4 site is **not on Cloudways**: go-live is a DNS change (A/`www` records only; MX, SPF and mail stay where they are), with the old host as the fallback until DNS has settled. The final sync is a fresh dump and media refresh, then `lara:v4:import` (dry run first) and `lara:v4:verify`.
- The contact form mail needs an SMTP route on Cloudways (the old host sent with PHP `mail()`).
- Media: the whole v4 media folder is a few GB; upload `storage/app/public` by SFTP, check count and size.
- **Before the first deploy: the dark-mode fix in the client theme's `app.css`** (v8 runbook, Gotchas: "The device's dark mode must change nothing"). A theme copied from `demo` has the problem.

## v4 facts (v4.9.00)

- Tables per language `lara_{lang}_*`: a module table plus `_meta` (by `object_id`), `categories`, `obj2cat` (`sortincat`), `media`, `menu`, `menu_group`, `menu_titles`, `object_titles`, `object2layout`; system tables `lara_system_*` (modules, settings, users, usergroups, templates, languages).
- Media files: `{media}/{module}/{lang}/{media_id}_{name}`; a caption equal to the file name is not a caption (`V4Source::isRealCaption()`).
- Routing: a menu item's `full_url` (`/nl/{slug}.html`); records below their module item (`/nl/portfolio/{slug}.html`, which is also v10's detail URL: no redirect needed). **Unpublished menu items still resolve** (only hidden from the navigation); an unknown URL shows the home page with status 200.
- Album photo order: `ORDER BY media_date {sortalbum}`, equal dates by `media_id` (MariaDB on production may order equal dates differently: one album on corpot). Album overview: `date_created DESC`.
- Zero dates (`0000-00-00`): the `lara_v4` connection is not strict; `V4Source::isEmpty()`/`date()` treat them as empty.
- `information_schema.table_rows` is wrong for these tables: always count.
- Settings: Universal Analytics and AddThis are dead (dropped with a reason); `display_default` and `language_default` have v10 equivalents elsewhere.

## Sites

### corpotfotografie.nl (first site, 2026-12)

Photographer's portfolio: 240 albums (3,809 photos, 3.2 GB), 3 pages, 15 home/page-title sliders, a contact form page with the text of page 43, one unpublished video. Plan: `corpot490/.ai/plans/2026-12-09-migrate-v4-to-v10-corpot.md`. Site repository: `appdezign/corpotfotografie-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch; Cloudways deploys `main`). Live since the evening of 2026-12-09 on the former staging app `pahvjqmdxg`. Local clone after go-live `__lara10_cloudways/_local/corpot10`, `https://corpot10.test`.

- Left out (user): pages 51–55 (51 a hidden duplicate of an album, redirected to the portfolio), the lorem widgets, category "Test", the v4 admin and Facebook review users; empty slider categories "widget" and "footer".
- Import: 8 redirects only (album URLs unchanged); album 105's slug ended in a dash (imported without, redirected); album 287 is published without photos (not in the v10 overview: to tell the client).
- `verify` on the local import: all checks ok except the home page (demo view until the client theme).
- Theme `corpot` (port of corpot-337, measured at four widths), the contact text from page 43 (unpublished, redirected), the category order in `v4-site.php`; `verify` ok 10.
- Go-live (evening of 2026-12-09): a **DNS change**, not a Cloudways domain move (the v4 site is on a Plesk host): the staging app got the domains, then only the root A record moved; the unused Plesk names (`mail`, `smtp`, `pop`, `ftp`, `webmail`, CNAMEs to the root) follow it (user). Final sync skipped (dump of that morning, nothing changed). Checklist with every step: `sites/corpot-go-live.md`.
- Found at go-live, for **every v10 site**: core up to 10.7.49 lacked `Lara\Front\Rules\ReCaptcha`, so a form submit in production with a reCAPTCHA key failed (500). Fixed in core 10.7.50: update the other sites. Core stores error pages under a user named `admin`: a site without one logs a warning on every 404 until its 404 page exists (corpot: created once by tinker).

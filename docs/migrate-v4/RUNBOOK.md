# Lara CMS v4 → v10 migration runbook

For the plain-PHP sites on **CMS v4.9.00** (Smarty, no composer, no git, PHP 7.4) that stayed behind when the v8 sites moved to v10. Five in December 2026: corpotfotografie.nl (first), autobedrijfvandermeulen.nl, erwinnyhoff.nl, hagelbestendigdak.com, swvzofriesland.nl. Do not assume they are identical: run the inventory on each.

Everything lives on the `v8-migration` branch of `lara-pro-cms-project`, next to the v8 tooling:

- `app/Console/Commands/LaraV4/`: the `lara:v4:*` commands (`inventory`, `prepare-target`, `import`, `verify`)
- `tests/Feature/LaraV4/`, `tests/Unit/LaraV4/`: their tests, on a v4 fixture (`tests/Fixtures/LaraV4/v4_fixture.sql`: the real v4.9.00 schema with made-up rows); `V4SourceConnectionTest` is skipped without a v4 source. `v4_fixture_next.sql` is the same rows on the older schema (below) plus the erwinnyhoff.nl modules (events, audio, news attachments, a press kit link); the `*NextTest` classes run every test on it, each fixture in its own database and media folder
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
LARA_V4_SITE_PATH=/absolute/path/to/{site}490   # optional: the v4 site root, for files the text links outside cms/media (a press kit in /downloads/)
LARA_V4_TABLE_PREFIX=lara_             # v4's DBPREFIX: lara_, or next_ on older sites (config.php of the v4 site)
```

Check: `php artisan test --compact tests/Feature/LaraV4` (the connection test runs, not skipped).

| What | corpotfotografie.nl |
| --- | --- |
| v4 reference site (user, never written) | `__migrate/corpot490`, db `corpot490` |
| v4 snapshot (read-only) | db `v4_corpot` |
| v10 target | `__migrate/corpot10748`, db `v10_corpot` |
| deploy files | `__migrate/corpot-deploy/` |

| What | erwinnyhoff.nl |
| --- | --- |
| v4 reference site (user, never written) | `__migrate/nyhoff490`, db `nyhoff490` |
| v4 snapshot (read-only) | db `v4_nyhoff`, prefix `next_` |
| v10 target | `__migrate/nyhoff10751`, db `v10_nyhoff` |
| deploy files | `__migrate/nyhoff-deploy/` |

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
- `users`: the v4 user names that get a v10 account; `name => email` gives the v10 account another address (hagelbestendigdak.com: `webmaster` → the client's own address), also on later runs (the user step matches on it).
- `redirects`: extra 301s (old path => new path), e.g. for a skipped page.
- `hidden`: unpublished v4 menu items that stay reachable at their own URL (out of the navigation, as v4 resolves them), e.g. a page linked from the footer; other unpublished items redirect to their nearest published parent.
- `list_only`: modules the theme only lists, without detail pages (erwinnyhoff.nl: the tour): no record redirects, and `verify` requests no record URLs.
- `as_page`: module menu items without a v10 type, imported as a page (`900000 + item id`) with a page menu item (autobedrijfvandermeulen.nl: Occasions).
- `menu_items`: extra menu items the v4 menu does not have, e.g. an unpublished form item that only routes a site form (corpotfotografie.nl and hagelbestendigdak.com: the call-me pop-up, `'form' => 'callmeforms'`, `'publish' => false`); add a redirect of its route to home, the pop-up only posts to it.
- `order`: records v4 sorts as equal (same `sort`), in the order the live site shows them, e.g. `'categories' => [516, 518, 504]`. v4 leaves ties to MySQL; the objects step reports unlisted ties.

### 3. Prepare the target

```bash
php artisan lara:v4:prepare-target --force
```

Destructive: removes the demo code and rebuilds the database with the core migrations and the essential seed. It keeps the standard types (blog, doc, gallery) and the demo types the v4 modules need (`V4Map` kind `demo`/`form`: video → `videos`, contactform → `contactforms`, events → `events`), with their code, entity rows, views and permissions (`DemoStandardTypes`). Never run it in the tooling worktree.

**Site types** (`V4Map` kind `site`, e.g. audio → `releases`) are not in the demo: build them in the site after `prepare-target`, with Lara's builder as the admin's "new entity" does (`HasLaraBuilder::buildEntity()`, `buildCustomField()`), in a rerunnable script in the site repo (erwinnyhoff.nl: `scripts/site-types.php`, run with `php artisan tinker scripts/site-types.php < /dev/null`; without `< /dev/null` tinker waits for input). Such a script must also: set `rule_state = 'enabled'` on every custom field (the admin's `checkRuleState()`; an empty one breaks the create/edit form, core `getFieldState()` has no default return), add the views and the six permissions per role, write the translations and export them to `lang/vendor` (the admin's `HasTranslations::exportTranslationsToFile()`). Changes to a kept demo type (erwinnyhoff.nl: events without the locations relation) go in the same script plus a site migration (`--path`). A string field gets a `varchar(255)` column: use type `text` (one-line input, text column) for long values such as ticket links. Uploads other than pdf/zip (mp3): add the MIME type to `lara.uploads.accepted_file_types` in `LaraAppServiceProvider::boot()`.

### 4. Import

```bash
php artisan lara:v4:import --dry-run
php artisan lara:v4:import                       # all steps
php artisan lara:v4:import content menus --fresh  # some steps; --fresh removes v10 rows v4 does not have
```

Steps, in this order (each depends on the ones before): **users, content, media, objects, menus, settings, urls**. Every step writes only what differs, so a rerun changes nothing; after the menus it runs `lara:menu:refresh-routenames` and `lara:route:cache` (`--no-routes` to skip). Run the first full import, then once with `--fresh` to remove the essential seed's pages and menu items (check the dry run: only seed ids). `-v` shows the info lines (what was left out and why).

What each step does (details in the class doc blocks):

- **users** (`V4UserImporter`): the names in `v4-site.php`, matched on email; role webmaster (v4 `isadmin` → superadmin); a new user gets a random password: send a reset link.
- **content** (`V4ContentImporter`): pages, albums, sliders, videos, news, events, audio keep their v4 id; owner by email, else the first superadmin; `date_created` → `publish_from`. A record without any date gets its oldest media date (else 2000-01-01). Pages: lead + body → body; a **module page** per module menu item (id 900000 + menu id) for its SEO. Sliders as the v4 hero shows them. The gallery type is set to sort on `publish_from desc` and to hold the largest album (`media_max_gallery`). The column shortcodes `[kolom_1van2]` … become the rich editor's grid (`grid-layout`, breakpoint `md`; v8's `ColumnShortcodes`; the client theme needs the `grid-layout` CSS); a form's module page gets the text of page `contactgegevens` (corpot-337 shows it above the form). Events: the meta columns as they are (venue as text, `url` → `ticket_url`), `publish_from` stays the record date (the v10 front shows only `publish_from <= now`: a start date there hides every upcoming date), unique slugs `{slug without -N}-{start date}[-{id}]` (v4 reuses them). Audio → releases: `release_date`, `itunes_link`, the credits after lead and body, `sort` → `position`. News attachments (`lara_{lang}_attachments`) to an audio track: a title and an `<audio>` player per track after the body.
- **media** (`V4MediaImporter`): images copied to `{resource slug}/{v4 file name}` on the entity's image disk, Curator rows, image links in v4 order; files (`filetype = doc`, e.g. mp3 tracks) to `{resource slug}/file/{v4 file name}` on the file disk and listed in `lara_object_files` (caption as title; audio in caption order, as v4 plays them); YouTube codes → `lara_object_videos`.
- **objects** (`V4ObjectImporter`): categories → tags (taxonomy default, per resource, nested set), links → taggables, `object_titles` → SEO, `menu_titles` → SEO of the module page; layout rows only reported.
- **menus** (`V4MenuImporter`): menu group 1 → menu 1 (folder → parent, pagina → page, module → entity or form); the first top-level page is home; the pages' home flag, position and menu route; **redirects** for every URL that changes.
- **settings** (`V4SystemImporter`): `V4Map::SETTINGS`, `ga4_id` from `CONSENT_GA4_ID`, languages published as active in v4.
- **urls** (`V4UrlRewriter`): `/cms/media/…` and `/cms/image/?src=…` → `/storage/…` (files outside the record media copied to the public disk), files in the v4 site root (`LARA_V4_SITE_PATH`, e.g. `/downloads/pers/…`) → `/storage/{same path}` (only the linked files are copied; add redirects for their old paths in `v4-site.php`), links to v4 pages → their redirect target, own absolute URLs → root-relative.

### 5. Verify

```bash
php artisan lara:v4:verify            # problems only
php artisan lara:v4:verify -v         # every check
php artisan lara:v4:verify --only=albums --only=urls --base-url=https://staging.example.nl
```

Changes nothing; exits with an error code on an error. Checks: **counts** (v4 minus the site's skips against v10; for dated records also the upcoming ones v4 shows against the v10 front), **sync** (every step as a dry run), **albums** (photo count, v4 order from its own query, featured image), **media** (files on disk, image links), **files** (file lists in v4 order, files on disk), **links** (v4 URLs left in the text), **urls** (every old v4 URL requested over HTTP with redirects followed; must end in a 200). Run it after the import, after the final sync and against staging (`--base-url`).

### 6. Theme, staging and go-live

As the v8 runbook, steps 14–18. Differences:

- The v4 site is **not on Cloudways**: go-live is a DNS change (A/`www` records only; MX, SPF and mail stay where they are), with the old host as the fallback until DNS has settled. The final sync is a fresh dump and media refresh, then `lara:v4:import` (dry run first) and `lara:v4:verify`.
- The contact form mail needs an SMTP route on Cloudways (the old host sent with PHP `mail()`).
- Media: the whole v4 media folder is a few GB; upload `storage/app/public` by SFTP, check count and size.
- **The old admin path** (2026-12-11): v4's `admin/index.php` answers `/admin` with a **301** to `/admin/v4.x.y/` (and Apache `/admin` → `/admin/` with a 301), and browsers keep it, so after the switch the client's `/admin` ends on the old path. `App\Http\Middleware\ClearV4AdminRedirect` (global, after the canonical-host redirect) answers every GET of `/admin/v4.\d+.\d+[/…]` with a page (200, Dutch) that sends `Clear-Site-Data: "cache"` and continues after a second to **`/admin?v10`**, a URL no 301 was stored for (Filament serves the same page there, and after login `redirect()->intended()` keeps the client on it); if the tab comes back within 10 s it stops with a button and the private-window hint instead of looping. Tested 2026-12-11 with a stored 301 (test server with v4's headers, then the v10 app): **Chrome 158** drops the stored 301 (afterwards `/admin` reaches the server); **Firefox 161** does not store v4's 301 at all (no `Cache-Control`; with an explicit `max-age` it stores it and the header clears it); **Safari 27** stores it and does not clear it, so it reaches the admin through `/admin?v10`, and a later `/admin` (the Dashboard link) passes the page once more. Nothing to do per site; telling the client about a private window is no longer needed. Limit: Cloudways' nginx answers every `….php` URL itself (404 when the file does not exist), so `/admin/v4.9.00/index.php` (a bookmarked deeper v4 URL) never reaches Laravel; left as is (user, 2026-12-11). Locally Herd passes it on, so test it on the server.
- **The admin's first save rewrites imported markup** (autobedrijfvandermeulen.nl staging, 2026-12-12): the rich editor (Filament/TipTap) keeps only what it has a node for. It unwraps unknown `<div>`s (v4's `<div class="pageBody">`, and the Tailwind grid `<div class="grid gap-8 md:grid-cols-2">` the import made of `[kolom_…]` up to 2026-12-12; corpot and nyhoff were converted after go-live, see below) and drops an image's `style` except width/height (`float: right; margin: 10px` → the photo moves above the text). Before staging, search the imported bodies for `style=`, `class=`, `<div`, `<table` and make each case editor-safe: columns as `grid-layout` (now the import), a floated photo beside text as an editor grid (text column + photo column, site script), or accept and tell the client. Check by saving a page in the admin and comparing the front.
  - **Converting a live site afterwards** (corpotfotografie.nl 1.0.3 and erwinnyhoff.nl 1.0.1, 2026-12-12): find the old grid in every text column of the local database (`LIKE '%class="grid gap-%'`; corpot: the contact text 906238 and the unpublished Contactgegevens page 43; nyhoff: not the contact page but Pers 4049, three rows of press photos). The theme gets the `.grid-layout` CSS (as vdmeulen's, with the old `gap-8` so the page renders the same) and a rebuild; the bodies change with a guarded `.sql` in `{site}-deploy/2026-12-12-editor-grid-bodies.sql` (`REPLACE` of the opening `<div class="grid …"><div>` and the column separator `</div>` CRLF `<div>` CRLF, only where the old markup is left, so a second run changes nothing; a check query counts old grids, new grids and columns). The same file runs locally first. Checks: the column positions at 1440 and 390 before, after and after a simulated save (`RichContentRenderer::make($body)->getEditor()->getHTML()`, written to the page and restored) identical; the live page's column HTML equal to local before the deploy (so the `.sql` hits in production). Deploy per site: a Cloudways backup, Pull `main`, caches, check the new CSS hash and the old page unchanged, then the `.sql` in TablePlus and `responsecache:clear`, then the page measured again on live (identical) and its text and links.
- **Browser editor vs. server save** (hagelbestendigdak.com staging, 2026-12-12): a save test on the server (a Livewire round trip of the edit page, or `RichContentRenderer`) does not show everything the browser editor changes. In the browser, TipTap also writes every list item as `<li><p>…</p></li>`; with the theme's paragraph margin each item grew (the first home block 51px taller). Give the client theme `li > p { margin: 0; line-height: inherit; }` in its text styles, and do the admin save check in a real browser on staging (step 12 of the go-live checklists).
- **Plain-text leads** (swvzofriesland.nl, 2026-12-13): v4 keeps the lead as plain text and prints it as it is (line breaks show as spaces); the admin's editor joins the lines without a space on the first save ("zetten.Via"). Since this fix the import stores a plain-text lead as one `<p>` with its whitespace collapsed (a lead with markup stays). The same save check showed what a theme must absorb: every `<li>` saved as `<li><p>`, `<p>&nbsp;</p>` as `<p></p>`, an empty text as `<p></p>` instead of NULL (so `body ?: lead` and `@if($x->body)` need a visible-content test).
- **Imported widgets need a hook and a type** (hagelbestendigdak.com, 2026-12-12): the admin requires both, so an imported widget without them cannot be saved. Since tooling `097668a` the import sets the hook from the v4 area (`home1`, `footer2`, …, when the widgets type offers it, else `content_bottom` with a warning) and the type `text`. A theme can place the blocks by hook (`LaraWidget::whereIn('hook', ['home1', …])`).
- **`putenv` must be enabled too** (hagelbestendigdak.com production, 2026-12-12): Cloudways disables `putenv` for PHP-FPM (the CLI has it). Core's `lara:route:cache` calls it (`LaraRouteCacheCommand::swapRoutesCachePath()`), so the admin's cache action (and saves that rebuild routes) fail with "Call to undefined function …putenv()" in the log, and the old route cache stays: a menu or slug change from the admin does not take effect until `php artisan lara:route:cache` over SSH. Remove `putenv` from `disable_functions` with the other three (manual server step); check by clearing the cache in the admin and looking at `bootstrap/cache/routes-v7*.php` (new time) and the log (nothing). A core guard (`function_exists('putenv')`) is proposed for laracms10.
- **Before the first deploy: the dark-mode fix in the client theme's `app.css`** (v8 runbook, Gotchas: "The device's dark mode must change nothing"). A theme copied from `demo` has the problem.

## v4 facts (v4.9.00)

- Tables per language `lara_{lang}_*`: a module table plus `_meta` (by `object_id`), `categories`, `obj2cat` (`sortincat`), `media`, `menu`, `menu_group`, `menu_titles`, `object_titles`, `object2layout`; system tables `lara_system_*` (modules, settings, users, usergroups, templates, languages).
- Media files: `{media}/{module}/{lang}/{media_id}_{name}`; a caption equal to the file name is not a caption (`V4Source::isRealCaption()`).
- Routing: a menu item's `full_url` (`/nl/{slug}.html`); records below their module item (`/nl/portfolio/{slug}.html`, which is also v10's detail URL: no redirect needed). **Unpublished menu items still resolve** (only hidden from the navigation); an unknown URL shows the home page with status 200.
- Album photo order: `ORDER BY media_date {sortalbum}`, equal dates by `media_id` (MariaDB on production may order equal dates differently: one album on corpot). Album overview: `date_created DESC`.
- Zero dates (`0000-00-00`): the `lara_v4` connection is not strict; `V4Source::isEmpty()`/`date()` treat them as empty.
- **Older schema** (erwinnyhoff.nl, DBPREFIX `next_`): no `widget`, `app`, `slug_lock`, `cat_text`, `image_alt`, `image_title`, `sortincat`, widgets_meta `url`/`url_title` (`V4Source::OPTIONAL_COLUMNS` reads them as null); layout rows in `obj2layout` + `system_layouts` instead of `object2layout` (`V4Source::layoutRows()`). Run the inventory: it names what it reads.
- Herd serves `storage/app/public{uri}` for any path, so a redirect from a file path that also exists there (the press kit) is never reached locally: check it in-process (`$kernel->handle(Request::create(…))`), not with curl. Cloudways' nginx has no such rule.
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

### erwinnyhoff.nl (second site, 2026-12)

Musician's site on the older schema (prefix `next_`): 857 tour dates (41 upcoming), 21 audio releases with 107 mp3 tracks, 67 news items (two play tracks of a release), 35 photo albums, 23 videos, 6 pages, a press kit in `/downloads/pers`. Plan: `nyhoff490/.ai/plans/2026-12-10-migrate-v4-to-v10-nyhoff.md`; inventory `sites/nyhoff-inventory.md`. Site repository: `appdezign/erwinnyhoff-nl`.

- Types: events kept from the demo and changed (venue as text fields, `ticket_url` as text: links up to 733 characters); audio as the site type `releases` (cover, tracks as files, `release_date`, `itunes_link`), both in `scripts/site-types.php`. The metro tiles are left out (placeholder text, not shown).
- `v4-site.php`: `hidden` for the Colofon and English pages (footer links), `list_only` for the events (the tour lists upcoming dates only and links to the ticket URL; no detail pages, so no redirects), redirects for the unpublished contact page and the 7 press kit files.
- Import: 93 redirects (changed slugs with double or trailing dashes, and video and release URLs: v10 gives `.html` detail URLs only to types with tags); the one "missing" media file had `..` in its name (now allowed, not a `..` path segment); `verify` ok, the upcoming tour dates equal to the live tour page.
- Theme `nyhoff` (port of nyhoff54): the Twitter box dropped (X ended the embeds), the Facebook page plugin only after marketing consent, no news comments, contact without a map. The sitemap lists detail pages only for types with a published show view (tooling `2dcdbc4`), so no event URLs. The events sort newest first in the admin and ascending on the front (as the v8 sites).
- Go-live 2026-12-11 (DNS, as corpot; checklist `sites/nyhoff-go-live.md`): final sync skipped (the live tour and lists equalled the dump). Found after the switch, both only visible in production: **the 404 page** showed the placeholder texts "Titel"/"Body", base's blogs section and the home page's `<title>` (theme view `_error/show/single`, the error texts and the 404 page record in `scripts/site-types.php`), and **the reCAPTCHA hint** showed the key `_error_recaptcha_not_checked`: `lara-front default.form.error_recaptcha_not_checked` is missing from the demo install's translations (the v8 sites have it from v8), so **every site built from a demo install needs it** (corpot 1.0.1 too). Check both on staging from now on: an unknown URL, and the form page with the reCAPTCHA keys set.
- Form checks after the switch: the v8 runbook's "Live form checks, without mail to the client" (a rejected submit with the honeypot fields, 422; one mail through the production mailer to the user's own address), never a real submit of the live form.

### autobedrijfvandermeulen.nl (third site, 2026-12)

Car dealer and garage on corpot's schema (prefix `lara_`, template `vdmeulen-337`, the same Bootstrap 3 "337" family as corpot): 12 pages, 11 news items, 1 video, 8 sliders, 4 widgets; the Lease page embeds the financiallease.nl calculator, the Occasions page the autodealers.nl stock plugin. Plan: `vdmeulen490/.ai/plans/2026-12-12-migrate-v4-to-v10-vdmeulen.md`; inventory `sites/vdmeulen-inventory.md`; go-live `sites/vdmeulen-go-live.md`. Site repository: `appdezign/autobedrijfvandermeulen-nl`.

- **The static occasion page merged in:** `occasion.autobedrijfvandermeulen.nl` (a separate v4 folder with a copy of the theme and the plugin over http) became the page `/nl/occasions`, with the plugin over https and jQuery from the theme. The subdomain is an alias of the app; `App\Http\Middleware\RedirectOccasionHost` (site, before the canonical-host redirect) sends every path there with a 301 to `/nl/occasions`. Embeds (the stock plugin, the lease calculator) live in the theme, chosen by page, not as `<script>` in the editor.
- **Related items** (v4 `lara_{lang}_attachments` below the text: pages, news, video, external links): the import step `related` (`V4RelatedImporter`, tooling `70892de`) writes `lara_object_related`; external links need core's `related_urls` (10.7.52). The theme groups them as v4 ("Gerelateerde pagina's / video's / links").
- **The admin's first save rewrites imported markup** (found on staging): see step 6. Since `6a42b7f` the import writes v4's column shortcodes as the editor's grid; the two floated photos became an editor grid in `scripts/site-types.php`, which must run after every content import (it also creates the 404 page). Check a save in the admin and compare the front before go-live.
- v4 bodies hold CRLF line ends: a string match in a site script normalises them first. The news list shows the first 20 words of the text when there is no lead, split as v4's `limit_words()` (single spaces of the tag-stripped text).
- Core 10.7.52 arrived during the migration: merged into `v8-migration` and `v10`; the site keeps its own `lang/vendor` (exported from its database) and adds core's new seed translations itself (the v8 runbook's "New seed translations never reach an existing database").
- Go-live 2026-12-12 (DNS, as corpot and nyhoff): no final sync (live unchanged that day); only the root A record moved (`www`, `occasion`, `mail`, `ftp`, `webmail` are CNAMEs; mail at Google). One Let's Encrypt certificate for www, root, `occasion.` and `v10.`. Form checks without mail to the client: a rejected submit (422, reCAPTCHA hint) and one mail through AuthSMTP to the user.

### hagelbestendigdak.com (fourth site, 2026-12)

A one-page landing site of Inventive Repair (inventiverepair.nl) on the older schema (prefix `next_`, template `hagel54`, Foundation 5): the home page (a hero from slider 30 with "Bel mij" and "Offerte", three widgets `home1`–`home3`), the quote form at `/nl/offerte` (v4 module `quoteform`, an unpublished menu item that live still resolves), 4 media files. Plan: `hagel490/.ai/plans/2026-12-12-migrate-v4-to-v10-hagel.md`; inventory `sites/hagel-inventory.md`; go-live `sites/hagel-go-live.md`. Site repository: `appdezign/hagelbestendigdak-com`.

- **Two site form types** (macgyver's): `callmeforms` (the hero's pop-up, routed by a `v4-site.php` `menu_items` entry, as corpot) and `quoteforms`, both built in `scripts/site-types.php`. The v4 module `quoteform` maps to `quoteforms` as `V4Map` kind **`site-form`** (tooling `2f97c40`): imported as a form item with its SEO and the `.html` redirect, but not kept from the demo by `prepare-target` (the site builds the type).
- `scripts/site-types.php` also rewrites the dead inventiverepair.nl links in the widgets and the slider (the import only rewrites the site's own hosts), turns the one inline-styled widget into editor-safe markup (`<u>`, a plain `<ul>`; the circle bullets come from the theme), and creates the 404 page and the error texts. Run it after every content import.
- Fixes found here (tooling): a widget without a link gets no link text (v4 `url_title` '0'; `aca3ee1`), the `users` e-mail map (`4d6d431`), widgets get the hook and type the admin requires (`097668a`).
- Theme `hagel` (port of hagel54, measured at 1440/1024/768/390, within 3px): no menu bar (hagel54 has a menu template, live includes it nowhere), the home blocks by hook, the hero from the slider in category `home` (`categories()`, not `tags()`: v4 categories are taxonomy `category`). The quote form opts out of base's `needs-validation` script (it throws on a form without `input.form-control`).
- Mail: v4 sent with PHP `mail()` from `info@inventiverepair.nl`; v10 sends through inventiverepair.nl's AuthSMTP account (its SPF includes `authsmtp.com`), so hagelbestendigdak.com needs no SPF. The domain has no mailboxes (user): `mail`, `pop`, `smtp`, `ftp` (CNAMEs to the root) followed the root.
- Go-live 2026-12-12 (DNS, as the others): no final sync; only the root A record moved; one Let's Encrypt certificate for www, root and `v10.`. Found on the way: the browser editor's `<li><p>` (theme fix, site `4414bc3`) and `putenv` (step 6). Unknown URLs give 404 now (live gave 500).

### swvzofriesland.nl (fifth site, 2026-12)

The site of Samenwerkingsverband Zuidoost-Friesland VO, the largest v4 site so far, on the older schema (prefix `next_`, template `swvzof55`): 49 pages (with the Ouders and Scholen sections), a month-calendar agenda (440 events), 114 documents, 25 school boards with their schools on a Google map, the team, pilots, vacancies and the contact form. Plan: `swvzo490/.ai/plans/2026-12-12-migrate-v4-to-v10-swvzo.md`; inventory `sites/swvzo-inventory.md`; go-live `sites/swvzo-go-live.md`. Site repository: `appdezign/swvzofriesland-nl`.

- **Site types** (`scripts/site-types.php`): `boards` (v4 `school`), `jobs`, `pilots` (v4 `innov`), and the demo's events, locations (v4 `schoolloc`, each tied to its board; a location without a board is left out) and team extended. `V4Map` (tooling `9b97d2a`…`cfdbd61`): the site types, meta tags (`event_type` → tag "Vakanties"), events with unique slugs, `module_text`, widgets published as their page (`as_widget`), related items from attachments with module 99 (a menu item), a folder with nothing imported below it left out. `v8-overrides.php` (applied by the import): English unpublished (active in v4 without content), the title "Welkom" for home widget 3 (the admin requires one; the theme hides it). The site script also sets the module page titles, editor-safe markup for three pages, the telephone, `ga4_id` (the import writes it only from `CONSENT_GA4_ID`) and the 404 page: run it after every import.
- **The agenda**: v4's month calendar as the events index (the month's events, holidays tagged "Vakanties"); all 438 past events kept, the event URLs with their dates redirected.
- **Plain-text leads** (tooling `b1a255c`, step 6): stored as one `<p>`; the theme then needs `.sz-news-lead p` and the agenda's drop-down lead inline, and visible-content tests (`filled(strip_tags(…))`) where v4 fell back from body to lead.
- **A subdomain left on the old host**: the intranets (`intranet`, `intranet2`, other v4 apps) stay at mijn.host. Before the switch they got their own A records, and the **wildcard `*` (a CNAME to the root) became an A record to the old host**, so `mail`, `ftp`, `webmail` and every other name without a record did not follow the root to Cloudways (where an unknown host gets the server's default site). Check with a made-up name on all three nameservers. When the old hosting ends, the wildcard and the intranet records need a new target.
- **Live form check**: the honeypot's `myvalidfrom` input spans several lines in this theme's form; a one-line grep sends it empty and the post gets "spam detected" (200) before the reCAPTCHA rule runs. Parse the input across lines; then the expected 422 with the Dutch hint.
- Go-live 2026-12-14: no final sync; only the root A record moved; Let's Encrypt for www, root and `v10.`; 480 of 480 old URLs → 200 on www; the old admin page; mail through AuthSMTP from `info@swvzofriesland.nl` (the same account as the other v4 sites).

# Lara CMS v8 → v10 migration runbook

For sites on Lara CMS **v8.2.46**. Everything for the migration lives on the `v8-migration` branch of `lara-pro-cms-project`:

- `app/Console/Commands/LaraV8/`: the `lara:v8:*` import commands
- `tests/Feature/LaraV8/`: their tests (skipped on a site without a v8 source)
- `config/v8-migration.php` and the `lara_v8` connection in `config/database.php`
- this runbook

Fixes found while migrating a site are committed to this branch, so the next site starts with them. Merge `main` into the branch after each v10 release.

The plain-PHP CMS v4 sites have their own runbook: `docs/migrate-v4/RUNBOOK.md`.

## Local setup per site

**Who prepares what (user, 2026-11-20).** The user prepares only the **v8 side**, then starts the migration with `/plan-go`; Claude sets up the whole **v10 side** (steps 1 and 2 below) and checks every step. On seerden the user had set up both folders, and the v10 folder had mistakes Claude only found later (the read-only grant on another database than `.env` named, an empty media path, a duplicate snapshot database, a production dump inside the repo).

The user prepares:

- `__migrate/{site}8246`: a working copy of the live v8 app with its local database, served by Herd (PHP 8.1).
- A production dump in `{site}8246/.lara/dbdump/`, exported with TablePlus.
- The production media in `{site}8246/.lara/production_switch/media` (SFTP), used by the first import and refreshed for the final sync.
- The empty site repository on GitHub (`appdezign/{site-repo}`; needed from step 16 on).

Claude then sets up, in this order, and reports before the import starts (keys, skip list and repo name are asked then): the v10 target (step 1), the site branch `v10` and a worktree for `v8-migration` (Gotchas: separate working trees), the v8 snapshot with the read-only grant on exactly that database (step 2), `LARA_V8_MEDIA_PATH`, and the checks: `composer test` green on the demo install, and `php artisan test --compact tests/Feature/LaraV8` runs the source tests (not skipped) and passes.

| What | Example (seerden) |
| --- | --- |
| v8 reference site (Herd, PHP 8.1; user) | `__migrate/seerden8246`, db `seerden8246` |
| production dump and media (user) | `seerden8246/.lara/dbdump/`, `seerden8246/.lara/production_switch/media` |
| v8 source snapshot (production dump, read-only; Claude) | db `v8_seerden` |
| v10 target (Herd, PHP 8.4; Claude) | `__migrate/seerden10723`, db `v10_seerden` |
| deploy files (Claude) | `__migrate/seerden-deploy/` |

**After go-live the local clone moves** to `__cloudways/__lara10_cloudways/_local/{site}10` (the user's place for local site repos, served by Herd as `https://{site}10.test`; user, 2026-11-29): `herd unlink {old name}`, move the folder, `herd secure {site}10` and `herd isolate 8.4`, `.env` `APP_URL=https://{site}10.test` and the `LARA_V8_*` block removed, `rm public/storage && php artisan storage:link` (the link is absolute), caches and `lara:route:cache`; then every menu URL, the admin, the log and an image. The v8 working copy `__migrate/{site}8246` (with the plan and the text-pass scripts) and the `v8_{site}` snapshot database stay.

The v8 reference site is for clicking through the old site and admin. Its database changes as soon as it is used, so the import never reads from it; it reads from the snapshot.

### 1. v10 target

```bash
git clone -b v8-migration https://github.com/appdezign/lara-pro-cms-project.git {site}
cd {site}
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE {db} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cp .env.example .env    # then fill in APP_*, DB_*, LARA_* (see Gotchas)
composer install
php artisan key:generate
php artisan storage:link

# demo install (the same steps as the setup wizard, HasSetup)
php artisan migrate:fresh --force --path=laracms/core/src/common/Database/Migrations
php artisan migrate --force --path=laracms/app/Database/Migrations
php artisan db:seed --force --class='\Lara\App\Database\Seeders\DatabaseDemoSeeder'
php artisan optimize:clear

npm install
npx vite build --config vite.admin.config.js
npx vite build --config vite.front.base.config.js
npx vite build --config vite.front.demo.config.js

herd link {site} && herd secure {site}
composer test
```

Keep `LARA_CLIENT_THEME=demo` until the client theme exists.

Set **`APP_TIMEZONE=Europe/Amsterdam`** before the import (see Gotchas: v8's stored times are Amsterdam time).

### 2. v8 source snapshot

```bash
mysql -h127.0.0.1 -uroot -e "CREATE DATABASE v8_{site} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -h127.0.0.1 -uroot v8_{site} < {production-dump}.sql

# read-only user (once per machine; add a GRANT per site)
mysql -h127.0.0.1 -uroot -e "CREATE USER 'lara_v8_ro'@'127.0.0.1' IDENTIFIED BY '{password}'; CREATE USER 'lara_v8_ro'@'localhost' IDENTIFIED BY '{password}'"
mysql -h127.0.0.1 -uroot -e "GRANT SELECT ON \`v8_{site}\`.* TO 'lara_v8_ro'@'127.0.0.1'; GRANT SELECT ON \`v8_{site}\`.* TO 'lara_v8_ro'@'localhost'; FLUSH PRIVILEGES"
```

In `.env` of the v10 target:

```dotenv
LARA_V8_DB_DATABASE=v8_{site}
LARA_V8_DB_USERNAME=lara_v8_ro
LARA_V8_DB_PASSWORD={password}
LARA_V8_MEDIA_PATH=/absolute/path/to/v8/public/assets/media
LARA_V8_SKIP_ENTITIES=          # optional, see step 3
```

Check: `php artisan test --compact tests/Feature/LaraV8` (the connection reads, cannot write, and the media path exists).

### 3. Inventory

```bash
php artisan lara:v8:inventory              # console tables
php artisan lara:v8:inventory --markdown   # save as docs/migrate-v8/sites/{site}-inventory.md
```

It lists the content types (rows per language, trashed, fields, relations), the system screens, custom field types, hooks and states, relations, object relations and media settings, front views, media rows, media files on disk and other data. It ends with the **findings**: v8 values without a v10 mapping, mappings that change behaviour, and inconsistent v8 data. Compare the findings with the previous sites: a new kind of finding probably needs a new mapping in `V8Map` or a fix in the import.

**Leftover content types.** A v8 site often still has demo content types nobody uses (seerden: city, product, sponsor, story: not in the v8 admin menu, `menu_position` NULL, no or only "Lorem ipsum" records). Check each candidate (rows, menu items, admin menu), then list the ones to leave out:

```dotenv
LARA_V8_SKIP_ENTITIES=city,product,sponsor,story
```

Every step then treats them as absent (`V8Source::entities()` leaves them out): `import-entities` does not build them (a relation to one is reported, not built), and the content, object, media and user imports skip their records, tags, taggables, SEO, layout, media and abilities, with one `info` line per step saying what was dropped. The menu import leaves out the menu items that link a skipped type, with the items below them (an entity or form item without its entity breaks every front page: `FrontMenuRepository` reads the entity of every main menu item, also unpublished ones; hwn's unpublished "Ligplaatsen" form item). `verify` does not count them. The inventory lists them in "Skipped content types" with what each drops; a core content type (page, larawidget, cta, slider) can never be skipped, and neither can the **standard content types blog, doc and gallery** (`V8Map::STANDARD_ENTITIES`; every site keeps them, even without records; user 2026-11-26). A site whose v8 lacks one keeps the v10 demo version (step 4). A skipped type that v10 already has (built before it was skipped) is reported by `import-entities`, not removed.

### 4. Essential base

```bash
php artisan lara:v8:prepare-target    # asks for confirmation; --force to skip
```

Removes the demo content types from `laracms/app` (`Models`, `Entities`, `Policies`, `Filament/Resources`, `Http/Controllers/Front/{Entity,Form}`, `Database/{Factories,Migrations,Seeders}`), runs `composer dump-autoload`, then `migrate:fresh` on the core migrations, `DatabaseCommonSeeder` and `optimize:clear`. Legacy, providers, routes, config, custom blocks and the other front controllers stay. It is also the way to start over: it removes generated site code as well.

**Standard content types the v8 site lacks** (blog, doc, gallery; user 2026-11-26: every site keeps them): `prepare-target` keeps the demo version instead of removing it (`DemoStandardTypes`), without the demo records. It keeps the type's code (model, entity, policy, Filament resource, front controller, factory and its two app migrations) and, read from the demo database before `migrate:fresh` and written back after it, its content table, `lara_resource_entities` row, custom fields, views, the role permissions (administrator and webmaster in the demo) and the `lara-app` translations. `import-users` leaves those permissions alone (it only syncs subjects v8 has abilities for). A type the v8 site has is removed and built from v8 by `import-entities` as before. Run `prepare-target` on a fresh demo install: on a database without the demo type it warns that it cannot keep it (and keeps none of its code, which would break the admin).

After this the full v10 test suite (`composer test`) no longer applies to the site (it targets the demo entities); run `php artisan test --compact tests/Unit/LaraV8 tests/Feature/LaraV8`.

The migration tests in short: tests marked "skipped without a v8 source" run against the site's own `lara_v8` snapshot and only read. `FixtureImportTest` runs the real imports on two throwaway databases, `lara_v8_fixture` (loaded from `tests/Fixtures/LaraV8/v8_fixture.sql`: three content types `v8fxbook`, `v8fxevent`, `v8fxform` that cover geolocation, duplicates, conditions, a relation and a form) and `lara_v8_build_test` (an essential base); it removes the generated `v8fx…` code afterwards and is skipped when the MySQL user cannot create databases. Extend the fixture when a site shows a new case.

**Never commit** the changes in `laracms/app` and `lang/vendor` (removed demo code, generated site code) to the `v8-migration` branch; they belong to the site, not to the migration tooling.

### 5. Content types

```bash
php artisan lara:v8:import-entities --dry-run   # plan
php artisan lara:v8:import-entities             # build; -v shows every step
php artisan lara:v8:import-entities --update    # apply differences to existing ones
```

Builds every **site** content type through the admin builder (`HasLaraBuilder`): code, table, custom fields, front views and relations (`HasRelations`, which adds the `belongsTo` side and the foreign key). The v8 title is kept (`createEntity` would rename it after the model). Rerunnable: what exists and matches is reported as `same`; a second run must give only `same`, `info`, `warning` and `todo`. Core content types are not touched.

For the **core** content types the import changes only one thing: values that live v8 records (published, not trashed) use in an option field but the v10 options lack are added to those options (`CoreFieldValues`). Values only used by unpublished or trashed records are not added; their records keep the value. The inventory section "Core field values" shows both.

A site can also have added **its own custom field to a core content type** in v8 (seerden: `page.subtitle`, the home page `<h1>` and a heading on 7 pages). v10 lacks it, so the import builds it on the v10 core entity like a site field (`CoreCustomFields`, user decision 2026-11-18), when live records use it; the content import then fills it. Not used by live records: reported, not added, values not imported. Once built, a rerun compares it with its v8 field and the site settings, and `--update` applies a changed setting (zuidland: the widget `align` rule set in `v8-fields.php` after the field was built; before, it took a `prepare-target` rebuild). A built field is told from v10's own by its column: v10's own are created by the core migrations of the table (page `ishome`, widget `type`, `hook`, `template`, …), and those are never changed. Note that a changed **field type** makes the field builder recreate the column, so its values are lost: re-import the content afterwards (a rule, title or option change keeps them). The inventory lists such fields as findings (until they are built).

**Page templates** (found on doormode, 2026-11-23): v8 page templates are the theme's `single_{template}` views (doormode: `wallpaperleft/right/wide`, `landingleft/wide`; seerden: `instagramfeed`). v10 also needs a page view row per template (`lara_resource_entity_views`): the admin page form looks the page's template up there and gives a **500** without it (`HasContentSection::templateHasExtraField()`, "Attempt to read property template_extra_fields on null"; the front still works, the theme dispatches on the name). The import adds a show view for every template that a v8 page (not trashed) uses and v10 lacks, with `template_extra_fields` 1 when such a page has a v8 lead (imported into `body2`), else 0; existing views are left alone. The client theme needs the `single_{template}` views. Sites migrated before this (seerden) get the view with a guarded `INSERT` (TablePlus) on the server.

**Site field settings** (found on gain, 2026-11-27): a v8 field of type `custom` is the site's own (its admin view lives in `laracms/app/Resources/Views/{entity}/fields/{field}.blade.php`) and becomes a textarea, which is rarely what the site needs. gain's interviews have four paragraphs, each TinyMCE text plus a quote (`quote1`/`quote2`, a position) or one of the record's own images (the v8 `lara_object_images.id`, a position), and docpro had a share key. Settings per field go in `v8-fields.php` in the project root (site data, like `v8-overrides.php`; copy `v8-fields.example.php`; another path: `LARA_V8_FIELDS`), keyed `{entity}.{field}`:

```php
'interview.paragraph1' => ['type' => 'richeditor'],                                   // a v10 field type instead of the mapped one
'interview.par1quotepos' => ['type' => 'select', 'options' => ['left', 'right', 'top', 'bottom']],
'interview.par1img' => ['type' => 'select', 'options' => ['get_record_images'], 'image' => true],
'docpro.secretkey' => ['skip' => true],                                                // not built, values not imported
```

`import-entities` builds the field with the type and options (info line instead of the textarea warning; a field built before the setting shows as `differs`: `--update`, or start over with `prepare-target`); a skipped field is not built and `import-content` reports its values as left out. An `image` field holds a v8 image id: the value becomes the v10 media id (curator) of that image, when the image belongs to the record itself (otherwise a warning and NULL). Content comes before media, so `import-content` reports the values as waiting and `import-media` fills them in; once the media exist, `import-content` writes the same id, so reruns and `verify` stay in sync. The inventory lists the settings and reports keys that are no v8 custom field. The select option `get_record_images` (the record's own images in the admin) is in core since 10.7.30 (`HasContentSection::getSelectFieldOptions()`, like `get_entity_terms`).

**A v8 content column as its own field** (gain): v10 pages have no `lead` column (the builder reserves `lead`, `body`, …), so the v8 page lead goes into `body2`, which the page form only shows for a template with extra body fields. A site whose v8 theme shows the page lead (gain: on every page) gives it its own field instead:

```php
'page.lead' => ['field' => 'intro', 'title' => 'Intro', 'type' => 'richeditor', 'hook' => 'after-slug'],
```

`import-entities` builds the custom field on the content type (here the core page type; `after-slug` puts it between title and body), page templates need no extra body fields for the lead, and `import-content` imports the column into the field (no `body2` warnings). The builder labels the field `_intro`: set the label in the admin translations (`lara-admin::pages.column.intro`). Switching an existing site over: the content import only writes the columns it maps, so the old `body2` copies stay; clear them (gain: `UPDATE lara_content_pages SET body2 = NULL WHERE body2 = intro`) or start over with `prepare-target`. The theme reads `$data->object->intro`.

**A rule with several values, and a field v8 does not have** (zuidland, user 2026-11-29): a v8 rule can name several values (`feature || featuresmall`), a v10 rule compares one (the import warns). Where one value is enough, set it with `rule` (zuidland: widget `customtags` → `type` isequal `feature`; `featuresmall` is no widget type). Where the field serves two values, give the second value its own field with `new` (built with `type`, `options`, `hook`, `title`, `rule` and `sort_order`; no values imported) and let the theme read it for that case:

```php
'larawidget.align' => ['rule' => ['field' => 'type', 'operator' => 'isequal', 'value' => 'blockimage']],
'larawidget.alignvideo' => ['new' => true, 'title' => 'Align', 'type' => 'select', 'options' => ['imageleft', 'imageright'], 'hook' => 'after-last', 'sort_order' => 137, 'rule' => ['field' => 'type', 'operator' => 'isequal', 'value' => 'blockvideo']],
```

zuidland's v8 `align` rule itself was broken (`hook` isequal `blockvideo || blockimage`, widget types on the hook field; probably an earlier upgrade), so v8 never showed the field, while 9 widgets kept a value. A setting with `rule` replaces the v8 rule, and the "several values" warning and finding are left out then. Admin labels of such fields (`lara-admin::{resource}.column.{field}`) are set in the admin translations; `import-settings` does not import v8 `lara-admin` texts.

What the builder leaves to a developer, the import does or reports:
- **Relation methods**: added to the generated site models when missing (`RelationMethodWriter`, standard Eloquent `hasMany`/`hasOne`/`belongsTo` on the foreign key, marked with a comment), e.g. `Location::events()` and `Event::location()`. A relation on a core model is reported as `todo`.
- **Form front controllers**: generated by the builder since v10.7.18 (`Front/Form/{Name}sController`, extends `AppFormController`). On older versions the import reports them as `todo`.
- **Grid lists and images** (found on macgyverbouw): v8 lists only records with media in a grid index view (`FrontListTrait`: type `grid…`, not the video type, no videos or video files). v10 has the per-view flag `image_required` (`FrontListBuilder`); the import sets it for those views (`V8Map::view()`), so a record without images stays hidden as on live (macgyverbouw: a gallery without images). Sites migrated before this have 0.
- **Front scopes** (found on doormode): the stock v8 `Event` model has `scopeFront()` = `startdate >= today`, applied by the v8 front list, so v8 shows no past events. v10 applies a model's `scopeFront()` as well (`FrontListBuilder`, entity widgets), but the builder does not generate it: without it v10 lists every past event. The import adds it to the generated model (`V8Map::FRONT_SCOPES`, `RelationMethodWriter::addFrontScope()`; an existing `scopeFront()` is left alone). Sites migrated before this lack it; neither needs it (anpak: no events; seerden: the events module was not in the menu and its 5 events were demo leftovers, removed by the user after go-live). A site whose events are in use gets it by hand in `laracms/app/Models/Event.php`.

### 6. Custom v8 code

Most of `laracms/app` in a v8 site is generated or stock v8 code, which v10 replaces. To find the real customizations, compare every file with the same file in a few other v8.2.46 sites: a file identical in another site is stock. Per-entity code of an entity only this site has (e.g. `Models/Client.php`) is generated when it only differs from another entity's file (e.g. `Blog`) by its name.

```bash
# in the v8 site's laracms/app: list the files no other site has identically
for f in $(find . -name '*.php' -not -path './Resources/Lang/*'); do
  same=0; for s in {other v8 sites}; do cmp -s "$f" "$s/laracms/app/$f" && same=1; done
  [ $same -eq 0 ] && echo "$f"
done
```

For each customization, check whether the site still uses it (menu item published, recent submissions or records) before porting it. Port only what is used, preferably as a Legacy module (see `CustomBlog`).

### 7. Users and roles

```bash
php artisan lara:v8:import-users --dry-run
php artisan lara:v8:import-users            # -v shows every step; --prune removes v10 users v8 does not have
```

Run it after `import-entities`: the permissions of the site content types need their policies.

- **Users** keep their v8 id and password hash (written directly, past the `hashed` cast; Laravel rehashes on the next login). v8 `username` → `name` (the login name), v8 `name` → `displayname`, `user_language` → `locale` (empty: the site locale). The v8 users replace the essential `superadmin` of the seed. A v8 user whose e-mail address is the essential superadmin's is not a conflict when a v8 user with the superadmin's id replaces it: the users that overwrite an existing id are written first (inventiverepair: v8 admin 2 had that address).
- **The v8 admin** (`is_admin`) gets **only** the v10 role `superadmin`, which passes every check (`Gate::before`).
- **Roles** are matched by name; a v8 role without users is skipped; a used v8 role that v10 lacks is created (panel access and level from v8).
- **Permissions**: the import first creates the permissions of every policy, as the Role screen does. For every subject both versions know, a role gets exactly its v8 abilities (`view` → `view` + `view_any`, `delete` → `delete` + `delete_any`); subjects only v10 knows keep the role's v10 permissions. v8 subjects without a v10 policy (headertag, language, redirect, seo, tag) are reported.
- Site policies are only registered for web requests (`LaraAppServiceProvider`); the import registers them itself. The same is why a console or test check of the admin as a non-superadmin can show 302/403 for site content types while the web is fine.

### 8. Content

```bash
php artisan lara:v8:import-content --dry-run
php artisan lara:v8:import-content --fresh   # first time: also removes v10 rows v8 does not have (the pages of the essential seed)
php artisan lara:v8:import-content           # later runs only write what differs
```

Run it after `import-entities` and `import-users`. Every v8 content type (pages, entities, blocks, forms) goes into the table of its v10 entity, with the v8 ids.

- **Owner**: v10 content tables require `user_id`; a row of a v8 user that no longer exists, and every row of an older v8 table without the column (zuidland: coordinates), goes to the v8 admin.
- **Columns**: core renames (widget `relentkey` → `resource_slug`, …), page `lead` → `body2` (user decision; the import warns when the page's template shows no extra body fields — switch it to e.g. the landing template), and for a content type with a geolocation field `address`/`pcode`/`city`/`country`/`latitude`/`longitude` → `geo_*`, `geolocation` (auto/manual) → `geo_location`. Columns without a v10 counterpart are reported with the number of values lost (v8 form `title`, a copy of the sender's name; page `show_in_app`). **Page template**: v10's page form requires one, so a page without a v8 template (empty, or no template column: inventiverepair) gets `standard` (`V8Map::DEFAULT_PAGE_TEMPLATE`, user 2026-11-24; reported as info). Sites imported before that (anpak, seerden, doormode, macgyverbouw) have pages with an empty template that cannot be saved in the admin. A page without a v8 group (`cgroup` NULL; zuidland: four empty "Project Index Block" pages from 2019) gets `page`: a NULL group is a NULL option label in the admin Pages list's group filter, a 500 for the whole list.
- **Values**: core values translated (`primary` → `brand`, widget content type key → resource slug), `''` → `null` in custom fields, a v8 `NULL` in a v10 column that is `NOT NULL` with a default gets the default, module page slugs and form mail page slugs get the resource slug (`{entity key}-email-{lang}` → `{resource slug}-email-{lang}`: v10 looks the mail page up by that slug and otherwise creates an empty "{Resourceslug} Email Title" page, which then heads every form mail; found on macgyverbouw, sites migrated before need a TablePlus `.sql`), record locks are dropped, a row of a user that no longer exists goes to the v8 admin.
- **Column shortcodes** (`[kolom_1van2]…[/kolom_1van2][kolom_2van2]…[/kolom_2van2]`, v8's responsive grid in the editor; first seen on doormode, expect them on more sites): converted to the **grid of the Filament rich editor** (user decision 2026-11-23: editable content, not columns hard-coded in a view). `<div class="grid-layout" data-cols="N" data-from-breakpoint="md">` with a `<div class="grid-layout-col" data-col-span="S">` per column; `[kolom_XvanN]` spans as many columns as X has digits (`12van3` = 2 of 3), the breakpoint is v8's `md`. A marker alone in a paragraph loses the paragraph; an incomplete set is removed, as v8 did (`ColumnShortcodes`). The report names the rows (`row.column`); the inventory lists them as a finding. The front shows the grid only with the `.grid-layout` CSS in the client theme (step 14).
- **Plain `<div>` lines** (v8 TinyMCE text built from `<div>…</div>` blocks, `<div>&nbsp;</div>` as a spacer; hwn 3 pages, inventiverepair 11 pages and 2 blogs): the v10 rich editor has no plain div node, so **the first save in the admin unwraps them and the lines run together** (hwn staging: "Mark PitTelefoon: …"). The import turns divs without `class`, `id` or `data-*` into paragraphs: consecutive lines with the same attributes become one `<p>` joined by `<br />` (`text-align: left`/`justify` count as none: hwn mixes them with plain divs) (v8 showed them without a gap; a `<p>` per line would add the paragraph margin), a `<div>&nbsp;</div>` right after them ends the paragraph and is dropped (elsewhere `<p>&nbsp;</p>`), and a div around block elements is unwrapped (`DivBlocks`, user 2026-11-27); grids and other classed divs stay. Only the div tags change. Reported as info (`row.column`). inventiverepair (11 pages, 2 blogs) was imported before the rule but was **not** live yet (2026-11-27 it was taken for live by mistake): it gets the conversion at its re-import and final sync (user, 2026-11-28).
- Foreign keys are checked after the import (the import runs with foreign key checks off, because the order of the tables is free); broken references are reported.
- Until the menus are imported, the admin Pages list gives a 500: the essential menu still points to pages that `--fresh` removed (`ListPages::syncPagesWithMenu()`).

### 9. Tags, SEO, layout and other objects

```bash
php artisan lara:v8:import-objects --dry-run
php artisan lara:v8:import-objects --fresh
```

Run it after `import-content` (links to records that do not exist in v10 are skipped).

- **Taxonomies, tags, taggables, pageables** keep their v8 ids. Tag `entity_key` → `resource_slug` (plural; larawidget → widgets); v8 class names (`Eve\Models\Blog`, `Lara\Common\Models\Larawidget`) → the v10 model classes. Tag `publish_from`/`publish_to` have no v10 column (reported).
- **Tag trees without the v8 root**: v8 keeps every tag tree (per resource, language and taxonomy) under a root tag titled `root` (`[EN] root` in another language; slugs `root-N`, `en-root-N`). v10 has no root: the admin creates tags at the top level. The import drops the roots, moves their children up one level and rebuilds `lft`/`rgt`/`depth` in v8 order, as for the menus. A root that taggables or menu items point to is kept as a top-level tag and reported. A theme partial that hid the root by depth (`$node->depth > 0`) must show depth 0 now. `lara:v8:verify` checks that no root is left and that every tree is a valid nested set (`--only=tags`).
- **SEO**: v8 `lara_object_seo` and `lara_object_opengraph` become one filarank row per record (`model_type`/`model_id`): title (without a trailing site name such as "| Anpak": v10 appends " — {site name}" itself; user decision), description (max. 500), focus keyword, keywords as a JSON list, `locale` from the record's language, `og_image`. v10 has no og title or description (it uses the SEO ones); those are reported. Empty v8 rows are not imported.
- **Layout**: v8 keeps one row per setting (`layout_key`/`layout_value`); v10 one row per record with a column per section (header, hero, pagetitle, content, share, cta, footer). Values the active theme's `_layout.xml` does not offer are imported and reported; check them when the client theme is built. An empty v8 value (`NULL`, `''`) means "no setting" and stays empty: v10 then uses the theme default, as v8 did (doormode: page 38 had a row of `NULL`s for all seven sections).
- **Related objects** (first used by seerden): v8 keeps one row per link (`entity_key`/`object_id` → `related_entity_key`/`related_object_id`), v10 one `lara_object_related` row per record with three JSON lists, as the admin's related section writes them: `related_page_objects` (`page_object_id`), `related_entity_objects` (`object_id`, `resource_slug`) and `related_entities` (`module_page_menu_id`: the v8 `menuitem` targets, i.e. module pages). Ids are kept. A link whose source or target does not exist in v10, or that points to a v8 menu root, is reported; a duplicate link is written once; every row has all three lists (the front loops over them). The v10 front shows each list in stored order, the v8 front sorted by `related_entity_key`, then `related_object_id` descending: the lists are written in that order, so the live order is kept (seerden). v10 writes a row with three empty lists whenever a record is saved in the admin: such a row is kept and not reported. The front only shows them for content types with `objrel_has_related` (mapped from v8 `has_related`).
- **Tag and error page slugs with a language suffix** (multi-language v8 sites; nsd: `home-en`, `legal-en`, `404-en`): v8 added `-{language}` to a tag or error page slug when `lara.is_multi_language` was set. v10 uses the plain slug in every language (`home`, `404`); core 10.7.40 dropped the flag (it was never defined in v10). The import keeps the v8 slugs: either rename the tags and error pages to the plain slug (also the tag routes, so redirect the old tag URLs) or let the theme pass the full slug to the widgets (nsd). Sites without the suffix (zuidland) need nothing.
- **Tag order**: v10 lists a record's tags per taxonomy in the admin's tag order (`position`), v8 in the order they were attached (pivot id). Kept on purpose (user, 2026-12-02): order the tags in the admin when the live order matters.
- **Remote sync** settings are stored very differently in v10 and are reported, not converted (no site so far). Implement the conversion when a site uses them; the inventory shows the counts.

### 10. Menus and redirects

```bash
php artisan lara:v8:import-menus --dry-run
php artisan lara:v8:import-menus --fresh     # also rebuilds the route names and the route cache
```

Run it after `import-content` and `import-objects`.

- v8 builds every menu (per language) as a tree under one root: the home page in the main menu, a `root` item in the others. v10 has no single root: the home page (`is_home`) and the other top-level items are siblings at depth 0, with `position` 1001, 1002, … in tree order. The import flattens the trees: `root` items are dropped, the home root becomes the first top-level item, their children move up one level, and `lft`/`rgt`/`depth`/`position` are rebuilt.
- Menu items keep their v8 id; `entity_id` and `entity_view_id` (v8 ids) become the v10 ids; a page item gets the show view of the page's template. An entity item gets the view of **its own** entity with the v8 view's method: v8 builds the route from the item's entity and the view's method, so a view of another content type worked there (zuidland: six area items on location's index view; location skipped, so without this they had no view and answered 404); reported as a warning. A page item whose page does not exist is skipped when nothing hangs below it (the v10 Pages list crashes on it), otherwise kept with a warning.
- Route names: the import writes the v8 names for new items, then runs `lara:menu:refresh-routenames` and `lara:route:cache` (`--no-routes` to skip). A rerun never overwrites a route name v10 rebuilt.
- Redirects: `lara_menu_redirects` → `seo_redirects` (from_path, to_path, status 301/302/307/308, active = publish and no v8 `has_error`). v8 serves a redirect under its own language and roots a relative target there too, so both paths get the language: `labellord` (en) → `/en/labellord`, target `what-we-do-en/…` → `/en/what-we-do-en/…`; a full URL stays as it is (nsd, the first site with redirects). filarank matches the full path case-sensitively, but `from_path` is unique regardless of case: of two v8 redirects that differ only in case the lowest id is kept and the other is reported (nsd: `labelLORD` dropped, user decision).
- After this the front works for every page and every content type that has a view in the theme; content types without one give a 500 until the client theme has their views (see the theme steps).

### Reruns and v10 runtime changes

Using the v10 site changes rows the imports wrote; a rerun must not fight that:
- `updated_at` alone is never a difference (v10 touches it on every save, e.g. the Pages list saves all pages).
- Page `ishome`/`position`/`menuroute` and menu item `routename` are derived by v10; they are imported for new rows only. With `import-content --fresh` (first import, final sync) the page columns are written from v8 as well: a v8 page can have the id of an essential seed page (seerden: v8 page 19 "Team" kept the seed's `ishome = 1` and was a second home page until the admin Pages list re-derived it).
- Opening an edit form locks the record (`locked_at`/`locked_by`); a content rerun clears the locks, which is right during a migration.
- Opening a v10 index or form page creates its "module page" when it cannot find it. v8 module pages are named `{entity key}-{method}-module-{language}`, v10 ones `{resource slug}-…`: the content import renames them (`V8Map::modulePageSlug()`); `--fresh` removes module pages v10 created before that.

### 11. Settings, languages, blacklist and translations

```bash
php artisan lara:v8:import-settings --dry-run
php artisan lara:v8:import-settings          # also exports the translations to lang/vendor
```

- **Settings** (matched on `cgroup` + `key`): the site's own `company` and `general` values replace the essential seed (address, phone, GA4 id, coordinates); a key v8 holds twice takes the row with a value. `system` (versions, sync timestamps) belongs to v10 and `opengraph` is handled by filarank: both are skipped. v10-only settings are never removed.
- **Languages** and **blacklist** are copied by id.
- **Header tags** (v8 heading levels per template) have no v10 counterpart; reported.
- **Translations**: the site's labels (v8 module `lara-eve`, per entity key) become `lara-app` labels of the v10 resource (v8's group `custom`, the theme's own texts such as `lara-eve::custom.home.products_title`, becomes `lara-app::custom.*`; nsd): `column` → `column` (with the column renames), `formfield` → `column` (a v8 `column` label wins), `entity_title` → `entity.title` + `navigation.label`, `entity_single`/`entity_plural` → `model.label_single`/`label_plural`, other tags as they are. v8 `lara-front` texts of a content type (`lara-front::{entity key}.*`, e.g. a form's placeholders) become `lara-front::{resource slug}.*` (nsd); the other v8 `lara-front` texts replace the v10 ones with the same key, and are added for keys the v10 code uses (`lara-front::group.tag.key` anywhere under `laracms/`) but the v10 seed lacks (anpak: `default.form.error_recaptcha_not_checked`, the reCAPTCHA hint of the form views); the report names the added keys and the skipped v8-only ones. v8 `lara-admin`/`lara-common` are the v8 admin's own texts and are skipped. v8 placeholders (`_key`) never overwrite. Afterwards the translations are exported to `lang/vendor`, as the admin does.
- The database is the source of the translations: the admin export empties `lang/vendor/{module}/{locale}` and rewrites it from `lara_sys_translations`. Never edit `lang/vendor` directly (see Gotchas).
- The exported language files in `lang/vendor` are tracked in the project repo: like `laracms/app`, **never commit** them to the `v8-migration` branch.

### 12. Media

```bash
php artisan lara:v8:import-media --dry-run
php artisan lara:v8:import-media --fresh
```

Run it after `import-content`. Source: `LARA_V8_MEDIA_PATH` (for the final sync: a fresh copy of the production media folder).

- Files keep their **v8 file name** (user decision): images go to `{resource slug}/` on the entity's v10 image disk (`public`), files to `{resource slug}/file/`, video files to `{resource slug}/video/` — the folders the v10 admin uploads to. A file missing in the entity folder is taken from its `_archive`; `_trash` is never used. Unreferenced files on disk are not imported.
- **Tag images** (v8 `Lara\Common\Models\Tag`, folder `tag`) are imported onto the v10 tag with the same id (v10 tags have media; nsd: the download categories' pictures), to `tags/` on the public disk.
- **Images** become Curator items (`curator`: disk + path, dimensions, size, MIME type, alt/title/caption from v8) and links in `lara_object_images` (`mediable_type`/`mediable_id`, `type`, `order`): v8 `featured`/`ishero`/`isicon` → `featured`/`hero`/`icon`; `gallery` as v8 showed it: an image without a flag, and a featured or hero image v8 did not hide from the gallery, but only on a record that has an unflagged image (v8 `hasGallery()`), and never an icon (nsd: a page with only an icon and a hidden featured image got a gallery v8 never showed); the order follows the v8 `position`. v8 `herosize` has no v10 counterpart (reported); `prevent_cropping` (show uncropped) is kept in the Curator item's `exif` as `{"lara_v8": {"prevent_cropping": true}}` for the theme to honour (nsd, user decision).
- **Files, videos, video files**: v8 keeps one row per file; v10 one row per record with a JSON list (`entity_files`: `doc_date`, `doc_filename`, `doc_original`; `entity_videos`: `video_title`, `youtubecode`; `entity_videofiles`: `vidfile_filename`, `vidfile_original`, `vidfile_date`). Dates are `Y-m-d H:i`. Video files in a cloud file service (`cfs_uid`) are reported.
- Rerunnable: a file is copied when it is missing on the v10 disk or its size differs. Curator items are never removed; `--fresh` removes links and lists v8 does not have.
- The images are served through Glide (`/glide/{path}?…`), the files from `/storage/{path}`.

### 13. URLs in the content

```bash
php artisan lara:v8:rewrite-urls --dry-run
php artisan lara:v8:rewrite-urls
```

Set `LARA_V8_SITE_HOSTS` (e.g. `anpak.eu`) so absolute URLs to the site itself count as internal.

- **Media URLs** in the HTML (`src`/`href` in every text column): `/assets/media/{entity key}/{file}` → `/storage/{the path the media import copied it to}`; other v8 media folders (editor uploads such as `images/shares`) are copied to the same path on the public disk → `/storage/images/shares/…` (file names URL-encoded). The **content import applies the same rewrite** while it imports, so a content rerun does not bring the v8 URLs back; `rewrite-urls` is then a check that also catches what the content import could not resolve. A URL whose file is missing is left as it is and reported.
- **Internal links** (`/{locale}/…`, and absolute URLs to the site hosts) are matched against the v10 routes (without the locale prefix, as v10 registers them per locale) and reported when they only reach the 404 route or a detail page whose slug does not exist; other root paths are checked as files in `public/`. Links are reported, not changed: v8 and v10 menu URLs are the same, so they mostly keep working.
- An HTTP status check does not work for this: v10 answers an unknown URL with the home page and status 200.

### 14. Client theme

A v10 client theme is a folder `laracms/themes/{client}` with `_assets` and `views` only (no provider or composer package), a child of `base`. The theme name is the plain client name (no year suffix).

1. **Check for earlier v10 work first.** If the client already has a v10 theme (anpak: `__lara10_cloudways/_local/anpak10`, repo `appdezign/anpak-eu`), start from that; take the working copy and check it against the current `demo`/`base` (`diff -rq`). Otherwise copy `laracms/themes/demo` to `laracms/themes/{client}`.

   **Then choose the CSS approach with the user, before porting, and record it in the plan.** The migrated themes do not all share one CSS structure. There are two:

   | | A. Built on `demo` | B. Live's own CSS ported |
   |---|---|---|
   | Sites | anpak, seerden, doormode, macgyver, inventive, hwn; gain as the bridge (demo structure plus the v8 SCSS compiled into `custom/gain-v8.css`) | zuidland (the first, 2026-11-29), nsd, sd-fryslan, friesevogelwachten.nl (+ lokaal) |
   | `_assets/css` | demo's `component.css` + `component/*.css`, `custom.css` + `custom/general.css`, `custom/typography.css`, plus `custom/{site}.css` | `app.css` imports only `custom/{site}-grid.css`, `-silicon.css`, `-v8.css` and `{site}.css`; **no** demo component CSS |
   | Views | demo/base views, restyled in Tailwind/daisyUI | v8 markup and class names kept (Bootstrap grid as `.bs-row` plus Tailwind widths) |
   | Result | close to live, in the house structure | live's design exactly (measured at 1440/1024/768/390, with pixel overlays) |

   - **This step's default is A.** B was chosen for zuidland because design accuracy was the brief there (the client's webmaster is a graphic designer; user, 2026-11-29). nsd, sd-fryslan and friesevogelwachten.nl then each took B's scripts and files from the site before them, because that was the nearest working example. None of them had its own reason for B. The user would rather every site had the same structure (2026-12-04), so do not carry B over from the previous site: pick it only when the user asks for it.
   - **How B works.** Start from `demo`, then remove its component and custom CSS: its rules clash with the v8 class names (`.container`, `.row`, `.navbar`, `.btn`, typography) and add rules that live does not have. The four files:
     - `{site}-grid.css`: Bootstrap's grid base (`.bs-row` with its own `--bs-gutter`, `.bs-col`, `.row-cols-*`). It comes before the v8 styles, so the site's own column rules win.
     - `{site}-silicon.css`: **generated** by `build_silicon.py` from live's `app.min.css`. It keeps only the rules whose classes the views or JS use, plus the `:root` variables, element rules and icon `@font-face`s. Regenerate it after every ported view, and never edit it by hand.
     - `{site}-v8.css`: live's own site CSS, copied unchanged into `@layer components`, with its image URLs made absolute.
     - `{site}.css`: only the measured fixes (container, preflight reverts).

     Vendor CSS (swiper, AOS, lightGallery) goes in the components layer before these four files. In daisyUI, exclude every component whose name the v8 markup uses (see the gain gotchas), and add `@source not inline("collapse")`. Safelist the grid widths and offsets that `_grid/vars.php` builds at runtime (`@source inline`).
   - **B's tooling.** The latest copies of the scripts are in `bfvw8246/.ai/plans/bfvw-compare/scripts/`:
     - Porting views: `v8port.py`, `v8post.py`, `v8header.py`, `port_rest.py`.
     - CSS: `build_silicon.py`, `minify.py`.
     - Measuring (puppeteer-core in the scratchpad): `shot.cjs`, `overlay.cjs`, `boxes.cjs`, `interact.cjs`, `jserrors.cjs`, `fonts.cjs`, `regress.sh`.

     The zuidland plan (`zuidland8246/.ai/plans/2026-11-29-migrate-v8-to-v10-zuidland.md`, task 12) gives the reasoning behind each step.
   - Zuidland is half-way between the two: next to the four files it still has demo's top-level `component.css` and `custom.css`.
2. `vite.front.client.config.js`: `const THEME_NAME = '{client}';` — and `.env`: `LARA_CLIENT_THEME={client}`.
3. Fonts: the theme loads Google fonts by name (`@googlefonts('lato')`); register each in `config/google-fonts.php`.
   **Rich editor grids** (converted v8 column shortcodes, or made in the v10 editor) need `.grid-layout` CSS in the client theme, or the columns stack on the front (the admin is not affected). Base and demo had the rules in `_assets/css/component/grid.css` until "Update rgb to modern syntax in css files" (22 April 2026) dropped them; they are back on `feature/package-upgrade` (2026-12-15; base `919c35a`, demo `485df89` use the theme's breakpoints), so a theme copied from demo or base before that release lacks them.
   - Check: `grep -rn "grid-layout" laracms/themes/{client}/_assets/css`. Missing, or with hard-coded widths (`@media(min-width: 64rem)` and the like): copy the block at the end of base's `component/grid.css`. It stacks the columns, then from `data-from-breakpoint` on applies `grid-template-columns: var(--cols)` and `grid-column: var(--col-span)` through Tailwind variants (`lg:grid-cols-(--cols)`), so it follows the theme's `--breakpoint-*` (base/demo: lg = 62rem, not Tailwind's 64rem). A B theme (no demo component CSS) puts it in `custom/{site}.css`; doormode has its own version with the v8 gutter in `custom/doormode.css`.
   - Verify after the build: the served theme CSS contains `.grid-layout[data-from-breakpoint=`, and a page with a grid shows its columns side by side from the block's `data-from-breakpoint` up (`md` = 768 px for converted v8 shortcodes, `lg` = 1024 px), one column below it.
   - **Sites already migrated:** check every client theme once, in the order of the Sites list below, and note the result in the site's section (has it / added in {version}).
4. Build and refresh:
   ```bash
   npx vite build --config vite.front.client.config.js
   php artisan optimize:clear && php artisan responsecache:clear && php artisan lara:route:cache
   ```
5. Request every menu URL and read the log for the first error of each page.

**Porting v8 views** (v8port.py / v8post.py in the site plans): besides the markup,

- `config('lara.lara_maj_ver')` no longer exists: use `$globalsettings->lara_version_major` (also `lara_version`, `_minor`, `_patch`).
- Dates: v8's `Date` was Jenssegers\Date (translated month names in `format()`); v10's is Carbon: `translatedFormat('j F Y')` for every format with `F`, `M`, `D` or `l`.
- `MenuWidget` `showroot` means the same as in v8 since core 10.7.40 (`false` hides Home): keep the v8 value. Before 10.7.40 it was inverted (zuidland, nsd, sd-fryslan set the opposite).
- Tag slugs with a language suffix: see step 9.

All of this is site code (theme, Vite config, `.env`, `config/google-fonts.php`): never commit it to the `v8-migration` branch.
- **Favicons: take them from v8's published folder** `public/assets/themes/{v8 theme}/favicon/`, not the v8 theme source: v8 sites often kept their icons only there (friesevogelwachten.nl: the source had only `browserconfig.xml` and `site.webmanifest`; anpak's were under the old theme name `anpak2024`), and the migrated theme then carried Lara's default icons. Copy them into `laracms/themes/{theme}/_assets/_public/favicon/` and, as long as the built assets are tracked, `public/assets/themes/{theme}/favicon/`; copy the theme's `favicon.ico` to `public/favicon.ico` too (the template's is empty, 0 bytes). Check: the page's 32×32 icon and `/favicon.ico` against v8 (`md5`).

### 15. Verify

```bash
php artisan lara:v8:verify            # problems only
php artisan lara:v8:verify -v         # every check
php artisan lara:v8:verify --only=counts --only=media   # counts, sync, media, links, tags, related
```

Changes nothing. Exits with an error code when a check finds an error.

- **counts:** rows and published rows per content type and language, v8 against v10. "Published" is what the front shows: for an entity without a status every non-trashed row (v10 ignores its `publish` column then; v8 had none, e.g. clients). Fewer rows than v8 is an error, more is a warning.
- **sync:** every import step in dry-run mode. Anything it would still create, update or remove is a warning: v10 was changed after the import (e.g. the site overrides), or v8 changed since.
- **media:** every Curator file, image link (media item and record exist), and file / video-file entry exists on its disk. Missing is an error.
- **links:** v8 media URLs left in the HTML, and internal links that do not reach a page (the `rewrite-urls` check, dry run).
- **tags:** no v8 root tag left, and every tag tree is a valid nested set.
- **related:** every related object points to a page, record or menu item that exists in v10 (menu items are imported after the objects, so module page targets are first checked here; missing is an error), and a content type with related objects has `objrel_has_related` on (otherwise the front does not show them; a warning).

Run it after the import and again after the final sync. Every warning should be one you can explain (a site override, a content issue to fix in v10).

### 16. Site overrides

Content you change in v10 before go-live is overwritten by the next import, unless it is a site override. Record every deliberate difference from the v8 data in `v8-overrides.php` in the project root (copy `v8-overrides.example.php`; another path: `LARA_V8_OVERRIDES`):

```php
return [
    ['table' => 'lara_blocks_widgets', 'where' => ['id' => 591], 'set' => ['hook' => 'home2'], 'reason' => 'ATEX second on the home'],
    ['table' => 'lara_sys_languages', 'where' => ['code' => 'en'], 'set' => ['publish' => 0], 'reason' => 'English not in use'],
];
```

`set` replaces column values; `replace` replaces text inside a column, e.g. one old link in a body: `'replace' => ['body' => ['/nl/old' => '/nl/new']]`.

Every import applies them while it builds the rows (`SiteOverrides`, in `SyncsRows` and the content import), so a rerun keeps them and `verify` counts them as in sync. `verify` also reports an override whose row no longer exists, or whose values are not in v10 yet. The file is site data: it belongs in the site repository, not on the migration branch.

### 17. Final sync

1. Announce a content freeze on the v8 site (no edits until go-live).
2. Fresh copy of production, into the same database and media path (the user exports the dump with TablePlus into `{site}8246/.lara/dbdump/` and copies the media with SFTP; Claude loads the dump locally):
   ```bash
   mysql -h127.0.0.1 -uroot -e "DROP DATABASE v8_{site}; CREATE DATABASE v8_{site} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -h127.0.0.1 -uroot v8_{site} < {fresh-production-dump}.sql
   # media: copy the v8 app's public/assets/media into an emptied {LARA_V8_MEDIA_PATH} (SFTP, e.g. in PhpStorm; or rsync -av --delete)
   ```
   The read-only grant survives the drop (`GRANT` is per database name).
3. Dry run, then the sync:
   ```bash
   php artisan lara:v8:sync --dry-run
   php artisan lara:v8:sync
   ```

`lara:v8:sync` shows the v8 database and its latest change (check that it is the fresh dump), the number of site overrides, then runs in order: `import-entities`, `import-users`, `import-content --fresh`, `import-objects --fresh`, `import-menus --fresh` (route names and route cache), `import-settings --fresh`, `import-media --fresh`, `rewrite-urls` and `verify`. It exits with an error code when a step does. In production it asks first (`--force` skips that).

After the admin's Pages list has been opened in v10, the sync (and its dry run) reports pages as updated although v8 did not change: `--fresh` writes the derived page columns from v8, and v10 renumbers `position` (1001, 1002, … where v8 has 101, 102, …; same order) and touches `updated_at` (doormode: 16 pages). Harmless; to be sure during a freeze, compare the pages table before and after (`ishome`, `menuroute` and the content must be identical).

A step that reports an error **stops the sync**: the later steps run with `--fresh` and would remove v10 rows (for example the media links of a content type whose records were not imported). The output names the step and the ones not run; fix the error and run the sync again. A dry run always runs every step.

Not included on purpose: `import-entities --update` (regenerates code: run it by hand when the sync reports an entity difference) and `import-users --prune` (would remove users created in v10).

### 18. Go-live

Per site, copy this list into `docs/migrate-v8/sites/{site}-go-live.md` and fill in the site's facts.

**Guide the deploy step by step (user's request, 2026-11-19).** For staging and again for production, Claude walks the user through these steps one at a time: one server command or setting per step, wait for the result, check it from here (status, titles, assets, `/storage`, fonts), then the next step. Never hand over the whole list at once. Cover every item of "Deploy lessons" below explicitly; they were missed on seerden's first staging deploy.

**Staging becomes production (user, 2026-11-19).** Staging and production are always on the same Cloudways server. The v10 staging app becomes the production app at the switch: the domains move from the v8 app to the v10 app in the Cloudways dashboard (no DNS change; SSL issued right after the move), and the v8 app stays on the server, without domains, as the fallback (temporary URL, crons and mail off). At the switch: `robots.txt` back to the repo version (staging blocks robots), `APP_URL`/`APP_ENV`/production mail in `.env`, fonts fetched again (fonts.css holds the staging URL), the sitemap again, reCAPTCHA keys for the production domains, the non-www → www redirect, and the staging domain removed or redirected (one `robots.txt` serves every domain of the app). The final production dump is taken from the v8 app before its domain moves. Steps 12 and 15 below then mean: move the domains, and keep the v8 app.

**Deploy lessons (seerden staging, 2026-11-19)**

- **Dump with `--skip-tz-utc` (zuidland staging, 2026-11-30).** The `lara_*` date columns are `TIMESTAMP`. The local MySQL runs in `SYSTEM` = CET, so a plain `mysqldump` (it adds `SET TIME_ZONE='+00:00'`) writes every date 1–2 hours earlier; the Cloudways MySQL reads them in UTC, so the server shows them 1–2 hours earlier than local and v8: items published at midnight show **the previous day** (zuidland's news dates: "18 oktober" instead of "19 oktober"). With `--skip-tz-utc` the dump holds the values as the local site shows them (= v8) and the server stores them unchanged. Check after each import: the staging pass (local against staging) has no date lines. hwn and gain were dumped without it: their stored times are 1–2 hours early (gain has no item at midnight, so no date shows a different day); check hwn's dates.
- `.env` values with a space need double quotes: `APP_NAME="Seerden Communicatie"`. Unquoted, the site answers 500 as soon as the config cache is cleared; before that, the cached config hides the change (titles kept the old name).
- `public/storage` is committed in the project as a symlink to a developer folder, and `php artisan storage:link` does not replace an existing link: run `rm public/storage && php artisan storage:link` and check `ls -l public/storage` (→ `storage/app/public`). Otherwise every `/storage/...` URL redirects to `/{locale}/storage/...`: no fonts, no editor images in the page bodies. **Untrack it in the site repo** (`git rm --cached public/storage`; the path is already in `.gitignore`): a Cloudways dashboard pull restores tracked files, so on seerden every pull broke `/storage` again (found at the switch). The first pull of that commit removes the link one last time: run `php artisan storage:link` after it.
- **Database work on a server is done by the user in TablePlus** (user, 2026-11-20): exports, imports and queries. Never give `mysql` commands for the server and never ask to upload SQL files. Every database step becomes a file in `__migrate/{site}-deploy/` that the user imports with TablePlus into the named database: the deploy dump (`{target}.sql`), and extra rows as guarded inserts (`INSERT … SELECT … WHERE NOT EXISTS`, safe to import twice; seerden: `translations-v1.0.1.sql`). Check the result from here afterwards.
- The application user may not be able to write to the home folder (seerden). Upload the media archive with SFTP to the app's `public_html/storage/app/` (Laravel writes there; the web root is `public/`, so it is not served), unpack it from there and delete it afterwards. (On seerden the dump was loaded the same way with `mysql`; from now on the dump goes in through TablePlus, see above.)
- `php artisan tinker` cannot run without a writable home folder (`~/.config/psysh`), and `--execute` then fails without a word (seerden: the sitemap was not rewritten). Generate the sitemap with its scheduler task: `php artisan schedule:test --name=google-sitemap`, and check the file date (`ls -l public/sitemap.xml`).
- At the switch two apps are open on the same server: before every command, check which app the shell is in (`grep -m1 '"version"' composer.json`: v8 `8.x` (seerden `8.0.8`, sd-fryslan `8.1.7`), v10 `10.7.x`). On seerden a cache command ran in the v8 app (`responsecache` unknown there; harmless, but the v10 caches were not cleared).
- The Cloudways non-www → www redirect sends every non-www URL to the www **home** (the path is dropped) and does not cover `/storage` files. Kept on seerden (user; v8's canonical was already www); a host-specific `.htaccess` rule before the Laravel rules would keep the path.
- **Behind Cloudflare, make the non-www → www redirect a Cloudflare Redirect Rule** (doormode, 2026-11-23): hostname equals `{domain}` → dynamic `concat("https://www.{domain}", http.request.uri.path)`, 301, preserve the query string (Cloudflare's template "Redirect from root to WWW"; the template "from WWW to root" is the reverse: check the hostname). It keeps the path, covers `/storage` and never reaches the server; leave Cloudways' www redirect off. The v8 app's redirect can be a Cloudways app setting that does not move with the domains: check `http://{domain}/some/path` right after the move. Cloudflare edges pick up a rule change within a few minutes (mixed answers until then).
- The user copies files with SFTP in PhpStorm, not rsync: name the source and target folders, then check the result from here (file counts, `diff -rq`, no `._*`).
- `php artisan google-fonts:fetch` after `APP_URL` is set (the media archive leaves `_fonts` out on purpose).
- Generate the sitemap once (step 6 below).
- Staging is indexable (`robots.txt` allows all, no `noindex`): password-protect it (Cloudways) or block robots there.
- Build the media archive with Python's `tarfile`, not macOS `tar`: bsdtar writes non-ASCII file names decomposed (NFD), which a Linux server does not match with the composed (NFC) URLs in the pages (seerden: one editor image with "ö"/"â" gave 302), and it adds `._*` AppleDouble files; GNU tar on the server then warns `Ignoring unknown extended header keyword 'LIBARCHIVE.xattr.com.apple.provenance'` (harmless). See step 6 for the command. `tarfile` keeps each name as it is on disk: friesevogelwachten.nl's sub app had nine names already decomposed in the v8 source, linked decomposed in the content too (`Jeugdfu%CC%82gelwachtdei`), so they had to stay that way (200 on staging); check such names with the content's URLs, not by normalizing them.
- The admin images in `public/assets/filament/img` must be in git (see Built assets in git); check `/assets/filament/img/favicon.png` and the admin login page after a deploy.
- When checking a deploy, request every page's images and assets, including the `/storage` editor images in the page bodies, not only a few sample pages.
- **Alias domains can live in a separate app** (nsd, 2026-12-01): a third app (primary `nsdlabelling.com`, about 40 alias domains with www) also listed the site's own `www` in its Domain Management (not on its certificate). After the domains moved, nginx sent `www` to that app (wrong certificate; its redirect to `www` looped). Before the switch, list every app on the server and its domains; after it, check the certificate each host name gets (`openssl s_client -servername {host} -connect {ip}:443`): an unknown host gets `*.cloudwaysapps.com`, so another certificate means another app claims the name.
- **Before the switch, list every name the v8 app answers for:** its Cloudways domains and the names on its certificate (`echo | openssl s_client -servername {host} -connect {ip}:443 | openssl x509 -noout -ext subjectAltName`). friesevogelwachten.nl's v8 main app also served `bfvw.nl` and `www.bfvw.nl` (DNS straight at the server, outside Cloudflare), which no plan listed; they move with the other domains and go on the v10 app's Let's Encrypt certificate. Until that certificate is installed the server hands out the old staging certificate: behind Cloudflare (Full mode) nobody notices, a name outside Cloudflare fails.
- **Right after the domain move nginx can still serve the v8 app's certificate** (sd-fryslan, 2026-12-02: a valid Let's Encrypt certificate for both names, issued to the v8 app earlier that day; the page itself already came from v10). It works, but it renews with the v8 app: always install Let's Encrypt in the v10 app after the move and check the issue date (`openssl s_client -servername {host} -connect {ip}:443 | openssl x509 -noout -dates`).
- **Create `storage/framework/{cache/data,sessions,views}` on a fresh app** (nsd): they are not in git; `cache:clear` reports "Failed to clear cache" without them.
- **Test the forms on staging with a real address** (nsd): with `QUEUE_CONNECTION=deferred` the mailables are built after the response. Core before 10.7.39 shared one mail-data object between the visitor's and the webmaster's mail, so the visitor got the webmaster mail (fixed in core 10.7.39; site form controllers with their own `sendMail()` need a copy per mail too). Check the message on the page as well: computed visibility, not just classes.
- **A sync that stopped silently can be an IP allow-list** (ienster, 2026-12-06): v8's Brevo sync had written nothing since August and logged no errors. The ported v10 sync logs the answer: 401 `unauthorized`, "unrecognised IP address 95.179.176.155" (the Brevo account only accepts API calls from its authorised IPs, and the server is not on the list). Port a site's external syncs so that they log a failed request, run them once on staging (`php artisan schedule:test --name=…`) and read the log; a staging app on the same server has the same IP as live. Without a key the v10 sync sends nothing, so an empty key keeps a sync that will not be fixed out of the log.
- **`composer install` on a new app asks for credentials** (deschakel, 2026-12-06): the private repository `filarank-pro.composer.sh` (package `usamamuneerchaudhary/filarank`) needs a username and password, so `composer install --no-dev -o --no-interaction` fails. Run it interactively and enter the credentials (as in the local `~/.composer/auth.json`), or put an `auth.json` for that host in place first.
- **Make `public/storage` a relative link on Cloudways** (deschakel, 2026-12-06): `php artisan storage:link` writes an absolute link with the path PHP sees (`/home/{server}.cloudwaysapps.com/{app}/public_html/storage/app/public`), which nginx did not follow: every `/storage/...` file (fonts stylesheet, a page's docx) went to Laravel and got a 302 to `/nl/storage/...`, while the glide images (which do not need the link) worked. Use `rm -f public/storage && ln -s ../storage/app/public public/storage`, and check a `/storage/` file from outside, not only images.
- **After every `.env` change on the server, run `php artisan optimize:clear` first** (deschakel switch, 2026-12-06): `lara:route:cache` also writes the config cache (`bootstrap/cache/config.php`), so the staging values (`APP_ENV=staging`, the `v10.` URL) stayed in force after the production `.env` was in place: the non-www host answered 200 and `/` redirected to non-www. Check with `php artisan config:show app.env` and `app.url`, then fonts, caches and `lara:route:cache`.

**Before (staging)**

1. Server: PHP 8.4 (`composer.json` requires `^8.4`); **enable `tmpfile`, `highlight_file`, `fpassthru` and `putenv`**, which Cloudways disables by default (`putenv`: the admin's route-cache rebuild needs it; found on hagelbestendigdak.com 2026-12-12) (Application Settings → PHP: remove them from `disable_functions`; an existing v8 application has them disabled too); a database, the cron for the Laravel scheduler (`* * * * * php artisan schedule:run`: sitemap daily, media sync hourly, Google Analytics), Apache serving `public/` (a folder with `index.html` such as `public/flyer` is served directly; Herd's nginx does not, so check it here).
2. Site code: the project with the generated `laracms/app`, the client theme, `v8-overrides.php` and the site config (fonts, title separator). This is site code, not the migration branch.
3. `.env`: `APP_NAME` (the site name in every page title), `APP_ENV=production` only on production (see 7), `APP_DEBUG=false`, `APP_URL`, `LARA_CLIENT_THEME={client}`, `APP_TIMEZONE=Europe/Amsterdam`, the mail settings, the site's Google Maps, reCAPTCHA and GA4 keys, and `CONSENT_GA4_ID` (GA4 for the cookie-consent plugin). `LARA_V8_*` only if the import runs on the server (see 6).
4. **Google Analytics credentials, by hand:** upload the service-account file to `storage/app/analytics/service-account-lara-dash.json` (`config/analytics.php`). It holds a private key, so it is in no repo (`storage/app/analytics/*` is git-ignored); without it the admin dashboard gives an error on the first deploy.
5. Build: the servers have no Node, so **the built assets are committed in the site repo** (see Built assets in git below); on the server only `composer install --no-dev -o` and `php artisan storage:link` (replace a committed `public/storage` symlink).
6. Data: run the import locally (steps 2 and 4–13, or the sync of step 17), `lara:v8:verify` (no errors, every warning explained), then move the v10 database (`mysqldump --single-transaction --routines --skip-tz-utc` locally into `{site}-deploy/{target}.sql`; the user imports it into the server database with TablePlus; **`--skip-tz-utc`**: see Deploy lessons, dates one day early) and `storage/app/public` to the server, without `storage/app/public/_fonts` (with Python, so file names stay NFC and no `._*` files: `python3 -c 'import tarfile; t = tarfile.open("media.tgz", "w:gz"); t.add("storage/app/public", arcname="public", filter=lambda i: None if i.name == "public/_fonts" or i.name.startswith("public/_fonts/") else i); t.close()'`; not macOS `tar`, see Deploy lessons). Keep these files per site in `__migrate/{site}-deploy/` (`{target}.sql`, `{target}-media.tgz`, `backups/` for the dumps taken before the final sync), for staging and again for production; never in a repo (the dump holds password hashes). On the server run `php artisan google-fonts:fetch` after `APP_URL` is set: the fonts stylesheet holds absolute URLs of the site that fetched it. The server then needs no v8 database. (Running the import on the server works too, with the `LARA_V8_*` settings and a v8 database there.) Generate the sitemap once: `php artisan schedule:test --name=google-sitemap` (tinker fails without a writable home folder, see Deploy lessons).
7. Forms: v10 sends form mail with the `dev` mailer (`MAIL_DEV_*`) unless `APP_ENV=production`, and then to `company_email` with the `smtp` mailer; reCAPTCHA is only checked in production. On staging, submit every published form and check the mail on the dev mailer; check reCAPTCHA right after the switch.
8. Compare with live once more (step 22 scripts: titles, headings, text; desktop and mobile).

**Switch**

9. Content freeze on the v8 admin (tell the editors; disable logins if possible).
10. Final sync (step 17) from a fresh production dump and media: `lara:v8:sync --dry-run`, then `lara:v8:sync`; `lara:v8:verify`.
11. Set the production `APP_URL`, then `rm -rf storage/app/public/_fonts && php artisan google-fonts:fetch` (the fonts stylesheet was written with the staging URL), then `php artisan optimize:clear && php artisan responsecache:clear && php artisan lara:route:cache` (or `composer cache`). When deploying over an earlier install, also clear its sessions (`storage/framework/sessions/*`, or the `sessions` table): the imported users keep their v8 ids, so an old session can point to another user (anpak: `/admin` gave a 404 in a browser that was still logged in).
12. DNS / vhost switch to the v10 server; SSL certificate for the domain (and `www`).
13. Right after: home, every menu item, a detail page per content type, the downloads (PDF), the 404, a form with reCAPTCHA and its mail (`company_email` and the confirmation to the sender), the cookie consent, `robots.txt`, `sitemap.xml` (`schedule:run` once, or wait a day), old URLs that Google has indexed.
14. Search Console: submit the sitemap; watch the coverage for 404s in the first weeks and add redirects for them in v10.

**Fallback**

15. Keep the v8 site and its database read-only for a few weeks (another vhost, no public DNS). Switching back is a DNS change; content edited in v10 after the switch would have to be redone in v8.

### Built assets in git

The site repo tracks `public/assets/admin` and `public/assets/themes/{base,client}`, so a pull always brings code and assets that belong together (anpak since 2026-11-17; before that, uploading `public/assets` by hand led to a 500 when a branch switch removed it).

- `.gitignore`: instead of `/public/assets/`, ignore only `/public/assets/filament/*` with `!/public/assets/filament/img/` (composer's `filament:upgrade` regenerates the css, js and fonts there on the server; tracked, they would dirty the server's working tree and block the next pull; but `img`, the admin login background, logo and favicon, is copied from `laracms/core/resources/_filament` by the admin Vite build, so it must be tracked: seerden staging had none; anpak has it only from the earlier assets upload) and `/public/assets/themes/demo/` (unused).
- Build in the **release branch**, never in feature branches (the hashed names would conflict): `git flow release start {version}`, then
  ```bash
  npx vite build --config vite.admin.config.js && npx vite build --config vite.front.base.config.js && npx vite build --config vite.front.client.config.js
  git add public/assets && git commit -m "Build assets"
  ```
  then `git flow release finish`. The builds empty their output folder, so removed files show as deletions. A conflict in `public/assets` is resolved by building again, not by merging.
- Deploy: pull `main`, `composer install --no-dev -o`, `composer cache`.
- **The first pull that adds the tracked assets** meets the same files untracked on the server; git refuses to overwrite them. Move the uploaded copies aside first (`mv public/assets/admin public/assets/themes/{base,client} ~/assets-before-tracking/`), pull, check the site, then delete the copies.

## v8 → v10 mapping (`V8Map`)

`app/Console/Commands/LaraV8/Support/V8Map.php` holds every translation of v8 configuration; it covers all values the v8.2.46 core knows, so it should not need changes per site. Unit tests: `tests/Unit/LaraV8/V8MapTest.php` (they also fail when a v10 release renames a field type, hook or nav group).

- **Core content types** (page, larawidget, cta, slider) keep their v10 configuration (fields, views, code). Only their data is imported, with column renames: larawidget → `widgets` / `lara_blocks_widgets`, `relentkey` → `resource_slug`, `term` → `resource_term`, `imgreq` → `image_required`, `maxitems` → `max_items`, `isglobal` → `is_global`; page `show_in_app` is dropped. Widget `customtags` is the site's own field where live widgets use it (CoreCustomFields; zuidland: the status label of its feature widgets); until zuidland it was dropped, as no site had values.
- **Core custom fields**: a v8 custom field of a core content type that v10 lacks (not a v10 column, not renamed or dropped above) is added to the v10 core entity when live records use it (`CoreCustomFields`; seerden `page.subtitle`).
- **Core field values**: v8 Bootstrap colour `primary` → v10 `brand` (cta) / `brand1` (slider) (`V8Map::CORE_VALUES`). Dynamic options (`get_widget_templates`, `get_entity_resources`, `get_entity_terms`) come from the theme: check that the client theme has the widget templates the v8 data uses.
- **Site content types** are rebuilt from the v8 configuration: `resource_slug` = plural key, model `Lara\App\Models\{Key}`.
- **Field types**: `text` → `textarea` (v10 `text` is a single line), `mcefull`/`mcemin` → `richeditor`/`richeditormin`, `integer`/`intunsigned` → `number`, `decimal108`/`decimal118` → `latitude_10_8`/`longitude_11_8`, `boolean`/`yesno` → `toggle`, `selectone`/`selectone2one` → `select`, `color` → `colorpicker`, `video` → `string`, `custom` → `textarea`; same name for the rest. Forms use the v10 form field types. Changes in behaviour are reported (`FIELD_TYPE_CHANGES`).
- **Hooks**: `before` → `before-title`, `between` → `after-slug`, `after` → `after-last`, `default` → `default` (same position in the form). States and operators keep their names. v8 options `{"0":"a","1":"b"}` become `["a","b"]`.
- A v8 condition with several values (`feature || featuresmall`) is not supported by v10, which compares one value; reported.
- **Entity settings**: `lara_ent_entity_columns`, `_panels` and `_object_relations` map to the `col_has_*`, `sort_*`, `show_*`, `objrel_*`, `filter_*` and `media_*` columns of `lara_resource_entities`; `max_images > 1` means a gallery; disk `localdisk` → `public`. Settings without a v8 source keep their v10 value or default.
- **Permissions**: v8 ability `{action}` on `{entity_key}` → v10 `{action}_{entity_key}`; `view` also gives `view_any`, `delete` also `delete_any`. v8 subjects without a v10 permission (headertag, language, redirect, seo, tag) are skipped.

## v8 facts (v8.2.46)

- Media are on disk `localdisk` = `public/assets/media`, one folder per entity key, each with `_trash` and `_archive` subfolders and an `.htaccess`.
- **`_archive` is not a bin**: live records can refer to files that only exist in `{entity}/_archive` (anpak: 5 docs). Look there when a file is not in the entity folder (`V8Source::mediaFile()`). `_trash` is never used.
- Media folders also hold files no media row refers to (old uploads, deleted media); they are not imported.
- The v8 front processes **column shortcodes** `[kolom_XvanN]` in the HTML (`FrontObjectTrait`, Bootstrap row with `lara-front.shortcode.bootstrap_gutter_class` `gx-48` and breakpoint `md`); v10 has no shortcodes. The content import converts them to rich editor grids (step 8).
- v8's TinyMCE keeps **plain `<div>` blocks** as editors typed them (one line per div); the v10 rich editor (Filament/TipTap) unwraps them on save. The content import makes them paragraphs (step 8).
- `lara_object_images.entity_type` holds full v8 class names (`Eve\Models\Blog`, `Lara\Common\Models\Page`); `filename` is relative to the entity folder.
- v8 stores "no value" as SQL `NULL`, an empty string or the **string `'NULL'`** (e.g. `condition_field`); treat all three as empty (`V8Source::isEmpty()`).
- A custom field can be defined twice in `lara_ent_entity_custom_columns` (anpak: `location.latitude`, `location.longitude`); import it once.
- Content tables: pages and entities `lara_content_{plural key}`, blocks `lara_blocks_{plural key}`, forms `lara_form_{plural key}` (`V8Source::contentTable()`). The other entity groups (menu, tag, auth, builder, tools, seo) are system screens, not content types.
- Tables are `utf8mb3` / `utf8_unicode_ci`; they import fine into MySQL 5.7.
- Sites carry **demo leftover content types** from the v8 demo (seerden: city, product, sponsor, story; anpak had their language groups only): `menu_position` NULL, so not in the v8 admin menu, with no or only "Lorem ipsum" records. Leave them out with `LARA_V8_SKIP_ENTITIES` (step 3).
- **Older installs keep an older schema** even on v8.2.46: inventiverepair's `lara_content_pages` has no `template` and no `lead` column, but a `pageid` (an outline number such as `02.01.03` that no v8 code reads). The imports read `template`/`lead` only when the column exists (every page then keeps the default page view); `pageid` (there also a custom field of the page type) is not imported (`V8Map::CORE_ENTITIES`, so not built by `CoreCustomFields`; user 2026-11-24) and reported. Other tables differ too (sliders without `subtitle`, events with a `location` text): compare the snapshot's columns with an earlier site's when a test or import fails on a column.
- `information_schema.tables.table_rows` is an estimate (InnoDB): it said 0 for seerden's story and city, which have 1 row each. Count with `COUNT(*)` or read the inventory.

## Gotchas

- **Never copy the laracms10 development folder** to start a site. Its `laracms/core` and `laracms/themes/{base,demo}` are symlinks into the git-controlled `laracms10pack`, and `composer install` would write through them. Always clone the project repo.
- **Timezone: `APP_TIMEZONE=Europe/Amsterdam`** in every `.env` (local, staging, production). v8 runs in `Europe/Amsterdam` (hard-coded in its `config/app.php`) and stores Amsterdam wall times; the v10 template defaults to UTC, so v10 would read them as UTC: scheduled publishing (`publish_from`) starts 1–2 h late, new records get times 1–2 h earlier than the imported ones, and an event's "today" turns at 01:00/02:00. Found 2026-12-03 (friesevogelwachten.nl, in the sub app's central import); the sites migrated before ran in UTC: records made since their go-live carry UTC times (a per-site correction is the user's call).
- Artisan cannot boot without an existing database (`HasSetup`), so create the database before `key:generate`.
- Plain `php artisan migrate` finds nothing: the migrations live in `laracms/core/src/common/Database/Migrations` and `laracms/app/Database/Migrations` and must be run with `--path` (see step 1).
- `.env.example` on `main` is the stock Laravel file (sqlite, no `LARA_*` keys). Base the `.env` on a working v10 site and replace name, URL, database, key and third-party keys (Google Maps, reCAPTCHA, GA4).
- `public/storage` on `main` is a committed symlink to a developer folder; `storage:link` replaces it locally. Do not commit that change to `v8-migration`; in the site repo, untrack it (`git rm --cached public/storage`, see Deploy lessons). Better still: remove it from the project repo's `main`.
- `storage/app/public` is not git-ignored in the project repo (standard Laravel has a `.gitignore` there): the imported media show up as untracked files. Never add them to the `v8-migration` branch; a `storage/app/public/.gitignore` on `main` would prevent it.
- `herd link` runs Laravel Boost, which regenerates `CLAUDE.md`, `AGENTS.md` and `.claude/skills`. Revert with `git checkout -- CLAUDE.md AGENTS.md .claude`.
- `/config/lara-*` is git-ignored in the project, so site-wide migration settings live in `config/v8-migration.php`.
- `composer test` needs the front assets (Vite manifests) and a `tests/Unit` folder.
- The project autoloader is optimized (class map): after removing classes run `composer dump-autoload`, or `class_exists()` includes a missing file and throws.
- A bare essential install (10.7.15) has a front 500 (`getDefaultSeo()` on a missing home page: the essential seed has only an English home page while `nl` is the default) and a 500 on the Pages list (`ListPages::syncPagesWithMenu()` with a menu item whose page is missing). Both disappear once the v8 pages and menus are imported.
- **Keep the site and the tooling in separate working trees.** The site repo's `v10` branch tracks the generated `laracms/app`, the client theme and `v8-overrides.php`; `v8-migration` does not. `git checkout v8-migration` in the site's working tree removes the site code (and puts the demo `laracms/app` back). Use a git worktree for `v8-migration`, commit tooling there, then merge it into the site branch.
- **Clear the response cache after every deploy.** Front pages are cached whole for anonymous visitors (`spatie/laravel-responsecache`, a day on anpak: `RESPONSE_CACHE_LIFETIME`; header `X-Cache-Status: HIT`). `optimize:clear` only empties it when it shares the cache store with the app, so run `php artisan responsecache:clear` (part of `composer cache`) too. Otherwise a fixed page keeps serving the old version (anpak: the untranslated reCAPTCHA hint after the fix was live). When checking a deploy with curl, look at `X-Cache-Status` or add a query string.
- Widgets cache their HTML (slider, entity widgets): after changing a widget view run `php artisan lara:route:cache` (since core 10.7.40 it also drops the widget caches; before that `php artisan cache:clear`), not only `view:clear`.
- Tailwind 4 orders arbitrary breakpoints by value only within one unit: `min-[1200px]:` ends up before `md:` (rem), so `md:` wins. Write arbitrary breakpoints in rem (`min-[75rem]:`) like the theme's own.
- A client theme can redefine the type scale (`--text-4xl: 2rem` in anpak): use exact sizes (`text-[36px]`) when matching v8.
- Core looks for form mail views at `email.{resource slug}.webmaster|confirm`; v8-style folders (`email/contactform`) are not found and there is no fallback (base theme item).
- Outside `APP_ENV=production` form mail goes with the `dev` mailer to `config('lara.admin_company_email')`, and reCAPTCHA is not checked.
- The imported users keep their v8 ids: a session of an earlier install can point to another user (`/admin` gave a 404 in a browser still logged in). Clear the sessions when deploying over an earlier install.
- `spatie/laravel-google-fonts` writes `storage/app/public/_fonts/{hash}/fonts.css` with absolute font URLs of the site that fetched it (`APP_URL`). Copied to another server it still loads the fonts from there; with the local `*.test` URL Chrome asks "wants to access other apps and services on this device" (anpak, after go-live). Never copy `_fonts`; run `php artisan google-fonts:fetch` on each server after setting `APP_URL`.
- **Never edit `lang/vendor` directly.** Translations live in `lara_sys_translations`; the admin export (and `lara:v8:import-settings`) empties `lang/vendor/{module}/{locale}` and rewrites it from the database, so a hand edit is lost on the next export. Add or change the translation in the admin (or `Translation::updateOrCreate()`), export, and commit the exported files; on a live site the production database needs the same row. Keys missing from the v10 seed show as `_key` (`_error_recaptcha_not_checked`), and only where the view renders: the reCAPTCHA hint appears only with `APP_ENV=production`, so staging never shows it.
- `APP_NAME` is the site name in every page title and `og:site_name`; `CONSENT_GA4_ID` is needed by the cookie-consent plugin.
- **Deploying over an earlier install leaves untracked files behind.** A pull never removes files git does not track: old sessions (see above), uploaded assets, `config/lara-*.php` and generated code in `laracms/app` (models, entities, Filament resources and controllers of content types this site does not have). Filament loads every resource in `laracms/app/Filament/Resources`; a leftover whose content type is not in the database (anpak dev: the demo `Products`) makes the admin menu fail with `ModelNotFoundException`, so every logged-in `/admin` request answers 404, also in a private window and with `APP_DEBUG=true` (Laravel shows its plain 404 page for it). The server has no `git` (Cloudways keeps it outside `public_html`), so check the content-type folders against the site's content types, in the app folder:
  ```bash
  cd laracms/app
  ok='Blog|Doc|Service|Team'   # the site's content types, singular and plural prefixes (anpak: 15)
  for d in Filament/Resources Models Entities Policies Database/Factories Database/Migrations Database/Seeders Http/Controllers/Front/Entity Http/Controllers/Front/Form; do ls -1 "$d" 2>/dev/null | grep -Ev "^($ok)" | sed "s#^#$d/#"; done
  cd ../..
  ```
  Move what it lists to `storage/app/old-app/`, then `composer dump-autoload -o` (the class map still points to them), `php artisan optimize:clear` and `composer cache`. Old `config/lara-*.php` files override core's defaults: compare them with core and remove them when they hold nothing site-specific.
- **A 404 that debug mode does not explain:** send the request through the app as a user and print the exception. Laravel does not log 404s, and tinker may print nothing on Cloudways (it cannot write `~/.config/psysh`), so use a small script in the app folder, `storage/app/check-admin.php`:
  ```php
  <?php
  require __DIR__.'/../../vendor/autoload.php';
  $app = require __DIR__.'/../../bootstrap/app.php';
  $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  $user = isset($argv[1]) ? Lara\Common\Models\User::where('email', $argv[1])->first() : Lara\Common\Models\User::role('superadmin')->orderBy('id')->first();
  $app['auth']->guard('web')->setUser($user);
  $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Illuminate\Http\Request::create('/admin', 'GET'));
  echo 'user '.$user->id.' status '.$response->getStatusCode().PHP_EOL;
  if ($e = $response->exception ?? null) {
      echo get_class($e).': '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine().PHP_EOL;
      foreach (array_slice($e->getTrace(), 0, 15) as $f) { echo '  '.($f['file'] ?? '?').':'.($f['line'] ?? '?').' '.($f['class'] ?? '').($f['type'] ?? '').$f['function'].PHP_EOL; }
  }
  ```
  `php storage/app/check-admin.php [email]` (default: the first superadmin); remove the script afterwards.
- **Switching the server to an unrelated branch deletes files the old branch tracked.** If the server's git holds an earlier attempt whose branch tracked `public/assets` (or `public/storage/*`, demo files in `storage/app/public`), moving the deploy to the v10 branch removes those paths, including the built assets uploaded over them: every Laravel page then answers 500 (no Vite manifest), static files still 200 (anpak: after resetting `main` to the v10 branch and switching Cloudways to `main`). Switch the server's branch first and upload `public/assets` after, or unpack the assets archive again after the switch; then `optimize:clear` and `lara:route:cache`. Before the switch, list what would go: `git ls-tree -r --name-only {old branch} | sort > old; git ls-tree -r --name-only {new branch} | sort > new; comm -23 old new | git check-ignore --no-index --stdin`.
- **Two manual server steps, every site** (they are in no repo): enable `tmpfile`, `highlight_file`, `fpassthru` and `putenv` in the Cloudways PHP settings next to PHP 8.4, and upload the Google Analytics service-account file to `storage/app/analytics/service-account-lara-dash.json` (otherwise the admin dashboard errors on the first deploy).
- Cloudways "Deployment via Git" keeps the git data outside `public_html` (`git status` there: "not a git repository") and runs no composer, build or artisan command; the servers have no Node, so the built assets are committed (see Built assets in git).
- An HTTP status check cannot find broken links: v10 answers unknown URLs with the home page and status 200. Use route matching (`rewrite-urls`, `verify`).
- **After go-live, make the site repo the only remote.** A site starts as a clone of `lara-pro-cms-project`, so `origin` is the project repo and the site repo is added next to it, and every project tag (`v10.*`) comes along. A branch that still tracks `origin`, or a `git push --tags`/`--follow-tags`, then sends the site's commits or release tags to the project repo (anpak: tags `v2.0.3` and `v2.0.4` landed in `lara-pro-cms-project` and had to be deleted there). Once the site repo has its own `main`/`develop`, in every clone of the site:
  ```bash
  git remote remove site                                  # if the site repo was added as `site`
  git remote set-url origin https://github.com/appdezign/{site-repo}.git
  git fetch origin --prune
  git branch -u origin/develop develop && git branch -u origin/main main
  git config gitflow.origin origin                        # git flow pushes to this remote
  git tag -l 'v10.*' | xargs git tag -d                   # project tags; release versions come from composer.json
  ```
  A `v8-migration` branch in the clone then tracks a branch the site repo does not have: unset its upstream (`git branch --unset-upstream v8-migration`) and commit tooling fixes from a clone of the project repo. A worktree record can outlive its folder's link: if `git branch -d` says a branch is checked out in a folder that belongs to another clone (its `.git` file points elsewhere), remove only the stale record (`.git/worktrees/{name}`), then `git worktree prune`.

- **Clear the caches again after the domains move.** Cached widgets (menus, sliders) keep absolute URLs of the host of the request that filled the cache: a check on the staging domain after setting the production `APP_URL` left every menu link on www pointing to the removed staging domain (macgyverbouw). Run `optimize:clear`, `cache:clear`, `responsecache:clear`, `lara:route:cache` once the production domains are on the app.
- **The non-www → www redirect on Cloudways (no Cloudflare):** the apps run on pure nginx (`.htaccess` has no effect), Cloudways' rewrite rules drop the path and query (confirmed by Cloudways support), and it offers no nginx server block. macgyverbouw has it in the app: global middleware `RedirectToCanonicalHost` (`app/Http/Middleware`, prepended in `bootstrap/app.php`, production only, 301 to `APP_URL` + path + query; test `tests/Feature/RedirectToCanonicalHostTest.php`). Static files on the other host are served by nginx and not redirected. Behind Cloudflare a Redirect Rule does the same (doormode).

- **Lara CMS 10.7.50 (2026-12-09): forms with reCAPTCHA work in production again.** `FormController` has used `Lara\Front\Rules\ReCaptcha` since the v10 core, but the class was missing from core up to 10.7.49 (the v8 cores had it): on every v10 site with `GOOGLE_RECAPTCHA_SITE_KEY` set and `APP_ENV=production`, a form submit failed with `Class "Lara\Front\Rules\ReCaptcha" not found` (found on corpotfotografie.nl, the first live submit). Update every migrated site; until then, emptying the site key turns reCAPTCHA off and the forms work.
- **Lara CMS 10.7.40 (2026-12-02)** fixes the core and base items the migrations left (plan `laracms10/.ai/plans/2026-12-02-open-items-from-v8-migrations.md`). When a migrated site updates to it:
  - **`MenuWidget` `showroot` is flipped back to v8's meaning** (`true` shows Home, `false` hides it; the default `false`). zuidland, nsd and sd-fryslan set the inverted value in their headers: flip it with the update, or Home appears or disappears. A theme that relies on the default and should show Home needs `'showroot' => true` (base's headers pass it).
  - Only published languages are routed: a URL in an unpublished language is a 404 (no redirect, no "could not render the 404 page" log line). The overrides that unpublish the menu items and `is_home` of such a language are no longer needed (they do no harm).
  - Theme workarounds that can go: zuidland's `publish` check in `larawidget.blade.php` (unpublished widgets are left out), nsd's own filter on unpublished tags in the tag tree, and every site's `cache:clear` after a widget view change (`lara:route:cache` drops the widget caches). A client theme's `_grid/vars.php` is now found by core too (the views that require it directly keep working).
  - Base: an event without a location or geolocation renders, the gallery block only with images, translated month names, `index_sort` without terms, search excerpts on whole characters, the form template for a form type without views (hwn's quote and call-me forms). A module with only tagged menu items gets detail routes under its menu items (zuidland's areablog).
  - Core: a numeric slug finds its own record (sd-fryslan doc `06022019`); the form mail text comes from the email page's `intro` when it has no `lead` (nsd); related items and search results without a working link are left out (nsd).
- **Updating a migrated site** (the four sites, 2026-11-24; plan `__migrate/_notes/2026-11-24-update-migrated-sites-10-7-25.md`): after the git cleanup a site repo has only its own remote, so composer brings the core and themes, but **project-level changes** (`app/`, `bootstrap/app.php`, `laracms/app/Sitemap/…`, `.gitignore`, tests) must be ported by hand: compare the site's file with the project version it is based on, take the project version and put the site's own changes back on top. Site copies of base views (form views) need the base change too. Rebuild and commit the assets (base CSS changes with base views). Deploy straight to production after a manual Cloudways backup, with a text snapshot before and after (`__migrate/_notes/text_snapshot.py`). On these clones `git flow release start` refuses while `package-lock.json` is modified (create `release/{version}` with git), `release finish` needs a clean tree, `GIT_MERGE_AUTOEDIT=no` and a tag message without spaces; check `gitflow.prefix.versiontag` (anpak had none and tagged `2.0.5`). **Second round, 2026-11-29: all seven sites to 10.7.35** (plan `__migrate/_notes/2026-11-29-move-and-update-sites-10-7-35.md`; snapshots in `__migrate/_notes/update-10.7.35/`): first the local clones moved to `__lara10_cloudways/_local/{site}10` (Local setup per site), then per site the pins, the site's own version in `composer.json` (gain, hwn and inventiverepair carried the project's), `config/livewire.php` as the project's (10.7.30), and the tooling-only sitemap fix from `v8-migration` (a page item whose page is trashed is left out; ported on top of each site's own rules). Port from `v8-migration` too, not only from `main`: `laracms/app/Sitemap/…` changes there first. Check the site's own copies of base views against the base diff between the two versions (10.7.25 → 10.7.35: only `_search/result/result.blade.php`, which gain already had). A text snapshot of the local update against production first shows content edited in production after go-live (gain's mega-menu widget, hwn's new photo album and renamed news slugs): explain it before the deploy. No test form submissions on live sites (they mail the webmasters, user 2026-11-29): a page save in the admin checks the deploy, and the two live form checks below check the forms.
- **Live form checks, without mail to the client** (user, 2026-12-09; after every go-live and every core update, no extra OK per site). A real submit mails the client, who may answer a day later, so it cannot be confirmed; skipping all checks let a production-only bug through (corpotfotografie.nl: core up to 10.7.49 lacked `Lara\Front\Rules\ReCaptcha`, so every form submit with reCAPTCHA in production was a 500).
  1. **A rejected submit, from here:** GET the form page (session cookie and the CSRF token from the page), POST it to the form's route with the required fields and an invalid `g-recaptcha-response`, header `Accept: application/json`. Expected **422 with an error for `g-recaptcha-response`** (Google rejected the token); a 500 or a 200 is a failure. Nothing is stored and no mail is sent. It covers the route, CSRF, validation, the reCAPTCHA rule and the call to Google. Without a reCAPTCHA key the form would accept the post: check the page has the widget first, else leave this check out.
  2. **One mail through the production mailer, to the user's own address:** the user runs on the server `XDG_CONFIG_HOME=$PWD/storage/framework php artisan tinker --execute 'Mail::mailer("smtp")->raw("Test of the production mailer", fn ($m) => $m->to("{own address}")->subject(config("app.name")." mail test"));'` (`smtp` is the mailer `FormController` uses for the webmaster in production). It covers the credentials, port, encryption and from address.
  3. The form mails themselves (views, both recipients) are checked on staging with the dev mailer (Mailtrap).
- **Updating to 10.7.40** (all ten migrated sites, endlessmusic.nl and firmaq.nl, 2026-12-02; plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`; per site a text snapshot before, local vs production, after): the same steps as above, plus:
  - **`showroot` was inverted in 10.7.40** (before: `true` hid Home; now `false` hides it): flip every value a site theme passes to `menuWidget`, or its menus change. A theme that uses base's headers needs nothing.
  - **The consent port** (sites still on 10.7.35): `"@php artisan vendor:publish --tag=consent-assets --force"` in `post-autoload-dump`, `/public/vendor/` in `.gitignore`, and base's `<x-consent::head :src=…>` / `<x-consent::banner :script-src=… :style-src=…>` in the theme's `html_header`/`html_footer`; check after `composer install` that `vendor/consent/consent.js` answers 200. The GA4 preset of `consent.php` (off without an id): keep a site's own `policy_url`.
  - **`language_parent` from v8 blocks saves** ("The selected taal parent is invalid": v10's select only offers live items of the default language; v8 left dangling parents and parents on default-language rows). On a single-language site clear it on every table (`{site}-deploy/language-parent-null.sql`, guarded, with a check query); nsd's never-published languages were removed instead.
  - **Core 10.7.40 returns 404 for a configured but unpublished locale** (`RejectUnpublishedLocale`): the demo "[EN] homepage" on `/en/` disappears (intended); a site route for retired locale URLs needs `->withoutMiddleware(RejectUnpublishedLocale::class)` (nsd).
  - **Rebuilt CSS drops classes base no longer uses** (10.7.40: `btn-info`, `col-12`, `mt-24`, `p-16`): check the theme and the stored content (every text column of the content, block and form tables, in a class attribute) before deploying; a class still used stays in the build or the theme covers it (hwn's own `main .h6.p-16`).
  - **Old widget caches can hold links built on a bad request** (anpak's footer and firmaq's homepage linked via `/index.php/nl/…`): clearing the caches at the deploy fixes them; compare links after the deploy, not only before.
  - A local copy can be older than production (hwn: an album without photos yet; anpak: VCA unpublished since): explain each difference from the data (a TablePlus export) before calling it a regression.
  - endless (demo-based) takes the project's tests whole (418 passed); firmaq's own tests: its structure snapshot needs the same `publish_from` change as the project's. Their local clones held the project's `v10.*` tags (not on the remote): removed.
  - Core item (pre-existing): a published language without a home route (firmaq `/en`) makes the 404 page fail in `FrontMenuRepository::getRouteFromSlug()`: a plain 404 and an ERROR in the log per hit.
- **Updating a v10 site that was not migrated** (endlessmusic.nl 10.7.29 and firmaq.nl 10.7.13 → 10.7.35, 2026-11-29; plan `__migrate/_notes/2026-11-29-update-firmaq-endless-10-7-35.md`; deploy files in `__migrate/{site}-deploy/`): the same steps, plus:
  - **The database can predate core's migration set** (firmaq: its `migrations` table had 14 rows with 2025 development names, so `migrate:status` listed all 61 core migrations as pending and `migrate` would have recreated existing tables). Core also changes migrations **in place** (`create_lara_blocks_ctas_table`, `create_lara_blocks_sliders_table`), so a database that ran an old version never gets the new columns. Compare the production schema (a TablePlus dump, loaded locally) with a current install: tables, columns, types, indexes, foreign keys; the site's own tables against its migrations run into a throwaway database (builder fields add columns at runtime: expected). Repair with one guarded `.sql`: `ALTER`s for the missing columns, then the names of every migration whose table exists recorded as run, leaving out those whose table is missing, so `migrate` creates them as core defines them (firmaq: `lara_custom_blogs`, `seo_not_founds`, `seo_redirects`). Test it twice on a copy of the production dump, then `migrate` with the new code, then compare again. TablePlus's import shows no `SELECT` output: check with a query afterwards.
  - **New seed translations never reach an existing database** (core's translations seeder only runs at install): compare the site's `lara_sys_translations` with core's seed (seed it into a throwaway database) and add the missing rows with a guarded `.sql` (endless: `headers.contact_form`; firmaq: 40 rows). Core's seed lacks `lara-front.default.form.error_recaptcha_not_checked` entirely (sites installed from the seed show the raw key under the reCAPTCHA in production; the migrated sites have it from v8): add it per site until core's seed has it.
  - **Check that the committed `lang/vendor` matches the database before an export.** On firmaq the files held the live texts and the database older values (placeholders, a typo, mangled characters): an export (also the admin's export button) would have changed live texts. Fix: the database from the files (the file wins, except where the file has only a placeholder `_key` and the database a real text), then export from a production copy and commit that. Core's export writes tabs: keep the committed files' style (endless had spaces: Pint on `lang/vendor` after the export; firmaq had tabs: no Pint); the diff must show only intended lines.
  - **Tests run without the route cache** (`php artisan optimize:clear` first): with `lara:route:cache`'s cached routes in `bootstrap/cache` 13 of endless's tests failed. A site's copies of the project tests go stale (removed core methods, the unknown-URL 404, the structure baseline, `EntityGenerationTest` leaving a generated `Zzformfixtures` controller behind): take the project's current versions. `php artisan test` needs a `tests/Unit` folder (endless: run `tests/Feature`).
  - Check the server's `APP_URL` before adding `RedirectToCanonicalHost`: firmaq's production `.env` named `www.firmaq.nl`, not the host its canonical tag showed (the tag echoes the request host). git flow can be half set up on older clones (an empty tag prefix): set the prefixes as on the other sites before a release.
  - The old sitemap generator (before 10.7.24) left out every detail page: after the update the sitemap can grow a lot (firmaq 9 → 71); check what it now lists (firmaq's cases have no text and no link from their list: left out by a site rule, 59 URLs).
  - The filarank admin screens (Redirects `/admin/seo/redirects`, SEO Health with the 404s `/admin/seo/health`) exist on no site: core's `AdminPanelProvider` does not register `FilaRankPlugin`; the front uses the tables anyway (core item).
- **The device's dark mode must change nothing: fix every client theme's `app.css`** (found on anpak.eu, fixed on all 18 v10 sites and in laracms10's base and demo on 2026-12-09; fleet `.ai/UPDATE.md`, round "Dark mode off"). A theme copied from `demo` or `base` loads `@plugin "daisyui" { exclude: …; }` without `themes:`, so daisyUI's default `light --default, dark --prefersdark` applies: on a phone in dark mode the page gets daisyUI's own dark colours (pink `btn-secondary`, near-white text on white sections, dark backgrounds), because no site sets `data-theme` on `<html>`. The site's custom `dark` theme block does not replace it. **Removing daisyUI's dark theme alone is not enough**: its `color-scheme: dark` had kept Android's browser auto dark (Chrome "dark theme for sites", Samsung Internet) away, and without it those browsers darken the page. The fix, in `laracms/themes/{client}/_assets/css/app.css` (as `git -C __lara10_cloudways/_local/anpak10 show 95fce18 44abd29`): `themes: light --default;` in the `@plugin "daisyui"` block, and after the last `daisyui/theme` block

  ```css
  /* The site has no dark mode: the device's dark mode must change nothing.
     "only light" also stops the browser's own auto dark (Chrome, Samsung Internet on Android),
     and the Tailwind dark: variant is bound to a class the site never sets. */
  :root {
  	color-scheme: only light;
  }

  @custom-variant dark (&:where(.lara-dark-mode, .lara-dark-mode *));
  ```

  Keep the custom `dark` theme (`data-theme="dark"` sections such as hero and footer). Check the built theme CSS: no `prefers-color-scheme`, one `color-scheme:light only`, `[data-theme=dark]` still there; and the home page with headless Chrome in light, `--force-dark-mode` and `--force-dark-mode --enable-features=WebContentsForceDark`: all three alike. Once laracms10's base and demo are released with the fix, a theme copied from them already has it: check anyway.

## Sites

### anpak.eu (first site, 2026-11)

v8.2.46 (`anpak8246`, Bootstrap theme `anpak2024`) → Lara CMS 10.7.20 (`anpak1077`; local clone since 2026-11-29 `__lara10_cloudways/_local/anpak10`, `https://anpak10.test`; theme `anpak`). Site repository: `appdezign/anpak-eu`, branch `v10`; staging https://dev.anpak.eu. Plan with every decision and detail: `anpak8246/.ai/plans/2026-11-14-migrate-v8-to-v10.md`; go-live list: `sites/anpak-go-live.md`; inventory: `sites/anpak-inventory.md`.

**Update 2026-11-24:** 2.0.5 on Lara CMS 10.7.25 (from 10.7.22): the form spinner (its own contact-form copy too), the language-aware widget cache, `RedirectToCanonicalHost` (Cloudways' www redirect off), the 10.7.24 sitemap generator (65 URLs), the form mail pages fixed. Anpak was upgraded in place: its v10 database is the former v8 production database `zhgkvpwmcx`. Details: `sites/anpak-go-live.md` (Updates).

**Update 2026-11-29:** 2.0.6 on Lara CMS 10.7.35 (from 10.7.25): `config/livewire.php`, the sitemap without trashed page items; 73 URLs identical before and after the deploy. Details: `sites/anpak-go-live.md` (Updates).

**Update 2026-12-02:** 2.0.7 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (main and mobile nav), the blog date with `translatedFormat` (Dutch month, as v8), `language_parent` cleared (60 rows); 73 URLs identical before and after apart from `/en/` (the demo page is now a 404) and the blog dates. The homepage shows 5 certificate logos: VCA unpublished on 2026-11-27 at the owner's request. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/anpak-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Elapsed time between the commits of each step, including waiting for decisions and core releases; the tooling was written during this first site, so the next sites should be much faster.

| Steps | What | Time |
|---|---|---|
| 1–3 | v10 target, v8 snapshot, inventory | ½ day (two broken core releases: 10.7.13 fresh install, 10.7.14 test config) |
| 4–5 | essential base, content types (`prepare-target`, `import-entities`) | ½ day (form regression in 10.7.17, fixed in 10.7.18) |
| 6–9 | custom code, users, content, objects | 45 min |
| 10–13 | menus, settings, media, URLs | 1 h |
| 14 | client theme: from the earlier v10 attempt, gaps, tag lists, page-by-page comparison | 1½ h (core fix 10.7.19, language URLs 10.7.20) |
| 15–17 | verify, site overrides, sync | 30 min |
| 18 | staging on dev.anpak.eu | 1½ h with the user deploying (session, `APP_NAME`, mail views) |

For a next site with the tooling in place, plan roughly: 1–3 h for the import (steps 1–13, mostly reading the reports and deciding), and most of the time for the theme (step 14), depending on how far the v8 theme differs from the base.

**Results.**

- Content: 19 content types (4 core, 12 entities, 3 forms), 277 rows with their v8 ids; 9 users (`admin` → superadmin only, `helpdesk` replaced the essential superadmin, role `editor` skipped: no users); 2 taxonomies, 82 tags, 37 taggables, 4 pageables, 27 SEO rows; 3 menus, 29 items, 13 module page slugs renamed; settings, 18 blacklisted IPs, 214 + 48 translations; 92 images, 17 files, 1 video; 18 media URLs rewritten in the HTML (editor uploads in `images/shares`, one doc PDF).
- Compared with the live site: 58 pages (every menu item, every Dutch detail page, `/en`, an unknown URL) on titles, headings, text and images, desktop and mobile. Content pages, news, links and vacancies: 99–100 % text match.
- `lara:v8:verify`: ok 36, no warnings. Tests: 120.

**Mappings and options added for anpak** (now part of `V8Map` / the tooling):

- CTA overlay `primary` → `brand`; slider overlay `primary` → `brand1`; `ctas.hook` option `homeparallax1` (only values used by live records are added).
- Page `lead` → `body2` (1 page; the template must show extra body fields).
- Widget `relentkey` → resource slug; widget template `service`.
- Module page slugs `{entity key}-…-module-{lang}` → `{resource slug}-…`.
- SEO titles: a trailing site name is stripped (v10 adds it).
- Media: v8 file names kept; files only in `_archive` found.
- Status: v8 clients have no `publish` column; v10 stores 0 and ignores it (verify counts every row as published for entities without a status).

**Decisions** (see the plan for the reasoning):

- Not ported: the Applications form (2-step job application, switched off on live); its data comes over as a standard form. Dropped: Classicforms' custom controller, Invallerforms (no entity), the form titles (copies of the sender name).
- English unpublished (live `/en` is a 500 and nothing links to it).
- Layout always matches live, also where the earlier v10 theme differed.
- Site overrides (`v8-overrides.php`, 5): the four home services in a 2×2 grid in live order (widgets #591, #2, #3 → `home2`–`home4`), English unpublished, the old documents link in news #517.
- Base/core fixes found here are listed in the plan; the core ones are in 10.7.14–10.7.20, the base theme items (tag-list partial, `brand` overlays, services `index_sort`, contact demo text, mail view folders) follow after the migration.

**Theme work** (`laracms/themes/anpak`, beyond the earlier v10 attempt):

- Home: parallax CTA (`_widgets/cta/paralax`), slider sizes and heights as v8 (`hero-hN` = `Nvh`; caption 24/36/48/60 px), 3 news items with links, services in live order.
- Lists sorted by tag (services, downloads): v8's tag-list partial (no root, no empty tags, uses core's `childobjectcount`), services `index_sort` and the alternating service layout.
- Detail pages: documents (description and download as v8), team (full name), contact (v8 layout, no demo text).
- Mail views in `email/contactforms` and `email/classicforms`; `brand` overlay classes; menu right-aligned; title separator ` | `; Lato.

**Gotchas met on anpak** (the general ones are in Gotchas above):

- The earlier v10 theme was built on 10.7.13; its demo/base were identical to 10.7.18, so it could be taken over as it was.
- `/flyer/` (a static folder in `public/`) is redirected to `/nl/flyer` by Herd's nginx but served by Apache on Cloudways.
- The live site has no sitemap and answers unknown URLs with the home page (status 200); v10 does the same for unknown URLs.

### seerdencommunicatie.nl (second site, 2026-11)

v8.2.46 (`seerden8246`, Bootstrap 5 "Silicon" theme `seerden`) → Lara CMS 10.7.23 (`seerden10723`; local clone since 2026-11-29 `__lara10_cloudways/_local/seerden10`, `https://seerden10.test`; theme `seerden`). Site repository: `appdezign/seerdencommunicatie-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since 2026-11-20 on the former staging app (dev.seerdencommunicatie.nl, now removed). Plan with every decision and detail: `seerden8246/.ai/plans/2026-11-18-migrate-v8-to-v10.md`; go-live list: `sites/seerden-go-live.md`; inventory: `sites/seerden-inventory.md`.

**Update 2026-11-24:** 1.0.2 on Lara CMS 10.7.25: the form spinner, the language-aware widget cache, `RedirectToCanonicalHost` (Cloudways' www redirect off), the form mail pages fixed; its sitemap generator already was the 10.7.24 version. Details: `sites/seerden-go-live.md` (Updates).

**Update 2026-11-29:** 1.0.3 on Lara CMS 10.7.35 (from 10.7.25): `config/livewire.php`, the sitemap without trashed page items (on top of its own rules); 20 URLs identical before and after. Details: `sites/seerden-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.4 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (main nav), `language_parent` cleared (28 rows); 20 URLs identical apart from `/en/`. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/seerden-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Elapsed time between the commits of each step, including decisions and breaks.

| Steps | What | Time |
|---|---|---|
| 1–3 | v10 target, v8 snapshot, inventory (target and snapshot partly prepared by the user) | ½ h |
| 3–5 | skip list and related objects (new tooling), essential base, content types (+ the empty-disk fix) | ¾ h |
| 6–13 | custom code, users, content, objects, menus, settings, media, URLs (+ core custom fields, URL entities, derived page columns) | 1 h |
| 14 | client theme from `demo`: port, related order, page-by-page and visual comparison with live | 6½ h |
| 15–17 | verify, overrides, site repo, go-live list | ½ h |
| 18 | staging (dev.seerdencommunicatie.nl), guided, three rounds of fixes | 1½ h |
| 18 | the switch (freeze, final sync, domains moved, checks), guided | 1½ h |

With the tooling in place the import took about 2 hours, including four tooling fixes; the theme took most of the time, as expected (a full port from Bootstrap, no earlier v10 theme).

**Results.**

- Content: 13 site content types (11 entities, 2 forms) + the 4 core ones, rows with their v8 ids; 4 leftover types skipped (city, product, sponsor, story: 2 test records, 27 tags, 2 media rows, 1 SEO and 1 related row dropped); 7 users; 79 tags (37 roots dropped), 25 taggables, 6 pageables, 7 SEO rows, 2 layout rows, 6 related rows with 27 links; 3 menus, 19 items; 23 settings, 241 translations; 67 Curator items, 68 files, 11 video lists.
- `lara:v8:verify`: ok 36, no warnings, before and after the final sync. Tests: 139.
- Compared with live: every menu URL, both contact pages, the 7 projects and 4 testimonials, `/en`, an unknown URL: text 100 % apart from the deliberate differences (go-live list); visual pass at 1440 px and 390 px. After the switch: 16 URLs identical to the local site, 47 asset URLs 200, both forms with reCAPTCHA and mail.

**Tooling added for seerden** (now part of the branch; each with fixture tests):

- Skip list `LARA_V8_SKIP_ENTITIES` for demo leftover content types (step 3).
- Related objects converted (v8 one row per link → v10 JSON lists per record; menu item targets → module pages), in v8 front order; `verify --only=related`.
- The site's own custom fields on core content types are added to the v10 core entity when live records use them (`CoreCustomFields`; seerden `page.subtitle`, the home `<h1>`).
- An empty v8 media disk is v8's default disk (`public`); a null disk broke the admin create form of docs.
- HTML entities in media URLs are decoded (`Co&ouml;rdinator`), as a browser does.
- `import-content --fresh` writes the derived page columns (`ishome`, `position`, `menuroute`): v8 page 19 had the id of the essential seed's home page and became a second home.
- `SyncsRows` compares JSON with sorted keys (MySQL reorders them).

**Decisions** (see the plan for the reasoning):

- Skip the 4 leftover types; `page.subtitle` as a core custom field; related objects in v8 front order.
- English unpublished (site override, as anpak); contact form labels as live (4 site overrides + the button text as a translation); the "* = verplicht" markers and the " — Seerden Communicatie" title suffix stay.
- The staging app becomes production: domains moved from the v8 app in the Cloudways dashboard (same server, no DNS change); the v8 app stays as the fallback without domains, crons off, `MAIL_MAILER=log`.
- Sitemap: unlinked module pages left out (site code; 11 URLs). The Cloudways www redirect is kept although it drops the path.
- Production mail through AuthSMTP as v8 (port 25), `MAIL_FROM_ADDRESS=ellen@seerdencommunicatie.nl`; reCAPTCHA v2 keys from the v8 app.

**Theme work** (`laracms/themes/seerden`, from v10 `demo`): daisyUI colours from Silicon (primary #5A005A, accent #fb9003), Manrope, Bootstrap container and heading sizes; sticky header with the large/small logo and social icons; hero `hero_fixed` and the home slider (images only); home with the page `subtitle` as `<h1>` and the client logos; page view with subtitle and related pages; campagne/event project tiles (widgets); project and testimonial views; contact page in v8 layout; footer (contact, follow, text widget); the 404 without the demo news widget; the Instagram page (Curator.io feed).

**Gotchas met on seerden** (the general ones are in Gotchas and Deploy lessons):

- `information_schema.tables.table_rows` said 0 for story and city (1 row each): count with `COUNT(*)`.
- Every dashboard pull restored the committed `public/storage` symlink and the repo `robots.txt`: untrack `public/storage`; block robots again after each pull until the switch.
- The application user cannot write to `~`: deploy files via SFTP to `storage/app/`; tinker fails silently (sitemap via `schedule:test`).
- macOS `tar` broke one editor image (NFD name) on staging: Python `tarfile`.
- `.gitignore` from anpak ignored `public/assets/filament/img` (admin login background and logo): tracked now.
- A cache command ran in the v8 app's shell at the switch: check the app before each command.
- Project-level bugs in `GoogleSitemapGenerator` (every site has them; for the project template): `MenuItem::type` is an enum, so the `== 'page'` comparisons are always false (entity detail pages never listed, lastmod from the menu item), `publish` is ignored, `utf8_encode()` is deprecated.

### doormode.nl (third site, 2026-11)

v8.2.46 (`doormode8246`, Bootstrap 5 theme `doormode`) → Lara CMS 10.7.23 (`doormode10723`; local clone since 2026-11-29 `__lara10_cloudways/_local/doormode10`, `https://doormode10.test`; theme `doormode`). Site repository: `appdezign/doormode-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the evening of 2026-11-23 on the former staging app (v10.doormode.nl, now removed); behind **Cloudflare** (proxy, SSL mode Full). Plan with every decision and detail: `doormode8246/.ai/plans/2026-11-23-migrate-v8-to-v10.md`; go-live list: `sites/doormode-go-live.md`; inventory: `sites/doormode-inventory.md`.

**Update 2026-11-24:** 1.0.1 on Lara CMS 10.7.25: the form spinner, `RedirectToCanonicalHost` (behind the Cloudflare rule), the 10.7.24 sitemap generator with the site rule (19 URLs, with the blog posts), the form mail pages fixed. Details: `sites/doormode-go-live.md` (Updates).

**Update 2026-11-29:** 1.0.2 on Lara CMS 10.7.35 (from 10.7.25): `config/livewire.php`, the sitemap without trashed page items (on top of `LINKED_ROUTES`); 25 URLs identical before and after. Details: `sites/doormode-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.3 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (sticky header), `language_parent` cleared (3 rows); 25 URLs identical apart from `/en/`. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/doormode-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** The whole migration in one day (2026-11-23): setup, inventory and import in the morning, the theme around midday, staging done at 14:00 (including one admin fix), the switch in the evening in about an hour (freeze 16:45, checks done 17:35). Smaller than seerden: 45 v8 views, no earlier v10 theme.

**Results.**

- Content: 9 site content types (blog 3, team 0, event 7, location 2, gallery 1, video 1, doc 1, contactform 49, classicform 0) + the core ones (pages 33); 7 leftover demo types skipped (city, portfolio, product, service, sponsor, story, testimonial: 0 rows, 14 tags dropped); 6 users; 49 tags (28 roots dropped); 3 menus, 25 items; 24 settings, 205 translations; 34 Curator items and files, 1 video list.
- `lara:v8:verify`: ok 27, no warnings, before and after the final sync. Tests: 147.
- Compared with live: 25 URLs (every menu URL, published and unpublished, the 3 blog posts, `/en/`, an unknown URL): 22 identical, the rest explained (go-live list); visual pass at 1440 px and 390 px. After the switch: 24 pages identical to local, 78 assets and 38 font files 200, the form with reCAPTCHA and both mails.

**Tooling added for doormode** (each with fixture tests):

- Empty v8 layout values (`NULL`, `''`) are left to the theme default without a warning (step 9).
- v8 column shortcodes `[kolom_XvanN]…[/kolom_XvanN]` become Filament Rich Editor grids (`grid-layout`, breakpoint `md`), so the columns stay editable (step 8; the client theme needs `.grid-layout` CSS, step 14).
- The stock v8 `Event::scopeFront()` (`startdate >= today`) is added to the generated model (`V8Map::FRONT_SCOPES`, step 5): without it v10 listed past events that v8 hid.
- v8 page templates v10 lacks become page views (step 5): without them the admin page form gave a 500 (`template_extra_fields` on null) for every page with such a template. Sites deployed earlier get the rows as a guarded `.sql` file (seerden: its Instagram page).

**Decisions** (see the plan for the reasoning):

- Skip the 7 empty demo types; English unpublished (site override, as anpak and seerden).
- The wallpaper/landing templates are page views with their own theme views; the contact page columns are an editor grid.
- Sitemap: unlinked pages left out except Contact (site code, 16 URLs).
- Production mail through AuthSMTP as v8, `MAIL_FROM_ADDRESS=info@doormode.nl`; form mail to `company_email`; the v8 Maps and reCAPTCHA keys on the server.
- non-www → www as a Cloudflare Redirect Rule (Deploy lessons).

**Gotchas met on doormode** (the general ones are in Gotchas and Deploy lessons):

- The user put the production media in `.lara/media` (not `.lara/production_switch/media`): `LARA_V8_MEDIA_PATH` follows the user's folder.
- A wrong file (seerden's dump) was imported into the staging database once: name the target database and the file at every TablePlus step, and check a page from here right after.
- `.env` on staging had `APP_ENV=testing`; the route cache held the old menu after the database import: rebuild the caches after every import.
- The v8 www redirect was a Cloudways setting of the v8 app and stayed behind; Cloudways' own redirect dropped the path, and the first Cloudflare rule pointed the wrong way (Deploy lessons).
- No git on the server: restore `robots.txt` with a dashboard Pull.
- Base views format dates with `format('j F Y')` (English months on Dutch sites; `translatedFormat()`), and an unpublished language stays routable: items for laracms10, fixed in 10.7.40.

### macgyverbouw.nl (fourth site, 2026-11)

v8.2.46 (`macgyv8246`, Bootstrap 5 "Silicon" theme `macgyver`) → Lara CMS 10.7.24 (`macgyv10723`; local clone since 2026-11-29 `__lara10_cloudways/_local/macgyv10`, `https://macgyv10.test`; theme `macgyver`). Site repository: `appdezign/macgyverbouw-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the morning of 2026-11-24 on the former staging app (v10.macgyverbouw.nl, now removed); **no Cloudflare** (DNS at webhost.company), the www redirect is in the app. Plan with every decision and detail: `macgyv8246/.ai/plans/2026-11-23-migrate-v8-to-v10-macgyverbouw.md`; go-live list: `sites/macgyv-go-live.md`; inventory: `sites/macgyv-inventory.md`.

**Update 2026-11-24:** 1.0.1 on Lara CMS 10.7.25: the form spinner (the quote and call-me form views and the call-me modal), `RedirectToCanonicalHost` from the project. Details: `sites/macgyv-go-live.md` (Updates).

**Update 2026-11-29:** 1.0.2 on Lara CMS 10.7.35 (from 10.7.25): `config/livewire.php`, the sitemap without trashed page items (on top of its own rules); 22 URLs identical before and after. Details: `sites/macgyv-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.3 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (main nav), `language_parent` cleared (6 rows); 22 URLs identical apart from `/en/`. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/macgyv-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Setup, inventory, import and the theme on the evening of 2026-11-23 (start ~20:00; site code and assets committed 21:18), staging steps 1–3 that evening, the rest of staging, the 10.7.24 update and the switch on the morning of 2026-11-24 (freeze ~10:20, live and checked ~11:00, the www redirect at 11:00). The theme was a full port from `demo` (no earlier v10 theme).

**Results.**

- Content: 6 site content types (blog 2, gallery 2, contactform 38, classicform 18, quoteform 2, callmeform 12) + the core ones (pages 35); 12 empty demo types skipped (city, doc, event, location, portfolio, product, service, sponsor, story, team, testimonial, video: 0 rows, 28 tags dropped); 6 users; 3 menus, 17 items; 24 settings; 45 Curator items and files.
- `lara:v8:verify`: ok 28, no warnings, before and after the final sync. Tests: LaraV8 149.
- Compared with live: 22 URLs (every Dutch menu URL, published and unpublished, both news posts, both galleries, `/en/`, an unknown URL): 18 identical, the 4 form pages differ only in the required-field markers (and, on production, the reCAPTCHA hint); visual pass at 1440 px and 390 px. After the switch: 18 pages identical to local, 34 link/asset URLs and 23 font files 200, the forms with reCAPTCHA and both mails.

**Tooling added for macgyverbouw** (each with tests):

- Form mail pages get the v10 slug (`{entity key}-email-{lang}` → `{resource slug}-email-{lang}`, step 8): v10 otherwise creates an empty "{Resourceslug} Email Title" page that heads every form mail. **Seerden, doormode and anpak** need `{site}-deploy/email-pages-v10-slug.sql` (TablePlus; listed under "After go-live" in their go-live lists).
- Grid index views require an image as in v8 (`image_required`, step 5): a gallery without images, hidden on live, was listed.
- The geolocation dry-run test is not risky when no built type has a geolocation field.

**Decisions** (see the plan for the reasoning):

- Skip the 12 empty demo types; English unpublished (site override, as the other sites); contact form labels as live (4 overrides, as seerden); the old `contact.html` link in news 269 → `/nl/contact` (override).
- The call-me form (callmeforms) stays a modal in the sidebar ("Bel mij terug", ajax), as v8; the quote form a sidebar button.
- Sitemap (site code on the 10.7.24 generator): no folders, no unpublished pages nothing links to, no detail pages a list hides (17 URLs; live had none). Cookie banner `policy_url` `/nl/privacy` (as v8's banner).
- Production mail through AuthSMTP as v8, `MAIL_FROM_ADDRESS=johan@macgyverbouw.nl`.
- The www redirect is global middleware (`RedirectToCanonicalHost`, Deploy lessons): it keeps path and query, which Cloudways' redirect cannot.

**Gotchas met on macgyverbouw** (the general ones are in Gotchas and Deploy lessons):

- The user's `.lara/media` at first held an old 2015 copy (pre-v8 layout): the inventory found 0 of the 45 image rows. Check "Missing" in the inventory before importing.
- Forms without their own views (quoteforms, callmeforms) fell back to base `__templates/form`, which still has v8 Bootstrap markup and v8 field properties (no fields rendered): copy base `contactforms/show/form/form.blade.php`. Mail views per form (`email/{resource slug}`) too.
- Before 10.7.24 the cached widgets ignored the language: one `/en/` request emptied the Dutch home slider for a day. Fixed in core 10.7.24; anpak and seerden need the update ("After go-live" in their lists).
- Cached menu widgets keep absolute URLs of the requesting host: clear the caches after the domain move (Deploy lessons).
- `company_telephone_real` (a v8 setting) is not in the standard seed: the theme reads it with `?? ''`.
- Base items for laracms10: the form submit spinner uses Font Awesome (`fas fa-spinner`), which v10 does not load (the user fixes it in base); `__templates/form` (above); date formatting `format('j F Y')` (English months, as doormode); an unpublished language stays routable. All fixed (the spinner in base, the rest in 10.7.40).

### inventiverepair.nl (fifth site, 2026-11)

v8.2.46 (`invent8246`, theme `inventive`: the fixed 960 px pre-Lara design on Bootstrap 5 / Silicon) → Lara CMS 10.7.34 (`invent10725`; local clone since 2026-11-29 `__lara10_cloudways/_local/invent10`, `https://invent10.test`; theme `inventive`). Site repository: `appdezign/inventiverepair-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since 2026-11-29 on the former staging app (v10.inventiverepair.nl, now removed); **no Cloudflare** (DNS at webhost.company), the www redirect is in the app. Plan with every decision and detail: `invent8246/.ai/plans/2026-11-24-migrate-v8-to-v10-inventiverepair.md`; go-live list: `sites/invent-go-live.md`; inventory: `sites/invent-inventory.md`; text passes: `invent8246/.ai/plans/inventive-compare/`.

**Update 2026-11-29:** 1.0.1 on Lara CMS 10.7.35 (from 10.7.34): the pins and the site's own version; 62 URLs identical before and after. Details: `sites/invent-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.2 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped, `language_parent` cleared. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/invent-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Setup, inventory, import and the theme on 2026-11-24 (start ~17:05; site code and assets committed 17:56), staging the same evening; the switch, planned for 2026-11-25, waited until 2026-11-29. In between the tooling went to 10.7.29 (nannewijd, gain) and the project to 10.7.33: merged on 2026-11-28, imports again (div lines), staging redeployed; then 10.7.34 (a core fix found on staging, below) and a second redeploy. Switch on 2026-11-29 (final dump 11:10, live and checked before midday).

**Results.**

- Content: 7 site content types built from v8 (blog 12, event 6, portfolio 6, doc 2, link 12, contactform 160, classicform 11) + gallery (standard type, no records) + the core ones (pages 77, sliders 9, widgets 28, CTAs 4); 8 empty demo types skipped; 6 users; 3 menus, 50 items; 14 Curator items, 2 files, 29 editor images in the text.
- `lara:v8:verify`: ok 31, no warnings, before and after the final sync. Tests: LaraV8 185.
- Compared with live: 62 URLs (every Dutch menu URL, published and unpublished, all 9 news items, 2 events, the document, `/nl`, `/en/`, an unknown URL): 60 identical, the contact form (reCAPTCHA hint) and the news list (live's pagination in a `<nav>`) explained; visual pass at 1564 px: same positions, page height 1353 px on both, before the div conversion; afterwards 12 pages and 2 news items taller (paragraph margins, accepted). Staging and production: the same 62 URLs identical to local (production adds the reCAPTCHA hint); sitemap 70 URLs, as live's.

**Tooling added for inventiverepair** (each with tests):

- An older v8 pages table (no `template`, no `lead`, an unused `pageid` outline number): the imports read those columns only when they exist; `pageid` is not imported, also not as a core custom field (step 8, v8 facts).
- Every page gets a template: v10's page form requires one (empty or missing v8 template → `standard`, step 8; the earlier sites had pages that could not be saved).
- The users that overwrite an existing v10 id are written first: v8 admin 2 had the essential superadmin's address, which v8 user 3 replaces (step 7).
- Div lines: a line that already ends in `<br>` is joined without another one (`DivBlocks`).

**Decisions** (see the plan for the reasoning):

- Theme as plain CSS from the v8 SCSS (fixed 960 px, background images, Verdana 11 px; no Google font), not a Tailwind redesign; v8's purple primary; related modules listed before related pages, as v8.
- Overrides: "Versturen" on the submit button (v8 hard-coded it), three pre-Lara `.html` links, the company film's YouTube embed over https (blank on live: blocked as `http://`), English unpublished.
- Footer "Sitemap" → `/sitemap.xml`; cookie banner `policy_url` `/nl/privacybeleid` (v8 linked the missing `/nl/privacy`); sitemap as v10 generates it (the same 70 Dutch URLs as live).
- Mail through AuthSMTP as v8, `MAIL_FROM_ADDRESS=info@inventiverepair.nl` / "Inventive Repair".
- Updated to 10.7.33 and 10.7.34 before the switch rather than after (one round of checks); div lines converted (12 pages, 2 news items), with the paragraph spacing accepted over pages an editor cannot save.

**Gotchas met on inventiverepair** (the general ones are in Gotchas and Deploy lessons):

- A typo in the server's `APP_URL` (`v10.inventive.nl`) showed only in console output (sitemap, fonts CSS); web pages use the request host. At the switch the first `.env` check still showed the staging values. Check `APP_URL` and `APP_ENV` from here before fonts and sitemap.
- The base `events/show` reads `location` as a geo relation: a 500 for a site whose event `location` is text (own theme view).
- The 2026-11-27 runbook took the site for live while v8 still served www: check live (session cookie, asset paths) before relying on a site's status.
- Core item, fixed in 10.7.34 (core `57d4f5c`): the related modules repeater offered only menu items of type `entity`, so saving a page related to the contact form (type `form`) dropped the link.
- Test 404 requests during the passes end up in `seo_not_founds`: remove them before each dump.

### watersportverenigingnannewijd.nl (sixth site, 2026-11)

v8.2.46 (`hwn8246`, Bootstrap 5 theme `hwn2024`) → Lara CMS 10.7.29 (`hwn10729`; local clone since 2026-11-29 `__lara10_cloudways/_local/hwn10`, `https://hwn10.test`; theme `hwn`). Site repository: `appdezign/watersportverenigingnannewijd-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the afternoon of 2026-11-27 on the former staging app (v10.watersportverenigingnannewijd.nl, now removed); **no Cloudflare** (DNS at webhost.company), the www redirect is in the app. The club's mail domain `dehwn.nl` (Microsoft 365, on Cloudflare) is separate. Plan with every decision and detail: `hwn8246/.ai/plans/2026-11-26-migrate-v8-to-v10-hwn.md`; go-live list: `sites/hwn-go-live.md`; inventory: `sites/hwn-inventory.md`.

**Update 2026-11-29:** 1.0.1 on Lara CMS 10.7.35 (from 10.7.29): `config/livewire.php`, the sitemap without trashed page items, the site's own version; the leftover project tags removed from the clone; 64 URLs identical before and after. Details: `sites/hwn-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.2 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (main and mobile nav), `language_parent` cleared (13 rows); 64 URLs identical apart from `/en/`. The members-only vacancy page is in the sitemap (302 to login; as before). Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/hwn-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Setup, inventory, import and the theme on 2026-11-26 (production dump 19:23, site code and assets committed 21:39), staging on the morning of 2026-11-27 (with the div fix, below), the switch at midday (freeze ~12:30, live and checked ~13:00). The theme was a full port from `demo` (no earlier v10 theme).

**Results.**

- Content: 7 site content types (blog 289, event 29, gallery 86, video 2, doc 45, link 13, contactform 153) + the core ones (pages 83, sliders 17, widgets 5, CTAs 5); skipped: the 8 `app` types (bridge, charter, faq, impression, location, place, service, trip: 19 records of a separate HWN app) and classicform (11 entries, last 2019); 10 users (role `appmaster` kept, without abilities); 3 menus, 57 items; languages nl + de (German unpublished); 1859 Curator items, 1.1 GB of media.
- `lara:v8:verify`: ok 33, warning 2 (two links that are dead on live too), before and after the final sync. Tests: LaraV8 173.
- Compared with live: 64 URLs (every Dutch menu URL, published and unpublished, 8 news items, 4 documents, 3 albums, `/nl`, `/de/`, `/en/`, an unknown URL): 59 identical, the rest explained (go-live list); element positions at 1440 px within a few px. Staging and production: the same 64 URLs identical to local (production adds the reCAPTCHA hint); sitemap 513 URLs.

**Tooling added for hwn** (each with tests):

- The standard content types blog, doc and gallery are never skipped (`V8Map::STANDARD_ENTITIES`, step 3); a site whose v8 lacks one keeps the v10 demo version without records (`DemoStandardTypes`, step 4).
- Menu items that link a skipped content type are left out with the items below them (step 3): an unpublished item without its entity broke every front page (core, below).
- Plain v8 `<div>` lines become paragraphs (`DivBlocks`, step 8): the v10 rich editor unwraps them on the first save, so the lines ran together (found on staging when a page was saved). Consecutive lines become one `<p>` with `<br />` so the look stays as v8. inventiverepair (12 pages, 2 blogs) got it at its re-import before the switch (it was not live yet).

**Decisions** (see the plan for the reasoning):

- Skip the 8 `app` types (v8 `menu_parent = 'app'`, never in the v8 admin menu) and classicform; build event, video and link (only behind unpublished menu items).
- German dropped as on live (live had replaced it by the Dutch page `/nl/deutsch`): site override `de` → unpublished; the rows are imported, `config/laravellocalization.php` unchanged.
- Blog 6144's dead link → the 2023 annual meeting document (override); the two other dead links (trashed page and doc) left.
- The home CTA stays the unpublished "Welkom bij De HWN" (as live: the widget takes the first CTA of its hook).
- Theme without the year suffix (`hwn`); images in text inline as v8 (preflight made them blocks: an empty line after an image with `<br>`).
- Sitemap as v10 generates it (no expired news, no `/en/`); cookie banner `policy_url` `/nl/privacy`; production mail through AuthSMTP as v8, `MAIL_FROM_ADDRESS=info@dehwn.nl` / "De HWN"; `ANALYTICS_PROPERTY_ID` in the server `.env` (without it the dashboard shows only the versions widget).

**Gotchas met on hwn** (the general ones are in Gotchas and Deploy lessons):

- v8 `menu_parent = 'app'`: a menu group the v10 tooling did not know (no nav_group): the dry run failed until the types were skipped.
- Saving a v8 page in the v10 admin can change it (divs unwrapped): save one page with old HTML on staging and compare it with the text pass.
- 12 old news items (11 slugs with dots, and `2015`) cannot be opened, on live either: the `{slug}.html` route does not allow a dot in the slug (Symfony `[^/\.]++`); live shows the not-found text with 200, v10 a 404. Both sitemaps list them.
- **No git on the Cloudways server**: check a deploy from here by its asset hashes or page markup; after a dashboard Pull restore `robots.txt` with `printf` while staging is blocked.
- The user imported the database and media ahead of the guided steps: check what is already on the server before each step.
- Core items for laracms10: `FrontMenuRepository::getMenuEntityRoutes()` reads `$item->entity->resource_slug` for every main menu item, also unpublished ones (a missing entity breaks every page: use `?->` and skip); base `object_gallery` checks `!empty($data->object->gallery())`, always true for a collection (empty gallery block on every page: `hasGallery()`); `MenuWidget` `showroot` works the other way round from v8. All fixed in 10.7.40.

### vereniginggain.nl (seventh site, 2026-11)

v8.2.46 (`gain8246`, theme `gain`) → Lara CMS 10.7.33 (`gain10729`; local clone since 2026-11-29 `__lara10_cloudways/_local/gain10`, `https://gain10.test`; theme `gain`). Site repository: `appdezign/vereniginggain-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the evening of 2026-11-28 on the former staging app (v10.vereniginggain.nl, now removed); **no Cloudflare** (DNS at webhost.company), the www redirect is in the app. Plan with every decision and detail: `gain8246/.ai/plans/2026-11-27-migrate-v8-to-v10-gain.md`; go-live list: `sites/gain-go-live.md`; inventory: `sites/gain-inventory.md`.

**Update 2026-11-29:** 1.0.1 on Lara CMS 10.7.35 (from 10.7.33): `config/livewire.php`, the site's own version; 92 URLs identical before and after. Details: `sites/gain-go-live.md` (Updates).

**Update 2026-12-02:** 1.0.2 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (fixed header, sidebar menus), the search excerpt as base, `language_parent` cleared (25 rows); 92 URLs identical apart from the search excerpts and `/en` (the site's 404 page). Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/gain-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Setup, inventory, import, the custom v8 code and the theme on 2026-11-27 (production dump 14:37), staging that evening; on 2026-11-28 the staging checks, the slug fix, three core releases (10.7.31–10.7.33, see below) and the switch in the evening. The theme was a full port from `demo` (no earlier v10 theme), starting from the v8 theme's own SCSS.

**Results.**

- Content: 15 site content types (blog 177, docpro 75, event 67, location 43, organizer 28, experience 23, faq 23, portfolio 17, doc 13, testimonial 12, step 11, activity 6, interview 5, video 3, gallery 1) + the core ones (pages 115, sliders 21, widgets 10, CTAs 2); skipped: classicform, contactform, member (the v8 members area), product, sponsor, team; 13 users (role `leden` kept, without abilities); 2 menus, 69 items; languages nl + en (English unpublished); 254 Curator items, 650 MB of media.
- `lara:v8:verify`: ok 34, warning 18 (17 links that are dead on live too, and one published page fewer than v8: the override). Tests: LaraV8 + Site 194.
- Compared with live: 92 URLs (every menu URL, published and unpublished, news, experiences, interviews, the album, videos, a search, page 2 of two lists, an unknown URL, `/en`); every difference explained (plan, task 13). Staging and production: the same 92 URLs identical to local; production: 0 staging/local hosts, every media and asset URL 200; sitemap 437 URLs.
- Final sync: not needed. The final dump differed from the first only in `updated_at` of records opened in the v8 admin, a `last_login` and v8's media-sync timestamps (compared per column against the snapshot in a scratch database).

**Tooling added for gain** (each with tests):

- **Site field settings** (`v8-fields.php`, `SiteFields`, step 5 "Site field settings"): per v8 field a v10 type with options (`custom` fields become selects and rich editors instead of textareas), `skip` (a field left out: docpro `secretkey`), `image` (a v8 image id remapped to the record's own v10 media: interview `par{n}img`), `field` (a v8 content column imported into a custom field: the page lead as the rich-editor field `intro` after the slug, instead of `body2`) and `rule` (conditional fields, as v8's admin JavaScript: an interview paragraph shows a quote or an image).
- The sitemap leaves out a page item whose page is in the trash.
- `ImportEntitiesDryRunTest` allows a v8 column's own field on a core type.

**Core (laracms10), released for gain:** 10.7.30 the dynamic select option `get_record_images` (the record's own images; interview photos); 10.7.32 the content-list terms column (first term + "..", all in the tooltip), the search (only pages a menu links, as v8: the error and module pages were listed; text custom fields searched), related pages linking to their menu url; 10.7.33 page search results linking to their menu url (they went to `/nl?slug=…`, the home page).

**Decisions** (see the plan for the reasoning):

- Skip the members area and the unused types (above); build location, organizer (event relations), portfolio (members' widgets), testimonial, video.
- Port the v8 event duplicate to the v10 admin (site code, a row action): the copy is **unpublished** (v8 published it at once) and the end date moves by the signed number of days.
- Interviews in full (selects, rich editors, image remap, field rules); docpro `secretkey` dropped (front authorization no longer used: all reports public).
- Site overrides: the footer privacy link, English unpublished, the demo page Services and the test page Slider Test in the trash, and **clean slugs for 18 v8 slugs** with spaces or capitals plus the 4 links to them, **without redirects** (user).
- Theme `gain` from the v8 SCSS compiled into `custom/gain-v8.css` (in `@layer components`) plus measured values; Font Awesome 5 from the v8 theme; the v8 full-screen search overlay.
- Production mail through AuthSMTP as v8 (`MAIL_ENCRYPTION=null`: v10 defaults to `tls`), `info@vereniginggain.nl` / "Vereniging GAIN"; cookie banner `policy_url` `/nl/privacy`.

**Gotchas met on gain** (the general ones are in Gotchas and Deploy lessons):

- **daisyUI 5 component names clash with v8/Bootstrap markup** and beat `@layer components` (daisyUI puts them in the utilities layer): `navbar`, `footer`, `dropdown`, `collapse`, `table`, `input`, `btn`, `modal-box`, and `fab` (= Font Awesome brands, a floating button in daisyUI). Exclude them in the theme's `@plugin "daisyui" { exclude: … }`, reset them, or rename the v8 classes.
- v10 shows an unpublished page that a menu item links (by design): to take one offline, put it in the trash (site override `deleted_at`), and it leaves the sitemap too.
- **v8 slugs can be invalid** (spaces, capitals): check in the inventory (`slug REGEXP BINARY '[^a-z0-9-]'` per content table) and fix the data with overrides, not the code (the user's rule). MySQL matches slugs case-insensitively, so old capital URLs keep working; old URLs with spaces become 404 without redirects.
- `storage:link` on a fresh app did not take on the first run: check `ls -l public/storage` from the output, not "link ok".
- The `"version"` line in `composer.json` is the project's (`10.7.29`), not the Lara packages': "10." means the v10 app.
- A config that is not cached reads `.env` at once: with `APP_ENV=production` the staging host redirected to www (still v8) before the domains moved. Harmless, but the staging checks end there.
- A `.env` without `APP_KEY` (a local file uploaded at the switch) gives a 500 on every page whose log shows only the follow-up "headers already sent" error. `key:generate` fixed it; a new key only ends the sessions (no 2FA secrets).
- Comparing two v8 dumps: load the new one into a scratch database and compare per column (MD5 per value); `mysql -B` here does not escape `\r` in text, so rows cannot be parsed line by line.
- Core items left for laracms10: core logs "could not render the 404 page" for a URL in an unpublished language; the search excerpt cuts at 150 bytes including `\r` (v8 line endings differ from re-saved text). Both fixed in 10.7.40.

### dezuidlanden.nl (eighth site, 2026-11)

v8.2.46 (`zuidland8246`, theme `zuidlanden`) → Lara CMS 10.7.35 (`zuidland10735`; local clone after go-live `__lara10_cloudways/_local/zuidland10`, `https://zuidland10.test`; theme `zuidlanden`). Site repository: `appdezign/dezuidlanden-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the evening of 2026-11-30 on the former staging app (v10.dezuidlanden.nl, now removed; aliases `dezuidlanden.nl`, `zuidlanden.nl`, `www.zuidlanden.nl`); **no Cloudflare** (DNS at webhost.company), the www redirect is in the app. Plan with every decision and detail: `zuidland8246/.ai/plans/2026-11-29-migrate-v8-to-v10-zuidland.md`; go-live list: `sites/zuidland-go-live.md`; inventory: `sites/zuidland-inventory.md`; compare scripts and passes: `zuidland8246/.ai/plans/zuidland-compare/`.

**Update 2026-12-02:** 1.0.1 on Lara CMS 10.7.40 (from 10.7.35): the consent assets published on `composer install` and loaded as external files (base 10.7.36), `web.php` and the GA4 preset of `consent.php` from the project, the site's own version (was the project's), `showroot` flipped (classic header), the search excerpt as base (keeping its block-end spacing), `language_parent` cleared (none set); 78 URLs (a new list) identical apart from the search excerpts and `/en/`. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/zuidland-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** Setup, inventory, import, the custom v8 code and the theme frame on 2026-11-29; the lists and details, cookie banner, breaking bar and callout, hover states, the text and visual passes, staging and the switch on 2026-11-30. **Design accuracy was the brief** (an important client with a webmaster who is a graphic designer, user): the theme keeps v8's markup and class names, the v8 SCSS compiled, and the Bootstrap/Silicon parts rebuilt from live's own CSS, measured in Chrome at 1440/1024/768/390.

**Results.**

- Content: 14 site content types (blog 376, doc 141, project 72, service 30, phase 20, area 7, areablog 7, agent 2, video 2, breaking 1, callout 1, coordinate 235 (the area outlines on the maps), gallery 0, contactform 0) + the core ones (pages 56, sliders 25, widgets 30, CTAs 2); skipped: event, location, portfolio, team (empty); 9 users; 3 menus, 47 items; languages nl + en (English unpublished); 632 Curator items, 3.6 GB of media (958 files).
- `lara:v8:verify`: ok 30, warning 15 (13 dead links and media URLs in v8's own content, published pages 22/26 and widgets 21/23: the overrides). Tests: LaraV8 + Site 190.
- Compared with live: text pass over **421 URLs** (all 416 sitemap URLs, page 2, two searches, an unknown URL, `/en`), heading levels included; measured comparison of the pages, lists and details at four widths (computed styles per element), **hover states** of every element that a `:hover` rule of live's CSS targets on 17 pages, and **pixel overlays** of 64 pages at four widths. Every difference explained or fixed (plan, task 13). Staging and production: the 421 URLs identical to local; sitemap 412 URLs (live 416: `/en/` and three expired news items left out).
- Final sync: no content change since the first dump (per field: only timestamps); run anyway to apply the override that hides the home videos.

**Tooling added for zuidland** (each with tests): rows of a v8 content table without `user_id` (coordinates) go to the v8 admin; an entity menu item gets its own entity's view; the inventory knows `hasOne`; a page without a v8 group gets `page` (the admin Pages list gave a 500 on a `NULL` group); **site fields v8 does not have** (`v8-fields.php` `new`, with `sort_order`: `alignvideo`, a second rule value for one field); the widget `customtags` rule.

**Decisions** (see the plan for the reasoning):

- Theme as gain: v8 markup and classes; `custom/zuidlanden-v8.css` (the v8 SCSS), `custom/zuidlanden-silicon.css` (generated from live's `app.min.css`: only rules whose classes the views use) and a `.bs-row` grid; the demo theme's component CSS removed entirely (it added rules live does not have).
- Live flaws fixed (user): the mobile logo and social icons, the empty phone link, the close × of the breaking bar (Bootstrap 4 `text-right`), search snippets running two paragraphs together; v8's broken project and service templates were fixed on live by the user first.
- The consent banner keeps the package's look (new in v10; GA4 only after consent, live loaded it before any choice). The home videos shown until the switch, then hidden by override; English unpublished; the empty "Project Index Block" pages trashed; Coordinates not in the admin menu; docs and galleries not compared (no URLs on live); the contact form not ported (no menu item, no route, as live).
- Production mail through AuthSMTP as v8, `info@dezuidlanden.nl` / "De Zuidlanden"; the user added `include:authsmtp.com` to the SPF record.

**Gotchas met on zuidland** (the general ones are in Gotchas and Deploy lessons):

- **Dump the v10 database with `--skip-tz-utc`** (Deploy lessons): the `TIMESTAMP` columns came out 1–2 h early on the UTC server, news dates at midnight a day early.
- **A page widget's `publish` flag is not checked** by core (nor v8): unpublishing a widget in the admin does not hide it. The theme's `larawidget.blade.php` checks it.
- **Search headings `_title` for pages**: core's `PagesEntity` module is `admin`, so `{module}::pages.entity.title` is missing; v8's own search views (live uses v8 base's) use `lara-app::{slug}.entity.title`.
- **v10's `terms` come unordered**; v8 listed a record's tags per taxonomy in the order they were attached (pivot id). (Later checked: v10 orders them by the tag's `position`, the admin's order; kept, see step 9.)
- Generating Silicon rules from live's CSS: also scan classes set in PHP (`html()->…->class('form-control')`) and attribute selectors (`[class^=btn-outline-]`), and keep the heading-link rules (`h2>a:hover`); regenerate after every ported view.
- Measuring against live: cookieconsent v2 hides itself from headless Chrome (`hide_from_bots`: set a normal user agent); live's smooth scrolling makes the first hover miss; native lazy images on live load slower than local (wait until every image is complete); the page-title banner shows a **random** photo of the tag "pagetitle" on each request (v8 and v10 alike); YouTube's play button may not be drawn yet.
- v8 views reference v8 route names (`entitytag.blog.index` → `entitytag.blogs.blog.index`); such a link renders only in some data states, so a missing route can pass a check one day and give a 500 the next: check every literal `route('…')` of the views against `route:list`.
- Core items left for laracms10: `getGridVars()` picks the parent theme's `vars.php` (the views require the theme's own file); base `list_object` crashes for a module with only tagged menu items; the home route is built for unpublished languages (override `is_home 0`); an empty `CONSENT_GA4_ID` gives a front 500; the page-widget `publish` check; `PagesEntity` module `admin` (search heading); `terms` without order. Fixed in 10.7.40, except: the home route of an unpublished language is moot (the language gets no routes at all), `CONSENT_GA4_ID` was fixed in the project config, and the tag order stays (step 9).

### nsd-labelling.com (ninth site, 2026-12)

v8.2.46 (`nsd8246`, theme `nsdlab`) → Lara CMS 10.7.39 (`nsd10737`; local clone after go-live `__lara10_cloudways/_local/nsd10`, `https://nsd10.test`; theme `nsdlab`). Site repository: `appdezign/nsd-labelling-com` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the evening of 2026-12-01 on the former staging app (v10.nsd-labelling.com, now removed; alias `nsd-labelling.com`; about 40 further alias domains in a separate app, primary `nsdlabelling.com`); **no Cloudflare** (DNS at TransIP), the www redirect is in the app. English only (nl, de, fr, cs unpublished; their URLs 301 to `/en`). Plan with every decision and detail: `nsd8246/.ai/plans/2026-12-01-migrate-v8-to-v10-nsd.md`; go-live list: `sites/nsd-go-live.md`; inventory: `sites/nsd-inventory.md`; compare scripts and passes: `nsd8246/.ai/plans/nsd-compare/`.

**Update 2026-12-02:** 1.0.1 on Lara CMS 10.7.40 (from 10.7.39): `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (header), the search excerpt as base; the never-published languages (nl, de, fr, cs) removed from the database and `language_parent` cleared (`nsd-deploy/remove-other-languages.sql`); a redirect of the retired locale URLs to `/en` (`routes/web.php`, `withoutMiddleware(RejectUnpublishedLocale)`, with a test); related items without a link left out (theme). Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/nsd-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** One long day (2026-12-01): setup, import, the Color Swatches field type in core (10.7.38), the theme port, the text and visual passes, staging, core 10.7.39 and the switch.

**Results.**

- Content: 11 site content types (maingroup 18, productgroup 36, product 21, solution 7, solutionproduct 19, blog 26, doc 17, location 9, gallery 0, contactform 149, downloadform 158) + the core ones (pages 104, sliders 11, widgets 21); 11 types skipped (team, event, portfolio, video, sponsor, classicform, story, testimonial, city, service, technology); 9 users; 47 menu items; 229 Curator items, 386 media files (444 MB).
- `lara:v8:verify`: ok 42. Tests: LaraV8 + Site 197.
- Compared with live: text pass over 94 URLs (every English sitemap URL, lists, page 2, a search, an unknown URL), pixel overlays of 21 pages at 1440 and 390 (identical except slider dots, image resampling and the production-only reCAPTCHA), interactive parts. Staging and production: the 94 URLs identical to local (production: plus the reCAPTCHA line on the 14 form pages); sitemap 91 URLs (live 137: the 46 nl/de/fr URLs now redirect).
- Final sync: no content change since the first dump.

**Tooling added for nsd** (each with tests): v8 `body2`/`body3` into v10's own columns; redirects under their language and case duplicates; the lara-eve custom group → `lara-app::custom.*`; v8 gallery rules; `prevent_cropping` → Curator exif; content-type lara-front texts → `lara-front::{slug}.*`; tag images onto the v10 tag. Core: the **Color Swatches** field type (`colorswatches`, 10.7.38: v8's fixed brand-colour list) and the form-mail copy per mail (10.7.39).

**Decisions** (see the plan): the theme as gain's (v8 markup and classes, live's site CSS, the Silicon rules generated from live's CSS, the `.bs-row` grid); the structure exactly as v8 (maingroup > productgroup > product, solution > solutionproduct); the page lead as `intro`; `bgcolor` as Color Swatches with the 12 brand colours, `productwidget` a select of the module widgets; the download form ported with the document attached to the visitor's mail only; the 2026 privacy policy in the Legal widget; only `/en/labellord` kept of the case-duplicate redirects; v10's 404 page and consent banner; title separator ` | `; production mail through AuthSMTP from `customerservice@nsd-labelling.com`.

**Gotchas met on nsd** (the general ones are in Deploy lessons):

- **v8 `_cimg(…, w, h, null, 2)` is "fit inside the box, padded" (mode 2; 1 = crop)**: Glide `fit=fill`, not `max` and not crop (the page heights show it).
- **Silicon's font weights are one step heavier than Tailwind's names** (`fw-medium` 600, `fw-semibold` 700, `fw-bold` 800): keep the `fw-*` classes.
- **Tailwind generates its own `collapse` utility** (`visibility: collapse`) from Bootstrap's `collapse` class: every opened Bootstrap collapse is invisible. Exclude it: `@source not inline("collapse")`. Also: Bootstrap scripts remove `d-none`, not Tailwind's `hidden`.
- **v10's rich editor saves `<p></p>` in an empty field** (v8's left it empty): after an admin save, v8-style `@if(!empty($x->body))` sections and printed empty fields add space or show content twice. The theme tests for text (`nsd_has_text()`, `nsd_rich()`); test it by putting `<p></p>` in every empty rich-text field locally and comparing.
- **Email pages keep their v8 lead in `intro`**: core's form mail reads `->lead`, which v10 pages lack (the download confirmation had no text; site fix).
- **The project's scheduled sitemap is built for `['nl']`** (`routes/console.php`): set the site's language.
- `lara.is_multi_language` is undefined in v10: the theme passes the `-en` tag slugs (slider, legal widget). Core 10.7.40 dropped the flag (step 9).
- Core items left for laracms10: core's form mail reads `->lead` (v10 pages have `intro`); `is_multi_language`; the tag tree includes unpublished tags; base `index_sort` null crash; base `object_related` missing-route crash; base search `.show.show` and no `Route::has`; core's widget cache needs `cache:clear` after a view change. All fixed in 10.7.40 (`is_multi_language`: dropped, see step 9).

### sd-fryslan.nl (tenth site, 2026-12)

v8.2.46 (`sdfry8246`, theme `sdfryslan`) → Lara CMS 10.7.39 (`sdfry10739`; local clone after go-live `__lara10_cloudways/_local/sdfry10`, `https://sdfry10.test`; theme `sdfryslan`). Site repository: `appdezign/sd-fryslan-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the afternoon of 2026-12-02 on the former staging app (v10.sd-fryslan.nl, now removed; alias `sd-fryslan.nl`); no Cloudflare (DNS at `webhost.company`), the www redirect is in the app. Dutch only (English unpublished, `/en` 404 as live). Plan with every decision and detail: `sdfry8246/.ai/plans/2026-12-01-migrate-v8-to-v10-sdfry.md`; go-live list: `sites/sdfry-go-live.md`; inventory: `sites/sdfry-inventory.md`; compare scripts and passes: `sdfry8246/.ai/plans/sdfry-compare/`.

**Update 2026-12-02:** 1.0.1 on Lara CMS 10.7.40 (from 10.7.39): `web.php` and the GA4 preset of `consent.php` from the project, `showroot` flipped (two headers), the search excerpt as base, `language_parent` cleared. Deployed with a manual backup and the guided steps; the cookie banner and a page save checked. Details: `sites/sdfry-go-live.md` "Updates", plan `__migrate/_notes/2026-12-02-update-migrated-sites-10-7-40.md`.

**Time.** A day and a half (2026-12-01 to 2026-12-02 afternoon): setup, import, theme port, text and visual passes, staging, switch. No tooling or core changes were needed.

**Results.**

- Content: 7 site content types (blog 4, event 74, story 3, doc 39, gallery 6, video 1, contactform 641) + the core ones (pages 56, sliders 4, CTAs 2); 5 types skipped (team (31 records, all trashed), portfolio, sponsor, product, inviteform); 4 users; 79 Curator items, 191 media files (145 MB).
- `lara:v8:verify`: ok 26, warning 1 (v10's own superadmin). Tests: LaraV8 193.
- Compared with live: text pass over 110 URLs (live's 107 sitemap URLs, agenda page 2, a search, an unknown URL): 107 identical, the rest explained (reCAPTCHA, doc 552's new slug, 404 instead of live's home with 200); 15 pages at 1440/1024/768/390 with live's page heights; interactive parts. Staging and production: the 110 URLs identical to local (production: plus the reCAPTCHA line on contact); sitemap 107 URLs.
- Final sync: no content change since the first dump.

**Decisions** (see the plan): the theme as gain's/nsd's (v8 markup and classes, live's site CSS, generated Silicon rules, the `.bs-row` grid); Profile Pro as a web font (live declared the faces as `"Profile"`, so live only showed it where the font was installed); the settings API (`api/setting`, never called) not ported; English unpublished; doc 552's numeric slug `06022019` → `bijeenkomst-06-02-2019` by override; title separator ` | ` with `APP_NAME="SD Fryslân"`; v10's 404 page and consent banner; the footer's Twitter and Facebook embeds kept as v8; production mail through AuthSMTP from `noreply@sd-fryslan.nl`.

**Gotchas met on sd-fryslan** (the general ones are in Deploy lessons):

- **Agenda URLs have no `.html`**: stock v8 (a type without tags gets `/{slug}`); v10 builds the same form, no redirects needed.
- **v10's `MenuWidget` `showroot` is inverted** (until 10.7.40): v8's `showroot => false` (hide Home) is `true` in v10.
- **v8's `Date` was Jenssegers\Date** (translated month names in `format()`); v10's is Carbon: use `translatedFormat()`.
- **The grid classes `_grid/vars.php` builds at runtime** (`xl:w-8/12`, `lg:ml-[8.333333%]`) are in no view: safelist them with `@source inline(...)`.
- **Silicon's fluid font sizes** (`fs-22`, `fs-24`: calc + breakpoint step) cannot become Tailwind arbitrary values: keep the Silicon classes.
- **v10's rich editor saves `<p></p>` in an empty field** (nsd lesson, again): an event and a document saved on staging showed empty table rows; `sdf_has_text()`/`sdf_rich()` in 13 views.
- **A numeric slug is taken for a record id** (v8 and v10): such a record cannot be opened; give it a readable slug by override.
- Core items left for laracms10: `MenuWidget` `showroot` inverted; base `content/events/show` needs a geolocation and a location relation (500 without); a numeric slug taken for an id (`FrontObjectRepository.php:55`); `lara.lara_maj_ver` gone; filarank always appends the site name to the title. Fixed in 10.7.40: `showroot`, the event view, the numeric slug; `lara_maj_ver` is `$globalsettings->lara_version_major` (step 14); the site name in the title waits for the Filarank v3 upgrade.

### friesevogelwachten.nl (eleventh site, multi-tenant, 2026-12)

The only multi-tenant Lara site: two v8 apps that read each other, migrated as **two v10 apps in one project plan** (four phases, `.ai/plans/note-for-multi-tenant-migration.md`) and switched together.

- **Main app:** v8.2.46 (`bfvw8246`, theme `bfvw`) → Lara CMS 10.7.44 (`bfvw10742`, theme `bfvw`); `www.friesevogelwachten.nl`, plus `friesevogelwachten.nl`, `bfvw.nl`, `www.bfvw.nl` (redirected to www). Site repository `appdezign/friesevogelwachten-nl`.
- **Sub app (the lokale sites):** v8.2.47 (`bfvwsub8246`, theme `bfvwlokaal`) → Lara CMS 10.7.46 (`bfvwsub10743`, theme `bfvwlokaal`); `lokaal.friesevogelwachten.nl` and `*.friesevogelwachten.nl` (110 vogelwachten: 37 sites on the app, 73 redirect to their own website). Site repository `appdezign/lokaal-friesevogelwachten-nl`.
- Live since the afternoon of 2026-12-05 on the former staging apps (`www.friesevogelwacht.nl`, `lokaal.` and `*.friesevogelwacht.nl`, now removed). Behind Cloudflare (Full mode), except `bfvw.nl`. Dutch only.
- Plan with every decision and detail: `bfvw8246/.ai/plans/2026-12-03-migrate-v8-to-v10-bfvw-multi-tenant.md`; go-live lists: `sites/bfvw-go-live.md`, `sites/bfvwsub-go-live.md`; inventories `sites/bfvw-inventory.md`, `sites/bfvwsub-inventory.md`; compare scripts and URL lists: `bfvw8246/.ai/plans/bfvw-compare/`.

**Time.** Three days (2026-12-03 to 2026-12-05): main app to staging on day one, the sub app (tenancy, admin rules, theme) and its staging on days one and two, reconnect on day two, the switch on day three.

**How the two apps connect (v10):**

- The main app's map page reads the sub app's `lara_content_subsites` and `_coord2` through a read-only connection `subsites` (`DB_SUBSITES_*`; read-only by code: Cloudways has one user per database). In production it points at the sub app's database on the same server.
- The sub app imports the main app's `lokaal`-tagged news and events hourly through the core front API (`bfvw:import-central`, by `remoteid`; core API fixed in 10.7.44, main needed a project `EventsController`), and syncs the territories daily from the registration (`bfvw:sync-territories`, `app26.bfvwregistraasje.frl`). Both are off (`BFVW_CENTRAL_SYNC`, `BFVW_TERRITORY_SYNC`) until the switch, after a passing `--dry-run` against production.
- Tenancy as v8, by owner: users `lokaal-{wachtid:3}` own their site's records and Curator folder, user `centraal` the central content; middleware `CheckSubdomain` picks the site from the host. The importer's `LARA_V8_OWNER_MEDIA_PREFIX` (tooling `440ba72`) puts a lokale site's media in its own folder. The sub app switches `RedirectToCanonicalHost` off (`APP_CANONICAL_REDIRECT=false`): every subdomain is its own host.

**Results.**

- Main: 13 site content types (skipped `product`, `classicform`); pages 237, blogs 444, events 155, docs 111; 1,689 media files (5.5 GB). `verify` ok 32, warning 14 (links broken on live too). 154 URLs compared with live (text and visual) and again on staging and production.
- Sub: pages 1,149, blogs 416, events 193, 110 subsites, 119 users, 4,463 Curator items (11 GB, 110 lokale folders). `verify` ok 23, warning 21, all explained (links as v8, the central import, the kept media limits). Every link of the 37 sites (445 pages) compared with local on staging and production.

**The switch (one session, guided, labelled MAIN / SUB / V8 MAIN / V8 SUB):** freeze both v8 admins (logins blocked); final dumps and new media; `lara:v8:sync` for both (sub: never `--update`, it would undo the new media limits), then `bfvw:import-coordinates` and `bfvw:import-central --force` locally; dumps (`--skip-tz-utc`) and a media delta against the staging archives (main none, sub 47 files: `import-media` never removes Curator items and only writes new files); production `.env` on both apps while still on the staging domains; then the domains, Let's Encrypt for main (sub needs none behind Cloudflare Full), fonts, caches, sitemap, Cloudflare purge, the checks, the two syncs on, and both v8 apps as the fallback.

**Gotchas met on friesevogelwachten.nl** (the general ones are in Deploy lessons):

- **Check every name on the v8 app's certificate before the switch**, not only the domains the plan knows: the v8 main app also served `bfvw.nl` and `www.bfvw.nl` (DNS straight at the server, no Cloudflare). `echo | openssl s_client -servername {host} -connect {ip}:443 | openssl x509 -noout -ext subjectAltName`.
- **Behind Cloudflare** a series of quick requests gets 521 (rate limiting): compare scripts pause between requests and send a `User-Agent` (Python's default is refused with 403). Cloudflare also obfuscates e-mail addresses (`[email protected]`) and caches `robots.txt` for a year: purge after each change.
- **v8 ids and the central import collide:** a local central import before the final sync takes the next blog ids; v8 then used those ids for new lokale news, so the sync overwrote them and the central import recreated its items under new ids. Harmless (production gets the dump), but **every sync + central import piles up copies of the central images** (`-2`, `-3`, …; 48 unattached central items in `blogs/` after the switch): clean up after go-live.
- **A v8 field that the tenancy reads (`user_id`, the user `name`) must survive the import unchanged**: users keep their v8 ids and `name` = the v8 username.
- **Fonts on many hosts:** with `APP_URL`'s absolute font URLs every subdomain loaded the fonts cross-origin and the browser refused them; the sub app serves them from a disk with the relative URL `/storage`.
- **Admin columns for the core resources** (pages, sliders, widgets) need a core switch (`LARA_ADMIN_OWNER_COLUMN`, 10.7.45); the sub app also hides the Curator media page, the cache page (10.7.46) and Custom Blogs for lokale webmasters, and limits uploads per item (v8 checked only in the browser: 24 items over the limits are listed for their owners).
- Core items fixed on the way: the front API (10.7.44), the events front override key and unchecked `paginate`/`limit` (10.7.43), the owner column (10.7.45), the cache page's access (10.7.46).

### ienster-ameland.nl (twelfth site, 2026-12)

v8.2.46 (`opoienst8246`, theme `ienster`) → Lara CMS 10.7.46 (`opoienst10746`; local clone after go-live `__lara10_cloudways/_local/ienster10`, `https://ienster10.test`; theme `ienster`). Site repository: `appdezign/ienster-ameland-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the afternoon of 2026-12-06 on the former staging app (v10.ienster-ameland.nl, now removed; alias `ienster-ameland.nl`); no Cloudflare (DNS at `webhost.company`), the www redirect is in the app. Dutch only (English unpublished; `/en` was a 500 on live, now 404). The first of three almost identical school sites of Openbaar Primair Onderwijs Ameland (deschakel-ameland.nl `oposcha8246` theme `schakel`, opo-ameland.nl `opoame8246` theme `opo`; each its own repo and plan); the three will be replaced by new sites on other domains after a school-board merger (project from 2027 Q1). Plan with every decision and detail: `opoienst8246/.ai/plans/2026-12-06-migrate-v8-to-v10-ienster.md`; go-live list: `sites/ienster-go-live.md`; inventory: `sites/ienster-inventory.md`; compare scripts, screenshots and passes: `opoienst8246/.ai/plans/ienster-compare/`.

**Time.** One day (2026-12-06): setup, import, the Brevo port, theme, text and visual passes, staging, switch. No tooling or core changes were needed.

**Results.**

- Content: 10 site content types (blog 116, all trashed on v8; team 8, event 277, doc 82, gallery 2, video 3, link 5, job 0 (a published "Vacatures" item with a no-vacancies text), newsletter 394, contactform 11) + the core ones (pages 42, sliders 14, widgets 3); 4 types skipped (portfolio and faq: demo records; location and classicform: empty); 7 users; 30 Curator items, 153 media files (370 MB).
- `lara:v8:verify`: ok 28, warning 12 (old links in trashed blogs). Tests: LaraV8 198, site 7 (the Brevo sync).
- Compared with live: text pass over the 27 menu URLs (identical apart from live's preloader, v10's cookie banner and required-field marks); screenshots at 1440/1024/768/390; detail pages (team, document, event). Staging and production: 31 URLs identical to local, 381 detail pages (events, documents, newsletters) identical by main content after admin saves; sitemap 446 URLs (live 449: `/en/` and two redirecting menu parents).
- Final sync: no content change since the first dump.

**Decisions** (see the plan): CSS approach A (the theme built on `demo`, live's look measured and written as `ienster-*` classes in one file, so the sibling themes start from a copy); `APP_NAME="OBS 't Ienster"`; the Brevo newsletter sync ported (site code `laracms/app/Brevo`, hourly; it keeps what editors trash or unpublish, v8 recreated them) but **left without a key** (the account's IP allow-list, see Deploy lessons; not fixed because of the replacement); the Brevo sign-up form in the footer kept (`BREVO_FORM_URL`); English unpublished; v10's 404 page (live: the home page with 200) and consent banner; form mail from `company_email` (`ienster@opo-ameland.nl`) through AuthSMTP, `MAIL_FROM_*` the same address.

**Gotchas met on ienster** (the general ones are in Deploy lessons):

- **A 48px column gap on a 12-column grid** (`gap-x-12`, or a `column-gap` on the content grid) is 11 × 48 = 528px of gaps: wider than a phone, the page scrolls sideways. Set the gap from `md`/`lg` only.
- **Rich-editor columns** (the inventory's column shortcodes → Filament `grid-layout`) need front CSS in the theme: `.grid-layout` with `--cols`/`--col-span` per breakpoint (`data-from-breakpoint`).
- **`$data->eroutes` is an object** (`->page['…']`), not an array: the demo-style home view gave a 500.
- **Base views that do not fit a site layout**: the base 404 view adds a news block and its Home button was unreadable on the theme's colours; base's related-files and detail views (cards, a square back button) differ from v8's lists: the theme has its own `_error/show/single`, `_partials/object_files`, `object_related` and detail views.
- **Duplicate slugs in v8 data** (7 event slugs shared by up to 13 past events): imported as they are; one URL shows one event, as on live.

### deschakel-ameland.nl (thirteenth site, 2026-12)

v8.2.46 (`oposcha8246`, theme `schakel`) → Lara CMS 10.7.46 (`oposcha10746`; local clone after go-live `__lara10_cloudways/_local/schakel10`, `https://schakel10.test`; theme `schakel`). Site repository: `appdezign/deschakel-ameland-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the evening of 2026-12-06 on the former staging app (v10.deschakel-ameland.nl, now removed; alias `deschakel-ameland.nl`); no Cloudflare, the www redirect is in the app. Dutch only. The second of the three OPO Ameland school sites, after ienster-ameland.nl; **by contract identical to it**: the theme `schakel` is ienster's theme with the names renamed, apart from the logo, and fixes found here went back to ienster (`371e23e`). Plan: `oposcha8246/.ai/plans/2026-12-06-migrate-v8-to-v10-schakel.md`; go-live list: `sites/schakel-go-live.md`; inventory: `sites/schakel-inventory.md`; compare scripts and passes: `oposcha8246/.ai/plans/schakel-compare/`.

**Time.** One day (2026-12-06), started from ienster's work: setup, import, theme copy and the news views, staging, switch. Content freeze on v8: **no final sync** (the first production dump was the final one). No tooling or core changes.

**Results.**

- Content: the same 10 site content types as ienster (blog 257, of which 221 published; team 12, event 336 (all past), doc 24, gallery 1, video 1, link 8, job 0, newsletter 0, contactform 74) + the core ones (pages 36, sliders 16, widgets 3); portfolio, faq, location, classicform skipped; 7 users; 390 media files (450 MB).
- `lara:v8:verify`: ok 28, no warnings. Tests: LaraV8 198, site 7 (the Brevo sync, as ienster).
- Compared with live: every menu URL, text pass over 26 pages, screenshots at 1440/768/390. Staging and production: the same status and text as local for every menu URL and all 253 detail pages (also after admin saves); sitemap 611 URLs (live 614: `/en/` and two redirecting menu parents).

**Decisions** (see the plan): everything as ienster (theme copy, Brevo sync without a key, English unpublished, form mail from `company_email` `schakel@opo-ameland.nl` through AuthSMTP); `APP_NAME="OBS De Schakel"`; the theme keeps the name `schakel` (compare with ienster's by copying it and renaming `ienster` → `schakel`).

**Gotchas met on deschakel** (the general ones are in Deploy lessons: composer credentials, the relative storage link, the config cache after a `.env` change):

- **A copied theme is only tested as far as the first site's content goes**: ienster had no published news, so its blog views were never seen; here 194 of 221 posts keep their text in the lead and the base detail view showed none (v8 shows the lead when the body is empty). The theme got v8's news list and detail views; run the visual pass on every content type the new site uses, even when the theme is a copy.
- **A theme rule can lose to daisyUI** (`.btn-active` won over the theme's red active page on the pagination, on both sites): give the rule the component's own classes (`.pagination.join .join-item.btn.btn-active`) and check the computed style against live.
- **Past events**: v10 answers a past event's URL with 404 (`Event::scopeFront()`, as v8's list), live v8 redirected it to the agenda; nothing links to them. A v8 event with an empty slug ("Meivakantie", 2021) answers 403 at `/agenda/.html`.

### opo-ameland.nl (fourteenth site, 2026-12)

v8.2.46 (`opoame8246`, theme `opo`) → Lara CMS 10.7.47 (`opoame10746`; local clone after go-live `__lara10_cloudways/_local/opoameland10`, `https://opoameland10.test`; theme `opo`). Site repository: `appdezign/opo-ameland-nl` (`main`/`develop`, tag `v1.0.0`; `v10` was the migration branch). Live since the afternoon of 2026-12-07 on the former staging app (v10.opo-ameland.nl, now removed; alias `opo-ameland.nl`); no Cloudflare, the www redirect is in the app. Dutch only. The board site of the two OPO Ameland schools (ienster-ameland.nl, deschakel-ameland.nl), on the same server; **its v8 theme differs from the schools'**: the theme `opo` is schakel's theme renamed and ported to v8 opo. Plan: `opoame8246/.ai/plans/2026-12-07-migrate-v8-to-v10-opoameland.md`; go-live list: `sites/opoameland-go-live.md`; inventory: `sites/opoameland-inventory.md`; compare scripts and passes: `opoame8246/.ai/plans/opoameland-compare/`.

**Time.** One day (2026-12-07), with a pause for a core release: setup, import, theme port, staging, switch. Content freeze on v8: **no final sync**.

**Results.**

- Content: blog 1, team 1, event 22, doc 153, gallery 1, video 2, link 1, job 5, **card 9** (new for the Ameland sites), contactform 68 + the core ones (pages 40, sliders 10, widgets 6); portfolio, faq, location, classicform skipped; 266 media files; 8 media rows without a file (missing in production too).
- `lara:v8:verify`: ok 28, warning 2 (home widgets published by an override; the `seo_redirects` row). Tests: LaraV8 113.
- Compared with live: every menu URL, text pass over 31 pages, screenshots at 1440/390, the mobile menu, the card landing page's hover layer and modals. Staging and production: the same status as local for 185 URLs and the same text for all 182 content pages (also after admin saves); sitemap 207 URLs (live 214: `/en/`, five redirecting menu parents, the FAQ demo page).

**Decisions** (see the plan): theme from schakel's, ported to v8 opo (two-row header with social icons, home welcome and three blocks, the card landing page with an empty header and footer, vacancy list with FTE and detail, contact form sizes as v8 opo); no Brevo; English unpublished; form mail from `company_email` `directie@opo-ameland.nl` through AuthSMTP; `APP_NAME="OPO Ameland"`; the card landing page kept reachable; the three home blocks shown as live.

**Changes outside the site.** Tooling: model classes matched case-insensitively in `ObjectImporter` (`e348f64`). Core 10.7.47: related documents without a file are left out (`FrontObjectRepository::getFrontRelated`; the bestuurscommissie pages answered 500).

**Gotchas met on opo-ameland.nl:**

- **v8 stored some model classes in lower case** (`Eve\models\Doc` in `lara_object_taggables`): 149 taggables were skipped until the class match ignored case. Check skipped counts in `import-objects` against v8.
- **v8 ignored `publish` on page widgets**: two of the three home blocks were unpublished in v8 yet shown on live; v10 renders only published widgets. Fixed with an override (`publish => 1`), which `verify` then reports as a warning.
- **Site code in a v8 controller**: opo's `JobsController` redirected one job slug to the landing page. Look for custom front controllers in v8's `laracms/app/Http/Controllers/Front`; a redirect becomes a row in `seo_redirects` (it is data: it travels with the dump; `import-menus --fresh` removes it).
- **Tailwind margin classes lose to `.lara-object-title { margin-bottom: 0 }`**: `mb-12` on a title had no effect; the schools' list titles and contact title have the same zero margin (to compare with their v8 screenshots). A theme component sets `.btn { font-weight: 400 !important }`: a heavier button needs `!important` too.
- **`APP_TIMEZONE`** was missing from the schools' `staging.env` (UTC on their servers unless added there); added to opo's.
- **curl globbing**: slugs with `[` `]` failed in the URL checks until `--globoff`.

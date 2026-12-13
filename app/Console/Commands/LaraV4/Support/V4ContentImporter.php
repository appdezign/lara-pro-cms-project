<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\ColumnShortcodes;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Imports the v4 records: pages, albums (gallery → galleries), sliders and videos. Records keep
 * their v4 id; the records v4-site.php skips are left out, those it unpublishes are imported
 * unpublished. Widgets and modules without a v10 type are reported, not imported.
 *
 * - Common: object_title → title, object_slug → slug, publish, date_created/date_modified →
 *   created_at/updated_at and publish_from (a zero date: the other date, else the oldest
 *   media date or 2000-01-01), owner →
 *   the v10 user with the v4 owner's email (V4Targets::owner()), language = the v4 language.
 * - Pages: lead (if any) and body → body; ishome, position and menuroute follow the menu
 *   (written for new rows here, set by the menu import as the v10 Pages list does).
 * - Albums: v4 sorts the overview on date_created desc; v10 sorts galleries on its view
 *   setting (publish_from desc), so publish_from = date_created.
 * - Sliders (as the v4 hero template shows them): image_content → type caption with the
 *   title and shorttext (caption), a 40% black overlay; image_only → type image;
 *   image_caption → type caption with slider_caption, caption type block. sort → position.
 * - Videos: the YouTube code is a media list (import-media).
 * - Events (erwinnyhoff.nl): the meta columns as they are (start/end date and time; the venue as
 *   text: location, location_address, location_info, url → ticket_url). publish_from stays the
 *   record date (a future publish_from would hide an upcoming date). v4 reuses event slugs and
 *   has no event pages, so every event gets {v4 slug without its -N}-{start date} (plus -{id}
 *   when that still repeats).
 * - Audio (→ releases): release_date, itunes_link, the credits (additional_info) after lead and
 *   body; sort → position (v4 lists releases by sort). The tracks are files (import-media).
 * - Attachments (lara_{language}_attachments, news → an audio track): the track is played in
 *   the news text, as v4 shows it (an audio player per attached file, after the body).
 * - Meta columns (metaColumns()): every other v4 meta column goes to the v10 column of the same
 *   name (or V4Map::META_COLUMNS) when the type has one, so a site type built with the v4 names
 *   gets them (swvzofriesland.nl: jobs, pilots, boards). Team: the lead is the role (Functie),
 *   the five workday flags a text "ma di wo", sort → position.
 * - School locations (swvzofriesland.nl, school_location → the demo locations): one record per
 *   location with its address and coordinates (geo_location manual), board_id = the school board.
 * - v4-site.php 'publish': unpublished v4 records a published menu item shows, imported
 *   published; 'as_widget': text pages imported as widgets (id MODULE_PAGE_ID + page id,
 *   published as the page); 'module_text': a page whose text is the intro of a module page.
 * - Columns the v10 table does not have are left out of the row; a value lost that way is
 *   reported (the site has to add the field).
 *
 * Rerunnable: only rows that differ are written; with $fresh the v10 rows v4 does not have
 * are removed (the essential seed's pages).
 */
class V4ContentImporter
{
    use ReportsLines;
    use SyncsRows;

    /** v10 page columns that follow the menu: written for new rows only. */
    private const PAGE_DERIVED = ['ishome', 'position', 'menuroute'];

    /** v4 shows the body of this page above every form (modules/contactform.php). */
    public const FORM_TEXT_PAGE = 'contactgegevens';

    /** Module pages get this plus the v4 menu item id as id. */
    public const MODULE_PAGE_ID = 900000;

    private ?V4UrlRewriter $rewriter = null;

    /** @var array<int, string> event id => its unique v10 slug */
    private array $eventSlugs = [];

    public function __construct(
        private readonly V4Source $source,
        private readonly V4Targets $targets,
        private readonly V4Site $site,
    ) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];

        foreach (V4Map::objectModules() as $module) {
            $objects = $this->source->objects($module);

            if ($objects->isEmpty()) {
                continue;
            }

            if ($this->site->skipsModule($module)) {
                $this->add('info', $module, "{$objects->count()} v4 record(s) not imported (v4-site.php skips the module).");

                continue;
            }

            if (isset(V4Map::UNUSED_MODULES[$module])) {
                $this->add('info', $module, "{$objects->count()} v4 record(s) not imported: ".V4Map::UNUSED_MODULES[$module].'.');

                continue;
            }

            if ($this->targets->table($module) === null) {
                $this->add('warning', $module, "{$objects->count()} v4 record(s) not imported: no v10 content type (".(V4Map::resource($module) ?? 'no mapping').').');

                continue;
            }

            $kept = $objects->reject(fn (object $o): bool => $this->site->skips($module, (int) $o->id))->values();

            if ($kept->count() < $objects->count()) {
                $this->add('info', $module, ($objects->count() - $kept->count()).' v4 record(s) left out by v4-site.php: '.$objects->pluck('id')->diff($kept->pluck('id'))->implode(', ').'.');
            }

            if ($module === 'events') {
                $this->eventSlugs = $this->eventSlugs($kept);
            }

            $rows = $kept->map(fn (object $o): array => $this->rewritten($this->row($module, $o)))->values();

            if ($module === 'widgets') {
                $rows = $rows->merge(array_map(fn (array $row): array => $this->rewritten($row), $this->pageWidgets()));
            }

            $rows = $this->onlyColumns($module, $this->targets->table($module), $rows);

            if ($module === 'pages') {
                $rows = $rows->merge(array_map(fn (array $row): array => $this->rewritten($row), $this->modulePages()));
            }
            $derived = $module === 'pages' ? self::PAGE_DERIVED : [];

            // the pages core makes itself: e-mail title pages, and module pages of types v4 does not have (a site form)
            $ownRow = $module === 'pages' ? fn (object $page): bool => in_array($page->cgroup, ['email', 'module'], true) : null;

            $this->sync($module, $this->targets->table($module), ['id'], $rows, $dryRun, $fresh, derived: $derived, from: $this->source->objectTable($module), ownRow: $ownRow);
        }

        $this->schoolLocations($dryRun, $fresh);
        $this->galleryType($dryRun);

        return $this->report;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $module, object $o): array
    {
        $created = V4Source::date($o->date_created) ?? V4Source::date($o->date_modified) ?? $this->fallbackDate($module, $o);
        $updated = V4Source::date($o->date_modified) ?? $created;
        $published = (int) $o->publish === 1 || $this->site->publishes($module, (int) $o->id);
        $publish = $published && ! $this->site->unpublishes($module, (int) $o->id);

        if ((int) $o->publish === 1 && ! $publish) {
            $this->add('info', $module, "v4 record {$o->id} '{$o->object_title}' imported unpublished (v4-site.php).");
        }

        if ((int) $o->publish !== 1 && $publish) {
            $this->add('info', $module, "v4 record {$o->id} '{$o->object_title}' is unpublished in v4; imported published (v4-site.php publish).");
        }

        $row = [
            'id' => (int) $o->id,
            'user_id' => $this->targets->owner((int) $o->object_user),
            'language' => $this->source->language(),
            'title' => (string) $o->object_title,
            'slug' => $this->slug($module, $o),
            'created_at' => $created,
            'updated_at' => $updated,
            'publish' => (int) $publish,
            'publish_from' => $created,
        ];

        return match ($module) {
            'pages' => [...$row,
                'body' => $this->html($o->object_lead, $o->object_body),
                'template' => 'standard',
                'cgroup' => 'page',
                'slug_lock' => 0,
                'ishome' => 0,
                'position' => 0,
                'menuroute' => null,
            ],
            'sliders' => [...$row, ...$this->slider($o)],
            'widgets' => [...$row,
                'lead' => $this->lead($o->object_lead),
                'body' => V4Source::isEmpty($o->object_body) ? null : (string) $o->object_body,
                // the "Lees meer" link below the block (widgets_meta url, url_title); no link, no text
                // (hagelbestendigdak.com: url empty, url_title '0')
                'linkurl' => $this->widgetLink($o),
                'linktext' => $this->widgetLink($o) === null ? null : $this->text($o->url_title ?? null),
                // the admin requires both: the v4 area (home1, footer2, ...) is a v10 hook; v4 widgets are text blocks
                'hook' => $this->widgetHook($o),
                'type' => 'text',
            ],
            'events' => [...$row,
                ...$this->metaColumns($module, $o),
                'slug' => $this->eventSlugs[(int) $o->id] ?? $row['slug'],
                'lead' => $this->lead($o->object_lead),
                'body' => V4Source::isEmpty($o->object_body) ? null : (string) $o->object_body,
                'startdate' => V4Source::date($o->startdate ?? null),
                'starttime' => V4Source::isEmpty($o->starttime ?? null) ? null : (string) $o->starttime,
                'enddate' => V4Source::date($o->enddate ?? null),
                'endtime' => V4Source::isEmpty($o->endtime ?? null) ? null : (string) $o->endtime,
                'location' => $this->text($o->location ?? null),
                'location_address' => $this->text($o->location_address ?? null),
                'location_info' => $this->text($o->location_info ?? null),
                'ticket_url' => $this->text($o->url ?? null),
            ],
            'audio' => [...$row,
                'lead' => null,
                'body' => $this->html($o->object_lead, $o->object_body, $o->additional_info ?? null),
                'release_date' => V4Source::date($o->release_date ?? null),
                'itunes_link' => $this->text($o->itunes_link ?? null),
                'position' => (int) $o->sort,
            ],
            'news' => [...$row,
                'lead' => $this->lead($o->object_lead),
                'body' => $this->withPlayers($module, $o, V4Source::isEmpty($o->object_body) ? null : (string) $o->object_body),
            ],
            default => [
                ...$row,
                'lead' => $this->lead($o->object_lead),
                'body' => V4Source::isEmpty($o->object_body) ? null : (string) $o->object_body,
                ...$this->metaColumns($module, $o),
            ],
        };
    }

    /** The columns of a v4 object table; any other column of an object is a meta column. */
    private const OBJECT_COLUMNS = ['id', 'object_user', 'object_slug', 'object_title', 'object_lead', 'object_body', 'date_created', 'date_modified', 'sort', 'publish', 'user_lock'];

    /** Modules whose v4 sort is their order on the site (→ position, when the type has one). */
    private const SORTED_MODULES = ['team', 'jobs', 'innov', 'school'];

    /** @var array<string, list<string>> v10 table => its columns */
    private array $columnCache = [];

    /**
     * @return list<string>
     */
    private function columnsOf(string $table): array
    {
        return $this->columnCache[$table] ??= Schema::getColumnListing($table);
    }

    /**
     * The v4 meta columns of a record for the v10 columns of the same name (or the name
     * V4Map::META_COLUMNS gives): only those the v10 table has. A column ending in date is a date.
     * Team (the demo type): the lead is the role, the workday flags a text, sort the position.
     *
     * @return array<string, mixed>
     */
    private function metaColumns(string $module, object $o): array
    {
        $table = $this->targets->table($module);
        $columns = $table === null ? [] : array_flip($this->columnsOf($table));
        $renames = V4Map::META_COLUMNS[$module] ?? [];
        $values = [];

        foreach ((array) $o as $column => $value) {
            if (in_array($column, self::OBJECT_COLUMNS, true)) {
                continue;
            }

            $target = $renames[$column] ?? $column;

            if (isset($columns[$target])) {
                $values[$target] = str_ends_with($target, 'date') ? V4Source::date($value) : $this->text($value);
            }
        }

        if (in_array($module, self::SORTED_MODULES, true) && isset($columns['position'])) {
            $values['position'] = (int) $o->sort;
        }

        if ($module === 'team') {
            if (isset($columns['role'])) {
                $values['role'] = V4Source::isEmpty($o->object_lead) ? null : trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $o->object_lead)));
                $values['lead'] = null;
            }

            if (isset($columns['workdays'])) {
                $days = array_filter(['mo' => 'ma', 'tu' => 'di', 'we' => 'wo', 'th' => 'do', 'fr' => 'vr'], fn (string $short, string $key): bool => (int) ($o->{"workdays_{$key}"} ?? 0) === 1, ARRAY_FILTER_USE_BOTH);
                $values['workdays'] = $days === [] ? null : implode(' ', $days);
            }
        }

        return $values;
    }

    /**
     * The rows with only the columns the v10 table has; a value lost that way is reported once per
     * column (the site adds the field, e.g. in scripts/site-types.php, and imports again).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function onlyColumns(string $module, string $table, Collection $rows): Collection
    {
        $columns = array_flip($this->columnsOf($table));
        $lost = [];

        $rows = $rows->map(function (array $row) use ($columns, &$lost): array {
            foreach (array_diff_key($row, $columns) as $column => $value) {
                if ($value !== null && $value !== '') {
                    $lost[$column] = ($lost[$column] ?? 0) + 1;
                }
            }

            return array_intersect_key($row, $columns);
        });

        foreach ($lost as $column => $count) {
            $this->add('warning', $module, "{$table} has no column {$column}: its value in {$count} record(s) is not imported (add the field to the type).");
        }

        return $rows;
    }

    /**
     * The v4 pages v4-site.php imports as widgets (as_widget: page id => hook): a text block the
     * template includes, kept editable but not reachable as a page of its own.
     *
     * @return list<array<string, mixed>>
     */
    private function pageWidgets(): array
    {
        $rows = [];

        foreach ($this->site->asWidget() as $pageId => $hook) {
            $page = $this->source->objects('pages')->firstWhere('id', $pageId);

            if ($page === null) {
                $this->add('warning', 'widgets', "v4-site.php as_widget: page {$pageId} does not exist.");

                continue;
            }

            $created = V4Source::date($page->date_created) ?? V4Source::date($page->date_modified) ?? '2000-01-01 00:00:00';
            $rows[] = [
                'id' => self::MODULE_PAGE_ID + (int) $pageId,
                'user_id' => $this->targets->owner((int) $page->object_user),
                'language' => $this->source->language(),
                'title' => (string) $page->object_title,
                'slug' => Str::slug((string) $page->object_title),
                'created_at' => $created,
                'updated_at' => V4Source::date($page->date_modified) ?? $created,
                // as its v4 page (a text block the template shows can be published by v4-site.php publish)
                'publish' => (int) ((int) $page->publish === 1 || $this->site->publishes('pages', (int) $pageId)),
                'publish_from' => $created,
                'lead' => null,
                'body' => $this->html($page->object_lead, $page->object_body),
                'linkurl' => null,
                'linktext' => null,
                'hook' => $this->widgetHook((object) ['id' => $pageId, 'object_title' => $page->object_title, 'area' => $hook]),
                'type' => 'text',
            ];
            $this->add('info', 'widgets', "v4 page {$pageId} '{$page->object_title}' imported as widget ".(self::MODULE_PAGE_ID + (int) $pageId)." (hook {$hook}, v4-site.php as_widget).");
        }

        return $rows;
    }

    /**
     * The school locations (V4Source::schoolLocations()) as records of the v10 type of module
     * schoolloc (the demo locations): id = loc_id, the address and coordinates as v4 has them
     * (geo_location manual: the admin does not geocode them again), board_id = the school board,
     * the board's dates. Unique slugs from the name.
     */
    private function schoolLocations(bool $dryRun, bool $fresh): void
    {
        $table = $this->targets->table('schoolloc');
        $locations = $this->source->schoolLocations();

        if ($locations->isEmpty()) {
            return;
        }

        if ($table === null || $this->site->skipsModule('schoolloc')) {
            $this->add($table === null ? 'warning' : 'info', 'schoolloc', "{$locations->count()} school location(s) not imported: ".($table === null ? 'no v10 content type ('.(V4Map::resource('schoolloc') ?? 'no mapping').').' : 'v4-site.php skips the module.'));

            return;
        }

        $boards = $this->source->objects('school')->keyBy('id');
        $kept = $locations->reject(fn (object $l): bool => $this->site->skips('schoolloc', (int) $l->loc_id));
        $slugs = [];
        $rows = collect();

        foreach ($kept as $location) {
            $board = $boards->get($location->object_id);

            // v4 shows a location only through its board (school.php); v10's relation needs one
            if ($board === null || $this->site->skips('school', (int) $board->id)) {
                $this->add('warning', 'schoolloc', "School location {$location->loc_id} '{$location->loc_name}' left out: its school board {$location->object_id} ".($board === null ? 'does not exist' : 'is left out by v4-site.php').' (v4 shows it nowhere).');

                continue;
            }

            $created = V4Source::date($board->date_created) ?? V4Source::date($board->date_modified) ?? '2000-01-01 00:00:00';
            $slug = Str::slug((string) $location->loc_name) ?: 'locatie';
            $slug = isset($slugs[$slug]) ? "{$slug}-{$location->loc_id}" : $slug;
            $slugs[$slug] = true;

            $rows->push($this->rewritten([
                'id' => (int) $location->loc_id,
                'user_id' => $this->targets->owner((int) $board->object_user),
                'language' => $this->source->language(),
                'title' => trim((string) $location->loc_name),
                'slug' => $slug,
                'created_at' => $created,
                'updated_at' => V4Source::date($board->date_modified) ?? $created,
                'publish' => (int) ((int) $location->publish === 1 && ((int) $board->publish === 1 || $this->site->publishes('school', (int) $board->id))),
                'publish_from' => $created,
                'lead' => null,
                'body' => V4Source::isEmpty($location->description) ? null : (string) $location->description,
                'geo_location' => 'manual',
                'geo_address' => $this->text($location->address),
                'geo_pcode' => $this->text($location->pcode),
                'geo_city' => $this->text($location->city),
                'geo_country' => $this->text($location->country),
                // as the decimal columns store them (8 places), so a rerun changes nothing
                'geo_latitude' => V4Source::isEmpty($location->latitude) ? null : sprintf('%.8f', (float) $location->latitude),
                'geo_longitude' => V4Source::isEmpty($location->longitude) ? null : sprintf('%.8f', (float) $location->longitude),
                'email' => $this->text($location->email),
                'url' => $this->text($location->url),
                'schooltype' => $this->text($location->schooltype),
                'board_id' => (int) $board->id,
            ]));
        }

        if ($kept->count() < $locations->count()) {
            $this->add('info', 'schoolloc', ($locations->count() - $kept->count()).' school location(s) left out by v4-site.php.');
        }

        $this->sync('schoolloc', $table, ['id'], $this->onlyColumns('schoolloc', $table, $rows), $dryRun, $fresh);
    }

    /**
     * The v10 module pages (the intro and SEO page of an index or form, FrontObjectRepository::
     * getModulePageBySlug()) of the v4 menu items that link a module with a v10 type: id
     * MODULE_PAGE_ID + the v4 menu item id, so they are stable and apart from the v4 page ids.
     * v10 would create them on the first visit; imported, they can carry the v4 menu item SEO.
     * A form's module page gets the text v4 shows above the form (formText()).
     *
     * @return list<array<string, mixed>>
     */
    private function modulePages(): array
    {
        $rows = [];
        $seen = [];
        // a stable date (a rerun changes nothing): the newest v4 page change
        $now = $this->source->objects('pages')->map(fn (object $o): ?string => V4Source::date($o->date_modified))->filter()->max()
            ?? '2000-01-01 00:00:00';

        foreach ($this->source->menuItems()->where('class', 'module') as $item) {
            $module = $this->source->moduleName((int) $item->module_id);
            $resource = $module === null ? null : V4Map::resource($module);

            // a module item the site imports as a page of its own (v4-site.php 'as_page')
            if ($this->site->asPage((int) $item->id)) {
                $rows[] = [
                    'id' => self::MODULE_PAGE_ID + (int) $item->id,
                    'user_id' => $this->targets->fallbackOwner(),
                    'language' => $this->source->language(),
                    'title' => (string) $item->title,
                    // v4 keeps the menu item's slug in url (slug is empty)
                    'slug' => (string) (V4Source::isEmpty($item->url ?? null) ? $item->slug : $item->url),
                    'slug_lock' => 0,
                    'cgroup' => 'page',
                    'body' => '',
                    'template' => 'standard',
                    'ishome' => 0,
                    'position' => 0,
                    'menuroute' => null,
                    'publish' => (int) $item->publish,
                    'publish_from' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $this->add('info', 'pages', "v4 menu item {$item->id} '{$item->title}' (module ".($module ?? $item->module_id).') imported as page '.(self::MODULE_PAGE_ID + (int) $item->id).' (v4-site.php as_page); the theme fills its text.');

                continue;
            }

            if ($resource === null || $module === 'pages' || $this->targets->entity($module) === null) {
                continue;
            }

            $method = V4Map::isForm($module) ? 'form' : 'index';
            $slug = "{$resource}-{$method}-module-{$this->source->language()}";

            if (isset($seen[$slug])) {
                continue;
            }

            $seen[$slug] = true;
            $textPage = $this->site->moduleText((int) $item->id);
            $text = $textPage === null ? null : $this->source->objects('pages')->firstWhere('id', $textPage);

            if ($textPage !== null) {
                $this->add($text === null ? 'warning' : 'info', 'pages', $text === null
                    ? "v4-site.php module_text: page {$textPage} does not exist."
                    : "v4 page {$textPage} '{$text->object_title}' is the text of module page ".(self::MODULE_PAGE_ID + (int) $item->id).' (v4-site.php module_text).');
            }

            $rows[] = [
                'id' => self::MODULE_PAGE_ID + (int) $item->id,
                'user_id' => $this->targets->fallbackOwner(),
                'language' => $this->source->language(),
                'title' => ucfirst($resource).' '.ucfirst($method).' Module Page',
                'slug' => $slug,
                'slug_lock' => 1,
                'cgroup' => 'module',
                'body' => $method === 'form' ? ($this->formText() ?? '') : ($text === null ? '' : ($this->html($text->object_lead, $text->object_body) ?? '')),
                'template' => 'standard',
                'ishome' => 0,
                'position' => 0,
                'menuroute' => '',
                'publish' => 1,
                'publish_from' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }

    /**
     * The text with its v4 URLs as the urls step rewrites them, so a rerun after the urls step
     * leaves the text as it is (on the first run, without redirects, the urls step does the rest).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function rewritten(array $row): array
    {
        $this->rewriter ??= new V4UrlRewriter($this->source, $this->targets);
        $this->rewriter->load();

        foreach (['lead', 'body', 'caption'] as $column) {
            if (isset($row[$column]) && is_string($row[$column]) && $row[$column] !== '') {
                // what the urls step settled; no file is copied, nothing is reported
                $row[$column] = $this->rewriter->rewrite($row[$column], '', true, settled: true);
            }
        }

        if (isset($row['linkurl']) && is_string($row['linkurl']) && $row['linkurl'] !== '') {
            $row['linkurl'] = $this->rewriter->rewriteUrl($row['linkurl'], '', true, settled: true);
        }

        return $row;
    }

    /**
     * A stable date for a record without dates (v4 zero dates), so a rerun changes nothing:
     * its oldest media date, else 2000-01-01 (reported).
     */
    private function fallbackDate(string $module, object $o): string
    {
        $date = $this->source->media($module)->where('object_id', $o->id)
            ->map(fn (object $m): ?string => V4Source::date($m->media_date))->filter()->min() ?? '2000-01-01 00:00:00';
        $this->add('info', $module, "v4 record {$o->id} '{$o->object_title}' has no date; imported with {$date}.");

        return $date;
    }

    /**
     * The text v4 shows on the form page: the lead and body of the page with slug
     * FORM_TEXT_PAGE (also when it is unpublished), or null.
     */
    private function formText(): ?string
    {
        $page = $this->source->objects('pages')->firstWhere('object_slug', self::FORM_TEXT_PAGE);

        return $page === null ? null : $this->html($page->object_lead, $page->object_body);
    }

    /**
     * The v4 slug, made a plain slug when v4 has capitals, spaces or a trailing dash (reported).
     */
    private function slug(string $module, object $o): string
    {
        $slug = (string) $o->object_slug;
        $plain = Str::slug($slug);

        // events get their own unique slugs (eventSlugs(), reported there)
        if ($plain !== $slug && $module !== 'events') {
            $this->add('warning', $module, "v4 record {$o->id}: slug '{$slug}' imported as '{$plain}' (the redirect uses the v4 slug).");
        }

        return $plain === '' ? Str::slug((string) $o->object_title) : $plain;
    }

    /**
     * A v4 lead as HTML. v4 kept the lead as plain text (a textarea) and printed it as it is, so
     * its line breaks showed as spaces; the v10 admin's rich editor drops them without a space on
     * the first save (swvzofriesland.nl: "zetten.Via"). A plain-text lead becomes one paragraph
     * with its whitespace collapsed; a lead with markup stays as it is.
     */
    private function lead(mixed $lead): ?string
    {
        if (V4Source::isEmpty($lead)) {
            return null;
        }

        $lead = (string) $lead;
        if (preg_match('~</?[a-z][^>]*>~i', $lead) === 1) {
            return $lead;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', $lead));

        return $text === '' ? null : '<p>'.$text.'</p>';
    }

    private function html(mixed ...$texts): ?string
    {
        $parts = array_filter($texts, fn ($part): bool => ! V4Source::isEmpty($part) && trim(strip_tags((string) $part)) !== '');

        return $parts === [] ? null : self::columns(implode("\n", array_map('strval', $parts)));
    }

    /**
     * Unique slugs for the events: {v4 slug without a trailing -N}-{start date}, -{id} added when
     * that still repeats (v4 reuses slugs such as emmen-1 for every date in a town).
     *
     * @param  Collection<int, object>  $events
     * @return array<int, string>
     */
    private function eventSlugs(Collection $events): array
    {
        $slugs = $events->mapWithKeys(function (object $o): array {
            $base = preg_replace('/-\d+$/', '', Str::slug((string) $o->object_slug)) ?: Str::slug((string) $o->object_title) ?: 'event';
            $date = V4Source::date($o->startdate ?? null);

            return [(int) $o->id => $date === null ? $base : $base.'-'.substr($date, 0, 10)];
        });

        $repeated = $slugs->countBy()->filter(fn (int $n): bool => $n > 1);
        $slugs = $slugs->map(fn (string $slug, int $id): string => $repeated->has($slug) ? "{$slug}-{$id}" : $slug);
        $changed = $events->filter(fn (object $o): bool => $slugs[(int) $o->id] !== (string) $o->object_slug)->count();

        $this->add('info', 'events', "{$changed} event slug(s) made unique as {slug}-{start date} (v4 reuses slugs; events have no v4 page, so no redirects).");

        return $slugs->all();
    }

    /**
     * The text with a player for every v4 attachment of the record to an audio file (news →
     * a track), after the body as v4 shows them. The file is where the media import puts the
     * tracks of its record: {resource slug}/file/{v4 file} on the type's file disk.
     */
    private function withPlayers(string $module, object $o, ?string $body): ?string
    {
        $moduleId = $this->source->moduleId($module);
        $players = [];

        // attachments of a whole record are related items (V4RelatedImporter), not players
        foreach ($this->source->attachments()->where('module_id', $moduleId)->where('object_id', $o->id)->filter(fn (object $a): bool => V4Source::hasAttachedFile($a)) as $attachment) {
            $target = $this->source->moduleName((int) $attachment->att_module_id);
            $entity = $target === null ? null : $this->targets->entity($target);
            $media = $this->source->media((string) $target)->firstWhere('media_id', (int) $attachment->att_media_id);

            if ($entity === null || $media === null || $media->filetype !== 'doc') {
                $this->add('warning', $module, "v4 record {$o->id}: attachment {$attachment->att_id} (".($target ?? "module {$attachment->att_module_id}").') has no file v10 imports; left out.');

                continue;
            }

            $title = e(V4Source::isEmpty($media->caption) ? pathinfo((string) $media->image, PATHINFO_FILENAME) : trim((string) $media->caption));
            $players[] = '<p><strong>'.$title.'</strong><br><audio controls preload="none" src="/storage/'.$entity->resource_slug.'/file/'.e((string) $media->image).'"></audio></p>';
        }

        if ($players === []) {
            return $body;
        }

        $this->add('info', $module, "v4 record {$o->id}: ".count($players).' attached track(s) played in the text.');

        return trim(($body ?? '')."\n".implode("\n", $players));
    }

    private function text(mixed $value): ?string
    {
        return V4Source::isEmpty($value) ? null : trim((string) $value);
    }

    /** @var list<string>|null */
    private ?array $widgetHooks = null;

    /**
     * The v10 hook of a widget: its v4 area when the admin offers it (the widgets type's hook options),
     * else content_bottom (the admin cannot save a widget without a hook).
     */
    private function widgetHook(object $o): string
    {
        $area = trim((string) ($o->area ?? ''));
        $this->widgetHooks ??= json_decode((string) DB::table('lara_resource_entity_custom_fields as f')
            ->join('lara_resource_entities as e', 'e.id', '=', 'f.entity_id')
            ->where('e.resource_slug', 'widgets')->where('f.field_name', 'hook')
            ->value('f.field_options'), true) ?: [];

        if ($area !== '' && ($this->widgetHooks === [] || in_array($area, $this->widgetHooks, true))) {
            return $area;
        }

        $this->add('warning', 'widgets', "v4 widget {$o->id} '{$o->object_title}': area '{$area}' is no v10 hook; set to content_bottom.");

        return 'content_bottom';
    }

    /** The URL of a widget's link, or null ('#' is no link). */
    private function widgetLink(object $o): ?string
    {
        $url = $this->text($o->url ?? null);

        return $url === '#' ? null : $url;
    }

    /**
     * The v4 column shortcodes ([kolom_1van2] … [/kolom_2van2], 2 to 4 columns, as v8's) become the
     * grid of the Filament rich editor (grid-layout, breakpoint md; ColumnShortcodes, as the v8 import),
     * so the columns survive a save in the admin (a Tailwind grid div is unwrapped by the editor; found
     * on autobedrijfvandermeulen.nl staging). The client theme needs the grid-layout CSS (v8 runbook step 14).
     */
    public static function columns(string $html): string
    {
        return ColumnShortcodes::convert($html)[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function slider(object $o): array
    {
        $content = (string) ($o->slider_content ?? 'image_only');
        $text = fn (mixed $value): ?string => V4Source::isEmpty($value) ? null : trim((string) $value);

        if ($content === 'image_content' && ! V4Source::isEmpty($o->slider_caption ?? null)) {
            $this->add('info', 'sliders', "Slider {$o->id}: slider_caption '".Str::limit((string) $o->slider_caption, 40)."' is not shown by v4 for image_content; not imported.");
        }

        $fields = match ($content) {
            'image_content' => ['type' => 'caption', 'caption' => $text($o->shorttext ?? null), 'overlaycolor' => 'black', 'overlaytransp' => '40'],
            'image_caption' => ['type' => 'caption', 'caption' => $text($o->slider_caption ?? null), 'captiontype' => 'block'],
            default => ['type' => 'image'],
        };

        if (! in_array($content, ['image_content', 'image_caption', 'image_only'], true)) {
            $this->add('warning', 'sliders', "Slider {$o->id}: slider_content '{$content}' is unknown; imported as an image slider.");
        }

        return [
            'type' => null, 'caption' => null, 'captiontype' => null, 'overlaycolor' => null, 'overlaytransp' => null,
            ...$fields,
            'url' => $text($o->url ?? null),
            'position' => (int) $o->sort,
        ];
    }

    /**
     * The v10 gallery type as v4 shows albums: the overview newest first (v4 sorts on
     * date_created desc, the import sets publish_from to it), and room for the largest album
     * (media_max_gallery, rounded up to ten).
     */
    private function galleryType(bool $dryRun): void
    {
        $entity = $this->targets->entity('gallery');

        if ($entity === null || $this->source->objects('gallery')->isEmpty()) {
            return;
        }

        $largest = (int) $this->source->media('gallery')->countBy('object_id')->max();
        $wanted = [
            'sort_primary_field' => 'publish_from',
            'sort_primary_order' => 'desc',
            'media_max_gallery' => max((int) $entity->media_max_gallery, (int) (ceil($largest / 10) * 10)),
        ];
        $changed = array_filter($wanted, fn ($value, string $column): bool => (string) $entity->{$column} !== (string) $value, ARRAY_FILTER_USE_BOTH);

        if ($changed === []) {
            $this->add('same', 'gallery', "Gallery type: sorted on publish_from desc, holds {$entity->media_max_gallery} photos (largest album {$largest}).");

            return;
        }

        $this->add('update', 'gallery', 'Gallery type '.($dryRun ? 'would be' : 'is').' set to '
            .collect($changed)->map(fn ($value, string $column): string => "{$column} = {$value} (was {$entity->{$column}})")->implode(', ')
            ." (largest album {$largest} photos).");

        if (! $dryRun) {
            DB::table('lara_resource_entities')->where('id', $entity->id)->update($changed);
        }
    }
}

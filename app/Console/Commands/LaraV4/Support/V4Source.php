<?php

namespace App\Console\Commands\LaraV4\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read access to the database of a plain-PHP CMS v4.9 site (the lara_v4 connection).
 *
 * v4 keeps its content per language in lara_{language}_* tables (one module table
 * with a _meta table beside it, keyed by object_id) and its configuration in
 * lara_system_* tables. Modules are rows of lara_system_modules; the media of every
 * module share one table (lara_{language}_media, by module_id and object_id) and
 * live on disk in {media_path}/{module}/{language}/{file}.
 *
 * Older v4 databases (run by the same 4.9.00 code) differ: another table prefix
 * (DBPREFIX, e.g. next_), no widget/app/slug_lock, cat_text, image_alt/image_title or
 * sortincat columns, and obj2layout (a layout id) instead of object2layout (key/value).
 * The readers here hide that: a missing column reads as null.
 */
class V4Source
{
    /**
     * Columns an older v4 schema lacks, per table name (without prefix and language):
     * read as null when absent.
     */
    private const OPTIONAL_COLUMNS = [
        'objects' => ['widget', 'app', 'slug_lock'],
        'categories' => ['cat_text'],
        'media' => ['image_alt', 'image_title'],
        'attachments' => ['att_media_id'],
    ];

    /** @var array<string, list<string>> */
    private array $columnCache = [];

    /** @var array<string, bool> */
    private array $tableCache = [];

    public function prefix(): string
    {
        return (string) config('v4-migration.table_prefix', 'lara_');
    }

    public function connection(): Connection
    {
        return DB::connection(config('v4-migration.connection'));
    }

    public function language(): string
    {
        return (string) config('v4-migration.language', 'nl');
    }

    /**
     * A per-language table, e.g. lara_nl_gallery, lara_nl_menu, lara_nl_media.
     */
    public function contentTable(string $name): string
    {
        return $this->prefix().$this->language().'_'.$name;
    }

    /**
     * A system table, e.g. lara_system_modules, lara_system_settings.
     */
    public function systemTable(string $name): string
    {
        return $this->prefix().'system_'.$name;
    }

    /**
     * Every v4 module by id (module_name, friendly_name, module_type).
     *
     * @return Collection<int, object>
     */
    public function modules(): Collection
    {
        return $this->connection()->table($this->systemTable('modules'))->orderBy('id')->get()->keyBy('id');
    }

    public function moduleId(string $module): ?int
    {
        $id = $this->modules()->firstWhere('module_name', $module)?->id;

        return $id === null ? null : (int) $id;
    }

    public function moduleName(int $moduleId): ?string
    {
        return $this->modules()->get($moduleId)?->module_name;
    }

    /**
     * The object table of a content module (lara_nl_gallery), or null when the module
     * keeps no objects or the table does not exist.
     */
    public function objectTable(string $module): ?string
    {
        $table = V4Map::objectTable($module);

        return $table !== null && $this->hasTable($this->contentTable($table)) ? $this->contentTable($table) : null;
    }

    /**
     * The objects of a content module, ordered by id, each with the columns of its _meta
     * row merged in (meta_id and object_id left out). Empty when the module has no table.
     *
     * @return Collection<int, object>
     */
    public function objects(string $module): Collection
    {
        $table = $this->objectTable($module);

        if ($table === null) {
            return collect();
        }

        $meta = $this->hasTable("{$table}_meta")
            ? $this->connection()->table("{$table}_meta")->orderBy('meta_id')->get()->keyBy('object_id')
            : collect();

        return $this->connection()->table($table)->orderBy('id')->get()
            ->map(function (object $row) use ($meta): object {
                $extra = (array) ($meta->get($row->id) ?? []);
                unset($extra['meta_id'], $extra['object_id']);

                return $this->withColumns((object) [...$extra, ...(array) $row], 'objects');
            })
            ->values();
    }

    /**
     * The categories of a module, ordered by sort and id.
     *
     * @return Collection<int, object>
     */
    public function categories(string $module): Collection
    {
        $moduleId = $this->moduleId($module);

        return $moduleId === null ? collect() : $this->connection()->table($this->contentTable('categories'))
            ->where('module_id', $moduleId)
            ->orderBy('sort')->orderBy('cat_id')
            ->get()
            ->map(fn (object $row): object => $this->withColumns($row, 'categories'));
    }

    /**
     * The category ids of every object of a module: [object_id => [cat_id, ...]].
     * Links to a category of another module are left out.
     *
     * @return array<int, list<int>>
     */
    public function objectCategories(string $module): array
    {
        $categoryIds = $this->categories($module)->pluck('cat_id')->map(fn ($id): int => (int) $id)->all();

        $links = [];
        $table = $this->contentTable('obj2cat');
        $query = $this->connection()->table($table)
            ->where('module_id', $this->moduleId($module) ?? 0)
            ->orderBy('object_id');
        if ($this->hasColumn($table, 'sortincat')) {
            $query->orderBy('sortincat');
        }

        foreach ($query->orderBy('o2c_id')->get() as $link) {
            if (in_array((int) $link->cat_id, $categoryIds, true)) {
                $links[(int) $link->object_id][] = (int) $link->cat_id;
            }
        }

        return array_map(fn (array $ids): array => array_values(array_unique($ids)), $links);
    }

    /**
     * The media rows of a module, ordered by object and media id.
     *
     * @return Collection<int, object>
     */
    public function media(string $module): Collection
    {
        return $this->connection()->table($this->contentTable('media'))
            ->where('module_id', $this->moduleId($module) ?? 0)
            ->orderBy('object_id')->orderBy('media_id')
            ->get()
            ->map(fn (object $row): object => $this->withColumns($row, 'media'));
    }

    /**
     * The attachments of one module's records to another module's record (news → audio on
     * erwinnyhoff.nl): module_id, object_id, att_module_id, att_object_id and, in the older
     * schema, att_media_id (one file of that record; null in the v4.9 schema).
     *
     * @return Collection<int, object>
     */
    public function attachments(): Collection
    {
        $table = $this->contentTable('attachments');

        return ! $this->hasTable($table) ? collect() : $this->connection()->table($table)->orderBy('att_id')->get()
            ->map(fn (object $row): object => $this->withColumns($row, 'attachments'));
    }

    /**
     * The school locations (swvzofriesland.nl, school_location: loc_id, object_id = the school
     * board, loc_name, address, pcode, city, country, latitude, longitude, email, url, description,
     * schooltype, publish), ordered by board and loc_id. Empty without the table.
     *
     * @return Collection<int, object>
     */
    public function schoolLocations(): Collection
    {
        $table = $this->contentTable(V4Map::CHILD_TABLES['schoolloc']);

        return ! $this->hasTable($table) ? collect() : $this->connection()->table($table)->orderBy('object_id')->orderBy('loc_id')->get();
    }

    /**
     * Whether an attachment is one file of the attached record (att_media_id; 0 or null: the
     * record itself, a related item).
     */
    public static function hasAttachedFile(object $attachment): bool
    {
        return (int) ($attachment->att_media_id ?? 0) > 0;
    }

    /**
     * The layout rows (module_id, object_id, layout_key, layout_value). v4.9 schema:
     * object2layout as is; older schema: obj2layout with a layout id, named by
     * system_layouts (layout_key "layout").
     *
     * @return Collection<int, object>
     */
    public function layoutRows(): Collection
    {
        if ($this->hasTable($table = $this->contentTable('object2layout'))) {
            return $this->connection()->table($table)->orderBy('id')->get();
        }

        if (! $this->hasTable($table = $this->contentTable('obj2layout'))) {
            return collect();
        }

        $names = $this->hasTable($this->systemTable('layouts'))
            ? $this->connection()->table($this->systemTable('layouts'))->pluck('layout_name', 'id')
            : collect();

        return $this->connection()->table($table)->orderBy('o2l_id')->get()
            ->map(fn (object $row): object => (object) [
                'module_id' => $row->module_id,
                'object_id' => $row->object_id,
                'layout_key' => 'layout',
                'layout_value' => (string) ($names[$row->layout_id] ?? "layout {$row->layout_id}"),
            ]);
    }

    /**
     * The name of the layout table this schema has (object2layout or obj2layout), or null.
     */
    public function layoutTable(): ?string
    {
        foreach (['object2layout', 'obj2layout'] as $name) {
            if ($this->hasTable($this->contentTable($name))) {
                return $this->contentTable($name);
            }
        }

        return null;
    }

    /**
     * The file of a media row: {media_path}/{module}/{language}/{file}, or null when it
     * does not exist.
     */
    public function mediaFile(string $module, string $filename): ?string
    {
        // a file name, never a path (v4 names may contain dots: 21214_1..voorkant-flyer.jpg)
        if (self::isEmpty($filename) || str_contains($filename, '/') || str_contains($filename, '\\') || $filename === '..') {
            return null;
        }

        $path = rtrim((string) config('v4-migration.media_path'), '/')."/{$module}/{$this->language()}/{$filename}";

        return is_file($path) ? $path : null;
    }

    /**
     * The modules the site uses: those with records or with a menu item (published or not:
     * v4 serves an unpublished menu item's URL, it only hides it from the navigation).
     *
     * @return list<string>
     */
    public function usedModules(): array
    {
        $linked = $this->menuItems()->where('class', 'module')->pluck('module_id')
            ->map(fn ($id): ?string => $this->moduleName((int) $id))
            ->filter()
            ->all();

        $withRecords = array_filter(V4Map::objectModules(), fn (string $module): bool => $this->objectTable($module) !== null
            && $this->connection()->table($this->objectTable($module))->exists());

        // child rows without an object table (school_location): their module is used when they exist
        $withRows = array_keys(array_filter(V4Map::CHILD_TABLES, fn (string $table): bool => $this->hasTable($this->contentTable($table))
            && $this->connection()->table($this->contentTable($table))->exists()));

        return array_values(array_unique([...$withRecords, ...$linked, ...$withRows]));
    }

    /**
     * Every menu item, ordered by group, parent and position.
     *
     * @return Collection<int, object>
     */
    public function menuItems(): Collection
    {
        return $this->connection()->table($this->contentTable('menu'))
            ->orderBy('group_id')->orderBy('parent_id')->orderBy('position')->orderBy('id')
            ->get();
    }

    /**
     * The system settings, [object_title => object_value], published ones only.
     *
     * @return array<string, string>
     */
    public function settings(): array
    {
        return $this->connection()->table($this->systemTable('settings'))
            ->where('publish', 1)
            ->orderBy('sort')
            ->pluck('object_value', 'object_title')
            ->map(fn ($value): string => (string) $value)
            ->all();
    }

    /**
     * v4 stores "no value" as an empty string or a zero date, next to real NULLs.
     */
    public static function isEmpty(mixed $value): bool
    {
        return $value === null
            || (is_string($value) && in_array(trim($value), ['', '0000-00-00', '0000-00-00 00:00:00'], true));
    }

    /**
     * v4 fills a media caption with the file name (without media id and extension) on upload;
     * only a different text was typed by an editor.
     */
    public static function isRealCaption(object $media): bool
    {
        $caption = trim((string) $media->caption);
        $name = preg_replace('/^\d+_/', '', pathinfo((string) $media->image, PATHINFO_FILENAME));

        return $caption !== '' && $caption !== $name && ! preg_match('/^\d+$/', $caption);
    }

    /**
     * A v4 date (Amsterdam time, as stored) or null for an empty or zero date.
     */
    public static function date(mixed $value): ?string
    {
        return self::isEmpty($value) ? null : (string) $value;
    }

    public function hasTable(string $table): bool
    {
        return $this->tableCache[$table] ??= $this->connection()->getSchemaBuilder()->hasTable($table);
    }

    /**
     * @return list<string>
     */
    public function columns(string $table): array
    {
        return $this->columnCache[$table] ??= $this->connection()->getSchemaBuilder()->getColumnListing($table);
    }

    public function hasColumn(string $table, string $column): bool
    {
        return in_array($column, $this->columns($table), true);
    }

    /**
     * The row with every optional column of its kind that an older schema lacks, as null.
     */
    private function withColumns(object $row, string $kind): object
    {
        foreach (self::OPTIONAL_COLUMNS[$kind] as $column) {
            if (! property_exists($row, $column)) {
                $row->{$column} = null;
            }
        }

        return $row;
    }
}

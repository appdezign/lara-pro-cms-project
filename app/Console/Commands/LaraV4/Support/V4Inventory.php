<?php

namespace App\Console\Commands\LaraV4\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Describes a CMS v4.9 source site before it is migrated: modules, records, albums,
 * categories, menu, media, SEO, settings, users and other data, with findings last.
 * Read-only.
 */
class V4Inventory
{
    /** v10 gallery limit (lara_resource_entities.media_max_gallery of the standard gallery type). */
    public const GALLERY_MAX_IMAGES = 100;

    /** Modules with at most this many records are listed record by record. */
    private const LIST_LIMIT = 30;

    /** @var list<string> */
    private array $findings = [];

    /** @var array<string, Collection<int, object>> */
    private array $objects = [];

    public function __construct(private readonly V4Source $source) {}

    /**
     * Every section of the inventory, with the findings last.
     *
     * @return list<array{title: string, headers: list<string>, rows: list<list<string|int>>}>
     */
    public function sections(): array
    {
        $this->findings = [];
        $this->objects = [];

        $sections = [
            $this->modules(),
            $this->records(),
            $this->albums(),
            $this->categories(),
            $this->menu(),
            $this->media(),
            $this->seo(),
            $this->links(),
            $this->settings(),
            $this->users(),
            $this->otherData(),
        ];

        $sections[] = [
            'title' => 'Findings (no v10 mapping, data to decide on, or inconsistent v4 data)',
            'headers' => ['#', 'Finding'],
            'rows' => $this->findings === []
                ? [['', 'none']]
                : array_map(fn (string $finding, int $i): array => [$i + 1, $finding], $this->findings, array_keys($this->findings)),
        ];

        return $sections;
    }

    /**
     * @return list<string>
     */
    public function findings(): array
    {
        return $this->findings;
    }

    /**
     * @return Collection<int, object>
     */
    private function objects(string $module): Collection
    {
        return $this->objects[$module] ??= $this->source->objects($module);
    }

    private function modules(): array
    {
        $menu = $this->source->menuItems()->countBy('module_id');
        $media = $this->source->connection()->table($this->source->contentTable('media'))
            ->selectRaw('module_id, count(*) as n')->groupBy('module_id')->pluck('n', 'module_id');

        $rows = [];
        foreach ($this->source->modules() as $module) {
            $name = $module->module_name;
            $objects = $this->objects($name);
            $published = $objects->where('publish', 1)->count();
            $kind = V4Map::isContentModule($name) ? 'content' : (V4Map::isSystemModule($name) ? 'system' : 'unknown');
            $resource = V4Map::resource($name);

            $rows[] = [
                $name, $module->friendly_name, $kind,
                $resource === null ? '-' : $resource.' ('.V4Map::kind($name).')',
                $objects->count(), $published, (int) ($media[$module->id] ?? 0), (int) ($menu[$module->id] ?? 0),
            ];

            if ($kind === 'unknown') {
                $this->findings[] = "Module '{$name}' is not in V4Map (neither content nor system).";
            } elseif (isset(V4Map::UNUSED_MODULES[$name]) && $objects->isNotEmpty()) {
                $this->findings[] = "Module '{$name}' has {$objects->count()} record(s) ({$published} published), not imported: ".V4Map::UNUSED_MODULES[$name].'.';
            } elseif (V4Map::kind($name) === V4Map::KIND_SITE && $objects->isNotEmpty()) {
                $this->findings[] = "Module '{$name}' has {$objects->count()} record(s) ({$published} published) for the site type '{$resource}': build it in the site before the import.";
            } elseif (V4Map::kind($name) === V4Map::KIND_SITE_FORM && (int) ($menu[$module->id] ?? 0) > 0) {
                $this->findings[] = "Module '{$name}' has ".(int) $menu[$module->id]." menu item(s) for the site form '{$resource}': build it in the site before the import.";
            } elseif ($kind === 'content' && $resource === null && $objects->isNotEmpty()) {
                $this->findings[] = "Module '{$name}' has {$objects->count()} record(s) ({$published} published) but no v10 content type in V4Map.";
            }
        }

        return [
            'title' => 'Modules',
            'headers' => ['Module', 'Name', 'Kind', 'v10', 'Records', 'Published', 'Media rows', 'Menu items'],
            'rows' => $rows,
        ];
    }

    private function records(): array
    {
        $mediaCount = fn (string $module): Collection => $this->source->media($module)->countBy('object_id');

        $rows = [];
        foreach (V4Map::objectModules() as $module) {
            $objects = $this->objects($module);
            if ($objects->isEmpty() || $objects->count() > self::LIST_LIMIT) {
                continue;
            }

            $media = $mediaCount($module);
            foreach ($objects as $object) {
                $text = trim(strip_tags((string) $object->object_lead.' '.$object->object_body));
                $rows[] = [
                    $module, $object->id, $object->object_slug, Str::limit((string) $object->object_title, 40),
                    $object->publish ? 'yes' : 'no', mb_strlen($text), (int) ($media[$object->id] ?? 0),
                    Str::limit($this->extraColumns($object), 60),
                ];

                if ($object->publish && Str::contains(Str::lower($text.' '.$object->object_title), 'lorem ipsum')) {
                    $this->findings[] = "{$module} {$object->id} '{$object->object_title}' is published placeholder text (Lorem ipsum).";
                }
                if ($module === 'pages' && $text === '' && $object->publish) {
                    $this->findings[] = "Page {$object->id} '{$object->object_title}' ({$object->object_slug}) is published without text.";
                }
            }
        }

        foreach (V4Map::objectModules() as $module) {
            $this->checkSlugs($module, $this->objects($module));
        }

        return [
            'title' => 'Records (modules with at most '.self::LIST_LIMIT.')',
            'headers' => ['Module', 'Id', 'Slug', 'Title', 'Published', 'Text length', 'Media', 'Meta'],
            'rows' => $rows,
        ];
    }

    /**
     * The non-empty columns of the _meta row, as "column=value".
     */
    private function extraColumns(object $object): string
    {
        $base = ['id', 'object_user', 'object_slug', 'object_title', 'object_lead', 'object_body', 'date_created',
            'date_modified', 'widget', 'app', 'sort', 'publish', 'slug_lock', 'user_lock'];

        return collect((array) $object)
            ->except($base)
            ->reject(fn ($value): bool => V4Source::isEmpty($value))
            ->map(fn ($value, $key): string => "{$key}=".Str::limit(strip_tags((string) $value), 20))
            ->implode(', ');
    }

    /**
     * @param  Collection<int, object>  $objects
     */
    private function checkSlugs(string $module, Collection $objects): void
    {
        foreach ($objects->groupBy('object_slug')->filter(fn (Collection $group): bool => $group->count() > 1) as $slug => $group) {
            $this->findings[] = "{$module}: slug '{$slug}' is used by ".$group->count().' records ('.$group->pluck('id')->implode(', ').').';
        }

        $odd = $objects->filter(fn (object $o): bool => (string) $o->object_slug !== Str::slug((string) $o->object_slug));
        if ($odd->isNotEmpty()) {
            $this->findings[] = "{$module}: ".$odd->count().' slug(s) that are not plain slugs (capitals, spaces or other characters): '
                .$odd->take(5)->map(fn (object $o): string => "{$o->id} '{$o->object_slug}'")->implode(', ').'.';
        }
    }

    private function albums(): array
    {
        $albums = $this->objects('gallery');
        if ($albums->isEmpty()) {
            return ['title' => 'Albums (gallery)', 'headers' => ['What', 'Count'], 'rows' => [['albums', 0]]];
        }

        $media = $this->source->media('gallery')->groupBy('object_id');
        $photos = $albums->map(fn (object $a): int => $media->get($a->id)?->count() ?? 0);
        $featured = $albums->map(fn (object $a): int => $media->get($a->id)?->where('featured', 1)->count() ?? 0);
        $tooMany = $albums->filter(fn (object $a): bool => ($media->get($a->id)?->count() ?? 0) > self::GALLERY_MAX_IMAGES);
        $withText = $albums->filter(fn (object $a): bool => trim(strip_tags((string) $a->object_lead.(string) $a->object_body)) !== '');
        $captions = $this->source->media('gallery')->filter(fn (object $m): bool => V4Source::isRealCaption($m));

        $rows = [
            ['albums', $albums->count()],
            ['published', $albums->where('publish', 1)->count()],
            ['sorted newest first (DESC)', $albums->where('sortalbum', 'DESC')->count()],
            ['sorted oldest first (ASC)', $albums->where('sortalbum', 'ASC')->count()],
            ['other or no sort order', $albums->reject(fn (object $a): bool => in_array($a->sortalbum ?? null, ['ASC', 'DESC'], true))->count()],
            ['with a lead or body text', $withText->count()],
            ['photos', $photos->sum()],
            ['photos per album (min / max)', $photos->min().' / '.$photos->max()],
            ['albums without photos', $photos->filter(fn (int $n): bool => $n === 0)->count()],
            ['albums without featured photo (with photos)', $albums->filter(fn (object $a, int $i): bool => $photos[$i] > 0 && $featured[$i] === 0)->count()],
            ['albums with more than one featured photo', $featured->filter(fn (int $n): bool => $n > 1)->count()],
            ['albums with more than '.self::GALLERY_MAX_IMAGES.' photos', $tooMany->count()],
            ['albums with a zero date_created', $albums->filter(fn (object $a): bool => V4Source::date($a->date_created) === null)->count()],
            ['photos with a caption that is not the file name', $captions->count()],
            ['photos with alt text', $this->source->media('gallery')->reject(fn (object $m): bool => V4Source::isEmpty($m->image_alt))->count()],
        ];

        foreach ($tooMany as $album) {
            $this->findings[] = "Album {$album->id} '{$album->object_title}' has ".$media->get($album->id)->count()
                .' photos; the v10 gallery holds '.self::GALLERY_MAX_IMAGES.'.';
        }

        return ['title' => 'Albums (gallery)', 'headers' => ['What', 'Count'], 'rows' => $rows];
    }

    private function categories(): array
    {
        $rows = [];
        foreach ($this->source->modules() as $module) {
            $categories = $this->source->categories($module->module_name);
            if ($categories->isEmpty()) {
                continue;
            }

            $links = $this->source->objectCategories($module->module_name);
            $objects = $this->objects($module->module_name)->keyBy('id');
            foreach ($categories as $category) {
                $members = collect($links)->filter(fn (array $ids): bool => in_array((int) $category->cat_id, $ids, true))->keys();
                $published = $members->filter(fn ($id): bool => (bool) ($objects->get($id)?->publish));
                $rows[] = [
                    $module->module_name, $category->cat_id, $category->cat_name, $category->cat_slug,
                    (int) $category->parent_id ?: '-', $category->publish ? 'yes' : 'no', $members->count(), $published->count(),
                ];

                if ($members->isEmpty() && $objects->isNotEmpty()) {
                    $this->findings[] = "Category {$category->cat_id} '{$category->cat_name}' ({$module->module_name}) has no records.";
                }
            }

            $multi = collect($links)->filter(fn (array $ids): bool => count($ids) > 1)->count();
            if ($multi > 0 && V4Map::resource($module->module_name) !== null) {
                $rows[] = [$module->module_name, '', "({$multi} records in more than one category)", '', '', '', '', ''];
            }
        }

        return [
            'title' => 'Categories',
            'headers' => ['Module', 'Id', 'Name', 'Slug', 'Parent', 'Published', 'Records', 'Published records'],
            'rows' => $rows,
        ];
    }

    private function menu(): array
    {
        $modules = $this->source->modules();
        $items = $this->source->menuItems();
        $groups = $this->source->connection()->table($this->source->contentTable('menu_group'))->pluck('title', 'id');

        $rows = [];
        foreach ($items as $item) {
            $module = $modules->get($item->module_id)?->module_name;
            $target = match ($item->class) {
                'folder' => '-',
                'pagina' => $this->pageTarget((int) $item->object_id),
                'module' => 'module '.($module ?? $item->module_id),
                default => (string) $item->url,
            };

            $rows[] = [
                $groups[$item->group_id] ?? $item->group_id, $item->id, (int) $item->parent_id ?: '-', $item->title,
                $item->class, $target, $item->full_url, $item->publish ? 'yes' : 'no',
            ];

            if (! in_array($item->class, ['folder', 'pagina', 'module'], true)) {
                $this->findings[] = "Menu item {$item->id} '{$item->title}' has class '{$item->class}', which the menu import does not know.";
            }
            if ($item->publish && $item->class === 'pagina' && ! $this->objects('pages')->where('id', $item->object_id)->where('publish', 1)->count()) {
                $this->findings[] = "Menu item {$item->id} '{$item->title}' is published but links page {$item->object_id}, which is missing or unpublished.";
            }
            if ($item->publish && $item->class === 'module' && $module !== null && V4Map::isContentModule($module) && V4Map::resource($module) === null) {
                $this->findings[] = "Menu item {$item->id} '{$item->title}' is published and links module '{$module}', which has no v10 content type.";
            }
        }

        return [
            'title' => 'Menu',
            'headers' => ['Group', 'Id', 'Parent', 'Title', 'Class', 'Target', 'URL', 'Published'],
            'rows' => $rows,
        ];
    }

    private function pageTarget(int $pageId): string
    {
        $page = $this->objects('pages')->firstWhere('id', $pageId);

        return $page === null ? "page {$pageId} (missing)" : "page {$pageId} {$page->object_slug}";
    }

    private function media(): array
    {
        $root = rtrim((string) config('v4-migration.media_path'), '/');
        $language = $this->source->language();
        $modules = $this->source->modules()->pluck('module_name', 'id');
        $folders = is_dir($root) ? array_map('basename', glob("{$root}/*", GLOB_ONLYDIR) ?: []) : [];

        $rows = [];
        foreach (collect($folders)->merge($this->source->connection()->table($this->source->contentTable('media'))
            ->distinct()->pluck('module_id')->map(fn ($id) => $modules[$id] ?? "module {$id}"))->unique()->sort() as $module) {
            $media = $this->source->media($module);
            $onDisk = collect(glob("{$root}/{$module}/{$language}/*") ?: [])->filter(fn (string $path): bool => is_file($path));
            $names = $onDisk->map(fn (string $path): string => basename($path))->flip();
            $missing = $media->reject(fn (object $m): bool => $names->has((string) $m->image));
            $referenced = $media->pluck('image')->flip();
            $orphans = $onDisk->reject(fn (string $path): bool => $referenced->has(basename($path)));
            $other = collect(glob("{$root}/{$module}/*") ?: [])->reject(fn (string $path): bool => basename($path) === $language);

            $rows[] = [
                $module, $media->count(), $media->where('featured', 1)->count(), $missing->count(), $orphans->count(),
                $this->megabytes($onDisk->sum(fn (string $path): int => (int) filesize($path))),
                $other->map(fn (string $path): string => basename($path))->implode(', ') ?: '-',
            ];

            if ($missing->isNotEmpty()) {
                $this->findings[] = "{$module}: ".$missing->count().' media row(s) without a file: '
                    .$missing->take(10)->map(fn (object $m): string => "{$m->media_id} (object {$m->object_id}) {$m->image}")->implode(', ').'.';
            }
        }

        return [
            'title' => "Media (rows and files in {$root}/{module}/{$language})",
            'headers' => ['Folder', 'Rows', 'Featured', 'Missing files', 'Files without row', 'Size on disk', 'Other entries in folder'],
            'rows' => $rows,
        ];
    }

    private function megabytes(int $bytes): string
    {
        return number_format($bytes / 1048576, 1).' MB';
    }

    private function seo(): array
    {
        $modules = $this->source->modules()->pluck('module_name', 'id');
        $titles = $this->source->connection()->table($this->source->contentTable('object_titles'))->get();

        $rows = [];
        foreach ($titles->groupBy('module_id') as $moduleId => $group) {
            $module = $modules[$moduleId] ?? "module {$moduleId}";
            $ids = $this->objects($module)->pluck('id')->map(fn ($id): int => (int) $id)->flip();
            $orphans = $group->reject(fn (object $row): bool => $ids->has((int) $row->object_id));
            $rows[] = ["object_titles: {$module}", $group->count(), $group->count() - $orphans->count(), $orphans->count()];

            if ($orphans->isNotEmpty()) {
                $this->findings[] = "SEO rows (object_titles) for {$module} records that do not exist: object id(s) "
                    .$orphans->pluck('object_id')->implode(', ').' (left out).';
            }
        }

        $menuIds = $this->source->menuItems()->pluck('id')->map(fn ($id): int => (int) $id)->flip();
        $menuTitles = $this->source->connection()->table($this->source->contentTable('menu_titles'))->get();
        $orphans = $menuTitles->reject(fn (object $row): bool => $menuIds->has((int) $row->menu_id));
        $rows[] = ['menu_titles', $menuTitles->count(), $menuTitles->count() - $orphans->count(), $orphans->count()];

        $layout = $this->source->layoutRows();
        foreach ($layout->groupBy(fn (object $row): string => "{$row->layout_key}={$row->layout_value}") as $value => $group) {
            $rows[] = ["layout {$value}", $group->count(), '', ''];
        }

        return [
            'title' => 'SEO and layout',
            'headers' => ['What', 'Rows', 'For an existing object', 'Without object'],
            'rows' => $rows,
        ];
    }

    private function links(): array
    {
        $hosts = collect((array) config('v4-migration.site_hosts'))->map(fn (string $host): string => preg_quote(Str::after($host, 'www.'), '#'))->implode('|');

        $rows = [];
        foreach (V4Map::objectModules() as $module) {
            $counts = ['html' => 0, 'media' => 0, 'image' => 0, 'absolute' => 0];
            foreach ($this->objects($module) as $object) {
                $text = (string) $object->object_lead.' '.(string) $object->object_body;
                $counts['html'] += preg_match_all('#href="(?:https?://(?:www\.)?(?:'.($hosts ?: 'x^').'))?/[a-z]{2}/[^"]*\.html#i', $text);
                $counts['media'] += preg_match_all('#href="[^"]*/cms/media/#i', $text);
                $counts['image'] += preg_match_all('#src="[^"]*/cms/(media|image)/#i', $text);
                $counts['absolute'] += $hosts === '' ? 0 : preg_match_all('#(href|src)="https?://(?:www\.)?(?:'.$hosts.')#i', $text);
            }

            if (array_sum($counts) > 0) {
                $rows[] = [$module, $counts['html'], $counts['media'], $counts['image'], $counts['absolute']];
            }
        }

        return [
            'title' => 'Links in text (rewritten by rewrite-urls)',
            'headers' => ['Module', 'Links to pages (.html)', 'Links to media files', 'Images (/cms/media, /cms/image)', 'Absolute URLs to the site'],
            'rows' => $rows === [] ? [['none', '', '', '', '']] : $rows,
        ];
    }

    private function settings(): array
    {
        $rows = [];
        foreach ($this->source->connection()->table($this->source->systemTable('settings'))->orderBy('sort')->get() as $setting) {
            $key = $setting->object_title;
            $v10 = V4Map::setting($key);
            $dropped = V4Map::DROPPED_SETTINGS[$key] ?? null;
            $rows[] = [
                $key, Str::limit((string) $setting->object_value, 40), $setting->publish ? 'yes' : 'no',
                $v10 ?? ($dropped !== null ? "dropped: {$dropped}" : '-'),
            ];

            if ($v10 === null && $dropped === null && $setting->publish && ! V4Source::isEmpty($setting->object_value)) {
                $this->findings[] = "Setting '{$key}' ({$setting->friendly_name}) has a value but no v10 mapping.";
            }
        }

        return [
            'title' => 'Settings',
            'headers' => ['v4 key', 'Value', 'Published', 'v10 key'],
            'rows' => $rows,
        ];
    }

    private function users(): array
    {
        $groups = $this->source->connection()->table($this->source->systemTable('usergroups'))->pluck('group_name', 'group_id');

        $rows = $this->source->connection()->table($this->source->systemTable('users'))->orderBy('id')->get()
            ->map(fn (object $user): array => [
                $user->id, $user->username, $user->fullname, $user->email ?: '-', $groups[$user->usergroup] ?? $user->usergroup,
                $user->isadmin ? 'yes' : 'no', $user->isactive ? 'yes' : 'no', V4Source::date($user->lastlogin) ?? '-',
            ])->all();

        if ($rows !== []) {
            $this->findings[] = count($rows).' v4 user(s): decide which get a v10 account (v4 passwords cannot be carried over).';
        }

        return [
            'title' => 'Users',
            'headers' => ['Id', 'Username', 'Name', 'Email', 'Group', 'Admin', 'Active', 'Last login'],
            'rows' => $rows,
        ];
    }

    /**
     * Tables with rows that no section above reads.
     */
    private function otherData(): array
    {
        $read = collect(V4Map::objectModules())
            ->flatMap(fn (string $module): array => [V4Map::objectTable($module), V4Map::objectTable($module).'_meta'])
            ->map(fn (string $table): string => $this->source->contentTable($table))
            ->merge(collect(['categories', 'obj2cat', 'media', 'menu', 'menu_group', 'menu_titles', 'object_titles', 'object2layout', 'obj2layout'])
                ->map(fn (string $table): string => $this->source->contentTable($table)))
            ->merge(collect(['modules', 'settings', 'users', 'usergroups', 'layouts'])->map(fn (string $table): string => $this->source->systemTable($table)))
            ->flip();

        $rows = [];
        $connection = $this->source->connection();
        foreach ($connection->getSchemaBuilder()->getTableListing($connection->getDatabaseName(), false) as $table) {
            if ($read->has($table)) {
                continue;
            }

            $count = $this->source->connection()->table($table)->count();
            if ($count > 0) {
                $rows[] = [$table, $count];
            }
        }

        return [
            'title' => 'Other tables with rows (not imported)',
            'headers' => ['Table', 'Rows'],
            'rows' => $rows === [] ? [['none', '']] : $rows,
        ];
    }
}

<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Imports the v4 main menu (menu group 1 → v10 menu 1), sets the pages' home flag, position
 * and menu route from it (as the v10 Pages list does), and writes the redirects from the
 * v4 URLs.
 *
 * - Items keep their v4 id. folder → parent; pagina → page (pages show view); module → the
 *   module's v10 type: entity (index view) or form (form view). An item of a page or module
 *   that is not imported is left out with the items below it (reported), and a folder with
 *   no imported item below it (v4-site.php as_widget, module_text: Tekstblokken); so are the other
 *   menu groups (v4 "System": search, sitemap, newsletter pages; v10 has its own).
 * - The first top-level page item is the home page (is_home, no route). Slugs are the v4 url
 *   column; routes are the slugs of the item and its parents. Positions 1001… in tree order.
 * - Redirects (301): every imported item's v4 URL (full_url, /nl/….html) → its v10 URL; the
 *   v4 URLs of the published records below a module item ({item}/{v4 slug}.html) → their v10
 *   detail URL, when it differs (a changed slug or item URL; v10 adds .html only for a type
 *   with tags, routes/web.php: {route}/{slug}.html, else {route}/{slug}; not for the
 *   modules v4-site.php marks list_only); plus the redirects of v4-site.php. An unpublished item redirects to its
 *   nearest published parent (v4 served it, v10 does not), or the home page; an item
 *   v4-site.php hides keeps its own route (reachable, out of the navigation).
 *
 * - The site's own items (v4-site.php menu_items, e.g. an unpublished item that gives a v10
 *   form its routes) are added as the last children of the item with their parent route.
 *
 * Route names are rebuilt afterwards by lara:menu:refresh-routenames (lara:v4:import does).
 * Rerunnable: only rows that differ are written; with $fresh, v10 rows v4 does not have are removed.
 */
class V4MenuImporter
{
    use ReportsLines;
    use SyncsRows;

    private const MAIN_GROUP = 1;

    private const MAIN_MENU = 1;

    /** @var array<int, array{route: ?string, publish: bool, parent: ?int, item: object, module: ?string}> imported item id => what the redirects need */
    private array $imported = [];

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
        $this->imported = [];

        $this->items($dryRun, $fresh);
        $this->pages($dryRun);
        $this->redirects($dryRun, $fresh);

        return $this->report;
    }

    private function items(bool $dryRun, bool $fresh): void
    {
        $all = $this->source->menuItems();
        $others = $all->where('group_id', '!=', self::MAIN_GROUP);

        if ($others->isNotEmpty()) {
            $this->add('info', 'menu items', "{$others->count()} v4 item(s) of other menu groups (".$others->pluck('title')->take(6)->implode(', ').') not imported; v10 has its own search and sitemap.');
        }

        $items = $all->where('group_id', self::MAIN_GROUP)->values();
        $children = $items->groupBy(fn (object $item): int => (int) $item->parent_id);
        $homeId = $items->where('parent_id', 0)->where('class', 'pagina')->sortBy('position')->first()?->id;
        $rows = collect();
        $counter = 0;
        $position = 1000;

        $siteItems = collect($this->site->menuItems());
        $placed = [];

        // the site's own items below the item with route $route (null: the top level)
        $site = function (?string $route, ?int $parentId, int $depth) use (&$rows, &$counter, &$position, &$placed, $siteItems): void {
            foreach ($siteItems->where('parent', $route) as $item) {
                $target = $this->siteTarget($item);
                $placed[$item['id']] = true;

                if ($target === null) {
                    continue;
                }

                $rows->push([
                    'id' => $item['id'],
                    'language' => $this->source->language(),
                    'language_parent' => null,
                    'menu_id' => self::MAIN_MENU,
                    'title' => $item['title'],
                    'slug' => $item['slug'],
                    'slug_lock' => 0,
                    ...$target,
                    'is_home' => 0,
                    'route' => ltrim(($route ?? '').'/'.$item['slug'], '/'),
                    'routename' => null,
                    'route_has_auth' => 0,
                    'tag_id' => null,
                    'url' => null,
                    'locked_by_admin' => 0,
                    'publish' => (int) $item['publish'],
                    'parent_id' => $parentId,
                    'lft' => ++$counter,
                    'rgt' => ++$counter,
                    'depth' => $depth,
                    'position' => ++$position,
                    'locked_at' => null,
                    'locked_by' => null,
                ]);
            }
        };

        $walk = function (int $parent, ?int $parentId, int $depth, ?string $parentRoute) use (&$walk, &$rows, &$counter, &$position, $children, $homeId, $site): void {
            foreach ($children->get($parent, collect())->sortBy('position') as $item) {
                $target = $this->target($item);

                if ($target === null) {
                    continue;
                }

                $isHome = (int) $item->id === (int) $homeId;
                $slug = (string) $item->url;
                $route = $isHome ? null : ltrim(($parentRoute ?? '').'/'.$slug, '/');
                $lft = ++$counter;
                $index = $rows->count();

                $rows->push([
                    'id' => (int) $item->id,
                    'language' => $this->source->language(),
                    'language_parent' => null,
                    'menu_id' => self::MAIN_MENU,
                    'title' => (string) $item->title,
                    'slug' => $slug,
                    'slug_lock' => 0,
                    ...$target,
                    'is_home' => (int) $isHome,
                    'route' => $route,
                    'routename' => null,
                    'route_has_auth' => 0,
                    'tag_id' => null,
                    'url' => null,
                    'locked_by_admin' => 0,
                    'publish' => (int) $item->publish,
                    'parent_id' => $parentId,
                    'lft' => $lft,
                    'rgt' => 0,
                    'depth' => $depth,
                    'position' => ++$position,
                    'locked_at' => null,
                    'locked_by' => null,
                ]);

                $this->imported[(int) $item->id] = [
                    'route' => $route, 'publish' => (bool) $item->publish, 'parent' => $parentId, 'item' => $item,
                    'module' => $item->class === 'module' ? $this->source->moduleName((int) $item->module_id) : null,
                ];

                $walk((int) $item->id, (int) $item->id, $depth + 1, $route ?? '');

                if ($route !== null) {
                    $site($route, (int) $item->id, $depth + 1);
                }

                // a folder with nothing imported below it: v10 would send it to a first child it does not have
                if ($item->class === 'folder' && $rows->count() === $index + 1) {
                    $rows->pop();
                    unset($this->imported[(int) $item->id]);
                    $counter = $lft - 1;
                    $position--;
                    $this->add('info', 'menu items', "v4 folder {$item->id} '{$item->title}' ({$item->full_url}) not imported: nothing below it is.");

                    continue;
                }

                $rows[$index] = [...$rows[$index], 'rgt' => ++$counter];
            }
        };
        $walk(0, null, 0, null);
        $site(null, null, 0);

        foreach ($siteItems->reject(fn (array $item): bool => isset($placed[$item['id']])) as $item) {
            $this->add('warning', 'menu items', "v4-site.php menu item {$item['id']} '{$item['title']}': no imported item has the route '{$item['parent']}'; not added.");
        }

        $this->sync('menu items', 'lara_menu_menu_items', ['id'], $rows, $dryRun, $fresh, derived: ['routename']);
    }

    /**
     * The v10 type, entity, view and object of a v4 menu item, or null when it is not imported (reported).
     *
     * @return array{type: string, entity_id: ?int, entity_view_id: ?int, object_id: ?int}|null
     */
    private function target(object $item): ?array
    {
        $skip = function (string $why) use ($item): null {
            $this->add('info', 'menu items', "v4 item {$item->id} '{$item->title}' ({$item->full_url}) not imported, with the items below it: {$why}.");

            return null;
        };

        if ($item->class === 'folder') {
            return ['type' => 'parent', 'entity_id' => null, 'entity_view_id' => null, 'object_id' => null];
        }

        if ($item->class === 'pagina') {
            if (! DB::table('lara_content_pages')->where('id', $item->object_id)->exists()) {
                return $skip("page {$item->object_id} is not imported");
            }

            return ['type' => 'page', 'entity_id' => (int) $this->targets->entity('pages')->id, 'entity_view_id' => $this->targets->viewId('pages', 'show'), 'object_id' => (int) $item->object_id];
        }

        if ($item->class === 'module' && $this->site->asPage((int) $item->id)) {
            $pageId = V4ContentImporter::MODULE_PAGE_ID + (int) $item->id;

            if (! DB::table('lara_content_pages')->where('id', $pageId)->exists()) {
                return $skip("its page {$pageId} (v4-site.php as_page) is not imported");
            }

            return ['type' => 'page', 'entity_id' => (int) $this->targets->entity('pages')->id, 'entity_view_id' => $this->targets->viewId('pages', 'show'), 'object_id' => $pageId];
        }

        if ($item->class === 'module') {
            $module = $this->source->moduleName((int) $item->module_id);
            $entity = $module === null ? null : $this->targets->entity($module);

            if ($entity === null || $module === 'pages') {
                return $skip("module '".($module ?? $item->module_id)."' has no v10 content type");
            }

            $form = V4Map::isForm($module);

            return ['type' => $form ? 'form' : 'entity', 'entity_id' => (int) $entity->id, 'entity_view_id' => $this->targets->viewId($module, $form ? 'form' : 'index'), 'object_id' => null];
        }

        return $skip("class '{$item->class}' is not supported");
    }

    /**
     * The v10 form type and form view of a site menu item, or null when v10 has no such type (reported).
     *
     * @param  array{id: int, title: string, form: string}  $item
     * @return array{type: string, entity_id: int, entity_view_id: ?int, object_id: null}|null
     */
    private function siteTarget(array $item): ?array
    {
        $entity = DB::table('lara_resource_entities')->where('resource_slug', $item['form'])->first();

        if ($entity === null) {
            $this->add('warning', 'menu items', "v4-site.php menu item {$item['id']} '{$item['title']}': v10 has no content type '{$item['form']}'; not added.");

            return null;
        }

        $view = DB::table('lara_resource_entity_views')->where('entity_id', $entity->id)->where('method', 'form')->orderBy('id')->value('id');

        return ['type' => 'form', 'entity_id' => (int) $entity->id, 'entity_view_id' => $view === null ? null : (int) $view, 'object_id' => null];
    }

    /**
     * Home flag, position and menu route of the pages, as ListPages::syncPagesWithMenu() sets them.
     */
    private function pages(bool $dryRun): void
    {
        $pages = DB::table('lara_content_pages')->where('language', $this->source->language())->orderBy('id')->get(['id', 'cgroup', 'slug', 'ishome', 'position', 'menuroute']);
        $targets = $pages->mapWithKeys(fn (object $p): array => [(int) $p->id => ['ishome' => 0, 'position' => 0, 'menuroute' => null]])->all();

        foreach ($this->imported as $id => $item) {
            $pageId = match (true) {
                $item['item']->class === 'pagina' => (int) $item['item']->object_id,
                $item['item']->class === 'module' && $this->site->asPage((int) $id) => V4ContentImporter::MODULE_PAGE_ID + (int) $id,
                default => null,
            };

            if ($pageId !== null && isset($targets[$pageId])) {
                $targets[$pageId] = [
                    'ishome' => (int) ($item['route'] === null),
                    'position' => 1000 + array_search($id, array_keys($this->imported), true) + 1,
                    'menuroute' => '/'.($item['route'] ?? ''),
                ];
            }
        }

        $position = 8001;
        foreach ($pages->where('cgroup', 'module')->sortBy('slug') as $page) {
            $targets[(int) $page->id]['position'] = $position++;
        }

        $position = 9001;
        foreach ($targets as $id => $target) {
            if ($target['position'] === 0) {
                $targets[$id]['position'] = $position++;
            }
        }

        $changed = 0;
        foreach ($pages as $page) {
            $target = $targets[(int) $page->id];

            if ((int) $page->ishome === $target['ishome'] && (int) $page->position === $target['position'] && (string) $page->menuroute === (string) $target['menuroute']) {
                continue;
            }

            $changed++;
            $dryRun || DB::table('lara_content_pages')->where('id', $page->id)->update($target);
        }

        $this->add($changed > 0 ? 'update' : 'same', 'pages', "Home flag, position and menu route of {$changed} page(s) ".($dryRun ? 'would be ' : '').'set from the menu.');
    }

    private function redirects(bool $dryRun, bool $fresh): void
    {
        $language = $this->source->language();
        $url = fn (?string $route): string => '/'.$language.($route === null || $route === '' ? '' : '/'.$route);
        $rows = collect();

        foreach ($this->imported as $id => $item) {
            if ($item['item']->class === 'folder') {
                continue;
            }

            $to = $url($this->visibleRoute($id));
            $rows->push(['from_path' => (string) $item['item']->full_url, 'to_path' => $to]);

            if ($item['module'] === null || V4Map::isForm($item['module']) || $this->site->listsOnly($item['module']) || ($table = $this->targets->table($item['module'])) === null) {
                continue;
            }

            // the records below a module item: {item path}/{v4 slug}.html
            $base = preg_replace('/\.html$/', '', (string) $item['item']->full_url);
            $slugs = DB::table($table)->where('publish', 1)->pluck('slug', 'id');
            $suffix = V4Targets::detailSuffix($this->targets->entity($item['module']));

            foreach ($this->source->objects($item['module']) as $object) {
                // below an unpublished item only when the site keeps that item reachable (hidden)
                if (! isset($slugs[$object->id]) || (! $item['publish'] && ! $this->site->hides((int) $id))) {
                    continue;
                }

                // a v10 detail URL of a type with tags ends in .html as v4's do: then only a
                // changed slug or path needs a redirect
                $from = "{$base}/{$object->object_slug}.html";
                $to = $url($item['route'].'/'.$slugs[$object->id]).$suffix;

                if ($from !== $to) {
                    $rows->push(['from_path' => $from, 'to_path' => $to]);
                }
            }
        }

        foreach ($this->site->redirects() as $from => $to) {
            $rows->push(['from_path' => $from, 'to_path' => $to]);
        }

        $rows = $this->unique($rows)->map(fn (array $row): array => [...$row, 'status' => 301, 'active' => 1]);

        $this->sync('redirects', 'seo_redirects', ['from_path'], $rows, $dryRun, $fresh);
    }

    /**
     * The route of an item, or of its nearest published parent when it is unpublished and
     * not hidden by v4-site.php (null: the home page).
     */
    private function visibleRoute(int $id): ?string
    {
        while (isset($this->imported[$id]) && ! $this->imported[$id]['publish'] && ! $this->site->hides($id)) {
            $id = (int) $this->imported[$id]['parent'];
        }

        return $this->imported[$id]['route'] ?? null;
    }

    /**
     * One redirect per path, case-insensitive (v10 from_path is unique that way): the first wins.
     *
     * @param  Collection<int, array{from_path: string, to_path: string}>  $rows
     * @return Collection<int, array{from_path: string, to_path: string}>
     */
    private function unique(Collection $rows): Collection
    {
        $unique = $rows->unique(fn (array $row): string => mb_strtolower($row['from_path']))->values();

        if ($unique->count() < $rows->count()) {
            $this->add('warning', 'redirects', ($rows->count() - $unique->count()).' v4 URL(s) occur twice (case-insensitive); the first redirect is used.');
        }

        return $unique;
    }
}

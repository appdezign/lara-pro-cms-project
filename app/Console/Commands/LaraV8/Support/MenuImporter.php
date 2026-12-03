<?php

namespace App\Console\Commands\LaraV8\Support;

use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lara\Common\Models\Entity;
use Lara\Common\Models\EntityView;

/**
 * Imports the v8 menus, menu items and redirects.
 *
 * v8 builds every menu (per language) as one tree under a root node: in the main menu the
 * home page, in the others a 'root' item. v10 has no single root: the home page (is_home)
 * and the other top-level items are siblings at depth 0, ordered by position (1001, 1002, …).
 * So the trees are flattened: a 'root' item is dropped, the home root becomes the first
 * top-level item, and their children move up one level. lft/rgt/depth/position are rebuilt.
 *
 * Menu items keep their v8 id; entity_id and entity_view_id (v8 ids) become the v10 ids.
 * Route names are rebuilt afterwards by lara:menu:refresh-routenames.
 */
class MenuImporter
{
    use SyncsRows;

    /** @var list<array{level: string, entity: string, message: string}> */
    private array $report = [];

    /** @var array<string, Collection<int, EntityView>>|null v10 entity id#method => views (read once per run) */
    private ?array $v10Views = null;

    public function __construct(private readonly V8Source $source) {}

    /**
     * @return list<array{level: string, entity: string, message: string}>
     */
    public function run(bool $dryRun = false, bool $fresh = false): array
    {
        $this->report = [];
        $this->v10Views = null;

        $this->menus($dryRun, $fresh);
        $this->items($dryRun, $fresh);
        $this->redirects($dryRun, $fresh);

        return $this->report;
    }

    private function menus(bool $dryRun, bool $fresh): void
    {
        $rows = $this->source->connection()->table('lara_menu_menus')->orderBy('id')->get()
            ->map(fn (object $menu): array => [
                'id' => $menu->id,
                'title' => $menu->title,
                'slug' => $menu->slug,
                'created_at' => $menu->created_at,
                'updated_at' => $menu->updated_at,
                'locked_at' => null,
                'locked_by' => null,
            ]);

        if (! $rows->contains(fn (array $menu): bool => $menu['slug'] === 'main')) {
            $this->add('warning', 'menus', "v8 has no menu with the slug 'main'; the v10 front uses it as the main menu.");
        }

        $this->sync('menus', 'lara_menu_menus', ['id'], $rows, $dryRun, $fresh);
    }

    private function items(bool $dryRun, bool $fresh): void
    {
        $entities = $this->entityMap();
        $views = $this->viewMap($entities);
        // an older v8 pages table has no template column (inventiverepair): no page template to match
        $pageTemplates = in_array('template', $this->source->columns('lara_content_pages'), true)
            ? $this->source->connection()->table('lara_content_pages')->pluck('template', 'id')
            : collect();
        $pageIds = DB::table('lara_content_pages')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $skipped = $this->source->skippedEntities()->mapWithKeys(fn (object $entity): array => [(int) $entity->id => $entity->entity_key])->all();
        $rows = collect();

        $items = $this->source->connection()->table('lara_menu_menu_items')->orderBy('menu_id')->orderBy('language')->orderBy('lft')->get();

        foreach ($items->groupBy(fn (object $item): string => $item->menu_id.'#'.$item->language) as $group => $tree) {
            [$menuId, $language] = explode('#', $group);

            $tree = $this->withoutSkippedEntityItems($tree, $skipped);

            // a page item whose page does not exist: skipped when nothing hangs below it (the v10
            // Pages list cannot handle it), otherwise kept so its children keep their place
            $tree = $tree->reject(function (object $item) use ($tree, $pageIds): bool {
                if ($item->type !== 'page' || ! $item->object_id || in_array((int) $item->object_id, $pageIds, true)) {
                    return false;
                }

                $hasChildren = $tree->contains(fn (object $other): bool => (int) $other->parent_id === (int) $item->id);
                $this->add('warning', 'menu items', "Menu item {$item->id} '{$item->title}' points to page {$item->object_id}, which does not exist; ".($hasChildren ? 'kept for its children.' : 'skipped.'));

                return ! $hasChildren;
            })->values();

            $flat = $this->flatten($tree);
            $position = 1000;

            foreach ($flat as $node) {
                $item = $node['item'];
                $position++;

                $entityId = $item->entity_id ? ($entities[$item->entity_id] ?? null) : null;
                // the page template only for page items: the object_id of an entity or tag item is no page id
                $pageTemplate = $item->type === 'page' ? ($pageTemplates[$item->object_id] ?? null) : null;
                $viewId = $item->entity_view_id ? $this->viewId($views, (int) $item->entity_view_id, $pageTemplate, $entityId) : null;

                // v8 builds an entity item's route from the item's entity and the view's method, so a view
                // of another entity still worked there (zuidland: area items on location's index view)
                $viewEntity = $item->entity_view_id ? ($views[(int) $item->entity_view_id][3] ?? null) : null;

                if ($viewId !== null && $item->entity_id && $viewEntity !== null && (int) $viewEntity !== (int) $item->entity_id) {
                    $this->add('warning', 'menu items', "Menu item {$item->id} '{$item->title}': v8 view {$item->entity_view_id} belongs to another content type; the item's own '{$views[(int) $item->entity_view_id][1]}' view is used.");
                }

                if ($item->entity_id && $entityId === null) {
                    $this->add('warning', 'menu items', "Menu item {$item->id} '{$item->title}': v8 entity {$item->entity_id} has no v10 entity.");
                }

                if ($item->entity_view_id && $viewId === null) {
                    $this->add('warning', 'menu items', "Menu item {$item->id} '{$item->title}': v8 view {$item->entity_view_id} has no v10 view.");
                }

                $rows->push([
                    'id' => $item->id,
                    'language' => $item->language,
                    'language_parent' => null,
                    'menu_id' => $item->menu_id,
                    'title' => $item->title,
                    'slug' => $item->slug,
                    'slug_lock' => (int) $item->slug_lock,
                    'type' => $item->type,
                    'is_home' => (int) $node['is_home'],
                    'route' => $node['is_home'] ? null : $item->route,
                    'routename' => $item->routename,
                    'route_has_auth' => (int) $item->route_has_auth,
                    'entity_id' => $entityId,
                    'entity_view_id' => $viewId,
                    'object_id' => $item->object_id,
                    'tag_id' => $item->tag_id,
                    'url' => $item->url,
                    'locked_by_admin' => (int) $item->locked_by_admin,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                    'publish' => (int) $item->publish,
                    'parent_id' => $node['parent_id'],
                    'lft' => $node['lft'],
                    'rgt' => $node['rgt'],
                    'depth' => $node['depth'],
                    'position' => $position,
                    'locked_at' => null,
                    'locked_by' => null,
                ]);
            }

            $dropped = $tree->count() - count($flat);

            if ($dropped > 0) {
                $this->add('info', 'menu items', "Menu {$menuId} ({$language}): {$dropped} v8 root item(s) dropped; v10 menus have no root.");
            }
        }

        $this->sync('menu items', 'lara_menu_menu_items', ['id'], $rows, $dryRun, $fresh, derived: ['routename']);
    }

    /**
     * The tree without the items that link a skipped content type (and the items below them):
     * the skipped type does not exist in v10, and an entity or form item without its entity
     * breaks every front page (FrontMenuRepository reads the entity of every main menu item).
     *
     * @param  Collection<int, object>  $tree  v8 items of one menu and language
     * @param  array<int, string>  $skipped  v8 entity id => entity key of the skipped content types
     * @return Collection<int, object>
     */
    private function withoutSkippedEntityItems(Collection $tree, array $skipped): Collection
    {
        $drop = [];

        foreach ($tree as $item) {
            if (! $item->entity_id || ! isset($skipped[(int) $item->entity_id])) {
                continue;
            }

            $below = [];
            $parents = [(int) $item->id];

            while ($parents !== []) {
                $children = $tree->filter(fn (object $other): bool => in_array((int) $other->parent_id, $parents, true))->pluck('id')->map(fn ($id): int => (int) $id)->all();
                $below = [...$below, ...$children];
                $parents = $children;
            }

            $drop = [...$drop, (int) $item->id, ...$below];
            $this->add('info', 'menu items', "Menu item {$item->id} '{$item->title}' links the skipped content type '{$skipped[(int) $item->entity_id]}'; not imported".($below === [] ? '.' : ', with '.count($below).' item(s) below it.'));
        }

        return $drop === [] ? $tree : $tree->reject(fn (object $item): bool => in_array((int) $item->id, $drop, true))->values();
    }

    /**
     * The v10 tree of one v8 menu tree (one menu, one language), in order.
     *
     * @param  Collection<int, object>  $tree  v8 items ordered by lft
     * @return list<array{item: object, parent_id: ?int, depth: int, lft: int, rgt: int, is_home: bool}>
     */
    public static function flatten(Collection $tree): array
    {
        $children = $tree->groupBy(fn (object $item): string => (string) ($item->parent_id ?? ''));
        $ids = $tree->pluck('id')->map(fn ($id): string => (string) $id)->all();
        $nodes = [];

        // top level: items without a parent, or whose parent is not in this tree
        $roots = $tree->filter(fn (object $item): bool => $item->parent_id === null || ! in_array((string) $item->parent_id, $ids, true))->values();
        $topLevel = [];

        foreach ($roots as $root) {
            if ($root->type === 'root' || V8Source::isEmpty($root->type)) {
                // a v8 root node: its children are the top level (older v8 menus left the
                // root's type empty, bfvw's footer; an item without a type links nothing)
                array_push($topLevel, ...($children[(string) $root->id] ?? collect())->all());
            } elseif ($root->type === 'page' && $roots->count() === 1) {
                // the v8 home page as the root of the tree: first top-level item, its children follow it
                $topLevel[] = ['home' => $root];
                array_push($topLevel, ...($children[(string) $root->id] ?? collect())->all());
            } else {
                $topLevel[] = $root;
            }
        }

        $counter = 0;

        $walk = function (object $item, ?int $parentId, int $depth, bool $isHome, bool $withChildren) use (&$walk, &$nodes, &$counter, $children): void {
            $index = count($nodes);
            $nodes[] = ['item' => $item, 'parent_id' => $parentId, 'depth' => $depth, 'lft' => ++$counter, 'rgt' => 0, 'is_home' => $isHome];

            if ($withChildren) {
                foreach ($children[(string) $item->id] ?? [] as $child) {
                    $walk($child, (int) $item->id, $depth + 1, false, true);
                }
            }

            $nodes[$index]['rgt'] = ++$counter;
        };

        foreach ($topLevel as $entry) {
            if (is_array($entry)) {
                $walk($entry['home'], null, 0, true, false);
            } else {
                $walk($entry, null, 0, false, true);
            }
        }

        return $nodes;
    }

    /**
     * v8 entity id => v10 entity id.
     *
     * @return array<int, int>
     */
    private function entityMap(): array
    {
        $map = [];

        foreach ($this->source->entities() as $v8) {
            $id = Entity::where('resource_slug', V8Map::resourceSlug($v8->entity_key))->value('id');

            if ($id !== null) {
                $map[(int) $v8->id] = (int) $id;
            }
        }

        return $map;
    }

    /**
     * v8 view id => [v10 entity id (null when the entity is not built), method, filename, v8 entity id].
     *
     * @param  array<int, int>  $entities
     * @return array<int, array{0: int|null, 1: string, 2: string, 3: int}>
     */
    private function viewMap(array $entities): array
    {
        $map = [];

        foreach ($this->source->connection()->table('lara_ent_entity_views')->get() as $view) {
            $map[(int) $view->id] = [$entities[(int) $view->entity_id] ?? null, $view->method, $view->filename, (int) $view->entity_id];
        }

        return $map;
    }

    /**
     * The v10 view of a v8 view: the item's entity (else the view's own), the view's method and
     * filename; for a page with several show views (templates) the one with the page's template.
     *
     * @param  array<int, array{0: int|null, 1: string, 2: string, 3: int}>  $views
     */
    private function viewId(array $views, int $v8ViewId, ?string $pageTemplate, ?int $itemEntityId = null): ?int
    {
        if (! isset($views[$v8ViewId])) {
            return null;
        }

        [$viewEntityId, $method, $filename] = $views[$v8ViewId];
        $entityId = $itemEntityId ?? $viewEntityId;

        if ($entityId === null) {
            return null;
        }

        // the v10 views, read once: entity id#method => views
        $this->v10Views ??= EntityView::orderBy('id')->get()->groupBy(fn (EntityView $view): string => $view->entity_id.'#'.$view->method)->all();
        $candidates = $this->v10Views[$entityId.'#'.$method] ?? collect();

        $view = ($pageTemplate !== null ? $candidates->firstWhere('template', $pageTemplate) : null)
            ?? $candidates->firstWhere('filename', $filename)
            ?? $candidates->first();

        return $view?->id;
    }

    /**
     * v8 redirects → seo_redirects (filarank), with the paths under the redirect's language
     * (V8Map::redirectFrom()/redirectTo()). v8 ignored a redirect with has_error (its path is a
     * menu route): inactive in v10. v10's from_path is unique case-insensitively while v8
     * matched exactly (nsd: labellord and labelLORD): the lowest v8 id is kept, the others
     * are reported (user decision 2026-12-01). v8 title has no v10 column.
     */
    private function redirects(bool $dryRun, bool $fresh): void
    {
        $seen = [];

        $rows = $this->source->connection()->table('lara_menu_redirects')->orderBy('id')->get()
            ->map(fn (object $redirect): array => [
                'id' => $redirect->id,
                'from_path' => V8Map::redirectFrom((string) $redirect->redirectfrom, $redirect->language),
                'to_path' => V8Map::redirectTo((string) $redirect->redirectto, $redirect->language),
                'status' => in_array((int) $redirect->redirecttype, [301, 302, 307, 308], true) ? (int) $redirect->redirecttype : 301,
                'active' => (int) ($redirect->publish && ! ($redirect->has_error ?? 0)),
                'created_at' => $redirect->created_at,
                'updated_at' => $redirect->updated_at,
            ])
            ->filter(function (array $row) use (&$seen): bool {
                $key = mb_strtolower($row['from_path']);

                if (isset($seen[$key])) {
                    $this->add('warning', 'redirects', "Redirect #{$row['id']} {$row['from_path']} differs only in case from #{$seen[$key]}; v10 holds one row per path regardless of case, so #{$row['id']} is not imported (v10 matches case-sensitively: this spelling no longer redirects).");

                    return false;
                }

                $seen[$key] = $row['id'];

                return true;
            })
            ->values();

        $this->sync('redirects', 'seo_redirects', ['id'], $rows, $dryRun, $fresh);
    }

    private function add(string $level, string $entity, string $message): void
    {
        $this->report[] = ['level' => $level, 'entity' => $entity, 'message' => $message];
    }
}

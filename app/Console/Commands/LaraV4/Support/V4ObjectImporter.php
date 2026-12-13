<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use App\Console\Commands\LaraV8\Support\V8Map;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports the objects of the v4 records: categories (→ tags of the default taxonomy, per
 * v10 resource), their links (→ taggables) and SEO (object_titles → lara_object_seo; the SEO
 * of a menu item that links a module, menu_titles, → its module page). v4 layout rows name
 * v4 templates, which v10 does not have: reported, not imported (the client theme sets the layout).
 *
 * Categories keep their v4 id; v4-site.php can leave categories out ('categories').
 *
 * Rerunnable: only rows that differ are written; with $fresh, v10 rows v4 does not have are removed.
 */
class V4ObjectImporter
{
    use ReportsLines;
    use SyncsRows;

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

        $this->tags($dryRun, $fresh);
        $this->seo($dryRun, $fresh);
        $this->layout();

        return $this->report;
    }

    private function tags(bool $dryRun, bool $fresh): void
    {
        $taxonomy = (int) (DB::table('lara_object_taxonomies')->where('is_default', 1)->value('id')
            ?? DB::table('lara_object_taxonomies')->orderBy('id')->value('id'));
        $tags = collect();
        $taggables = collect();

        foreach ($this->source->modules() as $module) {
            $name = $module->module_name;
            $categories = $this->source->categories($name);
            $entity = $this->targets->entity($name);

            if ($categories->isEmpty()) {
                continue;
            }

            if ($entity === null || ! $this->targets->modelClass($name)) {
                $this->add('info', 'tags', "{$categories->count()} category(ies) of module '{$name}' not imported: no v10 content type.");

                continue;
            }

            $kept = $categories->reject(fn (object $c): bool => $this->site->skips('categories', (int) $c->cat_id))
                ->sort(fn (object $a, object $b): int => [(int) $a->sort, $this->site->rank('categories', (int) $a->cat_id), (int) $a->cat_id]
                    <=> [(int) $b->sort, $this->site->rank('categories', (int) $b->cat_id), (int) $b->cat_id])
                ->values();

            foreach ($kept->groupBy(fn (object $c): string => $c->parent_id.'-'.$c->sort)->filter(fn ($same): bool => $same->count() > 1) as $same) {
                if ($same->contains(fn (object $c): bool => $this->site->rank('categories', (int) $c->cat_id) === PHP_INT_MAX)) {
                    $this->add('info', 'tags', "{$name}: categories ".$same->pluck('cat_id')->implode(', ')." share sort {$same->first()->sort}; v4 leaves their order to MySQL. Imported by id; set 'order' => ['categories' => [...]] in v4-site.php to follow the live site.");
                }
            }

            if ($kept->count() < $categories->count()) {
                $this->add('info', 'tags', "{$name}: category(ies) ".$categories->pluck('cat_id')->diff($kept->pluck('cat_id'))->implode(', ').' left out by v4-site.php.');
            }

            if ($kept->isNotEmpty() && ! $entity->objrel_has_terms) {
                $this->add('warning', 'tags', "{$name}: the v10 type {$entity->resource_slug} does not use terms (objrel_has_terms); its categories are imported but not shown in the admin.");
            }

            foreach ($this->tree($kept) as $id => $node) {
                $category = $kept->firstWhere('cat_id', $id);
                $slug = trim((string) $category->cat_slug);

                // v4 can leave a category's slug empty (erwinnyhoff.nl: the home slider); the
                // slider widget and the tag routes find a tag by its slug
                if ($slug === '') {
                    $slug = Str::slug((string) $category->cat_name);
                    $this->add('info', 'tags', "{$name}: category {$id} '{$category->cat_name}' has no slug in v4; imported as '{$slug}'.");
                }
                $tags->push([
                    'id' => $id,
                    'language' => $this->source->language(),
                    'language_parent' => null,
                    'taxonomy_id' => $taxonomy,
                    'resource_slug' => $entity->resource_slug,
                    'title' => (string) $category->cat_name,
                    'slug' => $slug,
                    'slug_lock' => 0,
                    'lead' => null,
                    'body' => V4Source::isEmpty($category->cat_text) ? null : (string) $category->cat_text,
                    'route' => null,
                    'locked_by_admin' => 0,
                    'publish' => (int) $category->publish,
                    'position' => (int) $category->sort,
                    ...$node,
                    'locked_at' => null,
                    'locked_by' => null,
                ]);
            }

            $table = $this->targets->table($name);
            $records = DB::table($table)->pluck('id')->map(fn ($id): int => (int) $id)->flip()->all();
            $keptIds = $kept->pluck('cat_id')->map(fn ($id): int => (int) $id)->flip()->all();

            foreach ($this->source->objectCategories($name) as $recordId => $categoryIds) {
                if (! isset($records[$recordId])) {
                    continue;
                }

                foreach ($categoryIds as $categoryId) {
                    if (isset($keptIds[$categoryId])) {
                        $taggables->push(['tag_id' => $categoryId, 'entity_type' => $entity->model_class, 'entity_id' => $recordId]);
                    }
                }
            }
        }

        $this->metaTags($taxonomy, $tags, $taggables);

        $this->sync('tags', 'lara_object_tags', ['id'], $tags, $dryRun, $fresh);
        $this->sync('taggables', 'lara_object_taggables', ['tag_id', 'entity_type', 'entity_id'], $taggables, $dryRun, $fresh);
    }

    /**
     * The tags v4-site.php makes from a meta value (meta_tags: tag id => module, column, value,
     * title; swvzofriesland.nl: the school holidays, event_type vacation, as a tag "Vakanties" of
     * the events): a top-level tag after the module's categories, linked to every imported record
     * of the module with that value.
     *
     * @param  Collection<int, array<string, mixed>>  $tags
     * @param  Collection<int, array<string, mixed>>  $taggables
     */
    private function metaTags(int $taxonomy, $tags, $taggables): void
    {
        foreach ($this->site->metaTags() as $id => $tag) {
            $entity = $this->targets->entity($tag['module']);
            $table = $this->targets->table($tag['module']);

            if ($entity === null || $table === null) {
                $this->add('warning', 'tags', "v4-site.php meta_tags {$id}: module '{$tag['module']}' has no v10 type; not imported.");

                continue;
            }

            $last = (int) $tags->where('resource_slug', $entity->resource_slug)->max('rgt');
            $tags->push([
                'id' => $id,
                'language' => $this->source->language(),
                'language_parent' => null,
                'taxonomy_id' => $taxonomy,
                'resource_slug' => $entity->resource_slug,
                'title' => $tag['title'],
                'slug' => Str::slug($tag['title']),
                'slug_lock' => 0,
                'lead' => null,
                'body' => null,
                'route' => null,
                'locked_by_admin' => 0,
                'publish' => 1,
                'position' => $last + 1,
                'parent_id' => null,
                'depth' => 0,
                'lft' => $last + 1,
                'rgt' => $last + 2,
                'locked_at' => null,
                'locked_by' => null,
            ]);

            $records = DB::table($table)->pluck('id')->map(fn ($recordId): int => (int) $recordId)->flip()->all();
            $linked = 0;

            foreach ($this->source->objects($tag['module']) as $object) {
                if (isset($records[(int) $object->id]) && (string) ($object->{$tag['column']} ?? '') === $tag['value']) {
                    $taggables->push(['tag_id' => $id, 'entity_type' => $entity->model_class, 'entity_id' => (int) $object->id]);
                    $linked++;
                }
            }

            $this->add('info', 'tags', "{$tag['module']}: tag {$id} '{$tag['title']}' for {$tag['column']} = {$tag['value']} ({$linked} record(s), v4-site.php meta_tags).");
        }
    }

    /**
     * The v10 nested set of a module's categories: parent_id, depth, lft, rgt in sort order.
     *
     * @return array<int, array{parent_id: ?int, depth: int, lft: int, rgt: int}>
     */
    private function tree($categories): array
    {
        $ids = $categories->pluck('cat_id')->map(fn ($id): int => (int) $id)->flip();
        $children = $categories->groupBy(fn (object $c): int => $ids->has((int) $c->parent_id) ? (int) $c->parent_id : 0);
        $nodes = [];
        $counter = 0;

        $walk = function (int $parent, ?int $parentId, int $depth) use (&$walk, &$nodes, &$counter, $children): void {
            foreach ($children->get($parent, collect()) as $category) {
                $id = (int) $category->cat_id;
                $nodes[$id] = ['parent_id' => $parentId, 'depth' => $depth, 'lft' => ++$counter, 'rgt' => 0];
                $walk($id, $id, $depth + 1);
                $nodes[$id]['rgt'] = ++$counter;
            }
        };
        $walk(0, null, 0);

        return $nodes;
    }

    private function seo(bool $dryRun, bool $fresh): void
    {
        $rows = collect();
        $missing = 0;
        $siteName = (string) config('filarank.site.name', config('app.name'));

        $row = function (string $class, int $id, object $seo, ?string $date) use ($siteName): ?array {
            $title = V8Map::seoTitle($this->text($seo->title_tag), $siteName);
            $description = $this->text($seo->meta_description);
            $keywords = $this->text($seo->meta_keywords);

            if ($title === null && $description === null && $keywords === null) {
                return null;
            }

            $keywords = $keywords === null ? null : array_values(array_filter(array_map('trim', explode(',', $keywords))));

            return [
                'model_type' => $class,
                'model_id' => $id,
                'title' => $title,
                'description' => $description === null ? null : mb_substr($description, 0, 500),
                'focus_keyword' => null,
                'additional_keywords' => $keywords === [] || $keywords === null ? null : json_encode($keywords, JSON_UNESCAPED_UNICODE),
                'locale' => $this->source->language(),
                'created_at' => $date,
                'updated_at' => $date,
            ];
        };

        foreach ($this->source->connection()->table($this->source->contentTable('object_titles'))->orderBy('id')->get() as $seo) {
            $module = $this->source->moduleName((int) $seo->module_id);
            $class = $module === null ? null : $this->targets->modelClass($module);
            $table = $module === null ? null : $this->targets->table($module);

            if ($class === null || ! DB::table($table)->where('id', $seo->object_id)->exists()) {
                $missing++;

                continue;
            }

            if (($line = $row($class, (int) $seo->object_id, $seo, null)) !== null) {
                $rows->push($line);
            }
        }

        // menu item SEO of a module item → its module page (V4ContentImporter::modulePages())
        $pageClass = $this->targets->modelClass('pages');
        foreach ($this->source->connection()->table($this->source->contentTable('menu_titles'))->orderBy('id')->get() as $seo) {
            $pageId = V4ContentImporter::MODULE_PAGE_ID + (int) $seo->menu_id;

            if ($pageClass !== null && DB::table('lara_content_pages')->where('id', $pageId)->exists()) {
                ($line = $row($pageClass, $pageId, $seo, null)) !== null && $rows->push($line);
            } elseif (($menuPage = $this->menuPage((int) $seo->menu_id)) !== null) {
                ($line = $row($pageClass, $menuPage, $seo, null)) !== null && $rows->push($line);
            } else {
                $missing++;
            }
        }

        if ($missing > 0) {
            $this->add('info', 'seo', "{$missing} v4 SEO row(s) for a record or menu item that is not imported; skipped.");
        }

        // a menu item SEO and the page's own SEO for one page: the page's own wins
        $rows = $rows->unique(fn (array $r): string => $r['model_type'].'#'.$r['model_id'])->values();

        $this->sync('seo', 'lara_object_seo', ['model_type', 'model_id'], $rows, $dryRun, $fresh);
    }

    /**
     * The imported page a v4 menu item (class pagina) links, or null.
     */
    private function menuPage(int $menuId): ?int
    {
        $item = $this->source->menuItems()->firstWhere('id', $menuId);

        if ($item === null || $item->class !== 'pagina') {
            return null;
        }

        return DB::table('lara_content_pages')->where('id', $item->object_id)->exists() ? (int) $item->object_id : null;
    }

    private function layout(): void
    {
        $rows = $this->source->layoutRows();

        if ($rows->isNotEmpty()) {
            $this->add('info', 'layout', "{$rows->count()} v4 layout row(s) (".$rows->groupBy(fn (object $r): string => $r->module_id.'#'.$r->object_id)->count()
                .' record(s)) not imported: they name v4 templates (e.g. '.$rows->pluck('layout_value')->unique()->take(3)->implode(', ').'); the client theme sets the layout.');
        }
    }

    private function text(mixed $value): ?string
    {
        return V4Source::isEmpty($value) ? null : trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}

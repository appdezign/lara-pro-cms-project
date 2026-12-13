<?php

namespace App\Console\Commands\LaraV4\Support;

use App\Console\Commands\LaraV4\Support\Concerns\ReportsLines;
use App\Console\Commands\LaraV8\Support\Concerns\SyncsRows;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Imports the v4 attachments (lara_{language}_attachments: "Gerelateerde pagina's / video's /
 * links" below a record) as v10 related items (lara_object_related), one row per record:
 *
 * - a page → related_page_objects, or, when v10 serves the page's v4 URL through another
 *   menu item (an unpublished page that redirects to its parent, such as a contact details
 *   page on the contact form), that item: a page item as the page, a module or form item
 *   → related_entities;
 * - a record of a module with a v10 type → related_entity_objects (the type is made relatable);
 * - a link (module links: title and URL) → related_urls, when core has that column (Lara CMS
 *   after 10.7.51); without it the link is reported and left out.
 *
 * An attachment of one file (att_media_id, the older schema: a news item playing a track) is
 * the text's player (V4ContentImporter), not a related item. The records with related items
 * get objrel_has_related on their type, so the front shows them.
 *
 * Run after the menus (it resolves pages through their menu items and the redirects).
 * Rerunnable: only rows that differ are written; with $fresh, related rows of the imported
 * types that v4 does not have are removed.
 */
class V4RelatedImporter
{
    use ReportsLines;
    use SyncsRows;

    /** v4's attachment module for a menu item (by its template), not a real module */
    private const MENU_ITEM_MODULE = 99;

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
        $attachments = $this->source->attachments()->reject(fn (object $a): bool => V4Source::hasAttachedFile($a));

        if ($attachments->isEmpty()) {
            $this->add('same', 'related', 'No v4 attachments to records or links.');

            return $this->report;
        }

        $hasUrls = Schema::hasColumn('lara_object_related', 'related_urls');
        $related = [];
        $hasRelated = [];
        $relatable = [];

        foreach ($attachments as $attachment) {
            $module = $this->source->moduleName((int) $attachment->module_id);
            $label = "v4 attachment {$attachment->att_id}";

            if ($module === null || ($class = $this->targets->modelClass($module)) === null || ! $this->exists($module, (int) $attachment->object_id)) {
                $this->add('info', 'related', "{$label}: its record (".($module ?? "module {$attachment->module_id}")." {$attachment->object_id}) is not imported; left out.");

                continue;
            }

            $target = $this->source->moduleName((int) $attachment->att_module_id);
            $item = match (true) {
                (int) $attachment->att_module_id === self::MENU_ITEM_MODULE => $this->menuItem((int) $attachment->att_object_id, $label),
                $target === 'pages' => $this->page((int) $attachment->att_object_id, $label),
                $target === 'links' => $this->link((int) $attachment->att_object_id, $label, $hasUrls),
                $target !== null => $this->record($target, (int) $attachment->att_object_id, $label),
                default => null,
            };

            if ($item === null) {
                continue;
            }

            [$kind, $value] = $item;
            $key = $class.'#'.$attachment->object_id;
            $related[$key] ??= ['entity_type' => $class, 'entity_id' => (int) $attachment->object_id, 'related_page_objects' => [], 'related_entity_objects' => [], 'related_entities' => [], 'related_urls' => []];

            if (! in_array($value, $related[$key][$kind], true)) {
                $related[$key][$kind][] = $value;
            }

            $hasRelated[$module] = true;

            if ($kind === 'related_entity_objects') {
                $relatable[$target] = true;
            }
        }

        $rows = collect($related)->values()->map(function (array $row) use ($hasUrls): array {
            if (! $hasUrls) {
                unset($row['related_urls']);
            }

            foreach ($row as $column => $value) {
                if (is_array($value)) {
                    $row[$column] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }

            return $row;
        });

        $this->flags('objrel_has_related', array_keys($hasRelated), $dryRun);
        $this->flags('objrel_is_relatable', array_keys($relatable), $dryRun);

        // only the related rows of the types the attachments come from (the rest is the editor's)
        $types = $rows->pluck('entity_type')->unique()->all();
        $this->sync('related', 'lara_object_related', ['entity_type', 'entity_id'], $rows, $dryRun, $fresh,
            ownRow: fn (object $row): bool => ! in_array($row->entity_type, $types, true));

        return $this->report;
    }

    /**
     * The related menu item of a v4 attachment with module 99 (attachments.php): the menu item
     * whose template is att_object_id, shown under the related pages (swvzofriesland.nl: the
     * contact form). The v10 menu item keeps the v4 id; one that is not there is left out.
     *
     * @return array{0: string, 1: array<string, int>}|null
     */
    private function menuItem(int $templateId, string $label): ?array
    {
        $v4Item = $this->source->menuItems()->first(fn (object $i): bool => (int) $i->template_id === $templateId);
        $item = $v4Item === null ? null : DB::table('lara_menu_menu_items')->find((int) $v4Item->id);

        if ($item === null) {
            $this->add('warning', 'related', "{$label}: the menu item of template {$templateId} is not in v10; left out.");

            return null;
        }

        return $item->type === 'page'
            ? ['related_page_objects', ['page_object_id' => (int) $item->object_id]]
            : ['related_entities', ['module_page_menu_id' => (int) $item->id]];
    }

    /**
     * A related page: the page itself when its menu item is the page's own route in v10, else the
     * v10 menu item its v4 URL redirects to (the contact form for a contact details page).
     *
     * @return array{0: string, 1: array<string, int>}|null
     */
    private function page(int $pageId, string $label): ?array
    {
        $v4Item = $this->source->menuItems()->first(fn (object $i): bool => $i->class === 'pagina' && (int) $i->object_id === $pageId);
        $v10Item = $v4Item === null ? null : DB::table('lara_menu_menu_items')->find((int) $v4Item->id);

        if ($v10Item !== null && $v10Item->type === 'page' && (int) $v10Item->object_id === $pageId && ((int) $v10Item->publish === 1 || $this->site->hides((int) $v4Item->id))) {
            return ['related_page_objects', ['page_object_id' => $pageId]];
        }

        $to = $v4Item === null ? null : DB::table('seo_redirects')->where('from_path', $v4Item->full_url)->value('to_path');
        $route = $to === null ? null : trim(preg_replace('#^/'.preg_quote($this->source->language(), '#').'(/|$)#', '', (string) $to), '/');
        $item = $route === null ? null : DB::table('lara_menu_menu_items')->where('route', $route)->where('language', $this->source->language())->first()
            ?? ($route === '' ? DB::table('lara_menu_menu_items')->where('is_home', 1)->where('language', $this->source->language())->first() : null);

        if ($item === null) {
            $this->add('warning', 'related', "{$label}: page {$pageId} has no v10 menu item or redirect; left out.");

            return null;
        }

        $this->add('info', 'related', "{$label}: page {$pageId} is not reachable at its own URL in v10; related to menu item {$item->id} '{$item->title}' (where its v4 URL redirects).");

        return $item->type === 'page'
            ? ['related_page_objects', ['page_object_id' => (int) $item->object_id]]
            : ['related_entities', ['module_page_menu_id' => (int) $item->id]];
    }

    /**
     * @return array{0: string, 1: array<string, string>}|null
     */
    private function link(int $linkId, string $label, bool $hasUrls): ?array
    {
        $link = $this->source->objects('links')->firstWhere('id', $linkId);
        $url = $link === null ? null : trim((string) ($link->url ?? ''));

        if ($link === null || $url === '') {
            $this->add('warning', 'related', "{$label}: link {$linkId} has no URL in v4; left out.");

            return null;
        }

        if (! $hasUrls) {
            $this->add('warning', 'related', "{$label}: link '{$link->object_title}' ({$url}) needs related URLs (lara_object_related.related_urls, Lara CMS after 10.7.51); left out.");

            return null;
        }

        return ['related_urls', ['title' => (string) $link->object_title, 'url' => $url]];
    }

    /**
     * @return array{0: string, 1: array<string, int|string>}|null
     */
    private function record(string $module, int $id, string $label): ?array
    {
        $entity = $this->targets->entity($module);

        if ($entity === null || ! $this->exists($module, $id)) {
            $this->add('warning', 'related', "{$label}: {$module} {$id} is not imported; left out.");

            return null;
        }

        return ['related_entity_objects', ['resource_slug' => (string) $entity->resource_slug, 'object_id' => $id]];
    }

    private function exists(string $module, int $id): bool
    {
        $table = $this->targets->table($module);

        return $table !== null && DB::table($table)->where('id', $id)->exists();
    }

    /**
     * Sets a related flag on the types of these v4 modules.
     *
     * @param  list<string>  $modules
     */
    private function flags(string $column, array $modules, bool $dryRun): void
    {
        foreach ($modules as $module) {
            $entity = $this->targets->entity($module);

            if ($entity === null || (int) $entity->{$column} === 1) {
                continue;
            }

            $this->add('update', 'related', "Type {$entity->resource_slug}: {$column} ".($dryRun ? 'would be ' : '').'set.');
            $dryRun || DB::table('lara_resource_entities')->where('id', $entity->id)->update([$column => 1]);
        }
    }
}

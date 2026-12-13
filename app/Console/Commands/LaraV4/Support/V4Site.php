<?php

namespace App\Console\Commands\LaraV4\Support;

/**
 * The site's own decisions for a v4 import (v4-site.php in the site root, see
 * v4-site.example.php): records and categories left out, records imported unpublished,
 * the v4 users that get a v10 account, and extra redirects. Site data: keep the file out
 * of the migration branch.
 */
final class V4Site
{
    /** @var array{skip: array<string, list<int>|string>, unpublish: array<string, list<int>>, users: list<string>, redirects: array<string, string>} */
    private array $settings;

    public function __construct(?array $settings = null)
    {
        $settings ??= self::load();

        $this->settings = [
            'skip' => (array) ($settings['skip'] ?? []),
            'unpublish' => (array) ($settings['unpublish'] ?? []),
            'users' => (array) ($settings['users'] ?? []),
            'redirects' => (array) ($settings['redirects'] ?? []),
            'order' => (array) ($settings['order'] ?? []),
            'menu_items' => array_values((array) ($settings['menu_items'] ?? [])),
            'hidden' => array_values(array_map('intval', (array) ($settings['hidden'] ?? []))),
            'list_only' => array_values(array_map('strval', (array) ($settings['list_only'] ?? []))),
            'as_page' => array_values(array_map('intval', (array) ($settings['as_page'] ?? []))),
            'publish' => (array) ($settings['publish'] ?? []),
            'as_widget' => array_map('strval', (array) ($settings['as_widget'] ?? [])),
            'meta_tags' => (array) ($settings['meta_tags'] ?? []),
            'module_text' => array_map('intval', (array) ($settings['module_text'] ?? [])),
        ];
    }

    private static function load(): array
    {
        $path = (string) config('v4-migration.site', base_path('v4-site.php'));

        return is_file($path) ? (array) require $path : [];
    }

    /**
     * The place of a record among records v4 sorts as equal ('order' => ['categories' => [516, 518, 504]]):
     * v4 leaves that order to MySQL, so the site file fixes it as the live site shows it. Unlisted: last.
     */
    public function rank(string $what, int $id): int
    {
        $position = array_search($id, array_map('intval', (array) ($this->settings['order'][$what] ?? [])), true);

        return $position === false ? PHP_INT_MAX : $position;
    }

    /**
     * Whether a whole module is left out ('widgets' => '*').
     */
    public function skipsModule(string $module): bool
    {
        return ($this->settings['skip'][$module] ?? null) === '*';
    }

    /**
     * Whether a record of a module (or a category: 'categories') is left out.
     */
    public function skips(string $module, int $id): bool
    {
        $skip = $this->settings['skip'][$module] ?? [];

        // a page imported as a widget or as the text of a module page is not imported as a page
        if ($module === 'pages' && (isset($this->settings['as_widget'][$id]) || in_array($id, $this->settings['module_text'], true))) {
            return true;
        }

        return $skip === '*' || (is_array($skip) && in_array($id, array_map('intval', $skip), true));
    }

    /**
     * Whether a record is imported unpublished (it is published in v4 but not reachable there).
     */
    public function unpublishes(string $module, int $id): bool
    {
        return in_array($id, array_map('intval', (array) ($this->settings['unpublish'][$module] ?? [])), true);
    }

    /**
     * The v4 user names that get a v10 account: a list of names, or name => e-mail for an
     * account that gets another address than its v4 one (hagelbestendigdak.com: webmaster →
     * the client's address).
     *
     * @return list<string>
     */
    public function users(): array
    {
        return array_map(
            fn (int|string $key, mixed $value): string => is_int($key) ? (string) $value : $key,
            array_keys($this->settings['users']),
            array_values($this->settings['users']),
        );
    }

    /**
     * The e-mail address v4-site.php gives a v4 user instead of its v4 one, or null.
     */
    public function userEmail(string $name): ?string
    {
        $email = $this->settings['users'][$name] ?? null;

        return is_string($email) && trim($email) !== '' ? trim($email) : null;
    }

    /**
     * Whether a record is imported published although it is unpublished in v4: v4 shows a page
     * by its published menu item whatever the page's own flag (swvzofriesland.nl: Home and
     * Het scholenoverleg), v10 does not.
     */
    public function publishes(string $module, int $id): bool
    {
        return in_array($id, array_map('intval', (array) ($this->settings['publish'][$module] ?? [])), true);
    }

    /**
     * The v4 pages imported as a widget instead of a page (page id => v10 hook): a text block the
     * v4 template includes by its page (swvzofriesland.nl: the intros of the vacancies and the
     * pilots, below an unpublished folder "Tekstblokken"). The widget gets id
     * V4ContentImporter::MODULE_PAGE_ID + the page id; the page and its menu item are left out.
     *
     * @return array<int, string>
     */
    public function asWidget(): array
    {
        return $this->settings['as_widget'];
    }

    /**
     * The v4 page whose text a module item's module page gets (menu item id => page id), or null:
     * the intro v4 shows above a list by its page (swvzofriesland.nl: the pilots, page 53). The
     * page itself is not imported.
     */
    public function moduleText(int $menuId): ?int
    {
        return $this->settings['module_text'][$menuId] ?? null;
    }

    /**
     * Tags made from a v4 meta value (tag id => ['module' => 'events', 'column' => 'event_type',
     * 'value' => 'vacation', 'title' => 'Vakanties']): every record with that value gets the tag.
     * The id is fixed (keep it apart from the v4 category ids), so a rerun finds the row.
     *
     * @return array<int, array{module: string, column: string, value: string, title: string}>
     */
    public function metaTags(): array
    {
        $tags = [];

        foreach ($this->settings['meta_tags'] as $id => $tag) {
            $tags[(int) $id] = ['module' => (string) $tag['module'], 'column' => (string) $tag['column'], 'value' => (string) $tag['value'], 'title' => (string) $tag['title']];
        }

        return $tags;
    }

    /**
     * Whether a v4 menu item that is unpublished stays reachable at its own URL, as v4 serves
     * it (out of the navigation only; e.g. a page linked from the footer or from a text). v10
     * routes every menu item, published or not, and shows only published ones in its menus;
     * without this, an unpublished item redirects to its nearest published parent.
     */
    public function hides(int $menuId): bool
    {
        return in_array($menuId, $this->settings['hidden'], true);
    }

    /**
     * A v4 module whose records the theme only lists, without detail pages (no record redirects).
     */
    public function listsOnly(string $module): bool
    {
        return in_array($module, $this->settings['list_only'], true);
    }

    /**
     * Whether a v4 menu item that links a module without a v10 type is imported as a page: a
     * page of its own (id V4ContentImporter::MODULE_PAGE_ID + the menu item id) with the item's
     * title and slug and an empty text, which the theme fills (autobedrijfvandermeulen.nl: the
     * Occasions item of the product module, whose page embeds a stock plugin).
     */
    public function asPage(int $menuId): bool
    {
        return in_array($menuId, $this->settings['as_page'], true);
    }

    /**
     * Extra redirects, old path => new path.
     *
     * @return array<string, string>
     */
    public function redirects(): array
    {
        return array_map('strval', $this->settings['redirects']);
    }

    /**
     * Menu items v4 does not have, which the site needs (e.g. an unpublished item that gives a
     * v10 form its routes): ['id' => 990001, 'parent' => 'contact', 'title' => 'Belmij',
     * 'slug' => 'belmij', 'form' => 'callmeforms', 'publish' => false]. The id is fixed, so a
     * rerun finds the row; 'parent' is the route of the parent item (null: top level).
     *
     * @return list<array{id: int, parent: ?string, title: string, slug: string, form: string, publish: bool}>
     */
    public function menuItems(): array
    {
        return array_map(fn (array $item): array => [
            'id' => (int) $item['id'],
            'parent' => isset($item['parent']) && $item['parent'] !== '' ? trim((string) $item['parent'], '/') : null,
            'title' => (string) $item['title'],
            'slug' => (string) $item['slug'],
            'form' => (string) $item['form'],
            'publish' => (bool) ($item['publish'] ?? false),
        ], $this->settings['menu_items']);
    }
}

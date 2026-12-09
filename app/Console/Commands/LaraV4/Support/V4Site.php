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
            'users' => array_values((array) ($settings['users'] ?? [])),
            'redirects' => (array) ($settings['redirects'] ?? []),
            'order' => (array) ($settings['order'] ?? []),
            'menu_items' => array_values((array) ($settings['menu_items'] ?? [])),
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
     * The v4 user names that get a v10 account.
     *
     * @return list<string>
     */
    public function users(): array
    {
        return array_map('strval', $this->settings['users']);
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

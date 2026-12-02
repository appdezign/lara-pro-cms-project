<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Lara\Common\Models\MenuItem;
use Lara\Common\Routes\MenuRouteName;
use Mcamara\LaravelLocalization\LaravelLocalization;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A parent menu item has no page of its own: its route redirects to its first child.
 *
 * The redirect once dropped the locale (`/nl/contact` → `/contact/contactgegevens`): an extra
 * hop to `/nl/...`, and on a multilingual site the session's language instead of the URL's (hwn).
 *
 * Front routes are built from the menu when the application boots, and a rebuilt application
 * does not see uncommitted rows: like FrontFormTest, these tests add the menu items, rebuild the
 * application, and delete what they added in tearDown().
 */
class FrontParentRedirectTest extends TestCase
{
    private const PARENT_ROUTE = 'zz-parent-test';

    private const CHILD_ROUTE = 'zz-parent-test/zz-child-test';

    private int $maxMenuItemId;

    private string|false $routeLocale;

    protected function tearDown(): void
    {
        DB::table('lara_menu_menu_items')->where('id', '>', $this->maxMenuItemId)->delete();

        parent::tearDown();

        putenv($this->routeLocale === false ? LaravelLocalization::ENV_ROUTE_KEY : LaravelLocalization::ENV_ROUTE_KEY.'='.$this->routeLocale);
    }

    #[DataProvider('locales')]
    public function test_a_parent_item_redirects_to_its_first_child_in_the_same_language(string $locale): void
    {
        $this->bootWithParentItem($locale);

        $this->get('/'.$locale.'/'.self::PARENT_ROUTE.'?a=1')
            ->assertRedirect(url('/'.$locale.'/'.self::CHILD_ROUTE.'?a=1'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function locales(): array
    {
        return [
            'default locale' => ['nl'],
            'other locale' => ['en'],
        ];
    }

    /**
     * Routes are registered for the routing locale only (LaravelLocalization::ENV_ROUTE_KEY).
     */
    private function bootWithParentItem(string $locale): void
    {
        $this->routeLocale = getenv(LaravelLocalization::ENV_ROUTE_KEY);
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'='.$locale);

        $this->maxMenuItemId = (int) DB::table('lara_menu_menu_items')->max('id');

        $home = MenuItem::langIs($locale)->where('is_home', 1)->first() ?? $this->markTestSkipped("No {$locale} home page in the menu.");

        $parent = MenuItem::create([
            'language' => $locale,
            'menu_id' => $home->menu_id,
            'title' => 'zz parent test',
            'type' => 'parent',
            'route' => self::PARENT_ROUTE,
            'publish' => 1,
        ]);

        $child = new MenuItem([
            'language' => $locale,
            'menu_id' => $home->menu_id,
            'title' => 'zz child test',
            'type' => 'page',
            'route' => self::CHILD_ROUTE,
            'entity_id' => $home->entity_id,
            'entity_view_id' => $home->entity_view_id,
            'object_id' => $home->object_id,
            'publish' => 1,
        ]);
        $child->appendToNode($parent)->save();
        $child->routename = MenuRouteName::forMenuItem($child, $child->entity, $child->entityview);
        $child->save();

        $this->refreshApplication();
    }
}

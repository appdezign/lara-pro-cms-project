<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Lara\Common\Models\MenuItem;
use Lara\Front\Services\FrontMenuRepository;
use Tests\TestCase;

/**
 * Every front page reads the entity routes of the main menu, so one broken menu item must not break them all.
 */
class MenuEntityRoutesTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Cache::forget('front_menu_entity_routes_en');

        parent::tearDown();
    }

    public function test_an_entity_menu_item_gives_the_route_of_its_entity(): void
    {
        $routes = $this->entityRoutes();

        $this->assertSame('entitytag.blogs.news-en.index', $routes->entity['blogs']);
    }

    public function test_a_menu_item_whose_entity_is_gone_is_left_out(): void
    {
        // v10 has a foreign key on entity_id; a database imported from v8 does not
        Schema::withoutForeignKeyConstraints(function () {
            MenuItem::where('language', 'en')->where('routename', 'entitytag.blogs.news-en.index')->update(['entity_id' => 999999]);
        });

        $routes = $this->entityRoutes();

        $this->assertSame([], $routes->entity);
    }

    private function entityRoutes(): object
    {
        Cache::forget('front_menu_entity_routes_en');

        return app(FrontMenuRepository::class)->getMenuEntityRoutes('en');
    }
}

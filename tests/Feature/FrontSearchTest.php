<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Lara\Admin\Enums\MenuItemType;
use Lara\App\Models\Blog;
use Lara\Common\Models\MenuItem;
use Lara\Common\Models\Page;
use Mcamara\LaravelLocalization\LaravelLocalization;
use Tests\TestCase;

/**
 * The front search (Special\SearchController):
 *  - only pages that a menu links are found, as v8: the comparison used 'page' while the pages
 *    entity is 'pages', so the error page ("Oops", slug 404) and module pages were listed too;
 *  - the text custom fields are searched along with title, lead and body (gain: a page lead in
 *    the custom field "intro" was not found);
 *  - a page result links to its menu url (searchurl): pages have no detail route, so the themes'
 *    route($result->routename, ['slug' => ...]) gave "/nl?slug=..." (the home page); a page
 *    without a menu url, or an object without a detail route, is left out.
 *
 * The routing locale is set before the application is created (see GoogleSitemapGeneratorTest),
 * so the writes stay inside the transaction.
 */
class FrontSearchTest extends TestCase
{
    use DatabaseTransactions;

    private string|false $routeLocale;

    protected function setUp(): void
    {
        $this->routeLocale = getenv(LaravelLocalization::ENV_ROUTE_KEY);
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=nl');

        parent::setUp();

        $this->assertGreaterThan(0, DB::transactionLevel(), 'These tests write: they must run inside a transaction.');

        if (! Route::has('special.search.result')) {
            $this->markTestSkipped('No search route registered.');
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv($this->routeLocale === false ? LaravelLocalization::ENV_ROUTE_KEY : LaravelLocalization::ENV_ROUTE_KEY.'='.$this->routeLocale);
    }

    public function test_a_page_without_a_menu_route_is_not_found(): void
    {
        $inMenu = $this->pageInMenu('Zzsearchpage in menu', 'zz-in-menu');
        $notInMenu = Page::factory()->create(['language' => 'nl', 'publish' => 1, 'title' => 'Zzsearchpage error', 'menuroute' => null]);

        $ids = $this->found('Zzsearchpage', 'pages');

        $this->assertContains($inMenu->id, $ids);
        $this->assertNotContains($notInMenu->id, $ids, 'A page no menu links (the error page, a module page).');
    }

    public function test_a_text_custom_field_is_searched(): void
    {
        $field = DB::table('lara_resource_entity_custom_fields')
            ->join('lara_resource_entities', 'lara_resource_entities.id', '=', 'lara_resource_entity_custom_fields.entity_id')
            ->where('lara_resource_entities.resource_slug', 'blogs')
            ->whereIn('field_type', ['string', 'text', 'textarea', 'richeditor', 'richeditormin'])
            ->value('field_name') ?? $this->markTestSkipped('No text custom field on blogs.');

        $blog = Blog::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_to' => null, $field => 'zzcustomsearchvalue']);

        $this->assertContains($blog->id, $this->found('zzcustomsearchvalue', 'blogs'), "All results: the custom field {$field}.");
        $this->assertContains($blog->id, $this->found('zzcustomsearchvalue', 'blogs', 'blogs'), "One module's results: the custom field {$field}.");
    }

    public function test_a_page_result_links_to_its_menu_url(): void
    {
        $page = $this->pageInMenu('Zzsearchlink page', 'zz-search-link');

        $response = $this->get('/nl/searchresult?keywords=Zzsearchlink');

        $result = $response->viewData('data')->results->pages->objects->firstWhere('id', $page->id) ?? $this->fail('The page is not found.');
        $this->assertSame(url('nl/zz-search-link'), $result->searchurl);
        $response->assertSee('href="'.url('nl/zz-search-link').'"', false);
        $response->assertDontSee('?slug='.$page->slug, false);
    }

    public function test_the_page_results_have_the_front_title_of_pages_as_heading(): void
    {
        $this->pageInMenu('Zzsearchheading page', 'zz-search-heading');

        $response = $this->get('/nl/searchresult?keywords=Zzsearchheading');

        $response->assertOk();
        $response->assertSee(ucfirst(_q('lara-app::pages.entity.title')));
        $response->assertDontSee('_title');
    }

    /**
     * nsd: a published page whose menu item has no route (unpublished) has no menu url, and its own
     * route is a preview: the result was a link to a route that does not exist (a 500).
     */
    public function test_a_page_whose_menu_item_has_no_route_is_left_out(): void
    {
        $page = $this->pageInMenu('Zzsearchnoroute page', 'zz-search-no-route');
        MenuItem::where('object_id', $page->id)->where('type', MenuItemType::Page->value)->update(['route' => '']);

        $response = $this->get('/nl/searchresult?keywords=Zzsearchnoroute');

        $response->assertOk();
        $this->assertNotContains($page->id, $response->viewData('data')->results->pages->objects->pluck('id')->all());
    }

    /**
     * gain: the excerpt was cut at 150 bytes, which can split a character, and kept v8's line breaks.
     */
    public function test_the_excerpt_is_cut_at_whole_characters(): void
    {
        $page = $this->pageInMenu('Zzsearchexcerpt page', 'zz-search-excerpt');
        $page->update(['body' => "<p>Zzsearchexcerpt\r\nx".str_repeat('é', 200).'</p>']);

        $response = $this->get('/nl/searchresult?keywords=Zzsearchexcerpt');

        $response->assertOk();
        $response->assertSee('Zzsearchexcerpt x'.str_repeat('é', 133).'...', false);
    }

    /**
     * A published page with a menu item (a copy of the Dutch home item).
     */
    private function pageInMenu(string $title, string $route): Page
    {
        $home = MenuItem::where('type', MenuItemType::Page->value)->where('language', 'nl')->where('is_home', 1)->first()
            ?? $this->markTestSkipped('No Dutch home page in a menu in the test database.');
        $page = Page::factory()->create(['language' => 'nl', 'publish' => 1, 'title' => $title, 'menuroute' => $route]);
        $item = $home->replicate();
        $item->fill(['is_home' => 0, 'route' => $route, 'object_id' => $page->id, 'title' => $title]);
        $item->saveQuietly();

        return $page;
    }

    /**
     * The ids found for a resource.
     *
     * @return array<int, int>
     */
    private function found(string $keywords, string $resourceSlug, ?string $resource = null): array
    {
        $path = '/nl/searchresult'.($resource ? '/'.$resource : '').'?keywords='.urlencode($keywords);

        $response = $this->get($path);
        $response->assertOk();
        $this->assertStringStartsWith('special.search', Route::current()?->getName() ?? '(none)');

        $results = $response->viewData('data')->results;

        if (! isset($results->$resourceSlug)) {
            $this->fail("No {$resourceSlug} in the search results of {$path}: is it in the main menu?");
        }

        return $results->$resourceSlug->objects->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}

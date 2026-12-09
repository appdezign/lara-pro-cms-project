<?php

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Lara\App\Models\Event;
use Lara\App\Models\Product;
use Lara\Common\Models\ObjectVideofile;
use Lara\Common\Models\Page;
use Lara\Common\Models\User;
use Mcamara\LaravelLocalization\LaravelLocalization;
use Tests\TestCase;

/**
 * Views of the base theme that crashed on content the v8 migrations brought in (records without a
 * relation, lists without terms, ...). Rendered through the content routes, which need no menu item
 * (they are previews: the admin is logged in).
 *
 * The routing locale is set before the application is created (see FrontSearchTest), so the writes
 * stay inside the transaction.
 */
class BaseThemeRenderTest extends TestCase
{
    use DatabaseTransactions;

    private string|false $routeLocale;

    protected function setUp(): void
    {
        $this->routeLocale = getenv(LaravelLocalization::ENV_ROUTE_KEY);
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=nl');

        parent::setUp();

        $this->assertGreaterThan(0, DB::transactionLevel(), 'These tests write: they must run inside a transaction.');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv($this->routeLocale === false ? LaravelLocalization::ENV_ROUTE_KEY : LaravelLocalization::ENV_ROUTE_KEY.'='.$this->routeLocale);
    }

    public function test_an_event_whose_location_is_gone_renders_without_a_map(): void
    {
        $event = Event::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay(), 'location_id' => 0]);

        $response = $this->getContentObject('events', $event->slug);

        $response->assertDontSee('map-canvas', false);
    }

    public function test_an_event_whose_location_has_no_geolocation_renders_without_a_map(): void
    {
        $event = Event::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay()]);
        $event->location->update(['geo_latitude' => null, 'geo_longitude' => null]);

        $response = $this->getContentObject('events', $event->slug);

        $response->assertSee($event->location->title);
        $response->assertDontSee('map-canvas', false);
    }

    public function test_dates_have_the_month_names_of_the_language(): void
    {
        $event = Event::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay(), 'startdate' => '2027-03-15', 'enddate' => '2027-03-16']);

        $response = $this->getContentObject('events', $event->slug);

        $response->assertSee('15 maart 2027');
        $response->assertDontSee('March');
    }

    public function test_a_page_without_gallery_images_has_no_gallery_block(): void
    {
        $page = Page::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay()]);
        $this->actingAs(User::where('name', 'admin')->firstOrFail());

        $response = $this->get('/nl/content/pages/'.$page->id);

        $response->assertOk();
        $this->assertSame('content.pages.show', Route::current()?->getName());
        $response->assertDontSee('class="gallery', false);
    }

    public function test_a_page_with_a_video_file_plays_it(): void
    {
        $page = Page::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay()]);
        $this->addVideoFile($page, 'pages/video/zz-page.mp4');
        $this->actingAs(User::where('name', 'admin')->firstOrFail());

        $response = $this->get('/nl/content/pages/'.$page->id);

        $response->assertOk();
        $response->assertSee('pages/video/zz-page.mp4"', false);
    }

    public function test_a_product_with_a_video_file_plays_it(): void
    {
        $product = Product::factory()->create(['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay()]);
        $this->addVideoFile($product, 'products/video/zz-product.mp4');

        $response = $this->getContentObject('products', $product->slug);

        $response->assertSee('products/video/zz-product.mp4"', false);
    }

    private function addVideoFile(Model $object, string $filename): void
    {
        ObjectVideofile::create([
            'entity_type' => $object::class,
            'entity_id' => $object->id,
            'entity_videofiles' => [['vidfile_filename' => $filename, 'vidfile_original' => basename($filename), 'vidfile_date' => now()->toDateTimeString()]],
        ]);
    }

    private function getContentObject(string $resourceSlug, string $slug): TestResponse
    {
        // without a menu item the content route is a preview, for a logged-in user only
        $this->actingAs(User::where('name', 'admin')->firstOrFail());

        $response = $this->get('/nl/content/'.$resourceSlug.'/'.$slug.'.html');

        $response->assertOk();
        $this->assertSame('contenttag.'.$resourceSlug.'.index.show', Route::current()?->getName());

        return $response;
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Mcamara\LaravelLocalization\LaravelLocalization;
use Tests\TestCase;

/**
 * Only published languages are routed (PublishedLocales): a URL in an unpublished language is a
 * plain 404 of the default language, and `lara:route:cache` builds no cache for it.
 *
 * English is unpublished for real (committed): the routes are built when the application boots,
 * and the route cache command reads them in a fresh application with its own connection, so a
 * change inside a transaction would not be seen. tearDown() publishes English again.
 */
class UnpublishedLanguageRoutesTest extends TestCase
{
    private string $cacheDirectory;

    private ?string $previousRoutesCachePath;

    protected function setUp(): void
    {
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=en');

        parent::setUp();

        DB::table('lara_sys_languages')->where('code', 'en')->update(['publish' => 0]);

        $this->refreshApplication();
    }

    protected function tearDown(): void
    {
        DB::table('lara_sys_languages')->where('code', 'en')->update(['publish' => 1]);

        if (isset($this->cacheDirectory)) {
            $this->setRoutesCachePath($this->previousRoutesCachePath);
            File::deleteDirectory($this->cacheDirectory);
        }

        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=');

        parent::tearDown();
    }

    public function test_a_url_in_an_unpublished_language_is_a_plain_404(): void
    {
        Log::spy();

        $this->get('/en')->assertNotFound();
        $this->get('/en/news')->assertNotFound();

        Log::shouldNotHaveReceived('error');
    }

    public function test_a_url_in_an_unpublished_language_is_not_redirected_to_the_language_of_the_session(): void
    {
        $this->withSession(['locale' => 'nl'])->get('/en/news')->assertNotFound();
    }

    public function test_a_published_language_is_still_routed(): void
    {
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=nl');
        $this->refreshApplication();

        $this->get('/nl')->assertOk();
    }

    public function test_the_route_cache_has_no_file_for_an_unpublished_language(): void
    {
        $this->previousRoutesCachePath = $_SERVER['APP_ROUTES_CACHE'] ?? $_ENV['APP_ROUTES_CACHE'] ?? (getenv('APP_ROUTES_CACHE') ?: null);
        $this->cacheDirectory = storage_path('framework/testing/route-cache-unpublished-'.getmypid());
        File::ensureDirectoryExists($this->cacheDirectory);
        $this->setRoutesCachePath($this->cacheDirectory.'/routes-v7.php');

        // the cache of the time English was still published
        File::put($this->cacheDirectory.'/routes-v7_en.php', '<?php // stale cache');

        $this->artisan('lara:route:cache')->assertSuccessful();

        $this->assertFileExists($this->cacheDirectory.'/routes-v7_nl.php');
        $this->assertFileDoesNotExist($this->cacheDirectory.'/routes-v7_en.php');
    }

    private function setRoutesCachePath(?string $path): void
    {
        if ($path === null) {
            unset($_SERVER['APP_ROUTES_CACHE'], $_ENV['APP_ROUTES_CACHE']);
            putenv('APP_ROUTES_CACHE');

            return;
        }

        $_SERVER['APP_ROUTES_CACHE'] = $_ENV['APP_ROUTES_CACHE'] = $path;
        putenv('APP_ROUTES_CACHE='.$path);
    }
}

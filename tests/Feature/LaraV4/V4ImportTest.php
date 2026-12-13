<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4ContentImporter;
use App\Console\Commands\LaraV4\Support\V4MediaImporter;
use App\Console\Commands\LaraV4\Support\V4MenuImporter;
use App\Console\Commands\LaraV4\Support\V4ObjectImporter;
use App\Console\Commands\LaraV4\Support\V4RelatedImporter;
use App\Console\Commands\LaraV4\Support\V4Site;
use App\Console\Commands\LaraV4\Support\V4Source;
use App\Console\Commands\LaraV4\Support\V4SystemImporter;
use App\Console\Commands\LaraV4\Support\V4Targets;
use App\Console\Commands\LaraV4\Support\V4UrlRewriter;
use App\Console\Commands\LaraV4\Support\V4UserImporter;
use App\Console\Commands\LaraV4\Support\V4Verifier;
use App\Console\Commands\LaraV8\Support\DemoStandardTypes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Lara\Common\Models\User;
use Tests\Feature\LaraV4\Concerns\UsesV4Fixture;
use Tests\TestCase;
use Throwable;

/**
 * The lara:v4:import steps on throwaway databases: source the v4 fixture (UsesV4Fixture),
 * target lara_v4_build_test, an essential base with the kept demo types (gallery, video,
 * contactform) written back as lara:v4:prepare-target does. Images go to a temporary public
 * disk. Every step runs twice in a row; the second run must change nothing.
 *
 * Skipped when the MySQL user cannot create databases.
 */
class V4ImportTest extends TestCase
{
    /** The v4 fixture (UsesV4Fixture); a subclass runs the same tests on another schema. */
    protected const V4_FIXTURE = 'v4_fixture';

    /** Main menu items a subclass's fixture adds. */
    protected const EXTRA_MENU_ITEMS = [];

    /** Whether the fixture's widgets have a link (widgets_meta url, url_title). */
    protected const WIDGET_LINKS = true;

    use UsesV4Fixture;

    private const TARGET = 'lara_v4_build_test';

    private const STEPS = ['users', 'content', 'media', 'objects', 'menus', 'related', 'settings', 'urls'];

    protected static bool $built = false;

    /** @var array<string, list<array{level: string, entity: string, message: string}>> step => first run */
    protected static array $first = [];

    /** @var array<string, list<array{level: string, entity: string, message: string}>> step => second run */
    protected static array $second = [];

    protected static ?string $diskPath = null;

    protected static ?V4Site $site = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useV4Fixture(static::V4_FIXTURE);

        // the demo definition of the kept types, read from the test database (a demo install)
        $captured = static::$built ? null : DemoStandardTypes::capture($this->keptTypes());

        try {
            DB::statement('CREATE DATABASE IF NOT EXISTS `'.self::TARGET.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $e) {
            $this->markTestSkipped('Cannot create the test database: '.$e->getMessage());
        }

        $default = config('database.default');
        config(["database.connections.{$default}.database" => self::TARGET]);
        DB::purge($default);

        static::$diskPath ??= sys_get_temp_dir().'/lara-v4-disk-'.uniqid();
        config(['filesystems.disks.public.root' => static::$diskPath]);
        Storage::forgetDisk('public');

        if (! static::$built) {
            static::$built = true;
            $this->build($captured);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (static::$diskPath !== null) {
            exec('rm -rf '.escapeshellarg(static::$diskPath));
        }

        parent::tearDownAfterClass();
    }

    /**
     * The demo types the throwaway target keeps (lara:v4:prepare-target keeps those the fixture uses).
     *
     * @return list<string>
     */
    protected function keptTypes(): array
    {
        return ['gallery', 'video', 'contactform'];
    }

    /**
     * The site's own changes to the target after the kept types are restored (none here).
     */
    protected function afterRestore(): void {}

    /**
     * The site's quote form (hagelbestendigdak.com builds quoteforms in scripts/site-types.php): a
     * copy of the contact form's entity and views, enough for the menu import.
     */
    private function quoteFormType(): void
    {
        $contact = DB::table('lara_resource_entities')->where('resource_slug', 'contactforms')->first();
        $entity = array_merge((array) $contact, ['title' => 'Quoteforms', 'resource_slug' => 'quoteforms', 'label_single' => 'quoteform']);
        unset($entity['id']);
        $id = DB::table('lara_resource_entities')->insertGetId($entity);

        foreach (DB::table('lara_resource_entity_views')->where('entity_id', $contact->id)->get() as $view) {
            $row = array_merge((array) $view, ['entity_id' => $id]);
            unset($row['id']);
            DB::table('lara_resource_entity_views')->insert($row);
        }
    }

    /**
     * The test's v4-site.php.
     *
     * @return array<string, mixed>
     */
    protected function siteSettings(): array
    {
        return [
            'skip' => ['pages' => [51], 'categories' => [606]],
            'unpublish' => ['gallery' => [102]],
            'publish' => ['pages' => [60]],
            'users' => ['webmaster', 'redactie' => 'redactie@client.test'],
            'redirects' => ['/nl/oud.html' => '/nl'],
            'hidden' => [6260, 6264],
            'as_page' => [6262],
            'as_widget' => [62 => 'content_bottom'],
            'module_text' => [6250 => 63],
            'menu_items' => [['id' => 990001, 'parent' => 'contact', 'title' => 'Belmij', 'slug' => 'belmij', 'form' => 'contactforms', 'publish' => false]],
        ];
    }

    /**
     * @param  array<string, mixed>  $captured
     */
    private function build(array $captured): void
    {
        Artisan::call('migrate:fresh', ['--force' => true, '--path' => 'laracms/core/src/common/Database/Migrations']);
        Artisan::call('db:seed', ['--force' => true, '--class' => '\\Lara\\Common\\Database\\Seeders\\DatabaseCommonSeeder']);
        DemoStandardTypes::restore($captured, base_path('laracms/app/Database/Migrations'));
        $this->quoteFormType();
        $this->afterRestore();

        $site = static::$site = new V4Site($this->siteSettings());

        foreach (self::STEPS as $step) {
            foreach (['first', 'second'] as $run) {
                $source = new V4Source;
                $targets = new V4Targets($source, $site);
                $importer = match ($step) {
                    'users' => new V4UserImporter($source, $site),
                    'content' => new V4ContentImporter($source, $targets, $site),
                    'media' => new V4MediaImporter($source, $targets, $site),
                    'objects' => new V4ObjectImporter($source, $targets, $site),
                    'menus' => new V4MenuImporter($source, $targets, $site),
                    'related' => new V4RelatedImporter($source, $targets, $site),
                    'settings' => new V4SystemImporter($source),
                    'urls' => new V4UrlRewriter($source, $targets),
                };

                // the second run later in time: a value taken from the clock would differ
                Carbon::setTestNow($run === 'second' ? now()->addMinutes(5) : null);
                static::${$run}[$step] = $importer->run(fresh: true);
                Carbon::setTestNow();
            }
        }
    }

    public function test_a_second_run_changes_nothing(): void
    {
        foreach (self::STEPS as $step) {
            $changes = array_filter(static::$second[$step], fn (array $line): bool => in_array($line['level'], ['create', 'update'], true));

            $this->assertSame([], array_values($changes), "Step {$step} changed something on its second run.");
        }
    }

    public function test_the_named_users_are_imported_by_email_with_their_role(): void
    {
        $webmaster = User::where('email', 'webmaster@example.test')->firstOrFail();

        $this->assertTrue($webmaster->hasRole('superadmin'), 'v4 isadmin → superadmin');
        $this->assertTrue(User::where('email', 'redactie@client.test')->firstOrFail()->hasRole('webmaster'), 'the address v4-site.php gives');
        $this->assertFalse(User::where('email', 'redactie@example.test')->exists());
        $this->assertFalse(User::where('name', 'oud')->exists(), 'a user v4-site.php does not name is not imported');
    }

    public function test_pages_keep_their_id_and_skipped_pages_are_left_out(): void
    {
        $this->assertEqualsCanonicalizing([4, 43, 60, 61, V4ContentImporter::MODULE_PAGE_ID + 6262], DB::table('lara_content_pages')->where('cgroup', 'page')->pluck('id')->all(), 'page 51 skipped; the seed pages removed (fresh); the as_page item added');

        $home = DB::table('lara_content_pages')->find(4);
        $this->assertSame('welkom-bij-fixture', $home->slug);
        $this->assertSame(1, (int) $home->ishome);
        $this->assertSame('/', $home->menuroute);
        $this->assertSame(1, (int) DB::table('lara_content_pages')->find(60)->publish, 'unpublished in v4, published by v4-site.php publish');
        $this->assertSame(User::where('email', 'webmaster@example.test')->value('id'), (int) $home->user_id);
    }

    public function test_module_items_get_a_module_page(): void
    {
        $slugs = DB::table('lara_content_pages')->where('cgroup', 'module')->pluck('slug', 'id')->all();

        $this->assertSame('galleries-index-module-nl', $slugs[V4ContentImporter::MODULE_PAGE_ID + 6250] ?? null);
        $this->assertSame('contactforms-form-module-nl', $slugs[V4ContentImporter::MODULE_PAGE_ID + 6238] ?? null);
        $this->assertSame('<p>Teststraat 1</p>', DB::table('lara_content_pages')->where('id', V4ContentImporter::MODULE_PAGE_ID + 6238)->value('body'), 'the text of page contactgegevens, as v4 shows it above the form');
    }

    public function test_albums_keep_their_dates_and_the_site_can_unpublish_one(): void
    {
        $albums = DB::table('lara_content_galleries')->orderBy('id')->get()->keyBy('id');

        $this->assertSame('2025-03-01 10:00:00', $albums[101]->publish_from);
        $this->assertSame(0, (int) $albums[102]->publish, 'unpublished by v4-site.php');
        $this->assertSame(0, (int) $albums[103]->publish);
        $this->assertSame('2023-01-01 10:00:00', $albums[103]->publish_from, 'zero v4 dates: the oldest media date');

        $gallery = DB::table('lara_resource_entities')->where('resource_slug', 'galleries')->first();
        $this->assertSame('publish_from', $gallery->sort_primary_field);
        $this->assertSame('desc', $gallery->sort_primary_order);
    }

    public function test_a_text_page_can_be_imported_as_a_widget(): void
    {
        $widget = DB::table('lara_blocks_widgets')->find(V4ContentImporter::MODULE_PAGE_ID + 62);

        $this->assertNotNull($widget, 'page 62 as widget 900062');
        $this->assertSame('Intro vacatures', $widget->title);
        $this->assertSame('<p>Werken bij Fixture.</p>', $widget->body);
        $this->assertSame('content_bottom', $widget->hook);
        $this->assertSame(0, (int) $widget->publish, 'as its v4 page');
        $this->assertFalse(DB::table('lara_content_pages')->where('id', 62)->exists(), 'not a page');
        $this->assertFalse(DB::table('lara_menu_menu_items')->whereIn('id', [6290, 6291])->exists(), 'its menu item left out, and the folder with nothing else below it');
        $this->assertContains("v4 folder 6290 'Tekstblokken' (/nl/tekstblokken/) not imported: nothing below it is.", collect(static::$first['menus'])->pluck('message')->all());
    }

    public function test_a_module_page_can_get_the_text_of_a_v4_page(): void
    {
        $this->assertSame('<p>Onze albums.</p>', DB::table('lara_content_pages')->where('id', V4ContentImporter::MODULE_PAGE_ID + 6250)->value('body'), 'page 63 is the intro of the albums');
    }

    public function test_sliders_follow_the_v4_hero(): void
    {
        $slider = DB::table('lara_blocks_sliders')->find(31);

        $this->assertSame('caption', $slider->type);
        $this->assertSame('Het stadion', $slider->caption, 'image_content: the short text, not the slider caption');
        $this->assertStringContainsString('slider_caption', collect(static::$first['content'])->pluck('message')->implode("\n"));
    }

    public function test_album_photos_keep_the_v4_order_and_featured_photo(): void
    {
        $paths = fn (int $album, string $type): array => DB::table('lara_object_images')
            ->join('curator', 'curator.id', '=', 'lara_object_images.media_id')
            ->where('mediable_id', $album)->where('lara_object_images.type', $type)->where('mediable_type', 'like', '%Gallery')
            ->orderBy('order')->pluck('curator.path')->all();

        // DESC with equal dates: by media id
        $this->assertSame(['galleries/9001_eerste.jpg', 'galleries/9002_tweede.jpg', 'galleries/9003_derde.jpg'], $paths(101, 'gallery'));
        $this->assertSame(['galleries/9001_eerste.jpg'], $paths(101, 'featured'));
        $this->assertSame(['galleries/9004_vierde.jpg', 'galleries/9005_vijfde.jpg'], $paths(102, 'gallery'));
        $this->assertSame(['galleries/9005_vijfde.jpg'], $paths(102, 'featured'));
        $this->assertSame([], $paths(103, 'gallery'), 'the missing file is not imported');

        Storage::disk('public')->assertExists('galleries/9002_tweede.jpg');
        $this->assertSame('Tweede foto, met tekst', DB::table('curator')->where('path', 'galleries/9002_tweede.jpg')->value('caption'));
        $this->assertNull(DB::table('curator')->where('path', 'galleries/9001_eerste.jpg')->value('caption'), 'the file name is no caption');
    }

    public function test_categories_become_tags_with_their_links(): void
    {
        $tags = DB::table('lara_object_tags')->pluck('resource_slug', 'id')->all();

        $this->assertSame('galleries', $tags[604] ?? null);
        $this->assertSame('sliders', $tags[463] ?? null);
        $this->assertArrayNotHasKey(606, $tags, 'left out by v4-site.php');
        $this->assertArrayNotHasKey(489, $tags, 'docs: no v10 records');
        $this->assertSame(2, DB::table('lara_object_taggables')->where('entity_id', 101)->where('entity_type', 'like', '%Gallery')->whereIn('tag_id', [604, 605])->count());
    }

    public function test_seo_of_records_and_module_items(): void
    {
        $this->assertSame('Welkom bij Fixture', DB::table('lara_object_seo')->where('model_id', 4)->value('title'));
        $this->assertSame('Portfolio', DB::table('lara_object_seo')->where('model_id', V4ContentImporter::MODULE_PAGE_ID + 6250)->value('title'));
        $this->assertFalse(DB::table('lara_object_seo')->where('model_id', 99)->exists());
    }

    public function test_the_main_menu_and_its_redirects(): void
    {
        $items = DB::table('lara_menu_menu_items')->orderBy('lft')->get()->keyBy('id');

        $this->assertEqualsCanonicalizing([6046, 6238, 6242, 6250, 6252, 6260, 6262, 6264, 990001, ...static::EXTRA_MENU_ITEMS], $items->keys()->all(), 'other groups, page 51 and the seed items left out; the site item added');
        $this->assertSame(1, (int) $items[6046]->is_home);
        $this->assertSame('entity', $items[6250]->type);
        $this->assertSame('form', $items[6238]->type);
        $this->assertSame('contact/contactgegevens', $items[6242]->route);
        $this->assertSame((int) $items[6238]->id, (int) $items[6242]->parent_id);

        // the site's own item: the last child of its parent, unpublished
        $this->assertSame('contact/belmij', $items[990001]->route);
        $this->assertSame('form', $items[990001]->type);
        $this->assertSame(0, (int) $items[990001]->publish);
        $this->assertSame((int) $items[6238]->id, (int) $items[990001]->parent_id);
        $this->assertGreaterThan((int) $items[6242]->rgt, (int) $items[990001]->lft);
        $this->assertLessThan((int) $items[6238]->rgt, (int) $items[990001]->rgt);

        $redirects = DB::table('seo_redirects')->pluck('to_path', 'from_path')->all();
        $this->assertSame('/nl', $redirects['/nl/home.html']);
        $this->assertSame('/nl/contact', $redirects['/nl/contact/contactgegevens.html'], 'unpublished: to its parent');
        $this->assertSame('/nl', $redirects['/nl/video.html'], 'unpublished at the top: home');
        $this->assertSame('/nl', $redirects['/nl/oud.html'], 'from v4-site.php');

        // hidden by v4-site.php: unpublished (out of the navigation), its own route kept, its page published
        $this->assertSame(0, (int) $items[6260]->publish);
        $this->assertSame('colofon', $items[6260]->route);
        $this->assertSame('/nl/colofon', $redirects['/nl/colofon.html'], 'hidden: to its own route, not to home');
        $this->assertSame(1, (int) DB::table('lara_content_pages')->where('id', 61)->value('publish'));
        $this->assertArrayNotHasKey('/nl/portfolio/album-nieuwste-eerst.html', $redirects, 'an unchanged album URL needs no redirect');
    }

    public function test_a_quote_form_item_is_a_form_of_the_site_type(): void
    {
        $item = DB::table('lara_menu_menu_items')->find(6264);
        $entity = DB::table('lara_resource_entities')->where('resource_slug', 'quoteforms')->first();

        $this->assertSame('form', $item->type);
        $this->assertSame((int) $entity->id, (int) $item->entity_id);
        $this->assertSame((int) DB::table('lara_resource_entity_views')->where('entity_id', $entity->id)->where('method', 'form')->orderBy('id')->value('id'), (int) $item->entity_view_id);
        $this->assertSame('offerte', $item->route);
        $this->assertSame(0, (int) $item->publish, 'hidden: out of the navigation');
        $this->assertSame('/nl/offerte', DB::table('seo_redirects')->where('from_path', '/nl/offerte.html')->value('to_path'));

        $page = DB::table('lara_content_pages')->where('slug', 'quoteforms-form-module-nl')->first();
        $this->assertNotNull($page, 'the form gets its module page');
        $this->assertSame('Offerte', DB::table('lara_object_seo')->where('model_id', $page->id)->value('title'));
    }

    public function test_a_module_item_without_a_type_can_be_imported_as_a_page(): void
    {
        $id = V4ContentImporter::MODULE_PAGE_ID + 6262;
        $page = DB::table('lara_content_pages')->find($id);

        $this->assertSame('Occasions', $page->title);
        $this->assertSame('occasions', $page->slug);
        $this->assertSame('page', $page->cgroup);
        $this->assertSame(1, (int) $page->publish);
        $this->assertSame('/occasions', $page->menuroute);

        $item = DB::table('lara_menu_menu_items')->find(6262);
        $this->assertSame('page', $item->type);
        $this->assertSame($id, (int) $item->object_id);
        $this->assertSame('occasions', $item->route);

        $this->assertSame('/nl/occasions', DB::table('seo_redirects')->where('from_path', '/nl/occasions.html')->value('to_path'));
        $this->assertSame('Occasion aanschaffen', DB::table('lara_object_seo')->where('model_id', $id)->value('title'), 'the menu item SEO');
    }

    public function test_widgets_keep_their_link(): void
    {
        $widgets = DB::table('lara_blocks_widgets')->get()->keyBy('id');

        $this->assertNull($widgets[19]->linkurl, "a link '#' is no link");
        $this->assertNull($widgets[19]->linktext, "no link, no text (v4 url_title '0')");
        $this->assertSame(static::WIDGET_LINKS ? '/nl/contact' : null, $widgets[20]->linkurl, 'the v4 URL of an unpublished page: its redirect');
        $this->assertSame(static::WIDGET_LINKS ? 'Lees meer' : null, $widgets[20]->linktext);
    }

    public function test_widgets_get_the_hook_and_type_the_admin_requires(): void
    {
        $widgets = DB::table('lara_blocks_widgets')->get()->keyBy('id');

        $this->assertSame('home1', $widgets[19]->hook, 'the v4 area');
        $this->assertSame('home2', $widgets[20]->hook);
        $this->assertSame('text', $widgets[19]->type);
    }

    public function test_attachments_become_related_items(): void
    {
        $related = fn (int $page): ?object => DB::table('lara_object_related')->where('entity_type', 'like', '%Page')->where('entity_id', $page)->first();
        $json = fn (?string $value): array => json_decode((string) $value, true) ?? [];

        $home = $related(4);
        $this->assertNotNull($home, collect(static::$first['related'])->pluck('message')->implode("\n"));
        $this->assertSame([], $json($home->related_page_objects));
        $this->assertSame([['object_id' => 101, 'resource_slug' => 'galleries']], array_map(fn (array $item): array => collect($item)->sortKeys()->all(), $json($home->related_entity_objects)));
        $this->assertSame([['module_page_menu_id' => 6238]], $json($home->related_entities), 'page 43 redirects to the contact form');

        if (Schema::hasColumn('lara_object_related', 'related_urls')) {
            $this->assertSame([['title' => 'Rijksdienst voor het wegverkeer', 'url' => 'https://www.rdw.nl/']], array_map(fn (array $item): array => collect($item)->sortKeys()->all(), $json($home->related_urls)));
        } else {
            $this->assertStringContainsString("link 'Rijksdienst voor het wegverkeer' (https://www.rdw.nl/) needs related URLs", collect(static::$first['related'])->pluck('message')->implode("\n"));
        }

        $this->assertSame([['page_object_id' => 4]], $json($related(61)->related_page_objects));
        $this->assertSame([['module_page_menu_id' => 6238]], $json($related(61)->related_entities), 'v4 module 99: the menu item of template 137');
        $this->assertNull($related(51), 'a skipped page has no related items');

        $this->assertSame(1, (int) DB::table('lara_resource_entities')->where('resource_slug', 'pages')->value('objrel_has_related'));
        $this->assertSame(1, (int) DB::table('lara_resource_entities')->where('resource_slug', 'galleries')->value('objrel_is_relatable'));
    }

    public function test_settings_and_languages(): void
    {
        $settings = DB::table('lara_sys_settings')->pluck('value', 'key')->all();

        $this->assertSame('Fixture Fotografie', $settings['company_name']);
        $this->assertSame('info@example.test', $settings['company_email']);
        $this->assertNotSame('Niet gepubliceerd', $settings['company_city'] ?? null, 'unpublished v4 setting');
        $this->assertSame(0, (int) DB::table('lara_sys_languages')->where('code', 'en')->value('publish'));
        $this->assertStringContainsString("'company_fax'", collect(static::$first['settings'])->pluck('message')->implode("\n"));
    }

    public function test_a_page_with_one_photo_gets_it_as_featured_image_without_a_gallery(): void
    {
        $types = DB::table('lara_object_images')->where('mediable_id', 4)->where('mediable_type', 'like', '%Page')->pluck('type')->all();

        $this->assertSame(['featured'], $types, 'v4 feat_img.php shows a gallery outside albums only from two photos on');
    }

    public function test_urls_in_the_text_are_rewritten(): void
    {
        $body = (string) DB::table('lara_content_pages')->where('id', 4)->value('body');

        $this->assertStringContainsString('href="/nl/contact"', $body);
        $this->assertStringContainsString('href="/nl/portfolio/album-nieuwste-eerst.html"', $body, 'own host removed, unchanged record URL kept');
        $this->assertStringContainsString('src="/storage/pages/9101_kantoor.jpg"', $body);
        $this->assertStringNotContainsString('/cms/media', $body);
        $this->assertSame([], array_filter(static::$first['urls'], fn (array $line): bool => $line['level'] === 'warning'));
    }

    public function test_pages_core_makes_itself_are_kept_and_not_reported(): void
    {
        $page = (array) DB::table('lara_content_pages')->where('id', 4)->first();
        DB::table('lara_content_pages')->insert([...$page, 'id' => 999901, 'cgroup' => 'email', 'slug' => 'contactforms-email-nl', 'title' => 'Contactforms Email Title']);

        $source = new V4Source;
        $report = (new V4ContentImporter($source, new V4Targets($source, static::$site), static::$site))->run(fresh: true);

        $this->assertTrue(DB::table('lara_content_pages')->where('id', 999901)->exists());
        $this->assertSame([], array_values(array_filter($report, fn (array $line): bool => str_contains($line['message'], 'does not have'))));

        DB::table('lara_content_pages')->where('id', 999901)->delete();
    }

    protected function verifier(): V4Verifier
    {
        $source = new V4Source;

        return new V4Verifier($source, new V4Targets($source, static::$site), static::$site);
    }

    public function test_verify_finds_nothing_after_the_import(): void
    {
        $report = $this->verifier()->run(['counts', 'sync', 'albums', 'media', 'files', 'links']);

        $this->assertSame([], array_values(array_filter($report, fn (array $line): bool => $line['level'] !== 'ok')));
        $this->assertContains('albums', array_column($report, 'entity'));
    }

    public function test_verify_finds_a_changed_photo_order_and_a_missing_file(): void
    {
        $model = DB::table('lara_resource_entities')->where('resource_slug', 'galleries')->value('model_class');
        $links = DB::table('lara_object_images')->where('mediable_type', $model)->where('mediable_id', 101)->where('type', 'gallery')->orderBy('order')->get();
        DB::table('lara_object_images')->where('id', $links[0]->id)->update(['order' => 9]);
        Storage::disk('public')->move('galleries/9004_vierde.jpg', 'galleries/9004_weg.jpg');

        try {
            $report = collect($this->verifier()->run(['albums', 'media']))->keyBy('entity');
        } finally {
            DB::table('lara_object_images')->where('id', $links[0]->id)->update(['order' => $links[0]->order]);
            Storage::disk('public')->move('galleries/9004_weg.jpg', 'galleries/9004_vierde.jpg');
        }

        $this->assertSame('error', $report['albums']['level']);
        $this->assertStringContainsString('album 101: same photos, other order', $report['albums']['message']);
        $this->assertSame('error', $report['curator']['level']);
        $this->assertStringContainsString('galleries/9004_vierde.jpg', $report['curator']['message']);
    }

    public function test_verify_requests_every_old_url(): void
    {
        Http::fake([
            'https://site.test/nl/video.html' => Http::response('', 500),
            '*' => Http::response('', 200),
        ]);

        $line = $this->verifier()->run(['urls'], 'https://site.test')[0];

        $this->assertSame('error', $line['level']);
        $this->assertStringContainsString('/nl/video.html → 500', $line['message']);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://site.test/nl/portfolio/album-nieuwste-eerst.html');
        Http::assertSent(fn ($request): bool => $request->url() === 'https://site.test/nl/oud.html');
        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'verborgen-album'));
    }
}

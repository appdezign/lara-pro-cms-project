<?php

namespace Tests\Feature;

use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Lara\App\Models\Blog;
use Lara\Common\Models\ObjectImage;
use Lara\Common\Models\Tag;
use Lara\Common\Models\User;
use Mcamara\LaravelLocalization\LaravelLocalization;
use Tests\TestCase;

/**
 * The front API (auth:api, a user's api_token): published objects with their SEO, images and
 * files; the list filtered by a tag of the entity, as another Lara site imports them.
 */
class FrontApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $token;

    private string|false $routeLocale;

    protected function setUp(): void
    {
        // the API routes carry the locale prefix (/nl/api/…), as in a request
        $this->routeLocale = getenv(LaravelLocalization::ENV_ROUTE_KEY);
        putenv(LaravelLocalization::ENV_ROUTE_KEY.'=nl');

        parent::setUp();
        Storage::fake('public');

        $this->token = Str::random(40);
        $user = User::query()->firstOrFail();
        DB::table('lara_auth_users')->where('id', $user->id)->update(['api_token' => $this->token]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv($this->routeLocale === false ? LaravelLocalization::ENV_ROUTE_KEY : LaravelLocalization::ENV_ROUTE_KEY.'='.$this->routeLocale);
    }

    public function test_the_list_is_filtered_by_a_tag_of_the_entity_and_needs_a_token(): void
    {
        $tagged = $this->blog('api-test-tagged');
        $other = $this->blog('api-test-other');
        $this->blog('api-test-unpublished', ['publish' => 0]);
        $tagged->terms()->attach($this->tag('blogs', 'api-test-lokaal'));
        $other->terms()->attach($this->tag('events', 'api-test-lokaal'));

        $this->getJson('/nl/api/blogs?tag=api-test-lokaal')->assertUnauthorized();

        $list = $this->getJson('/nl/api/blogs?tag=api-test-lokaal&limit=100&api_token='.$this->token)->assertOk()->json();

        $this->assertSame(['api-test-tagged'], array_column($list, 'slug'), 'Only the tag of this entity, published.');
        $this->assertSame($tagged->id, $list[0]['id']);
        $this->assertArrayHasKey('updated_at', $list[0]);
        $this->assertArrayHasKey('seo_title', $list[0]);
        $this->assertArrayNotHasKey('seo', $list[0], 'No loaded relations in the output.');

        $all = $this->getJson('/nl/api/blogs?limit=1000&api_token='.$this->token)->json();
        $this->assertContains('api-test-other', array_column($all, 'slug'));
        $this->assertNotContains('api-test-unpublished', array_column($all, 'slug'));
    }

    public function test_an_object_has_its_seo_images_and_files(): void
    {
        $blog = $this->blog('api-test-detail');
        $blog->seo()->updateOrCreate([], ['title' => 'SEO titel', 'description' => 'SEO tekst', 'focus_keyword' => 'vogels', 'additional_keywords' => ['weidevogels', 'kievit']]);
        $featured = $this->image($blog, 'featured', 'blogs/api-test-featured.jpg');
        $this->image($blog, 'gallery', 'blogs/api-test-gallery.jpg');
        $blog->files()->create(['entity_files' => [['doc_filename' => 'blogs/file/api-test.pdf', 'doc_original' => 'Test.pdf', 'doc_date' => '2026-12-03 00:00']]]);

        $object = $this->getJson('/nl/api/blogs/api-test-detail?image=full&media=true&files=true&api_token='.$this->token)->assertOk()->json();

        $this->assertSame([$blog->id, 'api-test-detail', 'SEO titel', 'SEO tekst', 'vogels, weidevogels, kievit'],
            [$object['id'], $object['slug'], $object['seo_title'], $object['seo_description'], $object['seo_keywords']]);
        $this->assertStringContainsString('api-test-featured.jpg', $object['image']);
        $this->assertStringContainsString('w=1920', $object['image']);
        $this->assertCount(1, $object['images']);

        $media = collect($object['media'])->keyBy('type');
        $this->assertSame(['featured', 'gallery'], $media->keys()->sort()->values()->all());
        $this->assertTrue($media['featured']['featured']);
        $this->assertSame(['api-test-featured.jpg', 'image/jpeg', 'Alt tekst', Storage::disk('public')->url('blogs/api-test-featured.jpg')],
            [$media['featured']['filename'], $media['featured']['mimetype'], $media['featured']['image_alt'], $media['featured']['original_url']]);

        $this->assertSame([Storage::disk('public')->url('blogs/file/api-test.pdf')], $object['attachments']);
        $this->assertSame('Test.pdf', $object['files'][0]['original']);

        $byId = $this->getJson('/nl/api/blogs/'.$blog->id.'?api_token='.$this->token)->assertOk()->json();
        $this->assertArrayNotHasKey('media', $byId, 'Media only on request.');
        $this->assertStringContainsString('w=1280', $byId['image']);
        $this->assertSame($featured->id, ObjectImage::where('mediable_id', $blog->id)->where('type', 'featured')->value('media_id'));
    }

    public function test_an_unpublished_or_unknown_object_is_not_found(): void
    {
        $this->blog('api-test-hidden', ['publish' => 0]);

        $this->getJson('/nl/api/blogs/api-test-hidden?api_token='.$this->token)->assertNotFound();
        $this->getJson('/nl/api/blogs/api-test-none?api_token='.$this->token)->assertNotFound();
    }

    public function test_the_core_apis_find_their_entity(): void
    {
        foreach (['page', 'sliders', 'ctas'] as $resource) {
            $this->getJson('/nl/api/'.$resource.'?limit=1&api_token='.$this->token)->assertOk();
        }

        $this->getJson('/nl/api/widgets?api_token='.$this->token)->assertNotFound();
    }

    private function blog(string $slug, array $attributes = []): Blog
    {
        return Blog::factory()->create(['language' => 'nl', 'slug' => $slug, 'slug_lock' => 1, 'publish' => 1, 'publish_from' => now()->subDay(), ...$attributes]);
    }

    private function tag(string $resource, string $slug): int
    {
        $taxonomy = DB::table(config('lara-common.database.object.taxonomy'))->where('slug', 'tag')->value('id')
            ?? DB::table(config('lara-common.database.object.taxonomy'))->value('id');

        return Tag::query()->insertGetId(['language' => 'nl', 'resource_slug' => $resource, 'taxonomy_id' => $taxonomy, 'title' => $slug, 'slug' => $slug,
            'slug_lock' => 1, 'locked_by_admin' => 0, 'publish' => 1, 'position' => 0, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function image(Blog $blog, string $type, string $path): Media
    {
        Storage::disk('public')->put($path, 'image');
        $media = Media::create(['disk' => 'public', 'directory' => dirname($path), 'visibility' => 'public', 'name' => basename($path), 'path' => $path,
            'type' => 'image/jpeg', 'ext' => 'jpg', 'size' => 5, 'alt' => 'Alt tekst', 'title' => 'Titel']);
        ObjectImage::create(['mediable_type' => Blog::class, 'mediable_id' => $blog->id, 'media_id' => $media->id, 'type' => $type, 'order' => 1]);

        return $media;
    }
}

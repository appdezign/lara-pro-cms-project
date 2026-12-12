<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Site;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\LaraV4\Release;

/**
 * The import tests of V4ImportTest on the older v4 schema (prefix next_, without alt texts,
 * cat_text or sortincat; erwinnyhoff.nl): the same made-up rows, so the same results. Plus the
 * modules of that site: events (the demo type with the venue as text, as the site changes it),
 * audio (a site type "releases": a minimal one here), news with an attached track, and a file
 * in the v4 site root linked from the text.
 */
class V4ImportNextTest extends V4ImportTest
{
    protected const V4_FIXTURE = 'v4_fixture_next';

    protected const EXTRA_MENU_ITEMS = [6270];

    protected const WIDGET_LINKS = false;

    protected static bool $built = false;

    protected static array $first = [];

    protected static array $second = [];

    protected static ?string $diskPath = null;

    protected static ?V4Site $site = null;

    protected function keptTypes(): array
    {
        return [...parent::keptTypes(), 'blog', 'event'];
    }

    /**
     * As erwinnyhoff.nl's scripts/site-types.php: events without the link to locations and with
     * the v4 venue fields; a releases type with a featured image and files.
     */
    protected function afterRestore(): void
    {
        Schema::table('lara_content_events', function (Blueprint $table) {
            $table->dropColumn('location_id');
        });
        Schema::table('lara_content_events', function (Blueprint $table) {
            $table->string('location')->nullable();
            $table->text('location_address')->nullable();
            $table->text('location_info')->nullable();
            $table->text('ticket_url')->nullable();
        });

        Schema::create('lara_content_releases', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('language')->nullable();
            $table->unsignedBigInteger('language_parent')->nullable();
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
            $table->boolean('slug_lock')->default(false);
            $table->text('lead')->nullable();
            $table->text('body')->nullable();
            $table->string('itunes_link')->nullable();
            $table->date('release_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->boolean('publish')->default(false);
            $table->timestamp('publish_from')->nullable();
            $table->boolean('publish_expire')->default(false);
            $table->timestamp('publish_to')->nullable();
            $table->boolean('publish_hide')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->string('cgroup')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedBigInteger('locked_by')->nullable();
        });

        DB::table('lara_resource_entities')->insert([
            'title' => 'Releases', 'resource_slug' => 'releases', 'label_single' => 'release',
            'model_class' => Release::class, 'controller' => 'ReleasesController', 'nav_group' => 'modules',
            'cgroup' => 'entity', 'position' => 990, 'col_has_body' => 1, 'col_has_status' => 1,
            'sort_is_sortable' => 1, 'sort_primary_field' => 'position', 'sort_primary_order' => 'asc',
            'media_has_featured' => 1, 'media_has_files' => 1, 'media_max_files' => 30,
            'media_disk_images' => 'public', 'media_disk_videos' => 'public', 'media_disk_files' => 'public',
        ]);
    }

    public function test_events_get_unique_slugs_and_their_venue(): void
    {
        $events = DB::table('lara_content_events')->orderBy('id')->get()->keyBy('id');

        $this->assertSame([201, 202, 203, 204], $events->keys()->map(fn ($id): int => (int) $id)->all());
        $this->assertSame('emmen-2015-05-13', $events[201]->slug);
        $this->assertSame('emmen-2099-03-01-202', $events[202]->slug, 'two on the same date: the id added');
        $this->assertSame('emmen-2099-03-01-203', $events[203]->slug);
        $this->assertSame('zwolle-2016-02-01', $events[204]->slug);

        $this->assertSame('2099-03-01', substr((string) $events[203]->startdate, 0, 10));
        $this->assertSame('14:00:00', (string) $events[203]->starttime);
        $this->assertSame('Emmen', $events[203]->location);
        $this->assertSame('<p>Matinee</p>', $events[203]->location_address);
        $this->assertSame('Uitverkocht', $events[203]->location_info);
        $this->assertSame('https://tickets.example.test/3', $events[203]->ticket_url);
        $this->assertNull($events[202]->ticket_url);
        $this->assertNull($events[204]->enddate, 'a zero end date');
        $this->assertSame(0, (int) $events[204]->publish);

        // publish_from stays the record date: a future one would hide an upcoming date
        $this->assertSame('2026-11-01 10:00:00', (string) $events[202]->publish_from);
    }

    public function test_releases_get_their_fields_cover_and_tracks_in_caption_order(): void
    {
        $releases = DB::table('lara_content_releases')->orderBy('id')->get()->keyBy('id');

        $this->assertSame([1, 3], $releases->keys()->map(fn ($id): int => (int) $id)->all());
        $this->assertSame('2012-02-01', substr((string) $releases[1]->release_date, 0, 10));
        $this->assertSame('https://itunes.example.test/album', $releases[1]->itunes_link);
        $this->assertSame('<p>Band: vocals, guitar</p>', $releases[1]->body);
        $this->assertSame(120, (int) $releases[1]->position);
        $this->assertSame(0, (int) $releases[3]->publish);

        $cover = DB::table('lara_object_images as i')->join('curator as c', 'c.id', '=', 'i.media_id')
            ->where('i.mediable_type', Release::class)->where('i.mediable_id', 1)->get(['i.type', 'c.path']);
        $this->assertSame([['featured', 'releases/9301_cover.jpg']], $cover->map(fn (object $row): array => [$row->type, $row->path])->all());

        $files = json_decode((string) DB::table('lara_object_files')->where('entity_type', Release::class)->where('entity_id', 1)->value('entity_files'), true);
        $this->assertSame(['01 - First', '02 - Second', '10 - Tenth'], array_column($files, 'doc_original'), 'v4 plays the tracks by caption');
        $this->assertSame('releases/file/9303_01-first.mp3', $files[0]['doc_filename']);
        $this->assertTrue(Storage::disk('public')->exists('releases/file/9303_01-first.mp3'));
        $this->assertTrue(Storage::disk('public')->exists('releases/file/9305_interview.mp3'), 'the unpublished release keeps its track');
        $this->assertSame(0, DB::table('curator')->where('path', 'like', 'releases/file/%')->count(), 'tracks are files, not media library images');
    }

    public function test_verify_checks_upcoming_events_and_the_track_lists(): void
    {
        $report = collect($this->verifier()->run(['counts', 'files']));

        $this->assertContains('upcoming (from '.now()->toDateString().'): v4 shows 2, the v10 front 2.', $report->pluck('message')->all());
        $this->assertSame('ok', $report->firstWhere('entity', 'file lists')['level']);
        $this->assertSame('4 file(s): all present.', $report->firstWhere('entity', 'files')['message']);

        $row = DB::table('lara_object_files')->where('entity_type', Release::class)->where('entity_id', 1)->first();
        $files = json_decode($row->entity_files, true);
        DB::table('lara_object_files')->where('id', $row->id)->update(['entity_files' => json_encode(array_reverse($files))]);
        DB::table('lara_content_events')->where('id', 202)->update(['publish_from' => now()->addYear()]);

        try {
            $report = collect($this->verifier()->run(['counts', 'files']));
        } finally {
            DB::table('lara_object_files')->where('id', $row->id)->update(['entity_files' => $row->entity_files]);
            DB::table('lara_content_events')->where('id', 202)->update(['publish_from' => '2026-11-01 10:00:00']);
        }

        $this->assertSame('error', $report->firstWhere('entity', 'file lists')['level']);
        $this->assertStringContainsString('audio 1: 3 file(s), v4 3 (order)', $report->firstWhere('entity', 'file lists')['message']);
        $this->assertContains('upcoming (from '.now()->toDateString().'): v4 shows 2, the v10 front 1.', $report->pluck('message')->all());
    }

    public function test_records_of_a_type_without_tags_redirect_to_a_url_without_html(): void
    {
        $redirects = DB::table('seo_redirects')->pluck('to_path', 'from_path')->all();

        $this->assertSame('/nl/audio', $redirects['/nl/audio.html']);
        $this->assertSame('/nl/audio/band-album', $redirects['/nl/audio/band---album.html'], 'a changed slug, no .html');
        $this->assertArrayNotHasKey('/nl/audio/radio-interview.html', $redirects, 'unpublished: no detail page');
    }

    public function test_a_slider_photo_without_the_featured_flag_is_its_featured_image(): void
    {
        $path = DB::table('lara_object_images')
            ->join('curator', 'curator.id', '=', 'lara_object_images.media_id')
            ->where('mediable_id', 32)->where('mediable_type', 'like', '%Slider')->where('lara_object_images.type', 'featured')
            ->value('curator.path');

        $this->assertSame('sliders/9202_1.jpg', $path);
    }

    public function test_a_category_without_a_slug_gets_the_slug_of_its_name(): void
    {
        $this->assertSame('home', DB::table('lara_object_tags')->where('id', 463)->value('slug'));
    }

    public function test_attached_tracks_play_in_the_news_text(): void
    {
        $body = (string) DB::table('lara_content_blogs')->where('id', 57)->value('body');

        $this->assertStringContainsString('<strong>Interview live</strong><br><audio controls preload="none" src="/storage/releases/file/9305_interview.mp3"></audio>', $body);
    }

    public function test_files_in_the_site_root_are_copied_and_linked(): void
    {
        $body = (string) DB::table('lara_content_blogs')->where('id', 57)->value('body');

        $this->assertStringContainsString('<a href="/storage/downloads/pers/kit.zip">Persmap</a>', $body);
        $this->assertTrue(Storage::disk('public')->exists('downloads/pers/kit.zip'));
    }
}

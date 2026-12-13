<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Site;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\LaraV4\Board;
use Tests\Fixtures\LaraV4\Job;
use Tests\Fixtures\LaraV4\Pilot;
use Tests\Fixtures\LaraV4\Release;

/**
 * The import tests of V4ImportTest on the older v4 schema (prefix next_, without alt texts,
 * cat_text or sortincat; erwinnyhoff.nl): the same made-up rows, so the same results. Plus the
 * modules of that site: events (the demo type with the venue as text, as the site changes it),
 * audio (a site type "releases": a minimal one here), news with an attached track, and a file
 * in the v4 site root linked from the text. And those of swvzofriesland.nl: team (the demo type),
 * jobs, pilots and school boards (minimal site types here) and the school locations (the demo
 * locations with the fields the site adds), the school holidays as a tag of the events.
 */
class V4ImportNextTest extends V4ImportTest
{
    protected const V4_FIXTURE = 'v4_fixture_next';

    protected const EXTRA_MENU_ITEMS = [6270, 6280];

    protected const WIDGET_LINKS = false;

    protected static bool $built = false;

    protected static array $first = [];

    protected static array $second = [];

    protected static ?string $diskPath = null;

    protected static ?V4Site $site = null;

    protected function keptTypes(): array
    {
        return [...parent::keptTypes(), 'blog', 'event', 'team', 'location'];
    }

    protected function siteSettings(): array
    {
        return [
            ...parent::siteSettings(),
            'meta_tags' => [990001 => ['module' => 'events', 'column' => 'event_type', 'value' => 'vacation', 'title' => 'Vakanties']],
        ];
    }

    /**
     * A minimal content type the site builds (as releases), with its own columns.
     *
     * @param  array<string, mixed>  $entity
     */
    private function siteType(string $table, string $class, array $entity, \Closure $columns): void
    {
        Schema::create($table, function (Blueprint $table) use ($columns) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('language')->nullable();
            $table->unsignedBigInteger('language_parent')->nullable();
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
            $table->boolean('slug_lock')->default(false);
            $table->text('lead')->nullable();
            $table->text('body')->nullable();
            $columns($table);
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
            'model_class' => $class, 'nav_group' => 'modules', 'cgroup' => 'entity', 'position' => 990,
            'col_has_body' => 1, 'col_has_status' => 1, 'sort_is_sortable' => 1, 'sort_primary_field' => 'position', 'sort_primary_order' => 'asc',
            'media_disk_images' => 'public', 'media_disk_videos' => 'public', 'media_disk_files' => 'public',
            ...$entity,
        ]);
    }

    /**
     * As erwinnyhoff.nl's scripts/site-types.php: events without the link to locations and with
     * the v4 venue fields; a releases type with a featured image and files.
     */
    protected function afterRestore(): void
    {
        // a site whose own migrations drop it already (swvzofriesland.nl's
        // 2026_12_13_120000_drop_location_id_*) restores a build database without it
        if (Schema::hasColumn('lara_content_events', 'location_id')) {
            Schema::table('lara_content_events', function (Blueprint $table) {
                $table->dropColumn('location_id');
            });
        }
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

        // swvzofriesland.nl's scripts/site-types.php: the fields of the demo types and the site types
        // team members without the demo's link to a location (the site drops it, as erwinnyhoff.nl's events)
        if (Schema::hasColumn('lara_content_teams', 'location_id')) {
            Schema::table('lara_content_teams', function (Blueprint $table) {
                $table->dropForeign('lara_content_teams_ibfk_1');
            });
            Schema::table('lara_content_teams', function (Blueprint $table) {
                $table->dropColumn('location_id');
            });
        }
        Schema::table('lara_content_teams', function (Blueprint $table) {
            $table->string('workdays')->nullable();
        });
        Schema::table('lara_content_locations', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->text('url')->nullable();
            $table->string('schooltype')->nullable();
            // as the admin's relation (HasRelations::checkForeignKeyColumn): required
            $table->unsignedBigInteger('board_id');
        });
        $this->siteType('lara_content_jobs', Job::class, ['title' => 'Jobs', 'resource_slug' => 'jobs', 'label_single' => 'job', 'controller' => 'JobsController'], function (Blueprint $table) {
            $table->date('enddate')->nullable();
            $table->string('job_fte')->nullable();
            $table->string('job_location')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_name')->nullable();
        });
        $this->siteType('lara_content_pilots', Pilot::class, ['title' => 'Pilots', 'resource_slug' => 'pilots', 'label_single' => 'pilot', 'controller' => 'PilotsController', 'media_has_files' => 1, 'media_max_files' => 5], function (Blueprint $table) {
            $table->string('school')->nullable();
        });
        $this->siteType('lara_content_boards', Board::class, ['title' => 'Boards', 'resource_slug' => 'boards', 'label_single' => 'board', 'controller' => 'BoardsController', 'media_has_featured' => 1], function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->text('url')->nullable();
        });
    }

    public function test_a_plain_text_lead_becomes_one_paragraph_and_a_lead_with_markup_stays(): void
    {
        // v4 printed the plain text as it is (line breaks as spaces); the admin's editor would join the lines
        $this->assertSame('<p>Eerste regel. Tweede regel</p>', DB::table('lara_content_events')->where('id', 202)->value('lead'));
        $this->assertNull(DB::table('lara_content_events')->where('id', 201)->value('lead'));
        $this->assertSame('<p>Kort <em>nieuws</em></p>', DB::table('lara_content_blogs')->where('id', 57)->value('lead'));
    }

    public function test_team_members_get_their_name_parts_role_and_workdays(): void
    {
        $team = DB::table('lara_content_teams')->orderBy('id')->get()->keyBy('id');

        $this->assertSame([301, 302], $team->keys()->map(fn ($id): int => (int) $id)->all(), 'the demo team members removed (fresh)');
        $this->assertSame('Jan', $team[301]->first_name);
        $this->assertSame('Boven', $team[301]->title);
        $this->assertSame('boven', $team[301]->slug);
        $this->assertSame('Directeur', $team[301]->role);
        $this->assertNull($team[301]->lead, 'the lead is the role');
        $this->assertSame('ma di do', $team[301]->workdays);
        $this->assertSame('jan@example.test', $team[301]->email);
        $this->assertSame(2, (int) $team[301]->position);
        $this->assertSame('van der', $team[302]->middle_name);
        $this->assertSame('Beleidsmedewerker Kwaliteit', $team[302]->role, 'line breaks of the lead as spaces');
        $this->assertNull($team[302]->workdays);
    }

    public function test_site_types_get_the_meta_columns_of_the_same_name(): void
    {
        $job = DB::table('lara_content_jobs')->find(401);
        $this->assertSame('2026-01-07', substr((string) $job->enddate, 0, 10));
        $this->assertSame('0,4 FTE', $job->job_fte);
        $this->assertSame('P. de Vries', $job->contact_name);
        $this->assertSame(0, (int) $job->publish);

        $this->assertSame('Fixture College', DB::table('lara_content_pilots')->where('id', 501)->value('school'));
        $files = json_decode((string) DB::table('lara_object_files')->where('entity_type', Pilot::class)->where('entity_id', 501)->value('entity_files'), true);
        $this->assertSame('pilots/file/9401_check-in.pdf', $files[0]['doc_filename'] ?? null, 'the pilot\'s PDF is a file of the record');

        $this->assertSame('https://www.terra.test/', DB::table('lara_content_boards')->where('id', 601)->value('url'));
        $logo = DB::table('lara_object_images as i')->join('curator as c', 'c.id', '=', 'i.media_id')
            ->where('i.mediable_type', Board::class)->where('i.mediable_id', 601)->where('i.type', 'featured')->value('c.path');
        $this->assertSame('boards/9402_terra.png', $logo);
    }

    public function test_school_locations_become_locations_of_their_board(): void
    {
        $locations = DB::table('lara_content_locations')->orderBy('id')->get()->keyBy('id');

        $this->assertSame([7001, 7002, 7003], $locations->keys()->map(fn ($id): int => (int) $id)->all(), 'the demo locations removed (fresh); 7004 without a board left out');
        $this->assertSame('terra-wolvega', $locations[7001]->slug);
        $this->assertSame('terra-wolvega-7002', $locations[7002]->slug, 'the same name: the id added');
        $this->assertSame('Paulus Potterstraat 33', $locations[7001]->geo_address);
        $this->assertSame('8471VM', $locations[7001]->geo_pcode);
        $this->assertSame('Wolvega', $locations[7001]->geo_city);
        $this->assertSame('52.87006110', (string) $locations[7001]->geo_latitude);
        $this->assertSame('manual', $locations[7001]->geo_location, 'the v4 coordinates are kept');
        $this->assertSame(601, (int) $locations[7001]->board_id);
        $this->assertSame('VO', $locations[7001]->schooltype);
        $this->assertSame('https://wolvega.terra.test/', $locations[7002]->url);
        $this->assertSame('<p>Praktijk</p>', $locations[7002]->body);
        $this->assertSame(1, (int) $locations[7001]->publish);
        $this->assertSame(0, (int) $locations[7003]->publish, 'a location of an unpublished board');
        $this->assertContains('School location 7004 \'Wees\' left out: its school board 999 does not exist (v4 shows it nowhere).', collect(static::$first['content'])->pluck('message')->all());
    }

    public function test_board_detail_urls_redirect_to_the_board(): void
    {
        $redirects = DB::table('seo_redirects')->pluck('to_path', 'from_path')->all();

        $this->assertSame('/nl/scholen-besturen', $redirects['/nl/scholen-besturen.html']);
        $this->assertSame('/nl/scholen-besturen/terra', $redirects['/nl/scholen-besturen/terra.html']);
        $this->assertArrayNotHasKey('/nl/scholen-besturen/oud-bestuur.html', $redirects, 'unpublished: no detail page');
    }

    public function test_a_meta_value_can_become_a_tag(): void
    {
        $tag = DB::table('lara_object_tags')->find(990001);

        $this->assertSame('Vakanties', $tag->title);
        $this->assertSame('vakanties', $tag->slug);
        $this->assertSame('events', $tag->resource_slug);
        $this->assertSame([204], DB::table('lara_object_taggables')->where('tag_id', 990001)->pluck('entity_id')->map(fn ($id): int => (int) $id)->all());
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
        $this->assertSame('5 file(s): all present.', $report->firstWhere('entity', 'files')['message'], 'four tracks and a pilot\'s PDF');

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

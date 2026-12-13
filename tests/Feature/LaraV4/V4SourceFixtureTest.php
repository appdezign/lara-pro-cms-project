<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Source;
use Tests\Feature\LaraV4\Concerns\UsesV4Fixture;
use Tests\TestCase;

/**
 * V4Source on the v4 fixture: how it reads modules, objects with their meta, categories,
 * media, menu and settings.
 */
class V4SourceFixtureTest extends TestCase
{
    /** The v4 fixture (UsesV4Fixture); a subclass runs the same tests on another schema. */
    protected const V4_FIXTURE = 'v4_fixture';

    use UsesV4Fixture;

    protected V4Source $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useV4Fixture(static::V4_FIXTURE);
        $this->source = new V4Source;
    }

    public function test_modules_are_found_by_name_and_id(): void
    {
        $this->assertSame(18, $this->source->moduleId('gallery'));
        $this->assertSame('sliders', $this->source->moduleName(20));
        $this->assertNull($this->source->moduleId('shop'));
    }

    public function test_objects_carry_their_meta_columns(): void
    {
        $albums = $this->source->objects('gallery')->keyBy('id');

        $this->assertSame([101, 102, 103], $albums->keys()->map(fn ($id): int => (int) $id)->all());
        $this->assertSame('DESC', $albums[101]->sortalbum);
        $this->assertSame('ASC', $albums[102]->sortalbum);
        $this->assertSame('Album oudste eerst', $albums[102]->object_title);
        $this->assertObjectNotHasProperty('meta_id', $albums[101]);
        $this->assertSame(101, (int) $albums[101]->id, 'the meta row must not overwrite the object id');

        $this->assertSame('Het stadion', $this->source->objects('sliders')->firstWhere('id', 31)->shorttext);
        $this->assertSame('home1', $this->source->objects('widgets')->first()->area);
    }

    public function test_a_module_without_an_object_table_has_no_objects(): void
    {
        $this->assertNull($this->source->objectTable('contactform'));
        $this->assertCount(0, $this->source->objects('contactform'));
        $this->assertCount(0, $this->source->objects('news'));
    }

    public function test_object_categories_leave_out_links_to_another_modules_category(): void
    {
        $this->assertSame(['Reportages', 'Home', 'Sport', 'Test'], $this->source->categories('gallery')->pluck('cat_name')->all());

        $links = $this->source->objectCategories('gallery');

        $this->assertSame([604, 605], $links[101], 'the link to slider category 463 is left out');
        $this->assertSame([603, 604], $links[102]);
        $this->assertSame([605], $links[103]);
        $this->assertSame([31 => [463], 32 => [487]], $this->source->objectCategories('sliders'));
    }

    public function test_media_rows_and_files(): void
    {
        $media = $this->source->media('gallery');

        $this->assertSame([9001, 9002, 9003, 9004, 9005, 9006], $media->pluck('media_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertNotNull($this->source->mediaFile('gallery', '9001_eerste.jpg'));
        $this->assertNull($this->source->mediaFile('gallery', '9006_weg.jpg'));
        $this->assertNotNull($this->source->mediaFile('pages', '9101_kantoor.jpg'));
    }

    public function test_menu_items_are_ordered_by_group_parent_and_position(): void
    {
        $this->assertSame(
            [6046, 6250, 6238, 6252, 6260, 6262, 6264, 6290, 6242, 6254, 6291, 5873, 5872],
            $this->source->menuItems()->pluck('id')->map(fn ($id): int => (int) $id)->all(),
        );
    }

    public function test_used_modules_have_records_or_a_menu_item(): void
    {
        $used = $this->source->usedModules();
        sort($used);

        $this->assertSame(['contactform', 'gallery', 'links', 'pages', 'product', 'quoteform', 'search', 'sliders', 'video', 'widgets'], $used);
    }

    public function test_only_published_settings_are_read(): void
    {
        $settings = $this->source->settings();

        $this->assertSame('Fixture Fotografie', $settings['company_name']);
        $this->assertArrayNotHasKey('company_city', $settings);
        $this->assertSame('', $settings['company_twitter']);
    }

    public function test_layout_rows_keep_their_key_and_value(): void
    {
        $rows = $this->source->layoutRows();

        $this->assertNotNull($this->source->layoutTable());
        $this->assertSame([4], $rows->pluck('object_id')->map(fn ($id): int => (int) $id)->unique()->values()->all());
        foreach ($rows as $row) {
            $this->assertNotSame('', (string) $row->layout_key);
            $this->assertNotSame('', (string) $row->layout_value);
        }
    }
}

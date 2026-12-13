<?php

namespace Tests\Feature\LaraV4;

/**
 * The tests of V4SourceFixtureTest on the older v4 schema (prefix next_, without alt texts,
 * cat_text or sortincat; erwinnyhoff.nl): the same made-up rows, so the same results. Plus
 * what only this schema has: missing columns read as null, layout rows by layout id.
 */
class V4SourceFixtureNextTest extends V4SourceFixtureTest
{
    protected const V4_FIXTURE = 'v4_fixture_next';

    public function test_a_module_without_an_object_table_has_no_objects(): void
    {
        $this->assertNull($this->source->objectTable('contactform'));
        $this->assertCount(0, $this->source->objects('contactform'));
    }

    public function test_menu_items_are_ordered_by_group_parent_and_position(): void
    {
        $this->assertSame(
            [6046, 6250, 6238, 6252, 6260, 6270, 6262, 6264, 6280, 6290, 6242, 6254, 6291, 5873, 5872],
            $this->source->menuItems()->pluck('id')->map(fn ($id): int => (int) $id)->all(),
            'plus the audio item 6270, the occasions item 6262, the quote form item 6264 and the school boards item 6280',
        );
    }

    public function test_used_modules_have_records_or_a_menu_item(): void
    {
        $used = $this->source->usedModules();
        sort($used);

        // this fixture also has the erwinnyhoff.nl modules (audio, events, news) autobedrijfvandermeulen.nl's (links, product),
        // hagelbestendigdak.com's (quoteform) and swvzofriesland.nl's (innov, jobs, school, team; schoolloc by its location rows)
        $this->assertSame(['audio', 'contactform', 'events', 'gallery', 'innov', 'jobs', 'links', 'news', 'pages', 'product', 'quoteform', 'school', 'schoolloc', 'search', 'sliders', 'team', 'video', 'widgets'], $used);
    }

    public function test_attachments_and_meta_columns_of_the_site_modules(): void
    {
        $this->assertSame([[3, 57, 28, 9305], [1, 4, 5, 0], [1, 4, 1, 0], [1, 61, 1, 0], [1, 4, 18, 0], [1, 51, 5, 0], [1, 61, 99, 0]], $this->source->attachments()->map(fn (object $a): array => [(int) $a->module_id, (int) $a->object_id, (int) $a->att_module_id, (int) $a->att_media_id])->values()->all());
        $this->assertSame('https://tickets.example.test/3', $this->source->objects('events')->firstWhere('id', 203)->url);
        $this->assertSame('2012-02-01', $this->source->objects('audio')->firstWhere('id', 1)->release_date);
    }

    public function test_school_locations_are_read_by_board(): void
    {
        $this->assertSame([7001, 7002, 7003, 7004], $this->source->schoolLocations()->pluck('loc_id')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame('Terra Wolvega', $this->source->schoolLocations()->first()->loc_name);
    }

    public function test_columns_this_schema_lacks_read_as_null(): void
    {
        $this->assertSame('next_nl_gallery', $this->source->objectTable('gallery'));
        $this->assertFalse($this->source->hasColumn('next_nl_media', 'image_alt'));

        $album = $this->source->objects('gallery')->first();
        $this->assertNull($album->widget);
        $this->assertNull($album->slug_lock);
        $this->assertNull($this->source->categories('gallery')->first()->cat_text);
        $this->assertNull($this->source->media('gallery')->firstWhere('media_id', 9005)->image_alt);
        $this->assertNull($this->source->media('gallery')->firstWhere('media_id', 9005)->image_title);
    }

    public function test_layout_rows_are_named_by_system_layouts(): void
    {
        $this->assertSame('next_nl_obj2layout', $this->source->layoutTable());
        $this->assertEquals(
            [(object) ['module_id' => 1, 'object_id' => 4, 'layout_key' => 'layout', 'layout_value' => 'full width']],
            $this->source->layoutRows()->all(),
        );
    }
}

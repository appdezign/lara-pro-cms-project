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

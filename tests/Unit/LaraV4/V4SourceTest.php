<?php

namespace Tests\Unit\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Source;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class V4SourceTest extends TestCase
{
    public function test_v4_empty_values_include_zero_dates(): void
    {
        $this->assertTrue(V4Source::isEmpty(null));
        $this->assertTrue(V4Source::isEmpty(''));
        $this->assertTrue(V4Source::isEmpty(' '));
        $this->assertTrue(V4Source::isEmpty('0000-00-00'));
        $this->assertTrue(V4Source::isEmpty('0000-00-00 00:00:00'));

        $this->assertFalse(V4Source::isEmpty('0'));
        $this->assertFalse(V4Source::isEmpty(0));
        $this->assertFalse(V4Source::isEmpty('2025-03-01 10:00:00'));
    }

    public function test_a_zero_date_is_null(): void
    {
        $this->assertNull(V4Source::date('0000-00-00 00:00:00'));
        $this->assertSame('2025-03-01 10:00:00', V4Source::date('2025-03-01 10:00:00'));
    }

    public function test_tables_carry_the_language(): void
    {
        config(['v4-migration.language' => 'en', 'v4-migration.table_prefix' => 'lara_']);
        $source = new V4Source;

        $this->assertSame('lara_en_gallery', $source->contentTable('gallery'));
        $this->assertSame('lara_system_modules', $source->systemTable('modules'));
    }

    public function test_tables_carry_the_prefix_of_older_sites(): void
    {
        config(['v4-migration.language' => 'nl', 'v4-migration.table_prefix' => 'next_']);
        $source = new V4Source;

        $this->assertSame('next_nl_events', $source->contentTable('events'));
        $this->assertSame('next_system_modules', $source->systemTable('modules'));
    }

    public function test_a_media_file_is_found_per_module_and_language(): void
    {
        $root = sys_get_temp_dir().'/v4-media-'.uniqid();
        File::ensureDirectoryExists("{$root}/gallery/nl");
        File::put("{$root}/gallery/nl/9001_a.jpg", 'x');
        File::put("{$root}/gallery/nl/9003_1..flyer.jpg", 'x');
        config(['v4-migration.media_path' => $root.'/', 'v4-migration.language' => 'nl']);

        try {
            $source = new V4Source;

            $this->assertSame("{$root}/gallery/nl/9001_a.jpg", $source->mediaFile('gallery', '9001_a.jpg'));
            $this->assertNull($source->mediaFile('gallery', '9002_b.jpg'));
            $this->assertNull($source->mediaFile('sliders', '9001_a.jpg'));
            $this->assertNull($source->mediaFile('gallery', ''));
            $this->assertNull($source->mediaFile('gallery', '../nl/9001_a.jpg'));
            $this->assertSame("{$root}/gallery/nl/9003_1..flyer.jpg", $source->mediaFile('gallery', '9003_1..flyer.jpg'), 'dots in a name are no path');
            $this->assertNull($source->mediaFile('gallery', '..'));
        } finally {
            File::deleteDirectory($root);
        }
    }
}

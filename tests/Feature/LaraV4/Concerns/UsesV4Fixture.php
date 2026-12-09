<?php

namespace Tests\Feature\LaraV4\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Points the lara_v4 connection at a throwaway database loaded from the v4 fixture
 * (tests/Fixtures/LaraV4/v4_fixture.sql) and the media path at a temporary folder with
 * a small file for every fixture media row except 9006_weg.jpg (the missing-file case).
 * The site database and the real v4 source are not touched.
 *
 * Skipped when the MySQL user cannot create databases.
 */
trait UsesV4Fixture
{
    private const V4_FIXTURE_DATABASE = 'lara_v4_fixture';

    /** Loaded once per test process. */
    private static bool $v4FixtureLoaded = false;

    private static ?string $v4FixtureMedia = null;

    protected function useV4Fixture(): void
    {
        try {
            if (! self::$v4FixtureLoaded) {
                DB::statement('DROP DATABASE IF EXISTS `'.self::V4_FIXTURE_DATABASE.'`');
                DB::statement('CREATE DATABASE `'.self::V4_FIXTURE_DATABASE.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            }
        } catch (Throwable $e) {
            $this->markTestSkipped('Cannot create the v4 fixture database: '.$e->getMessage());
        }

        $default = config('database.default');
        config([
            'database.connections.lara_v4' => [...config("database.connections.{$default}"), 'database' => self::V4_FIXTURE_DATABASE, 'strict' => false],
            'v4-migration.connection' => 'lara_v4',
            'v4-migration.language' => 'nl',
            'v4-migration.site_hosts' => ['example-site.test'],
        ]);
        DB::purge('lara_v4');

        if (! self::$v4FixtureLoaded) {
            DB::connection('lara_v4')->unprepared((string) file_get_contents(base_path('tests/Fixtures/LaraV4/v4_fixture.sql')));
            self::$v4FixtureMedia = $this->writeV4FixtureMedia();
            self::$v4FixtureLoaded = true;
        }

        config(['v4-migration.media_path' => self::$v4FixtureMedia]);
    }

    /**
     * A media folder with a small valid JPEG for every fixture media row except the missing one.
     */
    private function writeV4FixtureMedia(): string
    {
        $root = sys_get_temp_dir().'/lara-v4-fixture-media';
        File::deleteDirectory($root);

        $folders = [1 => 'pages', 18 => 'gallery', 20 => 'sliders'];
        foreach (DB::connection('lara_v4')->table('lara_nl_media')->get() as $row) {
            if ($row->image === '9006_weg.jpg') {
                continue;
            }

            $folder = "{$root}/{$folders[$row->module_id]}/nl";
            File::ensureDirectoryExists($folder);

            $image = imagecreatetruecolor(16, 12);
            imagejpeg($image, "{$folder}/{$row->image}");
            imagedestroy($image);
        }

        // a file no media row refers to (an orphan)
        File::put("{$root}/gallery/nl/8000_oud.jpg", 'x');

        return $root;
    }
}

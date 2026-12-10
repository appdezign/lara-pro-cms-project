<?php

namespace Tests\Feature\LaraV4\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Points the lara_v4 connection at a throwaway database loaded from a v4 fixture and the
 * media path at a temporary folder with a small file for every fixture media row except
 * 9006_weg.jpg (the missing-file case). The site database and the real v4 source are not
 * touched.
 *
 * Fixtures (tests/Fixtures/LaraV4): v4_fixture.sql (the v4.9.00 schema, prefix lara_) and
 * v4_fixture_next.sql (an older schema, prefix next_: erwinnyhoff.nl).
 *
 * Skipped when the MySQL user cannot create databases.
 */
trait UsesV4Fixture
{
    /** @var array<string, string> fixture => table prefix */
    private const V4_FIXTURES = ['v4_fixture' => 'lara_', 'v4_fixture_next' => 'next_'];

    /** @var array<string, string> fixture => media folder, loaded once per test process */
    private static array $v4FixtureMedia = [];

    protected function useV4Fixture(string $fixture = 'v4_fixture'): void
    {
        $database = 'lara_'.$fixture;
        $prefix = self::V4_FIXTURES[$fixture];
        $loaded = isset(self::$v4FixtureMedia[$fixture]);

        try {
            if (! $loaded) {
                DB::statement('DROP DATABASE IF EXISTS `'.$database.'`');
                DB::statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            }
        } catch (Throwable $e) {
            $this->markTestSkipped('Cannot create the v4 fixture database: '.$e->getMessage());
        }

        $default = config('database.default');
        config([
            'database.connections.lara_v4' => [...config("database.connections.{$default}"), 'database' => $database, 'strict' => false],
            'v4-migration.connection' => 'lara_v4',
            'v4-migration.table_prefix' => $prefix,
            'v4-migration.language' => 'nl',
            'v4-migration.site_hosts' => ['example-site.test'],
        ]);
        DB::purge('lara_v4');

        if (! $loaded) {
            DB::connection('lara_v4')->unprepared((string) file_get_contents(base_path("tests/Fixtures/LaraV4/{$fixture}.sql")));
            self::$v4FixtureMedia[$fixture] = $this->writeV4FixtureMedia($fixture, $prefix);
        }

        config([
            'v4-migration.media_path' => self::$v4FixtureMedia[$fixture],
            'v4-migration.site_path' => self::$v4FixtureMedia[$fixture].'-site',
        ]);
    }

    /**
     * A media folder with a small valid file for every fixture media row except the missing one
     * (a JPEG, or a few bytes for a non-image such as an mp3).
     */
    private function writeV4FixtureMedia(string $fixture, string $prefix): string
    {
        $root = sys_get_temp_dir().'/lara-'.str_replace('_', '-', $fixture).'-media';
        File::deleteDirectory($root);

        $folders = DB::connection('lara_v4')->table($prefix.'system_modules')->pluck('module_name', 'id');
        foreach (DB::connection('lara_v4')->table($prefix.'nl_media')->get() as $row) {
            if ($row->image === '9006_weg.jpg') {
                continue;
            }

            $folder = "{$root}/{$folders[$row->module_id]}/nl";
            File::ensureDirectoryExists($folder);

            if ($row->filetype !== 'img') {
                File::put("{$folder}/{$row->image}", 'ID3 fixture');

                continue;
            }

            $image = imagecreatetruecolor(16, 12);
            imagejpeg($image, "{$folder}/{$row->image}");
            imagedestroy($image);
        }

        // a file no media row refers to (an orphan)
        File::put("{$root}/gallery/nl/8000_oud.jpg", 'x');

        // the v4 site root, for files the text links outside cms/media (a press kit)
        File::deleteDirectory("{$root}-site");
        File::ensureDirectoryExists("{$root}-site/downloads/pers");
        File::put("{$root}-site/downloads/pers/kit.zip", 'PK fixture');

        return $root;
    }
}

<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Source;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

/**
 * Guards the source of the v4 → v10 migration: the lara_v4 connection must reach a
 * CMS v4.9 database and must not be able to write to it, so an import bug can never
 * damage the source snapshot.
 *
 * Skipped where no v4 source is configured (any v10 site that is not being migrated from v4).
 */
class V4SourceConnectionTest extends TestCase
{
    private function v4(): Connection
    {
        try {
            $connection = DB::connection(config('v4-migration.connection'));
            $connection->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('No v4 source database configured: '.$e->getMessage());
        }

        return $connection;
    }

    public function test_the_source_is_a_different_database_than_the_site(): void
    {
        $this->assertNotSame(
            DB::connection()->getDatabaseName(),
            $this->v4()->getDatabaseName(),
        );
    }

    public function test_the_source_is_a_v4_database(): void
    {
        $v4 = $this->v4();
        $source = new V4Source;

        $this->assertTrue($v4->getSchemaBuilder()->hasTable($source->systemTable('modules')), "No {$source->systemTable('modules')}: check LARA_V4_TABLE_PREFIX.");
        $this->assertGreaterThan(0, $v4->table($source->systemTable('modules'))->count());
        $this->assertTrue($v4->getSchemaBuilder()->hasTable($source->contentTable('menu')), "No {$source->contentTable('menu')}: check LARA_V4_LANGUAGE.");
    }

    public function test_the_source_connection_cannot_write(): void
    {
        $this->expectException(QueryException::class);

        $this->v4()->table((new V4Source)->systemTable('modules'))->where('id', 0)->update(['friendly_name' => 'write test']);
    }

    public function test_the_media_path_exists(): void
    {
        $this->v4();

        $path = (string) config('v4-migration.media_path');

        $this->assertNotSame('', $path, 'LARA_V4_MEDIA_PATH is not set.');
        $this->assertDirectoryExists($path);
    }
}

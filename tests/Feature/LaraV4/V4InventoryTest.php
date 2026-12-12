<?php

namespace Tests\Feature\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Inventory;
use App\Console\Commands\LaraV4\Support\V4Source;
use Illuminate\Support\Facades\DB;
use Tests\Feature\LaraV4\Concerns\UsesV4Fixture;
use Tests\TestCase;

/**
 * lara:v4:inventory on the v4 fixture: every section, and a finding for every
 * inconsistent or undecided case the fixture holds.
 */
class V4InventoryTest extends TestCase
{
    /** The v4 fixture (UsesV4Fixture); a subclass runs the same tests on another schema. */
    protected const V4_FIXTURE = 'v4_fixture';

    use UsesV4Fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useV4Fixture(static::V4_FIXTURE);
    }

    public function test_the_command_runs_in_both_formats(): void
    {
        $this->artisan('lara:v4:inventory')->assertSuccessful();

        $this->artisan('lara:v4:inventory', ['--markdown' => true])
            ->expectsOutputToContain('### Modules')
            ->expectsOutputToContain('### Albums (gallery)')
            ->expectsOutputToContain('### Findings')
            ->assertSuccessful();
    }

    public function test_the_command_fails_without_a_source(): void
    {
        config(['database.connections.lara_v4.database' => 'lara_v4_does_not_exist']);
        DB::purge('lara_v4');

        $this->artisan('lara:v4:inventory')->assertFailed();
    }

    public function test_the_findings_name_every_fixture_case(): void
    {
        $inventory = app(V4Inventory::class);
        $inventory->sections();
        $findings = implode("\n", $inventory->findings());

        $this->assertStringContainsString("Page 51 'Album nieuwste eerst' (album-nieuwste-eerst) is published without text.", $findings);
        $this->assertStringContainsString("widgets 19 'Lorem ipsum dolor 1' is published placeholder text", $findings);
        $this->assertStringContainsString("Category 606 'Test' (gallery) has no records.", $findings);
        $this->assertStringContainsString('gallery: 1 media row(s) without a file: 9006 (object 103) 9006_weg.jpg.', $findings);
        $this->assertStringContainsString('SEO rows (object_titles) for pages records that do not exist: object id(s) 99', $findings);
        $this->assertStringContainsString("Setting 'company_fax' (Bedrijf fax) has a value but no v10 mapping.", $findings);
        $this->assertStringContainsString('3 v4 user(s)', $findings);
        $this->assertStringContainsString("Module 'quoteform' has 1 menu item(s) for the site form 'quoteforms': build it in the site before the import.", $findings);

        $this->assertStringNotContainsString('company_city', $findings, 'an unpublished setting is not a finding');
        $this->assertStringNotContainsString("'Video'", $findings, 'an unpublished menu item to a module without v10 type is not a finding');
    }

    public function test_the_album_summary_counts_sort_orders_photos_and_captions(): void
    {
        $albums = collect(app(V4Inventory::class)->sections())->firstWhere('title', 'Albums (gallery)');
        $rows = collect($albums['rows'])->mapWithKeys(fn (array $row): array => [$row[0] => $row[1]]);

        $this->assertSame(3, $rows['albums']);
        $this->assertSame(2, $rows['published']);
        $this->assertSame(2, $rows['sorted newest first (DESC)']);
        $this->assertSame(1, $rows['sorted oldest first (ASC)']);
        $this->assertSame(6, $rows['photos']);
        $this->assertSame('1 / 3', $rows['photos per album (min / max)']);
        $this->assertSame(1, $rows['albums with a zero date_created']);
        $this->assertSame(1, $rows['photos with a caption that is not the file name']);
    }

    public function test_media_rows_files_and_orphans_are_counted_per_folder(): void
    {
        $media = collect(app(V4Inventory::class)->sections())->first(fn (array $s): bool => str_starts_with($s['title'], 'Media'));
        $gallery = collect($media['rows'])->firstWhere(0, 'gallery');

        $this->assertSame(['gallery', 6, 3, 1, 1], array_slice($gallery, 0, 5));
    }

    public function test_a_caption_is_real_only_when_it_is_not_the_file_name(): void
    {
        $this->assertFalse(V4Source::isRealCaption((object) ['image' => '25229_naamloos-(15-van-16).jpg', 'caption' => 'naamloos-(15-van-16)']));
        $this->assertFalse(V4Source::isRealCaption((object) ['image' => '25231_1.jpg', 'caption' => '1']));
        $this->assertFalse(V4Source::isRealCaption((object) ['image' => '9001_a.jpg', 'caption' => ' ']));
        $this->assertTrue(V4Source::isRealCaption((object) ['image' => '9002_tweede.jpg', 'caption' => 'Tweede foto, met tekst']));
    }
}

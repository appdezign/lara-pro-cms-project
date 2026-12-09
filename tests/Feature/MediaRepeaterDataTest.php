<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\Common\Models\ObjectFile;
use Lara\Common\Models\ObjectVideofile;
use Lara\Common\Models\Page;
use Tests\TestCase;

/**
 * HasLaraMedia::getFile(s) and getVideoFile(s) turn the stored repeater items into objects whose
 * keys lose their field prefix (`doc_`, `vidfile_`: the admin's field names in HasMedia). The
 * prefixed keys stay as well, for themes that read them.
 */
class MediaRepeaterDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_video_file_has_its_keys_without_the_prefix(): void
    {
        $page = Page::factory()->create(['language' => 'nl']);
        ObjectVideofile::create([
            'entity_type' => Page::class,
            'entity_id' => $page->id,
            'entity_videofiles' => [
                ['vidfile_filename' => 'pages/video/zz-first.mp4', 'vidfile_original' => 'first.mp4', 'vidfile_date' => '2026-12-09 10:00:00'],
                ['vidfile_filename' => 'pages/video/zz-second.mp4', 'vidfile_original' => 'second.mp4', 'vidfile_date' => '2026-12-09 11:00:00'],
            ],
        ]);
        $page->refresh();

        $this->assertTrue($page->hasVideoFiles());

        $videofile = $page->getVideoFile();
        $this->assertSame('pages/video/zz-first.mp4', $videofile->filename);
        $this->assertSame('first.mp4', $videofile->original);
        $this->assertSame('2026-12-09 10:00:00', $videofile->date);
        $this->assertSame('pages/video/zz-first.mp4', $videofile->vidfile_filename, 'The prefixed key stays for themes that read it.');

        $this->assertSame(['pages/video/zz-first.mp4', 'pages/video/zz-second.mp4'], array_column($page->getVideoFiles(), 'filename'));
    }

    public function test_a_file_has_its_keys_without_the_prefix(): void
    {
        $page = Page::factory()->create(['language' => 'nl']);
        ObjectFile::create([
            'entity_type' => Page::class,
            'entity_id' => $page->id,
            'entity_files' => [['doc_filename' => 'pages/file/zz-doc.pdf', 'doc_original' => 'doc.pdf']],
        ]);
        $page->refresh();

        $file = $page->getFile();
        $this->assertSame('pages/file/zz-doc.pdf', $file->filename);
        $this->assertSame('doc.pdf', $file->original);
        $this->assertSame('pages/file/zz-doc.pdf', $file->doc_filename);
    }

    public function test_an_object_without_video_files_has_none(): void
    {
        $page = Page::factory()->create(['language' => 'nl']);

        $this->assertFalse($page->hasVideoFiles());
        $this->assertNull($page->getVideoFile());
        $this->assertNull($page->getVideoFiles());
    }
}

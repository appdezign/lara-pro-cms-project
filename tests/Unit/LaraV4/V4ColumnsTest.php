<?php

namespace Tests\Unit\LaraV4;

use App\Console\Commands\LaraV4\Support\V4ContentImporter;
use PHPUnit\Framework\TestCase;

class V4ColumnsTest extends TestCase
{
    public function test_the_v4_column_shortcodes_become_the_rich_editor_grid(): void
    {
        $html = "<p>[kolom_1van2]</p>\n<p>Links</p>\n<p>[/kolom_1van2]</p>\n<p>[kolom_2van2]</p>\n<p>Rechts</p>\n<p>[/kolom_2van2]</p>";

        $this->assertSame(
            '<div class="grid-layout" data-cols="2" data-from-breakpoint="md" style="--cols: repeat(2, minmax(0, 1fr))">'
            .'<div class="grid-layout-col" data-col-span="1" style="--col-span: span 1 / span 1">'."\n<p>Links</p>\n</div>\n"
            .'<div class="grid-layout-col" data-col-span="1" style="--col-span: span 1 / span 1">'."\n<p>Rechts</p>\n</div></div>",
            V4ContentImporter::columns($html),
        );
    }

    public function test_three_columns_and_text_without_shortcodes(): void
    {
        $html = '[kolom_1van3]a[/kolom_1van3][kolom_2van3]b[/kolom_2van3][kolom_3van3]c[/kolom_3van3]';
        $col = '<div class="grid-layout-col" data-col-span="1" style="--col-span: span 1 / span 1">';

        $this->assertSame(
            '<div class="grid-layout" data-cols="3" data-from-breakpoint="md" style="--cols: repeat(3, minmax(0, 1fr))">'.$col.'a</div>'.$col.'b</div>'.$col.'c</div></div>',
            V4ContentImporter::columns($html),
        );
        $this->assertSame('<p>Geen kolommen [van2]</p>', V4ContentImporter::columns('<p>Geen kolommen [van2]</p>'));
    }
}

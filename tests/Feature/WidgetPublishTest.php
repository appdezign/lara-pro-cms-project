<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\Common\Models\LaraWidget;
use Lara\Front\Services\FrontPageContext;
use Lara\Front\Widgets\LaraTextWidget;
use Tests\TestCase;

/**
 * Unpublishing a widget in the admin hides it on the site, global or attached to a page.
 */
class WidgetPublishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_unpublished_global_widget_is_left_out(): void
    {
        $widget = LaraWidget::where('language', 'nl')->where('is_global', 1)->firstOrFail();
        $widget->update(['publish' => 0]);

        $globalWidgetIds = app(FrontPageContext::class)->getGlobalWidgets('nl')->pluck('id');

        $this->assertNotEmpty($globalWidgetIds);
        $this->assertNotContains($widget->id, $globalWidgetIds);
    }

    public function test_an_unpublished_text_widget_renders_nothing(): void
    {
        $widget = LaraWidget::where('language', 'nl')->where('type', 'text')->firstOrFail();
        $widget->update(['publish' => 0]);

        $this->assertSame('', (new LaraTextWidget(['widget_id' => $widget->id]))->run());
    }

    public function test_a_published_text_widget_renders(): void
    {
        $widget = LaraWidget::where('language', 'nl')->where('type', 'text')->where('publish', 1)->firstOrFail();

        $this->assertNotSame('', (new LaraTextWidget(['widget_id' => $widget->id]))->run());
    }
}

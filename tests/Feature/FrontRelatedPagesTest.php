<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\Admin\Enums\MenuItemType;
use Lara\App\Models\Doc;
use Lara\Common\Models\MenuItem;
use Lara\Common\Models\ObjectRelated;
use Lara\Common\Models\Page;
use Lara\Front\Services\FrontEntityResolver;
use Lara\Front\Services\FrontObjectRepository;
use Lara\Front\Services\FrontRouteResolver;
use Tests\TestCase;

/**
 * A related page links to its menu url (FrontObjectRepository::getFrontRelated), the url that
 * content.pages.show redirects to (FrontRouteResolver::getPageMenuUrl), instead of the preview
 * route and its redirect. A page no menu links keeps the preview route.
 */
class FrontRelatedPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_related_page_in_a_menu_links_to_its_menu_url(): void
    {
        [$source, $inMenu, $notInMenu] = $this->pages();

        ObjectRelated::create([
            'entity_type' => Page::class,
            'entity_id' => $source->id,
            'related_page_objects' => [['page_object_id' => $inMenu->id], ['page_object_id' => $notInMenu->id]],
            'related_entity_objects' => [],
            'related_entities' => [],
        ]);

        $related = collect(app(FrontObjectRepository::class)->getFrontRelated($this->pagesEntity(), $source->id))->keyBy('title');

        $this->assertSame(url('nl/zz-related-page'), $related[$inMenu->title]->url);
        $this->assertSame('content.pages.show', $related[$inMenu->title]->route, 'The route stays: themes tell a page by it.');

        $this->assertNull($related[$notInMenu->title]->url);
        $this->assertSame('content.pages.show', $related[$notInMenu->title]->route);
        $this->assertSame(['id' => $notInMenu->id], $related[$notInMenu->title]->params);
    }

    public function test_a_related_menu_item_without_a_route_is_left_out(): void
    {
        [$source] = $this->pages();
        $menuItem = MenuItem::where('language', 'nl')->where('is_home', 0)->whereNotNull('routename')->firstOrFail();
        $menuItem->routename = 'zz.no.such.route.index';
        $menuItem->saveQuietly();

        ObjectRelated::create([
            'entity_type' => Page::class,
            'entity_id' => $source->id,
            'related_page_objects' => [],
            'related_entity_objects' => [],
            'related_entities' => [['module_page_menu_id' => $menuItem->id]],
        ]);

        $this->assertSame([], app(FrontObjectRepository::class)->getFrontRelated($this->pagesEntity(), $source->id));
    }

    public function test_a_related_document_without_a_file_is_left_out(): void
    {
        [$source] = $this->pages();
        $doc = Doc::factory()->create(['language' => 'nl', 'title' => 'Zz related doc without file']);

        ObjectRelated::create([
            'entity_type' => Page::class,
            'entity_id' => $source->id,
            'related_page_objects' => [],
            'related_entity_objects' => [['object_id' => $doc->id, 'resource_slug' => 'docs']],
            'related_entities' => [],
        ]);

        $this->assertSame([], app(FrontObjectRepository::class)->getFrontRelated($this->pagesEntity(), $source->id));
    }

    public function test_related_urls_follow_the_internal_items_and_open_in_a_new_tab(): void
    {
        [$source, $inMenu] = $this->pages();

        ObjectRelated::create([
            'entity_type' => Page::class,
            'entity_id' => $source->id,
            'related_page_objects' => [['page_object_id' => $inMenu->id]],
            'related_entity_objects' => [],
            'related_entities' => [],
            'related_urls' => [
                ['title' => 'Lara CMS', 'url' => 'https://www.laracms.nl'],
                ['title' => 'Laravel', 'url' => 'https://laravel.com/docs'],
            ],
        ]);

        $related = app(FrontObjectRepository::class)->getFrontRelated($this->pagesEntity(), $source->id);

        $this->assertSame([$inMenu->title, 'Lara CMS', 'Laravel'], array_column($related, 'title'));

        $this->assertSame('_self', $related[0]->target);
        foreach ([1 => 'https://www.laracms.nl', 2 => 'https://laravel.com/docs'] as $index => $url) {
            $this->assertSame($url, $related[$index]->url);
            $this->assertNull($related[$index]->route);
            $this->assertNull($related[$index]->params);
            $this->assertSame('_blank', $related[$index]->target);
        }
    }

    public function test_a_row_with_only_related_urls_works(): void
    {
        [$source] = $this->pages();

        // as an import writes it: the other related columns stay null
        ObjectRelated::create([
            'entity_type' => Page::class,
            'entity_id' => $source->id,
            'related_urls' => [
                ['title' => 'Lara CMS', 'url' => 'https://www.laracms.nl'],
                ['title' => 'Script', 'url' => 'javascript:alert(1)'],
                ['title' => '', 'url' => 'http://example.com/no-title'],
            ],
        ]);

        $related = app(FrontObjectRepository::class)->getFrontRelated($this->pagesEntity(), $source->id);

        $this->assertSame(['Lara CMS', 'http://example.com/no-title'], array_column($related, 'title'), 'Only web links; a link without a title shows its url.');
        $this->assertSame(['https://www.laracms.nl', 'http://example.com/no-title'], array_column($related, 'url'));
    }

    public function test_the_page_menu_url_is_the_redirect_target(): void
    {
        [, $inMenu, $notInMenu] = $this->pages();

        $resolver = app(FrontRouteResolver::class);

        $this->assertSame('nl/zz-related-page', $resolver->getPageMenuUrl($inMenu));
        $this->assertNull($resolver->getPageMenuUrl($notInMenu));
    }

    /**
     * A source page, a page with a menu item (a copy of the home item) and a page without one.
     *
     * @return array{Page, Page, Page}
     */
    private function pages(): array
    {
        $home = MenuItem::where('type', MenuItemType::Page->value)->where('language', 'nl')->where('is_home', 1)->first()
            ?? $this->markTestSkipped('No Dutch home page in a menu in the test database.');

        $source = Page::factory()->create(['language' => 'nl', 'title' => 'Zz related source']);
        $inMenu = Page::factory()->create(['language' => 'nl', 'title' => 'Zz related in menu']);
        $notInMenu = Page::factory()->create(['language' => 'nl', 'title' => 'Zz related not in menu']);

        $item = $home->replicate();
        $item->fill(['is_home' => 0, 'route' => 'zz-related-page', 'object_id' => $inMenu->id, 'title' => 'Zz related']);
        $item->saveQuietly();

        return [$source, $inMenu, $notInMenu];
    }

    private function pagesEntity(): object
    {
        $entity = app(FrontEntityResolver::class)->getResourceBySlug('pages') ?? $this->markTestSkipped('No pages entity.');

        if (! $entity->hasRelated()) {
            $this->markTestSkipped('Pages have no related objects in the test database.');
        }

        return $entity;
    }
}

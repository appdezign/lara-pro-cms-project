<?php

namespace Tests\Unit\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Site;
use PHPUnit\Framework\TestCase;

class V4SiteTest extends TestCase
{
    public function test_records_modules_and_categories_can_be_left_out(): void
    {
        $site = new V4Site(['skip' => ['pages' => [51, '52'], 'widgets' => '*', 'categories' => [519]]]);

        $this->assertTrue($site->skips('pages', 51));
        $this->assertTrue($site->skips('pages', 52), 'ids as strings');
        $this->assertFalse($site->skips('pages', 4));
        $this->assertTrue($site->skipsModule('widgets'));
        $this->assertTrue($site->skips('widgets', 19));
        $this->assertFalse($site->skipsModule('pages'));
        $this->assertTrue($site->skips('categories', 519));
    }

    public function test_a_user_can_get_another_email_address(): void
    {
        $site = new V4Site(['users' => ['redactie', 'webmaster' => 'info@client.test']]);

        $this->assertSame(['redactie', 'webmaster'], $site->users());
        $this->assertSame('info@client.test', $site->userEmail('webmaster'));
        $this->assertNull($site->userEmail('redactie'));
        $this->assertNull($site->userEmail('oud'));
    }

    public function test_unpublish_users_and_redirects(): void
    {
        $site = new V4Site(['unpublish' => ['video' => [1]], 'users' => ['webmaster'], 'redirects' => ['/nl/a.html' => '/nl']]);

        $this->assertTrue($site->unpublishes('video', 1));
        $this->assertFalse($site->unpublishes('gallery', 1));
        $this->assertSame(['webmaster'], $site->users());
        $this->assertSame(['/nl/a.html' => '/nl'], $site->redirects());
    }

    public function test_every_key_is_optional(): void
    {
        $site = new V4Site([]);

        $this->assertFalse($site->skips('pages', 1));
        $this->assertSame([], $site->users());
        $this->assertSame([], $site->redirects());
        $this->assertSame([], $site->menuItems());
        $this->assertFalse($site->hides(6197));
        $this->assertFalse($site->listsOnly('events'));
        $this->assertFalse($site->asPage(6212));
    }

    public function test_module_items_imported_as_a_page(): void
    {
        $site = new V4Site(['as_page' => [6212, '6213']]);

        $this->assertTrue($site->asPage(6212));
        $this->assertTrue($site->asPage(6213), 'ids as strings');
        $this->assertFalse($site->asPage(6214));
    }

    public function test_list_only_modules(): void
    {
        $site = new V4Site(['list_only' => ['events']]);

        $this->assertTrue($site->listsOnly('events'));
        $this->assertFalse($site->listsOnly('news'));
    }

    public function test_hidden_menu_items(): void
    {
        $site = new V4Site(['hidden' => [6197, '6195']]);

        $this->assertTrue($site->hides(6197));
        $this->assertTrue($site->hides(6195), 'ids as strings');
        $this->assertFalse($site->hides(6194));
    }

    public function test_the_example_file_is_valid(): void
    {
        $site = new V4Site(require dirname(__DIR__, 3).'/v4-site.example.php');

        $this->assertTrue($site->skipsModule('widgets'));
        $this->assertSame(['webmaster'], $site->users());
        $this->assertSame([['id' => 990001, 'parent' => 'contact', 'title' => 'Belmij', 'slug' => 'belmij', 'form' => 'callmeforms', 'publish' => false]], $site->menuItems());
    }

    public function test_the_order_of_equally_sorted_records_comes_from_the_site_file(): void
    {
        $site = new V4Site(['order' => ['categories' => [516, '518', 504]]]);

        $this->assertSame(0, $site->rank('categories', 516));
        $this->assertSame(1, $site->rank('categories', 518), 'ids as strings');
        $this->assertSame(2, $site->rank('categories', 504));
        $this->assertSame(PHP_INT_MAX, $site->rank('categories', 506), 'unlisted: last');
        $this->assertSame(PHP_INT_MAX, (new V4Site([]))->rank('categories', 516));
    }

    public function test_records_can_be_published_and_pages_imported_as_widgets(): void
    {
        $site = new V4Site(['publish' => ['pages' => [12, '35']], 'as_widget' => [24 => 'jobs', 53 => 'pilots'], 'skip' => ['pages' => [59]]]);

        $this->assertTrue($site->publishes('pages', 12));
        $this->assertTrue($site->publishes('pages', 35), 'ids as strings');
        $this->assertFalse($site->publishes('news', 12));
        $this->assertSame([24 => 'jobs', 53 => 'pilots'], $site->asWidget());
        $this->assertTrue($site->skips('pages', 24), 'a page imported as a widget is not a page');
        $this->assertTrue($site->skips('pages', 59));
        $this->assertFalse($site->skips('pages', 12));
        $this->assertFalse($site->skips('news', 24));
    }

    public function test_a_module_page_can_take_the_text_of_a_page(): void
    {
        $site = new V4Site(['module_text' => [6263 => '53']]);

        $this->assertSame(53, $site->moduleText(6263));
        $this->assertNull($site->moduleText(6264));
        $this->assertTrue($site->skips('pages', 53), 'the page itself is not imported');
    }

    public function test_meta_tags_have_a_fixed_id(): void
    {
        $site = new V4Site(['meta_tags' => ['990001' => ['module' => 'events', 'column' => 'event_type', 'value' => 'vacation', 'title' => 'Vakanties']]]);

        $this->assertSame([990001 => ['module' => 'events', 'column' => 'event_type', 'value' => 'vacation', 'title' => 'Vakanties']], $site->metaTags());
        $this->assertSame([], (new V4Site([]))->metaTags());
    }
}

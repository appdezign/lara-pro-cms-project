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
    }

    public function test_the_example_file_is_valid(): void
    {
        $site = new V4Site(require dirname(__DIR__, 3).'/v4-site.example.php');

        $this->assertTrue($site->skipsModule('widgets'));
        $this->assertSame(['webmaster'], $site->users());
    }
}

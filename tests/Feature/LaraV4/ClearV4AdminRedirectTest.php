<?php

namespace Tests\Feature\LaraV4;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClearV4AdminRedirectTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function oldAdminPaths(): array
    {
        return [
            'version folder' => ['/admin/v4.9.00'],
            'version folder with slash' => ['/admin/v4.9.00/'],
            'index.php' => ['/admin/v4.9.00/index.php'],
            'older version, deeper path' => ['/admin/v4.2.02/modules/news/edit.php?id=12'],
        ];
    }

    #[DataProvider('oldAdminPaths')]
    public function test_an_old_v4_admin_path_clears_the_browser_cache_and_continues_to_the_admin(string $path): void
    {
        $response = $this->get($path);

        $response->assertOk();
        $response->assertHeader('Clear-Site-Data', '"cache"');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex');
        $response->assertSee('Het beheer is vernieuwd');
        $response->assertSee('href="/admin?v10"', false);
        $response->assertSee('location.replace("\/admin?v10")', false);
    }

    public function test_a_post_to_an_old_admin_path_is_not_answered_by_the_page(): void
    {
        $response = $this->post('/admin/v4.9.00/index.php');

        $this->assertFalse($response->headers->has('Clear-Site-Data'));
    }

    /** @return array<string, array{string}> */
    public static function otherPaths(): array
    {
        return [
            'admin' => ['/admin'],
            'admin login' => ['/admin/login'],
            'not a v4 version' => ['/admin/v10.7.51'],
            'front' => ['/nl/admin/v4.9.00'],
        ];
    }

    #[DataProvider('otherPaths')]
    public function test_other_paths_are_left_alone(string $path): void
    {
        $response = $this->get($path);

        $this->assertFalse($response->headers->has('Clear-Site-Data'), $path);
    }
}

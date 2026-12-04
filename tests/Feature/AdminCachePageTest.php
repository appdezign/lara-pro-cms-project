<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\Admin\Pages\CachePage;
use Lara\Common\Models\User;
use Tests\TestCase;

/**
 * The cache page (Tools) only for users with view_any_cache: the menu item too, not only the page (403).
 */
class AdminCachePageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_admin_sees_the_cache_page(): void
    {
        $admin = User::where('name', 'admin')->first() ?? $this->markTestSkipped('No "admin" user in the current database.');
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        $this->assertTrue(CachePage::canAccess());
    }

    public function test_a_user_without_the_permission_has_no_cache_page_nor_menu_item(): void
    {
        $this->actingAs(new User(['name' => 'no-roles']));
        Filament::setCurrentPanel('admin');

        // Filament registers a page's menu item only when canAccess() (Page::registerNavigationItems)
        $this->assertFalse(CachePage::canAccess());
        $this->get('/admin/cache')->assertForbidden();
    }
}

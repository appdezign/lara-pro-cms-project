<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Lara\Admin\Resources\Pages\Pages\ListPages;
use Lara\Admin\Resources\Sliders\Pages\ListSliders;
use Lara\Admin\Resources\Widgets\Pages\ListWidgets;
use Lara\App\Filament\Resources\Blogs\Pages\ListBlogs;
use Lara\Common\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The owner column of a content list (HasBaseTable): by default only for entities without groups
 * or terms; with lara-admin.table.show_owner_column (multi-tenant sites) on every list.
 */
class AdminOwnerColumnTest extends TestCase
{
    public function test_a_list_with_terms_has_no_owner_column_by_default(): void
    {
        $this->actingAsAdmin();
        config(['lara-admin.table.show_owner_column' => false]);

        Livewire::test(ListBlogs::class)
            ->assertTableColumnExists('terms')
            ->assertTableColumnDoesNotExist('user.name');
    }

    public function test_the_switch_shows_the_owner_column_on_a_list_with_terms(): void
    {
        $this->actingAsAdmin();
        config(['lara-admin.table.show_owner_column' => true]);

        Livewire::test(ListBlogs::class)
            ->assertTableColumnExists('terms')
            ->assertTableColumnExists('user.name');
    }

    public function test_the_switch_shows_the_owner_column_on_core_pages_sliders_and_widgets(): void
    {
        $this->actingAsAdmin();
        config(['lara-admin.table.show_owner_column' => true]);

        foreach ([ListPages::class, ListSliders::class, ListWidgets::class] as $list) {
            Livewire::test($list)->assertTableColumnExists('user.name');
        }
    }

    private function actingAsAdmin(): void
    {
        $user = User::where('name', 'admin')->first();

        if (! $user) {
            $this->markTestSkipped('No "admin" user in the current database.');
        }

        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
    }
}

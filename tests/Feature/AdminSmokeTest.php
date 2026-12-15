<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Lara\Common\Models\Entity;
use Lara\Common\Models\User;
use Tests\TestCase;

/**
 * Renders every registered admin resource page and every custom panel page
 * (dashboard, tools, plugin pages) as an authenticated admin.
 *
 * This is the broadest available check that entity configuration still resolves:
 * the index/create/edit pages go through HasLaraEntity, LaraBaseTable and
 * LaraBaseForm, which read config via EntityRegistry and cache values derived
 * from it. A 403 is an expected permission outcome, not a failure.
 */
class AdminSmokeTest extends TestCase
{
    public function test_admin_resource_pages_render(): void
    {
        $user = User::where('name', 'admin')->first();

        if (! $user) {
            $this->markTestSkipped('No "admin" user in the current database.');
        }

        $this->actingAs($user);

        $checked = 0;
        $failures = [];

        foreach (Entity::orderBy('resource_slug')->get() as $entity) {
            foreach (['index', 'create'] as $page) {
                $name = 'filament.admin.resources.'.$entity->resource_slug.'.'.$page;

                if (! Route::has($name)) {
                    continue;
                }

                $checked++;

                try {
                    $status = $this->get(route($name))->status();

                    if (! in_array($status, [200, 403], true)) {
                        $failures[] = $entity->resource_slug.'.'.$page.' => HTTP '.$status;
                    }
                } catch (\Throwable $e) {
                    $failures[] = $entity->resource_slug.'.'.$page.' => '
                        .class_basename($e).': '.substr($e->getMessage(), 0, 160);
                }
            }
        }

        fwrite(STDERR, "\n  rendered {$checked} admin pages\n");

        $this->assertSame([], $failures);
    }

    /**
     * Plugin pages (health, log viewer, …) are not resources, so an update of a
     * plugin that breaks one of them is only seen here. A superadmin may open
     * every page, so anything but a 200 is a failure.
     */
    public function test_admin_panel_pages_render(): void
    {
        $user = User::role('superadmin')->first();

        if (! $user) {
            $this->markTestSkipped('No superadmin in the current database.');
        }

        $this->actingAs($user);

        $failures = [];

        foreach (Filament::getPanel('admin')->getPages() as $page) {
            try {
                $status = $this->get($page::getUrl(panel: 'admin'))->status();

                if ($status !== 200) {
                    $failures[] = class_basename($page).' => HTTP '.$status;
                }
            } catch (\Throwable $e) {
                $failures[] = class_basename($page).' => '
                    .class_basename($e).': '.substr($e->getMessage(), 0, 160);
            }
        }

        $this->assertSame([], $failures);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Lara\Admin\Enums\MenuItemType;
use Lara\Admin\Resources\Base\BaseResource;
use Lara\Common\Models\MenuItem;
use Tests\TestCase;

/**
 * The related modules of a record (HasRelatedSection, repeater related_entities) can be entity
 * lists and forms. With only the entity items a saved record dropped a related form such as the
 * contact form: the select had no option for it (inventiverepair, 2026-11-28).
 */
class AdminRelatedModulesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_entity_and_form_menu_items_are_options_and_others_are_not(): void
    {
        $entity = MenuItem::where('type', MenuItemType::Entity->value)->firstOrFail();

        // a form item (the test database's menu has none): a copy of the entity item's row
        $row = (array) DB::table('lara_menu_menu_items')->where('id', $entity->id)->first();
        unset($row['id']);
        $formId = DB::table('lara_menu_menu_items')->insertGetId([...$row, 'type' => MenuItemType::Form->value, 'title' => 'Zz related form', 'slug' => 'zz-related-form']);

        $options = BaseResource::getRelatedModuleOptions();

        $this->assertArrayHasKey($entity->id, $options, 'An entity menu item can be a related module.');
        $this->assertArrayHasKey($formId, $options, 'A form menu item can be a related module.');

        $page = MenuItem::where('type', MenuItemType::Page->value)->first();
        $this->assertNotNull($page);
        $this->assertArrayNotHasKey($page->id, $options, 'A page item is a related page, not a module.');
    }
}

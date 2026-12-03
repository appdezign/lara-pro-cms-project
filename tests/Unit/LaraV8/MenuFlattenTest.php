<?php

namespace Tests\Unit\LaraV8;

use App\Console\Commands\LaraV8\Support\MenuImporter;
use Tests\TestCase;

/**
 * MenuImporter::flatten(): the root node of a v8 menu tree is dropped and its children
 * become the top level. The fixture import covers the 'root' and home-page roots; this
 * covers the root of an older v8 menu, whose type is empty (bfvw's footer).
 */
class MenuFlattenTest extends TestCase
{
    public function test_a_root_without_a_type_is_dropped_and_its_children_are_the_top_level(): void
    {
        $tree = collect([
            (object) ['id' => 16, 'parent_id' => null, 'type' => null, 'title' => 'Footer'],
            (object) ['id' => 20, 'parent_id' => 16, 'type' => 'page', 'title' => 'Privacy'],
            (object) ['id' => 21, 'parent_id' => 16, 'type' => 'url', 'title' => 'Shop'],
        ]);

        $nodes = MenuImporter::flatten($tree);

        $this->assertSame([20, 21], array_map(fn (array $node): int => $node['item']->id, $nodes));
        $this->assertSame([[null, 0], [null, 0]], array_map(fn (array $node): array => [$node['parent_id'], $node['depth']], $nodes));
    }

    public function test_a_root_without_a_type_and_without_children_leaves_an_empty_menu(): void
    {
        $tree = collect([(object) ['id' => 16, 'parent_id' => null, 'type' => '', 'title' => 'Footer']]);

        $this->assertSame([], MenuImporter::flatten($tree));
    }
}

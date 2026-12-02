<?php

namespace Tests\Feature;

use Lara\Front\Widgets\MenuWidget;
use Tests\TestCase;

/**
 * `showroot` decides whether the menu widget shows the home item (v8: `showroot => false` hid it).
 */
class MenuWidgetTest extends TestCase
{
    /**
     * @return list<bool>
     */
    private function isHomeFlagsOfMainMenu(bool $showroot): array
    {
        $view = (new MenuWidget(['mnu' => 'main', 'showroot' => $showroot]))->run();

        return $view->getData()['tree']->pluck('is_home')->map(fn ($isHome) => (bool) $isHome)->all();
    }

    public function test_showroot_true_shows_the_home_item(): void
    {
        $this->assertContains(true, $this->isHomeFlagsOfMainMenu(true));
    }

    public function test_showroot_false_hides_the_home_item(): void
    {
        $flags = $this->isHomeFlagsOfMainMenu(false);

        $this->assertNotEmpty($flags);
        $this->assertNotContains(true, $flags);
    }
}

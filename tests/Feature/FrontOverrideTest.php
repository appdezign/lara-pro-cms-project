<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Lara\App\Models\Event;
use Lara\Front\Http\Lara\FrontActiveRoute;
use Lara\Front\Http\Lara\FrontParams;
use Lara\Front\Services\FrontEntityResolver;
use Lara\Front\Services\FrontListBuilder;
use Tests\TestCase;

/**
 * A site's front list override (lara-app.override_front_entity_objects) sorts the front
 * list of an entity apart from its admin setting. The project template keys it by the
 * singular ('event'), as v8 did; settings the site leaves out must not break the list.
 */
class FrontOverrideTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_override_keyed_by_the_singular_sorts_the_front_list(): void
    {
        [$older, $newer] = $this->twoEvents();

        config(['lara-app.override_front_entity_objects' => [
            'event' => ['primary_sortfield' => 'startdate', 'primary_sortorder' => 'desc'],
        ]]);

        $ids = $this->listedIds();

        $this->assertLessThan($ids->search($older->id), $ids->search($newer->id), 'The override sorts newest first.');
    }

    public function test_an_override_keyed_by_the_resource_slug_without_pagination_settings_lists_the_objects(): void
    {
        [$older, $newer] = $this->twoEvents();

        config(['lara-app.override_front_entity_objects' => [
            'events' => ['primary_sortfield' => 'startdate', 'primary_sortorder' => 'asc'],
        ]]);

        $ids = $this->listedIds();

        $this->assertLessThan($ids->search($newer->id), $ids->search($older->id), 'The override sorts oldest first.');
    }

    /** @return array{Event, Event} */
    private function twoEvents(): array
    {
        $attributes = ['language' => 'nl', 'publish' => 1, 'publish_from' => now()->subDay()];

        return [
            Event::factory()->create($attributes + ['startdate' => now()->addYears(5)->toDateString(), 'starttime' => '10:00:00']),
            Event::factory()->create($attributes + ['startdate' => now()->addYears(6)->toDateString(), 'starttime' => '10:00:00']),
        ];
    }

    /** The ids of the events' front list, in its order. */
    private function listedIds(): Collection
    {
        $entity = app(FrontEntityResolver::class)->getResourceBySlug('events');

        $view = $entity->getViews()->firstWhere('method', 'index');
        $view->image_required = 0;
        $view->paginate = 0;

        $activeroute = new FrontActiveRoute;
        $activeroute->setMethod('index');

        $objects = app(FrontListBuilder::class)->getFrontObjects(Request::create('/'), 'nl', $entity, $activeroute, null, new FrontParams);

        return collect($objects instanceof Collection ? $objects : $objects->items())->pluck('id')->values();
    }
}

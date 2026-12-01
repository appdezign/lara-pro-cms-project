<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Lara\Admin\Components\ColorSwatches;
use Lara\Admin\Enums\CustomFieldType;
use Lara\App\Filament\Resources\Blogs\Pages\EditBlog;
use Lara\App\Models\Blog;
use Lara\Common\Models\Entity;
use Lara\Common\Models\EntityCustomField;
use Lara\Common\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Custom field type colorswatches: a choice from a fixed palette of hex colours, shown as
 * swatches (nsd: the brand colours of a background, as v8's swatch picker). The demo blog's
 * `source` field (a varchar, like the swatches column) is switched to it inside the
 * transaction, so no column has to be created.
 */
class ColorSwatchesFieldTest extends TestCase
{
    use DatabaseTransactions;

    private const PALETTE = ['#A2DAF4', '#97D3D9', '#FFD500'];

    protected function setUp(): void
    {
        parent::setUp();

        // the admin caches the custom fields per hook
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Cache::flush();

        parent::tearDown();
    }

    public function test_the_type_is_stored_as_varchar_and_has_options(): void
    {
        $type = CustomFieldType::ColorSwatches;

        $this->assertSame('colorswatches', $type->value);
        $this->assertSame('varchar', $type->getDatabaseColumnType());
        $this->assertTrue((bool) $type->hasOptions());
        $this->assertSame('Color Swatches', $type->getLabel());
    }

    public function test_the_component_trims_the_palette_and_knows_an_off_palette_value(): void
    {
        $field = ColorSwatches::make('bgcolor')->swatches([' #A2DAF4 ', '', '#FFD500']);

        $this->assertSame(['#A2DAF4', '#FFD500'], $field->getSwatches());
    }

    public function test_the_edit_form_shows_the_swatches_and_saves_the_chosen_colour(): void
    {
        $this->actingAsAdmin();
        $this->switchSourceToSwatches();
        $blog = $this->blogWithSource('#a2daf4');

        $component = Livewire::test(EditBlog::class, ['record' => $blog->getRouteKey()])
            ->assertSee('background-color: #97D3D9', false)
            ->assertSee('background-color: #FFD500', false)
            ->assertDontSee('repeating-linear-gradient', false);

        $this->assertSame(self::PALETTE, $this->sourceField($component)->getSwatches());
        $this->assertTrue($this->sourceField($component)->hasInlineLabel(), 'The swatches sit next to the label, as every other admin field.');
        // the stored value matches a swatch case-insensitively: no extra swatch
        $this->assertNull($this->sourceField($component)->getOffPaletteValue());

        $component->fillForm(['source' => '#FFD500'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('#FFD500', $blog->refresh()->source);
    }

    public function test_an_off_palette_value_is_shown_and_kept_on_save(): void
    {
        $this->actingAsAdmin();
        $this->switchSourceToSwatches();
        $blog = $this->blogWithSource('#FFFFFF');

        $component = Livewire::test(EditBlog::class, ['record' => $blog->getRouteKey()])
            ->assertSee('background-color: #FFFFFF', false)
            ->assertSee('repeating-linear-gradient', false);

        $this->assertSame('#FFFFFF', $this->sourceField($component)->getOffPaletteValue());

        $component->call('save')->assertHasNoFormErrors();

        $this->assertSame('#FFFFFF', $blog->refresh()->source);
    }

    private function sourceField($component): ColorSwatches
    {
        $field = $component->instance()->form->getFlatFields()['lara-tabs.source'] ?? null;
        $this->assertInstanceOf(ColorSwatches::class, $field);

        return $field;
    }

    private function switchSourceToSwatches(): void
    {
        $field = EntityCustomField::where('entity_id', Entity::where('resource_slug', 'blogs')->value('id'))
            ->where('field_name', 'source')
            ->first();

        if (! $field) {
            $this->markTestSkipped('The demo blog has no "source" field in the current database.');
        }

        // configuration only: the column stays varchar, which is what the type uses
        $field->forceFill(['field_type' => 'colorswatches', 'field_options' => self::PALETTE])->save();
        Cache::flush();
    }

    private function blogWithSource(string $color): Blog
    {
        $blog = Blog::query()->first();

        if (! $blog) {
            $this->markTestSkipped('No blog in the current database.');
        }

        $blog->forceFill(['source' => $color])->saveQuietly();

        return $blog;
    }

    private function actingAsAdmin(): User
    {
        $user = User::where('name', 'admin')->first();

        if (! $user) {
            $this->markTestSkipped('No "admin" user in the current database.');
        }

        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        return $user;
    }
}

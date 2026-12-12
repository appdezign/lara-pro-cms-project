<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Lara\App\Filament\Resources\Blogs\Pages\EditBlog;
use Lara\App\Models\Blog;
use Lara\Common\Models\ObjectRelated;
use Lara\Common\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Related external URLs (HasRelatedSection, repeater related_urls) are saved through the
 * related section's relationship as [{"title": …, "url": …}] and loaded back into the form.
 */
class AdminRelatedUrlsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_related_urls_are_saved_and_loaded_back(): void
    {
        $this->actingAsAdmin();
        $blog = Blog::factory()->create(['language' => 'nl']);

        $urls = [
            ['title' => 'Lara CMS', 'url' => 'https://www.laracms.nl'],
            ['title' => 'Laravel', 'url' => 'https://laravel.com/docs'],
        ];

        $undoRepeaterFake = Repeater::fake();

        Livewire::test(EditBlog::class, ['record' => $blog->id])
            ->fillForm(['related' => ['related_urls' => $urls]])
            ->callAction('save')
            ->assertHasNoFormErrors();

        $related = ObjectRelated::where('entity_type', Blog::class)->where('entity_id', $blog->id)->sole();
        // MySQL stores JSON objects with their keys sorted: compare the values, not the key order
        $this->assertEquals($urls, $related->related_urls);
        $this->assertTrue(array_is_list($related->related_urls), 'Stored as a list, as the other related columns.');

        Livewire::test(EditBlog::class, ['record' => $blog->id])
            ->assertFormSet(['related.related_urls' => $urls]);

        $undoRepeaterFake();
    }

    public function test_a_related_url_needs_a_title_and_a_valid_web_url(): void
    {
        $this->actingAsAdmin();
        $blog = Blog::factory()->create(['language' => 'nl']);

        $undoRepeaterFake = Repeater::fake();

        Livewire::test(EditBlog::class, ['record' => $blog->id])
            ->fillForm(['related' => ['related_urls' => [
                ['title' => '', 'url' => 'not a url'],
                ['title' => 'Script', 'url' => 'javascript:alert(1)'],
            ]]])
            ->callAction('save')
            ->assertHasFormErrors([
                'related.related_urls.0.title' => 'required',
                'related.related_urls.0.url',
                'related.related_urls.1.url',
            ]);

        $undoRepeaterFake();

        $this->assertNull(ObjectRelated::where('entity_type', Blog::class)->where('entity_id', $blog->id)->value('related_urls'));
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

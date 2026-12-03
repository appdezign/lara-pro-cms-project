<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Lara\Common\Models\Tag;
use Lara\Front\Services\FrontEntityResolver;
use Lara\Front\Services\FrontListBuilder;
use Lara\Front\Services\FrontTermRepository;
use Tests\TestCase;

/**
 * The front tag trees (tag-sorted lists, the tag tree of an entity) leave out unpublished tags,
 * with their whole branch (as v8 did).
 */
class TagTreePublishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_unpublished_child_tag_is_left_out_of_the_tree(): void
    {
        $this->blogTag('tech-team-news')->update(['publish' => 0]);

        foreach ($this->trees() as $tree) {
            $slugs = $this->slugs($tree);

            $this->assertContains('team-news', $slugs);
            $this->assertNotContains('tech-team-news', $slugs);
            $this->assertContains('marketing-team-news', $slugs);
        }
    }

    public function test_an_unpublished_parent_tag_leaves_out_its_whole_branch(): void
    {
        $this->blogTag('team-news')->update(['publish' => 0]);
        $this->blogTag('home-blog-widget')->update(['publish' => 0]);

        foreach ($this->trees() as $tree) {
            $this->assertSame([], $this->slugs($tree));
        }
    }

    /**
     * @return list<Collection>
     */
    private function trees(): array
    {
        $entity = app(FrontEntityResolver::class)->getResourceBySlug('blogs');

        return [
            app(FrontListBuilder::class)->getEntityTerms('nl', $entity, null)->category,
            app(FrontTermRepository::class)->getTagTreeWithCount('nl', $entity)->category,
        ];
    }

    /**
     * @return list<string>
     */
    private function slugs(Collection $nodes): array
    {
        return $nodes->flatMap(fn (Tag $node) => [$node->slug, ...$this->slugs($node->children)])->all();
    }

    private function blogTag(string $slug): Tag
    {
        $tag = Tag::where('resource_slug', 'blogs')->where('language', 'nl')->where('slug', $slug)->first();

        if (! $tag) {
            $this->markTestSkipped("No blog tag '{$slug}' in the test database.");
        }

        return $tag;
    }
}

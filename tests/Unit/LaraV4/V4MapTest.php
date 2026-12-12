<?php

namespace Tests\Unit\LaraV4;

use App\Console\Commands\LaraV4\Support\V4Map;
use PHPUnit\Framework\TestCase;

class V4MapTest extends TestCase
{
    /** Every module of a v4.9.00 install (lara_system_modules). */
    private const V49_MODULES = [
        'pages', 'menu_editor', 'news', 'newsletter', 'links', 'portfolio', 'docs', 'faq', 'video', 'seo',
        'users', 'maps', 'contactform', 'sitemap', 'team', 'gallery', 'events', 'sliders', 'widgets',
        'settings', 'search', '404', 'mailchimp', 'audio', 'facebook', 'product', 'places', 'language',
    ];

    /** The extra modules of the older v4 schema (erwinnyhoff.nl). */
    private const OLDER_MODULES = ['banners', 'styles', 'faces', 'metro'];

    public function test_every_v49_module_is_either_a_content_or_a_system_module(): void
    {
        foreach (self::V49_MODULES as $module) {
            $this->assertTrue(
                V4Map::isContentModule($module) xor V4Map::isSystemModule($module),
                "{$module} must be exactly one of content or system",
            );
        }
    }

    public function test_modules_with_a_kind_have_a_v10_resource(): void
    {
        foreach (self::V49_MODULES as $module) {
            if (V4Map::kind($module) !== null) {
                $this->assertNotNull(V4Map::resource($module), $module);
            }
        }
    }

    public function test_the_corpot_modules_map_to_their_v10_types(): void
    {
        $this->assertSame(['pages', V4Map::KIND_CORE], [V4Map::resource('pages'), V4Map::kind('pages')]);
        $this->assertSame(['sliders', V4Map::KIND_CORE], [V4Map::resource('sliders'), V4Map::kind('sliders')]);
        $this->assertSame(['galleries', V4Map::KIND_STANDARD], [V4Map::resource('gallery'), V4Map::kind('gallery')]);
        $this->assertSame(['contactforms', V4Map::KIND_FORM], [V4Map::resource('contactform'), V4Map::kind('contactform')]);
    }

    public function test_object_tables_follow_the_module_name_except_newsletters(): void
    {
        $this->assertSame('gallery', V4Map::objectTable('gallery'));
        $this->assertSame('newsletters', V4Map::objectTable('newsletter'));
        $this->assertNull(V4Map::objectTable('contactform'));
        $this->assertNull(V4Map::objectTable('settings'));
        $this->assertNotContains('contactform', V4Map::objectModules());
        $this->assertContains('gallery', V4Map::objectModules());
    }

    public function test_entity_keys_are_the_singular_of_the_resource(): void
    {
        $this->assertSame('gallery', V4Map::entityKey('gallery'));
        $this->assertSame('blog', V4Map::entityKey('news'));
        $this->assertSame('video', V4Map::entityKey('video'));
        $this->assertSame('contactform', V4Map::entityKey('contactform'));
        $this->assertNull(V4Map::entityKey('faq'));
    }

    public function test_only_used_demo_and_form_modules_keep_a_demo_type(): void
    {
        $this->assertSame(['video', 'contactform'], V4Map::keptDemoKeys(['pages', 'gallery', 'video', 'contactform', 'search', 'faq']));
        $this->assertSame([], V4Map::keptDemoKeys(['pages', 'gallery', 'news']), 'standard types are kept anyway, not as demo types');
    }

    public function test_the_quote_form_is_a_site_form_not_kept_from_the_demo(): void
    {
        $this->assertSame(['quoteforms', V4Map::KIND_SITE_FORM], [V4Map::resource('quoteform'), V4Map::kind('quoteform')]);
        $this->assertNull(V4Map::objectTable('quoteform'));
        $this->assertTrue(V4Map::isForm('quoteform'));
        $this->assertTrue(V4Map::isForm('contactform'));
        $this->assertFalse(V4Map::isForm('gallery'));
        $this->assertSame(['contactform'], V4Map::keptDemoKeys(['pages', 'contactform', 'quoteform']), 'the site builds quoteforms itself');
    }

    public function test_a_setting_is_either_mapped_or_dropped(): void
    {
        $this->assertSame([], array_intersect(array_keys(V4Map::SETTINGS), array_keys(V4Map::DROPPED_SETTINGS)));
        $this->assertSame('company_latitude', V4Map::setting('company_lat'));
        $this->assertSame('company_email', V4Map::setting('standard_email'));
        $this->assertNull(V4Map::setting('google_analytics_code'));
    }

    public function test_the_nyhoff_modules_map_to_their_v10_types(): void
    {
        $this->assertSame(['events', V4Map::KIND_DEMO, 'event'], [V4Map::resource('events'), V4Map::kind('events'), V4Map::entityKey('events')]);
        $this->assertSame(['releases', V4Map::KIND_SITE, 'release'], [V4Map::resource('audio'), V4Map::kind('audio'), V4Map::entityKey('audio')]);
        $this->assertSame(['blogs', 'videos'], [V4Map::resource('news'), V4Map::resource('video')]);
        $this->assertNull(V4Map::resource('metro'));
        $this->assertArrayHasKey('metro', V4Map::UNUSED_MODULES);
        $this->assertSame('metro', V4Map::objectTable('metro'));
    }

    public function test_events_keep_their_demo_type_and_a_site_type_is_not_kept_from_the_demo(): void
    {
        $this->assertSame(['event', 'video', 'contactform'], V4Map::keptDemoKeys(['pages', 'events', 'audio', 'video', 'contactform', 'metro']));
    }

    public function test_every_module_of_the_older_schema_is_known(): void
    {
        foreach (self::OLDER_MODULES as $module) {
            $this->assertTrue(V4Map::isContentModule($module) xor V4Map::isSystemModule($module), $module);
        }
    }
}

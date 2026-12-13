<?php

namespace App\Console\Commands\LaraV4\Support;

use Illuminate\Support\Str;

/**
 * Every translation of CMS v4.9 configuration to Lara CMS v10.
 *
 * A v4 module (lara_system_modules.module_name) is either a content module, with an
 * object table and a v10 content type, or a system module (menu editor, settings,
 * users, ...), which v10 covers with its own screens.
 */
final class V4Map
{
    /** A v10 core content type (page, larawidget, slider): its data only is imported. */
    public const KIND_CORE = 'core';

    /** A v10 standard content type every site keeps (blog, doc, gallery): kept by prepare-target. */
    public const KIND_STANDARD = 'standard';

    /** A v10 form (contactform): kept by prepare-target with the form views of the theme. */
    public const KIND_FORM = 'form';

    /** A v10 demo content type (video): kept from the demo by lara:v4:prepare-target when the v4 site uses the module. */
    public const KIND_DEMO = 'demo';

    /**
     * A content type built in the site itself (releases, the audio of erwinnyhoff.nl): not in the demo,
     * so prepare-target does not keep it; the import fills it once the site has it.
     */
    public const KIND_SITE = 'site';

    /**
     * A form type built in the site itself (quoteforms, from macgyver; hagelbestendigdak.com's
     * Offerte): imported as a form, as KIND_FORM, but not kept from the demo by prepare-target.
     */
    public const KIND_SITE_FORM = 'site-form';

    /** The v10 standard content types every site keeps (as V8Map::STANDARD_ENTITIES), by entity key. */
    public const STANDARD_KEYS = ['blog', 'doc', 'gallery'];

    /**
     * v4 content modules: object table (lara_{language}_{table}), v10 resource slug and
     * kind. A module with a v10 resource of null has no v10 counterpart yet (reported
     * by the inventory when it has records).
     */
    private const CONTENT_MODULES = [
        'pages' => ['table' => 'pages', 'resource' => 'pages', 'kind' => self::KIND_CORE],
        'widgets' => ['table' => 'widgets', 'resource' => 'widgets', 'kind' => self::KIND_CORE],
        'sliders' => ['table' => 'sliders', 'resource' => 'sliders', 'kind' => self::KIND_CORE],
        'gallery' => ['table' => 'gallery', 'resource' => 'galleries', 'kind' => self::KIND_STANDARD],
        'news' => ['table' => 'news', 'resource' => 'blogs', 'kind' => self::KIND_STANDARD],
        'docs' => ['table' => 'docs', 'resource' => 'docs', 'kind' => self::KIND_STANDARD],
        'contactform' => ['table' => null, 'resource' => 'contactforms', 'kind' => self::KIND_FORM],
        'quoteform' => ['table' => null, 'resource' => 'quoteforms', 'kind' => self::KIND_SITE_FORM],
        'audio' => ['table' => 'audio', 'resource' => 'releases', 'kind' => self::KIND_SITE],
        'events' => ['table' => 'events', 'resource' => 'events', 'kind' => self::KIND_DEMO],
        'faces' => ['table' => 'faces', 'resource' => null, 'kind' => null],
        'metro' => ['table' => 'metro', 'resource' => null, 'kind' => null],
        'faq' => ['table' => 'faq', 'resource' => null, 'kind' => null],
        'links' => ['table' => 'links', 'resource' => null, 'kind' => null],
        'places' => ['table' => 'places', 'resource' => null, 'kind' => null],
        'portfolio' => ['table' => 'portfolio', 'resource' => 'portfolios', 'kind' => self::KIND_DEMO],
        'product' => ['table' => 'product', 'resource' => null, 'kind' => null],
        'team' => ['table' => 'team', 'resource' => 'teams', 'kind' => self::KIND_DEMO],
        // swvzofriesland.nl: vacancies, innovation pilots (with a PDF each), school boards (with a
        // logo) and their school locations (school_location rows, no object table: V4Source::schoolLocations())
        'jobs' => ['table' => 'jobs', 'resource' => 'jobs', 'kind' => self::KIND_SITE],
        'innov' => ['table' => 'innov', 'resource' => 'pilots', 'kind' => self::KIND_SITE],
        'school' => ['table' => 'school', 'resource' => 'boards', 'kind' => self::KIND_SITE],
        'schoolloc' => ['table' => null, 'resource' => 'locations', 'kind' => self::KIND_DEMO],
        // swvzofriesland.nl: the school module before school/schoolloc (2015), and an OPR agenda with test rows
        'schools' => ['table' => 'schools', 'resource' => null, 'kind' => null],
        'eventz' => ['table' => 'eventz', 'resource' => null, 'kind' => null],
        'video' => ['table' => 'video', 'resource' => 'videos', 'kind' => self::KIND_DEMO],
        'newsletter' => ['table' => 'newsletters', 'resource' => null, 'kind' => null],
    ];

    /**
     * v4 content modules whose records are not imported because the site does not use them
     * (with the reason, reported as info instead of a missing-type warning).
     */
    public const UNUSED_MODULES = [
        'metro' => 'home tiles with placeholder text, not shown by the template',
    ];

    /**
     * v4 modules that are screens or page functions without content of their own; v10 has
     * its own (menu, SEO, users, settings, search, sitemap) or drops them (Facebook,
     * Mailchimp sign-up, maps as a module).
     */
    public const SYSTEM_MODULES = [
        'menu_editor', 'seo', 'users', 'maps', 'sitemap', 'settings', 'search', '404',
        'mailchimp', 'facebook', 'language',
        // older schema (erwinnyhoff.nl): banner screen without a table, theme colour editor
        'banners', 'styles',
    ];

    /**
     * v4 meta columns whose v10 column has another name, per module. Every other v4 meta column
     * is copied to the v10 column of the same name when the v10 table has one (the site builds its
     * types with the v4 names); a date column (…date) as a date (V4ContentImporter::metaColumns()).
     */
    public const META_COLUMNS = [
        'team' => ['voornaam' => 'first_name', 'tussenvoegsel' => 'middle_name'],
    ];

    /**
     * v4 tables of child rows without an object table of their own (the module of the rows =>
     * their table): a module is used when its table has rows.
     */
    public const CHILD_TABLES = [
        'schoolloc' => 'school_location',
    ];

    /**
     * v4 system settings (lara_system_settings.object_title) → v10 setting key
     * (lara_sys_settings.key).
     */
    public const SETTINGS = [
        'company_name' => 'company_name',
        'standard_email' => 'company_email',
        'company_street' => 'company_street',
        'company_street_nr' => 'company_street_nr',
        'company_pcode' => 'company_pcode',
        'company_city' => 'company_city',
        'company_region' => 'company_region',
        'company_country' => 'company_country',
        'company_telephone' => 'company_telephone',
        'company_lat' => 'company_latitude',
        'company_long' => 'company_longitude',
        'company_facebook' => 'company_facebook_account',
        'company_twitter' => 'company_twitter_account',
        'google_maps_zoom' => 'google_maps_zoom',
    ];

    /**
     * v4 settings deliberately not imported, with the reason (reported, not a finding).
     */
    public const DROPPED_SETTINGS = [
        'display_default' => 'list length: v10 sets it per view (paginate)',
        'language_default' => 'v10 language settings (lara_sys_languages)',
        'google_analytics_code' => 'Universal Analytics (UA-…) stopped in 2023; v10 uses a GA4 ID',
        'password_autocomplete' => 'v10 admin login',
        'company_addthis' => 'AddThis was shut down in 2023',
    ];

    public static function isContentModule(string $module): bool
    {
        return array_key_exists($module, self::CONTENT_MODULES);
    }

    public static function isSystemModule(string $module): bool
    {
        return in_array($module, self::SYSTEM_MODULES, true);
    }

    /**
     * The object table name (without the lara_{language}_ prefix) of a content module.
     */
    public static function objectTable(string $module): ?string
    {
        return self::CONTENT_MODULES[$module]['table'] ?? null;
    }

    /**
     * The v10 resource slug of a content module, or null when v10 has none for it.
     */
    public static function resource(string $module): ?string
    {
        return self::CONTENT_MODULES[$module]['resource'] ?? null;
    }

    public static function kind(string $module): ?string
    {
        return self::CONTENT_MODULES[$module]['kind'] ?? null;
    }

    /**
     * Whether a module is a form (a demo form or a form type the site builds): its menu item is a
     * v10 form item, without index view or detail pages.
     */
    public static function isForm(string $module): bool
    {
        return in_array(self::kind($module), [self::KIND_FORM, self::KIND_SITE_FORM], true);
    }

    /**
     * The v4 content modules that have an object table.
     *
     * @return list<string>
     */
    public static function objectModules(): array
    {
        return array_keys(array_filter(self::CONTENT_MODULES, fn (array $module): bool => $module['table'] !== null));
    }

    /**
     * The v10 entity key of a content module (galleries → gallery), or null without a v10 type.
     */
    public static function entityKey(string $module): ?string
    {
        $resource = self::resource($module);

        return $resource === null ? null : Str::singular($resource);
    }

    /**
     * The v10 demo types (kind demo or form) a v4 site keeps: those of the modules it uses.
     *
     * @param  list<string>  $usedModules  modules with records or a menu item
     * @return list<string> entity keys
     */
    public static function keptDemoKeys(array $usedModules): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (string $module): ?string => in_array(self::kind($module), [self::KIND_DEMO, self::KIND_FORM], true) ? self::entityKey($module) : null,
            $usedModules,
        ))));
    }

    public static function setting(string $v4Key): ?string
    {
        return self::SETTINGS[$v4Key] ?? null;
    }
}

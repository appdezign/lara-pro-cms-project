<?php

declare(strict_types=1);

use Usamamuneerchaudhary\FilaRank\Models\SeoMeta;

return [

    /*
    |--------------------------------------------------------------------------
    | Site defaults
    |--------------------------------------------------------------------------
    */
    'site' => [
        'name' => env('APP_NAME', 'Laravel'),
        'title_separator' => ' — ',
        'description' => null,
        'og_image' => null,
        'twitter_handle' => null,
        'search_url' => null, // e.g. https://example.com/search?q={search_term_string}
    ],

    /*
    |--------------------------------------------------------------------------
    | Tag rendering
    |--------------------------------------------------------------------------
    */
    'render' => [
        'title_tag' => true,
        'canonical' => true,
        'open_graph' => true,
        'twitter_cards' => true,
        'json_ld' => true,
        'json_ld_type' => 'Article',
        'schema_types' => [
            'organization' => true,
            'website' => true,
            'breadcrumb' => true,
            'article' => true,
            'faq' => true,
            'product' => false,
            'webpage' => false,
            'local_business' => false,
            'person' => false,
            'event' => false,
            'howto' => false,
            'video' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Analysis
    |--------------------------------------------------------------------------
    */
    'analysis' => [
        'disabled_checks' => [
            'image-alt-text',
        ],
        'site_host' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Persistence
    |--------------------------------------------------------------------------
    */
    'persist_score' => true,

    /*
    |--------------------------------------------------------------------------
    | Multilingual readability
    |--------------------------------------------------------------------------
    |
    | Off: analysis always uses the English pack and the content-language
    | selector is hidden. On: per-record locale picks EN/NL/FR/DE/ES packs.
    |
    */
    'multilingual' => env('FILARANK_MULTILINGUAL', false),

    /*
    |--------------------------------------------------------------------------
    | Cross-record reports
    |--------------------------------------------------------------------------
    */
    'scanned_models' => [
        // \App\Models\Post::class => ['label' => 'title'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Redirects
    |--------------------------------------------------------------------------
    */
    'redirects' => [
        'enabled' => true,
        // Lara registers HandleRedirects itself (LaraFrontServiceProvider), and
        // leaves it out before setup, when the seo_redirects table is missing.
        'auto_register_middleware' => env('FILARANK_AUTO_REDIRECTS', false),
        'ignore_paths' => ['/telescope*', '/horizon*', '/_debugbar*', '/livewire*'],
        // Off: filarank builds the old and new URL as /{slug}, which is not a Lara URL.
        'auto_on_slug_change' => false,
        'only_when_published' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cornerstone
    |--------------------------------------------------------------------------
    */
    'cornerstone' => [
        'min_incoming_links' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sitemap
    |--------------------------------------------------------------------------
    */
    // Lara writes its own public/sitemap.xml (google-sitemap, scheduler).
    'sitemap' => [
        'enabled' => false,
        'path' => 'sitemap.xml',
        'legacy_path' => 'filarank-sitemap.xml',
        'index' => true,
        'images' => true,
        'html' => true,
        'changefreq' => 'weekly',
        'priority' => 0.5,
        'cache_seconds' => 3600,

        // Default for the "ping search engines" toggle in SEO Settings.
        'ping' => false,
        'ping_endpoints' => [
            'https://www.bing.com/ping?sitemap={sitemap}',
        ],
    ],

    'files' => [
        // Lara sites serve a static public/robots.txt.
        'robots' => [
            'enabled' => false,
        ],
        'llms' => [
            'enabled' => false,
            'limit' => 100,
        ],
    ],

    'indexnow' => [
        // Off: submits /{slug} URLs on every save, also from staging.
        'enabled' => env('FILARANK_INDEXNOW', false),
        'endpoint' => 'https://api.indexnow.org/indexnow',
    ],

    'templates' => [
        'title' => '{{title}} {{sep}} {{site}}',
        'description' => null,
        'titles' => [],
        'descriptions' => [],
    ],

    'robots' => [
        'defaults' => [
            'max-snippet' => null,
            'max-image-preview' => null,
            'max-video-preview' => null,
        ],
    ],

    'knowledge' => [
        'same_as' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Technical audit
    |--------------------------------------------------------------------------
    |
    | The crawler only fetches URLs on the app's own host. Add extra hosts here
    | to allow them; they must resolve to public IP addresses.
    |
    */
    'audit' => [
        'allowed_hosts' => [],
        'max_pages' => 500,
        'delay_ms' => 0,

        // Run the technical audit (and the SEO Health score refresh) as a
        // queued job instead of inside the panel request. The job timeout
        // must stay shorter than your queue connection's `retry_after`
        // (config/queue.php in your app) so a worker never reserves the
        // same audit twice.
        'queue' => env('FILARANK_AUDIT_QUEUE', true),
        'queue_name' => env('FILARANK_AUDIT_QUEUE_NAME', 'default'),
        'job_timeout' => 1800,
        'unique_for' => 3600,

        // Nightly scheduled audit via `filarank:audit`. Off by default;
        // the panel button and the artisan command always work.
        'schedule' => env('FILARANK_AUDIT_SCHEDULE', false),
        'schedule_at' => env('FILARANK_AUDIT_SCHEDULE_AT', '02:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    |
    | Add your own model names to any provider's `models` list and they become
    | selectable in Settings — the list is the allowlist, nothing is hardcoded.
    | The first entry is used when no model has been chosen.
    |
    | `rates` are USD per 1M tokens and drive the spend estimate on the SEO
    | Overview. Key a rate by model name to price it exactly; anything without
    | its own entry falls back to `default`.
    |
    */
    'ai' => [
        'default_provider' => env('FILARANK_AI_PROVIDER', 'openai'),
        'providers' => [
            'openai' => [
                'api_key' => env('OPENAI_API_KEY'),
                'models' => ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini'],
                'rates' => [
                    'default' => ['in' => 0.15, 'out' => 0.60],
                    'gpt-4o' => ['in' => 2.50, 'out' => 10.00],
                ],
            ],
            'gemini' => [
                'api_key' => env('GEMINI_API_KEY'),
                'models' => ['gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-1.5-pro'],
                'rates' => [
                    'default' => ['in' => 0.10, 'out' => 0.40],
                ],
            ],
            'anthropic' => [
                'api_key' => env('ANTHROPIC_API_KEY'),
                'models' => ['claude-3-5-haiku-latest', 'claude-3-5-sonnet-latest'],
                'rates' => [
                    'default' => ['in' => 0.80, 'out' => 4.00],
                ],
            ],
            'mistral' => [
                'api_key' => env('MISTRAL_API_KEY'),
                'models' => ['mistral-small-latest', 'mistral-large-latest'],
                'rates' => [
                    'default' => ['in' => 0.10, 'out' => 0.30],
                ],
            ],
            'deepseek' => [
                'api_key' => env('DEEPSEEK_API_KEY'),
                'models' => ['deepseek-chat'],
                'rates' => [
                    'default' => ['in' => 0.14, 'out' => 0.28],
                ],
            ],
            'fake' => [
                'api_key' => null,
                'models' => ['fake-model'],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rank tracker
    |--------------------------------------------------------------------------
    */
    'rank_tracker' => [
        'provider' => env('FILARANK_RANK_PROVIDER', 'serpapi'),
        'serpapi_key' => env('SERPAPI_API_KEY'),
        'schedule' => false,
        'schedule_at' => '03:00',

        // Scraping Google breaks their terms of service and stops working
        // without warning. Opt in explicitly if you accept that.
        'allow_scrape' => env('FILARANK_ALLOW_SCRAPE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    */
    /*
     * A replacement must extend SeoMeta, since FilaRank calls its methods
     * (refreshScore) and reads its columns throughout.
     */
    'seo_meta_model' => SeoMeta::class,
    'table_name' => 'lara_object_seo',
];

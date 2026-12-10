<?php

/*
 * Settings for the CMS v4.9 → Lara CMS v10 migration (lara:v4:* commands).
 *
 * v4 is the plain-PHP CMS (Smarty, no framework) that came before Lara. The source
 * database is the "lara_v4" connection in config/database.php.
 * See docs/migrate-v4/RUNBOOK.md for the procedure.
 */

return [

    /*
     * Database connection of the v4 source (read-only).
     */
    'connection' => 'lara_v4',

    /*
     * Absolute path of the v4 media folder (cms/media of the v4 site), with one
     * subfolder per module and below it one per language: {module}/{language}/{file}.
     * Files are only read from here.
     */
    'media_path' => env('LARA_V4_MEDIA_PATH'),

    /*
     * Absolute path of the v4 site root (the folder with cms/ and admin/), for files the text
     * links outside cms/media, such as a press kit in /downloads/. Optional.
     */
    'site_path' => env('LARA_V4_SITE_PATH'),

    /*
     * The table prefix of the v4 database (DBPREFIX in the v4 cms/config/config.php):
     * lara_ on most sites, next_ on older ones (erwinnyhoff.nl).
     */
    'table_prefix' => env('LARA_V4_TABLE_PREFIX', 'lara_'),

    /*
     * The language of the v4 content tables (lara_{language}_*). v4 sites without
     * MULTI_LANGUAGE have one: nl.
     */
    'language' => env('LARA_V4_LANGUAGE', 'nl'),

    /*
     * The site's own decisions for the import (v4-site.php in the site root; see
     * v4-site.example.php): records left out or unpublished, users, extra redirects.
     */
    'site' => env('LARA_V4_SITE', base_path('v4-site.php')),

    /*
     * The host names of the v4 site (comma separated in LARA_V4_SITE_HOSTS, e.g.
     * "corpotfotografie.nl"), so absolute URLs to the site itself are treated as
     * internal (www. is ignored).
     */
    'site_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('LARA_V4_SITE_HOSTS', ''))))),

];

<?php

/*
 * The site's own decisions for the v4 → v10 import (lara:v4:import), as v4-site.php in the
 * site root (or the path in LARA_V4_SITE). Commit it to the site branch, never to
 * v8-migration. Every key is optional. See docs/migrate-v4/RUNBOOK.md.
 */

return [

    // records left out, per v4 module (ids or '*' for the whole module); 'categories' for categories
    'skip' => [
        'pages' => [51, 52],
        'widgets' => '*',
        'categories' => [519],
    ],

    // records published in v4 but not reachable there: imported unpublished
    'unpublish' => [
        'video' => [1],
    ],

    // records v4 sorts as equal (same sort value), in the order the live site shows them
    'order' => [
        'categories' => [516, 518, 504],
    ],

    // v4 user names that get a v10 account (webmaster role; admins get superadmin); name =>
    // e-mail gives the account another address than its v4 one (also used to match owners)
    'users' => ['webmaster'],
    // 'users' => ['webmaster' => 'info@client.nl'],

    // unpublished v4 menu items that stay reachable at their own URL (out of the navigation),
    // e.g. a page linked from the footer; other unpublished items redirect to their parent
    'hidden' => [6197],

    // v4 modules the theme only lists, without detail pages: no redirects for their records
    // (erwinnyhoff.nl: the tour lists the events and links each to its ticket URL)
    'list_only' => ['events'],

    // menu items of a module without a v10 type, imported as a page of their own (id 900000 +
    // the item id, the item's title and slug, an empty text the theme fills)
    // (autobedrijfvandermeulen.nl: Occasions, a product module page with a stock plugin)
    'as_page' => [6212],

    // records unpublished in v4 that a published menu item shows there: imported published
    // (swvzofriesland.nl: the Home and Het scholenoverleg pages)
    'publish' => [
        'pages' => [12, 35],
    ],

    // text pages the v4 template includes, imported as widgets (page id => v10 hook; id 900000 +
    // the page id) instead of pages; the page and its menu item are left out
    'as_widget' => [24 => 'content_top'],

    // the intro v4 shows above a list by its page (module menu item id => page id): the text of
    // the list's module page; the page itself is left out (swvzofriesland.nl: the pilots)
    'module_text' => [6263 => 53],

    // tags made from a v4 meta value (fixed tag id => module, column, value, title)
    // (swvzofriesland.nl: the school holidays among the events)
    'meta_tags' => [
        990001 => ['module' => 'events', 'column' => 'event_type', 'value' => 'vacation', 'title' => 'Vakanties'],
    ],

    // extra redirects (old path => new path), next to those the menu import derives
    'redirects' => [
        '/nl/portfolio/old-page.html' => '/nl/portfolio',
    ],

    // menu items v4 does not have: an unpublished item gives a site form (a v10 type of its
    // own, e.g. a call-me popup) its routes; 'parent' is the route of the parent item
    'menu_items' => [
        ['id' => 990001, 'parent' => 'contact', 'title' => 'Belmij', 'slug' => 'belmij', 'form' => 'callmeforms', 'publish' => false],
    ],

];

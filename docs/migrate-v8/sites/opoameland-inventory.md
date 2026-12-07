
### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 40 | en 2, nl 38 | 0 | 3 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 1 | nl 1 | 0 | 3 | 0 |
| team | Team | entity | Eve\Models\Team | lara_content_teams | 1 | nl 1 | 0 | 4 | 0 |
| event | Events | entity | Eve\Models\Event | lara_content_events | 22 | nl 22 | 0 | 6 | 0 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 10 | nl 10 | 0 | 12 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 6 | nl 6 | 0 | 15 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 0 | 0 | 0 | 6 | 0 |
| contactform | Contactform | form | Eve\Models\Contactform | lara_form_contactforms | 68 | — | 0 | 3 | 0 |
| gallery | Galleries | entity | Eve\Models\Gallery | lara_content_galleries | 1 | nl 1 | 0 | 0 | 0 |
| video | Videos | entity | Eve\Models\Video | lara_content_videos | 2 | nl 2 | 0 | 0 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 153 | nl 153 | 0 | 1 | 0 |
| link | Links | entity | Eve\Models\Link | lara_content_links | 1 | nl 1 | 0 | 1 | 0 |
| card | Cards | entity | Eve\Models\Card | lara_content_cards | 9 | nl 9 | 0 | 0 | 0 |
| job | Jobs | entity | Eve\Models\Job | lara_content_jobs | 5 | nl 5 | 0 | 5 | 0 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| location | Locations | 0 | 0 | 1 | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | 2 | 0 | 3 | 0 | 0 | 0 | 0 |
| classicform | Classicforms | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| faq | Faqs | 3 | 0 | 0 | 0 | 0 | 0 | 1 |

### System screens (not entities in v10; their data is imported by the data commands)

| Key | Title | Group | v8 model |
| --- | --- | --- | --- |
| menuitem | Menu | menu | Lara\Common\Models\Menuitem |
| menu | Menus | menu | Lara\Common\Models\Menu |
| translation | Translations | tools | Lara\Common\Models\Translation |
| setting | Settings | tools | Lara\Common\Models\Setting |
| user | Users | auth | Lara\Common\Models\User |
| seo | Seos | seo | Lara\Common\Models\Seo |
| redirect | Redirects | seo | Lara\Common\Models\Redirect |
| role | Roles | auth | Lara\Common\Models\Userrole |
| ability | Abilities | auth | Lara\Common\Models\Userability |
| entitygroup | Entitygroups | builder | Lara\Common\Models\Entitygroup |
| tag | Tags | tag | Lara\Common\Models\Tag |
| language | Languages | menu | Lara\Common\Models\Language |
| headertag | Headertags | seo | Lara\Common\Models\Headertag |

### Custom field types (core content types keep their v10 fields)

| v8 type | Fields | v10 type | Used by |
| --- | --- | --- | --- |
| string | 25 | string | blog, contactform, cta, doc, event, job, larawidget, link, page, slider, team |
| selectone | 13 | core only | cta, larawidget, page, slider |
| boolean | 5 | toggle | blog, larawidget, page |
| date | 3 | date | event, job |
| custom | 3 | core only | larawidget |
| text | 2 | textarea | contactform, slider |
| time | 2 | time | event |
| intunsigned | 2 | core only | larawidget |
| email | 1 | email | contactform |
| selectone2one | 1 | core only | cta |
| decimal142 | 1 | decimal_14_2 | job |
| mcemin | 1 | core only | slider |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | after | 12 | after-last |
| hook | between | 6 | after-slug |
| hook | default | 3 | default |
| hook | before | 2 | before-title |
| state | enabled | 22 | enabled |
| state | hidden | 1 | hidden |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 24, videos 1, videofiles 1, files 24 | localdisk |
| blog | seo opengraph | related relatable | yes | images 24, videos 1, videofiles 1, files 24 | localdisk |
| team | seo opengraph | related relatable |  | images 1, videos 1, files 1 | localdisk |
| event |  | relatable |  | images 24 | localdisk |
| slider |  |  | yes (default: home) | images 1 | localdisk |
| larawidget |  |  |  | images 1 | localdisk |
| cta |  |  |  | images 1 | localdisk |
| contactform |  |  |  |  | localdisk |
| gallery |  |  | yes | images 24 | localdisk |
| video | seo |  | yes | videos 1 | localdisk |
| doc |  | relatable | yes | files 1 | localdisk |
| link |  |  |  |  | localdisk |
| card |  |  |  | images 1 | localdisk |
| job |  |  |  | files 8 | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | footer2 (1), home2 (1), sidebar_right (2) | home1 (1), home3 (1) | sidebar_right |
| larawidget | iconalign | iconalign | — | — | — |
| larawidget | resource_slug | relentkey | docs (1), events (1) | — | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | none (2) | — | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | footer (1), home (1), sidebar (2) | home (2) | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | module (2), text (2) | text (2) | — |
| cta | hook | hook | — | — | — |
| cta | overlaycolor | overlaycolor | — | — | — |
| cta | overlaytransp | overlaytransp | — | — | — |
| cta | type | type | — | — | — |
| slider | captiontype | captiontype | fade (4) | — | — |
| slider | overlaycolor | overlaycolor | black (1) | — | — |
| slider | overlaysize | overlaysize | full (1) | — | — |
| slider | overlaytransp | overlaytransp | — | — | — |
| slider | textposition | textposition | center (1) | — | — |
| slider | type | type | caption (4), image (5), payoff (1) | — | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | list | none | 6 | yes |
| blog | show | show | _single | none | 0 | yes |
| team | index | index | grid4 | none | 0 | yes |
| team | show | show | _single | none | 0 | yes |
| event | index | index | list | none | 0 | yes |
| event | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| video | index | index | list | none | 12 | yes |
| video | show | show | _single | none | 0 | yes |
| doc | index | index | list | _sortbytaxonomy | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| ? | form | form | _form | none | 0 | yes |
| link | index | index | list | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| card | index | index | list | none | 0 | yes |
| job | index | index | list | none | 0 | yes |
| job | show | show | _single | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Blog | blog | 1 | 0 | 0 | 0 |
| Eve\Models\Card | card | 9 | 0 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 153 | 0 | 0 |
| Eve\Models\Job | job | 0 | 4 | 0 | 0 |
| Eve\Models\Video | video | 0 | 0 | 2 | 0 |
| Lara\Common\Models\Larawidget | larawidget | 3 | 0 | 0 | 0 |
| Lara\Common\Models\Page | page | 8 | 3 | 0 | 0 |
| Lara\Common\Models\Slider | slider | 10 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/opoame8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _temp | — | 0 | 0 | 0 | 1 | 1 |  |
| blog | yes | 1 | 0 | 0 | 1 | 0 |  |
| card | yes | 9 | 0 | 0 | 9 | 0 |  |
| contactform | yes | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 0 | 0 | 0 | 0 | 0 |  |
| default | — | 0 | 0 | 0 | 1 | 1 |  |
| doc | yes | 153 | 0 | 5 | 173 | 25 |  |
| event | yes | 0 | 0 | 0 | 0 | 0 |  |
| faq | — | 0 | 0 | 0 | 0 | 0 |  |
| gallery | yes | 0 | 0 | 0 | 0 | 0 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | shares |
| job | yes | 4 | 0 | 0 | 4 | 0 |  |
| larawidget | yes | 3 | 0 | 0 | 3 | 0 |  |
| link | yes | 0 | 0 | 0 | 0 | 0 |  |
| location | — | 0 | 0 | 0 | 0 | 0 |  |
| page | yes | 11 | 0 | 3 | 8 | 0 |  |
| portfolio | — | 0 | 0 | 0 | 0 | 0 |  |
| slider | yes | 10 | 0 | 0 | 10 | 0 |  |
| tag | — | 0 | 0 | 0 | 0 | 0 |  |
| team | yes | 0 | 0 | 0 | 0 | 0 |  |
| video | yes | 0 | 0 | 0 | 0 | 0 |  |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 7 |  |
| Roles | 4 | member, editor, webmaster, administrator |
| Abilities | 112 |  |
| Languages | 2 | nl, en |
| Menus | 3 |  |
| Menu items | 35 | entity 8, form 1, page 17, parent 5, root 4 |
| Redirects | 0 |  |
| Taxonomies | 2 | category, tag |
| Tags | 46 | blog 4, cta 1, doc 9, event 4, gallery 5, larawidget 1, location 1, page 1, portfolio 3, setting 1, slider 10, team 3, video 3 |
| Taggables | 166 |  |
| SEO rows | 19 |  |
| Opengraph rows | 17 |  |
| Layout rows | 18 |  |
| Related rows | 105 |  |
| Pageables | 3 |  |
| Sync rows | 0 |  |
| Settings | 39 | company 21, general 2, opengraph 5, system 11 |
| Translations | 1643 | lara-admin 1243, lara-common 19, lara-eve 272, lara-front 109 |
| Header tags | 37 |  |
| Blacklist | 1 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | Content type 'portfolio' is skipped: 2 record(s), 0 media row(s) and 0 menu item(s) are not imported. |
| 2 | Content type 'faq' is skipped: 3 record(s), 0 media row(s) and 1 menu item(s) are not imported. |
| 3 | larawidget.hook: 'sidebar_right' is used by 2 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 4 | 5 media row(s) of 'doc' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/opoame8246/.lara/production_switch/media/doc. |
| 5 | 3 media row(s) of 'page' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/opoame8246/.lara/production_switch/media/page. |
| 6 | Core content type field larawidget.customtags (string) is the site's own and v10 lacks it; no live record uses it, so it is not added and its values are not imported. |
| 7 | lara_content_pages.body: v8 column shortcodes ([kolom_XvanN]) in 2 row(s) (ids 6, 1059); import-content turns them into rich editor grids (the client theme needs the .grid-layout CSS). |

7 finding(s): see the last section.


### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 237 | en 2, nl 235 | 46 | 3 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 444 | nl 444 | 13 | 4 | 0 |
| team | Team | entity | Eve\Models\Team | lara_content_teams | 14 | nl 14 | 0 | 7 | 1 |
| event | Events | entity | Eve\Models\Event | lara_content_events | 155 | nl 155 | 20 | 4 | 1 |
| location | Locations | entity | Eve\Models\Location | lara_content_locations | 99 | nl 99 | 0 | 9 | 2 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 25 | nl 25 | 4 | 12 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 12 | nl 12 | 0 | 15 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 5 | nl 5 | 0 | 6 | 0 |
| contactform | Contactform | form | Eve\Models\Contactform | lara_form_contactforms | 308 | — | 0 | 4 | 0 |
| gallery | Galleries | entity | Eve\Models\Gallery | lara_content_galleries | 3 | nl 3 | 0 | 0 | 0 |
| video | Videos | entity | Eve\Models\Video | lara_content_videos | 4 | nl 4 | 1 | 0 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 111 | nl 111 | 11 | 0 | 0 |
| sponsor | Sponsors | entity | Eve\Models\Sponsor | lara_content_sponsors | 19 | nl 19 | 7 | 1 | 0 |
| map | Maps | entity | Eve\Models\Map | lara_content_maps | 0 | 0 | 0 | 0 | 0 |
| friendform | Friendforms | form | Eve\Models\Friendform | lara_form_friendforms | 2 | — | 0 | 7 | 0 |
| joinform | Joinforms | form | Eve\Models\Joinform | lara_form_joinforms | 58 | — | 0 | 7 | 0 |
| subscribeform | Subscribeforms | form | Eve\Models\Subscribeform | lara_form_subscribeforms | 18 | — | 0 | 8 | 0 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| product | Products | 0 | 0 | 7 | 3 | 0 | 0 | 0 |
| classicform | Classicforms | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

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
| string | 43 | string | blog, contactform, cta, friendform, joinform, larawidget, location, page, slider, sponsor, subscribeform, team |
| selectone | 13 | core only | cta, larawidget, page, slider |
| boolean | 6 | toggle | blog, larawidget, page |
| text | 5 | textarea | contactform, friendform, joinform, slider, subscribeform |
| email | 4 | email | contactform, friendform, joinform, subscribeform |
| custom | 3 | core only | larawidget |
| date | 2 | date | event |
| time | 2 | time | event |
| intunsigned | 2 | core only | larawidget |
| decimal108 | 2 | latitude_10_8 | location |
| decimal118 | 2 | longitude_11_8 | location |
| selectone2one | 1 | core only | cta |
| geolocation | 1 | geolocation | location |
| mcemin | 1 | core only | slider |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | default | 26 | default |
| hook | after | 16 | after-last |
| hook | between | 6 | after-slug |
| hook | before | 3 | before-title |
| state | enabled | 46 | enabled |
| state | enabledif | 4 | enabledif |
| state | hidden | 1 | hidden |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |
| event | belongsTo | location | location_id | yes | yes |
| location | hasMany | event | location_id | no | yes |
| location | hasMany | team | location_id | no | yes |
| team | belongsTo | location | location_id | no | yes |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 24, videos 1, videofiles 1, files 24 | localdisk |
| blog | seo opengraph | related relatable | yes | images 24, videos 1, videofiles 1, files 24 | localdisk |
| team | seo opengraph | related relatable | yes | images 1, videos 1, files 1 | localdisk |
| event | seo |  | yes | images 24 | localdisk |
| location |  |  |  |  | localdisk |
| slider |  |  | yes (default: home) | images 1 | localdisk |
| larawidget |  |  |  | images 1 | localdisk |
| cta |  |  |  | images 1 | localdisk |
| contactform |  |  |  |  | localdisk |
| gallery | seo |  | yes | images 24 | localdisk |
| video | seo |  | yes | videos 1 | localdisk |
| doc | seo | relatable | yes | files 1 | localdisk |
| sponsor | seo |  | yes | images 1 | localdisk |
| map |  |  |  |  | localdisk |
| friendform |  |  |  |  | localdisk |
| joinform |  |  |  |  | localdisk |
| subscribeform |  |  |  |  | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | footer1 (1), footer2 (1), home1 (1), home2 (1), home3 (1), home4 (1), home5 (1), home6 (1), home7 (1), provei2024 (1), provei2025 (1), provei2026 (1) | — | provei2024, provei2025, provei2026 |
| larawidget | iconalign | iconalign | left (2) | — | — |
| larawidget | resource_slug | relentkey | — | — | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | — | — | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | footer (2), home1 (1), home2 (1), home3 (1), home4 (1), home5 (1), home6 (1), home7 (1), provei2024 (1), provei2025 (1), provei2026 (1) | — | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | text (12) | — | — |
| cta | hook | hook | contact (1), friend (1), join (1), subscribe (1), support (1) | — | friend, join, subscribe, support |
| cta | overlaycolor | overlaycolor | brand (5) | — | — |
| cta | overlaytransp | overlaytransp | — | — | — |
| cta | type | type | solid (5) | — | — |
| slider | captiontype | captiontype | — | block (2), fade (2) | — |
| slider | overlaycolor | overlaycolor | black (5) | brand1 (4) | — |
| slider | overlaysize | overlaysize | full (5) | full (4) | — |
| slider | overlaytransp | overlaytransp | 20 (1) | 30 (4) | — |
| slider | textposition | textposition | center (4), right (1) | center (4) | — |
| slider | type | type | image (12), payoff (5) | caption (2), image (2), payoff (4) | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | grid3 | none | 9 | yes |
| blog | show | show | _single | none | 0 | yes |
| team | index | index | grid3 | none | 0 | yes |
| team | show | show | _single | none | 0 | yes |
| event | index | index | list | none | 0 | yes |
| event | show | show | _single | none | 0 | yes |
| location | index | index | list | none | 0 | yes |
| location | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| video | index | index | list | none | 12 | yes |
| video | show | show | _single | none | 0 | yes |
| doc | index | index | list | _sortbytaxonomy | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| sponsor | index | index | grid3 | _sortbytaxonomy | 0 | yes |
| sponsor | show | show | _single | none | 0 | yes |
| ? | form | form | _form | none | 0 | yes |
| map | index | index | list | none | 0 | yes |
| map | show | show | _single | none | 0 | yes |
| friendform | form | form | _form | none | 0 | yes |
| joinform | form | form | _form | none | 0 | yes |
| subscribeform | form | form | _form | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Blog | blog | 892 | 4 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 99 | 0 | 0 |
| Eve\Models\Event | event | 26 | 0 | 0 | 0 |
| Eve\Models\Gallery | gallery | 185 | 0 | 0 | 0 |
| Eve\Models\Portfolio | ? | 9 | 0 | 0 | 0 |
| Eve\Models\Sponsor | sponsor | 12 | 0 | 0 | 0 |
| Eve\Models\Team | team | 14 | 0 | 0 | 0 |
| Eve\Models\Video | video | 1 | 0 | 3 | 0 |
| Lara\Common\Models\Larawidget | larawidget | 7 | 0 | 0 | 0 |
| Lara\Common\Models\Page | page | 313 | 2 | 2 | 2 |
| Lara\Common\Models\Slider | slider | 20 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/bfvw8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _temp | — | 0 | 0 | 0 | 60 | 60 |  |
| blog | yes | 896 | 0 | 0 | 896 | 0 |  |
| city | — | 0 | 0 | 0 | 0 | 0 |  |
| contactform | yes | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 0 | 0 | 0 | 3 | 3 |  |
| default | — | 0 | 0 | 0 | 1 | 1 |  |
| doc | yes | 99 | 5 | 0 | 94 | 0 |  |
| event | yes | 26 | 0 | 0 | 45 | 19 |  |
| files | — | 0 | 0 | 0 | 0 | 0 | shares |
| friendform | yes | 0 | 0 | 0 | 0 | 0 |  |
| gallery | yes | 185 | 0 | 0 | 291 | 106 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | shares |
| join | — | 0 | 0 | 0 | 0 | 0 |  |
| joinform | yes | 0 | 0 | 0 | 0 | 0 |  |
| larawidget | yes | 7 | 0 | 0 | 41 | 34 |  |
| location | yes | 0 | 0 | 0 | 0 | 0 |  |
| map | yes | 0 | 0 | 0 | 0 | 0 |  |
| page | yes | 317 | 0 | 1 | 316 | 0 |  |
| portfolio | — | 0 | 0 | 0 | 15 | 15 |  |
| product | — | 0 | 0 | 0 | 0 | 0 |  |
| service | — | 0 | 0 | 0 | 3 | 3 |  |
| slider | yes | 20 | 0 | 0 | 117 | 97 |  |
| sponsor | yes | 12 | 0 | 0 | 52 | 40 |  |
| story | — | 0 | 0 | 0 | 0 | 0 |  |
| subscribeform | yes | 0 | 0 | 0 | 0 | 0 |  |
| tag | — | 0 | 0 | 0 | 0 | 0 |  |
| team | yes | 14 | 0 | 0 | 15 | 1 |  |
| testimonial | — | 0 | 0 | 0 | 6 | 6 |  |
| video | yes | 1 | 0 | 0 | 1 | 0 |  |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 9 |  |
| Roles | 4 | member, editor, webmaster, administrator |
| Abilities | 116 |  |
| Languages | 2 | nl, en |
| Menus | 3 |  |
| Menu items | 176 |  1, entity 9, form 4, page 145, parent 15, root 1, url 1 |
| Redirects | 0 |  |
| Taxonomies | 2 | category, tag |
| Tags | 63 | blog 10, contactform 1, cta 1, doc 4, event 3, gallery 4, joinform 1, location 1, map 1, page 1, portfolio 6, product 7, slider 5, sponsor 7, subscribeform 1, team 5, testform 1, textwidget 1, video 2, widget 1 |
| Taggables | 123 |  |
| SEO rows | 895 |  |
| Opengraph rows | 227 |  |
| Layout rows | 24 |  |
| Related rows | 84 |  |
| Pageables | 12 |  |
| Sync rows | 0 |  |
| Settings | 42 | company 21, general 2, opengraph 5, system 14 |
| Translations | 1713 | eve 2, lara-admin 1247, lara-common 19, lara-eve 336, lara-front 109 |
| Header tags | 52 |  |
| Blacklist | 33 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | larawidget.hook: 'provei2024' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 2 | larawidget.hook: 'provei2025' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 3 | larawidget.hook: 'provei2026' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 4 | cta.hook: 'friend' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 5 | cta.hook: 'join' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 6 | cta.hook: 'subscribe' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 7 | cta.hook: 'support' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 8 | Media rows of 'Eve\Models\Portfolio', which is not the model of any v8 entity. |
| 9 | 5 media row(s) of 'doc' point to a file that is only in doc/_archive (the import takes it from there). |
| 10 | 1 media row(s) of 'page' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/bfvw8246/.lara/production_switch/media/page. |
| 11 | Custom field location.latitude is defined 2 times. |
| 12 | Custom field location.longitude is defined 2 times. |
| 13 | Core content type field larawidget.customtags (string) is the site's own and v10 lacks it; no live record uses it, so it is not added and its values are not imported. |

13 finding(s): see the last section.

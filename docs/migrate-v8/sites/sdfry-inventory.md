
### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 56 | en 1, nl 55 | 14 | 3 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 4 | nl 4 | 0 | 4 | 0 |
| event | Events | entity | Eve\Models\Event | lara_content_events | 74 | nl 74 | 8 | 6 | 0 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 4 | nl 4 | 0 | 11 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 0 | 0 | 0 | 15 | 0 |
| story | Stories | entity | Eve\Models\Story | lara_content_stories | 3 | nl 3 | 0 | 2 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 39 | nl 39 | 9 | 0 | 0 |
| gallery | Gallery | entity | Eve\Models\Gallery | lara_content_galleries | 6 | nl 6 | 0 | 0 | 0 |
| video | Videos | entity | Eve\Models\Video | lara_content_videos | 1 | nl 1 | 0 | 1 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 2 | nl 2 | 1 | 6 | 0 |
| contactform | Contactforms | form | Eve\Models\Contactform | lara_form_contactforms | 641 | — | 0 | 3 | 0 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| team | Team | 31 | 0 | 0 | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| sponsor | Sponsors | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| product | Products | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| inviteform | Inviteforms | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

### System screens (not entities in v10; their data is imported by the data commands)

| Key | Title | Group | v8 model |
| --- | --- | --- | --- |
| translation | Translations | tools | Lara\Common\Models\Translation |
| ability | Abilities | auth | Lara\Common\Models\Userability |
| role | Roles | auth | Lara\Common\Models\Userrole |
| user | Users | auth | Lara\Common\Models\User |
| tag | Tags | tag | Lara\Common\Models\Tag |
| menuitem | Menu | menu | Lara\Common\Models\Menuitem |
| dashboard | Dashboard | tools | Lara\Common\Models\Dashboard |
| setting | Settings | tools | Lara\Common\Models\Setting |
| menu | Menus | menu | Lara\Common\Models\Menu |
| entitygroup | EntityGroups | builder | Lara\Common\Models\EntityGroup |
| seo | Seo | seo | Lara\Common\Models\Seo |
| redirect | Redirects | seo | Lara\Common\Models\Redirect |
| headertag | Headertags | seo | Lara\Common\Models\Headertag |

### Custom field types (core content types keep their v10 fields)

| v8 type | Fields | v10 type | Used by |
| --- | --- | --- | --- |
| string | 16 | string | blog, contactform, cta, event, larawidget, page, slider, story |
| selectone | 13 | core only | cta, larawidget, page, slider |
| boolean | 5 | toggle | blog, larawidget, page |
| intunsigned | 3 | number | blog, larawidget |
| custom | 3 | core only | larawidget |
| text | 2 | textarea | contactform, slider |
| date | 2 | date | event |
| time | 2 | time | event |
| video | 2 | string | story, video |
| email | 1 | email | contactform |
| selectone2one | 1 | core only | cta |
| mcemin | 1 | core only | slider |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | after | 7 | after-last |
| hook | between | 6 | after-slug |
| hook | default | 3 | default |
| state | enabled | 14 | enabled |
| state | hidden | 2 | hidden |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 24, videos 1, videofiles 1, files 24 | localdisk |
| blog | seo opengraph sync | related relatable | yes | images 24, videos 1, files 24 | localdisk |
| event | seo sync | related relatable |  | images 24 | localdisk |
| slider | sync |  | yes (default: home) | images 1 | localdisk |
| larawidget | sync |  |  | images 1 | localdisk |
| story | seo sync | related relatable | yes | images 24 | localdisk |
| doc | seo sync | related relatable | yes | files 1 | localdisk |
| gallery | seo sync | related relatable | yes | images 100 | localdisk |
| video | seo sync | related relatable | yes | images 1, videos 1 | localdisk |
| cta | sync |  |  | images 8 | localdisk |
| contactform |  |  |  |  | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | — | — | — |
| larawidget | iconalign | iconalign | — | — | — |
| larawidget | resource_slug | relentkey | — | — | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | — | — | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | — | — | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | — | — | — |
| cta | hook | hook | homeparallax1 (1) | contact (1) | homeparallax1 |
| cta | overlaycolor | overlaycolor | black (1) | brand1 (1) | — |
| cta | overlaytransp | overlaytransp | 30 (1) | — | — |
| cta | type | type | image (1) | solid (1) | — |
| slider | captiontype | captiontype | fade (3) | — | — |
| slider | overlaycolor | overlaycolor | — | — | — |
| slider | overlaysize | overlaysize | — | — | — |
| slider | overlaytransp | overlaytransp | — | — | — |
| slider | textposition | textposition | — | — | — |
| slider | type | type | caption (3), image (1) | — | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | list | none | 5 | yes |
| blog | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| event | index | index | list | none | 0 | yes |
| event | show | show | _single | none | 0 | yes |
| story | index | index | list | none | 10 | yes |
| story | show | show | _single | none | 0 | yes |
| doc | index | index | list | none | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| video | index | index | grid3 | none | 12 | yes |
| video | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| ? | index | index | list | none | 0 | no |
| ? | show | show | _single | none | 0 | no |
| ? | form | form | _form | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Blog | blog | 3 | 0 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 34 | 0 | 0 |
| Eve\Models\Gallery | gallery | 67 | 0 | 0 | 0 |
| Eve\Models\Story | story | 3 | 0 | 0 | 0 |
| Eve\Models\Video | video | 0 | 0 | 1 | 0 |
| Lara\Common\Models\Cta | cta | 2 | 0 | 0 | 0 |
| Lara\Common\Models\Slider | slider | 4 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/sdfry8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _temp | — | 0 | 0 | 0 | 0 | 0 |  |
| blog | yes | 3 | 0 | 0 | 3 | 0 |  |
| contactform | yes | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 2 | 0 | 0 | 11 | 9 |  |
| doc | yes | 34 | 0 | 5 | 29 | 0 |  |
| event | yes | 0 | 0 | 0 | 0 | 0 |  |
| files | — | 0 | 0 | 0 | 0 | 0 | shares |
| gallery | yes | 67 | 0 | 0 | 67 | 0 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | shares |
| larawidget | yes | 0 | 0 | 0 | 6 | 6 |  |
| location | — | 0 | 0 | 0 | 0 | 0 |  |
| page | yes | 0 | 0 | 0 | 0 | 0 |  |
| portfolio | — | 0 | 0 | 0 | 8 | 8 |  |
| product | — | 0 | 0 | 0 | 0 | 0 |  |
| report | — | 0 | 0 | 0 | 2 | 2 |  |
| slider | yes | 4 | 0 | 0 | 23 | 19 |  |
| sponsor | — | 0 | 0 | 0 | 8 | 8 |  |
| story | yes | 3 | 0 | 0 | 17 | 14 |  |
| team | — | 0 | 0 | 0 | 46 | 46 |  |
| testimonial | — | 0 | 0 | 0 | 0 | 0 |  |
| tezt | — | 0 | 0 | 0 | 0 | 0 |  |
| video | yes | 0 | 0 | 0 | 0 | 0 |  |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 4 |  |
| Roles | 5 | frontend, editor, webmaster, superwebmaster, administrator |
| Abilities | 116 |  |
| Languages | 2 | nl, en |
| Menus | 2 |  |
| Menu items | 11 | entity 5, form 1, page 2, parent 2, root 1 |
| Redirects | 0 |  |
| Taxonomies | 2 | category, tag |
| Tags | 32 | blog 2, doc 9, event 1, gallery 10, page 1, slider 4, story 3, video 2 |
| Taggables | 14 |  |
| SEO rows | 26 |  |
| Opengraph rows | 6 |  |
| Layout rows | 2 |  |
| Related rows | 0 |  |
| Pageables | 0 |  |
| Sync rows | 0 |  |
| Settings | 44 | company 24, general 1, opengraph 5, system 14 |
| Translations | 1855 | admin 4, lara-admin 1260, lara-builder 200, lara-common 19, lara-eve 217, lara-front 155 |
| Header tags | 34 |  |
| Blacklist | 0 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | Content type 'team' is skipped: 31 record(s), 0 media row(s) and 0 menu item(s) are not imported. |
| 2 | Field type 'intunsigned': the column becomes a signed integer (blog.ambion_id). |
| 3 | Field type 'video': the video field becomes a plain text field (the stored value is kept) (story.youtubecode, video.youtubecode). |
| 4 | cta.hook: 'homeparallax1' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 5 | cta.overlaycolor: 'brand1' is only used by unpublished or trashed records (1x); not added as an option, the value is imported unchanged. |
| 6 | 5 media row(s) of 'doc' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/sdfry8246/.lara/production_switch/media/doc. |
| 7 | Core content type field larawidget.customtags (string) is the site's own and v10 lacks it; no live record uses it, so it is not added and its values are not imported. |

7 finding(s): see the last section.

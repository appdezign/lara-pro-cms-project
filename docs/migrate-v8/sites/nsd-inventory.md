
### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 103 | cs 3, de 3, en 53, fr 3, nl 41 | 13 | 8 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 26 | en 23, nl 3 | 2 | 7 | 0 |
| location | Locations | entity | Eve\Models\Location | lara_content_locations | 9 | en 9 | 3 | 4 | 0 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 11 | en 8, nl 3 | 3 | 12 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 21 | en 16, nl 5 | 0 | 15 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 2 | en 1, nl 1 | 0 | 6 | 0 |
| contactform | Contactform | form | Eve\Models\Contactform | lara_form_contactforms | 149 | — | 1 | 4 | 0 |
| product | Products | entity | Eve\Models\Product | lara_content_products | 21 | en 11, nl 10 | 11 | 2 | 1 |
| gallery | Galleries | entity | Eve\Models\Gallery | lara_content_galleries | 0 | 0 | 0 | 0 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 17 | en 15, nl 2 | 0 | 0 | 0 |
| downloadform | Downloadforms | form | Eve\Models\Downloadform | lara_form_downloadforms | 157 | — | 0 | 3 | 0 |
| productgroup | Productgroups | entity | Eve\Models\Productgroup | lara_content_productgroups | 36 | en 27, nl 9 | 12 | 5 | 2 |
| maingroup | Maingroups | entity | Eve\Models\Maingroup | lara_content_maingroups | 18 | en 11, nl 7 | 4 | 1 | 1 |
| solution | Solutions | entity | Eve\Models\Solution | lara_content_solutions | 7 | en 7 | 1 | 3 | 1 |
| solutionproduct | Solutionproducts | entity | Eve\Models\Solutionproduct | lara_content_solutionproducts | 19 | en 19 | 0 | 2 | 1 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| team | Team | 0 | 0 | 12 | 0 | 0 | 0 | 0 |
| event | Events | 0 | 0 | 6 | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | 0 | 0 | 12 | 0 | 0 | 0 | 0 |
| video | Videos | 0 | 0 | 2 | 0 | 0 | 0 | 0 |
| sponsor | Sponsors | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| classicform | Classicforms | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| story | Stories | 0 | 0 | 4 | 0 | 0 | 0 | 0 |
| testimonial | Testimonials | 0 | 0 | 6 | 0 | 0 | 0 | 0 |
| city | Cities | 0 | 0 | 10 | 0 | 0 | 0 | 0 |
| service | Services | 0 | 0 | 8 | 0 | 0 | 0 | 0 |
| technology | Technologies | 0 | 0 | 2 | 0 | 0 | 0 | 0 |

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
| string | 28 | string | blog, contactform, cta, downloadform, larawidget, location, maingroup, page, product, productgroup, slider, solution, solutionproduct |
| selectone | 13 | core only | cta, larawidget, page, slider |
| boolean | 12 | toggle | blog, larawidget, page, product, productgroup, solutionproduct |
| custom | 7 | textarea | blog, larawidget, productgroup, solution |
| mcefull | 3 | richeditor | blog, page |
| email | 3 | email | contactform, downloadform, location |
| text | 2 | textarea | contactform, slider |
| intunsigned | 2 | core only | larawidget |
| selectone2one | 1 | core only | cta |
| mcemin | 1 | core only | slider |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | after | 16 | after-last |
| hook | between | 7 | after-slug |
| hook | default | 7 | default |
| hook | before | 1 | before-title |
| state | enabled | 29 | enabled |
| state | enabledif | 1 | enabledif |
| state | hidden | 1 | hidden |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |
| productgroup | hasMany | product | productgroup_id | no | yes |
| product | belongsTo | productgroup | productgroup_id | yes | yes |
| maingroup | hasMany | productgroup | maingroup_id | no | yes |
| productgroup | belongsTo | maingroup | maingroup_id | yes | yes |
| solution | hasMany | solutionproduct | solution_id | no | yes |
| solutionproduct | belongsTo | solution | solution_id | yes | yes |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 24, videos 1, videofiles 1, files 24 | localdisk |
| blog | seo opengraph | related relatable | yes | images 24, videos 1, videofiles 1, files 24 | localdisk |
| location |  |  |  | images 1 | localdisk |
| slider |  |  | yes (default: home) | images 1 | localdisk |
| larawidget |  |  |  | images 2 | localdisk |
| cta |  |  |  | images 1 | localdisk |
| contactform |  |  |  |  | localdisk |
| product | seo | related relatable |  | images 8 | localdisk |
| gallery |  |  | yes | images 24 | localdisk |
| doc |  | relatable | yes | images 1, files 1 | localdisk |
| downloadform |  |  |  |  | localdisk |
| productgroup | seo | related relatable | yes | images 8 | localdisk |
| maingroup | seo | related relatable | yes | images 8 | localdisk |
| solution | seo | related relatable | yes | images 8, files 4 | localdisk |
| solutionproduct | seo | related relatable |  | images 8, files 8 | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | content_between (1), content_bottom (2), footer1 (2), footer2 (2), footer3 (1), footer4 (1), home1 (2), home2 (2), home3 (2), payoff1 (1), payoff2 (1), payofflabellord1 (1), payofflabellord2 (1), productgrid (2) | — | — |
| larawidget | iconalign | iconalign | top (2) | — | — |
| larawidget | resource_slug | relentkey | productgroups (1), solutions (1) | — | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | blog-products-nsd-en (1), blog-solutions-labellord-en (1), none (1) | — | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | default (3), footer (4), footer_cert (1), footer_nsd (1), labellord (1), nsd (1), payoff (4), usp (6) | — | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | icon (2), module (2), text (17) | — | — |
| cta | hook | hook | contact (2) | — | — |
| cta | overlaycolor | overlaycolor | black (2) | — | — |
| cta | overlaytransp | overlaytransp | — | — | — |
| cta | type | type | solid (2) | — | — |
| slider | captiontype | captiontype | block (3) | — | — |
| slider | overlaycolor | overlaycolor | black (2) | — | — |
| slider | overlaysize | overlaysize | full (2) | — | — |
| slider | overlaytransp | overlaytransp | 40 (2) | — | — |
| slider | textposition | textposition | center (2) | — | — |
| slider | type | type | image (8) | image (3) | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | grid2 | none | 6 | yes |
| blog | show | show | _single | none | 0 | yes |
| ? | index | index | grid4 | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| location | index | index | list | none | 0 | yes |
| location | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| product | index | index | list | _sortbytaxonomy | 0 | yes |
| product | show | show | _single | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 12 | yes |
| ? | show | show | _single | none | 0 | yes |
| doc | index | index | list | _sortbytaxonomy | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| ? | form | form | _form | none | 0 | yes |
| ? | index | index | list | none | 10 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | grid3 | none | 6 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | filterbytaxonomy | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | _sortbytaxonomy | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| downloadform | form | form | _form | none | 0 | yes |
| productgroup | index | index | grid2 | none | 0 | yes |
| productgroup | show | show | _single | none | 0 | yes |
| maingroup | index | index | list | none | 0 | yes |
| maingroup | show | show | _single | none | 0 | yes |
| solution | index | index | grid3 | none | 6 | yes |
| solution | show | show | _single | none | 0 | yes |
| solutionproduct | index | index | list | none | 6 | yes |
| solutionproduct | show | show | _single | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Blog | blog | 24 | 0 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 17 | 0 | 0 |
| Eve\Models\Location | location | 6 | 0 | 0 | 0 |
| Eve\Models\Maingroup | maingroup | 21 | 0 | 0 | 0 |
| Eve\Models\Product | product | 13 | 0 | 0 | 0 |
| Eve\Models\Productgroup | productgroup | 39 | 0 | 0 | 0 |
| Eve\Models\Solution | solution | 6 | 0 | 0 | 0 |
| Eve\Models\Solutionproduct | solutionproduct | 93 | 19 | 0 | 0 |
| Lara\Common\Models\Larawidget | larawidget | 6 | 0 | 0 | 0 |
| Lara\Common\Models\Page | page | 16 | 0 | 0 | 0 |
| Lara\Common\Models\Slider | slider | 8 | 0 | 0 | 0 |
| Lara\Common\Models\Tag | tag | 3 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/nsd8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _export | — | 0 | 0 | 0 | 12 | 12 |  |
| _temp | — | 0 | 0 | 0 | 5 | 5 |  |
| blog | yes | 24 | 0 | 0 | 24 | 0 |  |
| city | — | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 0 | 0 | 0 | 0 | 0 |  |
| default | — | 0 | 0 | 0 | 1 | 1 |  |
| doc | yes | 17 | 3 | 0 | 14 | 0 |  |
| downloadform | yes | 0 | 0 | 0 | 0 | 0 |  |
| event | — | 0 | 0 | 0 | 0 | 0 |  |
| files | — | 0 | 0 | 0 | 0 | 0 | shares |
| gallery | yes | 0 | 0 | 0 | 0 | 0 |  |
| headertag | — | 0 | 0 | 0 | 0 | 0 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | shares |
| larawidget | yes | 6 | 0 | 2 | 27 | 23 |  |
| location | yes | 6 | 0 | 0 | 10 | 4 |  |
| maingroup | yes | 21 | 0 | 0 | 34 | 13 |  |
| page | yes | 16 | 0 | 4 | 12 | 0 |  |
| portfolio | — | 0 | 0 | 0 | 0 | 0 |  |
| product | yes | 13 | 0 | 0 | 40 | 27 |  |
| productgroup | yes | 39 | 0 | 0 | 178 | 139 |  |
| service | — | 0 | 0 | 0 | 0 | 0 |  |
| slider | yes | 8 | 0 | 0 | 21 | 13 |  |
| solution | yes | 6 | 0 | 0 | 6 | 0 |  |
| solutionproduct | yes | 112 | 0 | 0 | 112 | 0 |  |
| sponsor | — | 0 | 0 | 0 | 0 | 0 |  |
| story | — | 0 | 0 | 0 | 0 | 0 |  |
| tag | — | 3 | 0 | 0 | 14 | 11 |  |
| team | — | 0 | 0 | 0 | 0 | 0 |  |
| technology | — | 0 | 0 | 0 | 0 | 0 |  |
| testimonial | — | 0 | 0 | 0 | 0 | 0 |  |
| video | — | 0 | 0 | 0 | 0 | 0 | custom |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 9 |  |
| Roles | 4 | member, editor, webmaster, administrator |
| Abilities | 144 |  |
| Languages | 5 | en, nl, de, fr, cs |
| Menus | 3 |  |
| Menu items | 60 | entity 10, form 7, page 28, parent 2, root 13 |
| Redirects | 2 |  |
| Taxonomies | 2 | category, tag |
| Tags | 118 | blog 5, city 10, doc 12, event 6, gallery 10, maingroup 8, portfolio 12, productgroup 6, service 8, slider 10, solution 5, story 4, team 12, technology 2, testimonial 6, video 2 |
| Taggables | 50 |  |
| SEO rows | 103 |  |
| Opengraph rows | 49 |  |
| Layout rows | 46 |  |
| Related rows | 80 |  |
| Pageables | 8 |  |
| Sync rows | 0 |  |
| Settings | 43 | company 21, general 2, opengraph 5, system 15 |
| Translations | 2158 | eve 10, lara-admin 1322, lara-common 23, lara-eve 652, lara-front 151 |
| Header tags | 60 |  |
| Blacklist | 136 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | Site field settings (v8-fields.php): blog.productwidget select, blog.bgcolor colorswatches, productgroup.bgcolor colorswatches, solution.bgcolor colorswatches. |
| 2 | Site field settings (v8-fields.php): v8 column page.lead becomes the custom field 'intro' (richeditor). |
| 3 | 3 media row(s) of 'doc' point to a file that is only in doc/_archive (the import takes it from there). |
| 4 | 2 media row(s) of 'larawidget' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/nsd8246/.lara/production_switch/media/larawidget. |
| 5 | 4 media row(s) of 'page' point to a file that is missing (also not in _archive): /Users/hoeksms/Code/__cloudways/__migrate/nsd8246/.lara/production_switch/media/page. |
| 6 | Core content type field larawidget.customtags (string) is the site's own and v10 lacks it; no live record uses it, so it is not added and its values are not imported. |
| 7 | lara_content_pages.body3: v8 column shortcodes ([kolom_XvanN]) in 1 row(s) (ids 1528); import-content turns them into rich editor grids (the client theme needs the .grid-layout CSS). |
| 8 | lara_content_pages.lead: v8 column shortcodes ([kolom_XvanN]) in 4 row(s) (ids 1591, 1592, 1594, 1609); import-content turns them into rich editor grids (the client theme needs the .grid-layout CSS). |
| 9 | lara_content_pages.body: v8 column shortcodes ([kolom_XvanN]) in 4 row(s) (ids 1548, 1579, 1593, 1604); import-content turns them into rich editor grids (the client theme needs the .grid-layout CSS). |
| 10 | lara_content_blogs.body: v8 column shortcodes ([kolom_XvanN]) in 18 row(s) (ids 337, 343, 345, 346, 348, 349, 351, 353, 354, 355, 356, 357, 358, 359, 360, 361, 362, 363); import-content turns them into rich editor grids (the client theme needs the .grid-layout CSS). |

10 finding(s): see the last section.

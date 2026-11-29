
### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 56 | en 3, nl 53 | 15 | 3 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 376 | nl 376 | 27 | 4 | 1 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 25 | nl 25 | 4 | 12 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 30 | nl 30 | 5 | 16 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 2 | nl 2 | 0 | 6 | 0 |
| contactform | Contactform | form | Eve\Models\Contactform | lara_form_contactforms | 0 | — | 0 | 4 | 0 |
| gallery | Galleries | entity | Eve\Models\Gallery | lara_content_galleries | 0 | 0 | 0 | 0 | 0 |
| video | Videos | entity | Eve\Models\Video | lara_content_videos | 2 | nl 2 | 0 | 0 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 141 | nl 141 | 81 | 0 | 0 |
| service | Services | entity | Eve\Models\Service | lara_content_services | 30 | nl 30 | 7 | 15 | 1 |
| area | Areas | entity | Eve\Models\Area | lara_content_areas | 7 | nl 7 | 0 | 9 | 3 |
| project | Projects | entity | Eve\Models\Project | lara_content_projects | 72 | nl 72 | 27 | 6 | 2 |
| phase | Phases | entity | Eve\Models\Phase | lara_content_phases | 20 | nl 20 | 2 | 3 | 0 |
| agent | Agents | entity | Eve\Models\Agent | lara_content_agents | 2 | nl 2 | 0 | 1 | 1 |
| coordinate | Coordinates | entity | Eve\Models\Coordinate | lara_content_coordinates | 235 | nl 235 | 0 | 2 | 1 |
| callout | Callouts | entity | Eve\Models\Callout | lara_content_callouts | 1 | nl 1 | 0 | 1 | 0 |
| breaking | Breaking | entity | Eve\Models\Breaking | lara_content_breakings | 1 | nl 1 | 0 | 0 | 1 |
| areablog | Areablogs | entity | Eve\Models\Areablog | lara_content_areablogs | 7 | nl 7 | 0 | 0 | 0 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| team | Team | 0 | 0 | 1 | 0 | 0 | 0 | 0 |
| event | Events | 0 | 0 | 1 | 0 | 0 | 0 | 0 |
| location | Locations | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | 0 | 0 | 1 | 0 | 0 | 0 | 0 |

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
| string | 28 | string | agent, blog, callout, contactform, cta, larawidget, page, project, service, slider |
| selectone | 21 | select | area, blog, cta, larawidget, page, phase, project, service, slider |
| boolean | 6 | toggle | area, blog, larawidget, page |
| decimal108 | 5 | latitude_10_8 | area, coordinate, project, service |
| decimal118 | 5 | longitude_11_8 | area, coordinate, project, service |
| mcemin | 4 | richeditormin | area, slider |
| intunsigned | 4 | number | larawidget, phase |
| text | 3 | textarea | area, contactform, slider |
| custom | 3 | core only | larawidget |
| email | 1 | email | contactform |
| selectone2one | 1 | core only | cta |
| geolocation | 1 | geolocation | service |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | after | 31 | after-last |
| hook | between | 10 | after-slug |
| hook | default | 4 | default |
| state | enabled | 39 | enabled |
| state | enabledif | 4 | enabledif |
| state | hidden | 2 | hidden |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |
| ? | belongsTo | ? | location_id | yes | yes |
| ? | hasMany | ? | location_id | no | yes |
| ? | hasMany | ? | location_id | no | yes |
| ? | belongsTo | ? | location_id | no | yes |
| blog | hasOne | breaking | breaking_id | no | NO |
| breaking | belongsTo | blog | breaking_id | no | yes |
| area | hasMany | service | area_id | no | yes |
| service | belongsTo | area | area_id | no | yes |
| coordinate | belongsTo | area | area_id | no | yes |
| area | hasMany | coordinate | area_id | no | yes |
| area | hasMany | project | area_id | no | yes |
| project | belongsTo | area | area_id | yes | yes |
| project | belongsTo | agent | agent_id | no | yes |
| agent | hasMany | project | agent_id | no | yes |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 24, videos 1, videofiles 1, files 24 | localdisk |
| blog | seo opengraph | related relatable | yes | images 24 | localdisk |
| slider |  |  | yes (default: home) | images 1 | localdisk |
| larawidget |  |  |  | images 1 | localdisk |
| cta |  |  |  | images 1 | localdisk |
| contactform |  |  |  |  | localdisk |
| gallery |  |  | yes | images 24 | localdisk |
| video | seo |  | yes | videos 1 | localdisk |
| doc |  | relatable | yes | files 1 | localdisk |
| service |  |  | yes | images 1 | localdisk |
| area | seo | relatable | yes | images 24, videos 1 | localdisk |
| project | seo | relatable |  | images 24, videos 24 | localdisk |
| phase |  | relatable | yes | images 1 | localdisk |
| agent |  | relatable |  | images 1 | localdisk |
| coordinate |  |  |  |  | localdisk |
| callout |  |  |  | images 1 | localdisk |
| breaking |  |  |  |  | localdisk |
| areablog | seo |  | yes | images 2 | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | content_between (7), content_bottom (6), footer1 (1), home1 (1), home2 (1), home3 (1), home4 (1), home5 (1), home6 (1), home7 (1), home8 (1), home9 (1) | content_between (3), content_bottom (4) | content_between |
| larawidget | iconalign | iconalign | — | — | — |
| larawidget | resource_slug | relentkey | areas (1), blogs (4) | blogs (3), phases (1) | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | de-zuidlanden (1), gerealiseerde-projecten (1), none (1), toekomstige-ontwikkeling (1), unia (1) | de-klamp (1), phase-de-zuidlanden (1), projecten-in-aanbouw (1), voorzieningen (1) | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | default (11), footer (1), landing (2) | — | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | blockimage (7), feature (6), module (5), quote (1), text (2), video (2) | blockimage (2), module (4), text (1) | blockimage, quote, video |
| cta | hook | hook | — | newsletter1 (1), newsletter2 (1) | — |
| cta | overlaycolor | overlaycolor | — | brand (2) | — |
| cta | overlaytransp | overlaytransp | — | — | — |
| cta | type | type | — | blank (2) | — |
| slider | captiontype | captiontype | — | — | — |
| slider | overlaycolor | overlaycolor | black (5) | — | — |
| slider | overlaysize | overlaysize | full (5) | — | — |
| slider | overlaytransp | overlaytransp | — | — | — |
| slider | textposition | textposition | bottomcenter (5) | — | bottomcenter |
| slider | type | type | image (21) | image (4) | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | list | filterbytaxonomy | 20 | yes |
| blog | index2 | index2 | list | filterbytaxonomy | 10 | yes |
| blog | show | show | _single | none | 0 | yes |
| ? | index | index | grid4 | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 0 | yes |
| ? | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| video | index | index | list | none | 12 | yes |
| video | show | show | _single | none | 0 | yes |
| doc | index | index | list | _sortbytaxonomy | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| service | index | index | list | none | 0 | yes |
| service | show | show | _single | none | 0 | yes |
| area | index | index | list | none | 0 | yes |
| area | show | show | _single | none | 0 | yes |
| project | index | index | list | none | 0 | yes |
| project | map | map | list | none | 0 | yes |
| project | show | show | _single | none | 0 | yes |
| areablog | index | index | list | none | 0 | yes |
| areablog | show | show | _single | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Area | area | 36 | 0 | 0 | 0 |
| Eve\Models\Areablog | areablog | 12 | 0 | 0 | 0 |
| Eve\Models\Blog | blog | 372 | 0 | 0 | 0 |
| Eve\Models\Callout | callout | 1 | 0 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 56 | 0 | 0 |
| Eve\Models\Phase | phase | 14 | 0 | 0 | 0 |
| Eve\Models\Project | project | 89 | 0 | 0 | 0 |
| Eve\Models\Service | service | 16 | 0 | 0 | 0 |
| Eve\Models\Video | video | 0 | 0 | 2 | 0 |
| Lara\Common\Models\Larawidget | larawidget | 15 | 0 | 0 | 0 |
| Lara\Common\Models\Page | page | 56 | 11 | 0 | 0 |
| Lara\Common\Models\Slider | slider | 21 | 0 | 0 | 0 |
| Lara\Common\Models\Tag | tag | 1 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/zuidland8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _temp | — | 0 | 0 | 0 | 23 | 23 |  |
| agent | yes | 0 | 0 | 0 | 0 | 0 |  |
| area | yes | 36 | 0 | 0 | 143 | 107 |  |
| areablog | yes | 12 | 0 | 0 | 20 | 8 |  |
| blog | yes | 372 | 0 | 0 | 475 | 103 |  |
| breaking | yes | 0 | 0 | 0 | 0 | 0 |  |
| callout | yes | 1 | 0 | 0 | 2 | 1 |  |
| contactform | yes | 0 | 0 | 0 | 0 | 0 |  |
| coordinate | yes | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 0 | 0 | 0 | 5 | 5 |  |
| default | — | 0 | 0 | 0 | 1 | 1 |  |
| doc | yes | 56 | 0 | 0 | 56 | 0 |  |
| event | — | 0 | 0 | 0 | 0 | 0 |  |
| files | — | 0 | 0 | 0 | 0 | 0 | shares |
| gallery | yes | 0 | 0 | 0 | 0 | 0 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | shares |
| larawidget | yes | 15 | 0 | 0 | 65 | 50 |  |
| location | — | 0 | 0 | 0 | 0 | 0 |  |
| menuitem | — | 0 | 0 | 0 | 0 | 0 |  |
| page | yes | 67 | 8 | 0 | 59 | 0 |  |
| phase | yes | 14 | 0 | 0 | 28 | 14 |  |
| portfolio | — | 0 | 0 | 0 | 16 | 16 |  |
| product | — | 0 | 0 | 0 | 0 | 0 |  |
| project | yes | 89 | 0 | 0 | 169 | 80 |  |
| service | yes | 16 | 0 | 0 | 25 | 9 |  |
| slider | yes | 21 | 0 | 0 | 59 | 38 |  |
| sponsor | — | 0 | 0 | 0 | 13 | 13 |  |
| story | — | 0 | 0 | 0 | 0 | 0 |  |
| tag | — | 1 | 0 | 0 | 5 | 4 |  |
| team | — | 0 | 0 | 0 | 38 | 38 |  |
| test | — | 0 | 0 | 0 | 0 | 0 |  |
| tezt | — | 0 | 0 | 0 | 0 | 0 |  |
| tezzzt | — | 0 | 0 | 0 | 0 | 0 |  |
| video | yes | 0 | 0 | 0 | 0 | 0 |  |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 9 |  |
| Roles | 4 | member, editor, webmaster, administrator |
| Abilities | 128 |  |
| Languages | 2 | nl, en |
| Menus | 3 |  |
| Menu items | 49 | entity 18, page 24, parent 5, root 2 |
| Redirects | 0 |  |
| Taxonomies | 2 | category, tag |
| Tags | 95 | area 10, areablog 9, blog 24, doc 9, event 1, phase 9, portfolio 1, service 24, slider 4, team 1, video 3 |
| Taggables | 1241 |  |
| SEO rows | 471 |  |
| Opengraph rows | 108 |  |
| Layout rows | 5 |  |
| Related rows | 2 |  |
| Pageables | 23 |  |
| Sync rows | 0 |  |
| Settings | 44 | company 22, general 6, opengraph 5, system 11 |
| Translations | 1725 | lara-admin 1243, lara-common 19, lara-eve 352, lara-front 111 |
| Header tags | 49 |  |
| Blacklist | 0 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | Field type 'intunsigned': the column becomes a signed integer (phase.startyear, phase.endyear). |
| 2 | Relation type 'hasOne' (blog) has no v10 counterpart. |
| 3 | larawidget.hook: 'content_between' is used by 7 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 4 | larawidget.type: 'blockimage' is used by 7 live record(s) and is not a v10 option; import-entities adds it to widgets.type. |
| 5 | larawidget.type: 'quote' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.type. |
| 6 | larawidget.type: 'video' is used by 2 live record(s) and is not a v10 option; import-entities adds it to widgets.type. |
| 7 | cta.hook: 'newsletter1' is only used by unpublished or trashed records (1x); not added as an option, the value is imported unchanged. |
| 8 | cta.hook: 'newsletter2' is only used by unpublished or trashed records (1x); not added as an option, the value is imported unchanged. |
| 9 | cta.type: 'blank' is only used by unpublished or trashed records (2x); not added as an option, the value is imported unchanged. |
| 10 | slider.textposition: 'bottomcenter' is used by 5 live record(s) and is not a v10 option; import-entities adds it to sliders.textposition. |
| 11 | 8 media row(s) of 'page' point to a file that is only in page/_archive (the import takes it from there). |
| 12 | Custom field service.latitude is defined 2 times. |
| 13 | Custom field service.longitude is defined 2 times. |
| 14 | Custom field service.address is defined 2 times. |
| 15 | Custom field service.pcode is defined 2 times. |
| 16 | Custom field service.city is defined 2 times. |
| 17 | Custom field service.country is defined 2 times. |
| 18 | Core content type field larawidget.align (selectone) is the site's own and v10 lacks it; used by 9 live record(s), so import-entities adds it as a custom field. |

18 finding(s): see the last section.


### Content types

| Key | Title | Group | v8 model | Table | Rows | Per language | Trashed | Fields | Relations |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| page | Pages | page | Lara\Common\Models\Page | lara_content_pages | 1149 | en 1, nl 1148 | 2 | 3 | 0 |
| blog | News | entity | Eve\Models\Blog | lara_content_blogs | 416 | nl 416 | 70 | 7 | 0 |
| event | Events | entity | Eve\Models\Event | lara_content_events | 193 | nl 193 | 45 | 7 | 0 |
| slider | Sliders | block | Lara\Common\Models\Slider | lara_blocks_sliders | 579 | nl 579 | 1 | 12 | 0 |
| larawidget | Widgets | block | Lara\Common\Models\Larawidget | lara_blocks_larawidgets | 338 | nl 338 | 0 | 15 | 0 |
| cta | Call-to-action | block | Lara\Common\Models\Cta | lara_blocks_ctas | 2 | nl 2 | 0 | 6 | 0 |
| contactform | Contactform | form | Eve\Models\Contactform | lara_form_contactforms | 558 | — | 0 | 4 | 0 |
| gallery | Galleries | entity | Eve\Models\Gallery | lara_content_galleries | 192 | nl 192 | 4 | 0 | 0 |
| doc | Docs | entity | Eve\Models\Doc | lara_content_docs | 14 | nl 14 | 6 | 0 | 0 |
| subsite | Subsites | entity | Eve\Models\Subsite | lara_content_subsites | 110 | nl 110 | 0 | 18 | 0 |
| joinform | Joinforms | form | Eve\Models\Joinform | lara_form_joinforms | 202 | — | 0 | 7 | 0 |
| nazorgform | Nazorgforms | form | Eve\Models\Nazorgform | lara_form_nazorgforms | 2 | — | 0 | 2 | 0 |

### Skipped content types (v8-migration.skip_entities; not built, data not imported)

| Key | Title | Records | Media rows | Tags | Taggables | SEO rows | Related rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| video | Videos | 0 | 0 | 2 | 0 | 0 | 0 | 0 |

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
| string | 33 | string | blog, contactform, cta, event, joinform, larawidget, nazorgform, page, slider, subsite |
| selectone | 13 | core only | cta, larawidget, page, slider |
| boolean | 9 | toggle | blog, larawidget, page, subsite |
| text | 5 | textarea | contactform, joinform, slider, subsite |
| intunsigned | 4 | number | blog, larawidget, subsite |
| datetime | 4 | datetime | blog, event |
| email | 4 | email | contactform, joinform, nazorgform, subsite |
| custom | 3 | core only | larawidget |
| date | 2 | date | event |
| time | 2 | time | event |
| selectone2one | 1 | core only | cta |
| mcemin | 1 | core only | slider |

### Custom field hooks and states (site content types)

| Kind | v8 value | Fields | v10 value |
| --- | --- | --- | --- |
| hook | after | 25 | after-last |
| hook | default | 13 | default |
| hook | between | 5 | after-slug |
| hook | before | 2 | before-title |
| state | enabled | 26 | enabled |
| state | hidden | 11 | hidden |
| state | disabled | 8 | disabled |

### Relations

| Entity | Type | Related | Foreign key | Filter | Same type in v10 |
| --- | --- | --- | --- | --- | --- |

### Object relations and media settings

| Entity | Has | Related | Tags | Media (max) | Disks |
| --- | --- | --- | --- | --- | --- |
| page | seo opengraph layout sync | related relatable |  | images 6 | localdisk |
| blog | seo opengraph | related relatable | yes | images 10 | localdisk |
| event | seo |  | yes | images 24 | localdisk |
| slider |  |  | yes (default: home) | images 1 | localdisk |
| larawidget |  |  |  | images 1 | localdisk |
| cta |  |  |  | images 1 | localdisk |
| contactform |  |  |  |  | localdisk |
| gallery | seo |  | yes | images 24 | localdisk |
| doc |  | relatable |  | files 1 | localdisk |
| subsite |  |  |  |  | localdisk |
| joinform |  |  |  |  | localdisk |
| nazorgform |  |  |  |  | localdisk |

### Core field values (v8 data, translated, against the v10 options of the target site)

| Entity | v10 field | v8 column | Live records | Other records | Added to options by import-entities |
| --- | --- | --- | --- | --- | --- |
| larawidget | hook | hook | footer11 (1), footer12 (1), footer13 (110), home1 (110), home11 (1), home12 (1), home13 (1), home2 (1), home3 (1), logo (111) | — | footer11, footer12, footer13, home11, home12, home13, logo |
| larawidget | iconalign | iconalign | top (1) | — | — |
| larawidget | resource_slug | relentkey | — | — | dynamic (get_entity_resources): check the theme |
| larawidget | resource_term | term | — | — | dynamic (get_entity_terms): check the theme |
| larawidget | template | template | default (1), footer11 (1), footer12 (1), footer13 (110), home1 (110), home11 (1), home12 (1), home13 (1), home2 (1), home3 (1), logo (110) | — | dynamic (get_widget_templates): check the theme |
| larawidget | type | type | icon (1), text (337) | — | — |
| cta | hook | hook | join (1), nazorg (1) | — | join, nazorg |
| cta | overlaycolor | overlaycolor | black (2) | — | — |
| cta | overlaytransp | overlaytransp | — | — | — |
| cta | type | type | solid (2) | — | — |
| slider | captiontype | captiontype | fade (1) | — | — |
| slider | overlaycolor | overlaycolor | black (1) | — | — |
| slider | overlaysize | overlaysize | full (1) | — | — |
| slider | overlaytransp | overlaytransp | — | — | — |
| slider | textposition | textposition | center (1) | — | — |
| slider | type | type | caption (1), image (576) | image (2) | — |

### Front views

| Entity | Method | File | Type | Show tags | Paginate | Published |
| --- | --- | --- | --- | --- | --- | --- |
| page | show | show | _single | none | 0 | yes |
| blog | index | index | list | none | 5 | yes |
| blog | show | show | _single | none | 0 | yes |
| event | index | index | list | none | 0 | yes |
| event | show | show | _single | none | 0 | yes |
| contactform | form | form | _form | none | 0 | yes |
| gallery | index | index | grid3 | none | 12 | yes |
| gallery | show | show | _single | none | 0 | yes |
| ? | index | index | list | none | 12 | yes |
| ? | show | show | _single | none | 0 | yes |
| doc | index | index | list | none | 0 | yes |
| doc | show | show | _single | none | 0 | yes |
| joinform | form | form | _form | none | 0 | yes |
| nazorgform | form | form | _form | none | 0 | yes |

### Media rows per model

| v8 model | Entity | Images | Files | Videos | Videofiles |
| --- | --- | --- | --- | --- | --- |
| Eve\Models\Blog | blog | 804 | 0 | 0 | 0 |
| Eve\Models\Doc | doc | 0 | 8 | 0 | 0 |
| Eve\Models\Event | event | 40 | 0 | 0 | 0 |
| Eve\Models\Gallery | gallery | 2483 | 0 | 0 | 0 |
| Lara\Common\Models\Larawidget | larawidget | 20 | 0 | 0 | 0 |
| Lara\Common\Models\Page | page | 1046 | 0 | 0 | 0 |
| Lara\Common\Models\Slider | slider | 70 | 0 | 0 | 0 |

### Media files on disk (/Users/hoeksms/Code/__cloudways/__migrate/bfvwsub8246/.lara/production_switch/media)

| Folder | Content type | Rows | Only in _archive | Missing | Files in folder | Not referenced | Subfolders |
| --- | --- | --- | --- | --- | --- | --- | --- |
| _temp | — | 0 | 0 | 0 | 10 | 10 |  |
| blog | yes | 804 | 0 | 0 | 931 | 127 |  |
| contactform | yes | 0 | 0 | 0 | 0 | 0 |  |
| cta | yes | 0 | 0 | 0 | 3 | 3 |  |
| doc | yes | 8 | 0 | 0 | 9 | 1 |  |
| event | yes | 40 | 0 | 0 | 65 | 25 |  |
| files | — | 0 | 0 | 0 | 0 | 0 | 812, 814, 832, 847, 857, 862, 865, 873, 898, 902 |
| gallery | yes | 2483 | 0 | 0 | 2839 | 356 |  |
| images | — | 0 | 0 | 0 | 0 | 0 | 806, 809, 812, 814, 828, 830, 832, 843, 845, 847, 857, 860, 861, 862, 863, 865, 873, 884, 894, 898, 899, 902, shares |
| join | — | 0 | 0 | 0 | 0 | 0 |  |
| joinform | yes | 0 | 0 | 0 | 0 | 0 |  |
| larawidget | yes | 20 | 0 | 0 | 85 | 65 |  |
| location | — | 0 | 0 | 0 | 0 | 0 |  |
| nazorgform | yes | 0 | 0 | 0 | 0 | 0 |  |
| page | yes | 1046 | 0 | 0 | 1063 | 17 |  |
| portfolio | — | 0 | 0 | 0 | 8 | 8 |  |
| slider | yes | 70 | 0 | 0 | 198 | 128 |  |
| sponsor | — | 0 | 0 | 0 | 0 | 0 |  |
| subscribeform | — | 0 | 0 | 0 | 0 | 0 |  |
| subsite | yes | 0 | 0 | 0 | 0 | 0 |  |
| tag | — | 0 | 0 | 0 | 0 | 0 |  |
| team | — | 0 | 0 | 0 | 0 | 0 |  |
| video | — | 0 | 0 | 0 | 0 | 0 |  |

### Other data

| What | Rows | Detail |
| --- | --- | --- |
| Users | 118 |  |
| Roles | 5 | member, vogelwacht, editor, webmaster, administrator |
| Abilities | 92 |  |
| Languages | 2 | nl, en |
| Menus | 3 |  |
| Menu items | 14 | entity 4, form 3, page 5, root 2 |
| Redirects | 0 |  |
| Taxonomies | 2 | category, tag |
| Tags | 25 | blog 4, contactform 1, cta 1, doc 2, event 4, gallery 3, joinform 1, nazorgform 1, page 1, slider 4, subsite 1, video 2 |
| Taggables | 1152 |  |
| SEO rows | 1796 |  |
| Opengraph rows | 172 |  |
| Layout rows | 10 |  |
| Related rows | 0 |  |
| Pageables | 115 |  |
| Sync rows | 0 |  |
| Settings | 43 | company 21, general 2, opengraph 5, system 15 |
| Translations | 1624 | front 2, lara-admin 1247, lara-common 21, lara-eve 245, lara-front 109 |
| Header tags | 42 |  |
| Blacklist | 80 |  |

### Findings (no v10 mapping, a change in behaviour, or inconsistent v8 data)

| # | Finding |
| --- | --- |
| 1 | Field type 'intunsigned': the column becomes a signed integer (subsite.wachtid). |
| 2 | Site field settings (v8-fields.php): blog.ambion_id left out. |
| 3 | larawidget.hook: 'footer11' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 4 | larawidget.hook: 'footer12' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 5 | larawidget.hook: 'footer13' is used by 110 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 6 | larawidget.hook: 'home11' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 7 | larawidget.hook: 'home12' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 8 | larawidget.hook: 'home13' is used by 1 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 9 | larawidget.hook: 'logo' is used by 111 live record(s) and is not a v10 option; import-entities adds it to widgets.hook. |
| 10 | cta.hook: 'join' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 11 | cta.hook: 'nazorg' is used by 1 live record(s) and is not a v10 option; import-entities adds it to ctas.hook. |
| 12 | Custom field blog.ambion_id has no column in lara_content_blogs. |
| 13 | Core content type field larawidget.customtags (string) is the site's own and v10 lacks it; no live record uses it, so it is not added and its values are not imported. |

13 finding(s): see the last section.

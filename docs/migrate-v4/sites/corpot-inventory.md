# corpotfotografie.nl: v4 inventory

Output of `php artisan lara:v4:inventory --markdown` on the snapshot `v4_corpot` (production dump of 2026-12-09) and the production media copy. Decisions on the findings: see the plan (`corpot490/.ai/plans/2026-12-09-migrate-v4-to-v10-corpot.md`) and the runbook site section.

Checked on the reference site (`corpot490.test`), 2026-12-09:

- An unknown URL shows the home page with status 200 (no 404). Unpublished menu items still resolve: `/nl/portfolio/reisfotografie.html` (page 51, 18 photos, a hidden duplicate of an album) and `/nl/contact/contactgegevens.html`; they are only left out of the navigation.
- The contact page (`/nl/contact.html`) shows the text of page 43 (Contactgegevens).
- The home page shows the albums of category "Home" (506), 3 photos each, and the home sliders (category 463).
- `/nl/video.html` and the video record (`schildpadden-op-curacao`, YouTube) fall back to the home page: not reachable.
- Pages 52–55 have no menu item: not reachable.
- `/nl/q/sitemap.html` and `/nl/q/zoeken.html` answer 500 locally.

### Modules

| Module | Name | Kind | v10 | Records | Published | Media rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | Pagina | content | pages (core) | 8 | 8 | 38 | 6 |
| menu_editor | Menu | system | - | 0 | 0 | 0 | 0 |
| news | Nieuws | content | blogs (standard) | 0 | 0 | 0 | 0 |
| newsletter | Nieuwsbrieven | content | - | 0 | 0 | 0 | 0 |
| links | Links | content | - | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | content | - | 0 | 0 | 0 | 0 |
| docs | Documenten | content | docs (standard) | 0 | 0 | 0 | 0 |
| faq | Faq | content | - | 0 | 0 | 0 | 0 |
| video | Video | content | - | 1 | 1 | 0 | 1 |
| seo | SEO | system | - | 0 | 0 | 0 | 0 |
| users | Gebruikers | system | - | 0 | 0 | 0 | 0 |
| maps | Maps | system | - | 0 | 0 | 0 | 0 |
| contactform | Contactformulier | content | contactforms (form) | 0 | 0 | 0 | 1 |
| sitemap | Sitemap | system | - | 0 | 0 | 0 | 1 |
| team | Team | content | - | 0 | 0 | 0 | 0 |
| gallery | Foto-album | content | galleries (standard) | 240 | 237 | 3756 | 1 |
| events | Agenda | content | - | 0 | 0 | 0 | 0 |
| sliders | Sliders | content | sliders (core) | 15 | 15 | 15 | 0 |
| widgets | Blokken | content | widgets (core) | 3 | 3 | 0 | 0 |
| settings | Instellingen | system | - | 0 | 0 | 0 | 0 |
| search | Zoeken | system | - | 0 | 0 | 0 | 1 |
| 404 | 404 | system | - | 0 | 0 | 0 | 0 |
| mailchimp | Nieuwsbrieven | system | - | 0 | 0 | 0 | 0 |
| audio | Audio | content | - | 0 | 0 | 0 | 0 |
| facebook | facebook | system | - | 0 | 0 | 0 | 0 |
| product | Product | content | - | 0 | 0 | 0 | 0 |
| places | places | content | - | 0 | 0 | 0 | 0 |
| language | language | system | - | 0 | 0 | 0 | 0 |

### Records (modules with at most 30)

| Module | Id | Slug | Title | Published | Text length | Media | Meta |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | 4 | cor-pot-fotograaf | Cor Pot - Fotograaf | yes | 1180 | 0 |  |
| pages | 43 | contactgegevens | Contactgegevens | yes | 232 | 0 |  |
| pages | 50 | opdrachtgevers-fotografie | Opdrachtgevers | yes | 625 | 0 |  |
| pages | 51 | reisfotografie-marokko-berbergebied-nador-curacao-helgoland-zuid-afrika-zimbabwe-botswana-reisfotograaf-reizen | Reisfotografie | yes | 0 | 18 |  |
| pages | 52 | bedrijfsfotografie-vogelshow-intratuin-drachten-roofvogels | Vogelshow bij Intratuin Drachten. | yes | 0 | 20 |  |
| pages | 53 | blik-op-friesland | Blik op Friesland | yes | 0 | 0 |  |
| pages | 54 | drone-fotografie | Drone fotografie | yes | 0 | 0 |  |
| pages | 55 | markante-woningen-in-friesland | Markante Woningen  in Friesland | yes | 0 | 0 |  |
| widgets | 19 | lorem-ipsum-dolor-1 | Lorem ipsum dolor 1 | yes | 261 | 0 | area=home1, url=# |
| widgets | 20 | lorem-ipsum-dolor-2 | Lorem ipsum dolor 2 | yes | 261 | 0 | area=home2, url=# |
| widgets | 21 | lorem-ipsum-dolor-3 | Lorem ipsum dolor 3 | yes | 261 | 0 | area=home3, url=# |
| sliders | 30 | bruidspaar-italie-cor-pot-fotografie-bloemen-trouwfotografie | Bruidspaar in Italië | yes | 0 | 1 | slider_content=image_content, shorttext=Bruidspaar in Italië... |
| sliders | 32 | leeuwarden-stad-cor-pot-fotografie-friesland-post | Leeuwarden | yes | 0 | 1 | slider_content=image_content |
| sliders | 35 | stadion | Stadion | yes | 0 | 1 | slider_content=image_content, shorttext=Abe Lenstra stadion.... |
| sliders | 52 | koningsspelen-met-koning-willem-alexander | Koningsspelen met Koning Willem-Alexande... | yes | 0 | 1 | slider_content=image_content, shorttext=Koningsspelen en het... |
| sliders | 70 | red-hat-society | RED HAT SOCIETY | yes | 0 | 1 | slider_content=image_only |
| sliders | 75 | model-en-straatfotografie-in-itali | MODEL- en STRAATFOTOGRAFIE in Italië | yes | 0 | 1 | slider_content=image_content |
| sliders | 81 | bloemen-voor-bij-het-altaar | Bloemen voor bij het altaar | yes | 0 | 1 | slider_content=image_content |
| sliders | 82 | notk-2024-heerenveen | NOTK 2024 Heerenveen | yes | 0 | 1 | slider_content=image_content, shorttext=notk 2024 |
| sliders | 83 | noorwegen-2024 | NOORWEGEN 2024 | yes | 0 | 1 | slider_content=image_content |
| sliders | 85 | zeiljacht-op-het-snekermeer | Zeiljacht op het Snekermeer | yes | 0 | 1 | slider_content=image_content |
| sliders | 87 | jantina-vilt-kleurrijk | Jantina vilt kleurrijk | yes | 0 | 1 | slider_content=image_content |
| sliders | 89 | gewoon-elja | Gewoon_Elja | yes | 0 | 1 | slider_content=image_content |
| sliders | 95 | butterfly-beach-party-heidemeer-te-heerenveen-2026 | Butterfly Beach Party. Heidemeer te Heer... | yes | 0 | 1 | slider_content=image_content |
| sliders | 97 | marokko-2026 | Marokko 2026 | yes | 0 | 1 | slider_content=image_only |
| sliders | 99 | bloembollenveld-in-noord-groningen | Bloembollenveld in Noord Groningen | yes | 0 | 1 | slider_content=image_only |
| video | 1 | schildpadden-op-curacao | Schildpadden op Curacao | yes | 0 | 0 | ytcode=bziKsE8YA0s |

### Albums (gallery)

| What | Count |
| --- | --- |
| albums | 240 |
| published | 237 |
| sorted newest first (DESC) | 234 |
| sorted oldest first (ASC) | 6 |
| other or no sort order | 0 |
| with a lead or body text | 0 |
| photos | 3756 |
| photos per album (min / max) | 0 / 92 |
| albums without photos | 2 |
| albums without featured photo (with photos) | 1 |
| albums with more than one featured photo | 0 |
| albums with more than 100 photos | 0 |
| albums with a zero date_created | 0 |
| photos with a caption that is not the file name | 73 |
| photos with alt text | 184 |

### Categories

| Module | Id | Name | Slug | Parent | Published | Records | Published records |
| --- | --- | --- | --- | --- | --- | --- | --- |
| docs | 489 | Algemeen | algemeen | - | yes | 0 | 0 |
| gallery | 504 | Reportages | reportages-2 | - | yes | 55 | 55 |
| gallery | 516 | Drone fotografie | drone-fotografie | - | yes | 10 | 9 |
| gallery | 518 | Markante Woningen in Friesland | markante-woningen-in-friesland | - | yes | 20 | 19 |
| gallery | 506 | Home | home | - | yes | 5 | 5 |
| gallery | 515 | Blik op Friesland | blik-op-friesland | - | yes | 16 | 16 |
| gallery | 512 | Bedrijfsreportages | bedrijfsreportages | - | yes | 30 | 30 |
| gallery | 511 | Reisfotografie | reisfotografie | - | yes | 23 | 23 |
| gallery | 507 | Productfotografie | productfotografie | - | yes | 0 | 0 |
| gallery | 508 | Natuurfotografie | natuurfotografie | - | yes | 16 | 16 |
| gallery | 510 | Trouwreportages/fotoshoots | trouwreportages-fotoshoots | - | yes | 15 | 15 |
| gallery | 509 | Sport | sport | - | yes | 19 | 19 |
| gallery | 513 | Muziek/theater | muziek-theater | - | yes | 32 | 31 |
| gallery | 514 | Creatieve foto's | creatieve-fotos | - | yes | 4 | 4 |
| gallery | 519 | Test | test | - | yes | 0 | 0 |
| gallery |  | (5 records in more than one category) |  |  |  |  |  |
| sliders | 463 | home | home | - | yes | 13 | 13 |
| sliders | 464 | widget | widget | - | yes | 0 | 0 |
| sliders | 487 | page-title | page-title | - | yes | 2 | 2 |
| sliders | 488 | footer | footer | - | yes | 0 | 0 |

### Menu

| Group | Id | Parent | Title | Class | Target | URL | Published |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Main Menu | 6046 | - | Home | pagina | page 4 cor-pot-fotograaf | /nl/home.html | yes |
| Main Menu | 6250 | - | Portfolio | module | module gallery | /nl/portfolio.html | yes |
| Main Menu | 6253 | - | Opdrachtgevers | pagina | page 50 opdrachtgevers-fotografie | /nl/opdrachtgevers.html | yes |
| Main Menu | 6238 | - | Contact | module | module contactform | /nl/contact.html | yes |
| Main Menu | 6252 | - | Video | module | module video | /nl/video.html | no |
| Main Menu | 6242 | 6238 | Contactgegevens | pagina | page 43 contactgegevens | /nl/contact/contactgegevens.html | no |
| Main Menu | 6254 | 6250 | Reisfotografie | pagina | page 51 reisfotografie-marokko-berbergebied-nador-curacao-helgoland-zuid-afrika-zimbabwe-botswana-reisfotograaf-reizen | /nl/portfolio/reisfotografie.html | no |
| System | 5873 | - | q | folder | - | /nl/q/ | yes |
| System | 6040 | 5873 | Sitemap | module | module sitemap | /nl/q/sitemap.html | yes |
| System | 5872 | 5873 | Zoeken | module | module search | /nl/q/zoeken.html | yes |
| System | 5874 | 5873 | Nieuwsbrief | folder | - | /nl/q/nieuwsbrief/ | yes |
| System | 5875 | 5874 | Aanmelding bijna klaar | pagina | page 8 (missing) | /nl/q/nieuwsbrief/aanmelding-bijna-klaar.html | yes |
| System | 5876 | 5874 | Aanmelding voltooid | pagina | page 9 (missing) | /nl/q/nieuwsbrief/aanmelding-voltooid.html | yes |

### Media (rows and files in /Users/hoeksms/Code/__cloudways/__migrate/corpot490/.lara/production_switch/media/{module}/nl)

| Folder | Rows | Featured | Missing files | Files without row | Size on disk | Other entries in folder |
| --- | --- | --- | --- | --- | --- | --- |
| _temp | 0 | 0 | 0 | 0 | 0.0 MB | thumbnail |
| audio | 0 | 0 | 0 | 0 | 0.0 MB | - |
| docs | 0 | 0 | 0 | 0 | 0.0 MB | - |
| events | 0 | 0 | 0 | 0 | 0.0 MB | - |
| gallery | 3756 | 237 | 0 | 88 | 3,232.2 MB | - |
| images | 0 | 0 | 0 | 0 | 0.0 MB | logo_cor_pot_fotografie_180.png, mcith |
| images_thumbs | 0 | 0 | 0 | 0 | 0.0 MB | logo_cor_pot_fotografie_180.png, mcith |
| news | 0 | 0 | 0 | 26 | 8.7 MB | - |
| pages | 38 | 2 | 0 | 0 | 9.7 MB | - |
| places | 0 | 0 | 0 | 0 | 0.0 MB | - |
| portfolio | 0 | 0 | 0 | 0 | 0.0 MB | - |
| sliders | 15 | 15 | 0 | 59 | 52.8 MB | - |
| team | 0 | 0 | 0 | 0 | 0.0 MB | - |
| widgets | 0 | 0 | 0 | 0 | 0.0 MB | - |

### SEO and layout

| What | Rows | For an existing object | Without object |
| --- | --- | --- | --- |
| object_titles: pages | 18 | 8 | 10 |
| object_titles: product | 11 | 0 | 11 |
| object_titles: news | 4 | 0 | 4 |
| menu_titles | 2 | 2 | 0 |
| layout header=header_fixed.tpl | 1 |  |  |
| layout hero=hidden | 4 |  |  |
| layout pagetitle=page_title_parallax.tpl | 3 |  |  |
| layout content=content_full_width.tpl | 4 |  |  |
| layout footer=footer.tpl | 4 |  |  |
| layout pagetitle-content=0 | 4 |  |  |
| layout header=header.tpl | 3 |  |  |
| layout pagetitle=hidden | 1 |  |  |

### Links in text (rewritten by rewrite-urls)

| Module | Links to pages (.html) | Links to media files | Images (/cms/media, /cms/image) | Absolute URLs to the site |
| --- | --- | --- | --- | --- |
| pages | 0 | 0 | 1 | 1 |

### Settings

| v4 key | Value | Published | v10 key |
| --- | --- | --- | --- |
| language_default | nl | yes | dropped: v10 language settings (lara_sys_languages) |
| display_default | 12 | yes | dropped: list length: v10 sets it per view (paginate) |
| password_autocomplete | on | yes | dropped: v10 admin login |
| standard_email | info@corpotfotografie.nl | yes | company_email |
| google_analytics_code | UA-99226532-1 | yes | dropped: Universal Analytics (UA-…) stopped in 2023; v10 uses a GA4 ID |
| company_name | Cor Pot Fotografie | yes | company_name |
| company_street | Struikheide | yes | company_street |
| company_street_nr | 40 | yes | company_street_nr |
| company_pcode | 8445 SE | yes | company_pcode |
| company_city | Heerenveen | yes | company_city |
| company_country | Nederland | yes | company_country |
| company_region | Friesland | yes | company_region |
| company_telephone | 06-53325012 | yes | company_telephone |
| company_lat | 52.9372216 | yes | company_latitude |
| company_long | 5.9329054 | yes | company_longitude |
| google_maps_zoom | 13 | yes | google_maps_zoom |
| company_facebook | https://www.facebook.com/corpotfotografi... | yes | company_facebook_account |
| company_twitter |  | yes | company_twitter_account |
| company_addthis | ra-58edf6ab66020c23 | yes | dropped: AddThis was shut down in 2023 |

### Users

| Id | Username | Name | Email | Group | Admin | Active | Last login |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | admin | Administrator | beheer@firmaq.nl | administrators | yes | yes | 2026-12-09 10:26:19 |
| 3 | webmaster | webmaster | info@corpotfotografie.nl | webmasters | no | yes | 2026-11-22 11:35:01 |
| 4 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2014-10-07 12:04:46 |
| 6 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2015-11-26 12:42:10 |
| 10 | fbreview | Facebook Review Account | beheer@firmaq.nl | fbreview | no | yes | 2016-08-24 12:00:00 |
| 11 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2016-12-16 11:19:51 |

### Other tables with rows (not imported)

| Table | Rows |
| --- | --- |
| lara_system_facebook | 5 |
| lara_system_facebook_accounts | 4 |
| lara_system_group2modules | 63 |
| lara_system_languages | 4 |
| lara_system_language_rel | 18 |
| lara_system_layouts | 2 |
| lara_system_modules_options | 1 |
| lara_system_templates | 20 |

### Findings (no v10 mapping, data to decide on, or inconsistent v4 data)

| # | Finding |
| --- | --- |
| 1 | Module 'video' has 1 record(s) (1 published) but no v10 content type in V4Map. |
| 2 | Page 51 'Reisfotografie' (reisfotografie-marokko-berbergebied-nador-curacao-helgoland-zuid-afrika-zimbabwe-botswana-reisfotograaf-reizen) is published without text. |
| 3 | Page 52 'Vogelshow bij Intratuin Drachten.' (bedrijfsfotografie-vogelshow-intratuin-drachten-roofvogels) is published without text. |
| 4 | Page 53 'Blik op Friesland' (blik-op-friesland) is published without text. |
| 5 | Page 54 'Drone fotografie' (drone-fotografie) is published without text. |
| 6 | Page 55 'Markante Woningen  in Friesland' (markante-woningen-in-friesland) is published without text. |
| 7 | widgets 19 'Lorem ipsum dolor 1' is published placeholder text (Lorem ipsum). |
| 8 | widgets 20 'Lorem ipsum dolor 2' is published placeholder text (Lorem ipsum). |
| 9 | widgets 21 'Lorem ipsum dolor 3' is published placeholder text (Lorem ipsum). |
| 10 | gallery: 1 slug(s) that are not plain slugs (capitals, spaces or other characters): 105 'jantina-cor-ppot-fotografie-fotoshoot-'. |
| 11 | Category 507 'Productfotografie' (gallery) has no records. |
| 12 | Category 519 'Test' (gallery) has no records. |
| 13 | Category 464 'widget' (sliders) has no records. |
| 14 | Category 488 'footer' (sliders) has no records. |
| 15 | Menu item 5875 'Aanmelding bijna klaar' is published but links page 8, which is missing or unpublished. |
| 16 | Menu item 5876 'Aanmelding voltooid' is published but links page 9, which is missing or unpublished. |
| 17 | SEO rows (object_titles) for pages records that do not exist: object id(s) 32, 33, 34, 35, 39, 45, 46, 47, 48, 49 (left out). |
| 18 | SEO rows (object_titles) for product records that do not exist: object id(s) 6, 7, 8, 9, 2, 3, 1, 4, 5, 10, 11 (left out). |
| 19 | SEO rows (object_titles) for news records that do not exist: object id(s) 1, 3, 4, 5 (left out). |
| 20 | 6 v4 user(s): decide which get a v10 account (v4 passwords cannot be carried over). |


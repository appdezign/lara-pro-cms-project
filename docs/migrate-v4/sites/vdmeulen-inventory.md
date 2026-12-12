# autobedrijfvandermeulen.nl: v4 inventory

Output of `php artisan lara:v4:inventory --markdown` on the snapshot `v4_vdmeulen` (production dump of 2026-12-11, v4.9.00 schema, prefix `lara_`) and the production media copy (`vdmeulen490/.lara/production_switch/media`, equal to the site's `cms/media`). Decisions on the findings: see the plan (`vdmeulen490/.ai/plans/2026-12-12-migrate-v4-to-v10-vdmeulen.md`) and the runbook site section.

Checked on live (`www.autobedrijfvandermeulen.nl`) and the reference site (`vdmeulen490.test`), 2026-12-12:

- An unknown URL shows the home page with status 200. Unpublished menu items still resolve: `/nl/contact/contactgegevens.html`, `/nl/contact/neem-contact-op.html` (empty page), `/nl/contact/video.html` and the video detail `/nl/contact/video/waarom-winterbanden.html` (linked from news 5). A folder URL (`/nl/werkplaats/`, `/nl/certificering/`) shows its first page.
- **Occasions:** live `/nl/occasions.html` is only a JavaScript redirect to `https://occasion.autobedrijfvandermeulen.nl/`, a separate static page (`__migrate/vdmeulenocc490`) with the autodealers.nl stock plugin (`https://svldirect.autodealers.nl/jsVoorraadPlugin.ashx?did=1615&wid=51503`). The v4 `product.tpl` loads the plugin over http (blocked as mixed content). The product module has no records.
- **Lease** (page 31): the text is an inline `<script>` that loads the financiallease.nl calculator (dealer id 759, colours `263e84`); the inventory's text length (2) is the text without the script.
- **Home:** a full-height slider (sliders tagged `home`: 10, 12, 19), the welcome text of page 4 with "Lees meer" (→ Over ons), the widgets in areas `home1`–`home3` (Occasions, Bedrijfswagens, Camperonderhoud: title, image, text, "Lees meer" to their `url`), then a row Facebook | Nieuws (all news titles, "Meer nieuws") | Openingstijden (widget `home4`), then a "Certificering" row with three logos (RDW, Nationale autopas, Vrijwaringsbewijs; template images).
- **Page header:** every page except home has a parallax header with the page title over a page-title slider image: pages 24, 25, 26, 27 and the Occasions item set it (`object2layout` `pagetitle-content`), every other page gets a random one of the four page-title sliders.
- **Layout:** pages with a sidebar on the right (Facebook box, "Laatste nieuws": the 3 newest with thumbnails, "meer nieuws"); the blog, its items and the contact page full width.
- **Attachments** (`lara_nl_attachments`), shown below the text as "Gerelateerde links / pagina's / video's:" with a list: RDW (28) and Vrijwaringsbewijs (30) → link "Rijksdienst voor het wegverkeer", Nationale Autopas (29) → link "Nationale Autopas"; news 2 → page Contactgegevens; news 5 → the video "Waarom winterbanden? (video)" (its text says "Bekijk ook onderstaande video").
- **Contact:** the Contactgegevens text (page 17: address, phone, fax, email, opening hours) in two columns, a Google map, then "Neem contact op" with name, email and message (required), reCAPTCHA, "Verstuur".
- **Footer:** the top-level menu, "Onze Diensten" (the Werkplaats folder, `FOOTER_SEO_MENU_ID`), the address block (schema.org LocalBusiness), "© {year}, Autobedrijf van der Meulen", "Realisatie: Firmaq Media". A blue bar with stripes above the footer and below each page header.
- AddThis share bar on pages (dead service).

### Modules

| Module | Name | Kind | v10 | Records | Published | Media rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | Pagina | content | pages (core) | 13 | 12 | 18 | 13 |
| menu_editor | Menu | system | - | 0 | 0 | 0 | 0 |
| news | Nieuws | content | blogs (standard) | 11 | 11 | 16 | 1 |
| newsletter | Nieuwsbrieven | content | - | 0 | 0 | 0 | 0 |
| links | Links | content | - | 2 | 2 | 0 | 0 |
| portfolio | Portfolio | content | - | 0 | 0 | 0 | 0 |
| docs | Documenten | content | docs (standard) | 1 | 1 | 1 | 0 |
| faq | Faq | content | - | 3 | 3 | 0 | 0 |
| video | Video | content | videos (demo) | 1 | 1 | 0 | 1 |
| seo | SEO | system | - | 0 | 0 | 0 | 0 |
| users | Gebruikers | system | - | 0 | 0 | 0 | 0 |
| maps | Maps | system | - | 0 | 0 | 0 | 0 |
| contactform | Contactformulier | content | contactforms (form) | 0 | 0 | 0 | 1 |
| sitemap | Sitemap | system | - | 0 | 0 | 0 | 1 |
| team | Team | content | - | 1 | 1 | 0 | 0 |
| gallery | Foto-album | content | galleries (standard) | 1 | 0 | 16 | 0 |
| events | Agenda | content | events (demo) | 0 | 0 | 0 | 0 |
| sliders | Sliders | content | sliders (core) | 8 | 7 | 8 | 0 |
| widgets | Blokken | content | widgets (core) | 4 | 4 | 3 | 0 |
| settings | Instellingen | system | - | 0 | 0 | 0 | 0 |
| search | Zoeken | system | - | 0 | 0 | 0 | 1 |
| 404 | 404 | system | - | 0 | 0 | 0 | 0 |
| mailchimp | Nieuwsbrieven | system | - | 0 | 0 | 0 | 0 |
| audio | Audio | content | releases (site) | 0 | 0 | 0 | 0 |
| facebook | facebook | system | - | 0 | 0 | 0 | 0 |
| product | Product | content | - | 0 | 0 | 0 | 1 |
| places | places | content | - | 0 | 0 | 0 | 0 |

### Records (modules with at most 30)

| Module | Id | Slug | Title | Published | Text length | Media | Meta |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | 4 | home | Home | yes | 383 | 0 |  |
| pages | 8 | aanmelding-bijna-klaar | Aanmelding bijna klaar | yes | 202 | 0 |  |
| pages | 9 | aanmelding-voltooid | Aanmelding voltooid | yes | 84 | 0 |  |
| pages | 17 | contactgegevens | Contactgegevens | yes | 281 | 0 |  |
| pages | 20 | neem-contact-op | Neem contact op | no | 0 | 0 |  |
| pages | 24 | over-ons | Over ons | yes | 1958 | 2 |  |
| pages | 25 | werkplaats | Werkplaats | yes | 1061 | 6 |  |
| pages | 26 | bedrijfswagens | Bedrijfswagens | yes | 1007 | 0 |  |
| pages | 27 | camperonderhoud | Camperonderhoud | yes | 2372 | 7 |  |
| pages | 28 | rdw | RDW | yes | 1110 | 1 |  |
| pages | 29 | nationale-autopas | Nationale Autopas | yes | 1128 | 1 |  |
| pages | 30 | vrijwaringsbewijs | Vrijwaringsbewijs | yes | 1023 | 1 |  |
| pages | 31 | lease | Lease calculator | yes | 2 | 0 |  |
| widgets | 11 | occasions | Occasions | yes | 244 | 1 | area=home1, url=http://www.autobedri... |
| widgets | 12 | bedrijfswagens | Bedrijfswagens | yes | 252 | 1 | area=home2, url=http://www.autobedri..., url_title=bedrijfsw... |
| widgets | 13 | camperonderhoud | Camperonderhoud | yes | 209 | 1 | area=home3, url=http://www.autobedri..., url_title=Camperond... |
| widgets | 15 | openingstijden | Openingstijden | yes | 128 | 0 | area=home4 |
| sliders | 4 | page-title-ipads | Page title parallax nr 3 auto | yes | 0 | 1 | slider_content=image_only |
| sliders | 5 | page-title-parallax-nr-2 | Page title parallax nr 2 bus | yes | 0 | 1 | slider_content=image_only |
| sliders | 8 | slider-nr-1 | Slider nr 1 | no | 0 | 1 | slider_content=image_only |
| sliders | 10 | slider-nr-4 | Slider nr 3 | yes | 0 | 1 | slider_content=image_only |
| sliders | 12 | slider-nr-2 | Slider nr 2 | yes | 0 | 1 | slider_content=image_only |
| sliders | 14 | page-title-parallax-nr-1 | Page title parallax nr 1 camper | yes | 0 | 1 | slider_content=image_only |
| sliders | 18 | page-title-parallax-nr-4-overzicht | Page title parallax nr 4 werkplaats | yes | 0 | 1 | slider_content=image_only |
| sliders | 19 | home-3 | slider nr 4 | yes | 0 | 1 | slider_content=image_only |
| gallery | 71 | voorbeeld-fotoalbum | Voorbeeld fotoalbum | no | 0 | 16 | sortalbum=DESC |
| news | 1 | lorem-ipsum-dolor-sit-amet | Nieuwe bedrijfskleding | yes | 297 | 1 | location=Heerenveen, news_source=www.autobedrijfvande..., po... |
| news | 2 | nieuwe-website | Nieuwe website voor ons bedrijf | yes | 1032 | 1 | location=Oudeschoot, news_source=www.autobedrijfvande..., po... |
| news | 3 | win-een-camper-apk-incl-airco | Facebookactie: Camper APK incl. Airco t.... | yes | 1125 | 1 | post_to_facebook=0 |
| news | 4 | bedrijfswagens | Aanschaf van uw bedrijfswagen - onze pas... | yes | 1551 | 1 | post_to_facebook=0 |
| news | 5 | waarom-winterbanden | Waarom winterbanden? | yes | 3414 | 2 | news_source=ANWB, post_to_facebook=0 |
| news | 6 | in-welke-landen-zijn-winterbanden-verplicht | In welke landen zijn winterbanden verpli... | yes | 1965 | 1 | post_to_facebook=0 |
| news | 7 | win-4-winterbanden-twv-400-euro | Win 4 winterbanden t.w.v. 400 euro | yes | 820 | 1 | post_to_facebook=0 |
| news | 8 | ze-zijn-er-weer- | Ze zijn er weer .... de jaarkalenders 20... | yes | 191 | 1 | post_to_facebook=0 |
| news | 9 | blije-winnares-facebookactie | Blije winnares facebookactie | yes | 304 | 2 | post_to_facebook=0 |
| news | 10 | trotse-sponsor-flaeijlfeesten-nieuwehorne | Trotse sponsor FLAEIJLFEESTEN Nieuwehorn... | yes | 753 | 3 | post_to_facebook=0 |
| news | 11 | autobedrijf-van-der-meulen-sponsort-stichting-it-wolweze | Autobedrijf van der Meulen sponsort Stic... | yes | 603 | 2 | post_to_facebook=0 |
| docs | 4 | lorem-ipsum-dolor-sit-amet | Lorem ipsum dolor sit amet | yes | 0 | 1 |  |
| faq | 1 | vraag-nr-1 | Vraag nr 1 | yes | 279 | 0 |  |
| faq | 2 | vraag-nr-2 | Vraag nr 2 | yes | 424 | 0 |  |
| faq | 3 | vraag-nr-3 | Vraag nr 3 | yes | 424 | 0 |  |
| links | 1 | rijksdienst-voor-het-wegverkeer | Rijksdienst voor het wegverkeer | yes | 0 | 0 | url=https://www.rdw.nl/ |
| links | 2 | nationale-autopas | Nationale Autopas | yes | 0 | 0 | url=http://www.autopas.n... |
| team | 1 | medewerker | Medewerker | yes | 0 | 0 | voornaam=Naam, email=email@example.com, position=Functieomsc... |
| video | 1 | waarom-winterbanden | Waarom winterbanden? | yes | 0 | 0 | ytcode=3e5hfUH4Qm0 |

### Albums (gallery)

| What | Count |
| --- | --- |
| albums | 1 |
| published | 0 |
| sorted newest first (DESC) | 1 |
| sorted oldest first (ASC) | 0 |
| other or no sort order | 0 |
| with a lead or body text | 0 |
| photos | 16 |
| photos per album (min / max) | 16 / 16 |
| albums without photos | 0 |
| albums without featured photo (with photos) | 0 |
| albums with more than one featured photo | 0 |
| albums with more than 100 photos | 0 |
| albums with a zero date_created | 0 |
| photos with a caption that is not the file name | 0 |
| photos with alt text | 0 |

### Categories

| Module | Id | Name | Slug | Parent | Published | Records | Published records |
| --- | --- | --- | --- | --- | --- | --- | --- |
| docs | 489 | Algemeen | algemeen | - | yes | 1 | 1 |
| gallery | 486 | Algemeen | algemeen | - | yes | 1 | 0 |
| sliders | 463 | home |  | - | yes | 4 | 3 |
| sliders | 464 | widget |  | - | yes | 0 | 0 |
| sliders | 487 | page-title | page-title | - | yes | 4 | 4 |
| sliders | 488 | footer | footer | - | yes | 0 | 0 |
| product | 493 | Voedselcodering | voedselcodering | - | yes | 0 | 0 |
| product | 494 | Allergenen | allergenen | - | yes | 0 | 0 |

### Menu

| Group | Id | Parent | Title | Class | Target | URL | Published |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Main Menu | 6046 | - | Home | pagina | page 4 home | /nl/home.html | yes |
| Main Menu | 6211 | - | Over ons | pagina | page 24 over-ons | /nl/over-ons.html | yes |
| Main Menu | 6212 | - | Occasions | module | module product | /nl/occasions.html | yes |
| Main Menu | 6222 | - | Lease | pagina | page 31 lease | /nl/lease.html | yes |
| Main Menu | 6213 | - | Werkplaats | folder | - | /nl/werkplaats/ | yes |
| Main Menu | 6188 | - | Blog | module | module news | /nl/blog.html | yes |
| Main Menu | 6217 | - | Certificering | folder | - | /nl/certificering/ | yes |
| Main Menu | 6134 | - | Contact | module | module contactform | /nl/contact.html | yes |
| Main Menu | 6199 | 6134 | Contactgegevens | pagina | page 17 contactgegevens | /nl/contact/contactgegevens.html | no |
| Main Menu | 6202 | 6134 | Neem contact op | pagina | page 20 neem-contact-op | /nl/contact/neem-contact-op.html | no |
| Main Menu | 6221 | 6134 | Video | module | module video | /nl/contact/video.html | no |
| Main Menu | 6214 | 6213 | Werkplaats | pagina | page 25 werkplaats | /nl/werkplaats/werkplaats-2.html | yes |
| Main Menu | 6215 | 6213 | Bedrijfswagens | pagina | page 26 bedrijfswagens | /nl/werkplaats/bedrijfswagens.html | yes |
| Main Menu | 6216 | 6213 | Camperonderhoud | pagina | page 27 camperonderhoud | /nl/werkplaats/camperonderhoud.html | yes |
| Main Menu | 6218 | 6217 | RDW | pagina | page 28 rdw | /nl/certificering/rdw.html | yes |
| Main Menu | 6219 | 6217 | Nationale Autopas | pagina | page 29 nationale-autopas | /nl/certificering/nationale-autopas.html | yes |
| Main Menu | 6220 | 6217 | Vrijwaringsbewijs | pagina | page 30 vrijwaringsbewijs | /nl/certificering/vrijwaringsbewijs.html | yes |
| System | 5873 | - | q | folder | - | /nl/q/ | yes |
| System | 6040 | 5873 | Sitemap | module | module sitemap | /nl/q/sitemap.html | yes |
| System | 5872 | 5873 | Zoeken | module | module search | /nl/q/zoeken.html | yes |
| System | 5874 | 5873 | Nieuwsbrief | folder | - | /nl/q/nieuwsbrief/ | yes |
| System | 5875 | 5874 | Aanmelding bijna klaar | pagina | page 8 aanmelding-bijna-klaar | /nl/q/nieuwsbrief/aanmelding-bijna-klaar.html | yes |
| System | 5876 | 5874 | Aanmelding voltooid | pagina | page 9 aanmelding-voltooid | /nl/q/nieuwsbrief/aanmelding-voltooid.html | yes |

### Media (rows and files in /Users/hoeksms/Code/__cloudways/__migrate/vdmeulen490/.lara/production_switch/media/{module}/nl)

| Folder | Rows | Featured | Missing files | Files without row | Size on disk | Other entries in folder |
| --- | --- | --- | --- | --- | --- | --- |
| _temp | 0 | 0 | 0 | 0 | 0.0 MB | thumbnail |
| audio | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| docs | 1 | 0 | 0 | 0 | 0.0 MB | - |
| events | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| gallery | 16 | 1 | 16 | 0 | 0.0 MB | de, en |
| images | 0 | 0 | 0 | 0 | 0.0 MB | FB-actie.png, IMG_3891.JPG, IMG_3896.JPG, IMG_3899.JPG, anwb_voorbeeld.png, autobedrijfvandermeulen-oudeschoot.JPG, mcith, service-leenauto.jpg |
| images_thumbs | 0 | 0 | 0 | 0 | 0.0 MB | FB-actie.png, IMG_3891.JPG, IMG_3896.JPG, IMG_3899.JPG, anwb_voorbeeld.png, autobedrijfvandermeulen-oudeschoot.JPG, service-leenauto.jpg |
| news | 16 | 11 | 0 | 0 | 11.6 MB | - |
| pages | 18 | 6 | 0 | 0 | 13.3 MB | - |
| places | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| portfolio | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| product | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| sliders | 8 | 8 | 0 | 2 | 8.5 MB | - |
| team | 0 | 0 | 0 | 0 | 0.0 MB | de, en |
| widgets | 3 | 3 | 0 | 1 | 1.4 MB | - |

### SEO and layout

| What | Rows | For an existing object | Without object |
| --- | --- | --- | --- |
| object_titles: news | 11 | 11 | 0 |
| object_titles: pages | 11 | 11 | 0 |
| menu_titles | 20 | 4 | 16 |
| layout header=header.tpl | 7 |  |  |
| layout hero=hidden | 7 |  |  |
| layout pagetitle=page_title_parallax.tpl | 7 |  |  |
| layout content=content_full_width.tpl | 3 |  |  |
| layout cta=hidden | 7 |  |  |
| layout footer=footer.tpl | 7 |  |  |
| layout content=content_sidebar_right.tpl | 4 |  |  |
| layout pagetitle-content=4 | 2 |  |  |
| layout pagetitle-content=14 | 1 |  |  |
| layout pagetitle-content=18 | 1 |  |  |
| layout pagetitle-content=5 | 1 |  |  |

### Links in text (rewritten by rewrite-urls)

| Module | Links to pages (.html) | Links to media files | Images (/cms/media, /cms/image) | Absolute URLs to the site |
| --- | --- | --- | --- | --- |
| pages | 6 | 0 | 2 | 8 |
| news | 2 | 0 | 2 | 4 |

### Settings

| v4 key | Value | Published | v10 key |
| --- | --- | --- | --- |
| language_default | nl | yes | dropped: v10 language settings (lara_sys_languages) |
| display_default | 12 | yes | dropped: list length: v10 sets it per view (paginate) |
| password_autocomplete | on | yes | dropped: v10 admin login |
| standard_email | info@autobedrijfvandermeulen.nl | yes | company_email |
| google_analytics_code | UA-60986455-1 | yes | dropped: Universal Analytics (UA-…) stopped in 2023; v10 uses a GA4 ID |
| company_name | Autobedrijf van der Meulen | yes | company_name |
| company_street | Schoterlandseweg | yes | company_street |
| company_street_nr | 84 | yes | company_street_nr |
| company_pcode | 8451 KD | yes | company_pcode |
| company_city | Oudeschoot | yes | company_city |
| company_country | Nederland | yes | company_country |
| company_region | Friesland | yes | company_region |
| company_telephone | 0513 636148 | yes | company_telephone |
| company_lat | 52.93243 | yes | company_latitude |
| company_long | 5.9749498 | yes | company_longitude |
| google_maps_zoom | 13 | yes | google_maps_zoom |

### Users

| Id | Username | Name | Email | Group | Admin | Active | Last login |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | admin | Administrator | beheer@firmaq.nl | administrators | yes | yes | 2026-10-22 09:35:28 |
| 3 | webmaster | webmaster | info@autobedrijfvandermeulen.nl | webmasters | no | yes | 2017-02-01 09:57:49 |
| 4 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2014-10-07 12:04:46 |
| 6 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2015-11-26 12:42:10 |
| 10 | fbreview | Facebook Review Account | beheer@firmaq.nl | fbreview | no | yes | 2016-08-24 12:00:00 |
| 11 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2016-12-16 11:19:51 |

### Other tables with rows (not imported)

| Table | Rows |
| --- | --- |
| lara_nl_attachments | 5 |
| lara_system_facebook | 5 |
| lara_system_facebook_accounts | 4 |
| lara_system_group2modules | 63 |
| lara_system_languages | 4 |
| lara_system_language_rel | 18 |
| lara_system_templates | 19 |

### Findings (no v10 mapping, data to decide on, or inconsistent v4 data)

| # | Finding |
| --- | --- |
| 1 | Module 'links' has 2 record(s) (2 published) but no v10 content type in V4Map. |
| 2 | Module 'faq' has 3 record(s) (3 published) but no v10 content type in V4Map. |
| 3 | Module 'team' has 1 record(s) (1 published) but no v10 content type in V4Map. |
| 4 | docs 4 'Lorem ipsum dolor sit amet' is published placeholder text (Lorem ipsum). |
| 5 | faq 1 'Vraag nr 1' is published placeholder text (Lorem ipsum). |
| 6 | faq 2 'Vraag nr 2' is published placeholder text (Lorem ipsum). |
| 7 | faq 3 'Vraag nr 3' is published placeholder text (Lorem ipsum). |
| 8 | news: 1 slug(s) that are not plain slugs (capitals, spaces or other characters): 8 'ze-zijn-er-weer-'. |
| 9 | Category 464 'widget' (sliders) has no records. |
| 10 | Category 488 'footer' (sliders) has no records. |
| 11 | Menu item 6212 'Occasions' is published and links module 'product', which has no v10 content type. |
| 12 | gallery: 16 media row(s) without a file: 20593 (object 71) 20593_natgeo02.jpg, 20594 (object 71) 20594_natgeo08.jpg, 20595 (object 71) 20595_natgeo04.jpg, 20596 (object 71) 20596_natgeo07.jpg, 20597 (object 71) 20597_natgeo03.jpg, 20598 (object 71) 20598_natgeo09.jpg, 20599 (object 71) 20599_natgeo05.jpg, 20600 (object 71) 20600_natgeo06.jpg, 20601 (object 71) 20601_natgeo11.jpg, 20602 (object 71) 20602_natgeo10.jpg. |
| 13 | 6 v4 user(s): decide which get a v10 account (v4 passwords cannot be carried over). |


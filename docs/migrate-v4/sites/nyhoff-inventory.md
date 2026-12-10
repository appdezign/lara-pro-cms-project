# erwinnyhoff.nl: v4 inventory

Output of `php artisan lara:v4:inventory --markdown` on the snapshot `v4_nyhoff` (production dump of 2026-12-10, older v4 schema: prefix `next_`) and the production media copy (`nyhoff490/.lara/media`). Decisions on the findings: see the plan (`nyhoff490/.ai/plans/2026-12-10-migrate-v4-to-v10-nyhoff.md`) and the runbook site section.

Checked on the reference site (`nyhoff490.test`), 2026-12-10:

- An unknown URL shows the home page with status 200. Unpublished menu items still resolve: `/nl/colofon.html` (linked from the footer), `/nl/bio/english-version.html` (linked from the Bio text), `/nl/contact/contactgegevens.html`.
- The contact page shows the text of page 4051 (Contactgegevens, `CFORM_INTRO_PAGE_ID`) above the form.
- Detail pages: news, audio, photo albums and videos at `/nl/{menu slug}/{v4 slug}.html`. The tour (`/nl/tour.html`) lists only upcoming events (`startdate >= CURDATE()`, by date and time), without detail pages; each links to its ticket URL.
- Audio: a release page plays its mp3s with audio.js, the tracks ordered by caption (`01 - …`); the overview by `sort` ASC. News 57 and 58 attach tracks of releases 1 and 3 (`next_nl_attachments`, with `att_media_id`).
- Home: the home sliders, the next 7 dates, a Twitter timeline; the metro tiles (placeholder text) are not shown.
- The Pers page links a press kit outside `cms/media`: `/downloads/pers/` (6 photos, 6 thumbnails, the same 67 MB zip twice; 196 MB).
- Module pages have the title "Home" (the 16 `menu_titles` rows belong to menu ids that no longer exist).


### Modules

| Module | Name | Kind | v10 | Records | Published | Media rows | Menu items |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | Pagina's | content | pages (core) | 8 | 6 | 2 | 8 |
| menu_editor | Menu | system | - | 0 | 0 | 0 | 0 |
| news | Nieuws | content | blogs (standard) | 67 | 67 | 81 | 1 |
| newsletter | Nieuwsbrieven | content | - | 0 | 0 | 0 | 0 |
| links | Links | content | - | 0 | 0 | 0 | 0 |
| portfolio | Portfolio | content | - | 0 | 0 | 0 | 0 |
| docs | Documenten | content | docs (standard) | 0 | 0 | 0 | 0 |
| faq | Faq | content | - | 0 | 0 | 0 | 0 |
| video | Video | content | videos (demo) | 23 | 23 | 0 | 1 |
| banners | Banners | system | - | 0 | 0 | 0 | 0 |
| seo | SEO | system | - | 0 | 0 | 0 | 0 |
| users | Gebruikers | system | - | 0 | 0 | 0 | 0 |
| maps | Maps | system | - | 0 | 0 | 0 | 0 |
| contactform | Contactformulier | content | contactforms (form) | 0 | 0 | 0 | 1 |
| sitemap | Sitemap | system | - | 0 | 0 | 0 | 1 |
| faces | Smoelenboek | content | - | 0 | 0 | 0 | 0 |
| gallery | Foto-album | content | galleries (standard) | 35 | 34 | 479 | 1 |
| events | Agenda | content | events (demo) | 857 | 834 | 0 | 1 |
| sliders | Sliders | content | sliders (core) | 7 | 7 | 7 | 0 |
| widgets | Blokken | content | widgets (core) | 1 | 0 | 0 | 0 |
| settings | Instellingen | system | - | 0 | 0 | 0 | 0 |
| styles | Stijlen | system | - | 0 | 0 | 0 | 0 |
| metro | Metro Widgets | content | - | 6 | 6 | 0 | 0 |
| search | Zoeken | system | - | 0 | 0 | 0 | 1 |
| 404 | 404 | system | - | 0 | 0 | 0 | 0 |
| mailchimp | Nieuwsbrieven | system | - | 0 | 0 | 0 | 0 |
| audio | Audio | content | audio (site) | 21 | 20 | 127 | 1 |

### Records (modules with at most 30)

| Module | Id | Slug | Title | Published | Text length | Media | Meta |
| --- | --- | --- | --- | --- | --- | --- | --- |
| pages | 3849 | aanmelding-bijna-klaar | Aanmelding bijna klaar | no | 203 | 0 |  |
| pages | 3850 | aanmelding-voltooid | Aanmelding voltooid | no | 75 | 0 |  |
| pages | 4035 | home | Home | yes | 0 | 0 |  |
| pages | 4048 | bio | Bio | yes | 6068 | 1 |  |
| pages | 4049 | pers | Pers | yes | 402 | 0 |  |
| pages | 4050 | bio-english-version | Bio English version | yes | 4316 | 1 |  |
| pages | 4051 | contactgegevens | Contactgegevens | yes | 178 | 0 |  |
| pages | 4052 | colofon | Colofon | yes | 1506 | 0 |  |
| widgets | 3 | contactgegevens | Contactgegevens | no | 0 | 0 |  |
| sliders | 27 |  |  | yes | 0 | 1 | slider_content=image_caption |
| sliders | 36 | ruig-band | ruig band | yes | 0 | 1 | slider_content=image_caption |
| sliders | 37 | -2 |  | yes | 0 | 1 | slider_content=image_caption |
| sliders | 38 | luisterconcert | luisterconcert | yes | 0 | 1 | slider_content=image_caption |
| sliders | 40 | -1 |  | yes | 0 | 1 | slider_content=image_caption |
| sliders | 41 | nikkis | Nikki's | yes | 0 | 1 | slider_content=image_caption |
| sliders | 42 | cadillac | Cadillac | yes | 0 | 1 | slider_content=image_caption, slider_caption=Cadillac Concer... |
| audio | 1 | erwin-nyhoff--the-prodigal-sons---wine-of-life | Erwin Nyhoff & The Prodigal Sons - Wine... | yes | 0 | 15 | release_date=2012-02-01, additional_info=Erwin Nyhoff: Vocal... |
| audio | 2 | single-erwin-nyhoff---must-be-love | Single: Erwin Nyhoff - Must be Love | yes | 0 | 2 | release_date=2012-05-24, additional_info=Written by Erwin Ny... |
| audio | 3 | radio-m-utecht---aan-tafel-met-conny-kraaijeveld | Radio M Utecht - Aan Tafel met Conny Kra... | no | 0 | 2 | release_date=2013-10-28 |
| audio | 4 | erwin-nyhoff--the-prodigal-sons---you-still-think-covers--originals | Erwin Nyhoff & The Prodigal Sons - You S... | yes | 0 | 12 | release_date=2012-02-01, itunes_link=https://itunes.apple... |
| audio | 5 | erwin-nyhoff---nights-in-white-satin | Erwin Nyhoff - Nights in white satin | yes | 0 | 2 | release_date=2012-01-13, itunes_link=https://itunes.apple... |
| audio | 6 | single-erwin-nyhoff---about-our-love | Single: Erwin Nyhoff - About Our Love | yes | 0 | 2 | release_date=2001-09-07 |
| audio | 7 | single-erwin-nyhoff---song-for-you | Single: Erwin Nyhoff - Song For You | yes | 0 | 3 | release_date=2001-09-07 |
| audio | 8 | erwin-nyhoff---take-your-time | Erwin Nyhoff - Take your Time | yes | 0 | 14 | release_date=2000-07-01, additional_info=Erwin Nijhoff: Lead... |
| audio | 9 | erwin-nyhoff---taste-of-sweet-desire---album-trillend-op-mn-benen | Erwin Nyhoff - Taste of sweet desire - a... | yes | 0 | 2 | release_date=2000-01-07 |
| audio | 10 | single-the-prodigal-sons---misty-rain | Single: The Prodigal Sons - Misty Rain | yes | 0 | 3 | release_date=1996-03-01 |
| audio | 11 | single-the-prodigal-sons---cool-it | Single: The Prodigal Sons - Cool it | yes | 0 | 3 | release_date=1996-01-05 |
| audio | 12 | single-the-prodigal-sons---china | Single: The Prodigal Sons - China | yes | 0 | 3 | release_date=1995-09-01 |
| audio | 13 | als-de-rook-om-je-hoofd-is-verdwenen---eerbetoon-boudewijn-de-groot | Als de rook om je hoofd is verdwenen - e... | yes | 0 | 2 | release_date=1994-07-01, additional_info=The Prodigal SonsAN... |
| audio | 14 | single-the-prodigal-sons---wine-of-life---live-at-pinkpop-mini-album | Single: The Prodigal Sons - Wine of Life... | yes | 0 | 7 | release_date=1994-07-01 |
| audio | 15 | the-prodigal-sons--wine-of-life-pinkpop-25-jaar-special-limited-edition | The Prodigal Sons – Wine of Life Pinkpop... | yes | 0 | 16 | release_date=1994-05-23 |
| audio | 16 | single-the-prodigal-sons---in-another-land | Single: The Prodigal Sons - In another l... | yes | 0 | 5 | release_date=1993-12-02 |
| audio | 17 | single-the-prodigal-sons---thats-when-i-love-you | Single: The Prodigal Sons - That’s When... | yes | 0 | 4 | release_date=1993-10-01 |
| audio | 18 | single-the-prodigal-sons---you-still-think | Single: The Prodigal Sons - You Still Th... | yes | 0 | 4 | release_date=1993-09-03 |
| audio | 19 | the-prodigal-sons---wine-of-life | The Prodigal Sons - Wine of Life | yes | 0 | 12 | release_date=1993-05-23, additional_info=Erwin Nyhoff: Vocal... |
| audio | 20 | vinyl-single-the-prodigal-sons---shut-your-mouth | Vinyl Single: The Prodigal Sons - Shut Y... | yes | 0 | 3 | release_date=1992-05-23, additional_info=Erwin Nyhoff: Vocal... |
| audio | 21 | the-prodigal-sons--in-the-eye-of-a-stranger | The Prodigal Sons – In The Eye Of A Stra... | yes | 0 | 11 | release_date=1995-05-01 |
| metro | 4 | actueel | Actueel | yes | 0 | 0 | widget_title=Actueel, widget_subtitle=Laatste nieuws, widget... |
| metro | 6 | foto-1 | Foto 1 | yes | 0 | 0 | widget_title_pos=middle, widget_text=asdfasdfasdf, link_url=... |
| metro | 8 | agenda | Agenda | yes | 0 | 0 | widget_title=Agenda, widget_subtitle=Alle activiteiten, widg... |
| metro | 9 | downloads | Downloads | yes | 0 | 0 | widget_title=Downloads, widget_subtitle=Alle documenten, wid... |
| metro | 10 | fotoalbum | Fotoalbum | yes | 0 | 0 | widget_title=Fotoalbum, widget_title_pos=middle, widget_text... |
| metro | 11 | foto-2 | Foto 2 | yes | 0 | 0 | widget_title_pos=middle, widget_text=(tekst), link_url=#, li... |
| video | 14 | my-hometown-rtv-oost-9-september-2013 | My Hometown RTV OOST 9 september 2013 | yes | 0 | 0 | ytcode=_0pyf6R9k8Q |
| video | 15 | im-on-fire-rtv-oost-9-september-2013 | I'm On Fire RTV OOST 9 september 2013 | yes | 0 | 0 | ytcode=dAuWu2Yg56k |
| video | 16 | erwin-nyhoff-en-danny-vera---born-to-run-intro-vi-uitgezonden-op-30-9-2013- | Erwin Nyhoff en Danny Vera - Born to Run... | yes | 0 | 0 | ytcode=RrwdWfCvyho |
| video | 17 | erwin-nyhoff-nights-in-white-satin | Erwin Nyhoff Nights in white satin | yes | 0 | 0 | ytcode=R4aOUGp6U7Q |
| video | 18 | erwin-nyhoff---in-the-footprints-of-springsteen---promo-video-theatertour | Erwin Nyhoff - In the footprints of Spri... | yes | 0 | 0 | ytcode=ueUjkt8VI-M |
| video | 23 | i-put-a-spell-on-you-rtv-oost | I Put A Spell On You, RTV Oost | yes | 0 | 0 | ytcode=8S6Id-vSCF4 |
| video | 24 | for-the-first-time-live-backstage-at-hedon-zwolle | For The First Time Live Backstage at Hed... | yes | 0 | 0 | ytcode=6exsrtGz6ng |
| video | 25 | radio-538-erwin-nyhoff---the-river | Radio 538: Erwin Nyhoff - The River | yes | 0 | 0 | ytcode=NU6KGkjJqA0 |
| video | 26 | gerard-ekdom-live-at-toppop-3 | Gerard Ekdom Live at Toppop 3 | yes | 0 | 0 | ytcode=287gvESI6wE |
| video | 28 | in-the-ghetto-live-at-telegraaf-prive-wilma-nanninga | In The Ghetto Live At Telegraaf/ Prive W... | yes | 0 | 0 | ytcode=yinVPJ6A980 |
| video | 29 | thats-when-i-love-you-live-at-pinkpop | That's When I Love You Live at Pinkpop | yes | 0 | 0 | ytcode=FBCeiy15zqk |
| video | 30 | lonely-rider--live-at-rob-stenders-late-vermaak | Lonely Rider,  Live at (Rob) Stenders la... | yes | 0 | 0 | ytcode=EB5b-NGWMDA |
| video | 31 | something-live-in-paradiso-amsterdam | Something Live in Paradiso Amsterdam | yes | 0 | 0 | ytcode=44gpdZwQqqk |
| video | 32 | always-on-my-mind-live-at-omroep-friesland | Always On My Mind Live at Omroep Friesla... | yes | 0 | 0 | ytcode=bWzieP1QXSs |
| video | 33 | the-river-live-at-the-heineken-music-hall-hmh-amsterdam | The River Live at The Heineken Music Hal... | yes | 0 | 0 | ytcode=WLN-pNzmlJo |
| video | 37 | erwin-nyhoff-the-river | Erwin Nyhoff The River | yes | 0 | 0 | ytcode=vlQ9RbJWeTQ |
| video | 38 | erwin-nyhoff---that-s-allright-mama---omroep-max---2023 | Erwin Nyhoff - That' s Allright Mama - O... | yes | 0 | 0 | ytcode=zDaVuI4TPVg |
| video | 40 | erwin-nyhoff---a-big-hunk-o-love---oranjezomer-2021 | Erwin Nyhoff - A Big Hunk O'Love - Oranj... | yes | 0 | 0 | ytcode=XfnNrEo0MZ4 |
| video | 41 | erwin-nyhoff---heroes---rtv-oost | Erwin Nyhoff - Heroes - RTV Oost | yes | 0 | 0 | ytcode=L8ytgVbBgSM |
| video | 42 | erwin-nyhoff-en-her-majesty---the-rising---m-kro-ncrv | Erwin Nyhoff en Her Majesty - The Rising... | yes | 0 | 0 | ytcode=yIl3eHhVfvg |
| video | 43 | erwin-nyhoff---if-i-can-dream--bnnvara-dijkstra-en-evenblij | Erwin Nyhoff - If I Can Dream- BNNVARA D... | yes | 0 | 0 | ytcode=BtQhupubODE |
| video | 44 | erwin-nyhoff---b-kkers-list-docu-interview-rtv-oost---omroep-max | Erwin Nyhoff - Bökkers List docu/ interv... | yes | 0 | 0 | ytcode=zp5FHYdd2FU |
| video | 45 | harry-muskee---so-many-roads---2021---met-erwin-nyhoff-asl-harry-muskee | Harry Muskee  - So Many roads - 2021 - m... | yes | 0 | 0 | ytcode=na_1ksUvkzA |

### Albums (gallery)

| What | Count |
| --- | --- |
| albums | 35 |
| published | 34 |
| sorted newest first (DESC) | 28 |
| sorted oldest first (ASC) | 7 |
| other or no sort order | 0 |
| with a lead or body text | 0 |
| photos | 479 |
| photos per album (min / max) | 0 / 70 |
| albums without photos | 1 |
| albums without featured photo (with photos) | 0 |
| albums with more than one featured photo | 0 |
| albums with more than 100 photos | 0 |
| albums with a zero date_created | 0 |
| photos with a caption that is not the file name | 0 |
| photos with alt text | 0 |

### Categories

| Module | Id | Name | Slug | Parent | Published | Records | Published records |
| --- | --- | --- | --- | --- | --- | --- | --- |
| docs | 477 | categorie 1 | categorie-1 | - | yes | 0 | 0 |
| docs | 479 | categorie 1.1 | categorie-1.1 | 477 | yes | 0 | 0 |
| docs | 483 | categorie 1.1.1 | categorie-1.1.1 | 479 | yes | 0 | 0 |
| docs | 484 | categorie 1.1.2 | categorie-1.1.2 | 479 | yes | 0 | 0 |
| docs | 480 | categorie 1.2 | categorie-1.2 | 477 | yes | 0 | 0 |
| docs | 478 | categorie 2 | categorie-2 | - | yes | 0 | 0 |
| docs | 481 | categorie 2.1 | categorie-2.1 | 478 | yes | 0 | 0 |
| docs | 482 | categorie 2.2 | categorie-2.2 | 478 | yes | 0 | 0 |
| gallery | 485 | Foto shoots | foto-shoots | - | yes | 10 | 10 |
| gallery | 487 | Theater Tour | theater-tour | - | yes | 10 | 10 |
| gallery | 486 | Optredens | optredens | - | yes | 7 | 7 |
| sliders | 473 | home |  | - | yes | 7 | 7 |
| sliders | 474 | widget |  | - | yes | 1 | 1 |
| sliders |  | (1 records in more than one category) |  |  |  |  |  |

### Menu

| Group | Id | Parent | Title | Class | Target | URL | Published |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Main Menu | 6157 | - | Home | pagina | page 4035 home | /nl/home.html | yes |
| Main Menu | 6187 | - | Nieuws | module | module news | /nl/nieuws.html | yes |
| Main Menu | 6188 | - | Tour | module | module events | /nl/tour.html | yes |
| Main Menu | 6189 | - | Audio | module | module audio | /nl/audio.html | yes |
| Main Menu | 6190 | - | Video | module | module video | /nl/video.html | yes |
| Main Menu | 6191 | - | Foto | module | module gallery | /nl/foto.html | yes |
| Main Menu | 6192 | - | Bio | pagina | page 4048 bio | /nl/bio.html | yes |
| Main Menu | 6193 | - | Pers | pagina | page 4049 pers | /nl/pers.html | yes |
| Main Menu | 6194 | - | Contact | module | module contactform | /nl/contact.html | yes |
| Main Menu | 6197 | - | Colofon | pagina | page 4052 colofon | /nl/colofon.html | no |
| Main Menu | 6195 | 6192 | English version | pagina | page 4050 bio-english-version | /nl/bio/english-version.html | no |
| Main Menu | 6196 | 6194 | Contactgegevens | pagina | page 4051 contactgegevens | /nl/contact/contactgegevens.html | no |
| System | 5873 | - | q | folder | - | /nl/q/ | yes |
| System | 6040 | 5873 | Sitemap | module | module sitemap | /nl/q/sitemap.html | yes |
| System | 5872 | 5873 | Zoeken | module | module search | /nl/q/zoeken.html | yes |
| System | 5874 | 5873 | Nieuwsbrief | folder | - | /nl/q/nieuwsbrief/ | yes |
| System | 5875 | 5874 | Aanmelding bijna klaar | pagina | page 3849 aanmelding-bijna-klaar | /nl/q/nieuwsbrief/aanmelding-bijna-klaar.html | yes |
| System | 5876 | 5874 | Aanmelding voltooid | pagina | page 3850 aanmelding-voltooid | /nl/q/nieuwsbrief/aanmelding-voltooid.html | yes |

### Media (rows and files in /Users/hoeksms/Code/__cloudways/__migrate/nyhoff490/.lara/media/{module}/nl)

| Folder | Rows | Featured | Missing files | Files without row | Size on disk | Other entries in folder |
| --- | --- | --- | --- | --- | --- | --- |
| _temp | 0 | 0 | 0 | 0 | 0.0 MB | _remote, thumbnail |
| audio | 127 | 20 | 0 | 10 | 291.8 MB | - |
| docs | 0 | 0 | 0 | 4 | 1.3 MB | - |
| events | 0 | 0 | 0 | 0 | 0.0 MB | - |
| faces | 0 | 0 | 0 | 0 | 0.0 MB | - |
| gallery | 479 | 34 | 0 | 18 | 150.4 MB | - |
| images | 0 | 0 | 0 | 0 | 0.0 MB | 2015, Erwin Nyhoff - Fotograaf Stefan Kemper (2).jpg, POP-02196.jpg, mcith |
| metro | 0 | 0 | 0 | 3 | 1.5 MB | - |
| news | 81 | 66 | 0 | 3 | 19.8 MB | - |
| pages | 2 | 2 | 0 | 8 | 6.8 MB | - |
| portfolio | 0 | 0 | 0 | 0 | 0.0 MB | - |
| sliders | 7 | 6 | 0 | 10 | 4.1 MB | - |

### SEO and layout

| What | Rows | For an existing object | Without object |
| --- | --- | --- | --- |
| object_titles: news | 70 | 67 | 3 |
| object_titles: pages | 14 | 8 | 6 |
| menu_titles | 16 | 0 | 16 |
| layout layout=full width | 1 |  |  |
| layout layout=standard | 16 |  |  |

### Links in text (rewritten by rewrite-urls)

| Module | Links to pages (.html) | Links to media files | Images (/cms/media, /cms/image) | Absolute URLs to the site |
| --- | --- | --- | --- | --- |
| pages | 2 | 0 | 0 | 15 |
| news | 0 | 0 | 0 | 1 |

### Settings

| v4 key | Value | Published | v10 key |
| --- | --- | --- | --- |
| language_default | nl | yes | dropped: v10 language settings (lara_sys_languages) |
| display_default | 12 | yes | dropped: list length: v10 sets it per view (paginate) |
| password_autocomplete | on | yes | dropped: v10 admin login |
| standard_email | info@erwinnyhoff.nl | yes | company_email |
| google_analytics_code | UA-34821432-1 | yes | dropped: Universal Analytics (UA-…) stopped in 2023; v10 uses a GA4 ID |
| company_name | Erwin Nyhoff | yes | company_name |
| company_street |  | yes | company_street |
| company_street_nr |  | yes | company_street_nr |
| company_pcode |  | yes | company_pcode |
| company_city | Heeten | yes | company_city |
| company_country | Nederland | yes | company_country |
| company_telephone | 0031-(0)6-29504441 | yes | company_telephone |
| company_lat |  | yes | company_latitude |
| company_long |  | yes | company_longitude |
| google_maps_zoom | 14 | yes | google_maps_zoom |
| company_twitter | ErwinNyhoff | yes | company_twitter_account |
| company_twitter_widget_id |  | yes | - |
| company_facebook | pages/Erwin-Nyhoff/236336316431513 | yes | company_facebook_account |
| news_archive_split | 180 | yes | - |
| slider_interval | 6000 | yes | - |
| slider_animation_speed | 500 | yes | - |

### Users

| Id | Username | Name | Email | Group | Admin | Active | Last login |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | admin | Sybrand Hoeksma | sybrand.hoeksma@firmaq.nl | administrators | yes | yes | 2026-04-02 19:26:43 |
| 3 | webmaster | Erwin Nyhoff | info@erwinnyhoff.nl | webmasters | no | yes | 2026-11-14 13:22:56 |
| 4 | (deleted) | (deleted) | (deleted) | Deleted | no | no | 2014-05-07 11:19:37 |

### Other tables with rows (not imported)

| Table | Rows |
| --- | --- |
| next_nl_attachments | 3 |
| next_system_group2modules | 38 |
| next_system_languages | 4 |
| next_system_styles | 1 |
| next_system_styles_meta | 1 |
| next_system_templates | 19 |

### Findings (no v10 mapping, data to decide on, or inconsistent v4 data)

| # | Finding |
| --- | --- |
| 1 | Module 'metro' has 6 record(s) (6 published), not imported: home tiles with placeholder text, not shown by the template. |
| 2 | Module 'audio' has 21 record(s) (20 published) for the site type 'audio': build it in the site before the import. |
| 3 | Page 4035 'Home' (home) is published without text. |
| 4 | sliders: 2 slug(s) that are not plain slugs (capitals, spaces or other characters): 37 '-2', 40 '-1'. |
| 5 | gallery: 12 slug(s) that are not plain slugs (capitals, spaces or other characters): 50 '2012-05-28-ribs--blues-raalte-fotograaf-marco-van-rooijen', 53 '2012-03-17-odeon-zwolle-fotograaf-bmfoto-', 58 '2013-03-23--estrado-harderwijk-fotograaf-barbara-meihuizen', 59 '2013-9-28-in-the-footprints-of-springsteen-premiere-zwolle-', 60 '2014-11-22-theater-cascade-hia-fotograaf-mary-ann-struijk-poppictures-'. |
| 6 | news: 17 slug(s) that are not plain slugs (capitals, spaces or other characters): 58 'radio-m-utecht---aan-tafel-met-conny-kraaijeveld', 66 'artikel-op-brucespringsteen.nl', 74 'krantenartikel-bn-destem-', 81 'the-voice-of-holland---blind-audition-', 83 'rob-stenders---late-vermaak'. |
| 7 | audio: 21 slug(s) that are not plain slugs (capitals, spaces or other characters): 1 'erwin-nyhoff--the-prodigal-sons---wine-of-life', 2 'single-erwin-nyhoff---must-be-love', 3 'radio-m-utecht---aan-tafel-met-conny-kraaijeveld', 4 'erwin-nyhoff--the-prodigal-sons---you-still-think-covers--originals', 5 'erwin-nyhoff---nights-in-white-satin'. |
| 8 | events: slug 'theatershow-kings-of-rocknroll-10' is used by 9 records (135, 136, 137, 138, 139, 140, 141, 142, 143). |
| 9 | events: slug 'woodies-1' is used by 14 records (202, 203, 204, 205, 215, 216, 217, 259, 266, 267, 268, 269, 270, 271). |
| 10 | events: slug 'zwolle-1' is used by 6 records (435, 718, 855, 881, 902, 1012). |
| 11 | events: slug 'steenwijk-1' is used by 4 records (440, 676, 740, 1015). |
| 12 | events: slug 'gouda-1' is used by 3 records (447, 475, 503). |
| 13 | events: slug 'leeuwarden-1' is used by 2 records (448, 651). |
| 14 | events: slug 'assen-1' is used by 10 records (453, 576, 612, 643, 677, 733, 911, 929, 982, 993). |
| 15 | events: slug 'emmen-1' is used by 20 records (477, 478, 561, 573, 611, 661, 678, 703, 710, 728, 731, 741, 809, 821, 899, 915, 918, 926, 992, 1000). |
| 16 | events: slug 'stadskanaal-1' is used by 4 records (495, 660, 663, 738). |
| 17 | events: slug 'deventer-1' is used by 6 records (498, 596, 786, 876, 951, 971). |
| 18 | events: slug 'naaldwijk-1' is used by 2 records (502, 579). |
| 19 | events: slug 'spijkenisse-1' is used by 4 records (508, 590, 671, 790). |
| 20 | events: slug 'drachten-1' is used by 7 records (517, 570, 658, 685, 715, 726, 864). |
| 21 | events: slug 'roosendaal-1' is used by 5 records (567, 583, 655, 796, 970). |
| 22 | events: slug 'hoogeveen-1' is used by 5 records (578, 657, 869, 983, 1002). |
| 23 | events: slug 'raalte-1' is used by 3 records (581, 683, 878). |
| 24 | events: slug 'amstelveen-1' is used by 3 records (598, 654, 725). |
| 25 | events: slug 'diverse-plaatsen-nederland-10' is used by 10 records (624, 625, 626, 627, 628, 629, 630, 631, 632, 633). |
| 26 | events: slug 'waalwijk-1' is used by 3 records (670, 794, 874). |
| 27 | events: slug 'hardenberg-1' is used by 2 records (690, 928). |
| 28 | events: slug 'sneek-1' is used by 3 records (693, 732, 1007). |
| 29 | events: slug 'hengelo-10' is used by 9 records (705, 708, 727, 735, 774, 815, 909, 916, 922). |
| 30 | events: slug 'schoonhoven-10' is used by 11 records (752, 753, 754, 755, 756, 757, 758, 759, 760, 761, 762). |
| 31 | events: slug 'hoogezand-1' is used by 2 records (789, 870). |
| 32 | events: slug 'kampen-10' is used by 14 records (832, 833, 834, 835, 836, 837, 838, 839, 840, 841, 842, 843, 1013, 1016). |
| 33 | events: slug 'ommen-10' is used by 5 records (853, 884, 941, 984, 995). |
| 34 | events: slug 'oldenzaal-10' is used by 4 records (905, 987, 996, 1014). |
| 35 | events: slug 'groningen-1' is used by 2 records (927, 1006). |
| 36 | events: 10 slug(s) that are not plain slugs (capitals, spaces or other characters): 157 'paradiso---bruce', 158 'woodies-festival-', 161 'the-sunday-gig-', 342 'dalfsen--hometown', 343 'dalfsen--hometown-2'. |
| 37 | video: 11 slug(s) that are not plain slugs (capitals, spaces or other characters): 16 'erwin-nyhoff-en-danny-vera---born-to-run-intro-vi-uitgezonden-op-30-9-2013-', 18 'erwin-nyhoff---in-the-footprints-of-springsteen---promo-video-theatertour', 25 'radio-538-erwin-nyhoff---the-river', 30 'lonely-rider--live-at-rob-stenders-late-vermaak', 38 'erwin-nyhoff---that-s-allright-mama---omroep-max---2023'. |
| 38 | Menu item 5875 'Aanmelding bijna klaar' is published but links page 3849, which is missing or unpublished. |
| 39 | Menu item 5876 'Aanmelding voltooid' is published but links page 3850, which is missing or unpublished. |
| 40 | SEO rows (object_titles) for news records that do not exist: object id(s) 55, 56, 94 (left out). |
| 41 | SEO rows (object_titles) for pages records that do not exist: object id(s) 4039, 4045, 4036, 4046, 4047, 4053 (left out). |
| 42 | Setting 'news_archive_split' (Archiefdatum) has a value but no v10 mapping. |
| 43 | Setting 'slider_interval' (Slider Interval) has a value but no v10 mapping. |
| 44 | Setting 'slider_animation_speed' (Slider Animation Speed) has a value but no v10 mapping. |
| 45 | 3 v4 user(s): decide which get a v10 account (v4 passwords cannot be carried over). |

45 finding(s): see the last section.

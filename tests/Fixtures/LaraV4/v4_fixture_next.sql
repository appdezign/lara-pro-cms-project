-- CMS v4 fixture for the lara:v4:* tests, older schema (prefix next_).
-- Schema: the tables of erwinnyhoff.nl (2026-12-10, no data): DBPREFIX next_, no widget/app/
-- slug_lock, cat_text, image_alt/image_title or sortincat columns, obj2layout (layout id) with
-- system_layouts. Rows: the made-up rows of v4_fixture.sql without the missing columns (generated),
-- then rows for the modules this schema's site adds (events, audio with attachments, metro).

SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE `next_nl_attachments` (
  `att_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `att_module_id` bigint(20) NOT NULL DEFAULT '0',
  `att_object_id` bigint(20) NOT NULL DEFAULT '0',
  `att_media_id` bigint(20) NOT NULL,
  PRIMARY KEY (`att_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE `next_nl_audio` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_audio_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `release_date` date NOT NULL,
  `additional_info` text NOT NULL,
  `itunes_link` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_categories` (
  `cat_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `parent_id` bigint(20) NOT NULL DEFAULT '0',
  `cat_name` text NOT NULL,
  `cat_slug` text NOT NULL,
  `sort` bigint(20) NOT NULL,
  `publish` tinyint(1) NOT NULL,
  PRIMARY KEY (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `next_nl_docs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_docs_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `show_in_widget` tinyint(1) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_events` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_events_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `startdate` date NOT NULL,
  `starttime` time NOT NULL,
  `enddate` date NOT NULL,
  `endtime` time NOT NULL,
  `location` text NOT NULL,
  `location_address` text NOT NULL,
  `location_info` text NOT NULL,
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_faces` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_faces_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `voornaam` text NOT NULL,
  `tussenvoegsel` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_faq` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_faq_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `customfield` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_gallery` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_gallery_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `sortalbum` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_links` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_links_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_media` (
  `media_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `image` text NOT NULL,
  `filetype` varchar(10) NOT NULL,
  `caption` text NOT NULL,
  `featured` tinyint(1) NOT NULL,
  `media_date` datetime NOT NULL,
  PRIMARY KEY (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_menu` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned NOT NULL DEFAULT '0',
  `itemid_old` varchar(8) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `slug` text NOT NULL,
  `url` text NOT NULL,
  `full_url` text NOT NULL,
  `class` text NOT NULL,
  `mega` tinyint(1) NOT NULL,
  `module_id` bigint(20) DEFAULT NULL,
  `template_id` bigint(20) DEFAULT NULL,
  `object_id` bigint(20) DEFAULT NULL,
  `position` bigint(20) unsigned NOT NULL DEFAULT '0',
  `group_id` bigint(20) unsigned NOT NULL DEFAULT '1',
  `publish` tinyint(1) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE `next_nl_menu_group` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE `next_nl_menu_titles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `menu_id` bigint(20) NOT NULL DEFAULT '0',
  `title_tag` varchar(255) NOT NULL,
  `meta_description` varchar(160) NOT NULL,
  `meta_keywords` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_metro` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_metro_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `widget_title` text NOT NULL,
  `widget_subtitle` text NOT NULL,
  `widget_title_pos` text NOT NULL,
  `widget_text` text NOT NULL,
  `link_text` text NOT NULL,
  `link_url` text NOT NULL,
  `link_pos` text NOT NULL,
  `widget_title_style` text NOT NULL,
  `widget_link_style` text NOT NULL,
  `widget_bg_color` text NOT NULL,
  `widget_txt_color` text NOT NULL,
  `widget_bg_trans` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_news` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_news_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `location` text NOT NULL,
  `news_source` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_newsletters` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_newsletters_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `customfield` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_obj2cat` (
  `o2c_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `cat_id` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`o2c_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_obj2layout` (
  `o2l_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `layout_id` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`o2l_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_object_titles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `title_tag` varchar(255) NOT NULL,
  `meta_description` varchar(160) NOT NULL,
  `meta_keywords` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_pages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_portfolio` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_portfolio_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_seo` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_seo_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `customfield` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_sliders` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_sliders_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `slider_content` text NOT NULL,
  `url` text NOT NULL,
  `shorttext` text NOT NULL,
  `slider_caption` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_upload` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `sessionkey` text NOT NULL,
  `user_id` bigint(20) NOT NULL DEFAULT '0',
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `image` text NOT NULL,
  `object_date` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_video` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_video_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `ytcode` varchar(255) NOT NULL,
  `vmcode` varchar(255) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_widgets` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_widgets_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `area` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_group2modules` (
  `g2m_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `group_id` bigint(20) NOT NULL DEFAULT '0',
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`g2m_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_languages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `language` varchar(50) NOT NULL DEFAULT '',
  `language_code` char(2) NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `default_lang` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_layouts` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `layout_name` varchar(255) NOT NULL DEFAULT '',
  `use_full_width` tinyint(1) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `next_system_modules` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(255) NOT NULL DEFAULT '',
  `friendly_name` varchar(255) NOT NULL,
  `module_type` text NOT NULL,
  `licence` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `next_system_settings` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_title` varchar(255) NOT NULL,
  `friendly_name` varchar(255) NOT NULL,
  `object_value` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_styles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_title` varchar(255) NOT NULL,
  `friendly_name` varchar(255) NOT NULL,
  `object_value` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_styles_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `colortype` varchar(255) NOT NULL,
  `bg_color` varchar(255) NOT NULL,
  `bg_color1` varchar(255) NOT NULL,
  `bg_color2` varchar(255) NOT NULL,
  `text_color` varchar(255) NOT NULL,
  `border_top_style` text NOT NULL,
  `border_top_width` text NOT NULL,
  `border_top_color` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_system_templates` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `template_filename` varchar(255) NOT NULL DEFAULT '',
  `friendly_name` varchar(255) NOT NULL DEFAULT '',
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `module_default_template` tinyint(1) NOT NULL DEFAULT '0',
  `use_full_width` tinyint(1) NOT NULL DEFAULT '0',
  `isdefault` tinyint(1) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `next_system_usergroups` (
  `group_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `group_name` text NOT NULL,
  `sort` bigint(20) NOT NULL,
  PRIMARY KEY (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `next_system_users` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usergroup` bigint(20) NOT NULL,
  `username` varchar(50) NOT NULL DEFAULT '',
  `password` varchar(50) NOT NULL DEFAULT '',
  `fullname` varchar(255) NOT NULL DEFAULT '',
  `userbio` text NOT NULL,
  `email` varchar(255) NOT NULL DEFAULT '',
  `isadmin` tinyint(1) NOT NULL,
  `isactive` tinyint(1) NOT NULL,
  `loggedin` tinyint(1) unsigned NOT NULL DEFAULT '0',
  `lastlogin` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `user_lock` varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;

-- Rows: as v4_fixture.sql (see its cases).

INSERT INTO `next_system_modules` (`id`, `module_name`, `friendly_name`, `module_type`, `licence`) VALUES
(1, 'pages', 'Pagina', 'content', 1),
(2, 'menu_editor', 'Menu', 'system', 1),
(3, 'news', 'Nieuws', 'content', 1),
(4, 'newsletter', 'Nieuwsbrieven', 'system', 1),
(5, 'links', 'Links', 'content', 1),
(6, 'portfolio', 'Portfolio', 'content', 1),
(7, 'docs', 'Documenten', 'content', 1),
(8, 'faq', 'Faq', 'content', 1),
(9, 'video', 'Video', 'content', 1),
(11, 'seo', 'SEO', 'system', 1),
(12, 'users', 'Gebruikers', 'system', 1),
(13, 'maps', 'Maps', 'system', 1),
(14, 'contactform', 'Contactformulier', 'content', 1),
(15, 'sitemap', 'Sitemap', 'system', 1),
(17, 'team', 'Team', 'content', 1),
(18, 'gallery', 'Foto-album', 'content', 1),
(19, 'events', 'Agenda', 'content', 1),
(20, 'sliders', 'Sliders', 'system', 1),
(21, 'widgets', 'Blokken', 'system', 1),
(22, 'settings', 'Instellingen', 'system', 1),
(25, 'search', 'Zoeken', 'content', 1),
(26, '404', '404', 'content', 1),
(27, 'mailchimp', 'Nieuwsbrieven', 'content', 1),
(28, 'audio', 'Audio', 'content', 1),
(40, 'facebook', 'facebook', 'system', 1),
(41, 'product', 'Product', 'content', 1),
(42, 'places', 'places', 'content', 1),
(43, 'language', 'language', 'system', 1),(44, 'quoteform', 'Offerteformulier', 'content', 1);

INSERT INTO `next_system_templates` (`id`, `template_filename`, `friendly_name`, `module_id`, `module_default_template`, `use_full_width`, `isdefault`, `publish`) VALUES
(101, 'pages.tpl', 'pages', 1, 1, 0, 1, 1),
(110, 'sitemap.tpl', 'sitemap', 15, 0, 0, 0, 0),
(133, 'gallery.tpl', 'gallery', 18, 1, 1, 0, 1),
(137, 'contactform.tpl', 'contactform', 14, 1, 1, 0, 1),
(141, 'video.tpl', 'video', 9, 1, 0, 0, 1),
(147, 'search.tpl', 'search', 25, 1, 0, 0, 0);

INSERT INTO `next_system_languages` (`id`, `language`, `language_code`, `active`, `default_lang`) VALUES
(1, 'Nederlands', 'nl', 1, 1),
(2, 'English', 'en', 0, 0);

INSERT INTO `next_system_usergroups` (`group_id`, `group_name`, `sort`) VALUES
(1, 'Beheerders', 1),
(2, 'Redactie', 2);

INSERT INTO `next_system_users` (`id`, `usergroup`, `username`, `password`, `fullname`, `email`, `isadmin`, `isactive`, `loggedin`, `lastlogin`, `user_lock`) VALUES
(1, 1, 'webmaster', 'x', 'Web Master', 'webmaster@example.test', 1, 1, 0, '2026-01-02 10:00:00', ''),
(2, 2, 'redactie', 'x', 'Re Dactie', 'redactie@example.test', 0, 1, 0, '2026-10-01 09:00:00', ''),
(3, 2, 'oud', 'x', 'Oud Account', '', 0, 0, 0, '0000-00-00 00:00:00', '');

INSERT INTO `next_system_settings` (`id`, `object_title`, `friendly_name`, `object_value`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(1, 'display_default', 'Standaard aantal regels in overzicht', '12', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 102, 1, ''),
(2, 'google_analytics_code', 'Google Analytics code', 'UA-00000000-1', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 201, 1, ''),
(3, 'company_name', 'Bedrijfsnaam', 'Fixture Fotografie', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 301, 1, ''),
(4, 'company_street', 'Bedrijf straatnaam', 'Teststraat', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 302, 1, ''),
(5, 'company_street_nr', 'Bedrijf huisnummer', '1', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 303, 1, ''),
(6, 'company_lat', 'Bedrijf latitude', '52.1', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 308, 1, ''),
(7, 'company_long', 'Bedrijf longitude', '5.1', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 309, 1, ''),
(8, 'standard_email', 'Standaard emailadres (voor formulieren)', 'info@example.test', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 104, 1, ''),
(9, 'company_twitter', 'Bedrijf Twitter account', '', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 321, 1, ''),
(10, 'company_fax', 'Bedrijf fax', '000-0000000', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 322, 1, ''),
(11, 'company_city', 'Bedrijf plaatsnaam', 'Niet gepubliceerd', '2014-01-01 00:00:00', '2014-01-01 00:00:00', 305, 0, '');

-- dropped (not in this schema): widget, app, slug_lock
INSERT INTO `next_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(4, 1, 'welkom-bij-fixture', 'Welkom', '', '<p>Welkom. Zie <a href="/nl/contact.html">contact</a> en <a href="https://www.example-site.test/nl/portfolio/album-nieuwste-eerst.html">een album</a>.</p><p><img src="/cms/media/pages/nl/9101_kantoor.jpg" alt="Kantoor"></p>', '2017-01-01 10:00:00', '2017-09-19 11:53:27', 0, 1, ''),
(43, 1, 'contactgegevens', 'Contactgegevens', '', '<p>Teststraat 1</p>', '2017-01-01 10:00:00', '2017-09-25 08:40:29', 0, 1, ''),
(51, 1, 'album-nieuwste-eerst', 'Album nieuwste eerst', '', '', '2017-12-03 17:22:27', '2017-12-03 17:22:27', 0, 1, ''),
(60, 1, 'concept', 'Concept', '', '<p>Nog niet klaar</p>', '2018-01-01 10:00:00', '2018-01-01 10:00:00', 0, 0, ''),
(61, 1, 'colofon', 'Colofon', '', '<p>Ontwerp en bouw.</p>', '2018-02-01 10:00:00', '2018-02-01 10:00:00', 0, 1, '');

-- dropped (not in this schema): widget, app, slug_lock
INSERT INTO `next_nl_gallery` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(101, 1, 'album-nieuwste-eerst', 'Album nieuwste eerst', '', '', '2025-03-01 10:00:00', '2025-03-01 10:05:00', 0, 1, ''),
(102, 1, 'album-oudste-eerst', 'Album oudste eerst', '', '', '2024-06-15 14:30:00', '2024-06-15 14:30:00', 0, 1, ''),
(103, 1, 'verborgen-album', 'Verborgen album', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0, 0, '');

INSERT INTO `next_nl_gallery_meta` (`meta_id`, `object_id`, `sortalbum`) VALUES
(101, 101, 'DESC'),
(102, 102, 'ASC'),
(103, 103, 'DESC');

-- dropped (not in this schema): widget, app, slug_lock
INSERT INTO `next_nl_sliders` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(31, 1, 'stadion', 'Stadion', '', '', '2017-04-01 10:00:00', '2017-04-01 10:00:00', 1, 1, ''),
(32, 1, 'oude-slider', 'Oude slider', '', '', '2017-04-02 10:00:00', '2017-04-02 10:00:00', 2, 0, '');

INSERT INTO `next_nl_sliders_meta` (`meta_id`, `object_id`, `slider_content`, `url`, `shorttext`, `slider_caption`) VALUES
(31, 31, 'image_content', '', 'Het stadion', 'Een mooi stadion'),
(32, 32, 'image_content', '', '', '');

-- dropped (not in this schema): widget, app, slug_lock
INSERT INTO `next_nl_widgets` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(19, 1, 'lorem-ipsum-dolor-1', 'Lorem ipsum dolor 1', '', '<p>Lorem ipsum dolor sit amet.</p>', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 1, 1, '');

-- dropped (not in this schema): url, url_title
INSERT INTO `next_nl_widgets_meta` (`meta_id`, `object_id`, `area`) VALUES
(19, 19, 'home1');

-- dropped (not in this schema): cat_text
INSERT INTO `next_nl_categories` (`cat_id`, `module_id`, `parent_id`, `cat_name`, `cat_slug`, `sort`, `publish`) VALUES
(463, 20, 0, 'home', 'home', 1, 1),
(487, 20, 0, 'page-title', 'page-title', 3, 1),
(489, 7, 0, 'Algemeen', 'algemeen', 10, 1),
(603, 18, 0, 'Home', 'home', 5, 1),
(604, 18, 0, 'Reportages', 'reportages-2', 0, 1),
(605, 18, 0, 'Sport', 'sport', 60, 1),
(606, 18, 0, 'Test', 'test', 90, 1);

-- dropped (not in this schema): sortincat
INSERT INTO `next_nl_obj2cat` (`o2c_id`, `module_id`, `object_id`, `cat_id`) VALUES
(1, 18, 101, 604),
(2, 18, 101, 605),
(3, 18, 102, 603),
(4, 18, 102, 604),
(5, 18, 103, 605),
(6, 18, 101, 463),
(7, 20, 31, 463),
(8, 20, 32, 487);

-- dropped (not in this schema): image_alt, image_title
INSERT INTO `next_nl_media` (`media_id`, `module_id`, `object_id`, `image`, `filetype`, `caption`, `featured`, `media_date`) VALUES
(9001, 18, 101, '9001_eerste.jpg', 'img', 'eerste', 1, '2025-03-01 10:01:00'),
(9002, 18, 101, '9002_tweede.jpg', 'img', 'Tweede foto, met tekst', 0, '2025-03-01 10:01:00'),
(9003, 18, 101, '9003_derde.jpg', 'img', 'derde', 0, '2025-03-01 10:01:00'),
(9004, 18, 102, '9004_vierde.jpg', 'img', 'vierde', 0, '2024-06-15 14:31:00'),
(9005, 18, 102, '9005_vijfde.jpg', 'img', 'vijfde', 1, '2024-06-15 14:31:00'),
(9006, 18, 103, '9006_weg.jpg', 'img', 'weg', 1, '2023-01-01 10:00:00'),
(9101, 1, 4, '9101_kantoor.jpg', 'img', 'kantoor', 1, '2017-01-01 10:00:00'),
(9201, 20, 31, '9201_1.jpg', 'img', '1', 1, '2017-04-01 10:00:00'),
(9202, 20, 32, '9202_1.jpg', 'img', '1', 1, '2017-04-02 10:00:00');

INSERT INTO `next_nl_menu_group` (`id`, `title`, `user_lock`) VALUES
(1, 'Main Menu', ''),
(2, 'System', '');

INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(5872, 5873, '', 'Zoeken', '', 'zoeken', '/nl/q/zoeken.html', 'module', 0, 25, 147, 0, 2, 2, 1),
(5873, 0, '', 'q', '', 'q', '/nl/q/', 'folder', 0, 0, 0, 0, 1, 2, 1),
(6046, 0, '01.00.00', 'Home', '', 'home', '/nl/home.html', 'pagina', 0, 1, 101, 4, 1, 1, 1),
(6238, 0, '', 'Contact', '', 'contact', '/nl/contact.html', 'module', 0, 14, 137, 0, 4, 1, 1),
(6242, 6238, '', 'Contactgegevens', '', 'contactgegevens', '/nl/contact/contactgegevens.html', 'pagina', 0, 1, 101, 43, 1, 1, 0),
(6250, 0, '', 'Portfolio', '', 'portfolio', '/nl/portfolio.html', 'module', 0, 18, 133, 0, 2, 1, 1),
(6252, 0, '', 'Video', '', 'video', '/nl/video.html', 'module', 0, 9, 141, 0, 5, 1, 0),
(6254, 6250, '', 'Album nieuwste eerst', '', 'album-nieuwste-eerst', '/nl/portfolio/album-nieuwste-eerst.html', 'pagina', 0, 1, 101, 51, 1, 1, 0),
(6260, 0, '', 'Colofon', '', 'colofon', '/nl/colofon.html', 'pagina', 0, 1, 101, 61, 6, 1, 0);

INSERT INTO `next_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(1, 6250, 'Portfolio', 'Albums van Fixture Fotografie', 'albums, foto');

INSERT INTO `next_nl_object_titles` (`id`, `module_id`, `object_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(1, 1, 4, 'Welkom bij Fixture', 'Fixture Fotografie, fotograaf voor tests.', 'fixture, fotograaf'),
(2, 1, 99, 'Andere site', 'Een rij van een andere site.', ''),
(3, 18, 101, 'Album nieuwste eerst | Fixture', 'Het nieuwste album.', '');

INSERT INTO `next_system_layouts` (`id`, `layout_name`, `use_full_width`, `publish`) VALUES
(101, 'standard', 0, 1),(102, 'full width', 1, 1);

INSERT INTO `next_nl_obj2layout` (`o2l_id`, `module_id`, `object_id`, `layout_id`) VALUES
(1, 1, 4, 102);

-- Rows for the modules of the older schema's site (erwinnyhoff.nl), made up. Cases: events that
-- reuse a slug (two on the same date), an unpublished event with a zero end date; a release with
-- a cover and tracks whose caption order differs from their id order, an unpublished release whose
-- track a news item attaches (att_media_id); a news text linking a file in the site root (a press kit).

INSERT INTO `next_nl_events` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(201, 1, 'emmen-1', 'Emmen', '', '', '2015-04-01 10:00:00', '2015-04-01 10:00:00', 0, 1, ''),
(202, 1, 'emmen-1', 'Emmen', 'Eerste regel.\r\n\r\nTweede   regel', '', '2026-11-01 10:00:00', '2026-11-01 10:00:00', 0, 1, ''),
(203, 1, 'emmen-1', 'Emmen', '', '', '2026-11-02 10:00:00', '2026-11-02 10:00:00', 0, 1, ''),
(204, 1, 'zwolle', 'Zwolle', '', '', '2016-01-01 10:00:00', '2016-01-01 10:00:00', 0, 0, '');

INSERT INTO `next_nl_events_meta` (`meta_id`, `object_id`, `startdate`, `starttime`, `enddate`, `endtime`, `location`, `location_address`, `location_info`, `url`) VALUES
(201, 201, '2015-05-13', '20:00:00', '2015-05-13', '00:00:00', 'Emmen', '<p>Theater Emmen<br />Hoofdstraat 1</p>', '', 'https://tickets.example.test/1'),
(202, 202, '2099-03-01', '20:30:00', '2099-03-01', '00:00:00', 'Emmen', '<p>Theater Emmen</p>', '', ''),
(203, 203, '2099-03-01', '14:00:00', '2099-03-01', '00:00:00', 'Emmen', '<p>Matinee</p>', 'Uitverkocht', 'https://tickets.example.test/3'),
(204, 204, '2016-02-01', '20:00:00', '0000-00-00', '00:00:00', 'Zwolle', '', '', '');

INSERT INTO `next_nl_audio` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(1, 1, 'band---album', 'Band - Album', '', '', '2015-04-28 14:18:55', '2015-04-28 14:18:55', 120, 1, ''),
(3, 1, 'radio-interview', 'Radio interview', '', '', '2015-05-01 10:00:00', '2015-05-01 10:00:00', 110, 0, '');

INSERT INTO `next_nl_audio_meta` (`meta_id`, `object_id`, `release_date`, `additional_info`, `itunes_link`) VALUES
(1, 1, '2012-02-01', '<p>Band: vocals, guitar</p>', 'https://itunes.example.test/album'),
(3, 3, '2013-10-28', '', '');

INSERT INTO `next_nl_media` (`media_id`, `module_id`, `object_id`, `image`, `filetype`, `caption`, `featured`, `media_date`) VALUES
(9301, 28, 1, '9301_cover.jpg', 'img', 'cover', 1, '2015-04-28 14:20:00'),
(9302, 28, 1, '9302_02-second.mp3', 'doc', '02 - Second', 0, '2015-04-28 14:21:00'),
(9303, 28, 1, '9303_01-first.mp3', 'doc', '01 - First', 0, '2015-04-28 14:22:00'),
(9304, 28, 1, '9304_10-tenth.mp3', 'doc', '10 - Tenth', 0, '2015-04-28 14:23:00'),
(9305, 28, 3, '9305_interview.mp3', 'doc', 'Interview live', 0, '2015-05-01 10:00:00');

INSERT INTO `next_nl_news` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(57, 1, 'op-de-radio', 'Op de radio', '<p>Kort <em>nieuws</em></p>', '<p>Te horen op de radio. <a href="https://www.example-site.test/downloads/pers/kit.zip">Persmap</a></p>', '2015-05-02 10:00:00', '2015-05-02 10:00:00', 0, 1, '');

INSERT INTO `next_nl_news_meta` (`meta_id`, `object_id`, `location`, `news_source`) VALUES
(57, 57, '', '');

INSERT INTO `next_nl_attachments` (`att_id`, `module_id`, `object_id`, `att_module_id`, `att_object_id`, `att_media_id`) VALUES
(1, 3, 57, 28, 3, 9305);

-- A published audio item: releases have no tags, so v10 detail URLs have no .html (a redirect
-- for every record).
INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6270, 0, '', 'Audio', '', 'audio', '/nl/audio.html', 'module', 0, 28, 141, 0, 7, 1, 1);

-- The home slider category without a slug (erwinnyhoff.nl category 473): the tag gets the slug of its name.
UPDATE `next_nl_categories` SET `cat_slug` = '' WHERE `cat_id` = 463;

-- A slider photo that is not flagged featured (erwinnyhoff.nl slider 42): v4's slider shows it anyway.
UPDATE `next_nl_media` SET `featured` = '0' WHERE `media_id` = 9202;

-- autobedrijfvandermeulen.nl (as v4_fixture.sql): an as_page module item, a widget (this schema
-- has no widget link), a link record and attachments without a file.
INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6262, 0, '', 'Occasions', '', 'occasions', '/nl/occasions.html', 'module', 0, 41, 154, 0, 8, 1, 1);

INSERT INTO `next_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(2, 6262, 'Occasion aanschaffen', 'Occasions van Fixture', 'occasion');

-- hagelbestendigdak.com: an unpublished module item of the quote form (a form type the site
-- builds, V4Map kind site-form), linked from the hero; v4-site.php keeps it hidden
INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6264, 0, '', 'Offerte', '', 'offerte', '/nl/offerte.html', 'module', 0, 44, 152, 0, 9, 1, 0);

INSERT INTO `next_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(3, 6264, 'Offerte', 'Vraag een offerte aan bij Fixture', 'offerte');

INSERT INTO `next_nl_widgets` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(20, 1, 'openingstijden', 'Openingstijden', '', '<p>Maandag tot vrijdag.</p>', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 2, 1, '');

INSERT INTO `next_nl_widgets_meta` (`meta_id`, `object_id`, `area`) VALUES
(20, 20, 'home2');

INSERT INTO `next_nl_links` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(1, 1, 'rijksdienst-voor-het-wegverkeer', 'Rijksdienst voor het wegverkeer', '', '', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 1, 1, '');

INSERT INTO `next_nl_links_meta` (`meta_id`, `object_id`, `url`) VALUES
(1, 1, 'https://www.rdw.nl/');

INSERT INTO `next_nl_attachments` (`att_id`, `module_id`, `object_id`, `att_module_id`, `att_object_id`, `att_media_id`) VALUES
(11, 1, 4, 5, 1, NULL),
(12, 1, 4, 1, 43, NULL),
(13, 1, 61, 1, 4, NULL),
(14, 1, 4, 18, 101, NULL),
(15, 1, 51, 5, 1, NULL),
-- swvzofriesland.nl: att_module_id 99 attaches a menu item by its template (137, the contact form)
(16, 1, 61, 99, 137, NULL);

-- swvzofriesland.nl (as v4_fixture.sql): an unpublished text page imported as a widget.
INSERT INTO `next_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(62, 1, 'intro-vacatures', 'Intro vacatures', '', '<p>Werken bij Fixture.</p>', '2019-01-01 10:00:00', '2019-01-02 10:00:00', 0, 0, '');

-- swvzofriesland.nl, made up: team members (demo teams: first name, infix, role from the lead,
-- workdays), a vacancy, a pilot with a PDF, school boards with a logo and their locations (two with
-- the same name, one of an unpublished board, one of a board that does not exist), and the school
-- holidays as an event type (v4-site.php meta_tags).
INSERT INTO `next_system_modules` (`id`, `module_name`, `friendly_name`, `module_type`, `licence`) VALUES
(31, 'jobs', 'Jobs', 'content', 1),
(33, 'school', 'School', 'content', 1),
(34, 'schoolloc', 'schoolloc', 'content', 1),
(36, 'innov', 'Innovatie', 'content', 1);

CREATE TABLE `next_nl_team` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT, `object_user` bigint(20) NOT NULL DEFAULT '0', `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL, `object_lead` longtext NOT NULL, `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00', `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0', `publish` tinyint(1) NOT NULL DEFAULT '0', `user_lock` varchar(255) NOT NULL, PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `next_nl_team_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT, `object_id` bigint(20) NOT NULL DEFAULT '0', `voornaam` text NOT NULL,
  `tussenvoegsel` text NOT NULL, `email` text NOT NULL, `workdays_mo` tinyint(1) NOT NULL DEFAULT '0', `workdays_tu` tinyint(1) NOT NULL DEFAULT '0',
  `workdays_we` tinyint(1) NOT NULL DEFAULT '0', `workdays_th` tinyint(1) NOT NULL DEFAULT '0', `workdays_fr` tinyint(1) NOT NULL DEFAULT '0', PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
INSERT INTO `next_nl_team` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(301, 1, 'boven-', 'Boven', 'Directeur', '', '2016-01-01 10:00:00', '2016-01-01 10:00:00', 2, 1, ''),
(302, 1, 'molen', 'Molen', 'Beleidsmedewerker\nKwaliteit', '', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 1, 1, '');
INSERT INTO `next_nl_team_meta` (`meta_id`, `object_id`, `voornaam`, `tussenvoegsel`, `email`, `workdays_mo`, `workdays_tu`, `workdays_we`, `workdays_th`, `workdays_fr`) VALUES
(301, 301, 'Jan', '', 'jan@example.test', 1, 1, 0, 1, 0),
(302, 302, 'Joëlle', 'van der', 'joelle@example.test', 0, 0, 0, 0, 0);

CREATE TABLE `next_nl_jobs` LIKE `next_nl_team`;
CREATE TABLE `next_nl_jobs_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT, `object_id` bigint(20) NOT NULL DEFAULT '0', `enddate` date NOT NULL,
  `job_fte` text NOT NULL, `job_location` text NOT NULL, `contact_email` text NOT NULL, `contact_name` text NOT NULL, PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
INSERT INTO `next_nl_jobs` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(401, 1, 'docent', 'Docent', '', '<p>Een vacature.</p>', '2025-12-01 10:00:00', '2025-12-01 10:00:00', 0, 0, '');
INSERT INTO `next_nl_jobs_meta` (`meta_id`, `object_id`, `enddate`, `job_fte`, `job_location`, `contact_email`, `contact_name`) VALUES
(401, 401, '2026-01-07', '0,4 FTE', 'Drachten', 'p@example.test', 'P. de Vries');

CREATE TABLE `next_nl_innov` LIKE `next_nl_team`;
CREATE TABLE `next_nl_innov_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT, `object_id` bigint(20) NOT NULL DEFAULT '0', `school` text NOT NULL, PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
INSERT INTO `next_nl_innov` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(501, 1, 'check-in-check-out', 'Check in check out', '', '', '2020-03-19 16:05:11', '2020-03-19 16:05:11', 3, 1, '');
INSERT INTO `next_nl_innov_meta` (`meta_id`, `object_id`, `school`) VALUES
(501, 501, 'Fixture College');

CREATE TABLE `next_nl_school` LIKE `next_nl_team`;
CREATE TABLE `next_nl_school_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT, `object_id` bigint(20) NOT NULL DEFAULT '0', `email` text NOT NULL, `url` text NOT NULL, PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
INSERT INTO `next_nl_school` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(601, 1, 'terra', 'Terra', '', '', '2018-01-01 10:00:00', '2021-08-31 10:07:18', 0, 1, ''),
(602, 1, 'oud-bestuur', 'Oud bestuur', '', '', '2018-01-01 10:00:00', '2018-01-01 10:00:00', 1, 0, '');
INSERT INTO `next_nl_school_meta` (`meta_id`, `object_id`, `email`, `url`) VALUES
(601, 601, '', 'https://www.terra.test/'),
(602, 602, '', '');

CREATE TABLE `next_nl_school_location` (
  `loc_id` bigint(20) NOT NULL AUTO_INCREMENT, `object_id` bigint(20) NOT NULL DEFAULT '0', `loc_name` text NOT NULL, `address` text NOT NULL,
  `pcode` text NOT NULL, `city` text NOT NULL, `country` text NOT NULL, `latitude` text NOT NULL, `longitude` text NOT NULL,
  `lat_long_type` tinyint(1) NOT NULL DEFAULT '0', `email` text NOT NULL, `url` text NOT NULL, `description` text NOT NULL,
  `schooltype` text NOT NULL, `publish` tinyint(1) NOT NULL DEFAULT '0', PRIMARY KEY (`loc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
INSERT INTO `next_nl_school_location` (`loc_id`, `object_id`, `loc_name`, `address`, `pcode`, `city`, `country`, `latitude`, `longitude`, `lat_long_type`, `email`, `url`, `description`, `schooltype`, `publish`) VALUES
(7001, 601, 'Terra Wolvega', 'Paulus Potterstraat 33', '8471VM', 'Wolvega', 'Nederland', '52.8700611', '5.9879222', 2, '', '', '', 'VO', 1),
(7002, 601, 'Terra Wolvega', 'Stationsweg 1', '8471AA', 'Wolvega', 'Nederland', '52.87', '5.98', 2, 'info@terra.test', 'https://wolvega.terra.test/', '<p>Praktijk</p>', 'VSO', 1),
(7003, 602, 'Oude school', 'Dorpsstraat 1', '9200AA', 'Drachten', 'Nederland', '53.1', '6.1', 2, '', '', '', '', 1),
(7004, 999, 'Wees', 'Weg 1', '9200AB', 'Drachten', 'Nederland', '', '', 2, '', '', '', 'Bestuur', 0);

INSERT INTO `next_nl_media` (`media_id`, `module_id`, `object_id`, `image`, `filetype`, `caption`, `featured`, `media_date`) VALUES
(9401, 36, 501, '9401_check-in.pdf', 'doc', 'Check in check out', 0, '2020-03-19 16:06:00'),
(9402, 33, 601, '9402_terra.png', 'img', 'terra', 1, '2021-08-31 10:07:00');

INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6280, 0, '', 'Scholen & besturen', '', 'scholen-besturen', '/nl/scholen-besturen.html', 'module', 0, 33, 0, 0, 10, 1, 1);

ALTER TABLE `next_nl_events_meta` ADD `event_type` varchar(64) NOT NULL DEFAULT 'event';
UPDATE `next_nl_events_meta` SET `event_type` = 'vacation' WHERE `object_id` = 204;

-- swvzofriesland.nl (as v4_fixture.sql): the intro of a list.
INSERT INTO `next_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
(63, 1, 'intro-albums', 'Intro albums', '', '<p>Onze albums.</p>', '2019-01-01 10:00:00', '2019-01-02 10:00:00', 0, 1, '');

-- swvzofriesland.nl: an unpublished folder of text pages the template includes; with its only
-- page imported as a widget, the folder is left out.
INSERT INTO `next_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6290, 0, '', 'Tekstblokken', '', 'tekstblokken', '/nl/tekstblokken/', 'folder', 0, 0, 0, 0, 20, 1, 0),
(6291, 6290, '', 'Intro vacatures', '', 'intro-vacatures', '/nl/tekstblokken/intro-vacatures.html', 'pagina', 0, 0, 0, 62, 1, 1, 0);

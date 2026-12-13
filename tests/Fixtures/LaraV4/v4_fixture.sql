-- CMS v4.9 fixture for the lara:v4:* tests.
-- Schema: the v4.9.00 tables (corpotfotografie.nl, 2026-12-09, no data). Rows: made up.

SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE `lara_nl_attachments` (
  `att_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `att_module_id` bigint(20) NOT NULL DEFAULT '0',
  `att_object_id` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`att_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_audio` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_audio_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `show_in_widget` tinyint(1) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_categories` (
  `cat_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `parent_id` bigint(20) NOT NULL DEFAULT '0',
  `cat_name` text NOT NULL,
  `cat_slug` text NOT NULL,
  `cat_text` text NOT NULL,
  `sort` bigint(20) NOT NULL,
  `publish` tinyint(1) NOT NULL,
  PRIMARY KEY (`cat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `lara_nl_docs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_docs_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `show_in_widget` tinyint(1) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_events` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_events_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `startdate` date NOT NULL,
  `starttime` time NOT NULL,
  `enddate` date NOT NULL,
  `endtime` time NOT NULL,
  `location` text NOT NULL,
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_faq` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_faq_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `customfield` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_gallery` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_gallery_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `sortalbum` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_links` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_links_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_media` (
  `media_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `image` text NOT NULL,
  `image_alt` varchar(255) NOT NULL,
  `image_title` varchar(255) NOT NULL,
  `filetype` varchar(10) NOT NULL,
  `caption` text NOT NULL,
  `featured` tinyint(1) NOT NULL,
  `media_date` datetime NOT NULL,
  PRIMARY KEY (`media_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_menu` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_menu_group` (
  `id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_menu_titles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `menu_id` bigint(20) NOT NULL DEFAULT '0',
  `title_tag` varchar(255) NOT NULL,
  `meta_description` varchar(160) NOT NULL,
  `meta_keywords` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_news` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_news_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `location` text NOT NULL,
  `news_source` text NOT NULL,
  `post_to_facebook` int(11) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_newsletters` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_newsletters_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `customfield` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_obj2cat` (
  `o2c_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `cat_id` bigint(20) NOT NULL DEFAULT '0',
  `sortincat` bigint(20) NOT NULL,
  PRIMARY KEY (`o2c_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_object2layout` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `layout_key` text NOT NULL,
  `layout_value` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_object_titles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `title_tag` varchar(255) NOT NULL,
  `meta_description` varchar(160) NOT NULL,
  `meta_keywords` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_pages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL,
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_places` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_places_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `address_type` text NOT NULL,
  `address` text NOT NULL,
  `pcode` text NOT NULL,
  `city` text NOT NULL,
  `country` text NOT NULL,
  `address_type2` text NOT NULL,
  `address2` text NOT NULL,
  `pcode2` text NOT NULL,
  `city2` text NOT NULL,
  `country2` text NOT NULL,
  `latitude` varchar(20) NOT NULL,
  `longitude` varchar(20) NOT NULL,
  `lat_long_type` tinyint(1) NOT NULL,
  `telephone` text NOT NULL,
  `fax` text NOT NULL,
  `telephone2` text NOT NULL,
  `fax2` text NOT NULL,
  `email` text NOT NULL,
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_portfolio` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_portfolio_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `url` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_product` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_product_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `prod_quote_text` text NOT NULL,
  `prod_quote_source` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_sliders` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_sliders_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `slider_content` text NOT NULL,
  `url` text NOT NULL,
  `shorttext` text NOT NULL,
  `slider_caption` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_team` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_team_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `voornaam` text NOT NULL,
  `tussenvoegsel` text NOT NULL,
  `email` text NOT NULL,
  `position` text NOT NULL,
  `telephone` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_upload` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `sessionkey` text NOT NULL,
  `user_id` bigint(20) NOT NULL DEFAULT '0',
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `image` text NOT NULL,
  `object_date` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_video` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_video_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `ytcode` varchar(255) NOT NULL,
  `vmcode` varchar(255) NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_widgets` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_user` bigint(20) NOT NULL DEFAULT '0',
  `object_slug` varchar(255) NOT NULL,
  `object_title` text NOT NULL,
  `object_lead` longtext NOT NULL,
  `object_body` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `widget` tinyint(1) NOT NULL DEFAULT '0',
  `app` tinyint(1) NOT NULL DEFAULT '0',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `slug_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_nl_widgets_meta` (
  `meta_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_id` bigint(20) NOT NULL DEFAULT '0',
  `area` text NOT NULL,
  `url` text NOT NULL,
  `url_title` text NOT NULL,
  PRIMARY KEY (`meta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_facebook` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `object_title` varchar(255) NOT NULL,
  `friendly_name` varchar(255) NOT NULL,
  `object_value` longtext NOT NULL,
  `date_created` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `date_modified` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `sort` bigint(20) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  `system_lock` tinyint(1) NOT NULL DEFAULT '0',
  `user_lock` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_facebook_accounts` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `account_id` varchar(255) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `access_token` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_group2modules` (
  `g2m_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `group_id` bigint(20) NOT NULL DEFAULT '0',
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`g2m_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_language_rel` (
  `rel_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `base_object_id` bigint(20) NOT NULL,
  `base_language_id` bigint(20) NOT NULL,
  `rel_object_id` bigint(20) NOT NULL DEFAULT '0',
  `rel_language_id` bigint(20) NOT NULL,
  PRIMARY KEY (`rel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_languages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `language` varchar(50) NOT NULL DEFAULT '',
  `language_code` char(2) NOT NULL DEFAULT '',
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `default_lang` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_layouts` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `layout_name` varchar(255) NOT NULL DEFAULT '',
  `use_full_width` tinyint(1) NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `lara_system_modules` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_name` varchar(255) NOT NULL DEFAULT '',
  `friendly_name` varchar(255) NOT NULL,
  `module_type` text NOT NULL,
  `licence` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `lara_system_modules_options` (
  `modopt_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `module_id` bigint(20) NOT NULL DEFAULT '0',
  `option_use_cat` tinyint(1) NOT NULL DEFAULT '0',
  `option_show_cat` tinyint(1) NOT NULL DEFAULT '0',
  `option_use_att` tinyint(1) NOT NULL DEFAULT '0',
  `option_use_gal` tinyint(1) NOT NULL DEFAULT '0',
  `option_max_images` int(10) NOT NULL DEFAULT '0',
  `option_use_file` tinyint(1) NOT NULL DEFAULT '0',
  `option_max_files` int(10) NOT NULL DEFAULT '0',
  `option_use_sort` tinyint(1) NOT NULL DEFAULT '0',
  `option_def_sortfield` varchar(50) NOT NULL,
  `option_def_sortorder` varchar(50) NOT NULL,
  `option_front_sortfield` varchar(50) NOT NULL,
  `option_front_sortorder` varchar(50) NOT NULL,
  PRIMARY KEY (`modopt_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
CREATE TABLE `lara_system_settings` (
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
CREATE TABLE `lara_system_templates` (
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
CREATE TABLE `lara_system_usergroups` (
  `group_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `group_name` text NOT NULL,
  `sort` bigint(20) NOT NULL,
  PRIMARY KEY (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;
CREATE TABLE `lara_system_users` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usergroup` bigint(20) NOT NULL,
  `username` varchar(50) NOT NULL DEFAULT '',
  `password` varchar(50) NOT NULL DEFAULT '',
  `fullname` varchar(255) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `isadmin` tinyint(1) NOT NULL,
  `isactive` tinyint(1) NOT NULL,
  `loggedin` tinyint(1) unsigned NOT NULL DEFAULT '0',
  `lastlogin` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `user_lock` varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 PACK_KEYS=0;

-- Rows (made up). Cases: an album sorted DESC and one ASC, an album in two categories,
-- an unpublished album with a zero date and a missing file, an empty category, a stale
-- category link to another module, a page linking another page and its own image, an
-- empty page, lorem widget, an unpublished menu item, a system menu, SEO rows (one for
-- an object that does not exist), settings (mapped, dropped, unknown, unpublished), a
-- published page behind an unpublished menu item (reachable in v4, linked from the footer).

INSERT INTO `lara_system_modules` (`id`, `module_name`, `friendly_name`, `module_type`, `licence`) VALUES
(1, 'pages', 'Pagina', 'content', 1),(2, 'menu_editor', 'Menu', 'system', 1),(3, 'news', 'Nieuws', 'content', 1),(4, 'newsletter', 'Nieuwsbrieven', 'system', 1),(5, 'links', 'Links', 'content', 1),(6, 'portfolio', 'Portfolio', 'content', 1),(7, 'docs', 'Documenten', 'content', 1),(8, 'faq', 'Faq', 'content', 1),(9, 'video', 'Video', 'content', 1),(11, 'seo', 'SEO', 'system', 1),(12, 'users', 'Gebruikers', 'system', 1),(13, 'maps', 'Maps', 'system', 1),(14, 'contactform', 'Contactformulier', 'content', 1),(15, 'sitemap', 'Sitemap', 'system', 1),(17, 'team', 'Team', 'content', 1),(18, 'gallery', 'Foto-album', 'content', 1),(19, 'events', 'Agenda', 'content', 1),(20, 'sliders', 'Sliders', 'system', 1),(21, 'widgets', 'Blokken', 'system', 1),(22, 'settings', 'Instellingen', 'system', 1),(25, 'search', 'Zoeken', 'content', 1),(26, '404', '404', 'content', 1),(27, 'mailchimp', 'Nieuwsbrieven', 'content', 1),(28, 'audio', 'Audio', 'content', 1),(40, 'facebook', 'facebook', 'system', 1),(41, 'product', 'Product', 'content', 1),(42, 'places', 'places', 'content', 1),(43, 'language', 'language', 'system', 1),(44, 'quoteform', 'Offerteformulier', 'content', 1);

INSERT INTO `lara_system_templates` (`id`, `template_filename`, `friendly_name`, `module_id`, `module_default_template`, `use_full_width`, `isdefault`, `publish`) VALUES
(101, 'pages.tpl', 'pages', 1, 1, 0, 1, 1),(110, 'sitemap.tpl', 'sitemap', 15, 0, 0, 0, 0),(133, 'gallery.tpl', 'gallery', 18, 1, 1, 0, 1),(137, 'contactform.tpl', 'contactform', 14, 1, 1, 0, 1),(141, 'video.tpl', 'video', 9, 1, 0, 0, 1),(147, 'search.tpl', 'search', 25, 1, 0, 0, 0);

INSERT INTO `lara_system_languages` (`id`, `language`, `language_code`, `active`, `default_lang`) VALUES
(1, 'Nederlands', 'nl', 1, 1),(2, 'English', 'en', 0, 0);

INSERT INTO `lara_system_usergroups` (`group_id`, `group_name`, `sort`) VALUES
(1, 'Beheerders', 1),(2, 'Redactie', 2);

INSERT INTO `lara_system_users` (`id`, `usergroup`, `username`, `password`, `fullname`, `email`, `isadmin`, `isactive`, `loggedin`, `lastlogin`, `user_lock`) VALUES
(1, 1, 'webmaster', 'x', 'Web Master', 'webmaster@example.test', 1, 1, 0, '2026-01-02 10:00:00', ''),
(2, 2, 'redactie', 'x', 'Re Dactie', 'redactie@example.test', 0, 1, 0, '2026-10-01 09:00:00', ''),
(3, 2, 'oud', 'x', 'Oud Account', '', 0, 0, 0, '0000-00-00 00:00:00', '');

INSERT INTO `lara_system_settings` (`id`, `object_title`, `friendly_name`, `object_value`, `date_created`, `date_modified`, `sort`, `publish`, `user_lock`) VALUES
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

INSERT INTO `lara_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(4, 1, 'welkom-bij-fixture', 'Welkom', '', '<p>Welkom. Zie <a href="/nl/contact.html">contact</a> en <a href="https://www.example-site.test/nl/portfolio/album-nieuwste-eerst.html">een album</a>.</p><p><img src="/cms/media/pages/nl/9101_kantoor.jpg" alt="Kantoor"></p>', '2017-01-01 10:00:00', '2017-09-19 11:53:27', 0, 0, 0, 1, 0, ''),
(43, 1, 'contactgegevens', 'Contactgegevens', '', '<p>Teststraat 1</p>', '2017-01-01 10:00:00', '2017-09-25 08:40:29', 0, 0, 0, 1, 0, ''),
(51, 1, 'album-nieuwste-eerst', 'Album nieuwste eerst', '', '', '2017-12-03 17:22:27', '2017-12-03 17:22:27', 0, 0, 0, 1, 0, ''),
(60, 1, 'concept', 'Concept', '', '<p>Nog niet klaar</p>', '2018-01-01 10:00:00', '2018-01-01 10:00:00', 0, 0, 0, 0, 0, ''),
(61, 1, 'colofon', 'Colofon', '', '<p>Ontwerp en bouw.</p>', '2018-02-01 10:00:00', '2018-02-01 10:00:00', 0, 0, 0, 1, 0, '');

INSERT INTO `lara_nl_gallery` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(101, 1, 'album-nieuwste-eerst', 'Album nieuwste eerst', '', '', '2025-03-01 10:00:00', '2025-03-01 10:05:00', 0, 0, 0, 1, 0, ''),
(102, 1, 'album-oudste-eerst', 'Album oudste eerst', '', '', '2024-06-15 14:30:00', '2024-06-15 14:30:00', 0, 0, 0, 1, 0, ''),
(103, 1, 'verborgen-album', 'Verborgen album', '', '', '0000-00-00 00:00:00', '0000-00-00 00:00:00', 0, 0, 0, 0, 0, '');

INSERT INTO `lara_nl_gallery_meta` (`meta_id`, `object_id`, `sortalbum`) VALUES
(101, 101, 'DESC'),(102, 102, 'ASC'),(103, 103, 'DESC');

INSERT INTO `lara_nl_sliders` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(31, 1, 'stadion', 'Stadion', '', '', '2017-04-01 10:00:00', '2017-04-01 10:00:00', 0, 0, 1, 1, 0, ''),
(32, 1, 'oude-slider', 'Oude slider', '', '', '2017-04-02 10:00:00', '2017-04-02 10:00:00', 0, 0, 2, 0, 0, '');

INSERT INTO `lara_nl_sliders_meta` (`meta_id`, `object_id`, `slider_content`, `url`, `shorttext`, `slider_caption`) VALUES
(31, 31, 'image_content', '', 'Het stadion', 'Een mooi stadion'),(32, 32, 'image_content', '', '', '');

INSERT INTO `lara_nl_widgets` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(19, 1, 'lorem-ipsum-dolor-1', 'Lorem ipsum dolor 1', '', '<p>Lorem ipsum dolor sit amet.</p>', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 0, 0, 1, 1, 0, '');

INSERT INTO `lara_nl_widgets_meta` (`meta_id`, `object_id`, `area`, `url`, `url_title`) VALUES
(19, 19, 'home1', '#', '0');

INSERT INTO `lara_nl_categories` (`cat_id`, `module_id`, `parent_id`, `cat_name`, `cat_slug`, `cat_text`, `sort`, `publish`) VALUES
(463, 20, 0, 'home', 'home', '', 1, 1),
(487, 20, 0, 'page-title', 'page-title', '', 3, 1),
(489, 7, 0, 'Algemeen', 'algemeen', '', 10, 1),
(603, 18, 0, 'Home', 'home', '', 5, 1),
(604, 18, 0, 'Reportages', 'reportages-2', '', 0, 1),
(605, 18, 0, 'Sport', 'sport', '', 60, 1),
(606, 18, 0, 'Test', 'test', '', 90, 1);

INSERT INTO `lara_nl_obj2cat` (`o2c_id`, `module_id`, `object_id`, `cat_id`, `sortincat`) VALUES
(1, 18, 101, 604, 0),(2, 18, 101, 605, 0),(3, 18, 102, 603, 0),(4, 18, 102, 604, 0),(5, 18, 103, 605, 0),
(6, 18, 101, 463, 0),
(7, 20, 31, 463, 463004),(8, 20, 32, 487, 0);

INSERT INTO `lara_nl_media` (`media_id`, `module_id`, `object_id`, `image`, `image_alt`, `image_title`, `filetype`, `caption`, `featured`, `media_date`) VALUES
(9001, 18, 101, '9001_eerste.jpg', '', '', 'img', 'eerste', 1, '2025-03-01 10:01:00'),
(9002, 18, 101, '9002_tweede.jpg', '', '', 'img', 'Tweede foto, met tekst', 0, '2025-03-01 10:01:00'),
(9003, 18, 101, '9003_derde.jpg', '', '', 'img', 'derde', 0, '2025-03-01 10:01:00'),
(9004, 18, 102, '9004_vierde.jpg', '', '', 'img', 'vierde', 0, '2024-06-15 14:31:00'),
(9005, 18, 102, '9005_vijfde.jpg', 'Vijfde alt', '', 'img', 'vijfde', 1, '2024-06-15 14:31:00'),
(9006, 18, 103, '9006_weg.jpg', '', '', 'img', 'weg', 1, '2023-01-01 10:00:00'),
(9101, 1, 4, '9101_kantoor.jpg', 'Kantoor', '', 'img', 'kantoor', 1, '2017-01-01 10:00:00'),
(9201, 20, 31, '9201_1.jpg', '', '', 'img', '1', 1, '2017-04-01 10:00:00'),
(9202, 20, 32, '9202_1.jpg', '', '', 'img', '1', 1, '2017-04-02 10:00:00');

INSERT INTO `lara_nl_menu_group` (`id`, `title`, `user_lock`) VALUES
(1, 'Main Menu', ''),(2, 'System', '');

INSERT INTO `lara_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(5872, 5873, '', 'Zoeken', '', 'zoeken', '/nl/q/zoeken.html', 'module', 0, 25, 147, 0, 2, 2, 1),
(5873, 0, '', 'q', '', 'q', '/nl/q/', 'folder', 0, 0, 0, 0, 1, 2, 1),
(6046, 0, '01.00.00', 'Home', '', 'home', '/nl/home.html', 'pagina', 0, 1, 101, 4, 1, 1, 1),
(6238, 0, '', 'Contact', '', 'contact', '/nl/contact.html', 'module', 0, 14, 137, 0, 4, 1, 1),
(6242, 6238, '', 'Contactgegevens', '', 'contactgegevens', '/nl/contact/contactgegevens.html', 'pagina', 0, 1, 101, 43, 1, 1, 0),
(6250, 0, '', 'Portfolio', '', 'portfolio', '/nl/portfolio.html', 'module', 0, 18, 133, 0, 2, 1, 1),
(6252, 0, '', 'Video', '', 'video', '/nl/video.html', 'module', 0, 9, 141, 0, 5, 1, 0),
(6254, 6250, '', 'Album nieuwste eerst', '', 'album-nieuwste-eerst', '/nl/portfolio/album-nieuwste-eerst.html', 'pagina', 0, 1, 101, 51, 1, 1, 0),
(6260, 0, '', 'Colofon', '', 'colofon', '/nl/colofon.html', 'pagina', 0, 1, 101, 61, 6, 1, 0);

INSERT INTO `lara_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(1, 6250, 'Portfolio', 'Albums van Fixture Fotografie', 'albums, foto');

INSERT INTO `lara_nl_object_titles` (`id`, `module_id`, `object_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(1, 1, 4, 'Welkom bij Fixture', 'Fixture Fotografie, fotograaf voor tests.', 'fixture, fotograaf'),
(2, 1, 99, 'Andere site', 'Een rij van een andere site.', ''),
(3, 18, 101, 'Album nieuwste eerst | Fixture', 'Het nieuwste album.', '');

INSERT INTO `lara_nl_object2layout` (`id`, `module_id`, `object_id`, `layout_key`, `layout_value`) VALUES
(1, 1, 4, 'header', 'header_fixed.tpl'),(2, 1, 4, 'hero', 'hidden'),(3, 1, 4, 'pagetitle', 'page_title_parallax.tpl'),(4, 1, 4, 'content', 'content_full_width.tpl'),(5, 1, 4, 'footer', 'footer.tpl');

-- autobedrijfvandermeulen.nl: a module item without a v10 type that the site imports as a page
-- (v4-site.php as_page: Occasions, module product), a widget with a "Lees meer" link, a link
-- record, and attachments ("Gerelateerde …" below a record) to a link, an unpublished page that
-- redirects to the contact form, the published home page and an album; one from a skipped page.
INSERT INTO `lara_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6262, 0, '', 'Occasions', '', 'occasions', '/nl/occasions.html', 'module', 0, 41, 154, 0, 7, 1, 1);

INSERT INTO `lara_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(2, 6262, 'Occasion aanschaffen', 'Occasions van Fixture', 'occasion');

-- hagelbestendigdak.com: an unpublished module item of the quote form (a form type the site
-- builds, V4Map kind site-form), linked from the hero; v4-site.php keeps it hidden
INSERT INTO `lara_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6264, 0, '', 'Offerte', '', 'offerte', '/nl/offerte.html', 'module', 0, 44, 152, 0, 9, 1, 0);

INSERT INTO `lara_nl_menu_titles` (`id`, `menu_id`, `title_tag`, `meta_description`, `meta_keywords`) VALUES
(3, 6264, 'Offerte', 'Vraag een offerte aan bij Fixture', 'offerte');

INSERT INTO `lara_nl_widgets` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(20, 1, 'openingstijden', 'Openingstijden', '', '<p>Maandag tot vrijdag.</p>', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 0, 0, 2, 1, 0, '');

INSERT INTO `lara_nl_widgets_meta` (`meta_id`, `object_id`, `area`, `url`, `url_title`) VALUES
(20, 20, 'home2', 'https://www.example-site.test/nl/contact/contactgegevens.html', 'Lees meer');

INSERT INTO `lara_nl_links` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(1, 1, 'rijksdienst-voor-het-wegverkeer', 'Rijksdienst voor het wegverkeer', '', '', '2017-01-01 10:00:00', '2017-01-01 10:00:00', 0, 0, 1, 1, 0, '');

INSERT INTO `lara_nl_links_meta` (`meta_id`, `object_id`, `url`) VALUES
(1, 1, 'https://www.rdw.nl/');

INSERT INTO `lara_nl_attachments` (`att_id`, `module_id`, `object_id`, `att_module_id`, `att_object_id`) VALUES
(11, 1, 4, 5, 1),
(12, 1, 4, 1, 43),
(13, 1, 61, 1, 4),
(14, 1, 4, 18, 101),
(15, 1, 51, 5, 1),
-- swvzofriesland.nl: att_module_id 99 attaches a menu item by its template (137, the contact form)
(16, 1, 61, 99, 137);

-- swvzofriesland.nl: an unpublished text page the template includes (v4-site.php as_widget imports
-- it as a widget, not as a page).
INSERT INTO `lara_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(62, 1, 'intro-vacatures', 'Intro vacatures', '', '<p>Werken bij Fixture.</p>', '2019-01-01 10:00:00', '2019-01-02 10:00:00', 0, 0, 0, 0, 0, '');

-- swvzofriesland.nl: the intro v4 shows above a list by its page (v4-site.php module_text).
INSERT INTO `lara_nl_pages` (`id`, `object_user`, `object_slug`, `object_title`, `object_lead`, `object_body`, `date_created`, `date_modified`, `widget`, `app`, `sort`, `publish`, `slug_lock`, `user_lock`) VALUES
(63, 1, 'intro-albums', 'Intro albums', '', '<p>Onze albums.</p>', '2019-01-01 10:00:00', '2019-01-02 10:00:00', 0, 0, 0, 1, 0, '');

-- swvzofriesland.nl: an unpublished folder of text pages the template includes; with its only
-- page imported as a widget, the folder is left out.
INSERT INTO `lara_nl_menu` (`id`, `parent_id`, `itemid_old`, `title`, `slug`, `url`, `full_url`, `class`, `mega`, `module_id`, `template_id`, `object_id`, `position`, `group_id`, `publish`) VALUES
(6290, 0, '', 'Tekstblokken', '', 'tekstblokken', '/nl/tekstblokken/', 'folder', 0, 0, 0, 0, 20, 1, 0),
(6291, 6290, '', 'Intro vacatures', '', 'intro-vacatures', '/nl/tekstblokken/intro-vacatures.html', 'pagina', 0, 0, 0, 62, 1, 1, 0);

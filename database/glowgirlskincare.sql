-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 11, 2026 at 01:45 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `glowgirlskincare`
--

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_11_16_000000_add_names_to_su_newsletter_subscribers', 1),
(2, '2026_11_16_000100_add_whatsapp_payment_method', 2),
(3, '2026_11_17_100000_create_product_filter_catalog', 3),
(4, '2026_11_17_110000_remove_static_price_filter', 4),
(5, '2026_11_17_090000_create_storefront_popups_and_seed_heroes', 5),
(6, '2026_11_18_000001_add_specifications_to_su_products_table', 6),
(7, '2026_12_01_000000_add_shipping_street_address_to_su_orders', 7),
(8, '2026_12_02_000000_add_shipping_street_address_to_su_orders', 7),
(9, '2026_12_07_140000_create_ai_seo_rules_table', 7),
(10, '2026_12_07_140100_create_ai_seo_examples_table', 7),
(11, '2026_12_07_140200_create_seo_entries_table', 7),
(12, '2026_12_07_140300_create_seo_revisions_table', 7),
(13, '2026_12_07_140400_create_seo_image_alt_table', 7),
(14, '2026_12_07_140500_create_seo_report_snapshots_table', 7),
(15, '2026_12_07_140600_create_seo_merchant_mappings_table', 7),
(16, '2026_12_07_140700_create_content_daily_metrics_table', 7),
(17, '2026_12_07_140800_create_ai_seo_activity_table', 7),
(18, '2026_12_07_140900_create_ai_seo_bulk_items_table', 7),
(19, '2026_12_08_104000_allow_unpriced_product_variants', 7),
(20, '2026_12_10_120000_add_glowgirl_product_merchandising', 8);

-- --------------------------------------------------------

--
-- Table structure for table `su_abandoned_carts`
--

CREATE TABLE `su_abandoned_carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `cart_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`cart_data`)),
  `last_updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `recovered` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_abandoned_cart_logs`
--

CREATE TABLE `su_abandoned_cart_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `sent_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_agent_stock`
--

CREATE TABLE `su_agent_stock` (
  `id` int(10) UNSIGNED NOT NULL,
  `agent_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_attendance`
--

CREATE TABLE `su_attendance` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `clock_in_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `clock_out_at` timestamp NULL DEFAULT NULL,
  `clock_in_ip` varchar(45) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `open_user_id` int(10) UNSIGNED GENERATED ALWAYS AS (if(`status` = 'open',`user_id`,NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_avif_backup`
--

CREATE TABLE `su_avif_backup` (
  `tbl` varchar(40) NOT NULL,
  `row_id` bigint(20) NOT NULL,
  `old_path` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_banners`
--

CREATE TABLE `su_banners` (
  `id` int(10) UNSIGNED NOT NULL,
  `placement` enum('slider','homepage','category','promo') NOT NULL DEFAULT 'homepage',
  `title` varchar(150) DEFAULT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_blog_categories`
--

CREATE TABLE `su_blog_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_blog_categories`
--

INSERT INTO `su_blog_categories` (`id`, `name`, `slug`, `description`, `banner`, `created_at`) VALUES
(1, 'Skincare Routines', 'skincare-routines', NULL, NULL, '2026-12-10 08:24:05'),
(2, 'Ingredient Guides', 'ingredient-guides', NULL, NULL, '2026-12-10 08:24:05'),
(3, 'Skin Concerns', 'skin-concerns', NULL, NULL, '2026-12-10 08:24:05'),
(4, 'Sun Care', 'sun-care', NULL, NULL, '2026-12-10 08:24:05'),
(5, 'Product How-Tos', 'product-how-tos', NULL, NULL, '2026-12-10 08:24:05');

-- --------------------------------------------------------

--
-- Table structure for table `su_brands`
--

CREATE TABLE `su_brands` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_brands`
--

INSERT INTO `su_brands` (`id`, `name`, `slug`, `logo`, `banner_image`, `description`, `created_at`) VALUES
(1, 'Glow Girl', 'glow-girl', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(2, 'Glowmol', 'glowmol', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(3, '+WIX+', 'wix', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(4, 'Glass Skin Spring', 'glass-skin-spring', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(5, 'Vivida', 'vivida', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(6, 'Royal Secret', 'royal-secret', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(7, 'Glow Plus', 'glow-plus', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(8, 'Speed Glow', 'speed-glow', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(9, 'DrLolo', 'drlolo', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(10, 'De Blanche', 'de-blanche', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(11, 'Nax', 'nax', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(12, 'La Purrona', 'la-purrona', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(13, 'RYN Essence', 'ryn-essence', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(14, 'La Vista Organic', 'la-vista-organic', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(15, 'Manjano', 'manjano', NULL, NULL, NULL, '2026-12-11 08:30:31');

-- --------------------------------------------------------

--
-- Table structure for table `su_carts`
--

CREATE TABLE `su_carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `delivery_country` enum('kenya','uganda') NOT NULL DEFAULT 'kenya',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_carts`
--

INSERT INTO `su_carts` (`id`, `user_id`, `delivery_country`, `created_at`, `updated_at`) VALUES
(8, 2, 'kenya', '2026-12-10 17:03:58', '2026-12-10 17:03:58');

-- --------------------------------------------------------

--
-- Table structure for table `su_cart_items`
--

CREATE TABLE `su_cart_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cart_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price_at_time` decimal(10,2) NOT NULL DEFAULT 0.00,
  `length` float DEFAULT 0,
  `width` float DEFAULT 0,
  `height` float DEFAULT 0,
  `weight` float DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_contact_messages`
--

CREATE TABLE `su_contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `received_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_counties`
--

CREATE TABLE `su_counties` (
  `id` int(10) UNSIGNED NOT NULL,
  `country_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_counties`
--

INSERT INTO `su_counties` (`id`, `country_id`, `name`) VALUES
(1, 1, 'Mombasa'),
(2, 1, 'Kwale'),
(3, 1, 'Kilifi'),
(4, 1, 'Tana River'),
(5, 1, 'Lamu'),
(6, 1, 'Taita Taveta'),
(7, 1, 'Garissa'),
(8, 1, 'Wajir'),
(9, 1, 'Mandera'),
(10, 1, 'Marsabit'),
(11, 1, 'Isiolo'),
(12, 1, 'Meru'),
(13, 1, 'Tharaka Nithi'),
(14, 1, 'Embu'),
(15, 1, 'Kitui'),
(16, 1, 'Machakos'),
(17, 1, 'Makueni'),
(18, 1, 'Nyandarua'),
(19, 1, 'Nyeri'),
(20, 1, 'Kirinyaga'),
(21, 1, 'Murang\'a'),
(22, 1, 'Kiambu'),
(23, 1, 'Turkana'),
(24, 1, 'West Pokot'),
(25, 1, 'Samburu'),
(26, 1, 'Trans Nzoia'),
(27, 1, 'Uasin Gishu'),
(28, 1, 'Elgeyo Marakwet'),
(29, 1, 'Nandi'),
(30, 1, 'Baringo'),
(31, 1, 'Laikipia'),
(32, 1, 'Nakuru'),
(33, 1, 'Narok'),
(34, 1, 'Kajiado'),
(35, 1, 'Kericho'),
(36, 1, 'Bomet'),
(37, 1, 'Kakamega'),
(38, 1, 'Vihiga'),
(39, 1, 'Bungoma'),
(40, 1, 'Busia'),
(41, 1, 'Siaya'),
(42, 1, 'Kisumu'),
(43, 1, 'Homa Bay'),
(44, 1, 'Migori'),
(45, 1, 'Kisii'),
(46, 1, 'Nyamira'),
(47, 1, 'Nairobi');

-- --------------------------------------------------------

--
-- Table structure for table `su_countries`
--

CREATE TABLE `su_countries` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_countries`
--

INSERT INTO `su_countries` (`id`, `name`) VALUES
(1, 'Kenya'),
(2, 'Uganda');

-- --------------------------------------------------------

--
-- Table structure for table `su_customers`
--

CREATE TABLE `su_customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `shipping_address` text DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `customer_type` enum('regular','premium') NOT NULL DEFAULT 'regular',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_customer_payment_preferences`
--

CREATE TABLE `su_customer_payment_preferences` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `payment_method_id` int(10) UNSIGNED NOT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_discounts`
--

CREATE TABLE `su_discounts` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('fixed','percent') NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) NOT NULL,
  `usage_limit` int(11) DEFAULT 1,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_email_settings`
--

CREATE TABLE `su_email_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `mail_driver` varchar(50) DEFAULT 'smtp',
  `mail_host` varchar(150) DEFAULT NULL,
  `mail_port` int(11) DEFAULT NULL,
  `mail_username` varchar(150) DEFAULT NULL,
  `mail_password` varchar(255) DEFAULT NULL,
  `mail_encryption` varchar(10) DEFAULT NULL,
  `mail_from_address` varchar(150) DEFAULT NULL,
  `mail_from_name` varchar(150) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_email_settings`
--

INSERT INTO `su_email_settings` (`id`, `mail_driver`, `mail_host`, `mail_port`, `mail_username`, `mail_password`, `mail_encryption`, `mail_from_address`, `mail_from_name`, `updated_at`) VALUES
(1, 'log', NULL, NULL, NULL, NULL, NULL, 'hello@example.com', 'Glowgirl Skincare Kenya', '2026-12-10 08:11:18');

-- --------------------------------------------------------

--
-- Table structure for table `su_exchange_rate_history`
--

CREATE TABLE `su_exchange_rate_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `rate` decimal(12,4) NOT NULL,
  `set_by` int(10) UNSIGNED NOT NULL,
  `effective_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_faqs`
--

CREATE TABLE `su_faqs` (
  `id` int(10) UNSIGNED NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_filter_groups`
--

CREATE TABLE `su_filter_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_filter_options`
--

CREATE TABLE `su_filter_options` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `filter_group_id` bigint(20) UNSIGNED NOT NULL,
  `value` varchar(120) NOT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `swatch_hex` char(7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_flash_sales`
--

CREATE TABLE `su_flash_sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `discount_percentage` decimal(5,2) NOT NULL,
  `channel` enum('online','pos','both') NOT NULL DEFAULT 'online',
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `status` enum('active','expired') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_held_sales`
--

CREATE TABLE `su_held_sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference` varchar(50) NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `register_session_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`items`)),
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('item','cart','none') NOT NULL DEFAULT 'none',
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `status` enum('held','resumed','cancelled') NOT NULL DEFAULT 'held',
  `resumed_order_id` int(10) UNSIGNED DEFAULT NULL,
  `held_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resumed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_income_expenses`
--

CREATE TABLE `su_income_expenses` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference_type` varchar(50) NOT NULL,
  `reference_id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_invoices`
--

CREATE TABLE `su_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `invoice_number` varchar(100) NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `due_date` date DEFAULT NULL,
  `status` enum('unpaid','paid','overdue') NOT NULL DEFAULT 'unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_location_pricing`
--

CREATE TABLE `su_location_pricing` (
  `id` int(10) UNSIGNED NOT NULL,
  `town_id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `distance_km` decimal(10,2) DEFAULT NULL,
  `estimated_delivery_days` decimal(4,2) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `store_key` int(10) UNSIGNED GENERATED ALWAYS AS (ifnull(`store_id`,0)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_low_stock_alerts`
--

CREATE TABLE `su_low_stock_alerts` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL,
  `threshold` int(11) NOT NULL,
  `notified_email` tinyint(1) NOT NULL DEFAULT 0,
  `notified_sms` tinyint(1) NOT NULL DEFAULT 0,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_loyalty_points`
--

CREATE TABLE `su_loyalty_points` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tier_id` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `points_balance` int(11) NOT NULL DEFAULT 0,
  `lifetime_points` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_loyalty_settings`
--

CREATE TABLE `su_loyalty_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `loyalty_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `kes_per_point` decimal(10,2) NOT NULL DEFAULT 10.00,
  `redemption_rate` decimal(10,2) NOT NULL DEFAULT 10.00,
  `min_redeem_points` int(11) NOT NULL DEFAULT 100,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_loyalty_settings`
--

INSERT INTO `su_loyalty_settings` (`id`, `loyalty_enabled`, `kes_per_point`, `redemption_rate`, `min_redeem_points`, `created_at`, `updated_at`) VALUES
(1, 1, 10.00, 10.00, 100, '2026-09-17 05:42:36', '2026-09-17 05:42:36');

-- --------------------------------------------------------

--
-- Table structure for table `su_loyalty_tiers`
--

CREATE TABLE `su_loyalty_tiers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `min_points` int(11) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `points_multiplier` decimal(5,2) NOT NULL DEFAULT 1.00,
  `badge_icon` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_loyalty_transactions`
--

CREATE TABLE `su_loyalty_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('earn','redeem') NOT NULL DEFAULT 'earn',
  `points` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_media`
--

CREATE TABLE `su_media` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('image','video','pdf','other') NOT NULL DEFAULT 'image',
  `file_path` varchar(255) DEFAULT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `source` enum('upload','youtube') NOT NULL DEFAULT 'upload',
  `youtube_video_id` char(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_newsletters`
--

CREATE TABLE `su_newsletters` (
  `id` int(10) UNSIGNED NOT NULL,
  `subject` varchar(255) NOT NULL,
  `audience` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `status` enum('scheduled','sent') NOT NULL DEFAULT 'scheduled',
  `scheduled_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_newsletter_subscribers`
--

CREATE TABLE `su_newsletter_subscribers` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `unsubscribed_at` timestamp NULL DEFAULT NULL,
  `receive_promotions` tinyint(1) NOT NULL DEFAULT 0,
  `receive_suggestions` tinyint(1) NOT NULL DEFAULT 0,
  `receive_order_updates` tinyint(1) NOT NULL DEFAULT 0,
  `receive_news_updates` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_notifications`
--

CREATE TABLE `su_notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','support','promotion','system','stock','shift') NOT NULL DEFAULT 'order',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_orders`
--

CREATE TABLE `su_orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `order_code` varchar(50) NOT NULL,
  `status` enum('pending','processing','in_transit','delivered','completed','cancelled','refunded','voided') NOT NULL DEFAULT 'pending',
  `payment_status` enum('pending','paid','processing','failed','refunded') NOT NULL DEFAULT 'pending',
  `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'KES',
  `shipping_county_id` int(10) UNSIGNED DEFAULT NULL,
  `shipping_town_id` int(10) UNSIGNED DEFAULT NULL,
  `shipping_street_address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `shipping_status` enum('pending','shipped','in_transit','delivered','cancelled','not_applicable') NOT NULL DEFAULT 'pending',
  `expected_delivery` datetime DEFAULT NULL,
  `customer_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `customer_confirmed_at` timestamp NULL DEFAULT NULL,
  `admin_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `admin_confirmed_at` timestamp NULL DEFAULT NULL,
  `admin_confirmed_by` int(10) UNSIGNED DEFAULT NULL,
  `mpesa_checkout_request_id` varchar(255) DEFAULT NULL,
  `pesapal_tracking_id` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `channel` enum('online','pos','agent') NOT NULL DEFAULT 'online',
  `delivery_country` enum('kenya','uganda') NOT NULL DEFAULT 'kenya',
  `exchange_rate` decimal(12,4) DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `fulfilment_store_id` int(10) UNSIGNED DEFAULT NULL,
  `register_session_id` int(10) UNSIGNED DEFAULT NULL,
  `cashier_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `amount_tendered` decimal(12,2) DEFAULT NULL,
  `change_given` decimal(12,2) DEFAULT NULL,
  `discount_type` enum('item','cart','none') NOT NULL DEFAULT 'none',
  `void_reason` text DEFAULT NULL,
  `refund_reason` text DEFAULT NULL,
  `requested_by` int(10) UNSIGNED DEFAULT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `requested_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_order_items`
--

CREATE TABLE `su_order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `variant_label` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) GENERATED ALWAYS AS (`price` * `quantity`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `cost_price_at_sale` decimal(12,2) DEFAULT NULL,
  `list_price` decimal(12,2) DEFAULT NULL,
  `strike_price` decimal(12,2) DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_order_loyalty`
--

CREATE TABLE `su_order_loyalty` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `points_earned` int(11) NOT NULL DEFAULT 0,
  `points_redeemed` int(11) NOT NULL DEFAULT 0,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_order_returns`
--

CREATE TABLE `su_order_returns` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `status` enum('requested','approved','rejected','refunded') NOT NULL DEFAULT 'requested',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_order_status_history`
--

CREATE TABLE `su_order_status_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `status` varchar(50) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_pages`
--

CREATE TABLE `su_pages` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `content` longtext DEFAULT NULL,
  `meta_title` varchar(160) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_pages`
--

INSERT INTO `su_pages` (`id`, `title`, `slug`, `content`, `meta_title`, `meta_description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Refund Policy', 'refund-policy', NULL, NULL, NULL, 0, '2026-09-17 05:42:36', '2026-12-10 11:11:18'),
(2, 'Terms and Conditions', 'terms-and-conditions', NULL, NULL, NULL, 0, '2026-09-17 05:42:36', '2026-12-10 11:11:18'),
(3, 'Privacy Policy', 'privacy-policy', NULL, NULL, NULL, 0, '2026-09-17 05:42:36', '2026-12-10 11:11:18'),
(4, 'Cookie Policy', 'cookie-policy', NULL, NULL, NULL, 0, '2026-09-17 05:42:36', '2026-12-10 11:11:18'),
(5, 'Business Locations and Contact', 'business-locations', '<h2>Business Locations</h2>\n<ul>\n<li>Njengi House, Ground Floor, Shop No. 20, opposite Quickmart Odeon, Tom Mboya Street, Nairobi</li>\n<li>Corner House, Fourth Floor, Shop No. A1, Kimathi Street</li>\n</ul>\n<h2>Contact</h2>\n<p>Phone: <a href=\"tel:0793830182\">0793830182</a> / <a href=\"tel:0713182054\">0713182054</a> / <a href=\"tel:0180000982\">0180000982</a></p>\n<p>WhatsApp: <a href=\"https://wa.me/254793830182\">0793830182</a></p>', 'Business Locations and Contact | Glowgirl Skincare Kenya', 'Find Glowgirl Skincare Kenya at Njengi House and Corner House, or contact us by phone or WhatsApp.', 1, '2026-12-10 11:40:47', '2026-12-10 11:40:47');

-- --------------------------------------------------------

--
-- Table structure for table `su_payments`
--

CREATE TABLE `su_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('pending','successful','failed','refunded') NOT NULL DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `register_session_id` int(10) UNSIGNED DEFAULT NULL,
  `received_by` int(10) UNSIGNED DEFAULT NULL,
  `payer_phone` varchar(20) DEFAULT NULL,
  `transaction_code` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_payment_logs`
--

CREATE TABLE `su_payment_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `payment_id` int(10) UNSIGNED NOT NULL,
  `gateway_response` text DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_payment_methods`
--

CREATE TABLE `su_payment_methods` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `channel` enum('online','pos') NOT NULL DEFAULT 'online',
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`)),
  `user_input_label` varchar(255) DEFAULT NULL,
  `user_input_description` text DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_payment_methods`
--

INSERT INTO `su_payment_methods` (`id`, `name`, `slug`, `description`, `is_active`, `is_default`, `channel`, `config`, `user_input_label`, `user_input_description`, `thumbnail`, `created_at`) VALUES
(1, 'Pay via M-Pesa', 'mpesa', 'Safaricom M-Pesa STK push payments', 0, 0, 'online', NULL, 'Enter your Safaricom number', NULL, NULL, '2026-09-17 05:42:36'),
(2, 'Pesapal', 'pesapal', 'Pesapal gateway for cards and mobile money', 0, 0, 'online', NULL, 'Enter your email address', NULL, NULL, '2026-09-17 05:42:36'),
(3, 'Bank Transfer', 'bank_transfer', 'Direct bank transfer with proof of payment upload', 0, 0, 'online', NULL, 'Upload proof of payment', NULL, NULL, '2026-09-17 05:42:36'),
(4, 'Pay on Delivery', 'cash_on_delivery', 'Customer pays in cash when the order is delivered', 1, 1, 'online', '[]', NULL, 'You will pay in cash when your order is delivered to you.', NULL, '2026-09-17 05:42:36'),
(5, 'Card Payment', 'card', 'Card payments through a gateway of your choice, inactive until configured', 0, 0, 'online', NULL, 'Enter your card details', NULL, NULL, '2026-09-17 05:42:36'),
(6, 'Cash', 'cash', 'Cash paid at the till', 0, 0, 'pos', '[]', NULL, 'Take the cash from the customer and enter the amount tendered.', NULL, '2026-09-30 09:31:54'),
(7, 'M-Pesa Send Money', 'mpesa_send_money', 'Customer sends money to the store and the cashier enters the transaction code', 0, 0, 'pos', NULL, 'Customer M-Pesa phone number', NULL, NULL, '2026-09-30 09:31:54'),
(8, 'Order on WhatsApp', 'whatsapp', 'Send your order to us on WhatsApp and we will confirm it and arrange payment with you', 0, 0, 'online', NULL, NULL, NULL, NULL, '2026-11-16 15:06:02'),
(9, 'M-Pesa Till', 'mpesa_till', 'Pay manually using our M-Pesa Buy Goods Till number, then submit your receipt code for verification.', 0, 0, 'online', NULL, 'M-Pesa Transaction Code', NULL, NULL, '2026-12-01 07:39:17');

-- --------------------------------------------------------

--
-- Table structure for table `su_pending_mpesa`
--

CREATE TABLE `su_pending_mpesa` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `checkout_request_id` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','successful','failed') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_pending_users`
--

CREATE TABLE `su_pending_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `verification_code` varchar(6) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `resend_available_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_permissions`
--

CREATE TABLE `su_permissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_permissions`
--

INSERT INTO `su_permissions` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'View Users', 'view_users', 'Allows viewing the user list and details', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(2, 'Create Users', 'create_users', 'Allows creation of new user accounts', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(3, 'Edit Users', 'edit_users', 'Allows editing existing user accounts', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(4, 'Delete Users', 'delete_users', 'Allows deleting user accounts', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(5, 'View Roles', 'view_roles', 'Allows viewing roles and their assigned permissions', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(6, 'Edit Roles', 'edit_roles', 'Allows editing roles and assigning permissions', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(7, 'View Products', 'view_products', 'Allows viewing all product listings', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(8, 'Create Products', 'create_products', 'Allows creating new products', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(9, 'Edit Products', 'edit_products', 'Allows editing product details', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(10, 'Delete Products', 'delete_products', 'Allows deleting products', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(11, 'Manage Categories', 'manage_categories', 'Allows creating, editing and deleting product categories', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(12, 'View Orders', 'view_orders', 'Allows viewing customer orders', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(13, 'Update Orders', 'update_orders', 'Allows updating order status and fulfillment info', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(14, 'View Payments', 'view_payments', 'Allows access to payment records', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(15, 'Moderate Reviews', 'moderate_reviews', 'Allows approving, editing or removing customer reviews', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(16, 'Manage Settings', 'manage_settings', 'Allows changing store settings like name, logo and contact details', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(17, 'View System Logs', 'view_system_logs', 'Allows access to backend activity logs', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(18, 'Send Notifications', 'send_notifications', 'Allows sending announcements or emails to users', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(19, 'Manage Coupons', 'manage_coupons', 'Allows creating and managing discount codes', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(20, 'View Reports', 'view_reports', 'Allows access to analytics and sales reports', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(21, 'View Invoices', 'view_invoices', 'Allows viewing invoices', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(22, 'Manage Shipping', 'manage_shipping', 'Allows configuring shipping settings', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(23, 'Manage Location Pricing', 'manage_location_pricing', 'Allows configuring delivery pricing per town', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(24, 'Manage Newsletters', 'manage_newsletters', 'Allows creating and sending newsletters', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(25, 'Manage Media', 'manage_media', 'Allows access to all media, images and files', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(26, 'View Contact Messages', 'view_contact_messages', 'Allows access to messages submitted through the contact form', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(27, 'Manage User Permissions', 'manage_user_permissions', 'Allows managing user roles and permissions', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(28, 'Manage Blog', 'manage_blog', 'Allows creating and editing blog posts and categories', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(29, 'Manage Pages', 'manage_pages', 'Allows editing static pages like Terms and Privacy Policy', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(30, 'Manage Support Tickets', 'manage_support_tickets', 'Allows viewing and replying to support tickets', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(31, 'Manage Loyalty Program', 'manage_loyalty_program', 'Allows configuring loyalty points rules and adjusting balances', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(32, 'Manage Referral Program', 'manage_referral_program', 'Allows configuring referral rewards and viewing referral activity', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(33, 'View Quotations', 'view_quotations', 'Allows viewing customer quotations', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(34, 'Manage Quotations', 'manage_quotations', 'Allows creating, editing and sending quotations to customers', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(35, 'Manage stores', 'manage_stores', 'Create and manage stores (super admin only)', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(36, 'View stores', 'view_stores', 'View store details', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(37, 'Manage store staff', 'manage_store_staff', 'Assign staff to stores and set their store role', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(38, 'Use POS', 'use_pos', 'Sell at the till', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(39, 'Open and close register', 'open_close_register', 'Open and close register sessions', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(40, 'View store stock', 'view_store_stock', 'View stock levels, including across branches', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(41, 'Adjust stock', 'adjust_stock', 'Request stock adjustments', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(42, 'Manage stock takes', 'manage_stock_takes', 'Start, count and submit stock takes', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(43, 'Approve stock takes', 'approve_stock_takes', 'Approve stock takes and stock adjustments', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(44, 'View cost price', 'view_cost_price', 'See product cost price (admin only)', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(45, 'Edit lowest price', 'edit_min_price', 'Change the lowest allowed selling price (admin only)', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(46, 'View POS reports', 'view_pos_reports', 'View POS sales, cash and stock reports', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(47, 'Manage attendance', 'manage_attendance', 'View and manage staff attendance', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(48, 'Manage agents', 'manage_agents', 'Create and manage roaming sales agents', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(49, 'Approve void and refund', 'approve_void_refund', 'Approve sale voids and refunds', '2026-09-30 09:31:49', '2026-09-30 09:31:49');

-- --------------------------------------------------------

--
-- Table structure for table `su_products`
--

CREATE TABLE `su_products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `brand_id` int(10) UNSIGNED DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `label_id` int(10) UNSIGNED DEFAULT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `min_price` decimal(12,2) DEFAULT NULL,
  `cost_price` decimal(12,2) DEFAULT NULL,
  `price_ugx` decimal(12,2) DEFAULT NULL,
  `sale_price_ugx` decimal(12,2) DEFAULT NULL,
  `min_price_ugx` decimal(12,2) DEFAULT NULL,
  `cost_price_ugx` decimal(12,2) DEFAULT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'KES',
  `visibility` enum('kenya','uganda','both') NOT NULL DEFAULT 'both',
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `track_stock` tinyint(1) NOT NULL DEFAULT 1,
  `low_stock_threshold` int(11) NOT NULL DEFAULT 5,
  `is_variant` tinyint(1) NOT NULL DEFAULT 0,
  `weight` decimal(10,2) DEFAULT NULL,
  `length` decimal(10,2) DEFAULT NULL,
  `width` decimal(10,2) DEFAULT NULL,
  `height` decimal(10,2) DEFAULT NULL,
  `condition` enum('new','used','refurbished') NOT NULL DEFAULT 'new',
  `condition_notes` text DEFAULT NULL,
  `is_vat_exempt` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `thumbnail` varchar(255) DEFAULT NULL,
  `short_description` mediumtext DEFAULT NULL,
  `detailed_description` text DEFAULT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `specifications` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`specifications`)),
  `is_backorder` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_products`
--

INSERT INTO `su_products` (`id`, `name`, `slug`, `brand_id`, `category_id`, `label_id`, `sku`, `price`, `sale_price`, `min_price`, `cost_price`, `price_ugx`, `sale_price_ugx`, `min_price_ugx`, `cost_price_ugx`, `currency`, `visibility`, `stock_quantity`, `track_stock`, `low_stock_threshold`, `is_variant`, `weight`, `length`, `width`, `height`, `condition`, `condition_notes`, `is_vat_exempt`, `is_active`, `thumbnail`, `short_description`, `detailed_description`, `views`, `created_at`, `updated_at`, `specifications`, `is_backorder`) VALUES
(62, 'Smooth Collagen Diamond Brightening Soap (with Collagen & Natural Extracts)', 'smooth-collagen-diamond-brightening-soap-with-collagen-natural-extracts', NULL, 13, NULL, 'GGS-00111000', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796977990-whatsapp-image-2026-12-10-at-134950.jpeg', '<p>Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.</p>', '<p>Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Anti-Acne Care:</strong> Helps clear existing acne and prevents future breakouts.</li><li><strong>Targets Dark Spots:</strong> Fades dark marks, discoloration, and uneven skin tone for a balanced complexion.</li><li><strong>Glass Skin Radiance:</strong> Brightens and smoothens skin texture to deliver a healthy, glowing finish.</li><li><strong>Gentle &amp; Hydrating:</strong> Made with pure plant extracts that moisturize while cleansing, making it safe for daily use on the face and body.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(63, 'Glow Girl Collagen Face Essence Cream (50ml)', 'glow-girl-collagen-face-essence-cream-50ml', 1, 15, NULL, 'GGS-00111001', 4000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978059-whatsapp-image-2026-12-10-at-113942.jpeg', '<p>Hydrate, firm, and brighten your complexion with the Glow Girl Collagen Face Essence Cream. This lightweight, collagen-infused daily moisturizer deeply nourishes the skin to smooth fine lines, restore elasticity, and leave your face with a soft, youthful glow.</p>', '<p>Give your skin the daily care it deserves with the Glow Girl Collagen Face Essence Cream (50ml), a rich yet fast-absorbing formula designed to revitalize dull, tired skin. Infused with collagen essence, this cream locks in moisture without feeling greasy, helping to improve skin firmness and smooth uneven texture for a radiant complexion.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Deep Hydration:</strong> Replenishes moisture to keep skin soft, supple, and plump all day.</li><li><strong>Anti-Aging &amp; Firming:</strong> Boosts skin elasticity to reduce the appearance of fine lines and wrinkles.</li><li><strong>Brightening Glow:</strong> Revitalizes tired-looking skin for a brighter, more even complexion.</li><li><strong>Gentle Formula:</strong> Suitable for daily facial care across normal, dry, and sensitive skin types.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(64, 'Glowmol Brightening Face Cream (50gm)', 'glowmol-brightening-face-cream-50gm', 2, 15, NULL, 'GGS-00111002', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978121-whatsapp-image-2026-12-10-at-113959.jpeg', '<p>Achieve a radiant, even complexion with the Glowmol Brightening Face Cream. Formulated to deeply nourish and moisturize, this daily cream helps fade dark spots, brighten dull or yellowish skin tones, and leave your skin glowing and protected.</p>', '<p>Revitalize your daily skincare routine with the Glowmol Brightening Face Cream (50gm), specifically crafted to target dullness, uneven tone, and dark spots. Its rich, nourishing formula absorbs smoothly into the skin to lock in moisture while working to brighten yellowish skin tones for a clearer, healthier-looking glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Brightens Skin Tone:</strong> Helps lift dullness and enhance natural radiance for a vibrant look.</li><li><strong>Evens Skin Complexion:</strong> Balances uneven skin tones for a smoother, more uniform appearance.</li><li><strong>Reduces Dark Spots:</strong> Targets discoloration and blemishes to reveal clearer skin.</li><li><strong>Deeply Nourishes &amp; Protects:</strong> Locks in essential hydration to keep skin soft, moisturized, and shielded against dryness.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(65, '+WIX+ Pure Essences Cream (50g / 1.76 fl. oz.)', 'wix-pure-essences-cream-50g-176-fl-oz', 3, 15, NULL, 'GGS-00111003', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978139-whatsapp-image-2026-12-10-at-114140.jpeg', '<p>Renew and brighten your complexion overnight with the +WIX+ Pure Essences Cream. Formulated for all skin types, this deeply hydrating nightly facial cream clears stubborn dark spots, smooths rough texture, and leaves your skin soft, supple, and glowing.</p>', '<p>Transform dull, uneven skin while you sleep with the +WIX+ Pure Essences Cream (50g), a rich, fast-absorbing nightly renewal treatment. Infused with pure essences, it targets stubborn blemishes, dark spots, and rough patches while forming a breathable moisture barrier that leaves your face looking smooth, elastic, and naturally radiant without feeling greasy.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Dark Spots &amp; Blemishes:</strong> Fades stubborn dark marks, hyperpigmentation, and uneven discoloration.</li><li><strong>Deep Nighttime Hydration:</strong> Locks in lasting moisture to soften rough skin and strengthen the skin barrier.</li><li><strong>Smooths &amp; Firms:</strong> Supports skin elasticity to improve texture and minimize the look of fine lines.</li><li><strong>Non-Greasy Radiance:</strong> Revitalizes tired skin for a healthy, natural glow suitable for all skin types.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(66, 'Glass Skin Spring Oil Free Moisturizer | Divine Brightening (Niacinamide + Ceramide, 50g / 1.72 fl. oz.)', 'glass-skin-spring-oil-free-moisturizer-divine-brightening-niacinamide-ceramide-50g-172-fl-oz', 4, 15, NULL, 'GGS-00111004', 3500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978167-whatsapp-image-2026-12-10-at-114416.jpeg', '<p>Achieve a luminous, dewy glow without the grease with the Glass Skin Spring Oil Free Moisturizer. Powered by Niacinamide and Ceramides, this lightweight daily moisturizer deeply hydrates, brightens uneven skin tone, and strengthens your skin barrier for a smooth, radiant finish.</p>', '<p>Give your skin weightless hydration and a healthy, translucent glow with the Glass Skin Spring Oil Free Moisturizer (50g). Formulated with Niacinamide and Ceramides, this fast-absorbing cream delivers essential moisture without clogging pores or leaving an oily residue, helping to fade dullness, refine skin texture, and reinforce your natural moisture barrier.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Oil-Free Hydration:</strong> Delivers lightweight, non-greasy moisture that keeps skin fresh and balanced all day.</li><li><strong>Divine Brightening:</strong> Infused with Niacinamide to visibly brighten dull skin, fade dark marks, and even out complexion.</li><li><strong>Barrier Strengthening:</strong> Enriched with Ceramides to lock in hydration and protect the skin barrier from dryness.</li><li><strong>Smooth Glass-Skin Finish:</strong> Refines uneven texture to leave skin looking plump, clear, and naturally luminous.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(67, 'Vivida Firming & Brightening Face Cream (Vitamin C + E + Ginger + Turmeric + Ginseng)', 'vivida-firming-brightening-face-cream-vitamin-c-e-ginger-turmeric-ginseng', 5, 15, NULL, 'GGS-00111005', 2500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978196-whatsapp-image-2026-12-10-at-114926.jpeg', '<p>Firm, brighten, and revitalize your skin with the Vivida Firming &amp; Brightening Face Cream. Enriched with Vitamin C, Vitamin E, Ginger, Turmeric, and Ginseng, this nourishing daily cream boosts elasticity, fades dullness, and leaves your complexion smooth and radiant.</p>', '<p>Awaken tired, aging skin with the Vivida Firming &amp; Brightening Face Cream, a potent botanical and vitamin-rich formula designed to restore youthful firmness and glow. Combining antioxidant Vitamins C and E with natural extracts of Ginger, Turmeric, and Ginseng, it works to lift dullness, improve skin elasticity, and protect against environmental stressors.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Firms &amp; Tightens:</strong> Infused with Ginseng and Ginger to support skin elasticity and reduce sagging.</li><li><strong>Brightens Complexion:</strong> Powered by Vitamin C and Turmeric to fade dark spots and revive dull skin.</li><li><strong>Antioxidant Protection:</strong> Enriched with Vitamin E to nourish, soothe, and defend against daily skin damage.</li><li><strong>Smooth &amp; Hydrating:</strong> Absorbs cleanly to leave skin feeling soft, supple, and refreshed.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(68, 'Royal Secret Glow Intensive Glow Brightening Cream (50g)', 'royal-secret-glow-intensive-glow-brightening-cream-50g', 6, 15, NULL, 'GGS-00111006', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978236-whatsapp-image-2026-12-10-at-115133.jpeg', '<p>Unlock a luminous, youthful complexion with the Royal Secret Glow Intensive Glow Brightening Cream. Formulated to deeply hydrate and revitalize dull skin, this rich daily cream evens out skin tone and leaves your face with a soft, radiant glow.</p>', '<p>Treat your skin to intensive radiance with the Royal Secret Glow Intensive Glow Brightening Cream (50g). Crafted to restore vibrancy and smoothness, this silky moisturizing cream melts effortlessly into the skin to fade uneven tone, soften fine lines, and deliver lasting hydration for a healthy, youthful finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Intensive Brightening:</strong> Lifts dullness and enhances natural luminosity for a glowing complexion.</li><li><strong>Youthful Radiance:</strong> Nourishes and plumps skin to promote a smoother, younger-looking appearance.</li><li><strong>Evens Skin Tone:</strong> Helps balance discoloration and blotchiness for a uniform finish.</li><li><strong>Rich Daily Moisture:</strong> Locks in hydration to keep skin feeling velvety soft all day.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(69, 'Glow Plus Face Cream SPF 50 | For Glowing and Extra Whitening (50g)', 'glow-plus-face-cream-spf-50-for-glowing-and-extra-whitening-50g', 7, 15, NULL, 'GGS-00111007', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978273-whatsapp-image-2026-12-10-at-115146.jpeg', '<p>Brighten, smooth, and protect your skin in one step with the Glow Plus Face Cream SPF 50. Formulated to target acne, dark spots, melasma, and wrinkles, this multi-action cream promotes skin renewal while shielding your face from harmful UV rays.</p>', '<p>Give your skin complete daily care and sun defense with the Glow Plus Face Cream SPF 50 (50g). Designed to tackle stubborn pigmentation and signs of aging, its multi-benefit formula works to fade dark marks, calm redness, and support healthy cell renewal—all while providing high-level SPF 50 sun protection.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Acne &amp; Dark Spots:</strong> Helps reduce breakouts, fade blemishes, and target stubborn melasma.</li><li><strong>High Sun Protection:</strong> Built-in SPF 50 shields skin against UV damage and prevents new dark spots from forming.</li><li><strong>Anti-Aging &amp; Anti-Wrinkle:</strong> Supports skin cell renewal to smooth fine lines and maintain firmness.</li><li><strong>Calms Redness:</strong> Soothes irritated skin while promoting a brighter, clearer complexion.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(70, 'Speed Glow Brightening Face Cream | For Glowing and Yellow Skin Tone', 'speed-glow-brightening-face-cream-for-glowing-and-yellow-skin-tone', 8, 15, NULL, 'GGS-00111008', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978310-whatsapp-image-2026-12-10-at-115201.jpeg', '<p>Refresh dull, yellowish skin tones fast with the Speed Glow Brightening Face Cream. Designed to brighten and balance your complexion, this nourishing daily moisturizer restores natural radiance and leaves skin looking clear, smooth, and healthy.</p>', '<p>Bring instant vitality back to tired-looking skin with the Speed Glow Brightening Face Cream. Specifically formulated to correct dull and yellowish skin tones, this smooth, fast-absorbing cream hydrates deeply while working to brighten discoloration and promote an even, luminous glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Corrects Yellow &amp; Dull Tones:</strong> Targets sallowness to reveal a fresher, brighter complexion.</li><li><strong>Fast Radiance Boost:</strong> Enhances skin clarity and natural glow with consistent daily use.</li><li><strong>Evens Complexion:</strong> Helps smooth out uneven patches and minor discoloration.</li><li><strong>Lightweight Hydration:</strong> Keeps skin soft, moisturized, and comfortable without heavy residue.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(71, 'DrLolo Lavenda Glow Cream (50g)', 'drlolo-lavenda-glow-cream-50g', 9, 15, NULL, 'GGS-00111009', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978340-whatsapp-image-2026-12-10-at-115212.jpeg', '<p>Target blemishes, freckles, and uneven pigmentation with the DrLolo Lavenda Glow Cream. Formulated to treat acne and fade melasma and dark spots, this daily restorative cream leaves your skin clearer, smoother, and naturally glowing.</p>', '<p>Achieve a clearer, more balanced complexion with the DrLolo Lavenda Glow Cream (50g). Specially formulated to address stubborn skin concerns, this targeted cream works to calm active acne while visibly fading freckles, melasma, and dark spots for a smooth, luminous finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Treats Acne:</strong> Helps clear breakouts and prevent new blemishes from forming.</li><li><strong>Anti-Melasma Action:</strong> Targets deep pigmentation and patchy discoloration for a more uniform tone.</li><li><strong>Fades Freckles &amp; Dark Spots:</strong> Lightens stubborn marks and sunspots to reveal brighter skin.</li><li><strong>Soothing Daily Care:</strong> Gently nourishes skin while restoring clarity and natural radiance.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(72, 'De Blanche Visible Whitening Cream (New Improved Formula, 50g / 1.7 oz.)', 'de-blanche-visible-whitening-cream-new-improved-formula-50g-17-oz', 10, 15, NULL, 'GGS-00111010', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978369-whatsapp-image-2026-12-10-at-115507.jpeg', '<p>Reveal a clearer, brighter, and younger-looking complexion with the De Blanche Visible Whitening Cream. Formulated to fade dark spots, dark circles, and fine lines, this daily cream refreshes and evens out your skin tone for a smooth, luminous glow.</p>', '<p>Restore clarity and radiance to your skin with the De Blanche Visible Whitening Cream (50g), crafted with a new and improved formula for visible results. Designed to target stubborn discoloration and signs of fatigue, it helps fade dark spots, under-eye dark circles, and wrinkles while leaving your skin feeling hydrated, fresh, and rejuvenated.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Fades Dark Spots &amp; Circles:</strong> Targets stubborn dark marks, hyperpigmentation, and under-eye dark circles.</li><li><strong>Visible Brightening:</strong> Evens out skin tone to reveal a clearer, more radiant complexion.</li><li><strong>Anti-Wrinkle Care:</strong> Helps smooth fine lines for a firmer, younger-looking appearance.</li><li><strong>Refreshing Hydration:</strong> Nourishes skin to leave it feeling soft, revitalized, and fresh all day.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(73, 'Nax Glow & Moisture SPF 50 Sunscreen Cream (50g)', 'nax-glow-moisture-spf-50-sunscreen-cream-50g', 11, 16, NULL, 'GGS-00111011', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978406-whatsapp-image-2026-12-10-at-120934.jpeg', '<p>Shield and hydrate your skin every day with the Nax Glow &amp; Moisture SPF 50 Sunscreen Cream. This lightweight, non-greasy formula blocks daily UV damage while keeping your skin soft, moisturized, and protected without feeling heavy.</p>', '<p>Keep your skin safe from sun damage and dryness with the Nax Glow &amp; Moisture SPF 50 Sunscreen Cream (50g). Built for comfortable everyday wear, its non-greasy texture absorbs cleanly into the skin to deliver high-level SPF 50 sun protection alongside lasting moisture for a healthy, natural glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High SPF 50 Protection:</strong> Shields skin from daily UV rays to prevent sunburn and premature aging.</li><li><strong>Non-Greasy Formula:</strong> Absorbs smoothly without leaving a heavy, sticky, or oily residue.</li><li><strong>Glow &amp; Moisture:</strong> Locks in hydration to leave skin feeling soft, supple, and refreshed.</li><li><strong>Everyday Defense:</strong> Protects the skin barrier against harsh sun exposure and environmental stress.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(74, 'Royal Secret Tinted Sunscreen SPF 50+ PA+++ (with Niacinamide & Vitamin E, 50ml)', 'royal-secret-tinted-sunscreen-spf-50-pa-with-niacinamide-vitamin-e-50ml', 6, 16, NULL, 'GGS-00111012', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978439-whatsapp-image-2026-12-10-at-120946.jpeg', '<p>Protect and perfect your skin in one step with the Royal Secret Tinted Sunscreen SPF 50+. Enriched with Niacinamide and Vitamin E, this paraben-free, broad-spectrum tinted sunscreen shields against UVA/UVB rays while blending smoothly to even out your complexion.</p>', '<p>Simplify your morning routine with the Royal Secret Tinted Sunscreen SPF 50+ (50ml), a skin-loving sun shield designed for all skin types. Offering broad-spectrum UVA+UVB and PA+++ protection, its lightweight tinted formula evens out skin tone while Niacinamide and Vitamin E work to brighten, nourish, and defend your skin without parabens.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Broad-Spectrum SPF 50+ PA+++:</strong> Delivers strong daily defense against both UVA and UVB rays.</li><li><strong>Natural Tinted Coverage:</strong> Blends seamlessly to blur imperfections and even out skin tone.</li><li><strong>Niacinamide &amp; Vitamin E:</strong> Brightens dullness, supports the skin barrier, and provides antioxidant care.</li><li><strong>Paraben-Free &amp; Gentle:</strong> Clean, lightweight formula suitable for all skin types.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(75, 'La Purrona Sun Protection SPF 50+ PA++++ | High UV Protection All-Day Sun Shield (50ml)', 'la-purrona-sun-protection-spf-50-pa-high-uv-protection-all-day-sun-shield-50ml', 12, 16, NULL, 'GGS-00111013', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978478-whatsapp-image-2026-12-10-at-121031.jpeg', '<p>Enjoy reliable, all-day sun defense with La Purrona Sun Protection SPF 50+ PA++++. Suitable for all skin types, this high-protection sunscreen shields your skin against intense UVA and UVB rays to prevent sun damage and keep your complexion healthy.</p>', '<p>Step into the sun with confidence using La Purrona Sun Protection SPF 50+ PA++++ (50ml), an all-day sun shield engineered for high-performance UV defense. Formulated to suit all skin types, it provides maximum protection against sunburn, tanning, and sun-induced aging while keeping skin comfortable throughout the day.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Maximum UV Defense:</strong> Rated SPF 50+ and PA++++ for superior protection against UVA and UVB rays.</li><li><strong>All-Day Sun Shield:</strong> Long-lasting formula helps prevent sunspots, sunburn, and premature skin aging.</li><li><strong>Suitable for All Skin Types:</strong> Gentle, well-balanced wear designed for daily facial and outdoor protection.</li><li><strong>Smooth Application:</strong> Glides on comfortably without clogging pores or feeling heavy.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(76, 'Glowmol SPF 50+ Gel PA+++ | Broad-Spectrum Sunscreen (50g / 1.7 oz.)', 'glowmol-spf-50-gel-pa-broad-spectrum-sunscreen-50g-17-oz', 2, 16, NULL, 'GGS-00111014', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978506-whatsapp-image-2026-12-10-at-121429.jpeg', '<p>Stay protected even in heat and humidity with the Glowmol SPF 50+ Gel PA+++. Formulated with Micronized Zinc Oxide, this lightweight, non-greasy gel sunscreen resists sweat while delivering broad-spectrum UVA &amp; UVB protection for all skin types.</p>', '<p>Beat the heat without sacrificing sun protection using the Glowmol SPF 50+ Gel PA+++ (50g). Powered by Micronized Zinc Oxide, Avobenzone, and Sulisobenzone, this fast-absorbing gel is specially crafted to hold up in humid weather and during excessive sweating—leaving a breathable, non-greasy finish across all skin types.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Sweat &amp; Humidity Resistant:</strong> Ideal for hot, humid weather and active days with excessive sweating.</li><li><strong>Broad-Spectrum SPF 50+ PA+++:</strong> Combines Micronized Zinc Oxide with UV filters to block both UVA and UVB rays.</li><li><strong>Lightweight Gel Texture:</strong> Absorbs rapidly with zero greasiness, stickiness, or heavy white cast.</li><li><strong>For All Skin Types:</strong> Breathable, pore-friendly formula comfortable for oily, combination, and dry skin.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(77, 'Vivida Sunscreen Spray SPF 50+ PA+++ | Brighten Skin (100ml / 3.52 fl. oz.)', 'vivida-sunscreen-spray-spf-50-pa-brighten-skin-100ml-352-fl-oz', 5, 16, NULL, 'GGS-00111015', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978647-whatsapp-image-2026-12-10-at-124951.jpeg', '<p>Refresh, brighten, and protect your skin on the go with the Vivida Sunscreen Spray SPF 50+. Designed in a compact, portable spray bottle, this lightweight mist delivers high-level sun defense while boosting skin radiance anywhere, anytime.</p>', '<p>Make sun protection effortless throughout the day with the Vivida Sunscreen Spray SPF 50+ PA+++ (100ml). Packaged in a travel-friendly spray bottle for easy, mess-free application, this fine mist shields your skin from harsh UV rays while helping to brighten your complexion without ruining makeup or leaving a heavy residue.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High SPF 50+ PA+++ Protection:</strong> Guards skin against daily UV rays to prevent sunburn and sun damage.</li><li><strong>Brightens Skin:</strong> Enhances natural radiance for a fresh, luminous complexion.</li><li><strong>Compact &amp; Portable:</strong> Convenient spray format fits easily in your bag for quick, mess-free reapplication on the go.</li><li><strong>Lightweight Mist:</strong> Absorbs quickly without feeling sticky, greasy, or heavy on the skin.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(78, 'Nax Glow & Moisture Sunscreen Stick SPF 50 (20g)', 'nax-glow-moisture-sunscreen-stick-spf-50-20g', 11, 16, NULL, 'GGS-00111016', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978597-whatsapp-image-2026-12-10-at-122143.jpeg', '<p>Swipe on effortless UV protection and hydration with the Nax Glow &amp; Moisture Sunscreen Stick SPF 50. This portable, mess-free sun stick glides smoothly onto the skin to block harmful UV rays while locking in moisture for a healthy, natural glow.</p>', '<p>Keep your skin protected and hydrated wherever you go with the Nax Glow &amp; Moisture Sunscreen Stick SPF 50 (20g). Designed for zero-mess, hands-free application, this smooth-gliding stick forms an invisible shield against daily UV exposure while moisturizing dry areas to leave skin soft, comfortable, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Mess-Free Stick Application:</strong> Glides easily onto the face and body without getting your hands sticky.</li><li><strong>SPF 50 UV Protection:</strong> Shields skin from harmful sun exposure to help prevent sunburn and premature aging.</li><li><strong>Moisturizes &amp; Glows:</strong> Hydrates dry skin while leaving a smooth, healthy-looking glow.</li><li><strong>Pocket-Sized Convenience:</strong> Compact 20g twist-up tube makes reapplying sunscreen effortless anywhere.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(79, '+WIX+ The Super Sunscreen | Multi-Defense UV Protector SPF 50+ PA++++ (60g / 2.1 fl. oz.)', 'wix-the-super-sunscreen-multi-defense-uv-protector-spf-50-pa-60g-21-fl-oz', 3, 16, NULL, 'GGS-00111017', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978621-whatsapp-image-2026-12-10-at-122322.jpeg', '<p>Defend your skin against intense sun exposure with +WIX+ The Super Sunscreen SPF 50+ PA++++. This broad-spectrum, multi-defense UV protector delivers maximum UVA and UVB coverage to shield your complexion from sunburn, dark spots, and premature aging.</p>', '<p>Give your skin powerhouse daily defense with +WIX+ The Super Sunscreen (60g), a broad-spectrum multi-defense UV protector built for reliable sun care. Rated SPF 50+ and PA++++, its smooth, comfortable formula blocks both burning UVB rays and aging UVA rays to keep your skin protected, calm, and healthy under the sun.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Broad-Spectrum SPF 50+ PA++++:</strong> Provides maximum-level defense against both UVA and UVB rays.</li><li><strong>Multi-Defense UV Protection:</strong> Helps prevent sunburn, sun-induced dark spots, and premature skin aging.</li><li><strong>Smooth Everyday Wear:</strong> Spreads evenly across the skin without feeling heavy or greasy.</li><li><strong>Generous 60g Size:</strong> Ideal for daily facial and neck sun protection.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(80, 'RYN Essence Perfect Sunscreen SPF 50 | UVA/UVB High Protection (50ml / 1.70 oz.)', 'ryn-essence-perfect-sunscreen-spf-50-uvauvb-high-protection-50ml-170-oz', 13, 16, NULL, 'GGS-00111018', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978690-whatsapp-image-2026-12-10-at-125043.jpeg', '<p>Calm, hydrate, and shield your skin daily with the RYN Essence Perfect Sunscreen SPF 50. Offering high UVA/UVB protection, this soothing and moisturizing sunscreen defends against sun damage while keeping your skin soft, comfortable, and balanced.</p>', '<p>Protect and pamper your skin in a single step with the RYN Essence Perfect Sunscreen SPF 50 (50ml). Formulated to deliver high-level UVA and UVB defense alongside soothing hydration, this gentle daily sunscreen helps prevent sun irritation and dryness while leaving your complexion smooth and refreshed.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High UVA/UVB Protection:</strong> Rated SPF 50 to guard skin against sunburn and daily UV damage.</li><li><strong>Soothing Formula:</strong> Calms sun-stressed skin to keep your complexion comfortable outdoors.</li><li><strong>Deeply Moisturizing:</strong> Replenishes hydration to prevent dryness and flakiness under the sun.</li><li><strong>Gentle Daily Care:</strong> Lightweight texture suitable for comfortable everyday wear.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(81, 'Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml)', 'glass-skin-spring-pigment-control-sunscreen-spf-50-pa-100ml', 4, 16, NULL, 'GGS-00111019', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978717-whatsapp-image-2026-12-10-at-130044.jpeg', '<p>Prevent dark spots and achieve a radiant, invisible finish with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++. Infused with antioxidants, this hydrating daily sunscreen protects against UVA/UVB rays with zero white cast for a smooth glass-skin glow.</p>', '<p>Shield your skin from sun-induced pigmentation while maintaining a luminous, natural look with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml). Formulated with anti-aging antioxidants and hydrating ingredients, it blends seamlessly into all skin tones with an invisible, no-white-cast finish that leaves skin plump, protected, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Dark Spot &amp; Pigment Control:</strong> High SPF 50+ PA++++ defense helps prevent sunspots, melasma, and uneven darkening.</li><li><strong>Invisible Finish (No White Cast):</strong> Blends cleanly into all skin tones without leaving chalky residue.</li><li><strong>Hydrates &amp; Moisturizes:</strong> Locks in moisture to create a smooth, dewy glass-skin complexion.</li><li><strong>Anti-Aging &amp; Antioxidants:</strong> Protects skin against free radicals and premature sun-induced aging.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(82, 'Vivida Chamomile Beauty Soap | Firming & Brightening (120g)', 'vivida-chamomile-beauty-soap-firming-brightening-120g', 5, 13, NULL, 'GGS-00111020', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978749-whatsapp-image-2026-12-10-at-131248.jpeg', '<p>Cleanse, soothe, and brighten your skin with the Vivida Chamomile Beauty Soap. Infused with calming chamomile extracts, this gentle daily cleansing bar helps firm skin texture, lift dullness, and leave your complexion feeling soft, fresh, and radiant.</p>', '<p>Elevate your daily cleansing routine with the Vivida Chamomile Beauty Soap (120g), crafted to purify while keeping skin calm and hydrated. Enriched with soothing chamomile, its rich lather gently washes away dirt and excess oil while supporting firmer, brighter, and more even-toned skin without stripping natural moisture.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Calms &amp; Soothes:</strong> Infused with chamomile extract to comfort sensitive or irritated skin.</li><li><strong>Firming &amp; Brightening:</strong> Helps tone skin texture and revive dull complexions for a healthy glow.</li><li><strong>Gentle Daily Cleansing:</strong> Removes impurities cleanly without leaving skin tight or dry.</li><li><strong>Soft, Smooth Finish:</strong> Leaves face and body feeling refreshed, balanced, and velvety soft.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(83, 'Vivida Extra Glow Soap | Honey + Milk', 'vivida-extra-glow-soap-honey-milk', 5, 13, NULL, 'GGS-00111021', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978771-whatsapp-image-2026-12-10-at-132159.jpeg', '<p>Nourish and illuminate your skin every wash with the Vivida Extra Glow Soap (Honey + Milk). Blended with moisturizing honey and creamy milk extracts, this rich bar gently cleanses, softens rough texture, and boosts natural radiance for a healthy, supple glow.</p>', '<p>Treat your skin to deep nourishment and luminosity with the Vivida Extra Glow Soap. Combining the natural humectant power of honey with soothing milk proteins, this creamy cleansing bar melts away impurities while locking in moisture to leave dry, dull skin feeling silky smooth and visibly brighter.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Extra Glow Radiance:</strong> Lifts dullness to reveal a brighter, more luminous complexion.</li><li><strong>Deep Honey &amp; Milk Hydration:</strong> Replenishes lost moisture and softens dry, rough skin patches.</li><li><strong>Gentle Exfoliation &amp; Renewal:</strong> Milk extracts help smooth uneven texture for a refined finish.</li><li><strong>Creamy, Nourishing Lather:</strong> Cleanses thoroughly while keeping skin barrier soft and conditioned.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(84, 'Original Saffron Soap', 'original-saffron-soap', NULL, 13, NULL, 'GGS-00111022', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978803-whatsapp-image-2026-12-10-at-135344.jpeg', '<p>Brighten your complexion and fade dark marks naturally with the Original Saffron Soap. Enriched with pure saffron extracts, this revitalizing beauty bar helps even out skin tone, clear blemishes, and restore a warm, healthy glow.</p>', '<p>Experience timeless herbal skincare with the Original Saffron Soap, formulated to rejuvenate tired, uneven skin. Packed with antioxidant-rich saffron extracts, this gentle cleansing bar works to fade stubborn dark spots, refine pores, and enhance skin clarity—leaving your face and body radiant and refreshed.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Natural Skin Brightening:</strong> Infused with saffron to revive dull skin and boost natural luminosity.</li><li><strong>Fades Dark Spots &amp; Blemishes:</strong> Targets uneven pigmentation, acne marks, and sun discoloration.</li><li><strong>Antioxidant Protection:</strong> Helps defend skin against environmental stressors and premature dullness.</li><li><strong>Daily Face &amp; Body Care:</strong> Produces a rich, soothing lather suitable for everyday cleansing.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(85, 'Pearl Essence Soap | Skin Silk, Whitening and Nourish Series', 'pearl-essence-soap-skin-silk-whitening-and-nourish-series', NULL, 13, NULL, 'GGS-00111023', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978833-whatsapp-image-2026-12-10-at-141057.jpeg', '<p>Achieve silky-smooth, luminous skin with the Pearl Essence Soap. Formulated with nourishing pearl extracts, this brightening cleansing bar gently polishes away dullness, deeply hydrates, and leaves your skin soft, even-toned, and radiant.</p>', '<p>Pamper your skin with the Pearl Essence Soap from the Skin Silk, Whitening and Nourish Series. Infused with mineral-rich pearl essence, this moisturizing bar creates a luxurious lather that cleanses impurities while helping to brighten uneven skin tone and leave your complexion feeling remarkably smooth and hydrated.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Brightening Pearl Essence:</strong> Enhances skin clarity and promotes a luminous, even complexion.</li><li><strong>Silky-Smooth Texture:</strong> Gently conditions skin to leave it feeling soft, supple, and refined.</li><li><strong>Deeply Nourishing:</strong> Helps maintain moisture balance so skin never feels dry after washing.</li><li><strong>Gentle Everyday Formula:</strong> Suitable for daily use on both the face and body.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(86, 'La Vista Organic Glutathione & Kojic Lightening Soap', 'la-vista-organic-glutathione-kojic-lightening-soap', 14, 13, NULL, 'GGS-00111024', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978886-whatsapp-image-2026-12-10-at-152457.jpeg', '<p>Target stubborn dark spots and uneven skin tone with the La Vista Organic Glutathione &amp; Kojic Lightening Soap. Powered by Glutathione and Kojic Acid, this dual-action cleansing bar gently exfoliates, brightens discoloration, and reveals a clearer, glowing complexion.</p>', '<p>Reveal brighter, more even-toned skin with the La Vista Organic Glutathione &amp; Kojic Lightening Soap. Combining two proven brightening ingredients—Glutathione and Kojic Acid—this dual-layered bar washes away dead skin cells and impurities while visibly fading dark marks, hyperpigmentation, and sunspots for a smooth, radiant finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Dual Brightening Power:</strong> Combines Glutathione and Kojic Acid to fade stubborn dark spots and uneven tone.</li><li><strong>Gentle Exfoliation:</strong> Helps slough off dull surface skin cells to promote fresh, clear skin renewal.</li><li><strong>Evens Complexion:</strong> Targets hyperpigmentation, blemish marks, and discoloration across face and body.</li><li><strong>Clean &amp; Refreshing Wash:</strong> Leaves skin feeling deeply cleansed, smooth, and luminous.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(87, '+WIX+ Natural Essence Bamboo Charcoal Soap | Cleaning and Moisturizing (3 x 100g)', 'wix-natural-essence-bamboo-charcoal-soap-cleaning-and-moisturizing-3-x-100g', 3, 13, NULL, 'GGS-00111025', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978977-whatsapp-image-2026-12-10-at-160959.jpeg', '<p>Deeply purify pores without drying out your skin with the +WIX+ Natural Essence Bamboo Charcoal Soap. Infused with activated bamboo charcoal, this 3-piece cleansing bar set draws out excess oil, dirt, and impurities while keeping your skin balanced, soft, and hydrated.</p>', '<p>Give your skin a refreshing deep clean with the +WIX+ Natural Essence Bamboo Charcoal Soap (3 x 100g). Formulated with natural bamboo charcoal, these rich cleansing bars act like a magnet for daily grime, blackheads, and excess sebum—leaving your face and body clear, smooth, and comfortably moisturized after every wash.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Deep Pore Detox:</strong> Activated bamboo charcoal draws out trapped dirt, toxins, and excess oil.</li><li><strong>Cleansing &amp; Moisturizing:</strong> Purifies skin thoroughly while locking in essential moisture to prevent dryness.</li><li><strong>Controls Shine &amp; Breakouts:</strong> Helps keep oily and acne-prone skin balanced, fresh, and clear.</li><li><strong>Value 3-Pack:</strong> Includes three 100g bars ideal for daily face and body care.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(88, '+WIX+ Cleansing Detox Pomegranate Soap | Antibacterial & Clarifying (3 x 100g)', 'wix-cleansing-detox-pomegranate-soap-antibacterial-clarifying-3-x-100g', 3, 13, NULL, 'GGS-00111026', 1400.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796979012-whatsapp-image-2026-12-10-at-161657-1.jpeg', '<p>Detoxify, clarify, and brighten your skin with the +WIX+ Cleansing Detox Pomegranate Soap. Enriched with antioxidant pomegranate extracts, this antibacterial 3-piece soap set gently purifies pores, calms blemishes, and leaves your complexion fresh and radiant.</p>', '<p>Revitalize dull, congested skin with the +WIX+ Cleansing Detox Pomegranate Soap (3 x 100g). Powered by natural pomegranate extracts, this clarifying and antibacterial cleansing bar washes away bacteria and daily buildup while delivering rich antioxidants to brighten your skin tone and restore a clean, healthy glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Antibacterial &amp; Clarifying:</strong> Helps fight blemish-causing bacteria to keep skin clean and breakout-free.</li><li><strong>Antioxidant Detox:</strong> Pomegranate extracts neutralize daily impurities and revive tired-looking skin.</li><li><strong>Natural Brightening:</strong> Promotes a clearer, more luminous complexion with regular use.</li><li><strong>Value 3-Pack:</strong> Comes with three 100g bars suitable for daily face and body cleansing.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(89, 'Manjano Soap | Enriched with Turmeric (Anti-Dark Spots & Anti-Aging)', 'manjano-soap-enriched-with-turmeric-anti-dark-spots-anti-aging', 15, 13, NULL, 'GGS-00111027', 800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796979091-whatsapp-image-2026-12-10-at-162003.jpeg', '<p>Fade stubborn dark areas and restore an even, youthful glow with Manjano Soap. Enriched with natural turmeric, this moisturizing cleansing bar targets dark spots, knuckles, underarms, and inner thighs while smoothing fine lines and keeping skin soft.</p>', '<p>Achieve a clearer, more uniform skin tone from head to toe with Manjano Soap, a deeply moisturizing beauty bar enriched with pure turmeric. Formulated to tackle stubborn hyperpigmentation and early signs of aging, it gently fades dark marks on both the face and body while leaving skin nourished, supple, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Stubborn Dark Areas:</strong> Targets dark spots, dark knuckles, underarms, necks, and inner thighs.</li><li><strong>Anti-Aging &amp; Smoothing:</strong> Infused with antioxidant turmeric to help soften fine lines and improve skin elasticity.</li><li><strong>Extra Skin Moisturizing:</strong> Hydrates and conditions skin so it feels soft and smooth after every wash.</li><li><strong>Evens Complexion:</strong> Restores natural brightness and clarity across uneven skin tones.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0);

--
-- Triggers `su_products`
--
DELIMITER $$
CREATE TRIGGER `trg_su_products_default_category_insert` BEFORE INSERT ON `su_products` FOR EACH ROW BEGIN
                IF NEW.category_id IS NULL THEN
                    SET NEW.category_id = (SELECT id FROM su_product_categories WHERE is_default = 1 LIMIT 1);
                END IF;
            END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_su_products_default_category_update` BEFORE UPDATE ON `su_products` FOR EACH ROW BEGIN
                IF NEW.category_id IS NULL THEN
                    SET NEW.category_id = (SELECT id FROM su_product_categories WHERE is_default = 1 LIMIT 1);
                END IF;
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_attributes`
--

CREATE TABLE `su_product_attributes` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_attribute_values`
--

CREATE TABLE `su_product_attribute_values` (
  `id` int(10) UNSIGNED NOT NULL,
  `attribute_id` int(10) UNSIGNED NOT NULL,
  `value` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_categories`
--

CREATE TABLE `su_product_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_product_categories`
--

INSERT INTO `su_product_categories` (`id`, `name`, `slug`, `parent_id`, `icon`, `featured_image`, `banner_image`, `description`, `is_default`, `created_at`) VALUES
(11, 'General Skincare', 'uncategorized', NULL, NULL, NULL, NULL, NULL, 1, '2026-12-10 08:11:18'),
(12, 'Masks & Exfoliants', 'masks-exfoliants', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(13, 'Cleansers', 'cleansers', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(14, 'Serums', 'serums', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(15, 'Moisturizers', 'moisturizers', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(16, 'Sun Care', 'sun-care', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(17, 'Trending on Social', 'trending-on-social', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 11:47:36'),
(18, 'Best Sellers', 'best-sellers', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 11:48:16');

--
-- Triggers `su_product_categories`
--
DELIMITER $$
CREATE TRIGGER `trg_su_product_categories_protect_default` BEFORE DELETE ON `su_product_categories` FOR EACH ROW BEGIN
                IF OLD.is_default = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'The default category cannot be deleted. Set another category as default first.';
                END IF;
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_category`
--

CREATE TABLE `su_product_category` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_product_category`
--

INSERT INTO `su_product_category` (`product_id`, `category_id`) VALUES
(50, 12),
(51, 12),
(52, 12),
(53, 13),
(54, 13),
(55, 14),
(56, 14),
(57, 14),
(58, 15),
(59, 15),
(60, 16),
(61, 16),
(62, 12),
(62, 13),
(62, 18),
(63, 12),
(63, 15),
(63, 16),
(63, 17),
(64, 11),
(64, 15),
(64, 17),
(65, 11),
(65, 14),
(65, 15),
(65, 18),
(66, 13),
(66, 15),
(66, 18),
(67, 11),
(67, 12),
(67, 13),
(67, 15),
(68, 11),
(68, 15),
(69, 14),
(69, 15),
(69, 16),
(69, 17),
(70, 15),
(70, 16),
(70, 17),
(70, 18),
(71, 13),
(71, 15),
(72, 11),
(72, 15),
(72, 16),
(72, 18),
(73, 12),
(73, 16),
(73, 18),
(74, 14),
(74, 16),
(74, 17),
(74, 18),
(75, 13),
(75, 16),
(75, 18),
(76, 14),
(76, 16),
(77, 11),
(77, 13),
(77, 16),
(77, 18),
(78, 13),
(78, 16),
(79, 11),
(79, 16),
(80, 15),
(80, 16),
(81, 14),
(81, 15),
(81, 16),
(81, 17),
(82, 11),
(82, 13),
(82, 15),
(82, 18),
(83, 13),
(83, 14),
(83, 16),
(84, 13),
(84, 18),
(85, 13),
(85, 16),
(85, 17),
(85, 18),
(86, 13),
(86, 15),
(86, 18),
(87, 12),
(87, 13),
(87, 15),
(87, 17),
(88, 13),
(88, 18),
(89, 11),
(89, 13),
(89, 16);

-- --------------------------------------------------------

--
-- Table structure for table `su_product_label`
--

CREATE TABLE `su_product_label` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `label_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_labels`
--

CREATE TABLE `su_product_labels` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `color_code` varchar(7) DEFAULT '#000000',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_purpose`
--

CREATE TABLE `su_product_purpose` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `purpose_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_product_purpose`
--

INSERT INTO `su_product_purpose` (`product_id`, `purpose_id`) VALUES
(53, 1),
(54, 1),
(55, 1),
(56, 1),
(57, 1),
(58, 1),
(59, 1);

-- --------------------------------------------------------

--
-- Table structure for table `su_product_purposes`
--

CREATE TABLE `su_product_purposes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `position` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_product_purposes`
--

INSERT INTO `su_product_purposes` (`id`, `name`, `slug`, `position`) VALUES
(1, 'Face', 'face', 10),
(2, 'Body', 'body', 20),
(3, 'Lips', 'lips', 30),
(4, 'Eye Area', 'eye-area', 40),
(5, 'Hands & Feet', 'hands-and-feet', 50);

-- --------------------------------------------------------

--
-- Table structure for table `su_product_relationships`
--

CREATE TABLE `su_product_relationships` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `related_product_id` int(10) UNSIGNED NOT NULL,
  `relationship_type` enum('related','complementary') NOT NULL,
  `position` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_reviews`
--

CREATE TABLE `su_product_reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_store`
--

CREATE TABLE `su_product_store` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_variants`
--

CREATE TABLE `su_product_variants` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_code` varchar(150) DEFAULT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `min_price` decimal(12,2) DEFAULT NULL,
  `cost_price` decimal(12,2) DEFAULT NULL,
  `price_ugx` decimal(12,2) DEFAULT NULL,
  `sale_price_ugx` decimal(12,2) DEFAULT NULL,
  `min_price_ugx` decimal(12,2) DEFAULT NULL,
  `cost_price_ugx` decimal(12,2) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `variant_signature` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_product_variant_attributes`
--

CREATE TABLE `su_product_variant_attributes` (
  `id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED NOT NULL,
  `attribute_id` int(10) UNSIGNED NOT NULL,
  `attribute_value_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_quotations`
--

CREATE TABLE `su_quotations` (
  `id` int(10) UNSIGNED NOT NULL,
  `quotation_code` varchar(50) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `prepared_by` int(10) UNSIGNED DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('draft','sent','accepted','rejected','expired','converted') NOT NULL DEFAULT 'draft',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(10) NOT NULL DEFAULT 'KES',
  `valid_until` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `converted_order_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_quotation_items`
--

CREATE TABLE `su_quotation_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `quotation_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `item_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL,
  `total` decimal(12,2) GENERATED ALWAYS AS (`unit_price` * `quantity`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_referral_codes`
--

CREATE TABLE `su_referral_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(32) NOT NULL,
  `reward_type` enum('wallet','loyalty_points') NOT NULL DEFAULT 'loyalty_points',
  `reward_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `referred_reward_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `clicks` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_referral_events`
--

CREATE TABLE `su_referral_events` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_code_id` int(10) UNSIGNED NOT NULL,
  `referrer_user_id` int(10) UNSIGNED NOT NULL,
  `referred_user_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('pending','qualified','rewarded','cancelled') NOT NULL DEFAULT 'pending',
  `reward_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `rewarded_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_registers`
--

CREATE TABLE `su_registers` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_register_sessions`
--

CREATE TABLE `su_register_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `register_id` int(10) UNSIGNED DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `attendance_id` int(10) UNSIGNED DEFAULT NULL,
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` int(10) UNSIGNED DEFAULT NULL,
  `opening_float` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expected_cash` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expected_mpesa` decimal(12,2) NOT NULL DEFAULT 0.00,
  `declared_cash` decimal(12,2) DEFAULT NULL,
  `cash_variance` decimal(12,2) DEFAULT NULL,
  `first_order_id` int(10) UNSIGNED DEFAULT NULL,
  `last_order_id` int(10) UNSIGNED DEFAULT NULL,
  `sales_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `sales_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `notes` text DEFAULT NULL,
  `open_register_id` int(10) UNSIGNED GENERATED ALWAYS AS (if(`status` = 'open',`register_id`,NULL)) STORED,
  `open_agent_id` int(10) UNSIGNED GENERATED ALWAYS AS (if(`status` = 'open',`agent_id`,NULL)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_roles`
--

CREATE TABLE `su_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_roles`
--

INSERT INTO `su_roles` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Super Administrator', 'super_admin', 'System level administrator with full access to all modules, settings and logs', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(2, 'Administrator', 'admin', 'Day to day admin responsible for managing products, orders, payments and content', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(3, 'Customer', 'customer', 'Buyer who can browse, order products, submit reviews and earn loyalty points', '2026-09-17 05:42:36', '2026-09-17 05:42:36'),
(5, 'Store Manager', 'store_manager', 'Runs one or more stores: stock, adjustments, stock takes, attendance, void and refund approval and store reports', '2026-09-30 09:31:49', '2026-09-30 09:31:49'),
(6, 'Cashier', 'cashier', 'Sells at the till, opens and closes their own register and sees only their own sales', '2026-09-30 09:31:49', '2026-09-30 09:31:49');

-- --------------------------------------------------------

--
-- Table structure for table `su_role_permissions`
--

CREATE TABLE `su_role_permissions` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `permission_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_role_permissions`
--

INSERT INTO `su_role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(1, 23),
(1, 24),
(1, 25),
(1, 26),
(1, 27),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(1, 33),
(1, 34),
(1, 35),
(1, 36),
(1, 37),
(1, 38),
(1, 39),
(1, 40),
(1, 41),
(1, 42),
(1, 43),
(1, 44),
(1, 45),
(1, 46),
(1, 47),
(1, 48),
(1, 49),
(2, 2),
(2, 3),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(2, 11),
(2, 12),
(2, 13),
(2, 14),
(2, 15),
(2, 16),
(2, 18),
(2, 19),
(2, 20),
(2, 21),
(2, 22),
(2, 23),
(2, 24),
(2, 25),
(2, 26),
(2, 28),
(2, 29),
(2, 30),
(2, 31),
(2, 32),
(2, 33),
(2, 34),
(2, 36),
(2, 37),
(2, 38),
(2, 39),
(2, 40),
(2, 41),
(2, 42),
(2, 43),
(2, 44),
(2, 45),
(2, 46),
(2, 47),
(2, 48),
(2, 49),
(5, 7),
(5, 12),
(5, 13),
(5, 33),
(5, 34),
(5, 36),
(5, 37),
(5, 38),
(5, 39),
(5, 40),
(5, 41),
(5, 42),
(5, 43),
(5, 46),
(5, 47),
(5, 48),
(5, 49),
(6, 7),
(6, 38),
(6, 39),
(6, 40);

-- --------------------------------------------------------

--
-- Table structure for table `su_sales_agents`
--

CREATE TABLE `su_sales_agents` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `home_store_id` int(10) UNSIGNED NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_sessions`
--

CREATE TABLE `su_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `logout_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','expired','terminated') NOT NULL DEFAULT 'active',
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `location_source` enum('device','ip') DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_settings`
--

CREATE TABLE `su_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_settings`
--

INSERT INTO `su_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'company_name', 'Glowgirl Skincare Kenya', 'Registered company name', '2026-12-10 08:11:18'),
(2, 'site_name', 'Glowgirl Skincare Kenya', 'Display name shown across the site', '2026-12-10 08:11:18'),
(3, 'contact_email', '', 'Public support email shown in the header, footer and contact page', '2026-12-10 08:11:18'),
(4, 'contact_phone', '0793830182', 'Public phone number shown in the header, footer and contact page', '2026-12-10 08:40:47'),
(5, 'contact_whatsapp', '254793830182', 'WhatsApp number in international format without a plus sign, used for wa.me links', '2026-12-10 08:40:47'),
(6, 'contact_address', 'Njengi House, Ground Floor, Shop No. 20, opposite Quickmart Odeon, Tom Mboya Street, Nairobi\nCorner House, Fourth Floor, Shop No. A1, Kimathi Street', 'Physical location shown in the footer and contact page', '2026-12-10 08:40:47'),
(7, 'social_facebook', '', 'Facebook page URL, leave blank to hide the icon', '2026-12-10 08:11:18'),
(8, 'social_instagram', 'https://www.instagram.com/glowgirl_skincare_ke/', 'Instagram profile URL, leave blank to hide the icon', '2026-12-11 12:43:11'),
(9, 'social_twitter', '', 'X (Twitter) profile URL, leave blank to hide the icon', '2026-12-10 08:11:18'),
(10, 'social_tiktok', 'https://www.tiktok.com/@glowgirlskincre', 'TikTok profile URL, leave blank to hide the icon', '2026-12-11 12:43:11'),
(11, 'social_youtube', '', 'YouTube channel URL, leave blank to hide the icon', '2026-09-17 05:42:36'),
(12, 'social_linkedin', '', 'LinkedIn page URL, leave blank to hide the icon', '2026-09-17 05:42:36'),
(13, 'whatsapp_default_message', '', 'Pre-filled message for the floating WhatsApp button', '2026-12-10 08:11:18'),
(14, 'login_2fa_method', 'none', 'Customer login verification method: none, email or sms', '2026-09-17 05:42:36'),
(15, 'visitors_log_last_viewed_at', '', NULL, '2026-12-10 08:11:18'),
(16, 'primary_color', '#a96908', NULL, '2026-12-10 13:47:24'),
(17, 'secondary_color', '#f5e9d6', NULL, '2026-12-10 08:59:23'),
(18, 'tertiary_color', '#9d630b', NULL, '2026-12-11 07:32:05'),
(19, 'logo_main', 'public/uploads/branding/logo_main-20261210115923-56d0eb.png', NULL, '2026-12-10 08:59:23'),
(20, 'site_icon', 'public/uploads/branding/site_icon-20261210115924-ff3b71.png', NULL, '2026-12-10 08:59:24'),
(21, 'apple_touch_icon', '', NULL, '2026-12-10 08:11:18'),
(22, 'logo_white', 'public/uploads/branding/logo_white-20261210115923-0a56ac.png', NULL, '2026-12-10 08:59:24'),
(23, 'receipt_footer', '', 'Text printed at the bottom of every receipt', '2026-09-30 09:31:54'),
(24, 'receipt_show_logo', '1', 'Show the logo on receipts (1 or 0)', '2026-09-30 09:31:54'),
(25, 'kra_pin', '', 'KRA PIN printed on receipts', '2026-09-30 09:31:54'),
(26, 'receipt_paper_width', '80', 'Receipt paper width in mm', '2026-09-30 09:31:55'),
(27, 'exchange_rate_kes_ugx', '', 'UGX per 1 KSh, set by admin only', '2026-09-30 09:31:55'),
(28, 'exchange_rate_set_by', '', 'User id of the admin who last set the rate', '2026-09-30 09:31:55'),
(29, 'exchange_rate_updated_at', '', 'When the rate was last changed', '2026-09-30 09:31:55'),
(30, 'logo_dark', '', NULL, '2026-12-10 08:11:18'),
(31, 'google_login_enabled', '0', 'Google sign-in switched on', '2026-12-10 08:11:18'),
(32, 'google_client_id', '', 'Google OAuth client ID', '2026-12-10 08:11:18'),
(33, 'google_client_secret', '', 'Google OAuth client secret (encrypted)', '2026-12-10 08:11:18'),
(34, 'contact_map_query', 'Njengi House, Tom Mboya Street, Nairobi', NULL, '2026-12-10 08:40:47'),
(35, 'AI_SEO_ENABLED', 'false', 'Enable the AI SEO drafting and scoring workspace', '2026-12-10 08:11:18'),
(42, 'background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(43, 'homepage_background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(44, 'topbar_background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(45, 'contact_location_1_address', 'Njengi House, Ground Floor, Shop No. 20, opposite Quickmart Odeon, Tom Mboya Street, Nairobi', NULL, '2026-12-11 12:43:11'),
(46, 'contact_location_1_map', 'Njengi House, Tom Mboya Street, Nairobi', NULL, '2026-12-11 12:43:11'),
(47, 'contact_location_2_address', 'Corner House, Fourth Floor, Shop No. A1, Kimathi Street', NULL, '2026-12-11 12:43:11'),
(48, 'contact_location_2_map', '', NULL, '2026-12-11 12:43:11');

-- --------------------------------------------------------

--
-- Table structure for table `su_shipping_expenses`
--

CREATE TABLE `su_shipping_expenses` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `cost` decimal(10,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_shipping_settings`
--

CREATE TABLE `su_shipping_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `base_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `weight_threshold` decimal(10,2) NOT NULL DEFAULT 5.00,
  `weight_rate` decimal(10,2) NOT NULL DEFAULT 10.00,
  `volume_divisor` int(11) NOT NULL DEFAULT 5000,
  `volume_multiplier` decimal(10,2) NOT NULL DEFAULT 0.50,
  `distance_rate` decimal(10,2) NOT NULL DEFAULT 10.00,
  `distance_unit` varchar(20) DEFAULT 'km',
  `distance_note` text DEFAULT NULL,
  `free_shipping_threshold` decimal(10,2) DEFAULT NULL,
  `tracking_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_shipping_settings`
--

INSERT INTO `su_shipping_settings` (`id`, `base_rate`, `weight_threshold`, `weight_rate`, `volume_divisor`, `volume_multiplier`, `distance_rate`, `distance_unit`, `distance_note`, `free_shipping_threshold`, `tracking_enabled`, `created_at`) VALUES
(1, 150.00, 5.00, 10.00, 5000, 0.50, 10.00, 'km', NULL, NULL, 1, '2026-09-17 05:42:36');

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_adjustments`
--

CREATE TABLE `su_stock_adjustments` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity_change` int(11) NOT NULL,
  `reason` enum('damaged','expired','lost','found','correction','other') NOT NULL,
  `notes` text DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_movements`
--

CREATE TABLE `su_stock_movements` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL,
  `agent_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('opening','pos_sale','online_sale','online_cancel','adjustment','stock_take','receiving','transfer','agent_issue','agent_return') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `quantity_before` int(11) NOT NULL,
  `quantity_after` int(11) NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int(10) UNSIGNED DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_receipts`
--

CREATE TABLE `su_stock_receipts` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `supplier_reference` varchar(100) DEFAULT NULL,
  `received_by` int(10) UNSIGNED NOT NULL,
  `notes` text DEFAULT NULL,
  `received_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_receipt_items`
--

CREATE TABLE `su_stock_receipt_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `receipt_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `cost_price` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_takes`
--

CREATE TABLE `su_stock_takes` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `reference` varchar(50) NOT NULL,
  `status` enum('draft','counting','submitted','approved','cancelled') NOT NULL DEFAULT 'draft',
  `started_by` int(10) UNSIGNED NOT NULL,
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_take_items`
--

CREATE TABLE `su_stock_take_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `stock_take_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `system_quantity` int(11) NOT NULL,
  `counted_quantity` int(11) DEFAULT NULL,
  `variance` int(11) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_transfers`
--

CREATE TABLE `su_stock_transfers` (
  `id` int(10) UNSIGNED NOT NULL,
  `from_store_id` int(10) UNSIGNED DEFAULT NULL,
  `from_agent_id` int(10) UNSIGNED DEFAULT NULL,
  `to_store_id` int(10) UNSIGNED DEFAULT NULL,
  `to_agent_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('pending','sent','received','cancelled') NOT NULL DEFAULT 'pending',
  `sent_by` int(10) UNSIGNED DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `received_by` int(10) UNSIGNED DEFAULT NULL,
  `received_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stock_transfer_items`
--

CREATE TABLE `su_stock_transfer_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `transfer_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_storefront_popups`
--

CREATE TABLE `su_storefront_popups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` enum('promotion','newsletter') NOT NULL DEFAULT 'promotion',
  `image` varchar(255) DEFAULT NULL,
  `heading` varchar(150) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `button_text` varchar(40) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `position` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_stores`
--

CREATE TABLE `su_stores` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `code` varchar(20) NOT NULL,
  `country` enum('kenya','uganda') NOT NULL,
  `currency` varchar(3) NOT NULL,
  `county_id` int(10) UNSIGNED DEFAULT NULL,
  `town_id` int(10) UNSIGNED DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `kra_pin` varchar(30) DEFAULT NULL,
  `receipt_footer` varchar(500) DEFAULT NULL,
  `counts_toward_online` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_store_stock`
--

CREATE TABLE `su_store_stock` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_store_users`
--

CREATE TABLE `su_store_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_support_tickets`
--

CREATE TABLE `su_support_tickets` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `department` enum('support','billing','marketing','technical','logistics') NOT NULL DEFAULT 'support',
  `urgency` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `status` enum('open','in_progress','on_hold','resolved','closed') NOT NULL DEFAULT 'open',
  `assigned_admin_id` int(10) UNSIGNED DEFAULT NULL,
  `last_reply_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_support_ticket_replies`
--

CREATE TABLE `su_support_ticket_replies` (
  `id` int(10) UNSIGNED NOT NULL,
  `ticket_id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `is_read_by_admin` tinyint(1) NOT NULL DEFAULT 0,
  `is_read_by_user` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_system_logs`
--

CREATE TABLE `su_system_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `action_type` enum('login','logout','sale','discount','void','refund','stock_change','transfer','receiving','adjustment','price_override') DEFAULT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_system_messages`
--

CREATE TABLE `su_system_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED DEFAULT NULL,
  `recipient_id` int(10) UNSIGNED DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_url` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_tax_settings`
--

CREATE TABLE `su_tax_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `tax_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 16.00,
  `tax_label` varchar(100) NOT NULL DEFAULT 'VAT',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_tax_settings`
--

INSERT INTO `su_tax_settings` (`id`, `tax_enabled`, `tax_rate`, `tax_label`, `updated_at`) VALUES
(1, 1, 16.00, 'VAT', '2026-09-17 05:42:36');

-- --------------------------------------------------------

--
-- Table structure for table `su_towns`
--

CREATE TABLE `su_towns` (
  `id` int(10) UNSIGNED NOT NULL,
  `county_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_towns`
--

INSERT INTO `su_towns` (`id`, `county_id`, `name`, `latitude`, `longitude`, `created_at`) VALUES
(1, 1, 'Mombasa Town', NULL, NULL, '2026-09-17 05:42:36'),
(2, 2, 'Kwale Town', NULL, NULL, '2026-09-17 05:42:36'),
(3, 3, 'Kilifi Town', NULL, NULL, '2026-09-17 05:42:36'),
(4, 4, 'Hola', NULL, NULL, '2026-09-17 05:42:36'),
(5, 5, 'Lamu Town', NULL, NULL, '2026-09-17 05:42:36'),
(6, 6, 'Voi', NULL, NULL, '2026-09-17 05:42:36'),
(7, 7, 'Garissa Town', NULL, NULL, '2026-09-17 05:42:36'),
(8, 8, 'Wajir Town', NULL, NULL, '2026-09-17 05:42:36'),
(9, 9, 'Mandera Town', NULL, NULL, '2026-09-17 05:42:36'),
(10, 10, 'Marsabit Town', NULL, NULL, '2026-09-17 05:42:36'),
(11, 11, 'Isiolo Town', NULL, NULL, '2026-09-17 05:42:36'),
(12, 12, 'Meru Town', NULL, NULL, '2026-09-17 05:42:36'),
(13, 13, 'Chuka', NULL, NULL, '2026-09-17 05:42:36'),
(14, 14, 'Embu Town', NULL, NULL, '2026-09-17 05:42:36'),
(15, 15, 'Kitui Town', NULL, NULL, '2026-09-17 05:42:36'),
(16, 16, 'Machakos Town', NULL, NULL, '2026-09-17 05:42:36'),
(17, 17, 'Wote', NULL, NULL, '2026-09-17 05:42:36'),
(18, 18, 'Ol Kalou', NULL, NULL, '2026-09-17 05:42:36'),
(19, 19, 'Nyeri Town', NULL, NULL, '2026-09-17 05:42:36'),
(20, 20, 'Kerugoya', NULL, NULL, '2026-09-17 05:42:36'),
(21, 21, 'Murang\'a Town', NULL, NULL, '2026-09-17 05:42:36'),
(22, 22, 'Kiambu Town', NULL, NULL, '2026-09-17 05:42:36'),
(23, 23, 'Lodwar', NULL, NULL, '2026-09-17 05:42:36'),
(24, 24, 'Kapenguria', NULL, NULL, '2026-09-17 05:42:36'),
(25, 25, 'Maralal', NULL, NULL, '2026-09-17 05:42:36'),
(26, 26, 'Kitale', NULL, NULL, '2026-09-17 05:42:36'),
(27, 27, 'Eldoret', NULL, NULL, '2026-09-17 05:42:36'),
(28, 28, 'Iten', NULL, NULL, '2026-09-17 05:42:36'),
(29, 29, 'Kapsabet', NULL, NULL, '2026-09-17 05:42:36'),
(30, 30, 'Kabarnet', NULL, NULL, '2026-09-17 05:42:36'),
(31, 31, 'Nanyuki', NULL, NULL, '2026-09-17 05:42:36'),
(32, 32, 'Nakuru Town', NULL, NULL, '2026-09-17 05:42:36'),
(33, 33, 'Narok Town', NULL, NULL, '2026-09-17 05:42:36'),
(34, 34, 'Kajiado Town', NULL, NULL, '2026-09-17 05:42:36'),
(35, 35, 'Kericho Town', NULL, NULL, '2026-09-17 05:42:36'),
(36, 36, 'Bomet Town', NULL, NULL, '2026-09-17 05:42:36'),
(37, 37, 'Kakamega Town', NULL, NULL, '2026-09-17 05:42:36'),
(38, 38, 'Mbale', NULL, NULL, '2026-09-17 05:42:36'),
(39, 39, 'Bungoma Town', NULL, NULL, '2026-09-17 05:42:36'),
(40, 40, 'Busia Town', NULL, NULL, '2026-09-17 05:42:36'),
(41, 41, 'Siaya Town', NULL, NULL, '2026-09-17 05:42:36'),
(42, 42, 'Kisumu Town', NULL, NULL, '2026-09-17 05:42:36'),
(43, 43, 'Homa Bay Town', NULL, NULL, '2026-09-17 05:42:36'),
(44, 44, 'Migori Town', NULL, NULL, '2026-09-17 05:42:36'),
(45, 45, 'Kisii Town', NULL, NULL, '2026-09-17 05:42:36'),
(46, 46, 'Nyamira Town', NULL, NULL, '2026-09-17 05:42:36'),
(47, 47, 'Nairobi CBD', NULL, NULL, '2026-09-17 05:42:36'),
(48, 47, 'CBD', NULL, NULL, '2026-09-18 08:54:27'),
(49, 30, 'Baringo Town', NULL, NULL, '2026-11-16 15:07:46'),
(50, 28, 'Elgeyo Marakwet Town', NULL, NULL, '2026-11-16 15:07:46'),
(51, 20, 'Kirinyaga Town', NULL, NULL, '2026-11-16 15:07:46'),
(52, 31, 'Laikipia Town', NULL, NULL, '2026-11-16 15:07:46'),
(53, 17, 'Makueni Town', NULL, NULL, '2026-11-16 15:07:46'),
(54, 29, 'Nandi Town', NULL, NULL, '2026-11-16 15:07:46'),
(55, 18, 'Nyandarua Town', NULL, NULL, '2026-11-16 15:07:46'),
(56, 25, 'Samburu Town', NULL, NULL, '2026-11-16 15:07:46'),
(57, 6, 'Taita Taveta Town', NULL, NULL, '2026-11-16 15:07:46'),
(58, 4, 'Tana River Town', NULL, NULL, '2026-11-16 15:07:46'),
(59, 13, 'Tharaka Nithi Town', NULL, NULL, '2026-11-16 15:07:46'),
(60, 26, 'Trans Nzoia Town', NULL, NULL, '2026-11-16 15:07:46'),
(61, 23, 'Turkana Town', NULL, NULL, '2026-11-16 15:07:46'),
(62, 27, 'Uasin Gishu Town', NULL, NULL, '2026-11-16 15:07:46'),
(63, 38, 'Vihiga Town', NULL, NULL, '2026-11-16 15:07:46'),
(64, 24, 'West Pokot Town', NULL, NULL, '2026-11-16 15:07:46'),
(65, 47, 'AIrbase', NULL, NULL, '2026-12-01 07:39:17'),
(66, 47, 'Babadogo', NULL, NULL, '2026-12-01 07:39:17'),
(67, 47, 'Clay City', NULL, NULL, '2026-12-01 07:39:17'),
(68, 47, 'Dandora Phase 1', NULL, NULL, '2026-12-01 07:39:17'),
(69, 47, 'Dandora Phase 2', NULL, NULL, '2026-12-01 07:39:17'),
(70, 47, 'Dandora Phase 3', NULL, NULL, '2026-12-01 07:39:17'),
(71, 47, 'Dandora Phase 4', NULL, NULL, '2026-12-01 07:39:17'),
(72, 47, 'EASTLEIGH NORTH', NULL, NULL, '2026-12-01 07:39:17'),
(73, 47, 'EASTLEIGH SOUTH', NULL, NULL, '2026-12-01 07:39:17'),
(74, 47, 'EMBAKASI', NULL, NULL, '2026-12-01 07:39:17'),
(75, 47, 'Gatina', NULL, NULL, '2026-12-01 07:39:17'),
(76, 47, 'Kabiro', NULL, NULL, '2026-12-01 07:39:17'),
(77, 47, 'Kangemi', NULL, NULL, '2026-12-01 07:39:17'),
(78, 47, 'Karura', NULL, NULL, '2026-12-01 07:39:17'),
(79, 47, 'Kawangware', NULL, NULL, '2026-12-01 07:39:17'),
(80, 47, 'Kileleshwa', NULL, NULL, '2026-12-01 07:39:17'),
(81, 47, 'Kitisuru', NULL, NULL, '2026-12-01 07:39:17'),
(82, 47, 'Komarocks', NULL, NULL, '2026-12-01 07:39:17'),
(83, 47, 'Mountain View', NULL, NULL, '2026-12-01 07:39:17'),
(84, 47, 'Mutu-ini', NULL, NULL, '2026-12-01 07:39:17'),
(85, 47, 'Ngando', NULL, NULL, '2026-12-01 07:39:17'),
(86, 47, 'Parklands/Highridge', NULL, NULL, '2026-12-01 07:39:17'),
(87, 47, 'Riruta', NULL, NULL, '2026-12-01 07:39:17');

-- --------------------------------------------------------

--
-- Table structure for table `su_two_factor_authentications`
--

CREATE TABLE `su_two_factor_authentications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `method` enum('email','sms','app') NOT NULL DEFAULT 'email',
  `secret_key` varchar(255) DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `verified_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_users`
--

CREATE TABLE `su_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `google_id` varchar(64) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','suspended','pending') NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `password_reset_code` varchar(6) DEFAULT NULL,
  `password_reset_expires_at` datetime DEFAULT NULL,
  `twofa_code` varchar(6) DEFAULT NULL,
  `twofa_expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_users`
--

INSERT INTO `su_users` (`id`, `first_name`, `last_name`, `email`, `google_id`, `phone`, `password`, `email_verified_at`, `status`, `last_login_at`, `last_activity_at`, `login_ip`, `remember_token`, `password_reset_code`, `password_reset_expires_at`, `twofa_code`, `twofa_expires_at`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(2, 'Sifuna', 'Godfrey', 'sifuna.godfreyw@gmail.com', NULL, NULL, '$2y$12$eN264V6PbgOKjMsdiLzSu.BIblabGfKMKrR6c/nPRr1RRMvbtWnp6', '2026-09-17 07:13:16', 'active', NULL, NULL, NULL, 'Ehw0uYu6Z3hXgnPbBV9VtAiww7lAI28ppzEXIisllJX5TFzIni8wdnyOns6f', NULL, NULL, NULL, NULL, 1, '2026-09-17 07:13:16', '2026-12-05 05:37:12', NULL),
(4, 'Dana', 'Katisya', 'katisyadana@gmail.com', '103551328750487165356', '+254758926969', '$2y$12$G4YKKkjb80xEfdg2ELdZfei2hHjC3H9sO.r9cJLj.w.E93tUORJlu', '2026-11-27 17:08:14', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-09-18 11:40:10', '2026-12-04 08:53:46', NULL),
(7, 'Humphrey', 'Waihenya', 'motorolastorekenya@gmail.com', NULL, '+254 720 671 261', '$2y$12$dOMs475upcxKL0nw0B/Sb.E9XEKGqjrAme9NBrmHajHYzlJKkxrdW', NULL, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-11-17 11:10:54', '2026-12-04 08:53:46', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `su_user_devices`
--

CREATE TABLE `su_user_devices` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `device_token` varchar(255) NOT NULL,
  `platform` enum('android','ios','web') NOT NULL DEFAULT 'web',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_user_messages`
--

CREATE TABLE `su_user_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(10) UNSIGNED DEFAULT NULL,
  `receiver_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_type` varchar(100) DEFAULT NULL,
  `related_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('sent','delivered','read','archived') NOT NULL DEFAULT 'sent',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_user_profiles`
--

CREATE TABLE `su_user_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `country_id` int(10) UNSIGNED DEFAULT NULL,
  `county_id` int(10) UNSIGNED DEFAULT NULL,
  `town_id` int(10) UNSIGNED DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `social_links` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`social_links`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `location_source` enum('device','ip','manual') DEFAULT NULL,
  `location_updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_user_roles`
--

CREATE TABLE `su_user_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_user_roles`
--

INSERT INTO `su_user_roles` (`id`, `user_id`, `role_id`, `created_at`) VALUES
(13, 2, 1, '2026-12-04 08:53:46'),
(14, 4, 1, '2026-12-04 08:53:46'),
(15, 7, 1, '2026-12-04 08:53:46');

-- --------------------------------------------------------

--
-- Table structure for table `su_visitors_logs`
--

CREATE TABLE `su_visitors_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `visited_url` text NOT NULL,
  `referrer_url` text DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `visit_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `county_id` int(10) UNSIGNED DEFAULT NULL,
  `town_id` int(10) UNSIGNED DEFAULT NULL,
  `location_source` enum('device','ip') DEFAULT NULL,
  `country_override` enum('kenya','uganda') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `su_visitors_logs`
--

INSERT INTO `su_visitors_logs` (`id`, `ip_address`, `user_agent`, `visited_url`, `referrer_url`, `session_id`, `user_id`, `country`, `visit_time`, `latitude`, `longitude`, `county_id`, `town_id`, `location_source`, `country_override`) VALUES
(3497, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:26:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3498, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:33:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3499, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:36:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3500, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:36:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3501, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:36:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3502, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/motorola-edge-70-fusion-5g', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:39:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3503, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/motorola-edge-70-fusion-5g', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:40:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3504, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:41:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3505, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/about', 'http://localhost/glowgirlskincare/privacy-policy', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:41:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3506, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/about', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:41:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3507, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:41:56', NULL, NULL, NULL, NULL, NULL, NULL),
(3508, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/about', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:41:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3509, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/cookie-policy', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:05', NULL, NULL, NULL, NULL, NULL, NULL),
(3510, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/faq', 'http://localhost/glowgirlskincare/', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3511, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/faq', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3512, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3513, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/cleansers', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:33', NULL, NULL, NULL, NULL, NULL, NULL),
(3514, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/categories/cleansers', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3515, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/serums', 'http://localhost/glowgirlskincare/categories/moisturizers', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3516, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/serums', '8ezg6CIqFtr7hWzPV8Cjzzkd9jBHaAKmvP592UVj', NULL, NULL, '2026-12-10 11:53:42', NULL, NULL, NULL, NULL, NULL, NULL),
(3517, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/manage/settings/branding', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 11:59:32', NULL, NULL, NULL, NULL, NULL, NULL),
(3518, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:00:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3519, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/cleansers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:00:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3520, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/cleansers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:01:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3521, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:02:10', NULL, NULL, NULL, NULL, NULL, NULL),
(3522, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:03:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3523, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:10:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3524, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:11:49', NULL, NULL, NULL, NULL, NULL, NULL),
(3525, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3526, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3527, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3528, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:10', NULL, NULL, NULL, NULL, NULL, NULL),
(3529, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3530, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3531, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:19', NULL, NULL, NULL, NULL, NULL, NULL),
(3532, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3533, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:12:26', NULL, NULL, NULL, NULL, NULL, NULL),
(3534, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:13:07', NULL, NULL, NULL, NULL, NULL, NULL),
(3535, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:13:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3536, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:13:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3537, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:14:19', NULL, NULL, NULL, NULL, NULL, NULL),
(3538, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/gentle-pha-exfoliating-toner', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:14:29', NULL, NULL, NULL, NULL, NULL, NULL),
(3539, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/gentle-pha-exfoliating-toner', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:14:34', NULL, NULL, NULL, NULL, NULL, NULL),
(3540, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:16:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3541, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:16:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3542, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:17:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3543, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:26:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3544, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:40', NULL, NULL, NULL, NULL, NULL, NULL),
(3545, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3546, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:47', NULL, NULL, NULL, NULL, NULL, NULL),
(3547, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:50', NULL, NULL, NULL, NULL, NULL, NULL),
(3548, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:52', NULL, NULL, NULL, NULL, NULL, NULL),
(3549, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:27:56', NULL, NULL, NULL, NULL, NULL, NULL),
(3550, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:28:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3551, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3552, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3553, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:49', NULL, NULL, NULL, NULL, NULL, NULL),
(3554, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:56', NULL, NULL, NULL, NULL, NULL, NULL),
(3555, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:56', NULL, NULL, NULL, NULL, NULL, NULL),
(3556, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:42:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3557, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:43:32', NULL, NULL, NULL, NULL, NULL, NULL),
(3558, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/soothing-oat-sheet-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:43:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3559, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/soothing-oat-sheet-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:43:38', NULL, NULL, NULL, NULL, NULL, NULL),
(3560, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:46:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3561, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:57:42', NULL, NULL, NULL, NULL, NULL, NULL),
(3562, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:57:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3563, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:57:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3564, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/contact', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:58:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3565, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/account/dashboard', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3566, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/account/orders', 'http://localhost/glowgirlskincare/account/dashboard', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3567, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/account/address', 'http://localhost/glowgirlskincare/account/orders', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:19', NULL, NULL, NULL, NULL, NULL, NULL),
(3568, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/account/wishlist', 'http://localhost/glowgirlskincare/account/address', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3569, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/account/dashboard', 'http://localhost/glowgirlskincare/account/wishlist', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:26', NULL, NULL, NULL, NULL, NULL, NULL),
(3570, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/account/dashboard', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3571, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/account/dashboard', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 12:59:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3572, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:02:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3573, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:03:09', NULL, NULL, NULL, NULL, NULL, NULL),
(3574, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:03:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3575, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:14:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3576, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:14:32', NULL, NULL, NULL, NULL, NULL, NULL),
(3577, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/serums', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3578, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:54', NULL, NULL, NULL, NULL, NULL, NULL),
(3579, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:54', NULL, NULL, NULL, NULL, NULL, NULL),
(3580, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3581, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3582, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:22:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3583, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 13:31:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3584, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:01:27', NULL, NULL, NULL, NULL, NULL, NULL),
(3585, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3586, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:08', NULL, NULL, NULL, NULL, NULL, NULL),
(3587, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:09', NULL, NULL, NULL, NULL, NULL, NULL),
(3588, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:11', NULL, NULL, NULL, NULL, NULL, NULL),
(3589, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products?purpose%5B0%5D=face', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3590, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3591, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3592, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3593, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/tinted-mineral-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3594, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:06:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3595, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:11:08', NULL, NULL, NULL, NULL, NULL, NULL),
(3596, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:11:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3597, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:13:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3598, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/manage/settings/branding', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:15:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3599, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:16:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3600, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:19:10', NULL, NULL, NULL, NULL, NULL, NULL),
(3601, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:23:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3602, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:25:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3603, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:27:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3604, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:27:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3605, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:28:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3606, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:28:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3607, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:28:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3608, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:31:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3609, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/limited-offers-today', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:34:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3610, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/limited-offers-today', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:36:45', NULL, NULL, NULL, NULL, NULL, NULL),
(3611, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/limited-offers-today', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:36:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3612, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/limited-offers-today', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:37:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3613, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:39:01', NULL, NULL, NULL, NULL, NULL, NULL),
(3614, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:41:08', NULL, NULL, NULL, NULL, NULL, NULL),
(3615, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:43:32', NULL, NULL, NULL, NULL, NULL, NULL),
(3616, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/invisible-daily-sunscreen-spf-50', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:43:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3617, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:43:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3618, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:00', NULL, NULL, NULL, NULL, NULL, NULL),
(3619, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:07', NULL, NULL, NULL, NULL, NULL, NULL),
(3620, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:27', NULL, NULL, NULL, NULL, NULL, NULL),
(3621, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/promotional-offers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:50', NULL, NULL, NULL, NULL, NULL, NULL),
(3622, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3623, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3624, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/promotional-offers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:44:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3625, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/promotional-offers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:45:01', NULL, NULL, NULL, NULL, NULL, NULL),
(3626, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:47:01', NULL, NULL, NULL, NULL, NULL, NULL),
(3627, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:48:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3628, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:50:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3629, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:50:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3630, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:52:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3631, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:58:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3632, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 14:59:27', NULL, NULL, NULL, NULL, NULL, NULL),
(3633, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:10:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3634, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:19:56', NULL, NULL, NULL, NULL, NULL, NULL),
(3635, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:21:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3636, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:21:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3637, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3638, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3639, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3640, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3641, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3642, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3643, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:24:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3644, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:29:51', NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `su_visitors_logs` (`id`, `ip_address`, `user_agent`, `visited_url`, `referrer_url`, `session_id`, `user_id`, `country`, `visit_time`, `latitude`, `longitude`, `county_id`, `town_id`, `location_source`, `country_override`) VALUES
(3645, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/ceramide-barrier-cream', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:33:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3646, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/ceramide-barrier-cream', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 15:36:37', NULL, NULL, NULL, NULL, NULL, NULL),
(3647, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/ceramide-barrier-cream', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:09:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3648, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/ceramide-barrier-cream', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:09:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3649, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:11:01', NULL, NULL, NULL, NULL, NULL, NULL),
(3650, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:11:19', NULL, NULL, NULL, NULL, NULL, NULL),
(3651, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:18:09', NULL, NULL, NULL, NULL, NULL, NULL),
(3652, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:18:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3653, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/serums', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:19:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3654, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/serums', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:19:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3655, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:19:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3656, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:19:40', NULL, NULL, NULL, NULL, NULL, NULL),
(3657, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:19:45', NULL, NULL, NULL, NULL, NULL, NULL),
(3658, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:20:42', NULL, NULL, NULL, NULL, NULL, NULL),
(3659, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:27:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3660, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:27:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3661, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:27:08', NULL, NULL, NULL, NULL, NULL, NULL),
(3662, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/contact', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:28:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3663, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:28:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3664, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/moisturizers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:29:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3665, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/moisturizers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:31:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3666, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:33:11', NULL, NULL, NULL, NULL, NULL, NULL),
(3667, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:33:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3668, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:34:50', NULL, NULL, NULL, NULL, NULL, NULL),
(3669, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/moisturizers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:35:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3670, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:40:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3671, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:40:40', NULL, NULL, NULL, NULL, NULL, NULL),
(3672, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/contact', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:41:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3673, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/contact', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:41:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3674, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:34', NULL, NULL, NULL, NULL, NULL, NULL),
(3675, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/best-sellers', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:43', NULL, NULL, NULL, NULL, NULL, NULL),
(3676, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/cleansers', 'http://localhost/glowgirlskincare/categories/best-sellers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:47', NULL, NULL, NULL, NULL, NULL, NULL),
(3677, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/categories/cleansers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3678, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3679, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/moisturizers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:42:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3680, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3681, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:18', NULL, NULL, NULL, NULL, NULL, NULL),
(3682, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/trending-on-social', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3683, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/about', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:33', NULL, NULL, NULL, NULL, NULL, NULL),
(3684, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3685, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/about', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:45:45', NULL, NULL, NULL, NULL, NULL, NULL),
(3686, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/about', 'http://localhost/glowgirlskincare/about', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:47:29', NULL, NULL, NULL, NULL, NULL, NULL),
(3687, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/about', 'http://localhost/glowgirlskincare/about', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:49:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3688, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/about', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:49:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3689, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:52:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3690, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', NULL, 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:53:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3691, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/best-sellers', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:54:47', NULL, NULL, NULL, NULL, NULL, NULL),
(3692, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/best-sellers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:54:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3693, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:55:18', NULL, NULL, NULL, NULL, NULL, NULL),
(3694, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/categories/moisturizers', 'http://localhost/glowgirlskincare/categories/masks-exfoliants', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:55:22', NULL, NULL, NULL, NULL, NULL, NULL),
(3695, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/categories/moisturizers', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 16:55:50', NULL, NULL, NULL, NULL, NULL, NULL),
(3696, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/cart', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:03:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3697, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/products', 'http://localhost/glowgirlskincare/cart', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:04:01', NULL, NULL, NULL, NULL, NULL, NULL),
(3698, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/soothing-oat-sheet-mask', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:04:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3699, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:04:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3700, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/products', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:10:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3701, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'http://localhost/glowgirlskincare/', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:15:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3702, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:17:55', NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `su_wishlists`
--

CREATE TABLE `su_wishlists` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `variant_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_abandoned_carts`
--
ALTER TABLE `su_abandoned_carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_abandoned_cart_logs`
--
ALTER TABLE `su_abandoned_cart_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `su_agent_stock`
--
ALTER TABLE `su_agent_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_agent_stock_line` (`agent_id`,`product_id`,`variant_id`),
  ADD KEY `idx_agent_stock_product` (`product_id`);

--
-- Indexes for table `su_attendance`
--
ALTER TABLE `su_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_attendance_one_open_per_user` (`open_user_id`),
  ADD KEY `idx_attendance_user_date` (`user_id`,`clock_in_at`),
  ADD KEY `idx_attendance_store_date` (`store_id`,`clock_in_at`);

--
-- Indexes for table `su_avif_backup`
--
ALTER TABLE `su_avif_backup`
  ADD PRIMARY KEY (`tbl`,`row_id`);

--
-- Indexes for table `su_banners`
--
ALTER TABLE `su_banners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_blog_categories`
--
ALTER TABLE `su_blog_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_brands`
--
ALTER TABLE `su_brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_carts`
--
ALTER TABLE `su_carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_cart_items`
--
ALTER TABLE `su_cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cart_id` (`cart_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- Indexes for table `su_contact_messages`
--
ALTER TABLE `su_contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_counties`
--
ALTER TABLE `su_counties`
  ADD PRIMARY KEY (`id`),
  ADD KEY `country_id` (`country_id`);

--
-- Indexes for table `su_countries`
--
ALTER TABLE `su_countries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `su_customers`
--
ALTER TABLE `su_customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `su_customer_payment_preferences`
--
ALTER TABLE `su_customer_payment_preferences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `payment_method_id` (`payment_method_id`);

--
-- Indexes for table `su_discounts`
--
ALTER TABLE `su_discounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `su_email_settings`
--
ALTER TABLE `su_email_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_exchange_rate_history`
--
ALTER TABLE `su_exchange_rate_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exchange_rate_effective` (`effective_at`),
  ADD KEY `fk_exchange_rate_user` (`set_by`);

--
-- Indexes for table `su_faqs`
--
ALTER TABLE `su_faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_filter_groups`
--
ALTER TABLE `su_filter_groups`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `su_filter_groups_name_unique` (`name`);

--
-- Indexes for table `su_filter_options`
--
ALTER TABLE `su_filter_options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `su_filter_options_filter_group_id_value_unique` (`filter_group_id`,`value`);

--
-- Indexes for table `su_flash_sales`
--
ALTER TABLE `su_flash_sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `su_held_sales`
--
ALTER TABLE `su_held_sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_held_sales_reference` (`reference`),
  ADD KEY `idx_held_sales_store_status` (`store_id`,`status`,`held_at`),
  ADD KEY `idx_held_sales_user_status` (`user_id`,`status`),
  ADD KEY `fk_held_sales_session` (`register_session_id`),
  ADD KEY `fk_held_sales_order` (`resumed_order_id`);

--
-- Indexes for table `su_income_expenses`
--
ALTER TABLE `su_income_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_income_expenses_store` (`store_id`);

--
-- Indexes for table `su_invoices`
--
ALTER TABLE `su_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_location_pricing`
--
ALTER TABLE `su_location_pricing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_location_pricing_town_store` (`town_id`,`store_key`),
  ADD KEY `fk_location_pricing_store` (`store_id`);

--
-- Indexes for table `su_low_stock_alerts`
--
ALTER TABLE `su_low_stock_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`),
  ADD KEY `idx_low_stock_store` (`store_id`);

--
-- Indexes for table `su_loyalty_points`
--
ALTER TABLE `su_loyalty_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `tier_id` (`tier_id`);

--
-- Indexes for table `su_loyalty_settings`
--
ALTER TABLE `su_loyalty_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_loyalty_tiers`
--
ALTER TABLE `su_loyalty_tiers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_loyalty_transactions`
--
ALTER TABLE `su_loyalty_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `su_media`
--
ALTER TABLE `su_media`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- Indexes for table `su_newsletters`
--
ALTER TABLE `su_newsletters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_newsletter_subscribers`
--
ALTER TABLE `su_newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `su_notifications`
--
ALTER TABLE `su_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_orders`
--
ALTER TABLE `su_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD UNIQUE KEY `uq_orders_store_receipt` (`store_id`,`receipt_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `shipping_county_id` (`shipping_county_id`),
  ADD KEY `shipping_town_id` (`shipping_town_id`),
  ADD KEY `admin_confirmed_by` (`admin_confirmed_by`),
  ADD KEY `idx_orders_channel` (`channel`),
  ADD KEY `idx_orders_delivery_country` (`delivery_country`),
  ADD KEY `idx_orders_store_date` (`store_id`,`created_at`),
  ADD KEY `fk_orders_fulfilment_store` (`fulfilment_store_id`),
  ADD KEY `idx_orders_register_session` (`register_session_id`),
  ADD KEY `idx_orders_cashier` (`cashier_id`),
  ADD KEY `idx_orders_agent` (`agent_id`),
  ADD KEY `fk_orders_requested_by` (`requested_by`),
  ADD KEY `fk_orders_approved_by` (`approved_by`);

--
-- Indexes for table `su_order_items`
--
ALTER TABLE `su_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`),
  ADD KEY `idx_order_items_store` (`store_id`);

--
-- Indexes for table `su_order_loyalty`
--
ALTER TABLE `su_order_loyalty`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_order_returns`
--
ALTER TABLE `su_order_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `su_order_status_history`
--
ALTER TABLE `su_order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `su_pages`
--
ALTER TABLE `su_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_payments`
--
ALTER TABLE `su_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payments_transaction_code` (`transaction_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `method_id` (`method_id`),
  ADD KEY `idx_payments_store` (`store_id`),
  ADD KEY `idx_payments_register_session` (`register_session_id`),
  ADD KEY `fk_payments_received_by` (`received_by`);

--
-- Indexes for table `su_payment_logs`
--
ALTER TABLE `su_payment_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `su_payment_methods`
--
ALTER TABLE `su_payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_pending_mpesa`
--
ALTER TABLE `su_pending_mpesa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_pending_users`
--
ALTER TABLE `su_pending_users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_permissions`
--
ALTER TABLE `su_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_products`
--
ALTER TABLE `su_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `brand_id` (`brand_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `label_id` (`label_id`),
  ADD KEY `idx_products_visibility` (`visibility`);

--
-- Indexes for table `su_product_attributes`
--
ALTER TABLE `su_product_attributes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `su_product_attribute_values`
--
ALTER TABLE `su_product_attribute_values`
  ADD PRIMARY KEY (`id`),
  ADD KEY `attribute_id` (`attribute_id`);

--
-- Indexes for table `su_product_categories`
--
ALTER TABLE `su_product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `su_product_category`
--
ALTER TABLE `su_product_category`
  ADD PRIMARY KEY (`product_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `su_product_label`
--
ALTER TABLE `su_product_label`
  ADD PRIMARY KEY (`product_id`,`label_id`),
  ADD KEY `label_id` (`label_id`);

--
-- Indexes for table `su_product_labels`
--
ALTER TABLE `su_product_labels`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_product_purpose`
--
ALTER TABLE `su_product_purpose`
  ADD PRIMARY KEY (`product_id`,`purpose_id`),
  ADD KEY `su_product_purpose_filter_idx` (`purpose_id`,`product_id`);

--
-- Indexes for table `su_product_purposes`
--
ALTER TABLE `su_product_purposes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_product_relationships`
--
ALTER TABLE `su_product_relationships`
  ADD PRIMARY KEY (`product_id`,`related_product_id`,`relationship_type`),
  ADD KEY `su_product_relationships_display_idx` (`product_id`,`relationship_type`,`position`),
  ADD KEY `su_product_relationships_related_fk` (`related_product_id`);

--
-- Indexes for table `su_product_reviews`
--
ALTER TABLE `su_product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_product_store`
--
ALTER TABLE `su_product_store`
  ADD PRIMARY KEY (`product_id`,`store_id`),
  ADD KEY `idx_product_store_store` (`store_id`);

--
-- Indexes for table `su_product_variants`
--
ALTER TABLE `su_product_variants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `su_product_variant_attributes`
--
ALTER TABLE `su_product_variant_attributes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `variant_id` (`variant_id`),
  ADD KEY `attribute_id` (`attribute_id`),
  ADD KEY `attribute_value_id` (`attribute_value_id`);

--
-- Indexes for table `su_quotations`
--
ALTER TABLE `su_quotations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `quotation_code` (`quotation_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `prepared_by` (`prepared_by`),
  ADD KEY `converted_order_id` (`converted_order_id`),
  ADD KEY `idx_quotations_store` (`store_id`);

--
-- Indexes for table `su_quotation_items`
--
ALTER TABLE `su_quotation_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quotation_id` (`quotation_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- Indexes for table `su_referral_codes`
--
ALTER TABLE `su_referral_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_referral_events`
--
ALTER TABLE `su_referral_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `referral_code_id` (`referral_code_id`),
  ADD KEY `referrer_user_id` (`referrer_user_id`),
  ADD KEY `referred_user_id` (`referred_user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `su_registers`
--
ALTER TABLE `su_registers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_registers_store_name` (`store_id`,`name`);

--
-- Indexes for table `su_register_sessions`
--
ALTER TABLE `su_register_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_register_sessions_one_open_register` (`open_register_id`),
  ADD UNIQUE KEY `uq_register_sessions_one_open_agent` (`open_agent_id`),
  ADD KEY `idx_register_sessions_store_date` (`store_id`,`opened_at`),
  ADD KEY `idx_register_sessions_user_status` (`user_id`,`status`),
  ADD KEY `fk_register_sessions_register` (`register_id`),
  ADD KEY `fk_register_sessions_agent` (`agent_id`),
  ADD KEY `fk_register_sessions_attendance` (`attendance_id`),
  ADD KEY `fk_register_sessions_closer` (`closed_by`);

--
-- Indexes for table `su_roles`
--
ALTER TABLE `su_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `su_role_permissions`
--
ALTER TABLE `su_role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `su_sales_agents`
--
ALTER TABLE `su_sales_agents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_agents_user` (`user_id`),
  ADD KEY `fk_sales_agents_store` (`home_store_id`),
  ADD KEY `fk_sales_agents_creator` (`created_by`);

--
-- Indexes for table `su_sessions`
--
ALTER TABLE `su_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_sessions_store` (`store_id`);

--
-- Indexes for table `su_settings`
--
ALTER TABLE `su_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `su_shipping_expenses`
--
ALTER TABLE `su_shipping_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `su_shipping_settings`
--
ALTER TABLE `su_shipping_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_stock_adjustments`
--
ALTER TABLE `su_stock_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_adj_store_approved` (`store_id`,`approved_by`),
  ADD KEY `fk_stock_adj_product` (`product_id`),
  ADD KEY `fk_stock_adj_user` (`user_id`),
  ADD KEY `fk_stock_adj_approver` (`approved_by`);

--
-- Indexes for table `su_stock_movements`
--
ALTER TABLE `su_stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_mov_store_date` (`store_id`,`created_at`),
  ADD KEY `idx_stock_mov_agent_date` (`agent_id`,`created_at`),
  ADD KEY `idx_stock_mov_product` (`product_id`,`variant_id`),
  ADD KEY `idx_stock_mov_reference` (`reference_type`,`reference_id`),
  ADD KEY `idx_stock_mov_type` (`type`),
  ADD KEY `fk_stock_mov_user` (`user_id`);

--
-- Indexes for table `su_stock_receipts`
--
ALTER TABLE `su_stock_receipts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_receipts_store_date` (`store_id`,`received_at`),
  ADD KEY `fk_stock_receipts_user` (`received_by`);

--
-- Indexes for table `su_stock_receipt_items`
--
ALTER TABLE `su_stock_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_receipt_items_receipt` (`receipt_id`),
  ADD KEY `idx_stock_receipt_items_product` (`product_id`,`variant_id`);

--
-- Indexes for table `su_stock_takes`
--
ALTER TABLE `su_stock_takes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_stock_takes_reference` (`reference`),
  ADD KEY `idx_stock_takes_store_status` (`store_id`,`status`),
  ADD KEY `fk_stock_takes_starter` (`started_by`),
  ADD KEY `fk_stock_takes_approver` (`approved_by`);

--
-- Indexes for table `su_stock_take_items`
--
ALTER TABLE `su_stock_take_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_take_items_take` (`stock_take_id`),
  ADD KEY `idx_stock_take_items_product` (`product_id`,`variant_id`);

--
-- Indexes for table `su_stock_transfers`
--
ALTER TABLE `su_stock_transfers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_transfers_from_store` (`from_store_id`,`status`),
  ADD KEY `idx_stock_transfers_to_store` (`to_store_id`,`status`),
  ADD KEY `idx_stock_transfers_from_agent` (`from_agent_id`,`status`),
  ADD KEY `idx_stock_transfers_to_agent` (`to_agent_id`,`status`),
  ADD KEY `fk_stock_transfers_sender` (`sent_by`),
  ADD KEY `fk_stock_transfers_receiver` (`received_by`);

--
-- Indexes for table `su_stock_transfer_items`
--
ALTER TABLE `su_stock_transfer_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_transfer_items_transfer` (`transfer_id`),
  ADD KEY `idx_stock_transfer_items_product` (`product_id`,`variant_id`);

--
-- Indexes for table `su_storefront_popups`
--
ALTER TABLE `su_storefront_popups`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_stores`
--
ALTER TABLE `su_stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `su_stores_code_unique` (`code`),
  ADD KEY `idx_stores_country_status` (`country`,`status`),
  ADD KEY `idx_stores_online` (`counts_toward_online`),
  ADD KEY `fk_stores_county` (`county_id`),
  ADD KEY `fk_stores_town` (`town_id`),
  ADD KEY `fk_stores_creator` (`created_by`);

--
-- Indexes for table `su_store_stock`
--
ALTER TABLE `su_store_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_store_stock_line` (`store_id`,`product_id`,`variant_id`),
  ADD KEY `idx_store_stock_product` (`product_id`,`variant_id`);

--
-- Indexes for table `su_store_users`
--
ALTER TABLE `su_store_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_store_users_store_user` (`store_id`,`user_id`),
  ADD KEY `fk_store_users_user` (`user_id`),
  ADD KEY `fk_store_users_role` (`role_id`);

--
-- Indexes for table `su_support_tickets`
--
ALTER TABLE `su_support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `assigned_admin_id` (`assigned_admin_id`);

--
-- Indexes for table `su_support_ticket_replies`
--
ALTER TABLE `su_support_ticket_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `su_system_logs`
--
ALTER TABLE `su_system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_system_logs_action` (`action_type`),
  ADD KEY `idx_system_logs_store` (`store_id`);

--
-- Indexes for table `su_system_messages`
--
ALTER TABLE `su_system_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `recipient_id` (`recipient_id`);

--
-- Indexes for table `su_tax_settings`
--
ALTER TABLE `su_tax_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `su_towns`
--
ALTER TABLE `su_towns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `county_id` (`county_id`);

--
-- Indexes for table `su_two_factor_authentications`
--
ALTER TABLE `su_two_factor_authentications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_users`
--
ALTER TABLE `su_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `su_users_google_id_unique` (`google_id`);

--
-- Indexes for table `su_user_devices`
--
ALTER TABLE `su_user_devices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_user_messages`
--
ALTER TABLE `su_user_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_user_profiles`
--
ALTER TABLE `su_user_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `country_id` (`country_id`),
  ADD KEY `county_id` (`county_id`),
  ADD KEY `town_id` (`town_id`);

--
-- Indexes for table `su_user_roles`
--
ALTER TABLE `su_user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_role` (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `su_visitors_logs`
--
ALTER TABLE `su_visitors_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_visitors_county` (`county_id`),
  ADD KEY `fk_visitors_town` (`town_id`),
  ADD KEY `idx_visitors_session` (`session_id`);

--
-- Indexes for table `su_wishlists`
--
ALTER TABLE `su_wishlists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_product_variant` (`user_id`,`product_id`,`variant_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variant_id` (`variant_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `su_abandoned_carts`
--
ALTER TABLE `su_abandoned_carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `su_abandoned_cart_logs`
--
ALTER TABLE `su_abandoned_cart_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `su_agent_stock`
--
ALTER TABLE `su_agent_stock`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_attendance`
--
ALTER TABLE `su_attendance`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_banners`
--
ALTER TABLE `su_banners`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_blog_categories`
--
ALTER TABLE `su_blog_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_brands`
--
ALTER TABLE `su_brands`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `su_carts`
--
ALTER TABLE `su_carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `su_cart_items`
--
ALTER TABLE `su_cart_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `su_contact_messages`
--
ALTER TABLE `su_contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `su_counties`
--
ALTER TABLE `su_counties`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `su_countries`
--
ALTER TABLE `su_countries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `su_customers`
--
ALTER TABLE `su_customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_customer_payment_preferences`
--
ALTER TABLE `su_customer_payment_preferences`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_discounts`
--
ALTER TABLE `su_discounts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_email_settings`
--
ALTER TABLE `su_email_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_exchange_rate_history`
--
ALTER TABLE `su_exchange_rate_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_faqs`
--
ALTER TABLE `su_faqs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `su_filter_groups`
--
ALTER TABLE `su_filter_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_filter_options`
--
ALTER TABLE `su_filter_options`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_flash_sales`
--
ALTER TABLE `su_flash_sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_held_sales`
--
ALTER TABLE `su_held_sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_income_expenses`
--
ALTER TABLE `su_income_expenses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_invoices`
--
ALTER TABLE `su_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_location_pricing`
--
ALTER TABLE `su_location_pricing`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `su_low_stock_alerts`
--
ALTER TABLE `su_low_stock_alerts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_loyalty_points`
--
ALTER TABLE `su_loyalty_points`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_loyalty_settings`
--
ALTER TABLE `su_loyalty_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_loyalty_tiers`
--
ALTER TABLE `su_loyalty_tiers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_loyalty_transactions`
--
ALTER TABLE `su_loyalty_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_media`
--
ALTER TABLE `su_media`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

--
-- AUTO_INCREMENT for table `su_newsletters`
--
ALTER TABLE `su_newsletters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_newsletter_subscribers`
--
ALTER TABLE `su_newsletter_subscribers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `su_notifications`
--
ALTER TABLE `su_notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_orders`
--
ALTER TABLE `su_orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `su_order_items`
--
ALTER TABLE `su_order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `su_order_loyalty`
--
ALTER TABLE `su_order_loyalty`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_order_returns`
--
ALTER TABLE `su_order_returns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_order_status_history`
--
ALTER TABLE `su_order_status_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `su_pages`
--
ALTER TABLE `su_pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `su_payments`
--
ALTER TABLE `su_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `su_payment_logs`
--
ALTER TABLE `su_payment_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_payment_methods`
--
ALTER TABLE `su_payment_methods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `su_pending_mpesa`
--
ALTER TABLE `su_pending_mpesa`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_pending_users`
--
ALTER TABLE `su_pending_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_permissions`
--
ALTER TABLE `su_permissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `su_products`
--
ALTER TABLE `su_products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `su_product_attributes`
--
ALTER TABLE `su_product_attributes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=442;

--
-- AUTO_INCREMENT for table `su_product_attribute_values`
--
ALTER TABLE `su_product_attribute_values`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=693;

--
-- AUTO_INCREMENT for table `su_product_categories`
--
ALTER TABLE `su_product_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `su_product_labels`
--
ALTER TABLE `su_product_labels`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_product_purposes`
--
ALTER TABLE `su_product_purposes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_product_reviews`
--
ALTER TABLE `su_product_reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_product_variants`
--
ALTER TABLE `su_product_variants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=153;

--
-- AUTO_INCREMENT for table `su_product_variant_attributes`
--
ALTER TABLE `su_product_variant_attributes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1224;

--
-- AUTO_INCREMENT for table `su_quotations`
--
ALTER TABLE `su_quotations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_quotation_items`
--
ALTER TABLE `su_quotation_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_referral_codes`
--
ALTER TABLE `su_referral_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_referral_events`
--
ALTER TABLE `su_referral_events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_registers`
--
ALTER TABLE `su_registers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_register_sessions`
--
ALTER TABLE `su_register_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_roles`
--
ALTER TABLE `su_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `su_sales_agents`
--
ALTER TABLE `su_sales_agents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_sessions`
--
ALTER TABLE `su_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_settings`
--
ALTER TABLE `su_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `su_shipping_expenses`
--
ALTER TABLE `su_shipping_expenses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_shipping_settings`
--
ALTER TABLE `su_shipping_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_stock_adjustments`
--
ALTER TABLE `su_stock_adjustments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_movements`
--
ALTER TABLE `su_stock_movements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_receipts`
--
ALTER TABLE `su_stock_receipts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_receipt_items`
--
ALTER TABLE `su_stock_receipt_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_takes`
--
ALTER TABLE `su_stock_takes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_take_items`
--
ALTER TABLE `su_stock_take_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_transfers`
--
ALTER TABLE `su_stock_transfers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stock_transfer_items`
--
ALTER TABLE `su_stock_transfer_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_storefront_popups`
--
ALTER TABLE `su_storefront_popups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_stores`
--
ALTER TABLE `su_stores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_store_stock`
--
ALTER TABLE `su_store_stock`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_store_users`
--
ALTER TABLE `su_store_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_support_tickets`
--
ALTER TABLE `su_support_tickets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_support_ticket_replies`
--
ALTER TABLE `su_support_ticket_replies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_system_logs`
--
ALTER TABLE `su_system_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_system_messages`
--
ALTER TABLE `su_system_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `su_tax_settings`
--
ALTER TABLE `su_tax_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_towns`
--
ALTER TABLE `su_towns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `su_two_factor_authentications`
--
ALTER TABLE `su_two_factor_authentications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_users`
--
ALTER TABLE `su_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `su_user_devices`
--
ALTER TABLE `su_user_devices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_user_messages`
--
ALTER TABLE `su_user_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_user_profiles`
--
ALTER TABLE `su_user_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_user_roles`
--
ALTER TABLE `su_user_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `su_visitors_logs`
--
ALTER TABLE `su_visitors_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3703;

--
-- AUTO_INCREMENT for table `su_wishlists`
--
ALTER TABLE `su_wishlists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `su_abandoned_carts`
--
ALTER TABLE `su_abandoned_carts`
  ADD CONSTRAINT `fk_abandoned_carts_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_abandoned_cart_logs`
--
ALTER TABLE `su_abandoned_cart_logs`
  ADD CONSTRAINT `fk_abandoned_logs_product` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_abandoned_logs_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_agent_stock`
--
ALTER TABLE `su_agent_stock`
  ADD CONSTRAINT `fk_agent_stock_agent` FOREIGN KEY (`agent_id`) REFERENCES `su_sales_agents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_agent_stock_product` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_attendance`
--
ALTER TABLE `su_attendance`
  ADD CONSTRAINT `fk_attendance_store` FOREIGN KEY (`store_id`) REFERENCES `su_stores` (`id`),
  ADD CONSTRAINT `fk_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`);

--
-- Constraints for table `su_carts`
--
ALTER TABLE `su_carts`
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_cart_items`
--
ALTER TABLE `su_cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `su_carts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `su_product_variants` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `su_counties`
--
ALTER TABLE `su_counties`
  ADD CONSTRAINT `fk_counties_country` FOREIGN KEY (`country_id`) REFERENCES `su_countries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_customers`
--
ALTER TABLE `su_customers`
  ADD CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_customer_payment_preferences`
--
ALTER TABLE `su_customer_payment_preferences`
  ADD CONSTRAINT `fk_payment_prefs_method` FOREIGN KEY (`payment_method_id`) REFERENCES `su_payment_methods` (`id`),
  ADD CONSTRAINT `fk_payment_prefs_user` FOREIGN KEY (`user_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_exchange_rate_history`
--
ALTER TABLE `su_exchange_rate_history`
  ADD CONSTRAINT `fk_exchange_rate_user` FOREIGN KEY (`set_by`) REFERENCES `su_users` (`id`);

--
-- Constraints for table `su_filter_options`
--
ALTER TABLE `su_filter_options`
  ADD CONSTRAINT `su_filter_options_filter_group_id_foreign` FOREIGN KEY (`filter_group_id`) REFERENCES `su_filter_groups` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_flash_sales`
--
ALTER TABLE `su_flash_sales`
  ADD CONSTRAINT `fk_flash_sales_product` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_income_expenses`
--
ALTER TABLE `su_income_expenses`
  ADD CONSTRAINT `fk_income_expenses_store` FOREIGN KEY (`store_id`) REFERENCES `su_stores` (`id`);

--
-- Constraints for table `su_product_purpose`
--
ALTER TABLE `su_product_purpose`
  ADD CONSTRAINT `su_product_purpose_product_fk` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `su_product_purpose_purpose_fk` FOREIGN KEY (`purpose_id`) REFERENCES `su_product_purposes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_product_relationships`
--
ALTER TABLE `su_product_relationships`
  ADD CONSTRAINT `su_product_relationships_product_fk` FOREIGN KEY (`product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `su_product_relationships_related_fk` FOREIGN KEY (`related_product_id`) REFERENCES `su_products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

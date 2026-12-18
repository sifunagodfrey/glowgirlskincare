-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 18, 2026 at 09:50 AM
-- Server version: 11.4.14-MariaDB-cll-lve
-- PHP Version: 8.5.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `glowgirl_skincare`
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

--
-- Dumping data for table `su_abandoned_carts`
--

INSERT INTO `su_abandoned_carts` (`id`, `user_id`, `cart_data`, `last_updated`, `recovered`, `reminder_sent`, `created_at`) VALUES
(16, 2, '{\"total\":27489,\"total_items\":11,\"items\":[{\"product_id\":77,\"product_name\":\"Vivida Sunscreen Spray SPF 50+ PA+++ | Brighten Skin (100ml \\/ 3.52 fl. oz.)\",\"quantity\":11,\"price\":2499,\"subtotal\":27489}]}', '2026-12-17 10:56:40', 0, 0, '2026-12-17 10:56:40');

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

--
-- Dumping data for table `su_abandoned_cart_logs`
--

INSERT INTO `su_abandoned_cart_logs` (`id`, `user_id`, `product_id`, `sent_at`) VALUES
(19, 2, 77, '2026-12-17 10:56:40');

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
-- Table structure for table `su_blog_posts`
--

CREATE TABLE `su_blog_posts` (
  `id` int(10) UNSIGNED NOT NULL,
  `author_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `excerpt` text DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_blog_tags`
--

CREATE TABLE `su_blog_tags` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(15, 'Manjano', 'manjano', NULL, NULL, NULL, '2026-12-11 08:30:31'),
(16, 'KOEC', 'koec', NULL, NULL, NULL, '2026-12-15 10:40:12'),
(17, 'Blanche', 'blanche', NULL, NULL, NULL, '2026-12-16 11:00:04'),
(18, 'Obby Aggy', 'obby-aggy', NULL, NULL, NULL, '2026-12-16 11:00:04'),
(19, 'Pearl Essence', 'pearl-essence', NULL, NULL, NULL, '2026-12-16 11:00:04'),
(20, 'Saffron', 'saffron', NULL, NULL, NULL, '2026-12-16 11:00:04'),
(21, 'Reet Beauty Products', 'reet-beauty-products', NULL, NULL, NULL, '2026-12-16 11:31:32'),
(22, 'Pearl Essential', 'pearl-essential', NULL, NULL, NULL, '2026-12-16 11:31:32'),
(23, 'Marina', 'marina', NULL, NULL, NULL, '2026-12-16 11:31:32'),
(24, 'Serenite', 'serenite', NULL, NULL, NULL, '2026-12-16 11:31:32'),
(25, 'Goddess Glow', 'goddess-glow', NULL, NULL, NULL, '2026-12-16 11:31:32'),
(26, 'Nubiance Glow', 'nubiance-glow', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(27, 'Viera', 'viera', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(28, 'Lemon Glow', 'lemon-glow', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(29, 'Dela', 'dela', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(30, 'Nubiani', 'nubiani', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(31, 'Pure Glow', 'pure-glow', NULL, NULL, NULL, '2026-12-16 11:53:20'),
(32, 'Vita B3', 'vita-b3', NULL, NULL, NULL, '2026-12-16 12:09:13'),
(33, 'Molimix', 'molimix', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(34, 'Elinna Glow', 'elinna-glow', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(35, 'Lavender Glow', 'lavender-glow', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(36, 'Miranda Glow', 'miranda-glow', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(37, 'Opal Glow', 'opal-glow', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(38, 'Nubiance', 'nubiance', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(39, 'Yellow Plus', 'yellow-plus', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(40, 'Heavenly', 'heavenly', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(41, 'Princess', 'princess', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(42, 'Rapha', 'rapha', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(43, 'Kennite', 'kennite', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(44, 'Crocus', 'crocus', NULL, NULL, NULL, '2026-12-16 12:27:32'),
(45, 'Arresal', 'arresal', NULL, NULL, NULL, '2026-12-16 12:27:32');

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
(8, 2, 'kenya', '2026-12-10 17:03:58', '2026-12-10 17:03:58'),
(9, 4, 'kenya', '2026-12-14 15:06:25', '2026-12-14 15:06:25'),
(10, 11, 'kenya', '2026-12-17 14:56:57', '2026-12-17 14:56:57');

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

--
-- Dumping data for table `su_cart_items`
--

INSERT INTO `su_cart_items` (`id`, `cart_id`, `product_id`, `variant_id`, `quantity`, `price_at_time`, `length`, `width`, `height`, `weight`, `created_at`, `updated_at`) VALUES
(28, 8, 77, NULL, 11, 2499.00, 0, 0, 0, 0, '2026-12-17 10:56:34', '2026-12-17 10:56:34');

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
(1, 'smtp', 'mail.glowgirlskincare.co.ke', 587, 'info@glowgirlskincare.co.ke', 'TG2cV7KxTjjPSKtLcryW', 'tls', 'info@glowgirlskincare.co.ke', 'Glowgirl Skincare Kenya', '2026-12-17 16:26:25');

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

--
-- Dumping data for table `su_faqs`
--

INSERT INTO `su_faqs` (`id`, `question`, `answer`, `position`, `is_active`, `created_at`, `updated_at`) VALUES
(13, 'How do I place an order?', 'Browse our products, add the items you want to your cart and go to checkout. Enter your delivery details, choose a payment method and confirm your order. You will receive a confirmation once your order is received.\n\nYou can also contact us on WhatsApp (0793830182) if you would like help choosing products or placing an order.', 1, 1, '2026-12-14 11:38:42', NULL),
(14, 'Do I need an account to shop?', 'An account makes shopping faster and lets you track orders, save a wishlist and earn loyalty points. You can create one at checkout or from the sign-up page.', 2, 1, '2026-12-14 11:38:42', NULL),
(15, 'What payment methods do you accept?', 'The payment methods available to you are shown at checkout. Depending on your location and order, these can include mobile money, card payments, bank transfer and pay on delivery. All online payments are processed securely by our payment providers.', 3, 1, '2026-12-14 11:38:42', NULL),
(16, 'Can I pay when my order is delivered?', 'Yes, pay on delivery is available for eligible orders and locations. If it is available for your order, you will see it as an option at checkout. Please have the exact amount ready for the rider.', 4, 1, '2026-12-14 11:38:42', NULL),
(17, 'Where do you deliver?', 'We deliver across Kenya and to selected locations in Uganda. Choose your county and town at checkout to see the delivery charge for your location.', 5, 1, '2026-12-14 11:38:42', NULL),
(18, 'How much does delivery cost and how long does it take?', 'The delivery charge depends on your location and the size and weight of your order, and is shown at checkout before you pay. Delivery times depend on where you are. Orders within Nairobi are usually quicker than deliveries to other counties. We will confirm the expected delivery time when we process your order.', 6, 1, '2026-12-14 11:38:42', NULL),
(19, 'How can I track my order?', 'Use the Track an Order page on our website with your order number, or sign in to your account to see your order status. You can also message us on WhatsApp with your order number.', 7, 1, '2026-12-14 11:38:42', NULL),
(20, 'Can I change or cancel my order?', 'Yes, as long as it has not been dispatched. Contact us as soon as possible with your order number and we will help. If you already paid, we will refund you.', 8, 1, '2026-12-14 11:38:42', NULL),
(21, 'What is your return and refund policy?', 'You can ask to return an unused, unopened product within 7 days of delivery. If your order arrives damaged, faulty or wrong, contact us within 48 hours with photos and we will replace it or refund you. Please read our Refund Policy for the full details.', 9, 1, '2026-12-14 11:38:42', NULL),
(22, 'How long do refunds take?', 'Approved refunds are processed within 7 working days, to the payment method you used or to your Glowgirl wallet if you prefer. Card and bank refunds may take a little longer to show, depending on your bank.', 10, 1, '2026-12-14 11:38:42', NULL),
(23, 'My order arrived damaged or wrong. What should I do?', 'We are sorry about that. Contact us on WhatsApp or by phone within 48 hours of delivery and send clear photos of the item and the packaging. We will arrange a replacement or a full refund.', 11, 1, '2026-12-14 11:38:42', NULL),
(24, 'How do I know which products suit my skin?', 'Tell us about your skin type and concerns, such as dryness, dullness, breakouts or dark marks, and our team will suggest a routine. Message us on WhatsApp for free guidance. Always read the label and ingredients before use.', 12, 1, '2026-12-14 11:38:42', NULL),
(25, 'Should I do a patch test before using a new product?', 'Yes. Apply a small amount to a discreet area, such as behind the ear or inner forearm, and wait 24 hours before using the product on your face or body. Stop using a product and seek medical advice if you have a reaction.', 13, 1, '2026-12-14 11:38:42', NULL),
(26, 'Are your products safe to use during pregnancy?', 'Some skincare ingredients are not recommended during pregnancy or breastfeeding. Please check the ingredients list and speak to your doctor or healthcare professional before using a new product.', 14, 1, '2026-12-14 11:38:42', NULL),
(27, 'Do I get rewards for shopping with you?', 'Yes. Signed-in customers can earn loyalty points on eligible orders and use referral codes. You can see your points and rewards in your account.', 15, 1, '2026-12-14 11:38:42', NULL),
(28, 'Can I visit your shop?', 'Yes. You can visit us in Nairobi. Our shop addresses are listed on the Contact page and at the bottom of every page.', 16, 1, '2026-12-14 11:38:42', NULL),
(29, 'How do I contact Glowgirl?', 'Call or WhatsApp us on 0793830182, use the contact form on our Contact page, or visit one of our shops in Nairobi. We reply as quickly as we can.', 17, 1, '2026-12-14 11:38:42', NULL),
(30, 'How is my personal information used?', 'We use your details only to process your orders, run your account and, if you agree, send you updates and offers. We never sell your data. Please read our Privacy Policy to learn more about how we protect it and your rights.', 18, 1, '2026-12-14 11:38:42', NULL);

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

--
-- Dumping data for table `su_location_pricing`
--

INSERT INTO `su_location_pricing` (`id`, `town_id`, `store_id`, `price`, `distance_km`, `estimated_delivery_days`, `updated_at`) VALUES
(71, 1, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(72, 88, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(73, 89, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(74, 90, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(75, 91, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(76, 92, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(77, 93, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(78, 94, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(79, 95, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(80, 96, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(81, 2, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(82, 97, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(83, 98, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(84, 99, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(85, 100, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(86, 101, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(87, 102, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(88, 103, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(89, 104, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(90, 105, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(91, 3, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(92, 106, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(93, 107, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(94, 108, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(95, 109, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(96, 110, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(97, 111, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(98, 112, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(99, 113, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(100, 114, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(101, 115, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(102, 116, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(103, 117, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(104, 4, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(105, 58, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(106, 118, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(107, 119, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(108, 120, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(109, 121, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(110, 122, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(111, 123, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(112, 124, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(113, 125, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(114, 5, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(115, 126, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(116, 127, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(117, 128, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(118, 129, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(119, 130, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(120, 131, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(121, 132, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(122, 133, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(123, 6, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(124, 57, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(125, 134, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(126, 135, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(127, 136, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(128, 137, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(129, 138, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(130, 7, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(131, 139, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(132, 140, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(133, 141, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(134, 142, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(135, 143, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(136, 144, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(137, 145, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(138, 146, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(139, 147, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(140, 8, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(141, 148, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(142, 149, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(143, 150, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(144, 151, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(145, 152, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(146, 153, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(147, 154, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(148, 155, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(149, 156, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(150, 9, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(151, 157, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(152, 158, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(153, 159, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(154, 160, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(155, 161, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(156, 162, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(157, 163, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(158, 164, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(159, 10, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(160, 165, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(161, 166, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(162, 167, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(163, 168, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(164, 169, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(165, 170, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(166, 171, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(167, 172, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(168, 173, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(169, 11, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(170, 174, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(171, 175, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(172, 176, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(173, 177, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(174, 178, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(175, 179, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(176, 12, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(177, 180, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(178, 181, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(179, 182, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(180, 183, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(181, 184, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(182, 185, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(183, 186, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(184, 187, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(185, 188, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(186, 189, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(187, 13, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(188, 59, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(189, 190, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(190, 191, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(191, 192, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(192, 193, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(193, 194, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(194, 195, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(195, 196, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(196, 14, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(197, 197, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(198, 198, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(199, 199, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(200, 200, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(201, 201, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(202, 202, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(203, 203, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(204, 204, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(205, 205, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(206, 15, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(207, 206, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(208, 207, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(209, 208, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(210, 209, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(211, 210, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(212, 211, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(213, 212, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(214, 213, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(215, 214, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(216, 215, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(217, 16, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(218, 216, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(219, 217, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(220, 218, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(221, 219, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(222, 220, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(223, 221, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(224, 222, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(225, 223, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(226, 224, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(227, 225, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(228, 226, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(229, 227, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(230, 17, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(231, 53, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(232, 228, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(233, 229, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(234, 230, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(235, 231, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(236, 232, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(237, 233, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(238, 234, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(239, 235, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(240, 236, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(241, 18, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(242, 55, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(243, 237, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(244, 238, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(245, 239, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(246, 240, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(247, 241, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(248, 242, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(249, 243, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(250, 244, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(251, 245, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(252, 246, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(253, 19, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(254, 247, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(255, 248, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(256, 249, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(257, 250, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(258, 251, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(259, 252, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(260, 253, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(261, 254, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(262, 255, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(263, 256, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(264, 20, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(265, 51, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(266, 257, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(267, 258, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(268, 259, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(269, 260, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(270, 261, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(271, 262, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(272, 263, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(273, 264, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(274, 21, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(275, 265, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(276, 266, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(277, 267, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(278, 268, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(279, 269, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(280, 270, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(281, 271, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(282, 272, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(283, 273, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(284, 274, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(285, 275, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(286, 22, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(287, 276, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(288, 277, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(289, 278, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(290, 279, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(291, 280, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(292, 281, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(293, 282, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(294, 283, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(295, 284, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(296, 285, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(297, 286, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(298, 287, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(299, 288, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(300, 289, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(301, 290, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(302, 23, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(303, 61, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(304, 291, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(305, 292, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(306, 293, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(307, 294, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(308, 295, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(309, 296, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(310, 297, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(311, 298, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(312, 24, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(313, 64, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(314, 299, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(315, 300, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(316, 301, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(317, 302, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(318, 303, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(319, 304, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(320, 305, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(321, 25, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(322, 56, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(323, 306, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(324, 307, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(325, 308, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(326, 309, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(327, 310, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(328, 311, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(329, 312, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(330, 26, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(331, 60, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(332, 313, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(333, 314, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(334, 315, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(335, 316, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(336, 317, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(337, 318, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(338, 319, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(339, 320, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(340, 27, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(341, 62, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(342, 321, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(343, 322, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(344, 323, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(345, 324, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(346, 325, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(347, 326, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(348, 327, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(349, 328, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(350, 329, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(351, 330, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(352, 331, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(353, 332, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(354, 333, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(355, 28, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(356, 50, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(357, 334, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(358, 335, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(359, 336, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(360, 337, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(361, 338, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(362, 339, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(363, 340, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(364, 341, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(365, 342, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(366, 29, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(367, 54, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(368, 343, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(369, 344, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(370, 345, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(371, 346, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(372, 347, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(373, 348, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(374, 349, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(375, 350, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(376, 351, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(377, 30, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(378, 49, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(379, 352, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(380, 353, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(381, 354, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(382, 355, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(383, 356, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(384, 357, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(385, 358, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(386, 359, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(387, 31, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(388, 52, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(389, 360, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(390, 361, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(391, 362, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(392, 363, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(393, 364, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(394, 365, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(395, 366, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(396, 367, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(397, 32, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(398, 368, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(399, 369, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(400, 370, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(401, 371, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(402, 372, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(403, 373, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(404, 374, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(405, 375, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(406, 376, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(407, 377, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(408, 378, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(409, 379, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(410, 380, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(411, 33, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(412, 381, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(413, 382, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(414, 383, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(415, 384, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(416, 385, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(417, 386, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(418, 387, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(419, 388, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(420, 389, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(421, 390, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(422, 34, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(423, 391, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(424, 392, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(425, 393, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(426, 394, NULL, 200.00, NULL, NULL, '2026-12-17 15:49:35'),
(427, 395, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(428, 396, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(429, 397, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(430, 398, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(431, 399, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(432, 400, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(433, 401, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(434, 402, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(435, 35, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(436, 403, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(437, 404, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(438, 405, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(439, 406, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(440, 407, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(441, 408, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(442, 409, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(443, 410, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(444, 411, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(445, 412, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(446, 36, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(447, 413, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(448, 414, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(449, 415, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(450, 416, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(451, 417, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(452, 418, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(453, 419, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(454, 37, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(455, 420, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(456, 421, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(457, 422, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(458, 423, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(459, 424, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(460, 425, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(461, 426, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(462, 427, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(463, 428, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(464, 429, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(465, 430, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(466, 38, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(467, 63, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(468, 431, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(469, 432, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(470, 433, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(471, 434, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(472, 435, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(473, 436, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(474, 437, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(475, 438, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(476, 39, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(477, 439, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(478, 440, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(479, 441, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(480, 442, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(481, 443, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(482, 444, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(483, 445, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(484, 446, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(485, 447, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(486, 448, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(487, 449, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(488, 40, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(489, 450, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(490, 451, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(491, 452, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(492, 453, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(493, 454, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(494, 455, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(495, 456, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(496, 457, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(497, 458, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(498, 459, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(499, 41, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(500, 460, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(501, 461, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(502, 462, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(503, 463, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(504, 464, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(505, 465, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(506, 466, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(507, 467, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(508, 468, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(509, 469, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(510, 42, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(511, 470, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(512, 471, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(513, 472, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(514, 473, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(515, 474, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(516, 475, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(517, 476, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(518, 477, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(519, 478, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(520, 479, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(521, 43, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(522, 480, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(523, 481, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(524, 482, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(525, 483, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(526, 484, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(527, 485, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(528, 486, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(529, 487, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(530, 488, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(531, 489, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(532, 44, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(533, 490, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(534, 491, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(535, 492, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(536, 493, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(537, 494, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(538, 495, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(539, 496, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(540, 497, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(541, 498, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(542, 45, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(543, 499, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(544, 500, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(545, 501, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(546, 502, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(547, 503, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(548, 504, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(549, 505, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(550, 506, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(551, 507, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(552, 46, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(553, 508, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(554, 509, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(555, 510, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(556, 511, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(557, 512, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(558, 513, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(559, 514, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(560, 515, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(561, 47, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(562, 48, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(563, 65, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(564, 66, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(565, 67, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(566, 68, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(567, 69, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(568, 70, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(569, 71, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(570, 72, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(571, 73, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(572, 74, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(573, 75, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(574, 76, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(575, 77, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(576, 78, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(577, 79, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(578, 80, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(579, 81, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(580, 82, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(581, 83, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(582, 84, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(583, 85, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(584, 86, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(585, 87, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(586, 516, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(587, 517, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(588, 518, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(589, 519, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(590, 520, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(591, 521, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(592, 522, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(593, 523, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(594, 524, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(595, 525, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(596, 526, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(597, 527, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(598, 528, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(599, 529, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(600, 530, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(601, 531, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(602, 532, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(603, 533, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(604, 534, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(605, 535, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57'),
(606, 536, NULL, 0.00, NULL, NULL, '2026-12-11 13:23:57');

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

--
-- Dumping data for table `su_orders`
--

INSERT INTO `su_orders` (`id`, `user_id`, `order_code`, `status`, `payment_status`, `stock_deducted`, `subtotal`, `tax`, `shipping_cost`, `discount`, `total`, `currency`, `shipping_county_id`, `shipping_town_id`, `shipping_street_address`, `phone`, `shipping_status`, `expected_delivery`, `customer_confirmed`, `customer_confirmed_at`, `admin_confirmed`, `admin_confirmed_at`, `admin_confirmed_by`, `mpesa_checkout_request_id`, `pesapal_tracking_id`, `notes`, `created_at`, `updated_at`, `channel`, `delivery_country`, `exchange_rate`, `store_id`, `fulfilment_store_id`, `register_session_id`, `cashier_id`, `agent_id`, `receipt_number`, `customer_name`, `amount_tendered`, `change_given`, `discount_type`, `void_reason`, `refund_reason`, `requested_by`, `approved_by`, `requested_at`, `approved_at`) VALUES
(8, 11, 'GGS00111000', 'refunded', 'refunded', 0, 0.00, 0.00, 150.00, 0.00, 3150.00, 'KES', 47, 48, NULL, NULL, 'cancelled', NULL, 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, '2026-12-17 14:57:11', '2026-12-17 13:05:47', 'online', 'kenya', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL, NULL, NULL, NULL, NULL),
(9, 4, 'GGS00111001', 'processing', 'pending', 1, 0.00, 0.00, 150.00, 0.00, 1649.00, 'KES', 47, 48, NULL, '+254758926969', 'pending', NULL, 0, NULL, 0, NULL, NULL, NULL, NULL, NULL, '2026-12-17 16:27:41', '2026-12-17 13:27:41', 'online', 'kenya', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'none', NULL, NULL, NULL, NULL, NULL, NULL);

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

--
-- Dumping data for table `su_order_items`
--

INSERT INTO `su_order_items` (`id`, `order_id`, `product_id`, `variant_id`, `product_name`, `variant_label`, `quantity`, `price`, `created_at`, `store_id`, `cost_price_at_sale`, `list_price`, `strike_price`, `discount_amount`, `discount_reason`) VALUES
(8, 8, 157, NULL, 'Wix Advanced Youth Restoring Oil', NULL, 1, 3000.00, '2026-12-17 14:57:11', NULL, NULL, NULL, NULL, 0.00, NULL),
(9, 9, 62, NULL, 'Smooth Collagen Diamond Brightening Soap (with Collagen & Natural Extracts)', NULL, 1, 1499.00, '2026-12-17 16:27:41', NULL, NULL, NULL, NULL, 0.00, NULL);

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

--
-- Dumping data for table `su_order_returns`
--

INSERT INTO `su_order_returns` (`id`, `order_id`, `user_id`, `product_id`, `reason`, `status`, `created_at`) VALUES
(1, 8, 11, 157, 'GGS00111000', 'rejected', '2026-12-17 15:40:31'),
(2, 8, 11, 157, 'GGS00111000', 'requested', '2026-12-17 16:05:20');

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

--
-- Dumping data for table `su_order_status_history`
--

INSERT INTO `su_order_status_history` (`id`, `order_id`, `status`, `note`, `changed_by`, `created_at`) VALUES
(15, 8, 'status:pending', 'Order placed', 11, '2026-12-17 14:57:11'),
(16, 8, 'status:processing', 'Cash on delivery order confirmed', NULL, '2026-12-17 14:57:12'),
(17, 8, 'status:in_transit', NULL, 4, '2026-12-17 15:39:29'),
(18, 8, 'payment_status:paid', NULL, 4, '2026-12-17 15:39:29'),
(19, 8, 'shipping_status:in_transit', NULL, 4, '2026-12-17 15:39:29'),
(20, 8, 'status:delivered', NULL, 4, '2026-12-17 16:04:41'),
(21, 8, 'shipping_status:delivered', NULL, 4, '2026-12-17 16:04:41'),
(22, 8, 'status:refunded', NULL, 4, '2026-12-17 16:05:47'),
(23, 8, 'payment_status:refunded', NULL, 4, '2026-12-17 16:05:47'),
(24, 8, 'shipping_status:cancelled', NULL, 4, '2026-12-17 16:05:47'),
(25, 9, 'status:pending', 'Order placed', 4, '2026-12-17 16:27:41'),
(26, 9, 'status:processing', 'Cash on delivery order confirmed', NULL, '2026-12-17 16:27:41');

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
(1, 'Refund Policy', 'refund-policy', '<p><strong>Effective date:</strong> 14 December 2026</p>\n<p>We want you to be happy with your Glowgirl order. This policy explains when you can return a product, how to start a return, and how refunds are made.</p>\n\n<h2>1. Return window</h2>\n<p>You can ask to return an item within <strong>7 days of delivery</strong>. Please contact us within this period so we can approve the return.</p>\n\n<h2>2. Items that can be returned</h2>\n<p>To be accepted, a returned item must be:</p>\n<ul>\n<li>unused, unopened and with its seal, safety film and tamper protection intact;</li>\n<li>in its original packaging and in the condition you received it; and</li>\n<li>accompanied by your order number or proof of purchase.</li>\n</ul>\n\n<h2>3. Items we cannot take back</h2>\n<p>For hygiene and safety reasons, we cannot accept returns of skincare products that have been opened, used or tested, unless they are faulty, damaged or not as described (see section 4). We also cannot accept returns of items marked as final sale or clearance at the time of purchase, or of items damaged after delivery through misuse.</p>\n\n<h2>4. Damaged, faulty or wrong items</h2>\n<p>If your order arrives damaged, leaking, faulty or is not what you ordered, please contact us within <strong>48 hours of delivery</strong> and send clear photos of the product, its packaging and the delivery packaging. Once we confirm the problem, we will send you a replacement or give you a full refund, including the delivery charge, and we will cover the cost of returning the item.</p>\n\n<h2>5. If you have a reaction to a product</h2>\n<p>Stop using the product and seek medical advice if you have a reaction. Contact us and tell us the product name, batch number if available and when you used it. We will review each case with care and may offer a refund, replacement or store credit.</p>\n\n<h2>6. How to start a return</h2>\n<ol>\n<li>Contact us by WhatsApp or phone on <a href=\"tel:0793830182\">0793830182</a>, or through our <a href=\"/contact\">contact page</a>, within the return window.</li>\n<li>Give your order number, the item you want to return, the reason, and photos if the item is damaged or wrong.</li>\n<li>We will confirm if the return is approved and tell you how and where to send or bring the item back. You can also bring it to one of our shops in Nairobi.</li>\n<li>We inspect the item when we receive it and confirm your refund or replacement.</li>\n</ol>\n<p>Please do not send items back before we have approved the return. Returns we have not approved may not be accepted.</p>\n\n<h2>7. Return costs</h2>\n<p>If the return is because of our error (a damaged, faulty or wrong item), we pay for the return. For all other approved returns, you are responsible for the cost of sending the item back.</p>\n\n<h2>8. Refunds</h2>\n<ul>\n<li>Approved refunds are made to the <strong>original payment method</strong>, for example back to the M-Pesa number or card you paid with. If you prefer, you can choose store credit in your Glowgirl wallet instead.</li>\n<li>For pay on delivery orders, we will refund you by M-Pesa or bank transfer using details you give us.</li>\n<li>Refunds are processed within <strong>7 working days</strong> after we approve the return. Card and bank refunds may take longer to appear, depending on your bank or payment provider.</li>\n<li>Standard delivery charges are not refunded for returns that are not our error.</li>\n</ul>\n\n<h2>9. Exchanges</h2>\n<p>If you would like a different product or size, contact us within the return window. Subject to stock, we can exchange eligible items or arrange a refund so you can place a new order.</p>\n\n<h2>10. Cancelling an order</h2>\n<p>You can cancel an order free of charge before it is dispatched. Contact us as soon as possible with your order number. If you have already paid, we will refund you as described above. Once an order has been dispatched, the return rules above apply.</p>\n\n<h2>11. Orders that do not arrive</h2>\n<p>If your order has not arrived within the delivery time we gave you, contact us. We will trace the parcel with the courier and, if it cannot be delivered, send a replacement or refund you in full.</p>\n\n<h2>12. Questions</h2>\n<p>If you are unsure about anything in this policy, contact us using the details below and we will gladly help.</p>', 'Refund and Returns Policy | Glowgirl Skincare Kenya', 'How to return a product or get a refund from Glowgirl Skincare Kenya: return window, eligible items, damaged or wrong orders, and how long refunds take.', 1, '2026-09-17 05:42:36', '2026-12-14 11:38:42'),
(2, 'Terms and Conditions', 'terms-and-conditions', '<p><strong>Effective date:</strong> 14 December 2026</p>\n<p>These Terms and Conditions (\"Terms\") govern your use of https://glowgirlskincare.co.ke (the \"Website\") and any purchase you make from Glowgirl Skincare Kenya (\"Glowgirl\", \"we\", \"us\", \"our\"). By using the Website or placing an order, you agree to these Terms. If you do not agree, please do not use the Website.</p>\n\n<h2>1. About us</h2>\n<p>Glowgirl Skincare Kenya sells skincare products online and from our shops in Nairobi, Kenya. You can reach us by phone or WhatsApp on <a href=\"tel:0793830182\">0793830182</a> or through our <a href=\"/contact\">contact page</a>. Our shop addresses are listed in the contact details at the bottom of this page.</p>\n\n<h2>2. Eligibility and your account</h2>\n<ul>\n<li>You must be at least 18 years old, or have the permission of a parent or guardian, to place an order.</li>\n<li>You may need an account to check out or use features such as the wishlist, loyalty points and order tracking. Keep your login details confidential and tell us straight away if you suspect unauthorised use.</li>\n<li>You must give accurate and complete information, including a correct delivery address and phone number.</li>\n</ul>\n\n<h2>3. Products and product information</h2>\n<ul>\n<li>We take care to describe and photograph our products accurately. Colours, packaging and labelling may differ slightly from the images on screen, and manufacturers may update packaging or formulations without notice.</li>\n<li>Our products are cosmetic products. Descriptions of benefits describe typical results from regular use, and results differ from person to person. Our content is not medical advice and is not a substitute for advice from a doctor or dermatologist.</li>\n<li>Always read the label and ingredients before use and do a patch test first. Stop using a product and seek medical advice if you have an adverse reaction. If you have a skin condition, are pregnant or breastfeeding, or have allergies, check with a healthcare professional before using a new product.</li>\n</ul>\n\n<h2>4. Prices</h2>\n<p>Prices are shown in Kenyan shillings (KES) and, where offered, in Ugandan shillings (UGX). The total you pay, including any applicable taxes and the delivery charge, is shown at checkout before you confirm your order. We may change prices at any time, but a price change does not affect an order we have already confirmed. If we find an obvious pricing error, we may cancel the order and refund you in full.</p>\n\n<h2>5. Placing and accepting orders</h2>\n<p>When you place an order you are making an offer to buy. We will email or message you to confirm receipt, and a contract is formed when we confirm that your order has been accepted or dispatched. We may decline or cancel an order, for example if an item is out of stock, if we cannot deliver to your address, or if we suspect fraud. If we cancel an order you have paid for, we will refund you in full.</p>\n\n<h2>6. Payment</h2>\n<p>The payment methods available are shown at checkout and may include mobile money, card payments, bank transfer and pay on delivery, depending on your location and the items in your order. Payments are processed by our payment providers, who have their own terms. An order is only processed once payment is received or, for pay on delivery orders, once we have confirmed it with you.</p>\n\n<h2>7. Delivery</h2>\n<ul>\n<li>We deliver within Kenya and to selected locations in Uganda. The delivery charge depends on your location and the size and weight of your order, and is shown at checkout.</li>\n<li>Delivery times are estimates, not guarantees, and depend on your location, courier availability and public holidays. We will tell you about any significant delay.</li>\n<li>Please make sure someone is available to receive the order and that your phone is on. If we cannot reach you or deliver after reasonable attempts, we may return the order and you may be charged for redelivery.</li>\n<li>You can follow your order using our <a href=\"/track-order\">order tracking page</a>.</li>\n<li>Ownership of the goods and the risk of loss pass to you when the order is delivered to you.</li>\n<li>Please check your parcel when it arrives and tell us promptly if anything is damaged, missing or wrong.</li>\n</ul>\n\n<h2>8. Returns and refunds</h2>\n<p>Our <a href=\"/refund-policy\">Refund Policy</a> explains when you can return a product and how refunds work. It forms part of these Terms.</p>\n\n<h2>9. Out-of-stock and pre-order items</h2>\n<p>Stock levels change quickly. Where an item is offered for pre-order or backorder, we will tell you on the product page and we will confirm the expected availability when you order. If an item cannot be supplied, we will offer you a refund or an alternative.</p>\n\n<h2>10. Discounts, loyalty points, wallet and referrals</h2>\n<ul>\n<li>Coupons and promotions are subject to the conditions shown with them, may be limited in time or quantity, and cannot be exchanged for cash.</li>\n<li>Loyalty points, wallet credit and referral rewards are governed by the rules shown in your account. We may change or end these programmes, and we may cancel points or credit that were obtained through misuse or fraud.</li>\n</ul>\n\n<h2>11. Reviews and content you submit</h2>\n<p>If you post a review or other content, you confirm that it is honest, that it is your own, and that it does not break the law or the rights of others. You give us a free, non-exclusive right to display it on the Website and in our marketing. We may remove content that is offensive, misleading or unlawful.</p>\n\n<h2>12. Acceptable use</h2>\n<p>You must not misuse the Website, including by attempting to gain unauthorised access, introducing harmful code, scraping data without permission, placing fraudulent orders or using the Website for any unlawful purpose.</p>\n\n<h2>13. Intellectual property</h2>\n<p>The Website and its content, including the Glowgirl name, logo, text, images and design, belong to us or our licensors and are protected by law. You may view and print pages for your personal use, but you may not copy, reproduce or use them commercially without our written permission. Brand names and trademarks of the products we sell belong to their respective owners.</p>\n\n<h2>14. Our responsibility to you</h2>\n<p>We will provide the Website and our products with reasonable care and skill, and our products are expected to be of satisfactory quality and fit for the purpose described. Nothing in these Terms excludes or limits any right you have under the Consumer Protection Act, 2012 or other law that cannot be excluded. Subject to that, we are not liable for indirect or consequential loss, for loss caused by events beyond our reasonable control, or for any use of a product that is contrary to its label or instructions. Our total liability for any order is limited to the amount you paid for that order.</p>\n\n<h2>15. Privacy and cookies</h2>\n<p>Our <a href=\"/privacy-policy\">Privacy Policy</a> and <a href=\"/cookie-policy\">Cookie Policy</a> explain how we use your personal data and cookies.</p>\n\n<h2>16. Governing law and disputes</h2>\n<p>These Terms are governed by the laws of Kenya. If you have a complaint, please contact us first so we can try to resolve it. If we cannot resolve it, the courts of Kenya have jurisdiction, although you may have the right to take your complaint to a consumer protection body in your country.</p>\n\n<h2>17. Changes to these Terms</h2>\n<p>We may update these Terms from time to time. The version on this page when you place an order is the one that applies to that order.</p>\n\n<h2>18. Contact us</h2>\n<p>If you have any questions about these Terms, please contact us using the details below.</p>', 'Terms and Conditions | Glowgirl Skincare Kenya', 'The terms that apply when you browse, order and pay for skincare products from Glowgirl Skincare Kenya, including pricing, delivery, returns and your responsibilities.', 1, '2026-09-17 05:42:36', '2026-12-14 11:38:42'),
(3, 'Privacy Policy', 'privacy-policy', '<p><strong>Effective date:</strong> 14 December 2026</p>\n<p>This Privacy Policy explains how Glowgirl Skincare Kenya (\"Glowgirl\", \"we\", \"us\", \"our\") collects, uses, shares and protects your personal data when you visit https://glowgirlskincare.co.ke, create an account, place an order or contact us. We handle personal data in line with the Data Protection Act, 2019 of Kenya and, for customers in Uganda, the Data Protection and Privacy Act, 2019.</p>\n\n<h2>1. Who we are</h2>\n<p>Glowgirl Skincare Kenya is an online skincare retailer based in Nairobi, Kenya. For the purposes of data protection law we are the data controller of the personal data described in this policy. Our contact details are shown at the bottom of this page.</p>\n\n<h2>2. Personal data we collect</h2>\n<h3>Information you give us</h3>\n<ul>\n<li><strong>Account details:</strong> your name, email address, phone number and password when you register, or your Google account name and email if you sign in with Google.</li>\n<li><strong>Order and delivery details:</strong> delivery address, county and town, phone number, order history, and any delivery notes.</li>\n<li><strong>Payment details:</strong> the payment method you choose and the phone number or email used for payment (for example an M-Pesa number). Card payments are processed by our payment providers, and we do not store your full card number or PIN.</li>\n<li><strong>Communications:</strong> messages you send through our contact form, WhatsApp, phone or email, product reviews, and newsletter subscriptions.</li>\n<li><strong>Loyalty, wallet and referral activity:</strong> points earned and redeemed, wallet balance and transactions, and referral codes you use or share.</li>\n</ul>\n<h3>Information collected automatically</h3>\n<ul>\n<li><strong>Technical data:</strong> IP address, browser type, device type, pages viewed and the date and time of your visit.</li>\n<li><strong>Cart and wishlist data:</strong> items you add to your cart or wishlist, which helps us keep your basket and send reminders about items you left behind.</li>\n<li><strong>Cookie data:</strong> see our <a href=\"/cookie-policy\">Cookie Policy</a>. Analytics cookies are only used if you accept them.</li>\n</ul>\n\n<h2>3. How we use your personal data</h2>\n<ul>\n<li>To create and manage your account and to process, deliver and track your orders.</li>\n<li>To take payment, issue refunds and prevent fraud.</li>\n<li>To respond to your questions, requests, returns and complaints.</li>\n<li>To run our loyalty, wallet and referral programmes.</li>\n<li>To send order updates, and, where you have agreed, newsletters and offers. You can unsubscribe at any time using the link in any email.</li>\n<li>To send reminders about items left in your cart.</li>\n<li>To keep the website secure, understand how it is used and improve it.</li>\n<li>To meet our legal, tax and accounting obligations.</li>\n</ul>\n\n<h2>4. Our legal bases</h2>\n<p>We process personal data where it is necessary to perform our contract with you (for example, delivering your order), where you have given consent (for example, marketing emails and optional cookies), where we have a legal obligation, and where it is in our legitimate interests to run, secure and improve our business, provided these interests are not overridden by your rights.</p>\n\n<h2>5. Who we share your data with</h2>\n<p>We do not sell your personal data. We share it only with people who help us run the store, and only as much as they need:</p>\n<ul>\n<li>delivery and courier partners, so that your order reaches you;</li>\n<li>payment providers and banks, such as mobile money and card payment services, to take payments and process refunds;</li>\n<li>email, SMS and messaging providers that send you order updates and, with your consent, marketing messages;</li>\n<li>website hosting, security and analytics providers;</li>\n<li>professional advisers such as accountants and lawyers; and</li>\n<li>the police, courts, tax or regulatory authorities where the law requires us to.</li>\n</ul>\n\n<h2>6. International transfers</h2>\n<p>Some of our service providers (for example, email, hosting or analytics providers) may process data outside Kenya. Where this happens, we take steps to make sure your data is protected to a standard that meets the requirements of the Data Protection Act, 2019.</p>\n\n<h2>7. How long we keep your data</h2>\n<p>We keep personal data only for as long as needed for the purposes above. Order and payment records are kept for the period required by tax and accounting law. Account data is kept while your account is active. When data is no longer needed, we delete or anonymise it.</p>\n\n<h2>8. How we protect your data</h2>\n<p>We use reasonable technical and organisational measures to protect personal data, including encrypted connections (HTTPS), access controls and password protection. No online service is completely secure, so please use a strong, unique password and keep it private.</p>\n\n<h2>9. Your rights</h2>\n<p>You have the right to:</p>\n<ul>\n<li>be informed about how your data is used;</li>\n<li>access the personal data we hold about you;</li>\n<li>ask us to correct inaccurate or incomplete data;</li>\n<li>ask us to delete your data, subject to our legal obligations;</li>\n<li>object to, or ask us to restrict, certain processing, including direct marketing;</li>\n<li>receive your data in a portable format where this applies; and</li>\n<li>withdraw your consent at any time, without affecting processing already carried out.</li>\n</ul>\n<p>To use these rights, contact us using the details below. You can also request deletion of your account on our <a href=\"/account-deletion\">account deletion page</a>. We may need to verify your identity before acting on a request, and we aim to respond within 30 days.</p>\n\n<h2>10. Children</h2>\n<p>Our store is intended for adults aged 18 and over. We do not knowingly collect personal data from children. If you believe a child has given us personal data, please contact us and we will delete it.</p>\n\n<h2>11. Links to other websites</h2>\n<p>Our website may link to third-party websites such as social media platforms. We are not responsible for their privacy practices, so please read their policies before sharing your data.</p>\n\n<h2>12. Changes to this policy</h2>\n<p>We may update this policy from time to time. The latest version will always be on this page with its effective date. If we make significant changes, we will tell you through the website or by email.</p>\n\n<h2>13. Contact us and complaints</h2>\n<p>If you have questions about this policy or want to use your rights, contact Glowgirl Skincare Kenya by phone or WhatsApp on <a href=\"tel:0793830182\">0793830182</a>, through our <a href=\"/contact\">contact page</a>, or at our shop in Nairobi (see the contact details below).</p>\n<p>If you are not satisfied with how we handle your data, you have the right to complain to the Office of the Data Protection Commissioner in Kenya (<a href=\"https://www.odpc.go.ke\" rel=\"noopener\">www.odpc.go.ke</a>) or, for customers in Uganda, the Personal Data Protection Office.</p>', 'Privacy Policy | Glowgirl Skincare Kenya', 'How Glowgirl Skincare Kenya collects, uses, shares and protects your personal data, and the rights you have under the Kenya Data Protection Act, 2019.', 1, '2026-09-17 05:42:36', '2026-12-14 11:38:42'),
(4, 'Cookie Policy', 'cookie-policy', '<p><strong>Effective date:</strong> 14 December 2026</p>\n<p>This Cookie Policy explains how Glowgirl Skincare Kenya (\"Glowgirl\", \"we\", \"us\") uses cookies and similar technologies on https://glowgirlskincare.co.ke. It should be read with our <a href=\"/privacy-policy\">Privacy Policy</a>.</p>\n\n<h2>1. What are cookies?</h2>\n<p>Cookies are small text files that a website saves on your device when you visit it. They help the website work, remember your choices and understand how it is used. Similar technologies, such as local storage, work in much the same way, and we refer to all of them as \"cookies\" in this policy.</p>\n\n<h2>2. The cookies we use</h2>\n<h3>Essential cookies (always on)</h3>\n<p>These are needed for the store to work and cannot be switched off in our systems. They keep you signed in, remember what is in your cart, keep checkout secure and protect against fraud. Without them, parts of the store would not work.</p>\n<h3>Preference cookies</h3>\n<p>These remember choices you make, such as your cookie choice, so that we do not keep asking you.</p>\n<h3>Analytics cookies (only with your consent)</h3>\n<p>If you click \"Accept optional cookies\", we use analytics, such as Google Analytics, to understand how visitors use the store, for example which pages are popular and where visitors have difficulty. This information is used to improve the store. We do not load analytics cookies if you reject optional cookies.</p>\n\n<table>\n<thead>\n<tr><th>Cookie</th><th>Purpose</th><th>Type</th><th>Duration</th></tr>\n</thead>\n<tbody>\n<tr><td>Session cookie</td><td>Keeps you signed in and remembers your cart during your visit</td><td>Essential</td><td>Session, or until you sign out</td></tr>\n<tr><td>XSRF-TOKEN</td><td>Protects forms and checkout against cross-site request forgery</td><td>Essential</td><td>Session</td></tr>\n<tr><td>glowgirl_cookie_consent</td><td>Stores your choice about optional cookies</td><td>Preference</td><td>7 days</td></tr>\n<tr><td>referral_code</td><td>Remembers a referral link you followed so the reward can be applied</td><td>Functional</td><td>Short period</td></tr>\n<tr><td>Google Analytics cookies (for example _ga)</td><td>Measure visits and usage in a way that does not identify you personally</td><td>Analytics (consent needed)</td><td>Up to 2 years</td></tr>\n</tbody>\n</table>\n\n<h2>3. Third-party cookies</h2>\n<p>Some services we use, such as payment providers during checkout, embedded maps, social media links or video, may set their own cookies. We do not control these cookies, so please see the privacy and cookie policies of those providers for details.</p>\n\n<h2>4. Your choices</h2>\n<ul>\n<li><strong>Cookie banner:</strong> you can accept or reject optional cookies when the banner appears. We ask again after 7 days, and you can change your mind at any time by clearing the \"glowgirl_cookie_consent\" cookie in your browser.</li>\n<li><strong>Browser settings:</strong> most browsers let you block or delete cookies. Blocking essential cookies may stop parts of the store, such as the cart and checkout, from working.</li>\n<li><strong>Google Analytics opt-out:</strong> you can also install the Google Analytics opt-out browser add-on.</li>\n</ul>\n\n<h2>5. Changes to this policy</h2>\n<p>We may update this Cookie Policy if we change the cookies we use or the law changes. The latest version will always be on this page.</p>\n\n<h2>6. Contact us</h2>\n<p>If you have any questions about cookies, please contact us using the details below.</p>', 'Cookie Policy | Glowgirl Skincare Kenya', 'What cookies Glowgirl Skincare Kenya uses, why we use them, and how you can accept, reject or manage them.', 1, '2026-09-17 05:42:36', '2026-12-14 11:38:42'),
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

--
-- Dumping data for table `su_payments`
--

INSERT INTO `su_payments` (`id`, `user_id`, `order_id`, `amount`, `method_id`, `status`, `reference`, `paid_at`, `created_at`, `store_id`, `register_session_id`, `received_by`, `payer_phone`, `transaction_code`) VALUES
(8, 11, 8, 3150.00, 4, 'pending', 'COD-8', NULL, '2026-12-17 11:57:12', NULL, NULL, NULL, NULL, NULL),
(9, 4, 9, 1649.00, 4, 'pending', 'COD-9', NULL, '2026-12-17 13:27:41', NULL, NULL, NULL, NULL, NULL);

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
-- Table structure for table `su_post_tag`
--

CREATE TABLE `su_post_tag` (
  `post_id` int(10) UNSIGNED NOT NULL,
  `tag_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `stock_quantity` int(11) DEFAULT NULL,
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
(62, 'Smooth Collagen Diamond Brightening Soap (with Collagen & Natural Extracts)', 'smooth-collagen-diamond-brightening-soap-with-collagen-natural-extracts', NULL, 13, NULL, 'GGS-00111000', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 99, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796977990-whatsapp-image-2026-12-10-at-134950.jpeg', '<p>Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.</p>', '<p>Reveal your natural glow with the Smooth Collagen Diamond Brightening Soap, a handcrafted, plant-based cleansing bar formulated for both the face and body. Infused with collagen and natural botanical extracts, this gentle daily soap deeply cleanses, moisturizes, and nourishes the skin to leave it feeling soft, refreshed, and luminous.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Anti-Acne Care:</strong> Helps clear existing acne and prevents future breakouts.</li><li><strong>Targets Dark Spots:</strong> Fades dark marks, discoloration, and uneven skin tone for a balanced complexion.</li><li><strong>Glass Skin Radiance:</strong> Brightens and smoothens skin texture to deliver a healthy, glowing finish.</li><li><strong>Gentle &amp; Hydrating:</strong> Made with pure plant extracts that moisturize while cleansing, making it safe for daily use on the face and body.</li></ul>', 3, '2026-12-11 08:30:31', '2026-12-17 13:27:41', '[]', 0),
(63, 'Glow Girl Collagen Face Essence Cream (50ml)', 'glow-girl-collagen-face-essence-cream-50ml', 1, 20, NULL, 'GGS-00111001', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978059-whatsapp-image-2026-12-10-at-113942.jpeg', '<p>Hydrate, firm, and brighten your complexion with the Glow Girl Collagen Face Essence Cream. This lightweight, collagen-infused daily moisturizer deeply nourishes the skin to smooth fine lines, restore elasticity, and leave your face with a soft, youthful glow.</p>', '<p>Give your skin the daily care it deserves with the Glow Girl Collagen Face Essence Cream (50ml), a rich yet fast-absorbing formula designed to revitalize dull, tired skin. Infused with collagen essence, this cream locks in moisture without feeling greasy, helping to improve skin firmness and smooth uneven texture for a radiant complexion.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Deep Hydration:</strong> Replenishes moisture to keep skin soft, supple, and plump all day.</li><li><strong>Anti-Aging &amp; Firming:</strong> Boosts skin elasticity to reduce the appearance of fine lines and wrinkles.</li><li><strong>Brightening Glow:</strong> Revitalizes tired-looking skin for a brighter, more even complexion.</li><li><strong>Gentle Formula:</strong> Suitable for daily facial care across normal, dry, and sensitive skin types.</li></ul>', 4, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(64, 'Glowmol Brightening Face Cream (50gm)', 'glowmol-brightening-face-cream-50gm', 2, 20, NULL, 'GGS-00111002', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978121-whatsapp-image-2026-12-10-at-113959.jpeg', '<p>Achieve a radiant, even complexion with the Glowmol Brightening Face Cream. Formulated to deeply nourish and moisturize, this daily cream helps fade dark spots, brighten dull or yellowish skin tones, and leave your skin glowing and protected.</p>', '<p>Revitalize your daily skincare routine with the Glowmol Brightening Face Cream (50gm), specifically crafted to target dullness, uneven tone, and dark spots. Its rich, nourishing formula absorbs smoothly into the skin to lock in moisture while working to brighten yellowish skin tones for a clearer, healthier-looking glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Brightens Skin Tone:</strong> Helps lift dullness and enhance natural radiance for a vibrant look.</li><li><strong>Evens Skin Complexion:</strong> Balances uneven skin tones for a smoother, more uniform appearance.</li><li><strong>Reduces Dark Spots:</strong> Targets discoloration and blemishes to reveal clearer skin.</li><li><strong>Deeply Nourishes &amp; Protects:</strong> Locks in essential hydration to keep skin soft, moisturized, and shielded against dryness.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(65, '+WIX+ Pure Essences Cream (50g / 1.76 fl. oz.)', 'wix-pure-essences-cream-50g-176-fl-oz', 3, 20, NULL, 'GGS-00111003', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978139-whatsapp-image-2026-12-10-at-114140.jpeg', '<p>Renew and brighten your complexion overnight with the +WIX+ Pure Essences Cream. Formulated for all skin types, this deeply hydrating nightly facial cream clears stubborn dark spots, smooths rough texture, and leaves your skin soft, supple, and glowing.</p>', '<p>Transform dull, uneven skin while you sleep with the +WIX+ Pure Essences Cream (50g), a rich, fast-absorbing nightly renewal treatment. Infused with pure essences, it targets stubborn blemishes, dark spots, and rough patches while forming a breathable moisture barrier that leaves your face looking smooth, elastic, and naturally radiant without feeling greasy.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Dark Spots &amp; Blemishes:</strong> Fades stubborn dark marks, hyperpigmentation, and uneven discoloration.</li><li><strong>Deep Nighttime Hydration:</strong> Locks in lasting moisture to soften rough skin and strengthen the skin barrier.</li><li><strong>Smooths &amp; Firms:</strong> Supports skin elasticity to improve texture and minimize the look of fine lines.</li><li><strong>Non-Greasy Radiance:</strong> Revitalizes tired skin for a healthy, natural glow suitable for all skin types.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(66, 'Glass Skin Spring Oil Free Moisturizer | Divine Brightening (Niacinamide + Ceramide, 50g / 1.72 fl. oz.)', 'glass-skin-spring-oil-free-moisturizer-divine-brightening-niacinamide-ceramide-50g-172-fl-oz', 4, 20, NULL, 'GGS-00111004', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978167-whatsapp-image-2026-12-10-at-114416.jpeg', '<p>Achieve a luminous, dewy glow without the grease with the Glass Skin Spring Oil Free Moisturizer. Powered by Niacinamide and Ceramides, this lightweight daily moisturizer deeply hydrates, brightens uneven skin tone, and strengthens your skin barrier for a smooth, radiant finish.</p>', '<p>Give your skin weightless hydration and a healthy, translucent glow with the Glass Skin Spring Oil Free Moisturizer (50g). Formulated with Niacinamide and Ceramides, this fast-absorbing cream delivers essential moisture without clogging pores or leaving an oily residue, helping to fade dullness, refine skin texture, and reinforce your natural moisture barrier.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Oil-Free Hydration:</strong> Delivers lightweight, non-greasy moisture that keeps skin fresh and balanced all day.</li><li><strong>Divine Brightening:</strong> Infused with Niacinamide to visibly brighten dull skin, fade dark marks, and even out complexion.</li><li><strong>Barrier Strengthening:</strong> Enriched with Ceramides to lock in hydration and protect the skin barrier from dryness.</li><li><strong>Smooth Glass-Skin Finish:</strong> Refines uneven texture to leave skin looking plump, clear, and naturally luminous.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(67, 'Vivida Firming & Brightening Face Cream (Vitamin C + E + Ginger + Turmeric + Ginseng)', 'vivida-firming-brightening-face-cream-vitamin-c-e-ginger-turmeric-ginseng', 5, 20, NULL, 'GGS-00111005', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978196-whatsapp-image-2026-12-10-at-114926.jpeg', '<p>Firm, brighten, and revitalize your skin with the Vivida Firming &amp; Brightening Face Cream. Enriched with Vitamin C, Vitamin E, Ginger, Turmeric, and Ginseng, this nourishing daily cream boosts elasticity, fades dullness, and leaves your complexion smooth and radiant.</p>', '<p>Awaken tired, aging skin with the Vivida Firming &amp; Brightening Face Cream, a potent botanical and vitamin-rich formula designed to restore youthful firmness and glow. Combining antioxidant Vitamins C and E with natural extracts of Ginger, Turmeric, and Ginseng, it works to lift dullness, improve skin elasticity, and protect against environmental stressors.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Firms &amp; Tightens:</strong> Infused with Ginseng and Ginger to support skin elasticity and reduce sagging.</li><li><strong>Brightens Complexion:</strong> Powered by Vitamin C and Turmeric to fade dark spots and revive dull skin.</li><li><strong>Antioxidant Protection:</strong> Enriched with Vitamin E to nourish, soothe, and defend against daily skin damage.</li><li><strong>Smooth &amp; Hydrating:</strong> Absorbs cleanly to leave skin feeling soft, supple, and refreshed.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(68, 'Royal Secret Glow Intensive Glow Brightening Cream (50g)', 'royal-secret-glow-intensive-glow-brightening-cream-50g', 6, 20, NULL, 'GGS-00111006', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978236-whatsapp-image-2026-12-10-at-115133.jpeg', '<p>Unlock a luminous, youthful complexion with the Royal Secret Glow Intensive Glow Brightening Cream. Formulated to deeply hydrate and revitalize dull skin, this rich daily cream evens out skin tone and leaves your face with a soft, radiant glow.</p>', '<p>Treat your skin to intensive radiance with the Royal Secret Glow Intensive Glow Brightening Cream (50g). Crafted to restore vibrancy and smoothness, this silky moisturizing cream melts effortlessly into the skin to fade uneven tone, soften fine lines, and deliver lasting hydration for a healthy, youthful finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Intensive Brightening:</strong> Lifts dullness and enhances natural luminosity for a glowing complexion.</li><li><strong>Youthful Radiance:</strong> Nourishes and plumps skin to promote a smoother, younger-looking appearance.</li><li><strong>Evens Skin Tone:</strong> Helps balance discoloration and blotchiness for a uniform finish.</li><li><strong>Rich Daily Moisture:</strong> Locks in hydration to keep skin feeling velvety soft all day.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(69, 'Glow Plus Face Cream SPF 50 | For Glowing and Extra Whitening (50g)', 'glow-plus-face-cream-spf-50-for-glowing-and-extra-whitening-50g', 7, 20, NULL, 'GGS-00111007', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978273-whatsapp-image-2026-12-10-at-115146.jpeg', '<p>Brighten, smooth, and protect your skin in one step with the Glow Plus Face Cream SPF 50. Formulated to target acne, dark spots, melasma, and wrinkles, this multi-action cream promotes skin renewal while shielding your face from harmful UV rays.</p>', '<p>Give your skin complete daily care and sun defense with the Glow Plus Face Cream SPF 50 (50g). Designed to tackle stubborn pigmentation and signs of aging, its multi-benefit formula works to fade dark marks, calm redness, and support healthy cell renewal—all while providing high-level SPF 50 sun protection.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Acne &amp; Dark Spots:</strong> Helps reduce breakouts, fade blemishes, and target stubborn melasma.</li><li><strong>High Sun Protection:</strong> Built-in SPF 50 shields skin against UV damage and prevents new dark spots from forming.</li><li><strong>Anti-Aging &amp; Anti-Wrinkle:</strong> Supports skin cell renewal to smooth fine lines and maintain firmness.</li><li><strong>Calms Redness:</strong> Soothes irritated skin while promoting a brighter, clearer complexion.</li></ul>', 4, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(70, 'Speed Glow Brightening Face Cream | For Glowing and Yellow Skin Tone', 'speed-glow-brightening-face-cream-for-glowing-and-yellow-skin-tone', 8, 20, NULL, 'GGS-00111008', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978310-whatsapp-image-2026-12-10-at-115201.jpeg', '<p>Refresh dull, yellowish skin tones fast with the Speed Glow Brightening Face Cream. Designed to brighten and balance your complexion, this nourishing daily moisturizer restores natural radiance and leaves skin looking clear, smooth, and healthy.</p>', '<p>Bring instant vitality back to tired-looking skin with the Speed Glow Brightening Face Cream. Specifically formulated to correct dull and yellowish skin tones, this smooth, fast-absorbing cream hydrates deeply while working to brighten discoloration and promote an even, luminous glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Corrects Yellow &amp; Dull Tones:</strong> Targets sallowness to reveal a fresher, brighter complexion.</li><li><strong>Fast Radiance Boost:</strong> Enhances skin clarity and natural glow with consistent daily use.</li><li><strong>Evens Complexion:</strong> Helps smooth out uneven patches and minor discoloration.</li><li><strong>Lightweight Hydration:</strong> Keeps skin soft, moisturized, and comfortable without heavy residue.</li></ul>', 4, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(71, 'DrLolo Lavenda Glow Cream (50g)', 'drlolo-lavenda-glow-cream-50g', 9, 20, NULL, 'GGS-00111009', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978340-whatsapp-image-2026-12-10-at-115212.jpeg', '<p>Target blemishes, freckles, and uneven pigmentation with the DrLolo Lavenda Glow Cream. Formulated to treat acne and fade melasma and dark spots, this daily restorative cream leaves your skin clearer, smoother, and naturally glowing.</p>', '<p>Achieve a clearer, more balanced complexion with the DrLolo Lavenda Glow Cream (50g). Specially formulated to address stubborn skin concerns, this targeted cream works to calm active acne while visibly fading freckles, melasma, and dark spots for a smooth, luminous finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Treats Acne:</strong> Helps clear breakouts and prevent new blemishes from forming.</li><li><strong>Anti-Melasma Action:</strong> Targets deep pigmentation and patchy discoloration for a more uniform tone.</li><li><strong>Fades Freckles &amp; Dark Spots:</strong> Lightens stubborn marks and sunspots to reveal brighter skin.</li><li><strong>Soothing Daily Care:</strong> Gently nourishes skin while restoring clarity and natural radiance.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(72, 'De Blanche Visible Whitening Cream (New Improved Formula, 50g / 1.7 oz.)', 'de-blanche-visible-whitening-cream-new-improved-formula-50g-17-oz', 10, 20, NULL, 'GGS-00111010', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978369-whatsapp-image-2026-12-10-at-115507.jpeg', '<p>Reveal a clearer, brighter, and younger-looking complexion with the De Blanche Visible Whitening Cream. Formulated to fade dark spots, dark circles, and fine lines, this daily cream refreshes and evens out your skin tone for a smooth, luminous glow.</p>', '<p>Restore clarity and radiance to your skin with the De Blanche Visible Whitening Cream (50g), crafted with a new and improved formula for visible results. Designed to target stubborn discoloration and signs of fatigue, it helps fade dark spots, under-eye dark circles, and wrinkles while leaving your skin feeling hydrated, fresh, and rejuvenated.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Fades Dark Spots &amp; Circles:</strong> Targets stubborn dark marks, hyperpigmentation, and under-eye dark circles.</li><li><strong>Visible Brightening:</strong> Evens out skin tone to reveal a clearer, more radiant complexion.</li><li><strong>Anti-Wrinkle Care:</strong> Helps smooth fine lines for a firmer, younger-looking appearance.</li><li><strong>Refreshing Hydration:</strong> Nourishes skin to leave it feeling soft, revitalized, and fresh all day.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(73, 'Nax Glow & Moisture SPF 50 Sunscreen Cream (50g)', 'nax-glow-moisture-spf-50-sunscreen-cream-50g', 11, 16, NULL, 'GGS-00111011', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978406-whatsapp-image-2026-12-10-at-120934.jpeg', '<p>Shield and hydrate your skin every day with the Nax Glow &amp; Moisture SPF 50 Sunscreen Cream. This lightweight, non-greasy formula blocks daily UV damage while keeping your skin soft, moisturized, and protected without feeling heavy.</p>', '<p>Keep your skin safe from sun damage and dryness with the Nax Glow &amp; Moisture SPF 50 Sunscreen Cream (50g). Built for comfortable everyday wear, its non-greasy texture absorbs cleanly into the skin to deliver high-level SPF 50 sun protection alongside lasting moisture for a healthy, natural glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High SPF 50 Protection:</strong> Shields skin from daily UV rays to prevent sunburn and premature aging.</li><li><strong>Non-Greasy Formula:</strong> Absorbs smoothly without leaving a heavy, sticky, or oily residue.</li><li><strong>Glow &amp; Moisture:</strong> Locks in hydration to leave skin feeling soft, supple, and refreshed.</li><li><strong>Everyday Defense:</strong> Protects the skin barrier against harsh sun exposure and environmental stress.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-17 02:22:13', '[]', 0),
(74, 'Royal Secret Tinted Sunscreen SPF 50+ PA+++ (with Niacinamide & Vitamin E, 50ml)', 'royal-secret-tinted-sunscreen-spf-50-pa-with-niacinamide-vitamin-e-50ml', 6, 16, NULL, 'GGS-00111012', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978439-whatsapp-image-2026-12-10-at-120946.jpeg', '<p>Protect and perfect your skin in one step with the Royal Secret Tinted Sunscreen SPF 50+. Enriched with Niacinamide and Vitamin E, this paraben-free, broad-spectrum tinted sunscreen shields against UVA/UVB rays while blending smoothly to even out your complexion.</p>', '<p>Simplify your morning routine with the Royal Secret Tinted Sunscreen SPF 50+ (50ml), a skin-loving sun shield designed for all skin types. Offering broad-spectrum UVA+UVB and PA+++ protection, its lightweight tinted formula evens out skin tone while Niacinamide and Vitamin E work to brighten, nourish, and defend your skin without parabens.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Broad-Spectrum SPF 50+ PA+++:</strong> Delivers strong daily defense against both UVA and UVB rays.</li><li><strong>Natural Tinted Coverage:</strong> Blends seamlessly to blur imperfections and even out skin tone.</li><li><strong>Niacinamide &amp; Vitamin E:</strong> Brightens dullness, supports the skin barrier, and provides antioxidant care.</li><li><strong>Paraben-Free &amp; Gentle:</strong> Clean, lightweight formula suitable for all skin types.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(75, 'La Purrona Sun Protection SPF 50+ PA++++ | High UV Protection All-Day Sun Shield (50ml)', 'la-purrona-sun-protection-spf-50-pa-high-uv-protection-all-day-sun-shield-50ml', 12, 16, NULL, 'GGS-00111013', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978478-whatsapp-image-2026-12-10-at-121031.jpeg', '<p>Enjoy reliable, all-day sun defense with La Purrona Sun Protection SPF 50+ PA++++. Suitable for all skin types, this high-protection sunscreen shields your skin against intense UVA and UVB rays to prevent sun damage and keep your complexion healthy.</p>', '<p>Step into the sun with confidence using La Purrona Sun Protection SPF 50+ PA++++ (50ml), an all-day sun shield engineered for high-performance UV defense. Formulated to suit all skin types, it provides maximum protection against sunburn, tanning, and sun-induced aging while keeping skin comfortable throughout the day.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Maximum UV Defense:</strong> Rated SPF 50+ and PA++++ for superior protection against UVA and UVB rays.</li><li><strong>All-Day Sun Shield:</strong> Long-lasting formula helps prevent sunspots, sunburn, and premature skin aging.</li><li><strong>Suitable for All Skin Types:</strong> Gentle, well-balanced wear designed for daily facial and outdoor protection.</li><li><strong>Smooth Application:</strong> Glides on comfortably without clogging pores or feeling heavy.</li></ul>', 6, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(76, 'Glowmol SPF 50+ Gel PA+++ | Broad-Spectrum Sunscreen (50g / 1.7 oz.)', 'glowmol-spf-50-gel-pa-broad-spectrum-sunscreen-50g-17-oz', 2, 16, NULL, 'GGS-00111014', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978506-whatsapp-image-2026-12-10-at-121429.jpeg', '<p>Stay protected even in heat and humidity with the Glowmol SPF 50+ Gel PA+++. Formulated with Micronized Zinc Oxide, this lightweight, non-greasy gel sunscreen resists sweat while delivering broad-spectrum UVA &amp; UVB protection for all skin types.</p>', '<p>Beat the heat without sacrificing sun protection using the Glowmol SPF 50+ Gel PA+++ (50g). Powered by Micronized Zinc Oxide, Avobenzone, and Sulisobenzone, this fast-absorbing gel is specially crafted to hold up in humid weather and during excessive sweating—leaving a breathable, non-greasy finish across all skin types.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Sweat &amp; Humidity Resistant:</strong> Ideal for hot, humid weather and active days with excessive sweating.</li><li><strong>Broad-Spectrum SPF 50+ PA+++:</strong> Combines Micronized Zinc Oxide with UV filters to block both UVA and UVB rays.</li><li><strong>Lightweight Gel Texture:</strong> Absorbs rapidly with zero greasiness, stickiness, or heavy white cast.</li><li><strong>For All Skin Types:</strong> Breathable, pore-friendly formula comfortable for oily, combination, and dry skin.</li></ul>', 3, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(77, 'Vivida Sunscreen Spray SPF 50+ PA+++ | Brighten Skin (100ml / 3.52 fl. oz.)', 'vivida-sunscreen-spray-spf-50-pa-brighten-skin-100ml-352-fl-oz', 5, 16, NULL, 'GGS-00111015', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978647-whatsapp-image-2026-12-10-at-124951.jpeg', '<p>Refresh, brighten, and protect your skin on the go with the Vivida Sunscreen Spray SPF 50+. Designed in a compact, portable spray bottle, this lightweight mist delivers high-level sun defense while boosting skin radiance anywhere, anytime.</p>', '<p>Make sun protection effortless throughout the day with the Vivida Sunscreen Spray SPF 50+ PA+++ (100ml). Packaged in a travel-friendly spray bottle for easy, mess-free application, this fine mist shields your skin from harsh UV rays while helping to brighten your complexion without ruining makeup or leaving a heavy residue.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High SPF 50+ PA+++ Protection:</strong> Guards skin against daily UV rays to prevent sunburn and sun damage.</li><li><strong>Brightens Skin:</strong> Enhances natural radiance for a fresh, luminous complexion.</li><li><strong>Compact &amp; Portable:</strong> Convenient spray format fits easily in your bag for quick, mess-free reapplication on the go.</li><li><strong>Lightweight Mist:</strong> Absorbs quickly without feeling sticky, greasy, or heavy on the skin.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(78, 'Nax Glow & Moisture Sunscreen Stick SPF 50 (20g)', 'nax-glow-moisture-sunscreen-stick-spf-50-20g', 11, 16, NULL, 'GGS-00111016', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978597-whatsapp-image-2026-12-10-at-122143.jpeg', '<p>Swipe on effortless UV protection and hydration with the Nax Glow &amp; Moisture Sunscreen Stick SPF 50. This portable, mess-free sun stick glides smoothly onto the skin to block harmful UV rays while locking in moisture for a healthy, natural glow.</p>', '<p>Keep your skin protected and hydrated wherever you go with the Nax Glow &amp; Moisture Sunscreen Stick SPF 50 (20g). Designed for zero-mess, hands-free application, this smooth-gliding stick forms an invisible shield against daily UV exposure while moisturizing dry areas to leave skin soft, comfortable, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Mess-Free Stick Application:</strong> Glides easily onto the face and body without getting your hands sticky.</li><li><strong>SPF 50 UV Protection:</strong> Shields skin from harmful sun exposure to help prevent sunburn and premature aging.</li><li><strong>Moisturizes &amp; Glows:</strong> Hydrates dry skin while leaving a smooth, healthy-looking glow.</li><li><strong>Pocket-Sized Convenience:</strong> Compact 20g twist-up tube makes reapplying sunscreen effortless anywhere.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(79, '+WIX+ The Super Sunscreen | Multi-Defense UV Protector SPF 50+ PA++++ (60g / 2.1 fl. oz.)', 'wix-the-super-sunscreen-multi-defense-uv-protector-spf-50-pa-60g-21-fl-oz', 3, 16, NULL, 'GGS-00111017', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978621-whatsapp-image-2026-12-10-at-122322.jpeg', '<p>Defend your skin against intense sun exposure with +WIX+ The Super Sunscreen SPF 50+ PA++++. This broad-spectrum, multi-defense UV protector delivers maximum UVA and UVB coverage to shield your complexion from sunburn, dark spots, and premature aging.</p>', '<p>Give your skin powerhouse daily defense with +WIX+ The Super Sunscreen (60g), a broad-spectrum multi-defense UV protector built for reliable sun care. Rated SPF 50+ and PA++++, its smooth, comfortable formula blocks both burning UVB rays and aging UVA rays to keep your skin protected, calm, and healthy under the sun.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Broad-Spectrum SPF 50+ PA++++:</strong> Provides maximum-level defense against both UVA and UVB rays.</li><li><strong>Multi-Defense UV Protection:</strong> Helps prevent sunburn, sun-induced dark spots, and premature skin aging.</li><li><strong>Smooth Everyday Wear:</strong> Spreads evenly across the skin without feeling heavy or greasy.</li><li><strong>Generous 60g Size:</strong> Ideal for daily facial and neck sun protection.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(80, 'RYN Essence Perfect Sunscreen SPF 50 | UVA/UVB High Protection (50ml / 1.70 oz.)', 'ryn-essence-perfect-sunscreen-spf-50-uvauvb-high-protection-50ml-170-oz', 13, 16, NULL, 'GGS-00111018', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978690-whatsapp-image-2026-12-10-at-125043.jpeg', '<p>Calm, hydrate, and shield your skin daily with the RYN Essence Perfect Sunscreen SPF 50. Offering high UVA/UVB protection, this soothing and moisturizing sunscreen defends against sun damage while keeping your skin soft, comfortable, and balanced.</p>', '<p>Protect and pamper your skin in a single step with the RYN Essence Perfect Sunscreen SPF 50 (50ml). Formulated to deliver high-level UVA and UVB defense alongside soothing hydration, this gentle daily sunscreen helps prevent sun irritation and dryness while leaving your complexion smooth and refreshed.</p><p><strong>Key Benefits</strong></p><ul><li><strong>High UVA/UVB Protection:</strong> Rated SPF 50 to guard skin against sunburn and daily UV damage.</li><li><strong>Soothing Formula:</strong> Calms sun-stressed skin to keep your complexion comfortable outdoors.</li><li><strong>Deeply Moisturizing:</strong> Replenishes hydration to prevent dryness and flakiness under the sun.</li><li><strong>Gentle Daily Care:</strong> Lightweight texture suitable for comfortable everyday wear.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(81, 'Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml)', 'glass-skin-spring-pigment-control-sunscreen-spf-50-pa-100ml', 4, 16, NULL, 'GGS-00111019', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978717-whatsapp-image-2026-12-10-at-130044.jpeg', '<p>Prevent dark spots and achieve a radiant, invisible finish with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++. Infused with antioxidants, this hydrating daily sunscreen protects against UVA/UVB rays with zero white cast for a smooth glass-skin glow.</p>', '<p>Shield your skin from sun-induced pigmentation while maintaining a luminous, natural look with the Glass Skin Spring Pigment Control Sunscreen SPF 50+ PA++++ (100ml). Formulated with anti-aging antioxidants and hydrating ingredients, it blends seamlessly into all skin tones with an invisible, no-white-cast finish that leaves skin plump, protected, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Dark Spot &amp; Pigment Control:</strong> High SPF 50+ PA++++ defense helps prevent sunspots, melasma, and uneven darkening.</li><li><strong>Invisible Finish (No White Cast):</strong> Blends cleanly into all skin tones without leaving chalky residue.</li><li><strong>Hydrates &amp; Moisturizes:</strong> Locks in moisture to create a smooth, dewy glass-skin complexion.</li><li><strong>Anti-Aging &amp; Antioxidants:</strong> Protects skin against free radicals and premature sun-induced aging.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(82, 'Vivida Chamomile Beauty Soap | Firming & Brightening (120g)', 'vivida-chamomile-beauty-soap-firming-brightening-120g', 5, 13, NULL, 'GGS-00111020', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978749-whatsapp-image-2026-12-10-at-131248.jpeg', '<p>Cleanse, soothe, and brighten your skin with the Vivida Chamomile Beauty Soap. Infused with calming chamomile extracts, this gentle daily cleansing bar helps firm skin texture, lift dullness, and leave your complexion feeling soft, fresh, and radiant.</p>', '<p>Elevate your daily cleansing routine with the Vivida Chamomile Beauty Soap (120g), crafted to purify while keeping skin calm and hydrated. Enriched with soothing chamomile, its rich lather gently washes away dirt and excess oil while supporting firmer, brighter, and more even-toned skin without stripping natural moisture.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Calms &amp; Soothes:</strong> Infused with chamomile extract to comfort sensitive or irritated skin.</li><li><strong>Firming &amp; Brightening:</strong> Helps tone skin texture and revive dull complexions for a healthy glow.</li><li><strong>Gentle Daily Cleansing:</strong> Removes impurities cleanly without leaving skin tight or dry.</li><li><strong>Soft, Smooth Finish:</strong> Leaves face and body feeling refreshed, balanced, and velvety soft.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-16 16:16:54', '[]', 0),
(83, 'Vivida Extra Glow Soap | Honey + Milk', 'vivida-extra-glow-soap-honey-milk', 5, 13, NULL, 'GGS-00111021', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978771-whatsapp-image-2026-12-10-at-132159.jpeg', '<p>Nourish and illuminate your skin every wash with the Vivida Extra Glow Soap (Honey + Milk). Blended with moisturizing honey and creamy milk extracts, this rich bar gently cleanses, softens rough texture, and boosts natural radiance for a healthy, supple glow.</p>', '<p>Treat your skin to deep nourishment and luminosity with the Vivida Extra Glow Soap. Combining the natural humectant power of honey with soothing milk proteins, this creamy cleansing bar melts away impurities while locking in moisture to leave dry, dull skin feeling silky smooth and visibly brighter.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Extra Glow Radiance:</strong> Lifts dullness to reveal a brighter, more luminous complexion.</li><li><strong>Deep Honey &amp; Milk Hydration:</strong> Replenishes lost moisture and softens dry, rough skin patches.</li><li><strong>Gentle Exfoliation &amp; Renewal:</strong> Milk extracts help smooth uneven texture for a refined finish.</li><li><strong>Creamy, Nourishing Lather:</strong> Cleanses thoroughly while keeping skin barrier soft and conditioned.</li></ul>', 1, '2026-12-11 08:30:31', '2026-12-16 17:10:34', '[]', 0),
(84, 'Original Saffron Soap', 'original-saffron-soap', NULL, 13, NULL, 'GGS-00111022', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978803-whatsapp-image-2026-12-10-at-135344.jpeg', '<p>Brighten your complexion and fade dark marks naturally with the Original Saffron Soap. Enriched with pure saffron extracts, this revitalizing beauty bar helps even out skin tone, clear blemishes, and restore a warm, healthy glow.</p>', '<p>Experience timeless herbal skincare with the Original Saffron Soap, formulated to rejuvenate tired, uneven skin. Packed with antioxidant-rich saffron extracts, this gentle cleansing bar works to fade stubborn dark spots, refine pores, and enhance skin clarity—leaving your face and body radiant and refreshed.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Natural Skin Brightening:</strong> Infused with saffron to revive dull skin and boost natural luminosity.</li><li><strong>Fades Dark Spots &amp; Blemishes:</strong> Targets uneven pigmentation, acne marks, and sun discoloration.</li><li><strong>Antioxidant Protection:</strong> Helps defend skin against environmental stressors and premature dullness.</li><li><strong>Daily Face &amp; Body Care:</strong> Produces a rich, soothing lather suitable for everyday cleansing.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-16 20:18:46', '[]', 0),
(85, 'Pearl Essence Soap | Skin Silk, Whitening and Nourish Series', 'pearl-essence-soap-skin-silk-whitening-and-nourish-series', NULL, 13, NULL, 'GGS-00111023', 1799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978833-whatsapp-image-2026-12-10-at-141057.jpeg', '<p>Achieve silky-smooth, luminous skin with the Pearl Essence Soap. Formulated with nourishing pearl extracts, this brightening cleansing bar gently polishes away dullness, deeply hydrates, and leaves your skin soft, even-toned, and radiant.</p>', '<p>Pamper your skin with the Pearl Essence Soap from the Skin Silk, Whitening and Nourish Series. Infused with mineral-rich pearl essence, this moisturizing bar creates a luxurious lather that cleanses impurities while helping to brighten uneven skin tone and leave your complexion feeling remarkably smooth and hydrated.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Brightening Pearl Essence:</strong> Enhances skin clarity and promotes a luminous, even complexion.</li><li><strong>Silky-Smooth Texture:</strong> Gently conditions skin to leave it feeling soft, supple, and refined.</li><li><strong>Deeply Nourishing:</strong> Helps maintain moisture balance so skin never feels dry after washing.</li><li><strong>Gentle Everyday Formula:</strong> Suitable for daily use on both the face and body.</li></ul>', 3, '2026-12-11 08:30:31', '2026-12-18 07:12:05', '[]', 0),
(86, 'La Vista Organic Glutathione & Kojic Lightening Soap', 'la-vista-organic-glutathione-kojic-lightening-soap', 14, 13, NULL, 'GGS-00111024', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978886-whatsapp-image-2026-12-10-at-152457.jpeg', '<p>Target stubborn dark spots and uneven skin tone with the La Vista Organic Glutathione &amp; Kojic Lightening Soap. Powered by Glutathione and Kojic Acid, this dual-action cleansing bar gently exfoliates, brightens discoloration, and reveals a clearer, glowing complexion.</p>', '<p>Reveal brighter, more even-toned skin with the La Vista Organic Glutathione &amp; Kojic Lightening Soap. Combining two proven brightening ingredients—Glutathione and Kojic Acid—this dual-layered bar washes away dead skin cells and impurities while visibly fading dark marks, hyperpigmentation, and sunspots for a smooth, radiant finish.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Dual Brightening Power:</strong> Combines Glutathione and Kojic Acid to fade stubborn dark spots and uneven tone.</li><li><strong>Gentle Exfoliation:</strong> Helps slough off dull surface skin cells to promote fresh, clear skin renewal.</li><li><strong>Evens Complexion:</strong> Targets hyperpigmentation, blemish marks, and discoloration across face and body.</li><li><strong>Clean &amp; Refreshing Wash:</strong> Leaves skin feeling deeply cleansed, smooth, and luminous.</li></ul>', 0, '2026-12-11 08:30:31', '2026-12-11 12:35:47', '[]', 0),
(87, '+WIX+ Natural Essence Bamboo Charcoal Soap | Cleaning and Moisturizing (3 x 100g)', 'wix-natural-essence-bamboo-charcoal-soap-cleaning-and-moisturizing-3-x-100g', 3, 13, NULL, 'GGS-00111025', 1499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796978977-whatsapp-image-2026-12-10-at-160959.jpeg', '<p>Deeply purify pores without drying out your skin with the +WIX+ Natural Essence Bamboo Charcoal Soap. Infused with activated bamboo charcoal, this 3-piece cleansing bar set draws out excess oil, dirt, and impurities while keeping your skin balanced, soft, and hydrated.</p>', '<p>Give your skin a refreshing deep clean with the +WIX+ Natural Essence Bamboo Charcoal Soap (3 x 100g). Formulated with natural bamboo charcoal, these rich cleansing bars act like a magnet for daily grime, blackheads, and excess sebum—leaving your face and body clear, smooth, and comfortably moisturized after every wash.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Deep Pore Detox:</strong> Activated bamboo charcoal draws out trapped dirt, toxins, and excess oil.</li><li><strong>Cleansing &amp; Moisturizing:</strong> Purifies skin thoroughly while locking in essential moisture to prevent dryness.</li><li><strong>Controls Shine &amp; Breakouts:</strong> Helps keep oily and acne-prone skin balanced, fresh, and clear.</li><li><strong>Value 3-Pack:</strong> Includes three 100g bars ideal for daily face and body care.</li></ul>', 6, '2026-12-11 08:30:31', '2026-12-18 10:13:19', '[]', 0),
(88, '+WIX+ Cleansing Detox Pomegranate Soap | Antibacterial & Clarifying (3 x 100g)', 'wix-cleansing-detox-pomegranate-soap-antibacterial-clarifying-3-x-100g', 3, 13, NULL, 'GGS-00111026', 1400.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796979012-whatsapp-image-2026-12-10-at-161657-1.jpeg', '<p>Detoxify, clarify, and brighten your skin with the +WIX+ Cleansing Detox Pomegranate Soap. Enriched with antioxidant pomegranate extracts, this antibacterial 3-piece soap set gently purifies pores, calms blemishes, and leaves your complexion fresh and radiant.</p>', '<p>Revitalize dull, congested skin with the +WIX+ Cleansing Detox Pomegranate Soap (3 x 100g). Powered by natural pomegranate extracts, this clarifying and antibacterial cleansing bar washes away bacteria and daily buildup while delivering rich antioxidants to brighten your skin tone and restore a clean, healthy glow.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Antibacterial &amp; Clarifying:</strong> Helps fight blemish-causing bacteria to keep skin clean and breakout-free.</li><li><strong>Antioxidant Detox:</strong> Pomegranate extracts neutralize daily impurities and revive tired-looking skin.</li><li><strong>Natural Brightening:</strong> Promotes a clearer, more luminous complexion with regular use.</li><li><strong>Value 3-Pack:</strong> Comes with three 100g bars suitable for daily face and body cleansing.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-16 22:32:03', '[]', 0),
(89, 'Manjano Soap | Enriched with Turmeric (Anti-Dark Spots & Anti-Aging)', 'manjano-soap-enriched-with-turmeric-anti-dark-spots-anti-aging', 15, 13, NULL, 'GGS-00111027', 800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1796979091-whatsapp-image-2026-12-10-at-162003.jpeg', '<p>Fade stubborn dark areas and restore an even, youthful glow with Manjano Soap. Enriched with natural turmeric, this moisturizing cleansing bar targets dark spots, knuckles, underarms, and inner thighs while smoothing fine lines and keeping skin soft.</p>', '<p>Achieve a clearer, more uniform skin tone from head to toe with Manjano Soap, a deeply moisturizing beauty bar enriched with pure turmeric. Formulated to tackle stubborn hyperpigmentation and early signs of aging, it gently fades dark marks on both the face and body while leaving skin nourished, supple, and radiant.</p><p><strong>Key Benefits</strong></p><ul><li><strong>Clears Stubborn Dark Areas:</strong> Targets dark spots, dark knuckles, underarms, necks, and inner thighs.</li><li><strong>Anti-Aging &amp; Smoothing:</strong> Infused with antioxidant turmeric to help soften fine lines and improve skin elasticity.</li><li><strong>Extra Skin Moisturizing:</strong> Hydrates and conditions skin so it feels soft and smooth after every wash.</li><li><strong>Evens Complexion:</strong> Restores natural brightness and clarity across uneven skin tones.</li></ul>', 2, '2026-12-11 08:30:31', '2026-12-18 09:29:14', '[]', 0),
(90, 'Glowmol Brightening Cream', 'glowmol-brightening-cream', 2, 19, NULL, 'GGS-00111028', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405445-whatsapp-image-2026-12-14-at-151429.jpeg', '<p>A 400gm body cream featuring amla and cocoa butter, presented as a moisturising and brightening cream.</p>', '<p>Glowmol Brightening Cream is a body cream labelled with amla and cocoa butter. The packaging describes it as a moisturising cream for brighter looking skin and lists a net quantity of 400gm.</p><p><strong>Key Benefits</strong></p><ul><li>Moisturises skin</li><li>Supports a brighter looking appearance</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Amla</li><li>Cocoa butter</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:18', '2026-12-18 07:12:05', '[]', 0),
(91, 'Extra Glow Brightening Body Cream', 'extra-glow-brightening-body-cream', NULL, 19, NULL, 'GGS-00111029', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405522-whatsapp-image-2026-12-14-at-151430-1.jpeg', '<p>A brightening body cream in a 300g jar.</p>', '<p>Extra Glow Brightening Body Cream is presented in a clear jar with a white lid and gold detailing. The packaging identifies it as a brightening body cream and states a net weight of 300g.</p><p><strong>Key Benefits</strong></p><ul><li>Brightening body care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:18', '2026-12-18 07:12:05', '[]', 0),
(92, 'Vita B3 Face Serum', 'vita-b3-face-serum', NULL, 14, NULL, 'GGS-00111030', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797341554-whatsapp-image-2026-12-11-at-180126.jpeg', 'Face serum labelled with niacinamide, glutathione, alpha arbutin and moisturising ingredients.', '<p>Vita B3 Face Serum is labelled as a skin brightening and moisturising product. The visible ingredient panel lists Vitamin B3 (niacinamide), glutathione, alpha arbutin, jojoba oil, shea butter, Vitamin E, glycerin and hyaluronic acid. The packaging also lists several skin care benefits.</p><p><strong>Key Benefits</strong></p><ul><li>Helps brighten the appearance of dull skin</li><li>Moisturises skin</li><li>Helps improve the appearance of dark spots</li><li>Supports a smooth looking complexion</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Niacinamide</li><li>Glutathione</li><li>Alpha arbutin</li><li>Jojoba oil</li><li>Shea butter</li><li>Vitamin E</li><li>Glycerin</li><li>Hyaluronic acid</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 1, '2026-12-15 10:29:18', '2026-12-17 10:55:14', '[]', 0),
(93, 'Orange Bliss Brightening Cream', 'orange-bliss-brightening-cream', NULL, 19, NULL, 'GGS-00111031', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405564-whatsapp-image-2026-12-14-at-151430-2.jpeg', '<p>A 300ml face and body cream marketed for brightening and moisturising.</p>', '<p>Orange Bliss Brightening Cream is presented in a yellow jar. The label states that it brightens skin, helps with the appearance of dark spots, evens skin tone, moisturises and softens, and gives a healthy glow. The jar states 300ml and face and body cream.</p><p><strong>Key Benefits</strong></p><ul><li>Brightens the appearance of skin</li><li>Moisturises and softens skin</li><li>Supports a more even looking tone</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:18', '2026-12-18 07:12:05', '[]', 0),
(94, 'Goddess Glow Brightening Body Cream', 'goddess-glow-brightening-body-cream', NULL, 19, NULL, 'GGS-00111032', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405346-whatsapp-image-2026-12-14-at-151430.jpeg', '<p>A 300ml brightening body cream shown with a smooth cream texture.</p>', '<p>Goddess Glow Brightening Body Cream is presented in a white jar with gold branding.</p><p><strong>Key Benefits</strong></p><ul><li>Brightening body care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:19', '2026-12-18 07:12:05', '[]', 0),
(95, 'Orina Glow Active Intense Cream', 'orina-glow-active-intense-cream', NULL, 19, NULL, 'GGS-00111033', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405618-whatsapp-image-2026-12-14-at-151431-1.jpeg', '<p>A face and body cream presented as an active intense cream.</p>', '<p>Orina Glow Active Intense Cream is presented in a white jar with gold detailing. The front label identifies it as a face and body cream and describes it as an active intense cream.</p><p><strong>Key Benefits</strong></p><ul><li>Face and body moisturising care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:19', '2026-12-18 07:12:05', '[]', 0);
INSERT INTO `su_products` (`id`, `name`, `slug`, `brand_id`, `category_id`, `label_id`, `sku`, `price`, `sale_price`, `min_price`, `cost_price`, `price_ugx`, `sale_price_ugx`, `min_price_ugx`, `cost_price_ugx`, `currency`, `visibility`, `stock_quantity`, `track_stock`, `low_stock_threshold`, `is_variant`, `weight`, `length`, `width`, `height`, `condition`, `condition_notes`, `is_vat_exempt`, `is_active`, `thumbnail`, `short_description`, `detailed_description`, `views`, `created_at`, `updated_at`, `specifications`, `is_backorder`) VALUES
(96, 'Glass Skin Spring Cream', 'glass-skin-spring-cream', 4, 19, NULL, 'GGS-00111034', 4999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405674-whatsapp-image-2026-12-14-at-151431-2.jpeg', '<p>A 300g face and body cream labelled for softening and moisturising.</p>', '<p>Glass Skin Spring Cream is presented in a jar and matching box. The packaging describes it as a softening and moisturising cream and includes the phrases &#039;Glass Skin&#039; and &#039;Ageless Beauty&#039;. The stated net weight is 300g.</p><p><strong>Key Benefits</strong></p><ul><li>Softens skin</li><li>Moisturises skin</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:19', '2026-12-18 07:12:05', '[]', 0),
(97, 'Vivida Extra Glow Body Butter', 'vivida-extra-glow-body-butter', 5, 19, NULL, 'GGS-00111035', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797406132-whatsapp-image-2026-12-14-at-151431-3.jpeg', '<p>An extra glow body butter labelled with collagen, niacinamide and vitamin C.</p>', '<p>Vivida Extra Glow Body Butter is presented in a gold and orange jar. The front label highlights collagen, niacinamide and vitamin C.</p><p><strong>Key Benefits</strong></p><ul><li>Body butter moisturising care</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Collagen</li><li>Niacinamide</li><li>Vitamin C</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:29:19', '2026-12-18 07:12:05', '[]', 0),
(98, 'Vivida Extra Glow Brightening Lotion', 'vivida-extra-glow-brightening-lotion', 5, 19, NULL, 'GGS-00111036', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404257-whatsapp-image-2026-12-11-at-181556.jpeg', '<p>A 500ml brightening lotion labelled with collagen, niacinamide and vitamin E.</p>', '<p>Vivida Extra Glow Brightening Lotion is presented in a white pump bottle with a gold pump and orange gradient design. The label identifies it as a brightening lotion and highlights collagen, niacinamide and vitamin E. The stated quantity is 500ml.</p><p><strong>Key Benefits</strong></p><ul><li>Brightening body care</li><li>Lotion format for moisturising</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Collagen</li><li>Niacinamide</li><li>Vitamin E</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 1, '2026-12-15 10:29:19', '2026-12-18 10:08:08', '[]', 0),
(99, 'La Vista Turmeric Body Butter', 'la-vista-turmeric-body-butter', 14, 19, NULL, 'GGS-00111037', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334772-whatsapp-image-2026-12-11-at-175835.jpeg', '<p>A 350g turmeric body butter labelled to nourish, soften and calm skin.</p>', '<p>La Vista Turmeric Body Butter is presented in a jar with turmeric imagery. The label describes it as a body butter that nourishes, softens and calms, and states a net weight of 350g.</p><p><strong>Key Benefits</strong></p><ul><li>Nourishes skin</li><li>Softens skin</li><li>Calms skin</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Turmeric</li></ul><p><strong>How to Use</strong></p><p>Apply to clean, dry skin and follow packaging directions.</p>', 0, '2026-12-15 10:29:19', '2026-12-16 07:44:22', '[]', 0),
(100, 'Nax Luxury Body Oil', 'nax-luxury-body-oil', 11, 15, NULL, 'GGS-00111038', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797333790-whatsapp-image-2026-12-11-at-175600.jpeg', '<p>Luxury body oil for body care.</p>', '<p>Nax Luxury Body Oil is a body oil intended for use as part of a body care routine.</p><p><strong>Key Benefits</strong></p><ul><li>Body oil care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(101, 'Nax Vitamin C Anti Aging Serum', 'nax-vitamin-c-anti-aging-serum', 11, 33, NULL, 'GGS-00111039', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797333862-whatsapp-image-2026-12-11-at-175600-1.jpeg', '<p>A deeply hydrating anti-aging serum with vitamin C that supports skin repair and restores a bright, radiant complexion.</p>', '<p>Target fine lines and dryness with the Nax Glow &amp; Moisture Anti-Aging Serum. Enriched with vitamin C, this advanced skin repair formula delivers deep, lasting hydration while working to improve overall skin tone and elasticity. It helps diminish dullness and early signs of aging, leaving your complexion looking visibly brighter, smoother, and revitalized.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 11:24:21', '[]', 0),
(102, 'Nax Retinol Hand Cream', 'nax-retinol-hand-cream', 11, 34, NULL, 'GGS-00111040', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797333963-whatsapp-image-2026-12-11-at-175600-2.jpeg', '<p>Retinol hand cream for hand care.</p>', '<p>Nax Retinol Hand Cream is a hand care cream with retinol benefits.</p><p><strong>Key Benefits</strong></p><ul><li>Hand care</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Retinol</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(103, 'Nax Anti Acne Soap', 'nax-anti-acne-soap', 11, 13, NULL, 'GGS-00111041', 1799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334030-whatsapp-image-2026-12-11-at-175617.jpeg', '<p>Soap for acne care routines.</p>', '<p>Nax Anti Acne Soap is a cleansing soap with acne care benefits.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 1, '2026-12-15 10:40:12', '2026-12-18 09:29:06', '[]', 0),
(104, 'Nax Vitamin E Brightening Serum', 'nax-vitamin-e-brightening-serum', 11, 33, NULL, 'GGS-00111042', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334117-whatsapp-image-2026-12-11-at-175643.jpeg', '<p>Vitamin E serum for brightening skincare.</p>', '<p>Nax Vitamin E Brightening Serum is a facial serum with Vitamin E and brightening benefits.</p><p><strong>Key Benefits</strong></p><ul><li>Brightening skincare</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Vitamin E</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(105, 'Nax Treatment Cream', 'nax-treatment-cream', 11, 20, NULL, 'GGS-00111043', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334267-whatsapp-image-2026-12-11-at-175756.jpeg', '<p>Treatment cream for skincare routines.</p>', '<p>Nax Treatment Cream is a skincare cream.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(106, 'Nax Acne Solution Face Wash', 'nax-acne-solution-face-wash', 11, 29, NULL, 'GGS-00111044', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797400796-whatsapp-image-2026-12-11-at-192040.jpeg', '<p>Face wash for acne care routines.</p>', '<p>Nax Acne Solution Face Wash is a facial cleanser with acne solution benefits.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(107, 'La Vista Organic Vitamin C Cleanser', 'la-vista-organic-vitamin-c-cleanser', 14, 31, NULL, 'GGS-00111045', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797340737-whatsapp-image-2026-12-11-at-175944.jpeg', '<p>Vitamin C cleanser for facial cleansing.</p>', '<p>La Vista Organic Vitamin C Cleanser is a facial cleanser with Vitamin C benefits.</p><p><strong>Key Benefits</strong></p><ul><li>Facial cleansing</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Vitamin C</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(108, 'La Vista Organic Serum', 'la-vista-organic-serum', 14, 33, NULL, 'GGS-00111046', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797340825-whatsapp-image-2026-12-11-at-175955.jpeg', '<p>Organic facial serum for skincare routines.</p>', '<p>La Vista Organic Serum is a facial serum.</p><p><strong>Key Benefits</strong></p><ul><li>Facial serum care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(109, 'La Vista Dark Knees Knuckles and Elbows Cream', 'la-vista-dark-knees-knuckles-and-elbows-cream', 14, 19, NULL, 'GGS-00111047', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797340884-whatsapp-image-2026-12-11-at-180002.jpeg', '<p>Cream for knees, knuckles and elbows.</p>', '<p>La Vista Dark Knees, Knuckles and Elbows Cream is a targeted skincare cream for the areas named on its packaging.</p><p><strong>Key Benefits</strong></p><ul><li>Targeted care for knees, knuckles and elbows</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(110, 'La Vista Organic Vitamin C Face Cream', 'la-vista-organic-vitamin-c-face-cream', 14, 20, NULL, 'GGS-00111048', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797340989-whatsapp-image-2026-12-11-at-180102.jpeg', '<p>Vitamin C face cream for facial skincare.</p>', '<p>La Vista Organic Vitamin C Face Cream is a facial cream with Vitamin C benefits.</p><p><strong>Key Benefits</strong></p><ul><li>Facial cream care</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Vitamin C</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(111, 'La Vista Plus Face Cream', 'la-vista-plus-face-cream', 14, 20, NULL, 'GGS-00111049', 3499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797341393-whatsapp-image-2026-12-11-at-180105.jpeg', '<p>Face cream for everyday facial skincare.</p>', '<p>La Vista Plus Face Cream is a facial cream.</p><p><strong>Key Benefits</strong></p><ul><li>Facial skincare</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(112, 'La Vista Wart and Skin Tags Remover', 'la-vista-wart-and-skin-tags-remover', 14, 28, NULL, 'GGS-00111050', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334571-whatsapp-image-2026-12-11-at-175807.jpeg', '<p>Topical product for wart and skin tag care.</p>', '<p>La Vista Wart and Skin Tags Remover is a product identified by its stated use for warts and skin tags.</p><p><strong>How to Use</strong></p><p>Use only according to the product packaging. Check suitability and safety before use.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(113, 'La Vista Luminous Glow Body Oil', 'la-vista-luminous-glow-body-oil', 14, 15, NULL, 'GGS-00111051', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797334627-whatsapp-image-2026-12-11-at-175825.jpeg', '<p>Body oil for a luminous looking glow.</p>', '<p>La Vista Luminous Glow Body Oil is a body oil.</p><p><strong>Key Benefits</strong></p><ul><li>Body oil care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(114, '99% Aloe Vera Soothing Gel', '99-aloe-vera-soothing-gel', NULL, 14, NULL, 'GGS-00111052', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797400724-whatsapp-image-2026-12-14-at-185400.jpeg', '<p>Aloe vera gel for soothing skin care.</p>', '<p>99% Aloe Vera Soothing Gel is a gel product with aloe vera concentration and soothing benefits.</p><p><strong>Key Ingredients</strong></p><ul><li>Aloe vera</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(115, 'WIX Refresh Rose Toner', 'wix-refresh-rose-toner', 3, 30, NULL, 'GGS-00111053', 3499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797400843-whatsapp-image-2026-12-11-at-192051.jpeg', '<p>Rose toner for refreshing skincare.</p>', '<p>WIX Refresh Rose Toner is a facial toner.</p><p><strong>Key Benefits</strong></p><ul><li>Refreshing toner care</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Rose</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:22', '[]', 0),
(116, 'WIX Refreshingly Clear Face Scrub', 'wix-refreshingly-clear-face-scrub', 3, 31, NULL, 'GGS-00111054', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797400906-whatsapp-image-2026-12-12-at-113453.jpeg', '<p>Face scrub for cleansing skincare routines.</p>', '<p>WIX Refreshingly Clear Face Scrub is a facial scrub.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(117, 'KOEC Firming Butt and Thigh Cream', 'koec-firming-butt-and-thigh-cream', 16, 19, NULL, 'GGS-00111055', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797400967-whatsapp-image-2026-12-12-at-150128.jpeg', '<p>Firming cream for buttocks and thighs.</p>', '<p>KOEC Firming Butt and Thigh Cream is a body cream with firming benefits and intended application areas.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(118, 'La Purrona Hyaluronic Acid Serum', 'la-purrona-hyaluronic-acid-serum', 12, 33, NULL, 'GGS-00111056', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797401082-whatsapp-image-2026-12-11-at-182315.jpeg', '<p>Hyaluronic acid serum for skin hydration.</p>', '<p>La Purrona Hyaluronic Acid Serum is a facial serum with hyaluronic acid benefits.</p><p><strong>Key Ingredients</strong></p><ul><li>Hyaluronic acid</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-18 07:12:05', '[]', 0),
(120, 'La Purrona Niacinamide Serum', 'la-purrona-niacinamide-serum', 12, 33, NULL, 'GGS-00111058', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797401196-whatsapp-image-2026-12-11-at-182305.jpeg', '<p>Niacinamide serum for facial skincare.</p>', '<p>La Purrona Niacinamide Serum is a facial serum with niacinamide benefits.</p><p><strong>Key Ingredients</strong></p><ul><li>Niacinamide</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(122, 'La Purrona Rose Intense Hydrating and Brightening Body Cream', 'la-purrona-rose-intense-hydrating-and-brightening-body-cream', 12, 19, NULL, 'GGS-00111060', 5799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404164-whatsapp-image-2026-12-11-at-182419.jpeg', '<p>Rose body cream for hydration and brightening care.</p>', '<p>La Purrona Rose Intense Hydrating and Brightening Body Cream is a body moisturiser with rose variant and hydrating and brightening benefits.</p><p><strong>Key Ingredients</strong></p><ul><li>Rose</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(123, 'La Purrona Body Therapy Oil', 'la-purrona-body-therapy-oil', 12, 15, NULL, 'GGS-00111061', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797403666-whatsapp-image-2026-12-14-at-194808.jpeg', '<p>Body oil for body care routines.</p>', '<p>La Purrona Body Therapy Oil is a body oil.</p><p><strong>Key Benefits</strong></p><ul><li>Body oil care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 2, '2026-12-15 10:40:12', '2026-12-17 23:11:12', '[]', 0),
(124, 'La Purrona Salicylic Acid Soap', 'la-purrona-salicylic-acid-soap', 12, 13, NULL, 'GGS-00111062', 2199.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404086-whatsapp-image-2026-12-11-at-182705.jpeg', '<p>Salicylic acid soap for cleansing routines.</p>', '<p>La Purrona Salicylic Acid Soap is a cleansing soap with salicylic acid benefits.</p><p><strong>Key Ingredients</strong></p><ul><li>Salicylic acid</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(125, 'La Purrona Essences Whitening Face Cream', 'la-purrona-essences-whitening-face-cream', 12, 20, NULL, 'GGS-00111063', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404038-whatsapp-image-2026-12-11-at-183922.jpeg', '<p>Whitening face cream for facial skincare.</p>', '<p>La Purrona Essences Whitening Face Cream is a facial cream.</p><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(126, 'La Purrona Moisturizing Hand Cream', 'la-purrona-moisturizing-hand-cream', 12, 34, NULL, 'GGS-00111064', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797403980-whatsapp-image-2026-12-11-at-184009.jpeg', '<p>Hand cream for everyday moisture care.</p>', '<p>La Purrona Moisturizing Hand Cream is a hand care cream.</p><p><strong>Key Benefits</strong></p><ul><li>Hand moisturising care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 2, '2026-12-15 10:40:12', '2026-12-18 07:12:05', '[]', 0),
(127, 'Vivida Vitamin C Face Wash', 'vivida-vitamin-c-face-wash', NULL, 29, NULL, 'GGS-00111065', 2800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797406252-whatsapp-image-2026-12-11-at-191350.jpeg', '<p>Vitamin C face wash for facial cleansing.</p>', '<p>Vivida Vitamin C Face Wash is a facial cleanser.</p><p><strong>Key Benefits</strong></p><ul><li>Facial cleansing</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Vitamin C</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 1, '2026-12-15 10:40:12', '2026-12-17 15:06:52', '[]', 0),
(128, 'RYN Clarifying Cleanser', 'ryn-clarifying-cleanser', 13, 31, NULL, 'GGS-00111066', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404560-whatsapp-image-2026-12-11-at-191401.jpeg', '<p>Clarifying cleanser for facial cleansing.</p>', '<p>RYN Clarifying Cleanser is a facial cleanser.</p><p><strong>Key Benefits</strong></p><ul><li>Clarifying cleanser care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(129, 'RYN Exfoliating Toner', 'ryn-exfoliating-toner', 13, 30, NULL, 'GGS-00111067', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404604-whatsapp-image-2026-12-11-at-191421.jpeg', '<p>Exfoliating toner for facial skincare.</p>', '<p>RYN Exfoliating Toner is a facial toner.</p><p><strong>Key Benefits</strong></p><ul><li>Exfoliating toner care</li></ul><p><strong>How to Use</strong></p><p>Follow the directions printed on the product packaging.</p>', 1, '2026-12-15 10:40:12', '2026-12-17 23:51:45', '[]', 0),
(130, 'RYN Essence Skin Brightening Body Cream', 'ryn-essence-skin-brightening-body-cream', 13, 19, NULL, 'GGS-00111068', 5799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404856-whatsapp-image-2026-12-11-at-184422.jpeg', '<p>Body cream for moisturising and brightening care.</p>', '<p>RYN Essence Skin Brightening Body Cream is a body cream with skin brightening benefits. It is described as a nourishing moisturiser for softer and more radiant looking skin.</p><p><strong>Key Benefits</strong></p><ul><li>Moisturises skin</li><li>Supports a brighter looking appearance</li></ul><p><strong>How to Use</strong></p><p>Apply to clean skin and follow packaging directions.</p>', 0, '2026-12-15 10:40:12', '2026-12-16 07:44:23', '[]', 0),
(131, 'WIX Cocoa Butter Moisturizing Cream', 'wix-cocoa-butter-moisturizing-cream', 3, 19, NULL, 'GGS-00111069', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797404895-whatsapp-image-2026-12-11-at-184445.jpeg', '<p>Cocoa butter cream for dry skin care.</p>', '<p>WIX Cocoa Butter Moisturizing Cream is a moisturising cream with cocoa butter benefits. It is described as a nourishing cream for soft and supple skin.</p><p><strong>Key Benefits</strong></p><ul><li>Moisturises skin</li><li>Helps soften dry skin</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Cocoa butter</li></ul><p><strong>How to Use</strong></p><p>Apply to clean skin and follow packaging directions.</p>', 1, '2026-12-15 10:40:12', '2026-12-16 10:56:55', '[]', 0),
(132, 'Vivida Body Cream with Turmeric, Vitamin C, E & Ginger', 'vivida-body-cream-with-turmeric-vitamin-c-e-ginger', NULL, 19, NULL, 'GGS-00111070', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797406395-whatsapp-image-2026-12-14-at-151426.jpeg', 'Body cream with turmeric, vitamins C and E and ginger.', '<p>Vivida Body Cream with Turmeric, Vitamin C, E &amp; Ginger is a body cream with turmeric, Vitamin C, Vitamin E and ginger. It is described as a nourishing moisturiser for softer and radiant looking skin.</p><p><strong>Key Benefits</strong></p><ul><li>Moisturises skin</li><li>Supports a brighter looking appearance</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Turmeric</li><li>Vitamin C</li><li>Vitamin E</li><li>Ginger</li></ul><p><strong>How to Use</strong></p><p>Apply to clean skin and follow packaging directions.</p>', 1, '2026-12-15 10:40:12', '2026-12-18 07:12:05', '[]', 0),
(134, 'De Blanche Mango Glow Brightening Cream', 'de-blanche-mango-glow-brightening-cream', 10, 19, NULL, 'GGS-00111072', 5999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797405308-whatsapp-image-2026-12-14-at-151428.jpeg', '<p>Mango glow cream with cocoa butter and shea butter.</p>', '<p>De Blanche Mango Glow Brightening Cream is a body cream described with cocoa butter, shea butter, mango and natural oils. It is described as a nourishing moisturiser for softer and radiant looking skin.</p><p><strong>Key Benefits</strong></p><ul><li>Moisturises skin</li><li>Helps soften dry skin</li><li>Supports a radiant looking appearance</li></ul><p><strong>Key Ingredients</strong></p><ul><li>Cocoa butter</li><li>Shea butter</li><li>Mango</li><li>Natural oils</li></ul><p><strong>How to Use</strong></p><p>Apply to clean skin and follow packaging directions.</p>', 0, '2026-12-15 10:40:12', '2026-12-18 07:12:05', '[]', 0),
(135, 'Vivida Extra Glow Serum', 'vivida-extra-glow-serum', 5, 11, NULL, 'GGS-00111073', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797408967-whatsapp-image-2026-12-14-at-195938.jpeg', '<p>A brightening facial serum formulated with collagen, niacinamide, and vitamin C to boost radiance and support smoother-looking skin.</p>', '<p>Achieve a luminous, refreshed complexion with the Vivida Extra Glow Serum. Infused with a targeted blend of collagen, niacinamide, and vitamin C, this lightweight formula works to visibly brighten dull skin, even out skin tone, and enhance natural elasticity. It absorbs smoothly into the skin to deliver essential hydration, leaving your face looking dewy, revitalized, and healthy.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:17:06', '[]', 0),
(136, 'Blanche Vitamin C Brightening Serum', 'blanche-vitamin-c-brightening-serum', 17, 33, NULL, 'GGS-00111074', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409007-whatsapp-image-2026-12-14-at-195939.jpeg', '<p>An active vitamin C treatment serum designed to fade dark spots, improve skin tone, and restore natural radiance.</p>', '<p>Revitalize dull and uneven skin with the Blanche Brightening Serum. Powered by active vitamin C, this daily treatment targets hyperpigmentation to visibly fade dark spots and promote a clearer, more uniform complexion. Its nourishing formula boosts overall glow and radiance while helping your skin maintain a healthy, vibrant appearance.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:16:47', '[]', 0),
(137, 'Manjano Snail Face Serum', 'manjano-snail-face-serum', 15, 32, NULL, 'GGS-00111075', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409062-whatsapp-image-2026-12-14-at-195939-1.jpeg', '<p>A deeply moisturizing snail mucin and collagen serum that repairs dryness and reduces visible signs of aging.</p>', '<p>Nourish and rejuvenate your complexion with the Manjano Snail Face Serum. Enriched with snail secretion filtrate and collagen, this fast-absorbing essence penetrates deeply to deliver intense moisture and replenish dry, tired skin. It helps smooth the appearance of fine lines, supports skin barrier repair, and restores a soft, youthful, and healthy glow.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:17:43', '[]', 0),
(138, 'Glowmol Vitamin C Brightening Serum', 'glowmol-vitamin-c-brightening-serum', 2, 33, NULL, 'GGS-00111076', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409103-whatsapp-image-2026-12-14-at-195940.jpeg', '<p>A hydrating and anti-aging vitamin C serum that brightens dull complexions and promotes youthful, glowing skin.</p>', '<p>Unlock a brighter, smoother complexion with the Glowmol Vitamin C Brightening Serum. Specially formulated to combat dullness and early signs of aging, this lightweight serum delivers lasting moisture while visibly evening out skin tone. With consistent daily care, it helps soften fine lines and leaves your skin looking radiant, supple, and refreshed.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:18:24', '[]', 0),
(139, 'Obby Aggy Ginseng Anti Wrinkle Essence', 'obby-aggy-ginseng-anti-wrinkle-essence', 18, 33, NULL, 'GGS-00111077', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409139-whatsapp-image-2026-12-14-at-195940-1.jpeg', '<p>A revitalizing facial essence blending ginseng root and niacinamide to smooth fine lines and firm the skin.</p>', '<p>Rejuvenate aging or tired skin with the Obby Aggy Ginseng Essence. Combining traditional ginseng extract with niacinamide, this nutrient-rich formula works to diminish the appearance of wrinkles, refine uneven texture, and boost skin resilience. It provides deep hydration and antioxidant support, helping your complexion look firmer, brighter, and more youthful.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:18:59', '[]', 0),
(140, 'Pearl Essence Vitamin C Serum', 'pearl-essence-vitamin-c-serum', 19, 33, NULL, 'GGS-00111078', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409215-whatsapp-image-2026-12-14-at-195940-2.jpeg', '<p>A potent 20% active vitamin C serum suitable for all skin types to fade dark spots and boost radiance.</p>', '<p>Reveal a visibly softer and more luminous complexion with the Pearl Essence Vitamin C Serum. Formulated with 20% active vitamin C, this targeted treatment works to reduce the appearance of dark spots, enhance natural glow, and promote an even skin tone. Gentle enough for all skin types, it absorbs effortlessly to leave your face looking refreshed, smooth, and revitalized.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:20:16', '[]', 0),
(141, 'Wix Advanced Brighten Hydric Serum', 'wix-advanced-brighten-hydric-serum', 3, 33, NULL, 'GGS-00111079', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409243-whatsapp-image-2026-12-14-at-195940-3.jpeg', '<p>An intensive anti-aging and youth-restoring serum designed to brighten dull skin and deliver deep hydration.</p>', '<p>Rejuvenate your skin\'s natural vitality with the Wix Advanced Brighten Hydric Serum. This intensive, youth-restoring treatment combines skin-brightening actives with deep moisture replenishment to combat dullness and visible signs of aging. It works to refine skin texture, boost elasticity, and restore a supple, radiant, and youthful-looking complexion.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:20:43', '[]', 0),
(142, 'Wix Vitamin C Skin Boost', 'wix-vitamin-c-skin-boost', 3, 33, NULL, 'GGS-00111080', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409268-whatsapp-image-2026-12-14-at-195941.jpeg', '<p>An instant-smoothing facial serum enriched with vitamin C-rich camu camu extract to revitalize and refine skin texture.</p>', '<p>Give your complexion an immediate surge of radiance with the Wix Vitamin C Skin Boost. Infused with camu camu extract—a potent natural source of vitamin C—this instant-smoothing treatment helps visibly refine uneven texture, brighten tired skin, and support a healthy glow. Its lightweight formula glides on smoothly to leave your skin feeling velvety soft, hydrated, and refreshed.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:21:09', '[]', 0),
(143, 'La Vista Organic Vitamin C Serum', 'la-vista-organic-vitamin-c-serum', 14, 33, NULL, 'GGS-00111081', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409303-whatsapp-image-2026-12-14-at-195942-2.jpeg', '<p>A professional-grade brightening serum blending 20% vitamin C, vitamin E, and hyaluronic acid for radiant, hydrated skin.</p>', '<p>Elevate your daily skincare routine with the La Vista Organic Vitamin C Brightening Serum. This professional facial formula combines 20% vitamin C with antioxidant-rich vitamin E and moisture-locking hyaluronic acid to deeply hydrate while visibly brightening your complexion. It helps fade uneven tone, smooth fine lines, and protect against environmental stressors for a plumper, glowing finish.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:21:43', '[]', 0),
(144, 'La Vista Organic Vitamin C Toner', 'la-vista-organic-vitamin-c-toner', 14, 30, NULL, 'GGS-00111082', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409339-whatsapp-image-2026-12-14-at-195942-3.jpeg', '<p>A refreshing professional facial toner formulated with vitamin C and hyaluronic acid to hydrate, brighten, and prep the skin.</p>', '<p>Balance and revitalize your complexion with the La Vista Organic Brightening Facial Toner. Infused with energizing vitamin C and deeply hydrating hyaluronic acid, this gentle formula sweeps away lingering impurities while restoring essential moisture. It helps visibly brighten dull skin, refine uneven tone, and leave your face feeling clean, supple, and ready for the next steps in your skincare routine.</p>', 1, '2026-12-16 11:00:04', '2026-12-17 02:16:35', '[]', 0),
(145, 'Saffron Fast Glow Serum', 'saffron-fast-glow-serum', 20, 33, NULL, 'GGS-00111083', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409366-whatsapp-image-2026-12-14-at-195943.jpeg', '<p>A fast-acting facial serum designed to revive dull complexions and deliver a luminous, radiant glow.</p>', '<p>Achieve an instant boost of radiance with the Saffron Fast Glow Serum. Crafted to combat tired, lackluster skin, this lightweight treatment absorbs effortlessly to visibly brighten your complexion and promote a smoother, more even appearance. It delivers lasting hydration and luminosity, leaving your skin looking refreshed, healthy, and naturally glowing.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:22:47', '[]', 0),
(146, 'Vivida Anti Aging Serum', 'vivida-anti-aging-serum', 5, 33, NULL, 'GGS-00111084', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409399-whatsapp-image-2026-12-14-at-195943-1.jpeg', '<p>A revitalizing anti-aging facial serum formulated to smooth fine lines, boost hydration, and restore a youthful-looking complexion.</p>', '<p>Target visible signs of aging with the Vivida Anti Aging Serum. This nourishing daily treatment works to soften the appearance of fine lines and wrinkles while supporting skin elasticity and firmness. Its hydrating formula replenishes lost moisture and revitalizes tired skin, helping you maintain a smoother, plumper, and more youthful radiance.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:23:19', '[]', 0),
(147, 'Speed Glow Vitamin C Serum', 'speed-glow-vitamin-c-serum', 8, 33, NULL, 'GGS-00111085', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797409428-whatsapp-image-2026-12-14-at-195944.jpeg', '<p>A high-potency 60% active vitamin C serum that brightens skin tone, fades dark spots, and calms redness.</p>', '<p>Transform dull and uneven skin with the Speed Glow Vitamin C Brightening and Anti Aging Serum. Powered by 60% active vitamin C, this intensive formula works to visibly fade dark spots, improve overall skin tone, and reduce the appearance of fine lines. It also helps calm redness and support a healthy skin barrier, leaving your complexion looking brighter, smoother, and younger.</p>', 0, '2026-12-16 11:00:04', '2026-12-16 11:23:49', '[]', 0),
(148, 'Reet Glow Body Oil', 'reet-glow-body-oil', 21, 15, NULL, 'GGS-00111086', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410297-whatsapp-image-2026-12-14-at-194802.jpeg', '<p>A nourishing body essence oil designed to soften, smooth, and leave your skin with a healthy, radiant glow.</p>', '<p>Pamper your skin with the Reet Glow Body Oil from Reet Beauty Products. Crafted to condition and revitalize dry or dull skin, this silky essence oil locks in essential moisture to leave your body feeling noticeably softer, smoother, and supple. With regular care, it promotes a healthy, luminous complexion from head to toe.</p>', 1, '2026-12-16 11:31:32', '2026-12-17 08:39:48', '[]', 0),
(149, 'Glow Plus Glutathione Vitamin C Oil', 'glow-plus-glutathione-vitamin-c-oil', 7, 15, NULL, 'GGS-00111087', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410317-whatsapp-image-2026-12-14-at-194803-1.jpeg', '<p>A brightening face and body serum oil formulated with glutathione and vitamin C to target dark spots, uneven areas, and dryness.</p>', '<p>Achieve a clearer, more luminous complexion with the Glow Plus Glutathione and Vitamin C Face &amp; Body Serum Oil. Infused with powerful antioxidants, this hydrating oil works to visibly brighten dull skin, fade dark spots, and improve the appearance of stubborn areas like knuckles, underarms, and stretch marks. It delivers lasting moisture for a smooth, dewy glass-skin finish.</p>', 2, '2026-12-16 11:31:32', '2026-12-17 07:39:50', '[]', 0),
(150, 'RYN Essence Bikini and Body Oil', 'ryn-essence-bikini-and-body-oil', 13, 15, NULL, 'GGS-00111088', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410340-whatsapp-image-2026-12-14-at-194803.jpeg', '<p>A targeted moisturizing and brightening oil crafted to unify skin tone and clear dark spots on the bikini area, inner thighs, and body.</p>', '<p>Restore confidence and radiance to uneven skin with the RYN Essence Bikini &amp; Body Oil. Specially formulated to moisturize, brighten, and unify your complexion, this lightweight oil targets stubborn discoloration, dark underarms, inner thighs, and dark spots. It absorbs comfortably into the skin to leave sensitive and body areas feeling soft, balanced, and glowing.</p>', 0, '2026-12-16 11:31:32', '2026-12-16 11:39:00', '[]', 0),
(151, 'Vivida Turmeric and Vitamin C Oil', 'vivida-turmeric-and-vitamin-c-oil', 5, 15, NULL, 'GGS-00111089', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410360-whatsapp-image-2026-12-14-at-194804.jpeg', '<p>A firming and brightening face and body oil enriched with turmeric and vitamin C to reduce pigmentation and boost skin elasticity.</p>', '<p>Revitalize and firm your complexion with the Vivida Turmeric &amp; Vitamin C Oil. Blending antioxidant-rich turmeric with brightening vitamin C, this certified organic face and body treatment works to visibly fade hyperpigmentation, smooth signs of aging, and enhance natural skin elasticity. It nourishes deeply to reveal a clearer, firmer, and more radiant glow.</p>', 1, '2026-12-16 11:31:32', '2026-12-17 07:44:41', '[]', 0),
(152, 'Vivida Extra Glow Oil', 'vivida-extra-glow-oil', 5, 15, NULL, 'GGS-00111090', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410383-whatsapp-image-2026-12-14-at-194805-1.jpeg', '<p>A luxurious brightening body oil formulated to hydrate, soften, and illuminate dull skin for an effortless all-over glow.</p>', '<p>Elevate your daily body care routine with the Vivida Extra Glow Oil. Designed to replenish moisture and revive lackluster skin, this silky, fast-absorbing oil melts effortlessly onto the body to smooth rough texture and enhance natural luminosity. It leaves your skin feeling velvety soft, deeply nourished, and visibly glowing.</p>', 2, '2026-12-16 11:31:32', '2026-12-18 10:15:53', '[]', 0),
(153, 'Pearl Essential Oil', 'pearl-essential-oil', 22, 15, NULL, 'GGS-00111091', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410404-whatsapp-image-2026-12-14-at-194805.jpeg', '<p>A nourishing face and body essential oil enriched with vitamins A and E for all skin types.</p>', '<p>Pamper your skin from head to toe with Pearl Essential Oil. Formulated with a conditioning blend of essential oils alongside antioxidant vitamins A and E, this versatile face and body oil deeply hydrates, softens rough texture, and enhances natural radiance. Gentle enough for all skin types, it absorbs comfortably to leave your complexion smooth, balanced, and healthy.</p>', 2, '2026-12-16 11:31:32', '2026-12-17 01:34:07', '[]', 0),
(154, 'Manjano Premium Turmeric Oil', 'manjano-premium-turmeric-oil', 15, 15, NULL, 'GGS-00111092', 2800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410425-whatsapp-image-2026-12-14-at-194806.jpeg', '<p>A pure turmeric and vitamin E infused oil designed to fade dark spots, smooth skin, and target signs of aging.</p>', '<p>Restore an even, youthful glow with Manjano Premium Turmeric Oil. Enriched with pure turmeric extract, vitamin E, and nutrient-rich plant oils, this restorative formula works to visibly brighten dullness, reduce dark spots, and soften signs of aging. It helps refine pore appearance while locking in essential moisture, leaving your skin feeling velvety soft and revitalized.</p>', 0, '2026-12-16 11:31:32', '2026-12-18 07:12:05', '[]', 0),
(155, 'La Vista Whitening Turmeric Oil', 'la-vista-whitening-turmeric-oil', 14, 15, NULL, 'GGS-00111093', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410487-whatsapp-image-2026-12-14-at-194807.jpeg', '<p>An active-repair face and body turmeric oil formulated to brighten uneven skin tone and fade stubborn dark marks.</p>', '<p>Target discoloration and uneven areas with the La Vista Whitening Turmeric Oil. Crafted for both the face and body, this active-repair formula helps fade dark spots, brighten dark knuckles and underarms, and smooth visible signs of aging. It delivers lasting hydration to leave your complexion looking clearer, softer, and noticeably more radiant.</p>', 2, '2026-12-16 11:31:32', '2026-12-17 23:58:33', '[]', 0),
(156, 'Marina Glow Oil', 'marina-glow-oil', 23, 15, NULL, 'GGS-00111094', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410510-whatsapp-image-2026-12-14-at-194809.jpeg', '<p>A brightening body oil infused with vitamins C and E to nourish, illuminate, and smooth the skin.</p>', '<p>Give your skin a luminous boost with Marina Glow Oil. Enriched with antioxidant vitamins C and E, this lightweight moisturizing oil works to lift dullness, improve overall skin tone, and lock in lasting hydration. It glides smoothly over the skin to leave your body feeling soft, refreshed, and naturally glowing.</p>', 0, '2026-12-16 11:31:32', '2026-12-16 11:41:50', '[]', 0),
(157, 'Wix Advanced Youth Restoring Oil', 'wix-advanced-youth-restoring-oil', 3, 15, NULL, 'GGS-00111095', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410689-whatsapp-image-2026-12-11-at-184505.jpeg', '<p>A lightweight water-in-oil youth-restoring treatment that replumps, smooths, and illuminates the skin.</p>', '<p>Rejuvenate tired, aging skin with the Wix Advanced Youth Restoring Oil. Featuring a silky, fast-absorbing texture, this replenishing treatment works to plump fine lines, refine uneven texture, and restore natural luminosity without feeling heavy. It leaves your skin looking smoother, firmer, and visibly revitalized.</p>', 1, '2026-12-16 11:31:32', '2026-12-17 13:05:47', '[]', 0),
(158, 'Serenite Body Oil', 'serenite-body-oil', 24, 15, NULL, 'GGS-00111096', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410741-whatsapp-image-2026-12-14-at-195056.jpeg', '<p>A brightening body oil infused with pomegranate, vitamin C, alpha arbutin, and glutathione to target pigmentation and discoloration.</p>', '<p>Reveal a clearer, more radiant complexion with Serenite Body Oil. Powered by a targeted blend of pomegranate, vitamin C oil, alpha arbutin, and glutathione, this nourishing formula works to fade dark spots, pigmentation, and uneven discoloration across the body. It leaves your skin feeling deeply hydrated, smooth, and luminous.</p>', 2, '2026-12-16 11:31:32', '2026-12-17 07:03:50', '[]', 0),
(159, 'Obby Aggy Radiant Glow Body Gel Oil', 'obby-aggy-radiant-glow-body-gel-oil', 18, 15, NULL, 'GGS-00111097', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410769-whatsapp-image-2026-12-14-at-195057-1.jpeg', '<p>A lightweight body gel-oil enriched with vitamins C and E to hydrate, brighten, and protect for visibly smoother skin.</p>', '<p>Lock in lasting moisture and luminosity with the Obby Aggy Radiant Glow Vitamin C and E Body Gel Oil. Combining the deep hydration of an oil with a smooth, cushiony gel texture, this conditioning formula helps brighten dull skin, protect against dryness, and refine uneven texture for visibly smoother, glowing skin.</p>', 0, '2026-12-16 11:31:32', '2026-12-16 11:46:10', '[]', 0),
(160, 'RYN Essence Vitamin E Jelly Oil', 'ryn-essence-vitamin-e-jelly-oil', 13, 15, NULL, 'GGS-00111098', 3500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410793-whatsapp-image-2026-12-14-at-195057.jpeg', '<p>A nourishing jelly body oil enriched with vitamin E to help improve stretch marks, firm, and enhance natural glow.</p>', '<p>Pamper and condition your skin with the RYN Essence Vitamin E Body Jelly Oil. Formulated to deeply moisturize and soften, this rich jelly oil helps reduce the appearance of stretch marks while working to firm and tone the skin. It absorbs comfortably to leave your body feeling smooth, supple, and naturally radiant.</p>', 3, '2026-12-16 11:31:32', '2026-12-18 07:12:05', '[]', 0),
(161, 'De Blanche Mango Glow Body Oil', 'de-blanche-mango-glow-body-oil', 10, 15, NULL, 'GGS-00111099', 3500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410818-whatsapp-image-2026-12-14-at-195058-1.jpeg', '<p>A brightening body oil blended with mango extract, niacinamide, glutathione, and ceramides to fade blemishes and improve stretch marks.</p>', '<p>Achieve an even, luminous glow with the De Blanche Mango Glow Body Oil. Enriched with mango extract, niacinamide, glutathione, ceramides, hyaluronic acid, and glycerin, this multi-action formula targets white spots, dark blemishes, and stretch marks while reinforcing your skin\'s moisture barrier. It leaves your body looking brighter, smoother, and deeply nourished.</p>', 0, '2026-12-16 11:31:32', '2026-12-18 07:12:05', '[]', 0);
INSERT INTO `su_products` (`id`, `name`, `slug`, `brand_id`, `category_id`, `label_id`, `sku`, `price`, `sale_price`, `min_price`, `cost_price`, `price_ugx`, `sale_price_ugx`, `min_price_ugx`, `cost_price_ugx`, `currency`, `visibility`, `stock_quantity`, `track_stock`, `low_stock_threshold`, `is_variant`, `weight`, `length`, `width`, `height`, `condition`, `condition_notes`, `is_vat_exempt`, `is_active`, `thumbnail`, `short_description`, `detailed_description`, `views`, `created_at`, `updated_at`, `specifications`, `is_backorder`) VALUES
(162, 'Goddess Glow Body Oil', 'goddess-glow-body-oil', 25, 15, NULL, 'GGS-00111100', 3500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797410226-whatsapp-image-2026-12-14-at-195058.jpeg', '<p>A silky, moisturizing body oil designed to nourish dry skin and leave you with a confident, luminous glow.</p>', '<p>Illuminate your skin from head to toe with Goddess Glow Body Oil. Crafted to replenish essential moisture and soften rough texture, this lightweight, fast-absorbing oil enhances your skin\'s natural radiance without feeling heavy. It leaves your body feeling velvety smooth, conditioned, and glowing with confidence.</p>', 0, '2026-12-16 11:31:32', '2026-12-18 07:12:05', '[]', 0),
(163, 'Glowmol Super Whitening Serum', 'glowmol-super-whitening-serum', 2, 33, NULL, 'GGS-00111101', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411277-whatsapp-image-2026-12-14-at-193645.jpeg', '<p>A concentrated lightening serum complex designed to brighten dull skin and promote a clearer, more even complexion.</p>', '<p>Reveal a visibly brighter, more luminous complexion with the Glowmol Super Whitening Serum. Formulated as a concentrated lightening complex, this targeted treatment works to lift dullness, fade uneven discoloration, and enhance natural clarity. Its lightweight texture absorbs smoothly into the skin to leave your face looking refreshed, balanced, and radiant.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:54:38', '[]', 0),
(164, 'Vivida Brightening and Glowing Serum', 'vivida-brightening-and-glowing-serum', 5, 33, NULL, 'GGS-00111102', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411300-whatsapp-image-2026-12-14-at-193647.jpeg', '<p>A resurfacing brightening serum blending stabilized vitamin C with glycolic, ferulic, and lactic acids to smooth lines and fade dark spots.</p>', '<p>Target age spots, wrinkles, and expression lines with the Vivida Brightening and Glowing Serum. Enriched with stabilized vitamin C alongside an exfoliating complex of glycolic, ferulic, and lactic acids, this daily serum gently refines skin texture, evens out skin tone, and supports a firmer-looking appearance. With regular care, it promotes a smoother, healthier, and youthfully radiant complexion.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:55:00', '[]', 0),
(165, 'Nubiance Glow Whitening All | Areas Serum', 'nubiance-glow-whitening-all-areas-serum', 26, 33, NULL, 'GGS-00111103', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411328-whatsapp-image-2026-12-14-at-193647-1.jpeg', '<p>A natural-extract brightening serum formulated to soften skin, clear blemishes, and even out tone across all areas.</p>', '<p>Achieve a uniform, luminous glow with the Nubiance Glow Whitening All | Areas Serum. Crafted with nourishing natural extracts, this multi-area treatment helps soften rough texture, fade stubborn blemishes and discoloration, and promote a balanced complexion. It absorbs cleanly without leaving a heavy residue, leaving your skin feeling smooth, refreshed, and radiant.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:55:28', '[]', 0),
(166, 'Manjano Extra Glow Whitening Serum', 'manjano-extra-glow-whitening-serum', 15, 33, NULL, 'GGS-00111104', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411353-whatsapp-image-2026-12-14-at-193647-2.jpeg', '<p>An intensive brightening serum formulated to boost natural glow, fade discoloration, and promote an even complexion.</p>', '<p>Revitalize lackluster skin with the Manjano Extra Glow Whitening Serum. Designed to deliver targeted brightening care, this nourishing serum works to diminish uneven tone and dullness while locking in essential moisture. It helps restore clarity and smoothness, leaving your skin looking visibly brighter, softer, and radiant.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:55:53', '[]', 0),
(167, 'RYN Essence Lightening Serum', 'ryn-essence-lightening-serum', 13, 33, NULL, 'GGS-00111105', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411427-whatsapp-image-2026-12-14-at-193648-1.jpeg', '<p>A concentrated lightening serum enriched with glutathione, vitamin C, and arbutin to brighten skin tone and fade dark spots.</p>', '<p>Enhance your skincare routine with the RYN Essence Lightening Serum. Powered by a proven trio of glutathione, vitamin C, and alpha arbutin, this targeted formula helps visibly reduce dark spots, hyperpigmentation, and uneven tone. Versatile enough for targeted care or blending into your favorite cream or lotion, it leaves your skin looking clearer, smoother, and naturally glowing.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:57:08', '[]', 0),
(168, 'Viera Whitening Serum', 'viera-whitening-serum', 27, 33, NULL, 'GGS-00111106', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411448-whatsapp-image-2026-12-14-at-193648.jpeg', '<p>A rejuvenating and nourishing brightening serum designed to refresh dull skin and promote an even complexion.</p>', '<p>Restore vitality and clarity to your skin with the Viera Whitening Serum. Crafted as a rejuvenating and nourishing daily treatment, this lightweight formula works to visibly brighten dullness, support skin renewal, and promote a balanced, radiant tone. It absorbs smoothly into the skin to leave your complexion looking soft, refreshed, and luminous.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:57:28', '[]', 0),
(169, 'Blanche Papaya and Turmeric Serum', 'blanche-papaya-and-turmeric-serum', 17, 33, NULL, 'GGS-00111107', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411471-whatsapp-image-2026-12-14-at-193650.jpeg', '<p>An extra-strong brightening concentrate infused with papaya and turmeric extracts to target dark spots, dark knuckles, and uneven tone.</p>', '<p>Target stubborn discoloration with the Blanche Super Whitening Serum with Papaya and Turmeric Extract. Formulated as an extra-strong brightening concentrate, this potent treatment helps visibly fade dark spots, lighten dark knuckles, and soothe skin discomfort while promoting a clearer complexion. It works to refine uneven areas and restore a smooth, radiant glow.</p>', 1, '2026-12-16 11:53:20', '2026-12-17 12:26:54', '[]', 0),
(170, 'Royal Secret Carrot Serum', 'royal-secret-carrot-serum', 6, 33, NULL, 'GGS-00111108', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411489-whatsapp-image-2026-12-14-at-193650-1.jpeg', '<p>A nourishing carrot-infused brightening serum designed to revitalize dull skin and enhance natural radiance.</p>', '<p>Achieve a vibrant, healthy-looking glow with the Royal Secret Super Whitening Carrot Serum. Enriched with skin-conditioning carrot extract, this silky treatment works to visibly brighten uneven skin tone, fade dark marks, and restore natural luminosity. Its lightweight formula absorbs effortlessly to leave your complexion feeling soft, hydrated, and refreshed.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 11:58:09', '[]', 0),
(171, 'Lemon Glow Ultimate Lightening Serum', 'lemon-glow-ultimate-lightening-serum', 28, 33, NULL, 'GGS-00111109', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411512-whatsapp-image-2026-12-14-at-193651.jpeg', '<p>A brightening facial serum formulated with lemon peel and red lingonberry seed oil to clarify and illuminate the skin.</p>', '<p>Awaken tired, uneven skin with the Lemon Glow Ultimate Lightening Serum. Infused with energizing lemon peel extract and antioxidant-rich red lingonberry seed oil, this targeted formula helps lift dullness, fade discoloration, and promote a clearer, more uniform complexion. It delivers gentle nourishment while leaving your skin looking bright, smooth, and revitalized.</p>', 2, '2026-12-16 11:53:20', '2026-12-17 07:40:36', '[]', 0),
(172, 'Dela Pure Glow Whitening Serum', 'dela-pure-glow-whitening-serum', 29, 33, NULL, 'GGS-00111110', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411532-whatsapp-image-2026-12-14-at-193651-1.jpeg', '<p>A targeted brightening serum crafted to fade dark marks, even out skin tone, and boost natural radiance.</p>', '<p>Reveal a clearer, more luminous complexion with the Dela Pure Glow Whitening Serum. Designed to combat dullness and uneven pigmentation, this fast-absorbing serum works to visibly brighten your skin tone and enhance natural clarity. With consistent daily care, it leaves your face looking smooth, refreshed, and radiant.</p>', 1, '2026-12-16 11:53:20', '2026-12-17 14:52:45', '[]', 0),
(173, 'De Blanche Mango Glow Serum', 'de-blanche-mango-glow-serum', 10, 33, NULL, 'GGS-00111111', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411565-whatsapp-image-2026-12-14-at-193651-3.jpeg', '<p>A brightening and repairing serum enriched with glutathione, vitamin B3, mango extract, and snail extract for a smooth, radiant complexion.</p>', '<p>Nourish and revitalize your skin with the De Blanche Mango Glow Serum. Formulated with a potent blend of glutathione, vitamin B3, mango extract, and snail mucin, this multi-action treatment helps repair dull, stressed skin while visibly fading dark marks and uneven tone. It delivers deep hydration and antioxidant support to leave your complexion looking brighter, smoother, and refreshed.</p>', 0, '2026-12-16 11:53:20', '2026-12-18 07:12:05', '[]', 0),
(174, 'Nubiani Active Serum', 'nubiani-active-serum', 30, 33, NULL, 'GGS-00111112', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411600-whatsapp-image-2026-12-14-at-193652.jpeg', '<p>A targeted active serum formulated to fade dark spots, smooth uneven texture, and restore a clearer, glowing complexion.</p>', '<p>Achieve a visibly clearer and more balanced complexion with the Nubiani Active Serum. Crafted to target stubborn dark spots, blemishes, and uneven skin tone, this fast-absorbing formula works to refine skin texture and boost natural radiance. With consistent daily care, it leaves your skin looking smoother, brighter, and rejuvenated.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 12:00:00', '[]', 0),
(175, 'Pure Glow Maximum Strength Whitening Serum', 'pure-glow-maximum-strength-whitening-serum', 31, 33, NULL, 'GGS-00111113', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411621-whatsapp-image-2026-12-14-at-193652-1.jpeg', '<p>A maximum-strength brightening serum infused with macadamia oil and curcumin extract to clarify and nourish uneven skin.</p>', '<p>Revitalize dull and discolored skin with the Pure Glow Maximum Strength Whitening Serum. Combining conditioning macadamia oil with antioxidant-rich curcumin extract, this intensive serum helps fade dark marks, even out skin tone, and support a healthy moisture barrier. It leaves your complexion feeling soft, nourished, and noticeably more luminous.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 12:00:21', '[]', 0),
(176, 'Wix Lemon Whitening Serum', 'wix-lemon-whitening-serum', 3, 33, NULL, 'GGS-00111114', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411644-whatsapp-image-2026-12-14-at-193652-2.jpeg', '<p>A refreshing lemon-infused brightening serum designed to clarify dull skin and promote a luminous, even-toned glow.</p>', '<p>Awaken tired, lackluster skin with the Wix Lemon Whitening Serum. Enriched with energizing lemon extract, this lightweight daily serum works to lift dullness, fade minor discoloration, and refresh uneven skin tone. It absorbs cleanly without feeling heavy, leaving your complexion looking bright, balanced, and revitalized.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 12:00:44', '[]', 0),
(177, 'DrLolo Rapid Glow Anti | Marks Serum', 'drlolo-rapid-glow-anti-marks-serum', 9, 33, NULL, 'GGS-00111115', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411690-whatsapp-image-2026-12-14-at-193654.jpeg', '<p>A fast-acting anti-marks serum enriched with natural extracts to brighten, moisturize, and promote an even skin tone.</p>', '<p>Target dark marks and uneven tone with the DrLolo Rapid Glow Anti-Marks Serum. Enriched with nourishing natural extracts, this rapid-action formula delivers lasting moisture while visibly brightening dull areas and fading stubborn blemishes. It absorbs comfortably into the skin to leave your complexion looking smoother, balanced, and radiant.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 12:01:30', '[]', 0),
(178, 'Pearl Essence Body Serum', 'pearl-essence-body-serum', 19, 26, NULL, 'GGS-00111116', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797411750-whatsapp-image-2026-12-14-at-193655.jpeg', '<p>An intensive lightening and unifying body serum designed to brighten skin, even out tone, and promote a smooth, radiant complexion.</p>', '<p>Achieve a flawless, luminous glow from head to toe with the Pearl Essence Body Serum. Formulated as an intensive lightening and tone-unifying treatment, this silky serum helps fade body discoloration, smooth rough texture, and restore natural radiance. It absorbs effortlessly to leave your skin feeling soft, hydrated, and visibly brighter.</p>', 0, '2026-12-16 11:53:20', '2026-12-16 12:02:30', '[]', 0),
(179, 'KOEC Retinol Firming Eye Cream', 'koec-retinol-firming-eye-cream', 16, 25, NULL, 'GGS-00111117', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413158-whatsapp-image-2026-12-14-at-191955.jpeg', '<p>A firming eye cream formulated with retinol, niacinamide, collagen, and olive extract to reduce dark circles and under-eye puffiness.</p>', '<p>Revitalize tired eyes with the KOEC Retinol Firming Eye Cream. Infused with retinol serum, olea europaea (olive) extract, niacinamide, and collagen, this targeted eye treatment helps visibly reduce the appearance of dark circles, under-eye puffiness, and fine lines. Its smooth, nourishing formula absorbs gently around the delicate eye contour to leave skin looking firmer, brighter, and refreshed.</p>', 1, '2026-12-16 12:04:39', '2026-12-17 10:50:57', '[]', 0),
(180, 'KOEC Bomb Lifting Eye Gel', 'koec-bomb-lifting-eye-gel', 16, 25, NULL, 'GGS-00111118', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413181-whatsapp-image-2026-12-14-at-191955-1.jpeg', '<p>A lifting and firming eye gel powered by retinol, collagen, and niacinamide to revitalize and smooth the delicate eye area.</p>', '<p>Lift, firm, and awaken the look of your eyes with the KOEC Bomb Lifting Eye Gel. Blending retinol, collagen, and niacinamide, this lightweight gel formula comprehensively targets sagging, dullness, and fine lines around the eye contour. Equipped with a precision applicator tip, it delivers refreshing hydration to leave the eye area looking smoother, tighter, and revitalized.</p>', 0, '2026-12-16 12:04:39', '2026-12-16 12:26:21', '[]', 0),
(181, 'Wix The Siren Anti | Aging Eye Cream', 'wix-the-siren-anti-aging-eye-cream', 3, 25, NULL, 'GGS-00111119', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413202-whatsapp-image-2026-12-14-at-191955-2.jpeg', '<p>A cooling roller-ball anti-aging eye cream designed to smooth fine lines, reduce puffiness, and refresh tired eyes.</p>', '<p>Target signs of aging and fatigue around the eyes with Wix The Siren Anti | Aging Eye Cream. Featuring a soothing metal roller-ball applicator, this nourishing eye treatment glides effortlessly over the skin to help de-puff, hydrate, and soften fine lines. It leaves the delicate under-eye area feeling refreshed, smooth, and youthfully radiant.</p>', 0, '2026-12-16 12:04:39', '2026-12-16 12:26:43', '[]', 0),
(182, 'Manjano Eye Serum', 'manjano-eye-serum', 15, 25, NULL, 'GGS-00111120', 2499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413222-whatsapp-image-2026-12-14-at-191956.jpeg', '<p>A 360-degree roller eye serum suitable for all skin types that visibly de-puffs, reduces dark circles, and smooths fine lines.</p>', '<p>Brighten and refresh your under-eye area with the Manjano Eye Serum. Designed with a cooling 360-degree roller applicator, this gentle formula works to visibly reduce puffiness, fade dark eye circles, and soften fine lines. Suitable for all skin types, it delivers lightweight hydration to leave the delicate skin around your eyes looking smooth, rested, and luminous.</p>', 0, '2026-12-16 12:04:39', '2026-12-18 07:12:05', '[]', 0),
(183, 'Vivida Body Cream', 'vivida-body-cream', 5, 19, NULL, 'GGS-00111121', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413064-whatsapp-image-2026-12-14-at-151424-1.jpeg', '<p>A deeply moisturizing body cream formulated with vitamin C, vitamin E, and ginger to nourish, brighten, and soften the skin.</p>', '<p>Achieve healthy, radiant, and glowing skin with the Vivida Body Cream. Enriched with antioxidant vitamins C and E alongside revitalizing ginger extract, this rich daily cream delivers deep moisturization while helping brighten dullness and protect against dryness. It melts smoothly into the skin to soften rough texture and leave your body feeling supple and luminous.</p>', 1, '2026-12-16 12:09:13', '2026-12-18 07:12:05', '[]', 0),
(184, 'Vita B3 Body Cream', 'vita-b3-body-cream', 32, 19, NULL, 'GGS-00111122', 5499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413084-whatsapp-image-2026-12-14-at-151430-3.jpeg', '<p>A skin brightening and moisturizing face and body cream enriched with niacinamide, glutathione, alpha arbutin, shea butter, and hyaluronic acid.</p>', '<p>Nourish and brighten your complexion from head to toe with the Vita B3 Body Cream. Formulated with vitamin B3 (niacinamide), glutathione, alpha arbutin, jojoba oil, shea butter, vitamin E, glycerin, and hyaluronic acid, this gentle hypoallergenic cream helps brighten dull and uneven skin tone while fading the appearance of dark spots and blemishes. It reinforces your skin barrier for long-lasting hydration, leaving both face and body feeling smooth, soft, and radiant.</p>', 0, '2026-12-16 12:09:13', '2026-12-18 07:12:05', '[]', 0),
(185, 'Glow Girl Body Cream', 'glow-girl-body-cream', 1, 19, NULL, 'GGS-00111123', 5499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413108-whatsapp-image-2026-12-14-at-151424.jpeg', '<p>A rich, nourishing daily body cream designed to lock in moisture and leave your skin soft, smooth, and radiant.</p>', '<p>Treat your skin to everyday softness and luminosity with the Glow Girl Body Cream. Crafted to deeply hydrate and condition dry skin, this silky cream absorbs smoothly without leaving a heavy residue. With regular care, it helps maintain a supple, healthy, and naturally glowing complexion across your entire body.</p>', 0, '2026-12-16 12:09:13', '2026-12-18 07:12:05', '[]', 0),
(186, 'La Vista Organic Turmeric Body Butter', 'la-vista-organic-turmeric-body-butter', 14, 19, NULL, 'GGS-00111124', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413132-whatsapp-image-2026-12-14-at-151432-1.jpeg', '<p>A rich, soothing turmeric body butter formulated to deeply nourish, soften dry skin, and calm irritation.</p>', '<p>Comfort and replenish dry, stressed skin with the La Vista Organic Turmeric Body Butter. Infused with pure, antioxidant-rich turmeric, this creamy body butter melts into the skin to deliver intense nourishment, calm sensitivity, and soften rough areas. It leaves your body feeling velvety smooth, balanced, and naturally radiant.</p>', 0, '2026-12-16 12:09:13', '2026-12-18 07:12:05', '[]', 0),
(187, 'Vita B3 Face Cream', 'vita-b3-face-cream', 32, 20, NULL, 'GGS-00111125', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413022-whatsapp-image-2026-12-14-at-152237.jpeg', '<p>A brightening and anti-aging facial cream formulated with vitamin B3 to even skin tone, hydrate, and smooth fine lines.</p>', '<p>Revitalize dull and aging skin with the Vita B3 Face Cream. Enriched with vitamin B3 (niacinamide), this nourishing facial moisturizer works to visibly brighten uneven skin tone, soften early signs of aging, and lock in essential hydration. Its smooth, lightweight texture absorbs comfortably to leave your complexion looking clearer, firmer, and youthfully radiant.</p>', 0, '2026-12-16 12:21:53', '2026-12-18 07:12:05', '[]', 0),
(188, 'Pearl Essence Cream', 'pearl-essence-cream', 19, 20, NULL, 'GGS-00111126', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413042-whatsapp-image-2026-12-14-at-152316.jpeg', '<p>A silky brightening and nourishing cream designed to hydrate, soften skin texture, and promote a luminous complexion.</p>', '<p>Indulge your skin with the Pearl Essence Cream from the Skin Silk, Whitening and Nourishing Series. Crafted to replenish moisture while visibly enhancing skin clarity, this velvety cream helps fade dullness, refine uneven tone, and leave your skin feeling supple and silky smooth. With consistent daily care, it promotes a healthy, radiant, and balanced glow.</p>', 0, '2026-12-16 12:21:53', '2026-12-18 07:12:05', '[]', 0),
(189, 'Royal Secret Lightening Shower Gel', 'royal-secret-lightening-shower-gel', 6, 21, NULL, 'GGS-00111127', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413317-whatsapp-image-2026-12-14-at-161811.jpeg', '<p>A strong lightening shower gel enriched with carrot, glutathione, and turmeric to cleanse, brighten, and even out skin tone.</p>', '<p>Refresh and illuminate your skin with the Royal Secret Strong Lightening Shower Gel. Formulated with carrot extract, glutathione, and turmeric, this nourishing body wash gently cleanses away impurities while helping fade discoloration and promote a clearer, more radiant complexion. It leaves your skin feeling soft, hydrated, and smoothly balanced after every shower.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(190, 'Glowmol Exfoliating Shower Gel', 'glowmol-exfoliating-shower-gel', 2, 28, NULL, 'GGS-00111128', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413347-whatsapp-image-2026-12-14-at-161811-1.jpeg', '<p>A fruit-acid exfoliating shower gel designed to gently buff away dead skin, fade dark spots, and firm the skin.</p>', '<p>Reveal smoother, brighter-looking skin with the Glowmol Exfoliating Shower Gel. Powered by gentle fruit acids, this revitalizing wash exfoliates dull surface buildup while targeting dark spots and supporting a firmer appearance. Its rich lather cleanses deeply without over-drying, leaving your body feeling refreshed, soft, and luminous.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(191, 'Nax Glow and Moisture Shower Gel', 'nax-glow-and-moisture-shower-gel', 11, 28, NULL, 'GGS-00111129', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413380-whatsapp-image-2026-12-14-at-161812.jpeg', '<p>A cleansing and nourishing body wash enriched with natural oils to soothe, soften, and rejuvenate all skin types.</p>', '<p>Elevate your daily shower routine with the Nax Glow &amp; Moisture Shower Gel. Infused with nourishing natural extracts and rich lathering cleansers, this rejuvenating body wash gently purifies the skin while helping calm irritation, clear blemishes, and restore lasting softness. Suitable for all skin types, it leaves your body feeling clean, hydrated, and delicately scented all day.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(192, 'Manjano Body Wash', 'manjano-body-wash', 15, 21, NULL, 'GGS-00111130', 1999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413405-whatsapp-image-2026-12-14-at-161814.jpeg', '<p>A refreshing daily body wash crafted to cleanse, hydrate, and leave your skin feeling soft and revitalized.</p>', '<p>Cleanse and invigorate your skin from head to toe with the Manjano Body Wash. Designed to lift away daily dirt and excess oil without stripping essential moisture, this smooth-lathering wash helps maintain a healthy, supple complexion. It rinses clean to leave your body feeling fresh, smooth, and naturally radiant.</p>', 2, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(193, 'Pearl Essence Vitamin C Shower Gel', 'pearl-essence-vitamin-c-shower-gel', 19, 28, NULL, 'GGS-00111131', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413439-whatsapp-image-2026-12-14-at-161815.jpeg', '<p>A whitening exfoliating shower gel infused with vitamin C and glutathione to brighten dull skin and smooth rough texture.</p>', '<p>Brighten and polish your skin with the Pearl Essence Whitening Exfoliating Shower Gel with Vitamin C &amp; Glutathione. Combining gentle exfoliating beads with antioxidant-rich vitamin C and glutathione, this luxurious body wash buffs away dead skin cells while helping fade uneven tone. It leaves your body feeling silky soft, refreshed, and visibly glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(195, 'Wix Pearl and Collagen Body Wash', 'wix-pearl-and-collagen-body-wash', 3, 28, NULL, 'GGS-00111133', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413542-whatsapp-image-2026-12-14-at-161816.jpeg', '<p>A cleansing and firming body wash formulated with pearl and collagen to refresh, tone, and smooth the skin.</p>', '<p>Invigorate your daily shower with the Wix Cleansing &amp; Firming Body Wash. Enriched with pearl extract and collagen, this rich-lathering wash gently cleanses away impurities while helping support skin firmness, elasticity, and hydration. It leaves your body feeling soft, refreshed, and luminous.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(196, 'Vivida Milk and Honey Shower Gel', 'vivida-milk-and-honey-shower-gel', 5, 28, NULL, 'GGS-00111134', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413611-whatsapp-image-2026-12-14-at-161816-1.jpeg', '<p>A nourishing shower gel blended with milk and honey to gently cleanse, soften, and leave your skin glowing.</p>', '<p>Indulge your senses with the Vivida Extra Glow Milk &amp; Honey Shower Gel. Infused with comforting milk proteins and moisturizing honey extract, this creamy wash lifts away daily buildup without drying out your skin. It helps smooth rough texture and restore natural radiance, leaving your body feeling velvety soft and refreshed.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(197, 'La Purrona Body Wash', 'la-purrona-body-wash', 12, 28, NULL, 'GGS-00111135', 3499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413642-whatsapp-image-2026-12-14-at-161816-2.jpeg', '<p>A hydrating and smoothing body wash enriched with vitamin C, vitamin E, and jojoba to cleanse, firm, and brighten all skin types.</p>', '<p>Elevate your shower routine with the La Purrona Body Wash. Formulated with antioxidant vitamins C and E alongside nourishing jojoba, this deeply cleansing wash helps smooth, firm, and brighten your skin while leaving a long-lasting fragrance. Gentle enough for all skin types, it rinses clean to leave your body feeling supple and refreshed.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(198, 'Natural Coffee Scrub', 'natural-coffee-scrub', NULL, 28, NULL, 'GGS-00111136', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413669-whatsapp-image-2026-12-14-at-161817.jpeg', '<p>A gentle 100% natural coffee and raw sugar scrub designed to buff away dead skin, tone, and smooth uneven texture.</p>', '<p>Polish and revitalize your complexion with this 100% Natural Coffee Scrub. Crafted with fine-grain raw sugar, organic dark roast coffee powder, and raw honey, this exfoliating treatment gently buffs away dull surface buildup to promote skin renewal and an even tone. It deeply nourishes while refining rough texture, leaving your skin feeling smooth, soft, and energized.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(199, 'Wix Silky Coffee Scrub', 'wix-silky-coffee-scrub', 3, 28, NULL, 'GGS-00111137', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413697-whatsapp-image-2026-12-14-at-161817-1.jpeg', '<p>A face and body coffee scrub formulated to exfoliate dull skin, improve texture, and promote a smooth, radiant glow.</p>', '<p>Reveal velvety-soft skin from head to toe with the Wix Silky Original Coffee Scrub. Powered by exfoliating coffee bean particles and skin-conditioning ingredients, this enhanced face and body scrub gently sloughs away dead skin cells while helping improve the appearance of uneven texture, blemishes, and stretch marks. It leaves your skin feeling deeply nourished, smooth, and luminously radiant.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(200, 'Molimix Glow Soap', 'molimix-glow-soap', 33, 28, NULL, 'GGS-00111138', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413868-whatsapp-image-2026-12-14-at-161817-2.jpeg', '<p>A whipped, rich-lathering bath soap designed to gently cleanse, exfoliate, and leave your skin with a healthy glow.</p>', '<p>Transform your shower routine with Molimix Glow Soap. Crafted with a lush, whipped texture that lathers richly upon contact with water, this nourishing wash lifts away surface buildup and dullness while softening rough skin. It rinses clean to leave your body feeling smooth, refreshed, and visibly radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(201, 'Elinna Glow Osha Prapra Moroccan Soap', 'elinna-glow-osha-prapra-moroccan-soap', 34, 28, NULL, 'GGS-00111139', 2999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413896-whatsapp-image-2026-12-14-at-161817-3.jpeg', '<p>A traditional Moroccan-style black soap formulated to deeply cleanse, purify, and brighten uneven skin tone.</p>', '<p>Experience a spa-like cleanse with Elinna Glow Osha Prapra Moroccan Bleaching Soap. Inspired by classic Moroccan hammam rituals, this rich paste soap helps draw out impurities, soften dead skin for easy exfoliation, and fade uneven discoloration. With consistent care, it promotes a clearer, smoother, and more luminous complexion from head to toe.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(202, 'Lavender Glow Body Lotion', 'lavender-glow-body-lotion', 35, 19, NULL, 'GGS-00111140', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413922-whatsapp-image-2026-12-14-at-180632.jpeg', '<p>A soothing, moisturizing body lotion designed to hydrate dry skin and leave a soft, luminous finish.</p>', '<p>Comfort and replenish your skin with the Lavender Glow Body Lotion. Formulated to lock in lasting moisture while gently calming dryness, this silky lotion absorbs smoothly without feeling greasy. It helps soften rough texture and enhance your skin\'s natural radiance, leaving your body feeling supple and delicately scented.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(203, 'Marina Glow Super Lightening Lotion', 'marina-glow-super-lightening-lotion', 23, 19, NULL, 'GGS-00111141', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413945-whatsapp-image-2026-12-14-at-180634.jpeg', '<p>A fast-acting brightening beauty milk enriched with natural plant extracts and antioxidants to fade dark spots and even skin tone.</p>', '<p>Achieve a clearer, more radiant complexion with the Marina Glow Triple Fast Lightening Beauty Milk. Blended with nourishing botanical oils and brightening antioxidants, this daily body lotion works to visibly fade hyperpigmentation, sun patches, and uneven tone while delivering deep hydration. It absorbs effortlessly to leave your skin looking smooth, luminous, and revitalized.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(204, 'Miranda Glow Body Lotion', 'miranda-glow-body-lotion', 36, 19, NULL, 'GGS-00111142', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413971-whatsapp-image-2026-12-14-at-180634-1.jpeg', '<p>A nourishing daily body lotion crafted to hydrate, smooth, and promote a radiant, even-toned glow.</p>', '<p>Keep your skin soft, hydrated, and glowing with the Miranda Glow Body Lotion. Designed for everyday moisture replenishment, this lightweight lotion glides smoothly over the body to relieve dryness, refine uneven texture, and boost natural luminosity. It leaves your skin feeling velvety soft, refreshed, and healthy.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(205, 'Pure Glow Maximum Strength Beauty Milk', 'pure-glow-maximum-strength-beauty-milk', 31, 19, NULL, 'GGS-00111143', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797413996-whatsapp-image-2026-12-14-at-180635.jpeg', '<p>A maximum-strength brightening beauty milk infused with macadamia oil and curcumin extract to hydrate and even out skin tone.</p>', '<p>Nourish and brighten your skin with the Pure Glow Maximum Strength Whitening Beauty Milk. Formulated with conditioning macadamia oil and antioxidant-rich curcumin extract, this silky body milk works to visibly fade dark marks, unify uneven skin tone, and replenish essential moisture. It absorbs smoothly to leave your body feeling soft, supple, and luminously radiant.</p>', 3, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(206, 'Opal Glow Face and Body Lotion', 'opal-glow-face-and-body-lotion', 37, 19, NULL, 'GGS-00111144', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414027-whatsapp-image-2026-12-14-at-180635-1.jpeg', '<p>A strong brightening lotion for face and body designed to fade dark spots and lighten stubborn areas like knuckles, toes, arms, and legs.</p>', '<p>Achieve a clearer, more uniform complexion from head to toe with the Opal Glow Strong Whitening Face &amp; Body Lotion. Specially formulated to target dark spots, uneven pigmentation, and stubborn discoloration on the face, knuckles, toes, arms, and legs, this moisturizing lotion delivers lasting hydration while enhancing overall skin clarity. It leaves your skin looking smoother, balanced, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(207, 'Royal Secret Half | Cast Body Cream', 'royal-secret-half-cast-body-cream', 6, 19, NULL, 'GGS-00111145', 5799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414048-whatsapp-image-2026-12-14-at-180636.jpeg', '<p>A strong unifying and brightening body cream designed to smooth uneven tone and restore a luminous, radiant complexion.</p>', '<p>Unify and illuminate your skin with the Royal Secret Half | Cast Strong Lightening Body Cream. Crafted to target stubborn discoloration and uneven skin tone, this rich, conditioning cream deeply moisturizes while visibly brightening dull areas across the body. It melts smoothly into the skin to leave you feeling velvety soft, balanced, and glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(208, 'Royal Secret Brightening Beauty Milk', 'royal-secret-brightening-beauty-milk', 6, 19, NULL, 'GGS-00111146', 4999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414071-whatsapp-image-2026-12-14-at-180636-1.jpeg', '<p>A strong brightening beauty milk enriched with carrot, glutathione, and turmeric to nourish, hydrate, and even skin tone.</p>', '<p>Revitalize dull and uneven skin with the Royal Secret Strong Brightening Beauty Milk. Blending carrot extract, glutathione, and turmeric, this nourishing daily body milk helps fade dark spots, unify skin tone, and lock in lasting moisture. Its lightweight, creamy formula absorbs effortlessly to leave your body feeling soft, refreshed, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(209, 'Viera Whitening Carrot Body Cream', 'viera-whitening-carrot-body-cream', 27, 19, NULL, 'GGS-00111147', 5499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414107-whatsapp-image-2026-12-14-at-180636-2.jpeg', '<p>A nourishing carrot-infused brightening cream formulated to hydrate dry skin, fade discoloration, and boost natural radiance.</p>', '<p>Pamper your skin with the Viera Whitening Carrot Cream. Enriched with revitalizing carrot extract, this rich moisturizing cream helps soften rough texture, fade uneven dark marks, and restore a healthy, luminous glow. It absorbs comfortably to keep your skin deeply hydrated, smooth, and radiant all day.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(210, 'Obby Aggy Body Butter Cream', 'obby-aggy-body-butter-cream', 18, 19, NULL, 'GGS-00111148', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414132-whatsapp-image-2026-12-14-at-180636-3.jpeg', '<p>A rich, whipped body butter cream designed to deeply moisturize, soften dry skin, and restore lasting smoothness.</p>', '<p>Nourish and pamper dry skin with the Obby Aggy Body Butter Cream. Crafted with a lush, creamy butter texture, this comforting formula melts effortlessly onto the body to lock in intense hydration and relieve rough patches. It leaves your skin feeling velvety soft, supple, and naturally radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(211, 'Nubiance Glow Body Cream', 'nubiance-glow-body-cream', 38, 19, NULL, 'GGS-00111149', 6999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414158-whatsapp-image-2026-12-14-at-180637.jpeg', '<p>A nourishing brightening body cream enriched with allantoin and niacin to polish skin, fade dark blemishes, and even out tone.</p>', '<p>Achieve a clearer, more uniform complexion with the Nubiance Glow Body Cream. Formulated with skin-soothing allantoin and niacin, this intensive moisturizing cream helps refine skin texture, fade dark blemishes, and brighten uneven tone across the body. It absorbs smoothly to leave your skin looking soft, polished, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(212, 'Yellow Plus Strong Whitening Cream', 'yellow-plus-strong-whitening-cream', 39, 19, NULL, 'GGS-00111150', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414187-whatsapp-image-2026-12-14-at-180637-1.jpeg', '<p>A brightening face and body cream designed to moisturize, fade dark spots, and lighten stubborn dark knuckles.</p>', '<p>Target uneven discoloration from head to toe with the Yellow Plus Strong Whitening Cream. Formulated for both the face and body, this nourishing daily cream helps visibly fade dark spots, lighten dark knuckles, and soften early signs of aging while delivering essential moisture. It leaves your skin looking brighter, smoother, and more luminous.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(213, 'Pearl Essence Body Cream', 'pearl-essence-body-cream', 19, 19, NULL, 'GGS-00111151', 5499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414215-whatsapp-image-2026-12-14-at-180637-2.jpeg', '<p>A silky body cream crafted to deeply nourish, soften rough texture, and promote a naturally glowing complexion.</p>', '<p>Indulge your skin in daily hydration with the Pearl Essence Body Cream. Designed to replenish moisture and condition dry skin, this smooth, comforting cream absorbs effortlessly without feeling heavy. With consistent care, it leaves your body feeling velvety soft, nourished, and naturally glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(214, 'Viera Body Lightening Cream', 'viera-body-lightening-cream', 27, 19, NULL, 'GGS-00111152', 4999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414242-whatsapp-image-2026-12-14-at-180638.jpeg', '<p>A deeply moisturizing body lightening cream formulated to brighten uneven skin tone and keep your skin smooth and radiant.</p>', '<p>Reveal a healthier, more luminous glow with the Viera Body Lightening Cream. Crafted to hydrate deeply while gently brightening dull and uneven areas, this rich daily body cream helps smooth rough texture and enhance overall clarity. It leaves your skin feeling supple, soft, and naturally radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(215, 'Dela Yellow Body Cream', 'dela-yellow-body-cream', 29, 19, NULL, 'GGS-00111153', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414271-whatsapp-image-2026-12-14-at-180638-1.jpeg', '<p>A nourishing brightening body cream designed to moisturize dry skin, soften texture, and restore a radiant glow.</p>', '<p>Pamper and illuminate your skin with the Dela Yellow Body Cream. Formulated to replenish essential moisture while gently brightening dull and uneven areas, this rich daily cream melts smoothly into the skin to refine rough texture. It leaves your body feeling soft, nourished, and visibly glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(216, 'Lemon Glow Ultimate Lightening Beauty Milk', 'lemon-glow-ultimate-lightening-beauty-milk', 28, 19, NULL, 'GGS-00111154', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414298-whatsapp-image-2026-12-14-at-180639.jpeg', '<p>A brightening beauty milk infused with lemon peel and red lingonberry seed oil to hydrate and even out skin tone.</p>', '<p>Revitalize dull skin from head to toe with the Lemon Glow Ultimate Lightening Beauty Milk. Enriched with energizing lemon peel extract and antioxidant-rich red lingonberry seed oil, this silky body milk works to visibly fade dark marks, unify uneven skin tone, and lock in lasting moisture. It absorbs effortlessly to leave your body feeling smooth, refreshed, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(217, 'Elinna Glow Body Cream', 'elinna-glow-body-cream', 34, 19, NULL, 'GGS-00111155', 4499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414351-whatsapp-image-2026-12-14-at-180639-1.jpeg', '<p>A smoothing whitening body cream formulated to deeply hydrate, soften skin tone, and reduce dark spots.</p>', '<p>Achieve a softer, more radiant complexion with the Elinna Glow Body Cream. Designed for daily skin rejuvenation, this deeply moisturizing cream helps smooth uneven texture, fade dark spots, and enhance natural luminosity. It leaves your skin feeling velvety soft, hydrated, and glowing with a rich, healthy sheen.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(219, 'Heavenly Body Oil Gel', 'heavenly-body-oil-gel', 40, 15, NULL, 'GGS-00111157', 3499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414447-whatsapp-image-2026-12-14-at-180640.jpeg', '<p>A nourishing lightening body oil-gel designed to lock in moisture, smooth skin texture, and enhance natural radiance.</p>', '<p>Give your skin a supple, luminous sheen with the Heavenly Body Oil Gel. Combining the rich hydration of a body oil with a smooth, cushiony gel texture, this conditioning formula helps soften dry skin, improve uneven tone, and restore a healthy glow. It glides on effortlessly to leave your body feeling velvety soft and deeply moisturized.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(220, 'Princess Face and Body Cream', 'princess-face-and-body-cream', 41, 19, NULL, 'GGS-00111158', 4799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414504-whatsapp-image-2026-12-14-at-181546.jpeg', '<p>A whitening face and body cream enriched with vitamin E to smooth skin, clear pimples, fade dark spots, and improve stretch marks.</p>', '<p>Care for your skin from head to toe with the Princess Whitening Face &amp; Body Cream. Infused with nourishing vitamin E, this multi-purpose cream helps smooth rough texture, target blemishes and pimples, fade dark spots, and improve the appearance of stretch marks. It absorbs comfortably to leave both your face and body feeling soft, balanced, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(221, 'Speed Glow Effective Whitening Body Cream', 'speed-glow-effective-whitening-body-cream', 8, 19, NULL, 'GGS-00111159', 5799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414533-whatsapp-image-2026-12-14-at-181550.jpeg', '<p>A fast-acting brightening body cream designed to moisturize deeply, fade discoloration, and promote an even, luminous glow.</p>', '<p>Reveal clearer, brighter-looking skin with the Speed Glow Effective Whitening Body Cream. Crafted to target dullness and uneven tone while replenishing essential moisture, this rich daily cream smooths rough areas and enhances overall skin clarity. It leaves your body feeling soft, nourished, and radiantly glowing.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0);
INSERT INTO `su_products` (`id`, `name`, `slug`, `brand_id`, `category_id`, `label_id`, `sku`, `price`, `sale_price`, `min_price`, `cost_price`, `price_ugx`, `sale_price_ugx`, `min_price_ugx`, `cost_price_ugx`, `currency`, `visibility`, `stock_quantity`, `track_stock`, `low_stock_threshold`, `is_variant`, `weight`, `length`, `width`, `height`, `condition`, `condition_notes`, `is_vat_exempt`, `is_active`, `thumbnail`, `short_description`, `detailed_description`, `views`, `created_at`, `updated_at`, `specifications`, `is_backorder`) VALUES
(222, 'La Purrona Whitening Face Cream', 'la-purrona-whitening-face-cream', 12, 20, NULL, 'GGS-00111160', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414564-whatsapp-image-2026-12-14-at-181921.jpeg', '<p>A brightening daily face cream designed to hydrate, reduce dark spots, and refine skin texture for a luminous glow.</p>', '<p>Reveal a clearer, more radiant complexion with the La Purrona Whitening Face Cream. Formulated to gently lighten and brighten uneven skin tone while delivering essential moisture, this smooth daily cream helps fade dark spots and refine rough texture. It absorbs comfortably to leave your face looking soft, youthful, and healthy.</p>', 2, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(223, 'Speed Glow Brightening Face Cream', 'speed-glow-brightening-face-cream', 8, 20, NULL, 'GGS-00111161', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414603-whatsapp-image-2026-12-14-at-181923.jpeg', '<p>A targeted brightening face cream formulated to revive dull skin and promote a luminous, golden-toned glow.</p>', '<p>Awaken dull, uneven skin with the Speed Glow Brightening Face Cream. Crafted to boost natural radiance and encourage a warm, even complexion, this nourishing facial cream helps smooth uneven tone while locking in moisture. It leaves your face looking refreshed, soft, and vibrantly glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(224, 'DrLolo Evert Glow Face Cream', 'drlolo-evert-glow-face-cream', 9, 20, NULL, 'GGS-00111162', 2799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414632-whatsapp-image-2026-12-14-at-181923-1.jpeg', '<p>A clarifying brightening cream designed to target acne, melasma, dark spots, and uneven dark patches.</p>', '<p>Restore clarity and balance to troubled skin with the DrLolo Evert Glow Super Whiten Cream. Specially formulated to help calm acne blemishes, target stubborn melasma, and fade dark spots and patches, this daily facial treatment works to promote a smoother, more uniform complexion. It leaves your skin looking clearer, refreshed, and naturally radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(225, 'Viera Ageless Face Cream', 'viera-ageless-face-cream', 27, 20, NULL, 'GGS-00111163', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414685-whatsapp-image-2026-12-14-at-181923-2.jpeg', '<p>An anti-aging and brightening nutrition face cream that helps refine pores, reduce acne, and strengthen the skin barrier.</p>', '<p>Nourish and rejuvenate your complexion with the Viera Ageless Cream. This multi-benefit anti-aging nutrition face cream works to brighten uneven skin tone, minimize the appearance of pores, and calm blemishes while reinforcing your skin\'s natural moisture barrier. It hydrates deeply to leave your face looking smoother, firmer, and youthfully radiant.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(226, 'Blanche Visible Whitening Cream', 'blanche-visible-whitening-cream', 17, 20, NULL, 'GGS-00111164', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414715-whatsapp-image-2026-12-14-at-181924.jpeg', '<p>An improved-formula brightening facial cream designed to fade dark spots, soften wrinkles, and reduce dark circles.</p>', '<p>Refresh and illuminate your complexion with the Blanche Visible Whitening Cream. Featuring an improved nourishing formula, this daily facial cream works to visibly fade dark spots, soften the look of fine lines and wrinkles, and brighten dark circles. It absorbs smoothly to leave your skin feeling fresh, hydrated, and youthfully radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(227, 'Rapha Glow Potion Face Cream', 'rapha-glow-potion-face-cream', 42, 20, NULL, 'GGS-00111165', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414742-whatsapp-image-2026-12-14-at-181925.jpeg', '<p>A 4x1 retinol and collagen face beauty cream set with soap designed to hydrate, brighten, and rejuvenate all skin types.</p>', '<p>Restore youthful radiance with the Rapha Glow Potion 4x1 Retinol &amp; Collagen Face Beauty Cream. Paired with a cleansing facial soap, this non-greasy daily cream deeply hydrates while targeting dullness, uneven tone, and visible signs of aging. Suitable for all skin types, it leaves your complexion feeling smooth, refreshed, and luminous.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(228, 'Kennite Pure Essence Cream', 'kennite-pure-essence-cream', 43, 20, NULL, 'GGS-00111166', 3999.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414846-whatsapp-image-2026-12-14-at-181925-1.jpeg', '<p>A gentle brightening face cream designed to clear hyperpigmentation, sunburn, blemishes, acne, and dark spots.</p>', '<p>Reveal a clearer, more balanced complexion with the Kennite Pure Essence Cream. Crafted as a safe daily lightening treatment, this nourishing cream works to fade dark spots, hyperpigmentation, sunburn marks, and blemishes while helping calm acne-prone skin. It absorbs smoothly to leave your face looking even-toned, soft, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(229, 'Marina Glow Whitening Face Cream', 'marina-glow-whitening-face-cream', 23, 20, NULL, 'GGS-00111167', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414881-whatsapp-image-2026-12-14-at-181925-2.jpeg', '<p>A brightening daily face cream formulated to treat acne, target melasma, and fade freckles and dark spots.</p>', '<p>Achieve a clearer, more luminous complexion with the Marina Glow Whitening Face Cream. Specially formulated to help calm acne blemishes, target stubborn melasma, and visibly reduce freckles and dark spots, this daily moisturizer promotes a smoother, more uniform skin tone. It leaves your face feeling hydrated, refreshed, and radiant.</p>', 2, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(230, 'DrLolo Rapid Glow Face Cream', 'drlolo-rapid-glow-face-cream', 9, 20, NULL, 'GGS-00111168', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414919-whatsapp-image-2026-12-14-at-181925-3.jpeg', '<p>A fast-acting brightening face cream crafted to calm acne, reduce melasma, and fade freckles and dark spots.</p>', '<p>Revitalize dull and blemish-prone skin with the DrLolo Rapid Glow Face Cream. Designed to target acne breakouts, stubborn melasma, and uneven dark spots or freckles, this nourishing facial cream works to restore clarity and smoothness. With consistent care, it leaves your complexion looking clearer, softer, and naturally glowing.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(231, 'DrLolo Lavenda Glow Face Cream', 'drlolo-lavenda-glow-face-cream', 9, 20, NULL, 'GGS-00111169', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797414978-whatsapp-image-2026-12-14-at-181926.jpeg', '<p>A soothing brightening face cream designed to target acne, melasma, freckles, and dark spots for a clearer complexion.</p>', '<p>Calm and illuminate your skin with the DrLolo Lavenda Glow Face Cream. Formulated to help clear acne blemishes, reduce the look of melasma, and fade freckles and dark spots, this gentle daily moisturizer promotes an even, balanced skin tone. It absorbs comfortably to leave your face feeling refreshed, smooth, and radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(232, 'Elinna Altra Glow Cream', 'elinna-altra-glow-cream', 34, 20, NULL, 'GGS-00111170', 3499.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415008-whatsapp-image-2026-12-14-at-181926-1.jpeg', '<p>A dark-spot correcting and brightening cream designed to even out skin tone and deliver a luminous glow.</p>', '<p>Brighten and unify your complexion with the Elinna Altra Glow Cream. Specially crafted for dark-spot correction, this nourishing facial cream works to visibly fade discoloration and dullness while locking in essential moisture. It leaves your skin feeling velvety soft, balanced, and radiantly glowing.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(233, 'Royal Secret Intensive Glow Cream', 'royal-secret-intensive-glow-cream', 6, 20, NULL, 'GGS-00111171', 3799.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415270-whatsapp-image-2026-12-14-at-181927.jpeg', '<p>A brightening facial cream formulated to restore radiance, hydrate deeply, and promote youthful-looking skin.</p>', '<p>Reveal a luminous, refreshed complexion with the Royal Secret Intensive Glow Brightening Cream. Crafted to combat dullness and uneven tone, this rich daily cream delivers lasting moisture while helping soften early signs of aging. It absorbs smoothly to leave your skin feeling supple, balanced, and youthfully radiant.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(234, 'Glow Plus SPF 50 Face Cream', 'glow-plus-spf-50-face-cream', 7, 20, NULL, 'GGS-00111172', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415307-whatsapp-image-2026-12-14-at-181928.jpeg', '<p>A brightening SPF 50 face cream that fades dark spots, calms redness, targets melasma and wrinkles, and protects against sun damage.</p>', '<p>Brighten and shield your complexion with the Glow Plus Extra Whitening SPF 50 Face Cream. Formulated to fade acne marks, dark spots, and melasma while calming redness and softening fine lines, this multi-action daily moisturizer also provides broad SPF 50 sun protection. It helps support healthy skin renewal, leaving your face looking clearer, smoother, and radiant.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(235, 'Obby Aggy Face Wash', 'obby-aggy-face-wash', 18, 14, NULL, 'GGS-00111173', 3000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415179-whatsapp-image-2026-12-14-at-185354.jpeg', '<p>A deeply cleansing and moisturizing facial wash infused with natural plant extracts and hyaluronic acid to help calm acne.</p>', '<p>Refresh and purify your skin with the Obby Aggy Face Wash. Enriched with soothing natural plant extracts and moisture-binding hyaluronic acid, this gentle daily cleanser lifts away dirt, excess oil, and impurities without over-drying. It helps keep blemishes and acne at bay while leaving your face feeling clean, hydrated, and soft.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(236, 'KOEC PDRN Peptide Gua Sha Cream', 'koec-pdrn-peptide-gua-sha-cream', 16, 20, NULL, 'GGS-00111174', 3800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415225-whatsapp-image-2026-12-14-at-185359.jpeg', '<p>A soothing and hydrating peptide massage cream formulated with PDRN to strengthen the skin barrier and smooth rough texture.</p>', '<p>Replenish moisture and refine uneven skin with the KOEC PDRN Peptide Hydrating Gua Sha Cream. Enriched with skin-conditioning peptides and PDRN, this silky, glide-friendly cream supports your skin\'s natural moisture barrier while smoothing out roughness and dryness. Ideal for facial sculpting and massage, it leaves your complexion feeling deeply hydrated, plump, and calm.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(237, 'Crocus Three | Head Fascia Massage Gun', 'crocus-three-head-fascia-massage-gun', 44, 28, NULL, 'GGS-00111175', 5000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415361-whatsapp-image-2026-12-14-at-185359-1.jpeg', '<p>A six-speed percussion fascia massage gun featuring a three-head massage design and interchangeable attachments for deep muscle relaxation.</p>', '<p>Relieve muscle tension and unwind with the Crocus Three | Head Fascia Massage Gun. Engineered with a unique three-head percussion system, six adjustable speed levels, and multiple interchangeable massage attachments, this ergonomic device targets sore muscles across the neck, shoulders, back, and limbs. It delivers soothing, customizable relief to help ease stiffness and promote full-body relaxation.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(238, 'KOEC Hyaluronic Acid Serum', 'koec-hyaluronic-acid-serum', 16, 33, NULL, 'GGS-00111176', 5800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415407-whatsapp-image-2026-12-14-at-185403.jpeg', '<p>A 5% hyaluronic acid deep moisturizing serum ampoule set designed to hydrate, soothe, and plump the skin for a youthful glow.</p>', '<p>Replenish dehydrated skin with the KOEC 5% Hyaluronic Acid Deep Moisturizing Serum. Packaged in hygienic single-use vials, this concentrated hydrating formula penetrates deeply to soothe dryness, smooth fine lines, and plump the skin. It delivers lasting moisture to restore a supple, refreshed, and youthfully radiant complexion.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(239, 'KOEC White Truffle First Spray Serum', 'koec-white-truffle-first-spray-serum', 16, 33, NULL, 'GGS-00111177', 3500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415452-whatsapp-image-2026-12-14-at-185400-1.jpeg', '<p>A glowing and moisturizing mist serum infused with white truffle extract, hyaluronic acid, and natural plant extracts for brighter skin.</p>', '<p>Refresh and illuminate your complexion anytime with the KOEC White Truffle First Spray Serum. Blending nourishing white truffle extract, moisture-locking hyaluronic acid, and botanical extracts, this fine bi-phase mist delivers instant hydration and antioxidant care. It helps revive dull, tired skin, leaving your face looking brighter, smoother, and youthfully glowing.</p>', 1, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(240, 'Arresal Time Frozen Age Beauty Set', 'arresal-time-frozen-age-beauty-set', 45, 14, NULL, 'GGS-00111178', 15000.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415490-whatsapp-image-2026-12-14-at-185403-1.jpeg', '<p>A complete anti-aging skincare set designed to deeply moisturize, improve skin elasticity, reduce fine lines, and restore youthful radiance.</p>', '<p>Rejuvenate your daily skincare ritual with the Arresal Time Frozen Age Beauty Set. Formulated to work together to nourish and protect the skin, this multi-step anti-aging collection helps restore lost moisture, improve firmness and elasticity, and soften the appearance of fine lines. It leaves your complexion looking smoother, firmer, and luminously youthful.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(241, 'KOEC Collagen Repair Serum', 'koec-collagen-repair-serum', 16, 32, NULL, 'GGS-00111179', 5800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415521-whatsapp-image-2026-12-14-at-185403-2.jpeg', '<p>A triple-collagen and hyaluronic acid repair serum ampoule set that deeply moisturizes, boosts elasticity, and reduces fine lines.</p>', '<p>Restore firmness and vitality to tired skin with the KOEC Collagen Repair Serum. Powered by triple collagen and hyaluronic acid in convenient single-dose vials, this restorative treatment deeply hydrates while improving skin elasticity and smoothing fine lines. It helps strengthen and rejuvenate your complexion for a firmer, softer, and youthfully radiant look.</p>', 2, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0),
(242, 'KOEC VC Collagen Brightening Serum', 'koec-vc-collagen-brightening-serum', 16, 11, NULL, 'GGS-00111180', 5800.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'KES', 'both', 100, 1, 5, 0, NULL, NULL, NULL, NULL, 'new', NULL, 0, 1, 'uploads/products/images/1797415547-whatsapp-image-2026-12-14-at-185404.jpeg', '<p>A vitamin C and collagen brightening serum ampoule set formulated to fade dark spots, refine texture, and boost radiance.</p>', '<p>Achieve a clearer, firmer, and naturally glowing complexion with the KOEC VC Collagen Brightening Serum. Combining energizing vitamin C with skin-plumping collagen in fresh single-use vials, this brightening and hydrating formula helps fade dark spots, smooth uneven texture, and restore luminosity. It nourishes deeply to leave your skin looking radiant, refreshed, and healthy.</p>', 0, '2026-12-16 12:27:32', '2026-12-18 07:12:05', '[]', 0);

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
(11, 'VC Collagen Brightening Serum', 'vc-collagen-brightening-serum', 14, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:11:18'),
(13, 'Soaps', 'soaps', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(14, 'Face Care', 'face-care', NULL, NULL, NULL, NULL, NULL, 1, '2026-12-10 08:24:05'),
(15, 'Body Oils', 'body-oils', 28, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(16, 'Sun Care', 'sun-care', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 08:24:05'),
(17, 'Trending on Social', 'trending-on-social', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 11:47:36'),
(18, 'Best Sellers', 'best-sellers', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-10 11:48:16'),
(19, 'Body Creams & Lotions', 'body-creams-lotions', 28, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:41:42'),
(20, 'Face Creams', 'face-creams', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:42:37'),
(21, 'Exfoliating Shower Gel', 'exfoliating-shower-gel', 28, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:44:05'),
(25, 'Eye Care', 'eye-care', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:51:14'),
(26, 'Body Serums', 'body-serums', 28, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:52:20'),
(27, 'Cracked & Dry Skin Care', 'cracked-dry-skin-care', 28, NULL, NULL, NULL, NULL, 0, '2026-12-15 09:53:22'),
(28, 'Body Care', 'body-care', NULL, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:20:25'),
(29, 'Facewash', 'facewash', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:20:25'),
(30, 'Toner', 'toner', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:20:25'),
(31, 'Cleansers', 'cleansers', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:20:25'),
(32, 'Deep Collagen Repair Serum', 'deep-collagen-repair-serum', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:20:25'),
(33, 'Face Serums', 'face-serums', 14, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:40:12'),
(34, 'Hand Care', 'hand-care', 28, NULL, NULL, NULL, NULL, 0, '2026-12-15 10:40:12');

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
(135, 11),
(242, 11),
(50, 12),
(51, 12),
(52, 12),
(53, 13),
(54, 13),
(62, 13),
(82, 13),
(83, 13),
(84, 13),
(85, 13),
(86, 13),
(87, 13),
(88, 13),
(89, 13),
(103, 13),
(124, 13),
(55, 14),
(56, 14),
(57, 14),
(63, 14),
(64, 14),
(65, 14),
(66, 14),
(67, 14),
(68, 14),
(69, 14),
(70, 14),
(71, 14),
(72, 14),
(92, 14),
(93, 14),
(95, 14),
(96, 14),
(101, 14),
(104, 14),
(105, 14),
(106, 14),
(107, 14),
(108, 14),
(110, 14),
(111, 14),
(114, 14),
(115, 14),
(116, 14),
(118, 14),
(119, 14),
(120, 14),
(121, 14),
(125, 14),
(127, 14),
(128, 14),
(129, 14),
(135, 14),
(136, 14),
(137, 14),
(138, 14),
(139, 14),
(140, 14),
(141, 14),
(142, 14),
(143, 14),
(144, 14),
(145, 14),
(146, 14),
(147, 14),
(149, 14),
(151, 14),
(153, 14),
(154, 14),
(155, 14),
(157, 14),
(163, 14),
(164, 14),
(165, 14),
(166, 14),
(167, 14),
(168, 14),
(169, 14),
(170, 14),
(171, 14),
(172, 14),
(173, 14),
(174, 14),
(175, 14),
(176, 14),
(177, 14),
(179, 14),
(180, 14),
(181, 14),
(182, 14),
(184, 14),
(187, 14),
(188, 14),
(198, 14),
(199, 14),
(206, 14),
(212, 14),
(220, 14),
(222, 14),
(223, 14),
(224, 14),
(225, 14),
(226, 14),
(227, 14),
(228, 14),
(229, 14),
(230, 14),
(231, 14),
(232, 14),
(233, 14),
(234, 14),
(235, 14),
(236, 14),
(238, 14),
(239, 14),
(240, 14),
(241, 14),
(242, 14),
(244, 14),
(245, 14),
(246, 14),
(58, 15),
(59, 15),
(100, 15),
(113, 15),
(123, 15),
(148, 15),
(149, 15),
(150, 15),
(151, 15),
(152, 15),
(153, 15),
(154, 15),
(155, 15),
(156, 15),
(157, 15),
(158, 15),
(159, 15),
(160, 15),
(161, 15),
(162, 15),
(219, 15),
(60, 16),
(61, 16),
(69, 16),
(73, 16),
(74, 16),
(75, 16),
(76, 16),
(77, 16),
(78, 16),
(79, 16),
(80, 16),
(81, 16),
(63, 17),
(64, 17),
(69, 17),
(70, 17),
(74, 17),
(81, 17),
(85, 17),
(87, 17),
(62, 18),
(65, 18),
(66, 18),
(70, 18),
(72, 18),
(73, 18),
(74, 18),
(75, 18),
(77, 18),
(82, 18),
(84, 18),
(85, 18),
(86, 18),
(88, 18),
(90, 19),
(91, 19),
(93, 19),
(94, 19),
(95, 19),
(96, 19),
(97, 19),
(98, 19),
(99, 19),
(109, 19),
(117, 19),
(122, 19),
(130, 19),
(131, 19),
(132, 19),
(133, 19),
(134, 19),
(183, 19),
(184, 19),
(185, 19),
(186, 19),
(202, 19),
(203, 19),
(204, 19),
(205, 19),
(206, 19),
(207, 19),
(208, 19),
(209, 19),
(210, 19),
(211, 19),
(212, 19),
(213, 19),
(214, 19),
(215, 19),
(216, 19),
(217, 19),
(218, 19),
(220, 19),
(221, 19),
(63, 20),
(64, 20),
(65, 20),
(66, 20),
(67, 20),
(68, 20),
(69, 20),
(70, 20),
(71, 20),
(72, 20),
(93, 20),
(95, 20),
(96, 20),
(105, 20),
(110, 20),
(111, 20),
(125, 20),
(184, 20),
(187, 20),
(188, 20),
(212, 20),
(220, 20),
(222, 20),
(223, 20),
(224, 20),
(225, 20),
(226, 20),
(227, 20),
(228, 20),
(229, 20),
(230, 20),
(231, 20),
(232, 20),
(233, 20),
(234, 20),
(236, 20),
(240, 20),
(189, 21),
(192, 21),
(179, 25),
(180, 25),
(181, 25),
(182, 25),
(165, 26),
(167, 26),
(178, 26),
(131, 27),
(90, 28),
(91, 28),
(93, 28),
(94, 28),
(95, 28),
(96, 28),
(97, 28),
(98, 28),
(99, 28),
(100, 28),
(102, 28),
(109, 28),
(112, 28),
(113, 28),
(114, 28),
(117, 28),
(122, 28),
(123, 28),
(126, 28),
(130, 28),
(131, 28),
(132, 28),
(133, 28),
(134, 28),
(148, 28),
(149, 28),
(150, 28),
(151, 28),
(152, 28),
(153, 28),
(154, 28),
(155, 28),
(156, 28),
(157, 28),
(158, 28),
(159, 28),
(160, 28),
(161, 28),
(162, 28),
(165, 28),
(167, 28),
(178, 28),
(183, 28),
(184, 28),
(185, 28),
(186, 28),
(190, 28),
(191, 28),
(193, 28),
(194, 28),
(195, 28),
(196, 28),
(197, 28),
(198, 28),
(199, 28),
(200, 28),
(201, 28),
(202, 28),
(203, 28),
(204, 28),
(205, 28),
(206, 28),
(207, 28),
(208, 28),
(209, 28),
(210, 28),
(211, 28),
(212, 28),
(213, 28),
(214, 28),
(215, 28),
(216, 28),
(217, 28),
(218, 28),
(219, 28),
(220, 28),
(221, 28),
(237, 28),
(106, 29),
(127, 29),
(115, 30),
(129, 30),
(144, 30),
(107, 31),
(116, 31),
(128, 31),
(137, 32),
(241, 32),
(92, 33),
(101, 33),
(104, 33),
(108, 33),
(118, 33),
(119, 33),
(120, 33),
(121, 33),
(135, 33),
(136, 33),
(137, 33),
(138, 33),
(139, 33),
(140, 33),
(141, 33),
(142, 33),
(143, 33),
(145, 33),
(146, 33),
(147, 33),
(163, 33),
(164, 33),
(165, 33),
(166, 33),
(167, 33),
(168, 33),
(169, 33),
(170, 33),
(171, 33),
(172, 33),
(173, 33),
(174, 33),
(175, 33),
(176, 33),
(177, 33),
(182, 33),
(238, 33),
(239, 33),
(240, 33),
(241, 33),
(242, 33),
(102, 34),
(126, 34),
(243, 34);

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
(59, 1),
(101, 1),
(135, 1),
(136, 1),
(137, 1),
(138, 1),
(139, 1),
(140, 1),
(141, 1),
(142, 1),
(143, 1),
(144, 1),
(145, 1),
(146, 1),
(147, 1),
(149, 1),
(151, 1),
(153, 1),
(154, 1),
(155, 1),
(157, 1),
(163, 1),
(164, 1),
(165, 1),
(166, 1),
(167, 1),
(168, 1),
(169, 1),
(170, 1),
(171, 1),
(172, 1),
(173, 1),
(174, 1),
(175, 1),
(176, 1),
(177, 1),
(179, 1),
(180, 1),
(181, 1),
(182, 1),
(184, 1),
(187, 1),
(188, 1),
(198, 1),
(199, 1),
(206, 1),
(212, 1),
(220, 1),
(222, 1),
(223, 1),
(224, 1),
(225, 1),
(226, 1),
(227, 1),
(228, 1),
(229, 1),
(230, 1),
(231, 1),
(232, 1),
(233, 1),
(234, 1),
(235, 1),
(236, 1),
(238, 1),
(239, 1),
(240, 1),
(241, 1),
(242, 1),
(148, 2),
(149, 2),
(150, 2),
(151, 2),
(152, 2),
(153, 2),
(154, 2),
(155, 2),
(156, 2),
(157, 2),
(158, 2),
(159, 2),
(160, 2),
(161, 2),
(162, 2),
(165, 2),
(167, 2),
(178, 2),
(183, 2),
(184, 2),
(185, 2),
(186, 2),
(189, 2),
(190, 2),
(191, 2),
(192, 2),
(193, 2),
(195, 2),
(196, 2),
(197, 2),
(198, 2),
(199, 2),
(200, 2),
(201, 2),
(202, 2),
(203, 2),
(204, 2),
(205, 2),
(206, 2),
(207, 2),
(208, 2),
(209, 2),
(210, 2),
(211, 2),
(212, 2),
(213, 2),
(214, 2),
(215, 2),
(216, 2),
(217, 2),
(219, 2),
(220, 2),
(221, 2),
(237, 2),
(179, 4),
(180, 4),
(181, 4),
(182, 4);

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
  `stock_quantity` int(11) DEFAULT NULL,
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
(2, 2),
(1, 3),
(2, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(2, 7),
(5, 7),
(6, 7),
(1, 8),
(2, 8),
(1, 9),
(2, 9),
(1, 10),
(2, 10),
(1, 11),
(2, 11),
(1, 12),
(2, 12),
(5, 12),
(1, 13),
(2, 13),
(5, 13),
(1, 14),
(2, 14),
(1, 15),
(2, 15),
(1, 16),
(2, 16),
(1, 17),
(1, 18),
(2, 18),
(1, 19),
(2, 19),
(1, 20),
(2, 20),
(1, 21),
(2, 21),
(1, 22),
(2, 22),
(1, 23),
(2, 23),
(1, 24),
(2, 24),
(1, 25),
(2, 25),
(1, 26),
(2, 26),
(1, 27),
(1, 28),
(2, 28),
(1, 29),
(2, 29),
(1, 30),
(2, 30),
(1, 31),
(2, 31),
(1, 32),
(2, 32),
(1, 33),
(2, 33),
(5, 33),
(1, 34),
(2, 34),
(5, 34),
(1, 35),
(1, 36),
(2, 36),
(5, 36),
(1, 37),
(2, 37),
(5, 37),
(1, 38),
(2, 38),
(5, 38),
(6, 38),
(1, 39),
(2, 39),
(5, 39),
(6, 39),
(1, 40),
(2, 40),
(5, 40),
(6, 40),
(1, 41),
(2, 41),
(5, 41),
(1, 42),
(2, 42),
(5, 42),
(1, 43),
(2, 43),
(5, 43),
(1, 44),
(2, 44),
(1, 45),
(2, 45),
(1, 46),
(2, 46),
(5, 46),
(1, 47),
(2, 47),
(5, 47),
(1, 48),
(2, 48),
(5, 48),
(1, 49),
(2, 49),
(5, 49);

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
(2, 'site_name', 'Glowgirl Skincare Kenya', 'Display name shown across the site', '2026-12-17 13:09:57'),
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
(31, 'google_login_enabled', '1', 'Google sign-in switched on', '2026-12-16 10:11:27'),
(32, 'google_client_id', '309195840279-fbredfkpfhf0357ou0rqpj1db7usoqil.apps.googleusercontent.com', 'Google OAuth client ID', '2026-12-15 05:54:19'),
(33, 'google_client_secret', 'eyJpdiI6Ik8wSkU3cGQ4b3NTaU9lQ0JUM1lJR3c9PSIsInZhbHVlIjoiRzBrZTAyQkFnRC9iakdJc2V4NFl6dURmb2xkeE1JRGw2cWNXVU5xK3ZvT21tbTdQRFJJaTQrcHkwRTF2V2pzSiIsIm1hYyI6IjgxYWQ1ZmM4ODY0MGQxNjEzZTIwYzI0M2UzMWNjZDBmYjhkOGIxNGY0ZTM1NjI1OTZmZTUwZGNiMzIxMmZjNTkiLCJ0YWciOiIifQ==', 'Google OAuth client secret (encrypted)', '2026-12-16 10:07:19'),
(34, 'contact_map_query', 'Njengi House, Tom Mboya Street, Nairobi', NULL, '2026-12-10 08:40:47'),
(35, 'AI_SEO_ENABLED', 'false', 'Enable the AI SEO drafting and scoring workspace', '2026-12-10 08:11:18'),
(42, 'background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(43, 'homepage_background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(44, 'topbar_background_color', '#f8f5f5', NULL, '2026-12-10 11:14:56'),
(45, 'contact_location_1_address', 'Njengi House, Ground Floor, Shop No. 20, opposite Quickmart Odeon, Tom Mboya Street, Nairobi', NULL, '2026-12-11 12:43:11'),
(46, 'contact_location_1_map', 'Njengi House, Tom Mboya Street, Nairobi', NULL, '2026-12-11 12:43:11'),
(47, 'contact_location_2_address', 'Corner House, Fourth Floor, Shop No. A1, Kimathi Street', NULL, '2026-12-11 12:43:11'),
(48, 'contact_location_2_map', '', NULL, '2026-12-11 12:43:11'),
(49, 'contact_phone_alt', '0713182054', NULL, '2026-12-14 11:53:46'),
(50, 'coming_soon_preview_key', 'bQiNXSCoK3mxyqhVfbdRgdocz51JNMqA', NULL, '2026-12-15 06:13:48'),
(51, 'coming_soon_enabled', '0', NULL, '2026-12-17 13:11:40'),
(52, 'coming_soon_launch_at', '2026-12-31 09:13:00', NULL, '2026-12-17 13:11:15'),
(53, 'coming_soon_title', 'Something radiant is on its way', NULL, '2026-12-15 06:14:17'),
(54, 'coming_soon_message', 'We are putting the finishing touches on our new online store. Leave your email and be the first to know when we open.', NULL, '2026-12-15 06:14:17');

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

--
-- Dumping data for table `su_system_messages`
--

INSERT INTO `su_system_messages` (`id`, `sender_id`, `recipient_id`, `subject`, `message`, `related_url`, `is_read`, `created_at`) VALUES
(4, 11, NULL, 'New Order Received - GGS00111000', 'A new order has been placed by Dana Katisya. Delivery address: CBD, Nairobi.', 'https://glowgirlskincare.co.ke/manage/ecommerce/orders/8', 1, '2026-12-17 14:57:12'),
(5, 4, NULL, 'New Order Received - GGS00111001', 'A new order has been placed by Dana Katisya. Delivery address: CBD, Nairobi.', 'https://glowgirlskincare.co.ke/manage/ecommerce/orders/9', 0, '2026-12-17 16:27:41');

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
(87, 47, 'Riruta', NULL, NULL, '2026-12-01 07:39:17'),
(88, 1, 'Nyali', NULL, NULL, '2026-12-11 16:06:25'),
(89, 1, 'Bamburi', NULL, NULL, '2026-12-11 16:06:25'),
(90, 1, 'Likoni', NULL, NULL, '2026-12-11 16:06:25'),
(91, 1, 'Changamwe', NULL, NULL, '2026-12-11 16:06:25'),
(92, 1, 'Kisauni', NULL, NULL, '2026-12-11 16:06:25'),
(93, 1, 'Shanzu', NULL, NULL, '2026-12-11 16:06:25'),
(94, 1, 'Mikindani', NULL, NULL, '2026-12-11 16:06:25'),
(95, 1, 'Tudor', NULL, NULL, '2026-12-11 16:06:25'),
(96, 1, 'Miritini', NULL, NULL, '2026-12-11 16:06:25'),
(97, 2, 'Ukunda', NULL, NULL, '2026-12-11 16:06:25'),
(98, 2, 'Diani', NULL, NULL, '2026-12-11 16:06:25'),
(99, 2, 'Msambweni', NULL, NULL, '2026-12-11 16:06:25'),
(100, 2, 'Lunga Lunga', NULL, NULL, '2026-12-11 16:06:25'),
(101, 2, 'Shimba Hills', NULL, NULL, '2026-12-11 16:06:25'),
(102, 2, 'Kinango', NULL, NULL, '2026-12-11 16:06:25'),
(103, 2, 'Tiwi', NULL, NULL, '2026-12-11 16:06:25'),
(104, 2, 'Gazi', NULL, NULL, '2026-12-11 16:06:25'),
(105, 2, 'Mackinnon Road', NULL, NULL, '2026-12-11 16:06:25'),
(106, 3, 'Malindi', NULL, NULL, '2026-12-11 16:06:25'),
(107, 3, 'Mtwapa', NULL, NULL, '2026-12-11 16:06:25'),
(108, 3, 'Mariakani', NULL, NULL, '2026-12-11 16:06:25'),
(109, 3, 'Matsangoni', NULL, NULL, '2026-12-11 16:06:25'),
(110, 3, 'Watamu', NULL, NULL, '2026-12-11 16:06:25'),
(111, 3, 'Ganze', NULL, NULL, '2026-12-11 16:06:25'),
(112, 3, 'Bamba', NULL, NULL, '2026-12-11 16:06:25'),
(113, 3, 'Kaloleni', NULL, NULL, '2026-12-11 16:06:25'),
(114, 3, 'Rabai', NULL, NULL, '2026-12-11 16:06:25'),
(115, 3, 'Vipingo', NULL, NULL, '2026-12-11 16:06:25'),
(116, 3, 'Mnarani', NULL, NULL, '2026-12-11 16:06:25'),
(117, 3, 'Mavueni', NULL, NULL, '2026-12-11 16:06:25'),
(118, 4, 'Garsen', NULL, NULL, '2026-12-11 16:06:25'),
(119, 4, 'Bura', NULL, NULL, '2026-12-11 16:06:25'),
(120, 4, 'Madogo', NULL, NULL, '2026-12-11 16:06:25'),
(121, 4, 'Bangale', NULL, NULL, '2026-12-11 16:06:25'),
(122, 4, 'Kipini', NULL, NULL, '2026-12-11 16:06:25'),
(123, 4, 'Wenje', NULL, NULL, '2026-12-11 16:06:25'),
(124, 4, 'Ngao', NULL, NULL, '2026-12-11 16:06:25'),
(125, 4, 'Mnazini', NULL, NULL, '2026-12-11 16:06:25'),
(126, 5, 'Mpeketoni', NULL, NULL, '2026-12-11 16:06:25'),
(127, 5, 'Witu', NULL, NULL, '2026-12-11 16:06:25'),
(128, 5, 'Hindi', NULL, NULL, '2026-12-11 16:06:25'),
(129, 5, 'Faza', NULL, NULL, '2026-12-11 16:06:25'),
(130, 5, 'Mokowe', NULL, NULL, '2026-12-11 16:06:25'),
(131, 5, 'Kiunga', NULL, NULL, '2026-12-11 16:06:25'),
(132, 5, 'Kizingitini', NULL, NULL, '2026-12-11 16:06:25'),
(133, 5, 'Amu', NULL, NULL, '2026-12-11 16:06:25'),
(134, 6, 'Mwatate', NULL, NULL, '2026-12-11 16:06:25'),
(135, 6, 'Taveta', NULL, NULL, '2026-12-11 16:06:25'),
(136, 6, 'Wundanyi', NULL, NULL, '2026-12-11 16:06:25'),
(137, 6, 'Maungu', NULL, NULL, '2026-12-11 16:06:25'),
(138, 6, 'Maktau', NULL, NULL, '2026-12-11 16:06:25'),
(139, 7, 'Dadaab', NULL, NULL, '2026-12-11 16:06:25'),
(140, 7, 'Bura East', NULL, NULL, '2026-12-11 16:06:25'),
(141, 7, 'Modogashe', NULL, NULL, '2026-12-11 16:06:25'),
(142, 7, 'Masalani', NULL, NULL, '2026-12-11 16:06:25'),
(143, 7, 'Ijara', NULL, NULL, '2026-12-11 16:06:25'),
(144, 7, 'Balambala', NULL, NULL, '2026-12-11 16:06:25'),
(145, 7, 'Bodhai', NULL, NULL, '2026-12-11 16:06:25'),
(146, 7, 'Liboi', NULL, NULL, '2026-12-11 16:06:25'),
(147, 7, 'Lagdera', NULL, NULL, '2026-12-11 16:06:25'),
(148, 8, 'Habaswein', NULL, NULL, '2026-12-11 16:06:25'),
(149, 8, 'Buna', NULL, NULL, '2026-12-11 16:06:25'),
(150, 8, 'Griftu', NULL, NULL, '2026-12-11 16:06:25'),
(151, 8, 'Tarbaj', NULL, NULL, '2026-12-11 16:06:25'),
(152, 8, 'Eldas', NULL, NULL, '2026-12-11 16:06:25'),
(153, 8, 'Bute', NULL, NULL, '2026-12-11 16:06:25'),
(154, 8, 'Diff', NULL, NULL, '2026-12-11 16:06:25'),
(155, 8, 'Arbajahan', NULL, NULL, '2026-12-11 16:06:25'),
(156, 8, 'Leheley', NULL, NULL, '2026-12-11 16:06:25'),
(157, 9, 'El Wak', NULL, NULL, '2026-12-11 16:06:25'),
(158, 9, 'Rhamu', NULL, NULL, '2026-12-11 16:06:25'),
(159, 9, 'Takaba', NULL, NULL, '2026-12-11 16:06:25'),
(160, 9, 'Banisa', NULL, NULL, '2026-12-11 16:06:25'),
(161, 9, 'Lafey', NULL, NULL, '2026-12-11 16:06:25'),
(162, 9, 'Kutulo', NULL, NULL, '2026-12-11 16:06:25'),
(163, 9, 'Bur Abor', NULL, NULL, '2026-12-11 16:06:25'),
(164, 9, 'Arabia', NULL, NULL, '2026-12-11 16:06:25'),
(165, 10, 'Moyale', NULL, NULL, '2026-12-11 16:06:25'),
(166, 10, 'Sololo', NULL, NULL, '2026-12-11 16:06:25'),
(167, 10, 'Laisamis', NULL, NULL, '2026-12-11 16:06:25'),
(168, 10, 'North Horr', NULL, NULL, '2026-12-11 16:06:25'),
(169, 10, 'Loiyangalani', NULL, NULL, '2026-12-11 16:06:25'),
(170, 10, 'Turbi', NULL, NULL, '2026-12-11 16:06:25'),
(171, 10, 'Kargi', NULL, NULL, '2026-12-11 16:06:25'),
(172, 10, 'Kalacha', NULL, NULL, '2026-12-11 16:06:25'),
(173, 10, 'Maikona', NULL, NULL, '2026-12-11 16:06:25'),
(174, 11, 'Merti', NULL, NULL, '2026-12-11 16:06:25'),
(175, 11, 'Garbatulla', NULL, NULL, '2026-12-11 16:06:25'),
(176, 11, 'Kinna', NULL, NULL, '2026-12-11 16:06:25'),
(177, 11, 'Oldonyiro', NULL, NULL, '2026-12-11 16:06:25'),
(178, 11, 'Sericho', NULL, NULL, '2026-12-11 16:06:25'),
(179, 11, 'Ngaremara', NULL, NULL, '2026-12-11 16:06:25'),
(180, 12, 'Maua', NULL, NULL, '2026-12-11 16:06:25'),
(181, 12, 'Nkubu', NULL, NULL, '2026-12-11 16:06:25'),
(182, 12, 'Timau', NULL, NULL, '2026-12-11 16:06:25'),
(183, 12, 'Mikinduri', NULL, NULL, '2026-12-11 16:06:25'),
(184, 12, 'Kianjai', NULL, NULL, '2026-12-11 16:06:25'),
(185, 12, 'Laare', NULL, NULL, '2026-12-11 16:06:25'),
(186, 12, 'Mitunguu', NULL, NULL, '2026-12-11 16:06:25'),
(187, 12, 'Kibirichia', NULL, NULL, '2026-12-11 16:06:25'),
(188, 12, 'Ruiri', NULL, NULL, '2026-12-11 16:06:25'),
(189, 12, 'Kiirua', NULL, NULL, '2026-12-11 16:06:25'),
(190, 13, 'Chogoria', NULL, NULL, '2026-12-11 16:06:25'),
(191, 13, 'Marimanti', NULL, NULL, '2026-12-11 16:06:25'),
(192, 13, 'Kathwana', NULL, NULL, '2026-12-11 16:06:25'),
(193, 13, 'Mitheru', NULL, NULL, '2026-12-11 16:06:25'),
(194, 13, 'Gatunga', NULL, NULL, '2026-12-11 16:06:25'),
(195, 13, 'Chiakariga', NULL, NULL, '2026-12-11 16:06:25'),
(196, 13, 'Mukothima', NULL, NULL, '2026-12-11 16:06:25'),
(197, 14, 'Runyenjes', NULL, NULL, '2026-12-11 16:06:25'),
(198, 14, 'Siakago', NULL, NULL, '2026-12-11 16:06:25'),
(199, 14, 'Ishiara', NULL, NULL, '2026-12-11 16:06:25'),
(200, 14, 'Kiritiri', NULL, NULL, '2026-12-11 16:06:25'),
(201, 14, 'Manyatta', NULL, NULL, '2026-12-11 16:06:25'),
(202, 14, 'Kangaru', NULL, NULL, '2026-12-11 16:06:25'),
(203, 14, 'Kianjokoma', NULL, NULL, '2026-12-11 16:06:25'),
(204, 14, 'Gachoka', NULL, NULL, '2026-12-11 16:06:25'),
(205, 14, 'Mwea', NULL, NULL, '2026-12-11 16:06:25'),
(206, 15, 'Mwingi', NULL, NULL, '2026-12-11 16:06:25'),
(207, 15, 'Mutomo', NULL, NULL, '2026-12-11 16:06:25'),
(208, 15, 'Kisasi', NULL, NULL, '2026-12-11 16:06:25'),
(209, 15, 'Kabati', NULL, NULL, '2026-12-11 16:06:25'),
(210, 15, 'Kwa Vonza', NULL, NULL, '2026-12-11 16:06:25'),
(211, 15, 'Zombe', NULL, NULL, '2026-12-11 16:06:25'),
(212, 15, 'Ikutha', NULL, NULL, '2026-12-11 16:06:25'),
(213, 15, 'Kyuso', NULL, NULL, '2026-12-11 16:06:25'),
(214, 15, 'Tseikuru', NULL, NULL, '2026-12-11 16:06:25'),
(215, 15, 'Kanyangi', NULL, NULL, '2026-12-11 16:06:25'),
(216, 16, 'Athi River', NULL, NULL, '2026-12-11 16:06:25'),
(217, 16, 'Mlolongo', NULL, NULL, '2026-12-11 16:06:25'),
(218, 16, 'Kangundo', NULL, NULL, '2026-12-11 16:06:25'),
(219, 16, 'Tala', NULL, NULL, '2026-12-11 16:06:25'),
(220, 16, 'Matuu', NULL, NULL, '2026-12-11 16:06:25'),
(221, 16, 'Masii', NULL, NULL, '2026-12-11 16:06:25'),
(222, 16, 'Kithimani', NULL, NULL, '2026-12-11 16:06:25'),
(223, 16, 'Kathiani', NULL, NULL, '2026-12-11 16:06:25'),
(224, 16, 'Kalama', NULL, NULL, '2026-12-11 16:06:25'),
(225, 16, 'Joska', NULL, NULL, '2026-12-11 16:06:25'),
(226, 16, 'Syokimau', NULL, NULL, '2026-12-11 16:06:25'),
(227, 16, 'Mitaboni', NULL, NULL, '2026-12-11 16:06:25'),
(228, 17, 'Makindu', NULL, NULL, '2026-12-11 16:06:25'),
(229, 17, 'Kibwezi', NULL, NULL, '2026-12-11 16:06:25'),
(230, 17, 'Mtito Andei', NULL, NULL, '2026-12-11 16:06:25'),
(231, 17, 'Sultan Hamud', NULL, NULL, '2026-12-11 16:06:25'),
(232, 17, 'Emali', NULL, NULL, '2026-12-11 16:06:25'),
(233, 17, 'Kathonzweni', NULL, NULL, '2026-12-11 16:06:25'),
(234, 17, 'Kikima', NULL, NULL, '2026-12-11 16:06:25'),
(235, 17, 'Nunguni', NULL, NULL, '2026-12-11 16:06:25'),
(236, 17, 'Nguu', NULL, NULL, '2026-12-11 16:06:25'),
(237, 18, 'Engineer', NULL, NULL, '2026-12-11 16:06:25'),
(238, 18, 'Njabini', NULL, NULL, '2026-12-11 16:06:25'),
(239, 18, 'Ndaragwa', NULL, NULL, '2026-12-11 16:06:25'),
(240, 18, 'Kinangop', NULL, NULL, '2026-12-11 16:06:25'),
(241, 18, 'Miharati', NULL, NULL, '2026-12-11 16:06:25'),
(242, 18, 'Gatimu', NULL, NULL, '2026-12-11 16:06:25'),
(243, 18, 'Githioro', NULL, NULL, '2026-12-11 16:06:25'),
(244, 18, 'Ol Joro Orok', NULL, NULL, '2026-12-11 16:06:25'),
(245, 18, 'Shamata', NULL, NULL, '2026-12-11 16:06:25'),
(246, 18, 'Magumu', NULL, NULL, '2026-12-11 16:06:25'),
(247, 19, 'Karatina', NULL, NULL, '2026-12-11 16:06:25'),
(248, 19, 'Othaya', NULL, NULL, '2026-12-11 16:06:25'),
(249, 19, 'Mukurwe-ini', NULL, NULL, '2026-12-11 16:06:25'),
(250, 19, 'Mweiga', NULL, NULL, '2026-12-11 16:06:25'),
(251, 19, 'Naro Moru', NULL, NULL, '2026-12-11 16:06:25'),
(252, 19, 'Kiganjo', NULL, NULL, '2026-12-11 16:06:25'),
(253, 19, 'Chaka', NULL, NULL, '2026-12-11 16:06:25'),
(254, 19, 'Gatitu', NULL, NULL, '2026-12-11 16:06:25'),
(255, 19, 'Endarasha', NULL, NULL, '2026-12-11 16:06:25'),
(256, 19, 'Ruring\'u', NULL, NULL, '2026-12-11 16:06:25'),
(257, 20, 'Kutus', NULL, NULL, '2026-12-11 16:06:25'),
(258, 20, 'Sagana', NULL, NULL, '2026-12-11 16:06:25'),
(259, 20, 'Wang\'uru', NULL, NULL, '2026-12-11 16:06:25'),
(260, 20, 'Kagio', NULL, NULL, '2026-12-11 16:06:25'),
(261, 20, 'Kianyaga', NULL, NULL, '2026-12-11 16:06:25'),
(262, 20, 'Baricho', NULL, NULL, '2026-12-11 16:06:25'),
(263, 20, 'Kimbimbi', NULL, NULL, '2026-12-11 16:06:25'),
(264, 20, 'Tebere', NULL, NULL, '2026-12-11 16:06:25'),
(265, 21, 'Kenol', NULL, NULL, '2026-12-11 16:06:25'),
(266, 21, 'Kangema', NULL, NULL, '2026-12-11 16:06:25'),
(267, 21, 'Kandara', NULL, NULL, '2026-12-11 16:06:25'),
(268, 21, 'Maragua', NULL, NULL, '2026-12-11 16:06:25'),
(269, 21, 'Sabasaba', NULL, NULL, '2026-12-11 16:06:25'),
(270, 21, 'Makuyu', NULL, NULL, '2026-12-11 16:06:25'),
(271, 21, 'Kiriaini', NULL, NULL, '2026-12-11 16:06:25'),
(272, 21, 'Gatanga', NULL, NULL, '2026-12-11 16:06:25'),
(273, 21, 'Githumu', NULL, NULL, '2026-12-11 16:06:25'),
(274, 21, 'Kiriani', NULL, NULL, '2026-12-11 16:06:25'),
(275, 21, 'Kahuro', NULL, NULL, '2026-12-11 16:06:25'),
(276, 22, 'Thika', NULL, NULL, '2026-12-11 16:06:25'),
(277, 22, 'Ruiru', NULL, NULL, '2026-12-11 16:06:25'),
(278, 22, 'Juja', NULL, NULL, '2026-12-11 16:06:25'),
(279, 22, 'Kikuyu', NULL, NULL, '2026-12-11 16:06:25'),
(280, 22, 'Limuru', NULL, NULL, '2026-12-11 16:06:25'),
(281, 22, 'Lari', NULL, NULL, '2026-12-11 16:06:25'),
(282, 22, 'Githunguri', NULL, NULL, '2026-12-11 16:06:25'),
(283, 22, 'Karuri', NULL, NULL, '2026-12-11 16:06:25'),
(284, 22, 'Kiambu', NULL, NULL, '2026-12-11 16:06:25'),
(285, 22, 'Wangige', NULL, NULL, '2026-12-11 16:06:25'),
(286, 22, 'Kinoo', NULL, NULL, '2026-12-11 16:06:25'),
(287, 22, 'Kahawa Sukari', NULL, NULL, '2026-12-11 16:06:25'),
(288, 22, 'Kahawa Wendani', NULL, NULL, '2026-12-11 16:06:25'),
(289, 22, 'Ruaka', NULL, NULL, '2026-12-11 16:06:25'),
(290, 22, 'Gatundu', NULL, NULL, '2026-12-11 16:06:25'),
(291, 23, 'Kakuma', NULL, NULL, '2026-12-11 16:06:25'),
(292, 23, 'Lokichogio', NULL, NULL, '2026-12-11 16:06:25'),
(293, 23, 'Lokichar', NULL, NULL, '2026-12-11 16:06:25'),
(294, 23, 'Kalokol', NULL, NULL, '2026-12-11 16:06:25'),
(295, 23, 'Kainuk', NULL, NULL, '2026-12-11 16:06:25'),
(296, 23, 'Lokitaung', NULL, NULL, '2026-12-11 16:06:25'),
(297, 23, 'Nadapal', NULL, NULL, '2026-12-11 16:06:25'),
(298, 23, 'Nakwamekwi', NULL, NULL, '2026-12-11 16:06:25'),
(299, 24, 'Makutano', NULL, NULL, '2026-12-11 16:06:25'),
(300, 24, 'Chepareria', NULL, NULL, '2026-12-11 16:06:25'),
(301, 24, 'Alale', NULL, NULL, '2026-12-11 16:06:25'),
(302, 24, 'Sigor', NULL, NULL, '2026-12-11 16:06:25'),
(303, 24, 'Ortum', NULL, NULL, '2026-12-11 16:06:25'),
(304, 24, 'Lelan', NULL, NULL, '2026-12-11 16:06:25'),
(305, 24, 'Kacheliba', NULL, NULL, '2026-12-11 16:06:25'),
(306, 25, 'Archer\'s Post', NULL, NULL, '2026-12-11 16:06:25'),
(307, 25, 'Wamba', NULL, NULL, '2026-12-11 16:06:25'),
(308, 25, 'Baragoi', NULL, NULL, '2026-12-11 16:06:25'),
(309, 25, 'Suguta Marmar', NULL, NULL, '2026-12-11 16:06:25'),
(310, 25, 'South Horr', NULL, NULL, '2026-12-11 16:06:25'),
(311, 25, 'Lodokejek', NULL, NULL, '2026-12-11 16:06:25'),
(312, 25, 'Waso', NULL, NULL, '2026-12-11 16:06:25'),
(313, 26, 'Kiminini', NULL, NULL, '2026-12-11 16:06:25'),
(314, 26, 'Endebess', NULL, NULL, '2026-12-11 16:06:25'),
(315, 26, 'Kachibora', NULL, NULL, '2026-12-11 16:06:25'),
(316, 26, 'Saboti', NULL, NULL, '2026-12-11 16:06:25'),
(317, 26, 'Kwanza', NULL, NULL, '2026-12-11 16:06:25'),
(318, 26, 'Maili Saba', NULL, NULL, '2026-12-11 16:06:25'),
(319, 26, 'Sikhendu', NULL, NULL, '2026-12-11 16:06:25'),
(320, 26, 'Matisi', NULL, NULL, '2026-12-11 16:06:25'),
(321, 27, 'Turbo', NULL, NULL, '2026-12-11 16:06:25'),
(322, 27, 'Burnt Forest', NULL, NULL, '2026-12-11 16:06:25'),
(323, 27, 'Moi\'s Bridge', NULL, NULL, '2026-12-11 16:06:25'),
(324, 27, 'Matunda', NULL, NULL, '2026-12-11 16:06:25'),
(325, 27, 'Kesses', NULL, NULL, '2026-12-11 16:06:25'),
(326, 27, 'Ziwa', NULL, NULL, '2026-12-11 16:06:25'),
(327, 27, 'Ainabkoi', NULL, NULL, '2026-12-11 16:06:25'),
(328, 27, 'Cheptiret', NULL, NULL, '2026-12-11 16:06:25'),
(329, 27, 'Kapseret', NULL, NULL, '2026-12-11 16:06:25'),
(330, 27, 'Kimumu', NULL, NULL, '2026-12-11 16:06:25'),
(331, 27, 'Langas', NULL, NULL, '2026-12-11 16:06:25'),
(332, 27, 'Pioneer', NULL, NULL, '2026-12-11 16:06:25'),
(333, 27, 'Huruma', NULL, NULL, '2026-12-11 16:06:25'),
(334, 28, 'Kapsowar', NULL, NULL, '2026-12-11 16:06:25'),
(335, 28, 'Tambach', NULL, NULL, '2026-12-11 16:06:25'),
(336, 28, 'Chebiemit', NULL, NULL, '2026-12-11 16:06:25'),
(337, 28, 'Fluorspar', NULL, NULL, '2026-12-11 16:06:25'),
(338, 28, 'Chepkorio', NULL, NULL, '2026-12-11 16:06:25'),
(339, 28, 'Soy North', NULL, NULL, '2026-12-11 16:06:25'),
(340, 28, 'Chesoi', NULL, NULL, '2026-12-11 16:06:25'),
(341, 28, 'Arror', NULL, NULL, '2026-12-11 16:06:25'),
(342, 28, 'Kaptarakwa', NULL, NULL, '2026-12-11 16:06:25'),
(343, 29, 'Ndalat', NULL, NULL, '2026-12-11 16:06:25'),
(344, 29, 'Kilibwoni', NULL, NULL, '2026-12-11 16:06:25'),
(345, 29, 'Mosoriot', NULL, NULL, '2026-12-11 16:06:25'),
(346, 29, 'Kabiyet', NULL, NULL, '2026-12-11 16:06:25'),
(347, 29, 'Lessos', NULL, NULL, '2026-12-11 16:06:25'),
(348, 29, 'Kobujoi', NULL, NULL, '2026-12-11 16:06:25'),
(349, 29, 'Baraton', NULL, NULL, '2026-12-11 16:06:25'),
(350, 29, 'Chepterwai', NULL, NULL, '2026-12-11 16:06:25'),
(351, 29, 'Kaptumo', NULL, NULL, '2026-12-11 16:06:25'),
(352, 30, 'Eldama Ravine', NULL, NULL, '2026-12-11 16:06:25'),
(353, 30, 'Marigat', NULL, NULL, '2026-12-11 16:06:25'),
(354, 30, 'Mogotio', NULL, NULL, '2026-12-11 16:06:25'),
(355, 30, 'Kabartonjo', NULL, NULL, '2026-12-11 16:06:25'),
(356, 30, 'Tenges', NULL, NULL, '2026-12-11 16:06:25'),
(357, 30, 'Chemolingot', NULL, NULL, '2026-12-11 16:06:25'),
(358, 30, 'Kimalel', NULL, NULL, '2026-12-11 16:06:25'),
(359, 30, 'Kampi ya Samaki', NULL, NULL, '2026-12-11 16:06:25'),
(360, 31, 'Nyahururu', NULL, NULL, '2026-12-11 16:06:25'),
(361, 31, 'Rumuruti', NULL, NULL, '2026-12-11 16:06:25'),
(362, 31, 'Doldol', NULL, NULL, '2026-12-11 16:06:25'),
(363, 31, 'Kinamba', NULL, NULL, '2026-12-11 16:06:25'),
(364, 31, 'Sipili', NULL, NULL, '2026-12-11 16:06:25'),
(365, 31, 'Wiyumiririe', NULL, NULL, '2026-12-11 16:06:25'),
(366, 31, 'Matanya', NULL, NULL, '2026-12-11 16:06:25'),
(367, 31, 'Tigithi', NULL, NULL, '2026-12-11 16:06:25'),
(368, 32, 'Naivasha', NULL, NULL, '2026-12-11 16:06:25'),
(369, 32, 'Gilgil', NULL, NULL, '2026-12-11 16:06:25'),
(370, 32, 'Molo', NULL, NULL, '2026-12-11 16:06:25'),
(371, 32, 'Njoro', NULL, NULL, '2026-12-11 16:06:25'),
(372, 32, 'Rongai', NULL, NULL, '2026-12-11 16:06:25'),
(373, 32, 'Bahati', NULL, NULL, '2026-12-11 16:06:25'),
(374, 32, 'Mai Mahiu', NULL, NULL, '2026-12-11 16:06:25'),
(375, 32, 'Subukia', NULL, NULL, '2026-12-11 16:06:25'),
(376, 32, 'Elburgon', NULL, NULL, '2026-12-11 16:06:25'),
(377, 32, 'Kuresoi', NULL, NULL, '2026-12-11 16:06:25'),
(378, 32, 'Dundori', NULL, NULL, '2026-12-11 16:06:25'),
(379, 32, 'Salgaa', NULL, NULL, '2026-12-11 16:06:25'),
(380, 32, 'Kabarak', NULL, NULL, '2026-12-11 16:06:25'),
(381, 33, 'Kilgoris', NULL, NULL, '2026-12-11 16:06:25'),
(382, 33, 'Ololulunga', NULL, NULL, '2026-12-11 16:06:25'),
(383, 33, 'Suswa', NULL, NULL, '2026-12-11 16:06:25'),
(384, 33, 'Ntulele', NULL, NULL, '2026-12-11 16:06:25'),
(385, 33, 'Mulot', NULL, NULL, '2026-12-11 16:06:25'),
(386, 33, 'Lolgorian', NULL, NULL, '2026-12-11 16:06:25'),
(387, 33, 'Emurua Dikirr', NULL, NULL, '2026-12-11 16:06:25'),
(388, 33, 'Nairagie Enkare', NULL, NULL, '2026-12-11 16:06:25'),
(389, 33, 'Ewaso Ngiro', NULL, NULL, '2026-12-11 16:06:25'),
(390, 33, 'Mara Rianta', NULL, NULL, '2026-12-11 16:06:25'),
(391, 34, 'Ngong', NULL, NULL, '2026-12-11 16:06:25'),
(392, 34, 'Kitengela', NULL, NULL, '2026-12-11 16:06:25'),
(393, 34, 'Ongata Rongai', NULL, NULL, '2026-12-11 16:06:25'),
(394, 34, 'Kiserian', NULL, NULL, '2026-12-11 16:06:25'),
(395, 34, 'Isinya', NULL, NULL, '2026-12-11 16:06:25'),
(396, 34, 'Namanga', NULL, NULL, '2026-12-11 16:06:25'),
(397, 34, 'Ilbisil', NULL, NULL, '2026-12-11 16:06:25'),
(398, 34, 'Loitokitok', NULL, NULL, '2026-12-11 16:06:25'),
(399, 34, 'Mashuru', NULL, NULL, '2026-12-11 16:06:25'),
(400, 34, 'Rombo', NULL, NULL, '2026-12-11 16:06:25'),
(401, 34, 'Magadi', NULL, NULL, '2026-12-11 16:06:25'),
(402, 34, 'Kimana', NULL, NULL, '2026-12-11 16:06:25'),
(403, 35, 'Litein', NULL, NULL, '2026-12-11 16:06:25'),
(404, 35, 'Londiani', NULL, NULL, '2026-12-11 16:06:25'),
(405, 35, 'Kipkelion', NULL, NULL, '2026-12-11 16:06:25'),
(406, 35, 'Kedowa', NULL, NULL, '2026-12-11 16:06:25'),
(407, 35, 'Kabianga', NULL, NULL, '2026-12-11 16:06:25'),
(408, 35, 'Fort Ternan', NULL, NULL, '2026-12-11 16:06:25'),
(409, 35, 'Kapkatet', NULL, NULL, '2026-12-11 16:06:25'),
(410, 35, 'Sosiot', NULL, NULL, '2026-12-11 16:06:25'),
(411, 35, 'Kiptere', NULL, NULL, '2026-12-11 16:06:25'),
(412, 35, 'Ainamoi', NULL, NULL, '2026-12-11 16:06:25'),
(413, 36, 'Sotik', NULL, NULL, '2026-12-11 16:06:25'),
(414, 36, 'Longisa', NULL, NULL, '2026-12-11 16:06:25'),
(415, 36, 'Chebunyo', NULL, NULL, '2026-12-11 16:06:25'),
(416, 36, 'Kaplong', NULL, NULL, '2026-12-11 16:06:25'),
(417, 36, 'Mogogosiek', NULL, NULL, '2026-12-11 16:06:25'),
(418, 36, 'Tenwek', NULL, NULL, '2026-12-11 16:06:25'),
(419, 36, 'Chepalungu', NULL, NULL, '2026-12-11 16:06:25'),
(420, 37, 'Mumias', NULL, NULL, '2026-12-11 16:06:25'),
(421, 37, 'Butere', NULL, NULL, '2026-12-11 16:06:25'),
(422, 37, 'Shinyalu', NULL, NULL, '2026-12-11 16:06:25'),
(423, 37, 'Shisiru', NULL, NULL, '2026-12-11 16:06:25'),
(424, 37, 'Lugari', NULL, NULL, '2026-12-11 16:06:25'),
(425, 37, 'Malava', NULL, NULL, '2026-12-11 16:06:25'),
(426, 37, 'Navakholo', NULL, NULL, '2026-12-11 16:06:25'),
(427, 37, 'Khayega', NULL, NULL, '2026-12-11 16:06:25'),
(428, 37, 'Ikolomani', NULL, NULL, '2026-12-11 16:06:25'),
(429, 37, 'Lirhanda', NULL, NULL, '2026-12-11 16:06:25'),
(430, 37, 'Kakamega', NULL, NULL, '2026-12-11 16:06:25'),
(431, 38, 'Luanda', NULL, NULL, '2026-12-11 16:06:25'),
(432, 38, 'Chavakali', NULL, NULL, '2026-12-11 16:06:25'),
(433, 38, 'Majengo', NULL, NULL, '2026-12-11 16:06:25'),
(434, 38, 'Kaimosi', NULL, NULL, '2026-12-11 16:06:25'),
(435, 38, 'Hamisi', NULL, NULL, '2026-12-11 16:06:25'),
(436, 38, 'Serem', NULL, NULL, '2026-12-11 16:06:25'),
(437, 38, 'Gambogi', NULL, NULL, '2026-12-11 16:06:25'),
(438, 38, 'Ebuyangu', NULL, NULL, '2026-12-11 16:06:25'),
(439, 39, 'Webuye', NULL, NULL, '2026-12-11 16:06:25'),
(440, 39, 'Kimilili', NULL, NULL, '2026-12-11 16:06:25'),
(441, 39, 'Chwele', NULL, NULL, '2026-12-11 16:06:25'),
(442, 39, 'Sirisia', NULL, NULL, '2026-12-11 16:06:25'),
(443, 39, 'Malakisi', NULL, NULL, '2026-12-11 16:06:25'),
(444, 39, 'Kanduyi', NULL, NULL, '2026-12-11 16:06:25'),
(445, 39, 'Tongaren', NULL, NULL, '2026-12-11 16:06:25'),
(446, 39, 'Bumula', NULL, NULL, '2026-12-11 16:06:25'),
(447, 39, 'Naitiri', NULL, NULL, '2026-12-11 16:06:25'),
(448, 39, 'Mihuu', NULL, NULL, '2026-12-11 16:06:25'),
(449, 39, 'Misikhu', NULL, NULL, '2026-12-11 16:06:25'),
(450, 40, 'Malaba', NULL, NULL, '2026-12-11 16:06:25'),
(451, 40, 'Nambale', NULL, NULL, '2026-12-11 16:06:25'),
(452, 40, 'Port Victoria', NULL, NULL, '2026-12-11 16:06:25'),
(453, 40, 'Funyula', NULL, NULL, '2026-12-11 16:06:25'),
(454, 40, 'Butula', NULL, NULL, '2026-12-11 16:06:25'),
(455, 40, 'Bumala', NULL, NULL, '2026-12-11 16:06:25'),
(456, 40, 'Amukura', NULL, NULL, '2026-12-11 16:06:25'),
(457, 40, 'Budalangi', NULL, NULL, '2026-12-11 16:06:25'),
(458, 40, 'Matayos', NULL, NULL, '2026-12-11 16:06:25'),
(459, 40, 'Sio Port', NULL, NULL, '2026-12-11 16:06:25'),
(460, 41, 'Bondo', NULL, NULL, '2026-12-11 16:06:25'),
(461, 41, 'Ugunja', NULL, NULL, '2026-12-11 16:06:25'),
(462, 41, 'Yala', NULL, NULL, '2026-12-11 16:06:25'),
(463, 41, 'Usenge', NULL, NULL, '2026-12-11 16:06:25'),
(464, 41, 'Ndori', NULL, NULL, '2026-12-11 16:06:25'),
(465, 41, 'Siaya', NULL, NULL, '2026-12-11 16:06:25'),
(466, 41, 'Aram', NULL, NULL, '2026-12-11 16:06:25'),
(467, 41, 'Akala', NULL, NULL, '2026-12-11 16:06:25'),
(468, 41, 'Rarieda', NULL, NULL, '2026-12-11 16:06:25'),
(469, 41, 'Wagai', NULL, NULL, '2026-12-11 16:06:25'),
(470, 42, 'Ahero', NULL, NULL, '2026-12-11 16:06:25'),
(471, 42, 'Muhoroni', NULL, NULL, '2026-12-11 16:06:25'),
(472, 42, 'Awasi', NULL, NULL, '2026-12-11 16:06:25'),
(473, 42, 'Maseno', NULL, NULL, '2026-12-11 16:06:25'),
(474, 42, 'Kombewa', NULL, NULL, '2026-12-11 16:06:25'),
(475, 42, 'Chemelil', NULL, NULL, '2026-12-11 16:06:25'),
(476, 42, 'Katito', NULL, NULL, '2026-12-11 16:06:25'),
(477, 42, 'Pap Onditi', NULL, NULL, '2026-12-11 16:06:25'),
(478, 42, 'Kisian', NULL, NULL, '2026-12-11 16:06:25'),
(479, 42, 'Miwani', NULL, NULL, '2026-12-11 16:06:25'),
(480, 43, 'Oyugis', NULL, NULL, '2026-12-11 16:06:25'),
(481, 43, 'Kendu Bay', NULL, NULL, '2026-12-11 16:06:25'),
(482, 43, 'Mbita', NULL, NULL, '2026-12-11 16:06:25'),
(483, 43, 'Ndhiwa', NULL, NULL, '2026-12-11 16:06:25'),
(484, 43, 'Rodi Kopany', NULL, NULL, '2026-12-11 16:06:25'),
(485, 43, 'Sindo', NULL, NULL, '2026-12-11 16:06:25'),
(486, 43, 'Kosele', NULL, NULL, '2026-12-11 16:06:25'),
(487, 43, 'Lambwe', NULL, NULL, '2026-12-11 16:06:25'),
(488, 43, 'Rangwe', NULL, NULL, '2026-12-11 16:06:25'),
(489, 43, 'Suba', NULL, NULL, '2026-12-11 16:06:25'),
(490, 44, 'Awendo', NULL, NULL, '2026-12-11 16:06:25'),
(491, 44, 'Rongo', NULL, NULL, '2026-12-11 16:06:25'),
(492, 44, 'Kehancha', NULL, NULL, '2026-12-11 16:06:25'),
(493, 44, 'Isebania', NULL, NULL, '2026-12-11 16:06:25'),
(494, 44, 'Macalder', NULL, NULL, '2026-12-11 16:06:25'),
(495, 44, 'Sori', NULL, NULL, '2026-12-11 16:06:25'),
(496, 44, 'Uriri', NULL, NULL, '2026-12-11 16:06:25'),
(497, 44, 'Muhuru Bay', NULL, NULL, '2026-12-11 16:06:25'),
(498, 44, 'Nyatike', NULL, NULL, '2026-12-11 16:06:25'),
(499, 45, 'Ogembo', NULL, NULL, '2026-12-11 16:06:25'),
(500, 45, 'Suneka', NULL, NULL, '2026-12-11 16:06:25'),
(501, 45, 'Nyamache', NULL, NULL, '2026-12-11 16:06:25'),
(502, 45, 'Marani', NULL, NULL, '2026-12-11 16:06:25'),
(503, 45, 'Tabaka', NULL, NULL, '2026-12-11 16:06:25'),
(504, 45, 'Kenyenya', NULL, NULL, '2026-12-11 16:06:25'),
(505, 45, 'Mosocho', NULL, NULL, '2026-12-11 16:06:25'),
(506, 45, 'Masimba', NULL, NULL, '2026-12-11 16:06:25'),
(507, 45, 'Etago', NULL, NULL, '2026-12-11 16:06:25'),
(508, 46, 'Keroka', NULL, NULL, '2026-12-11 16:06:25'),
(509, 46, 'Nyansiongo', NULL, NULL, '2026-12-11 16:06:25'),
(510, 46, 'Ekerenyo', NULL, NULL, '2026-12-11 16:06:25'),
(511, 46, 'Magombo', NULL, NULL, '2026-12-11 16:06:25'),
(512, 46, 'Manga', NULL, NULL, '2026-12-11 16:06:25'),
(513, 46, 'Nyamaiya', NULL, NULL, '2026-12-11 16:06:25'),
(514, 46, 'Gesima', NULL, NULL, '2026-12-11 16:06:25'),
(515, 46, 'Miruka', NULL, NULL, '2026-12-11 16:06:25'),
(516, 47, 'Westlands', NULL, NULL, '2026-12-11 16:06:25'),
(517, 47, 'Kilimani', NULL, NULL, '2026-12-11 16:06:25'),
(518, 47, 'Lavington', NULL, NULL, '2026-12-11 16:06:25'),
(519, 47, 'Karen', NULL, NULL, '2026-12-11 16:06:25'),
(520, 47, 'Lang\'ata', NULL, NULL, '2026-12-11 16:06:25'),
(521, 47, 'Kibera', NULL, NULL, '2026-12-11 16:06:25'),
(522, 47, 'South B', NULL, NULL, '2026-12-11 16:06:25'),
(523, 47, 'South C', NULL, NULL, '2026-12-11 16:06:25'),
(524, 47, 'Donholm', NULL, NULL, '2026-12-11 16:06:25'),
(525, 47, 'Buruburu', NULL, NULL, '2026-12-11 16:06:25'),
(526, 47, 'Kasarani', NULL, NULL, '2026-12-11 16:06:25'),
(527, 47, 'Roysambu', NULL, NULL, '2026-12-11 16:06:25'),
(528, 47, 'Kahawa', NULL, NULL, '2026-12-11 16:06:25'),
(529, 47, 'Githurai', NULL, NULL, '2026-12-11 16:06:25'),
(530, 47, 'Runda', NULL, NULL, '2026-12-11 16:06:25'),
(531, 47, 'Ruai', NULL, NULL, '2026-12-11 16:06:25'),
(532, 47, 'Umoja', NULL, NULL, '2026-12-11 16:06:25'),
(533, 47, 'Eastleigh', NULL, NULL, '2026-12-11 16:06:25'),
(534, 47, 'Industrial Area', NULL, NULL, '2026-12-11 16:06:25'),
(535, 47, 'Parklands', NULL, NULL, '2026-12-11 16:06:25'),
(536, 47, 'Dagoretti', NULL, NULL, '2026-12-11 16:06:25');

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
(7, 'Humphrey', 'Waihenya', 'motorolastorekenya@gmail.com', NULL, '+254 720 671 261', '$2y$12$dOMs475upcxKL0nw0B/Sb.E9XEKGqjrAme9NBrmHajHYzlJKkxrdW', NULL, 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-11-17 11:10:54', '2026-12-04 08:53:46', NULL),
(11, 'Dana', 'Katisya', 'danakatisya@gmail.com', '109814758920945591713', NULL, NULL, '2026-12-17 14:56:57', 'active', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-12-17 14:56:57', '2026-12-17 14:56:57', NULL);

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
(15, 7, 1, '2026-12-04 08:53:46'),
(16, 11, 3, '2026-12-17 14:56:57');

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
(3702, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'http://localhost/glowgirlskincare', 'http://localhost/glowgirlskincare/product/collagen-night-wrapping-mask', 'aR2lbJ682ZIUskofGkikxAQRH4fH8I7tDAItMOoh', 2, NULL, '2026-12-10 17:17:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3703, '102.210.40.66', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 15:27:38', NULL, NULL, NULL, NULL, NULL, NULL),
(3704, '102.210.40.66', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/categories/body-care', 'https://glowgirlskincare.co.ke/', 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 15:27:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3705, '102.210.40.66', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/categories/best-sellers', 'https://glowgirlskincare.co.ke/', 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 15:27:49', NULL, NULL, NULL, NULL, NULL, NULL),
(3706, '102.210.40.66', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/product/smooth-collagen-diamond-brightening-soap-with-collagen-natural-extracts', 'https://glowgirlskincare.co.ke/categories/best-sellers', 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 15:37:22', NULL, NULL, NULL, NULL, NULL, NULL),
(3707, '41.80.118.145', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 16:14:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3708, '41.80.118.145', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 16:15:12', NULL, NULL, NULL, NULL, NULL, NULL),
(3709, '41.80.118.145', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'MwbQvZTnDswZEeXVCwGRnzx0T84W0un12a8pn2Yg', NULL, NULL, '2026-12-16 16:15:42', NULL, NULL, NULL, NULL, NULL, NULL),
(3710, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/products', 'https://glowgirlskincare.co.ke/', 'DPTEg2rNSitgL5zDsMcgpm7rkJ8RczpjoJZuCk8r', NULL, NULL, '2026-12-16 17:12:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3711, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/products', 'DPTEg2rNSitgL5zDsMcgpm7rkJ8RczpjoJZuCk8r', NULL, NULL, '2026-12-16 17:12:23', NULL, NULL, NULL, NULL, NULL, NULL),
(3712, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/manage/products/all/192/edit', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:19:16', NULL, NULL, NULL, NULL, NULL, NULL),
(3713, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'https://glowgirlskincare.co.ke/', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:19:33', NULL, NULL, NULL, NULL, NULL, NULL),
(3714, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/promotional-offers', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:19:49', NULL, NULL, NULL, NULL, NULL, NULL),
(3715, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'https://glowgirlskincare.co.ke/promotional-offers', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:23:16', NULL, NULL, NULL, NULL, NULL, NULL),
(3716, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:24:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3717, '196.96.215.165', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', 'mCd22PibsBiCFiyI1SW70vy404J0Z2ORE5NxO4Ph', 2, NULL, '2026-12-16 17:26:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3718, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/products', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:32:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3719, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', 'https://glowgirlskincare.co.ke/products', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:32:54', NULL, NULL, NULL, NULL, NULL, NULL),
(3720, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:32:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3721, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:33:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3722, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:33:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3723, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/cart', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:33:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3724, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/royal-secret-tinted-sunscreen-spf-50-pa-with-niacinamide-vitamin-e-50ml', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:34:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3725, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/royal-secret-tinted-sunscreen-spf-50-pa-with-niacinamide-vitamin-e-50ml', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:34:22', NULL, NULL, NULL, NULL, NULL, NULL),
(3726, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/glow-girl-collagen-face-essence-cream-50ml', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:34:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3727, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/glow-girl-collagen-face-essence-cream-50ml', 'https://www.google.com/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:35:29', NULL, NULL, NULL, NULL, NULL, NULL),
(3728, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/glow-girl-collagen-face-essence-cream-50ml', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:37:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3729, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:37:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3730, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:37:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3731, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/glow-plus-face-cream-spf-50-for-glowing-and-extra-whitening-50g', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:39:29', NULL, NULL, NULL, NULL, NULL, NULL),
(3732, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/koec-collagen-repair-serum', 'https://glowgirlskincare.co.ke/product/glow-plus-face-cream-spf-50-for-glowing-and-extra-whitening-50g', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:39:45', NULL, NULL, NULL, NULL, NULL, NULL),
(3733, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/koec-collagen-repair-serum', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:39:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3734, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/la-purrona-sun-protection-spf-50-pa-high-uv-protection-all-day-sun-shield-50ml', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:41:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3735, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/la-purrona-sun-protection-spf-50-pa-high-uv-protection-all-day-sun-shield-50ml', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:42:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3736, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/ryn-essence-vitamin-e-jelly-oil', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:42:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3737, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/ryn-essence-vitamin-e-jelly-oil', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:42:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3738, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/promotional-offers', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:43:35', NULL, NULL, NULL, NULL, NULL, NULL),
(3739, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'https://glowgirlskincare.co.ke/promotional-offers', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:43:41', NULL, NULL, NULL, NULL, NULL, NULL),
(3740, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/manjano-body-wash', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:44:29', NULL, NULL, NULL, NULL, NULL, NULL),
(3741, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/glow-plus-spf-50-face-cream', 'https://glowgirlskincare.co.ke/', 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:48:16', NULL, NULL, NULL, NULL, NULL, NULL),
(3742, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'vtvbgY68IOTXIQEJqELqC0mdecb9Ipa4AwjtBMBn', NULL, NULL, '2026-12-17 08:49:00', NULL, NULL, NULL, NULL, NULL, NULL),
(3743, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/glow-plus-spf-50-face-cream', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 08:52:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3744, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/glow-plus-spf-50-face-cream', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 09:08:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3745, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/glow-plus-spf-50-face-cream', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:47:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3746, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/ryn-essence-perfect-sunscreen-spf-50-uvauvb-high-protection-50ml-170-oz', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:48:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3747, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/ryn-essence-perfect-sunscreen-spf-50-uvauvb-high-protection-50ml-170-oz', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:48:30', NULL, NULL, NULL, NULL, NULL, NULL),
(3748, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:49:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3749, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/categories/trending-on-social', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3750, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/products', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3751, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', 'https://glowgirlskincare.co.ke/products', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3752, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/body-care', 'https://glowgirlskincare.co.ke/product/wix-pop-handcream', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:34', NULL, NULL, NULL, NULL, NULL, NULL),
(3753, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/eye-care', 'https://glowgirlskincare.co.ke/categories/body-care', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3754, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/koec-retinol-firming-eye-cream', 'https://glowgirlskincare.co.ke/categories/eye-care', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:50:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3755, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/koec-collagen-repair-serum', 'https://glowgirlskincare.co.ke/product/koec-retinol-firming-eye-cream', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:51:13', NULL, NULL, NULL, NULL, NULL, NULL),
(3756, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/koec-collagen-repair-serum', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:51:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3757, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:51:34', NULL, NULL, NULL, NULL, NULL, NULL),
(3758, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/account/wishlist', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:51:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3759, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/products', 'https://glowgirlskincare.co.ke/account/wishlist', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:51:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3760, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/manage/dashboard', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:52:33', NULL, NULL, NULL, NULL, NULL, NULL),
(3761, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/manage/products/all', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:54:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3762, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/account/dashboard', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:55:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3763, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/account/dashboard', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:55:09', NULL, NULL, NULL, NULL, NULL, NULL),
(3764, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/vita-b3-face-serum', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:55:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3765, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/vita-b3-face-serum', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:05', NULL, NULL, NULL, NULL, NULL, NULL),
(3766, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/best-sellers', 'https://glowgirlskincare.co.ke/', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3767, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/vivida-sunscreen-spray-spf-50-pa-brighten-skin-100ml-352-fl-oz', 'https://glowgirlskincare.co.ke/categories/best-sellers', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:21', NULL, NULL, NULL, NULL, NULL, NULL),
(3768, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/product/vivida-sunscreen-spray-spf-50-pa-brighten-skin-100ml-352-fl-oz', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:37', NULL, NULL, NULL, NULL, NULL, NULL),
(3769, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/checkout', 'https://glowgirlskincare.co.ke/cart', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:40', NULL, NULL, NULL, NULL, NULL, NULL),
(3770, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/checkout/locations?county_id=47', 'https://glowgirlskincare.co.ke/checkout', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:41', NULL, NULL, NULL, NULL, NULL, NULL),
(3771, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/checkout/locations?county_id=5', 'https://glowgirlskincare.co.ke/checkout', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:47', NULL, NULL, NULL, NULL, NULL, NULL),
(3772, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/checkout/payment', 'https://glowgirlskincare.co.ke/checkout', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:51', NULL, NULL, NULL, NULL, NULL, NULL),
(3773, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/checkout/payment', '7eWPn15aD9LJTTV3ptryn4WJSykOzncUTynaitrS', 2, NULL, '2026-12-17 10:56:59', NULL, NULL, NULL, NULL, NULL, NULL),
(3774, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:05:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3775, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-oil', 'https://glowgirlskincare.co.ke/', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:06:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3776, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-oil', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:07:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3777, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'https://glowgirlskincare.co.ke/', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:08:10', NULL, NULL, NULL, NULL, NULL, NULL),
(3778, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'https://glowgirlskincare.co.ke/', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:08:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3779, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:09:46', NULL, NULL, NULL, NULL, NULL, NULL),
(3780, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'https://glowgirlskincare.co.ke/', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:09:54', NULL, NULL, NULL, NULL, NULL, NULL),
(3781, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/privacy-policy', 'https://glowgirlskincare.co.ke/categories/trending-on-social', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:10:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3782, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/faq', 'https://glowgirlskincare.co.ke/privacy-policy', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:10:38', NULL, NULL, NULL, NULL, NULL, NULL),
(3783, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/privacy-policy', 'https://glowgirlskincare.co.ke/faq', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:11:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3784, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/privacy-policy', 'AFceP8h7XRGfumgsFYkDGswCrHZ8kgKn7nqwT1ej', NULL, NULL, '2026-12-17 12:11:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3785, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', NULL, 'p9rT47SiXtelrT8yk7JpgM9VzvXOloEotEFvuh0Z', NULL, NULL, '2026-12-17 13:51:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3786, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/login', 'https://glowgirlskincare.co.ke/', 'p9rT47SiXtelrT8yk7JpgM9VzvXOloEotEFvuh0Z', NULL, NULL, '2026-12-17 13:52:10', NULL, NULL, NULL, NULL, NULL, NULL),
(3787, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/login', 'p9rT47SiXtelrT8yk7JpgM9VzvXOloEotEFvuh0Z', NULL, NULL, '2026-12-17 14:52:24', NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `su_visitors_logs` (`id`, `ip_address`, `user_agent`, `visited_url`, `referrer_url`, `session_id`, `user_id`, `country`, `visit_time`, `latitude`, `longitude`, `county_id`, `town_id`, `location_source`, `country_override`) VALUES
(3788, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/dela-pure-glow-whitening-serum', 'https://glowgirlskincare.co.ke/', 'p9rT47SiXtelrT8yk7JpgM9VzvXOloEotEFvuh0Z', NULL, NULL, '2026-12-17 14:52:45', NULL, NULL, NULL, NULL, NULL, NULL),
(3789, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 08:46:44', NULL, NULL, NULL, NULL, NULL, NULL),
(3790, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 08:46:50', NULL, NULL, NULL, NULL, NULL, NULL),
(3791, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/product/glow-girl-collagen-face-essence-cream-50ml', 'https://glowgirlskincare.co.ke/', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 08:46:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3792, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/product/glow-girl-collagen-face-essence-cream-50ml', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 08:48:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3793, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/pure-glow-maximum-strength-beauty-milk', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 08:57:18', NULL, NULL, NULL, NULL, NULL, NULL),
(3794, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/pure-glow-maximum-strength-beauty-milk', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 08:57:27', NULL, NULL, NULL, NULL, NULL, NULL),
(3795, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/royal-secret-lightening-shower-gel', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 08:59:58', NULL, NULL, NULL, NULL, NULL, NULL),
(3796, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/cart', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:00:11', NULL, NULL, NULL, NULL, NULL, NULL),
(3797, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/product/vivida-body-cream', 'https://glowgirlskincare.co.ke/', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:00:18', NULL, NULL, NULL, NULL, NULL, NULL),
(3798, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/product/vivida-body-cream', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:00:57', NULL, NULL, NULL, NULL, NULL, NULL),
(3799, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/cart', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:01:05', NULL, NULL, NULL, NULL, NULL, NULL),
(3800, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/cart', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:01:15', NULL, NULL, NULL, NULL, NULL, NULL),
(3801, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke/cart', 'https://glowgirlskincare.co.ke/', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:01:17', NULL, NULL, NULL, NULL, NULL, NULL),
(3802, '102.204.12.74', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Mobile Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/cart', 'WdJ5zyUhDCrTQiVqiJaC4QOI2Z9cIeWw9fNn6XpH', NULL, NULL, '2026-12-18 09:01:20', NULL, NULL, NULL, NULL, NULL, NULL),
(3803, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/eye-care', 'https://glowgirlskincare.co.ke/product/royal-secret-lightening-shower-gel', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:17:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3804, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/body-care', 'https://glowgirlskincare.co.ke/categories/eye-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:17:09', NULL, NULL, NULL, NULL, NULL, NULL),
(3805, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/pure-glow-maximum-strength-beauty-milk', 'https://glowgirlskincare.co.ke/categories/body-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:18:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3806, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/speed-glow-effective-whitening-body-cream', 'https://glowgirlskincare.co.ke/product/pure-glow-maximum-strength-beauty-milk', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:19:05', NULL, NULL, NULL, NULL, NULL, NULL),
(3807, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/body-care', 'https://glowgirlskincare.co.ke/product/speed-glow-effective-whitening-body-cream', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:20:24', NULL, NULL, NULL, NULL, NULL, NULL),
(3808, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/categories/body-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:20:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3809, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/products', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:21:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3810, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/products', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:22:00', NULL, NULL, NULL, NULL, NULL, NULL),
(3811, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:26:39', NULL, NULL, NULL, NULL, NULL, NULL),
(3812, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/pearl-essence-soap-skin-silk-whitening-and-nourish-series', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:28:54', NULL, NULL, NULL, NULL, NULL, NULL),
(3813, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/nax-anti-acne-soap', 'https://glowgirlskincare.co.ke/product/pearl-essence-soap-skin-silk-whitening-and-nourish-series', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:29:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3814, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/manjano-soap-enriched-with-turmeric-anti-dark-spots-anti-aging', 'https://glowgirlskincare.co.ke/product/nax-anti-acne-soap', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:29:14', NULL, NULL, NULL, NULL, NULL, NULL),
(3815, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/nax-anti-acne-soap', 'https://glowgirlskincare.co.ke/product/manjano-soap-enriched-with-turmeric-anti-dark-spots-anti-aging', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:53:05', NULL, NULL, NULL, NULL, NULL, NULL),
(3816, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/best-sellers', 'https://glowgirlskincare.co.ke/product/nax-anti-acne-soap', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:53:18', NULL, NULL, NULL, NULL, NULL, NULL),
(3817, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/body-care', 'https://glowgirlskincare.co.ke/categories/best-sellers', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:53:31', NULL, NULL, NULL, NULL, NULL, NULL),
(3818, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/eye-care', 'https://glowgirlskincare.co.ke/categories/body-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:53:36', NULL, NULL, NULL, NULL, NULL, NULL),
(3819, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/categories/face-care', 'https://glowgirlskincare.co.ke/categories/eye-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 09:53:41', NULL, NULL, NULL, NULL, NULL, NULL),
(3820, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/categories/face-care', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:00:28', NULL, NULL, NULL, NULL, NULL, NULL),
(3821, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-brightening-lotion', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:08:08', NULL, NULL, NULL, NULL, NULL, NULL),
(3822, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-brightening-lotion', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:08:55', NULL, NULL, NULL, NULL, NULL, NULL),
(3823, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:10:06', NULL, NULL, NULL, NULL, NULL, NULL),
(3824, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:13:03', NULL, NULL, NULL, NULL, NULL, NULL),
(3825, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/wix-natural-essence-bamboo-charcoal-soap-cleaning-and-moisturizing-3-x-100g', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:13:19', NULL, NULL, NULL, NULL, NULL, NULL),
(3826, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/wix-natural-essence-bamboo-charcoal-soap-cleaning-and-moisturizing-3-x-100g', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:13:37', NULL, NULL, NULL, NULL, NULL, NULL),
(3827, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/about', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:13:48', NULL, NULL, NULL, NULL, NULL, NULL),
(3828, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/about', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:14:04', NULL, NULL, NULL, NULL, NULL, NULL),
(3829, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-oil', 'https://glowgirlskincare.co.ke/', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:15:53', NULL, NULL, NULL, NULL, NULL, NULL),
(3830, '102.204.12.74', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'https://glowgirlskincare.co.ke', 'https://glowgirlskincare.co.ke/product/vivida-extra-glow-oil', 'FHjUYJ7oGW24L7WECFW6FvpQWzvJaX1rU7EvkCff', NULL, NULL, '2026-12-18 10:16:09', NULL, NULL, NULL, NULL, NULL, NULL);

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
-- Indexes for table `su_blog_posts`
--
ALTER TABLE `su_blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `su_blog_tags`
--
ALTER TABLE `su_blog_tags`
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
-- Indexes for table `su_post_tag`
--
ALTER TABLE `su_post_tag`
  ADD PRIMARY KEY (`post_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `su_abandoned_cart_logs`
--
ALTER TABLE `su_abandoned_cart_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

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
-- AUTO_INCREMENT for table `su_blog_posts`
--
ALTER TABLE `su_blog_posts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `su_blog_tags`
--
ALTER TABLE `su_blog_tags`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_brands`
--
ALTER TABLE `su_brands`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `su_carts`
--
ALTER TABLE `su_carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `su_cart_items`
--
ALTER TABLE `su_cart_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1094;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `su_order_items`
--
ALTER TABLE `su_order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `su_order_loyalty`
--
ALTER TABLE `su_order_loyalty`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_order_returns`
--
ALTER TABLE `su_order_returns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `su_order_status_history`
--
ALTER TABLE `su_order_status_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `su_pages`
--
ALTER TABLE `su_pages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `su_payments`
--
ALTER TABLE `su_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=247;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `su_tax_settings`
--
ALTER TABLE `su_tax_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `su_towns`
--
ALTER TABLE `su_towns`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=537;

--
-- AUTO_INCREMENT for table `su_two_factor_authentications`
--
ALTER TABLE `su_two_factor_authentications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_users`
--
ALTER TABLE `su_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `su_visitors_logs`
--
ALTER TABLE `su_visitors_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3831;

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
-- Constraints for table `su_blog_posts`
--
ALTER TABLE `su_blog_posts`
  ADD CONSTRAINT `fk_blog_posts_author` FOREIGN KEY (`author_id`) REFERENCES `su_users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_blog_posts_category` FOREIGN KEY (`category_id`) REFERENCES `su_blog_categories` (`id`) ON DELETE SET NULL;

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

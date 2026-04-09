-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th4 09, 2026 lúc 10:27 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `website_wood`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cart`
--

CREATE TABLE `cart` (
  `id` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `created_at`, `updated_at`) VALUES
('jyrm7OFR5W3C8UJPMDnH', 3, '2026-04-05 20:56:03', '2026-04-05 20:56:03'),
('yrgTyfm3ckdTGHhNOCbE', 2, '2026-04-09 21:00:47', '2026-04-09 21:00:47');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cart_items`
--

CREATE TABLE `cart_items` (
  `id` varchar(20) NOT NULL,
  `cart_id` varchar(20) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(15,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`, `price`, `created_at`) VALUES
('wzvEZZmWZMqciS3Atef3', 'yrgTyfm3ckdTGHhNOCbE', '02', 1, 1800000.00, '2026-04-09 21:00:47');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount`
--

CREATE TABLE `discount` (
  `id` varchar(20) NOT NULL,
  `tenKM` varchar(100) DEFAULT NULL,
  `loaiKM` enum('percent','flat_money') DEFAULT 'percent',
  `giaTri` decimal(10,2) DEFAULT NULL,
  `total_uses` int(11) DEFAULT 0,
  `used_count` int(11) DEFAULT 0,
  `per_user_limit` int(11) DEFAULT 1,
  `ngayBatDau` date DEFAULT NULL,
  `ngayKetThuc` date DEFAULT NULL,
  `trangThai` enum('active','expired') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `discount`
--

INSERT INTO `discount` (`id`, `tenKM`, `loaiKM`, `giaTri`, `total_uses`, `used_count`, `per_user_limit`, `ngayBatDau`, `ngayKetThuc`, `trangThai`) VALUES
('M001', 'Giảm giá sốc', 'percent', 50.00, -1, 0, 5, '2025-01-01', '2025-09-12', 'active');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount_categories`
--

CREATE TABLE `discount_categories` (
  `id` int(11) NOT NULL,
  `discount_id` varchar(20) NOT NULL,
  `category_id` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount_products`
--

CREATE TABLE `discount_products` (
  `id` int(11) NOT NULL,
  `discount_id` varchar(20) NOT NULL,
  `product_id` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount_suppliers`
--

CREATE TABLE `discount_suppliers` (
  `id` int(11) NOT NULL,
  `discount_id` varchar(20) NOT NULL,
  `supplier_id` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount_usage`
--

CREATE TABLE `discount_usage` (
  `id` int(11) NOT NULL,
  `discount_id` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `used_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','reviewing','resolved','closed') NOT NULL DEFAULT 'pending',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `feedback_categories`
--

CREATE TABLE `feedback_categories` (
  `id` int(11) NOT NULL,
  `key_name` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `feedback_categories`
--

INSERT INTO `feedback_categories` (`id`, `key_name`, `title`, `is_active`, `created_at`) VALUES
(1, 'home', 'Trang chủ', 1, '2026-04-02 18:58:03'),
(2, 'product', 'Chức năng sản phẩm', 1, '2026-04-02 18:58:03'),
(3, 'cart', 'Giỏ hàng', 1, '2026-04-02 18:58:03'),
(4, 'checkout', 'Thanh toán', 1, '2026-04-02 18:58:03'),
(5, 'order', 'Quản lý đơn hàng', 1, '2026-04-02 18:58:03'),
(6, 'user_auth', 'Đăng nhập & Đăng ký', 1, '2026-04-02 18:58:03'),
(7, 'post', 'Bài viết', 1, '2026-04-02 18:58:03'),
(8, 'other', 'Khác', 1, '2026-04-02 18:58:03');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `home_modules`
--

CREATE TABLE `home_modules` (
  `id` int(11) NOT NULL,
  `module_key` varchar(50) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `config_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config_json`)),
  `position` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `home_modules`
--

INSERT INTO `home_modules` (`id`, `module_key`, `title`, `config_json`, `position`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'mod_a5a8fdcb74d2e85c6421', 'Danh sách sản phẩm', '{\"type\":\"product_list\",\"title\":\"Danh s\\u00e1ch s\\u1ea3n ph\\u1ea9m\",\"product_ids\":[],\"mode\":\"grid\"}', 3, 1, '2026-04-02 18:39:06', '2026-04-05 19:19:17'),
(3, 'mod_b0845bda2151f657ff75', 'Danh sách bài viết', '{\"type\":\"post_list\",\"title\":\"Danh s\\u00e1ch b\\u00e0i vi\\u1ebft\",\"post_ids\":[],\"mode\":\"latest\"}', 4, 1, '2026-04-02 18:39:06', '2026-04-05 19:19:17'),
(4, 'mod_mnlq7a59ue25i2', '', '{\"type\":\"image\",\"title\":\"\",\"text\":\"\",\"image_path\":\"img\\/home\\/module_69d253075c1663.07946309_ChatGPT_Image_Apr_5__2026__07_10_46_PM.png\",\"mode\":\"contain\"}', 2, 1, '2026-04-05 19:17:46', '2026-04-05 19:19:17'),
(10, 'mod_mnlq9w7uws48lu', '', '{\"type\":\"image\",\"title\":\"\",\"text\":\"\",\"image_path\":\"img\\/home\\/module_69d25345809b77.01678059_premium_photo-1774418716342-d894804d3c9c.png\",\"mode\":\"sketch\"}', 1, 1, '2026-04-05 19:19:17', '2026-04-05 19:21:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `home_settings`
--

CREATE TABLE `home_settings` (
  `id` int(11) NOT NULL,
  `banner_path` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `featured_products` text DEFAULT NULL,
  `featured_layout` varchar(50) DEFAULT 'grid',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `home_settings`
--

INSERT INTO `home_settings` (`id`, `banner_path`, `logo_path`, `featured_products`, `featured_layout`, `updated_at`) VALUES
(1, '', '', '[]', 'grid', '2026-04-02 18:39:06');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `inventory`
--

INSERT INTO `inventory` (`id`, `product_id`, `stock`, `updated_at`) VALUES
(1, '01', 9, '2026-04-05 20:59:54'),
(2, '02', 20, '2026-04-05 20:18:38'),
(3, 'T3', 15, '2026-04-05 20:20:11'),
(4, 'T4', 5, '2026-04-05 20:20:47'),
(5, '09', 0, '2026-04-05 21:22:50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `inventory_logs`
--

CREATE TABLE `inventory_logs` (
  `id` int(11) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `change_type` enum('import','export','adjust') NOT NULL,
  `quantity` int(11) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `inventory_logs`
--

INSERT INTO `inventory_logs` (`id`, `product_id`, `change_type`, `quantity`, `note`, `created_at`) VALUES
(1, '01', 'adjust', 10, 'update product', '2026-04-05 20:09:16'),
(2, '02', 'adjust', 20, 'update product', '2026-04-05 20:18:38'),
(3, 'T3', 'adjust', 15, 'update product', '2026-04-05 20:19:33'),
(4, 'T3', 'adjust', 15, 'update product', '2026-04-05 20:20:11'),
(5, 'T4', 'adjust', 5, 'update product', '2026-04-05 20:20:47'),
(6, '01', 'export', 1, 'Order YeKXFuXkQxZ93hHlBv5z', '2026-04-05 20:59:54'),
(7, '09', 'adjust', 0, 'update product', '2026-04-05 21:22:50');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loaisp`
--

CREATE TABLE `loaisp` (
  `id` varchar(20) NOT NULL,
  `tenLoaiSP` varchar(30) NOT NULL,
  `moTaLoaiSP` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loaisp`
--

INSERT INTO `loaisp` (`id`, `tenLoaiSP`, `moTaLoaiSP`) VALUES
('01', 'Phòng Khách', 'tâm sự tình cảm'),
('02', 'Phòng Bếp', 'yyyyyyyyyyy'),
('03', 'Phòng Ngủ', 'tttttttttttttt'),
('04', 'Đồ trang trí', 'decor vui nhộn');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhacungcap`
--

CREATE TABLE `nhacungcap` (
  `id` varchar(20) NOT NULL,
  `tenNCC` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dienThoai` varchar(20) DEFAULT NULL,
  `diaChi` text DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `hopDong` text DEFAULT NULL,
  `moTa` text DEFAULT NULL,
  `trangThai` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nhacungcap`
--

INSERT INTO `nhacungcap` (`id`, `tenNCC`, `email`, `dienThoai`, `diaChi`, `website`, `hopDong`, `moTa`, `trangThai`, `created_at`) VALUES
('T1', 'Home1', 'liyik73126@7novels.com', '0912856022', 'hoangmai-hanoi-vn', 'ddd.vn', NULL, 'cụ thể', 'active', '2026-04-05 20:06:33'),
('T2', 'Home2', 'teaka6824@gmail.com', '0912856026', 'bn-ki-nv', 'dtd.vn', NULL, 'Ho to', 'active', '2026-04-05 20:12:37');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` varchar(20) NOT NULL,
  `idUser` int(11) NOT NULL,
  `maOrder` varchar(50) DEFAULT NULL,
  `tongTien` decimal(15,2) NOT NULL,
  `nguoiNhan` varchar(50) NOT NULL,
  `email` varchar(60) NOT NULL,
  `dienThoai` varchar(20) NOT NULL,
  `diaChi` text NOT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `transaction_info` varchar(10) NOT NULL DEFAULT 'pending',
  `info` enum('requesting','shipping','done','cancelled') DEFAULT 'requesting'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `idUser`, `maOrder`, `tongTien`, `nguoiNhan`, `email`, `dienThoai`, `diaChi`, `created_at`, `transaction_info`, `info`) VALUES
('YeKXFuXkQxZ93hHlBv5z', 3, 'ORD20260405155954', 14250000.00, 'xuantu', 'xuantupc6824@gmail.com', '0912856088', 'bn-vn', '2026-04-05', 'pending', 'done');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_detail`
--

CREATE TABLE `order_detail` (
  `id` varchar(20) NOT NULL,
  `idOrder` varchar(20) NOT NULL,
  `idSP` varchar(20) NOT NULL,
  `loaiSP` varchar(20) DEFAULT NULL,
  `tenSP` varchar(50) NOT NULL,
  `hinhAnh` text NOT NULL,
  `soLuong` int(11) NOT NULL,
  `gia` decimal(15,2) NOT NULL,
  `khuyenMai` int(11) NOT NULL,
  `tongTien` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `order_detail`
--

INSERT INTO `order_detail` (`id`, `idOrder`, `idSP`, `loaiSP`, `tenSP`, `hinhAnh`, `soLuong`, `gia`, `khuyenMai`, `tongTien`) VALUES
('ztY7IjmGF8T1AFuDobtu', 'YeKXFuXkQxZ93hHlBv5z', '01', '01', 'Gương', 'img/products/69d25efc531ff_wall-decor-10757.png', 1, 14250000.00, 5, 14250000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `post`
--

CREATE TABLE `post` (
  `id` varchar(20) NOT NULL,
  `tieuDe` varchar(255) NOT NULL,
  `noiDung` text NOT NULL,
  `hinhAnh` text NOT NULL,
  `ngayDang` datetime NOT NULL,
  `isPublished` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `post`
--

INSERT INTO `post` (`id`, `tieuDe`, `noiDung`, `hinhAnh`, `ngayDang`, `isPublished`) VALUES
('AGhFG2DDZPuHimtYjosa', 'Bàn ghế học tập ', 'Đa chức năng thoải mái cho người dùng', 'img/posts/69d262b4dff3e_PH186230.jpg', '2026-04-05 15:25:08', 1),
('P8FgPu1He5ITVTYOQxfb', 'Tủ bếp rạng rỡ', 'NGười dùng có thể sử dụng đa chức năng với nhu cầu ', 'img/posts/69d2628d23ce0_PH186885.jpg', '2026-04-05 15:24:29', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `purchase_order`
--

CREATE TABLE `purchase_order` (
  `id` varchar(20) NOT NULL,
  `supplier_id` varchar(20) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `expected_date` datetime DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `status` enum('draft','ordered','received','cancelled') NOT NULL DEFAULT 'draft',
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `purchase_order`
--

INSERT INTO `purchase_order` (`id`, `supplier_id`, `order_date`, `expected_date`, `total_amount`, `status`, `note`, `created_at`, `updated_at`) VALUES
('0o8DrLfPH3JhWxRpI2TZ', 'T2', '2026-04-05 20:17:14', '2025-04-07 00:00:00', 25000000.00, 'draft', 'ttttttttt', '2026-04-05 20:17:14', '2026-04-05 20:17:14'),
('4iltxfbOkrcuw0WdaV1D', 'T2', '2026-04-05 20:12:37', '2025-05-12 00:00:00', 15000000.00, 'draft', 'mixi', '2026-04-05 20:12:37', '2026-04-05 20:12:50'),
('fJV0xzHbRJCXEDVMG4tn', 'T1', '2026-04-05 21:21:26', '2025-01-12 00:00:00', 500000.00, 'draft', 'eeeeeeeeee', '2026-04-05 21:21:26', '2026-04-05 21:21:35'),
('NHQyfWxGBZj3AEwtpqyd', 'T1', '2026-04-05 20:15:15', '2025-04-03 00:00:00', 80000000.00, 'draft', '111', '2026-04-05 20:15:15', '2026-04-05 20:15:15'),
('ORliWlo26a2Tcgd2BAAC', 'T1', '2026-04-05 21:19:49', '2025-01-01 00:00:00', 1000000.00, 'draft', 'eeeee', '2026-04-05 21:19:49', '2026-04-05 21:21:38'),
('rd6ezEIzUXtc7twaTdiw', 'T1', '2026-04-05 20:06:33', '2025-01-02 00:00:00', 100000000.00, 'draft', 'meta', '2026-04-05 20:06:33', '2026-04-05 20:12:52');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` int(11) NOT NULL,
  `purchase_order_id` varchar(20) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `quantity` int(11) NOT NULL,
  `cost_price` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `quantity`, `cost_price`, `subtotal`) VALUES
(1, 'rd6ezEIzUXtc7twaTdiw', '01', 10, 10000000.00, 100000000.00),
(2, '4iltxfbOkrcuw0WdaV1D', '02', 15, 1000000.00, 15000000.00),
(3, 'NHQyfWxGBZj3AEwtpqyd', 'T3', 20, 4000000.00, 80000000.00),
(4, '0o8DrLfPH3JhWxRpI2TZ', 'T4', 5, 5000000.00, 25000000.00),
(5, 'ORliWlo26a2Tcgd2BAAC', 'T3', 1, 1000000.00, 1000000.00),
(6, 'fJV0xzHbRJCXEDVMG4tn', '09', 1, 500000.00, 500000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ratings`
--

CREATE TABLE `ratings` (
  `id` varchar(50) NOT NULL,
  `product_id` varchar(20) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `verified_purchase` tinyint(1) NOT NULL DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `ratings`
--

INSERT INTO `ratings` (`id`, `product_id`, `user_id`, `rating`, `title`, `comment`, `is_visible`, `verified_purchase`, `ip_address`, `created_at`) VALUES
('r17753974683477', '02', 3, 4, 'Giá tốt', 'GGGGGGGGGhhh', 1, 0, '::1', '2026-04-05 20:57:48');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rating_images`
--

CREATE TABLE `rating_images` (
  `id` int(11) NOT NULL,
  `rating_id` varchar(50) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sp`
--

CREATE TABLE `sp` (
  `idLoaiSP` varchar(20) NOT NULL,
  `idNCC` varchar(20) NOT NULL,
  `id` varchar(20) NOT NULL,
  `tenSP` varchar(50) NOT NULL,
  `hinhAnh` text NOT NULL,
  `soLuong` int(11) NOT NULL,
  `giaNhap` decimal(15,2) NOT NULL,
  `giaXuat` decimal(15,2) NOT NULL,
  `khuyenMai` int(11) NOT NULL,
  `moTaSP` text CHARACTER SET utf8 COLLATE utf8_unicode_ci DEFAULT NULL,
  `ngayTao` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `sp`
--

INSERT INTO `sp` (`idLoaiSP`, `idNCC`, `id`, `tenSP`, `hinhAnh`, `soLuong`, `giaNhap`, `giaXuat`, `khuyenMai`, `moTaSP`, `ngayTao`) VALUES
('01', 'T1', '01', 'Gương', 'img/products/69d25efc531ff_wall-decor-10757.png', 9, 10000000.00, 15000000.00, 5, 'bao êm ', '2026-04-05'),
('02', 'T2', '02', 'Ghế ăn', 'img/products/69d2612edec13_slope-leather-bar-counter-stools-3-c.jpg', 20, 1000000.00, 2000000.00, 10, 'Ghế  sang trọng quý phái', '2026-04-05'),
('01', 'T1', '09', 'Sofa', 'img/products/69d2703a8f66c_glostad-sofa-knisa-dark-gray__1234948_pe917261_s5.png', 0, 500000.00, 1000000.00, 5, '111111111111', '2026-04-05'),
('03', 'T1', 'T3', 'Giường êm ấm', 'img/products/69d2618b43ac2_anton-solid-wood-bed-z.jpg', 15, 4000000.00, 5000000.00, 10, 'giường đa năng ', '2026-04-05'),
('04', 'T2', 'T4', 'Tượng gỗ', 'img/products/69d261afba59a_thuong-gia-tu-dan-19232-hinh-anh-1.png', 5, 5000000.00, 10000000.00, 10, 'Thương gia chiêu tài ', '2026-04-05');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL,
  `verification_token` varchar(10) NOT NULL,
  `created_at` date DEFAULT current_timestamp(),
  `is_verified` tinyint(1) DEFAULT 0,
  `role` tinyint(4) NOT NULL DEFAULT 0,
  `is_disabled` bit(1) NOT NULL DEFAULT b'0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `verification_token`, `created_at`, `is_verified`, `role`, `is_disabled`) VALUES
(2, 'admin', 'xuantu6824@gmail.com', '$2y$10$GVDOtxV9G8dTDJ7nkGk4Se9bXJrbfjE9Fz.rTFAZkMrcFLR2wu1Ue', '', '2026-04-02', 1, 1, b'0'),
(3, 'xuantu', 'xuantupc6824@gmail.com', '$2y$10$LgvXVFOGw5v/tIUtrHf6fO3NowW5jKjZbcU7Nge96v/wJVnoLMDiC', '', '2026-04-05', 1, 0, b'0');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `wishlist`
--

CREATE TABLE `wishlist` (
  `id` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `name`, `created_at`) VALUES
('pmC46h4jbPESI5AsQPSb', 2, 'Yeu thich', '2026-04-09 20:34:48');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `wishlist_items`
--

CREATE TABLE `wishlist_items` (
  `id` int(11) NOT NULL,
  `wishlist_id` varchar(20) NOT NULL,
  `product_id` varchar(20) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `added_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `wishlist_items`
--

INSERT INTO `wishlist_items` (`id`, `wishlist_id`, `product_id`, `note`, `added_at`) VALUES
(1, 'pmC46h4jbPESI5AsQPSb', '01', NULL, '2026-04-09 20:34:48');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cart_user` (`user_id`);

--
-- Chỉ mục cho bảng `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cart_items_cart` (`cart_id`),
  ADD KEY `idx_cart_items_product` (`product_id`);

--
-- Chỉ mục cho bảng `discount`
--
ALTER TABLE `discount`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `discount_categories`
--
ALTER TABLE `discount_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_discount_categories_category` (`category_id`),
  ADD KEY `idx_discount_category` (`discount_id`,`category_id`);

--
-- Chỉ mục cho bảng `discount_products`
--
ALTER TABLE `discount_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_discount_products_sp` (`product_id`),
  ADD KEY `idx_discount_product` (`discount_id`,`product_id`);

--
-- Chỉ mục cho bảng `discount_suppliers`
--
ALTER TABLE `discount_suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_discount_suppliers_supplier` (`supplier_id`),
  ADD KEY `idx_discount_supplier` (`discount_id`,`supplier_id`);

--
-- Chỉ mục cho bảng `discount_usage`
--
ALTER TABLE `discount_usage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_discount_usage_user` (`user_id`),
  ADD KEY `idx_discount_usage` (`discount_id`,`user_id`);

--
-- Chỉ mục cho bảng `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_feedback_category` (`category_id`),
  ADD KEY `fk_feedback_user` (`user_id`);

--
-- Chỉ mục cho bảng `feedback_categories`
--
ALTER TABLE `feedback_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_feedback_key` (`key_name`);

--
-- Chỉ mục cho bảng `home_modules`
--
ALTER TABLE `home_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_module_key` (`module_key`);

--
-- Chỉ mục cho bảng `home_settings`
--
ALTER TABLE `home_settings`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_inventory_product` (`product_id`);

--
-- Chỉ mục cho bảng `inventory_logs`
--
ALTER TABLE `inventory_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_invlog_product` (`product_id`);

--
-- Chỉ mục cho bảng `loaisp`
--
ALTER TABLE `loaisp`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `nhacungcap`
--
ALTER TABLE `nhacungcap`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`idUser`);

--
-- Chỉ mục cho bảng `order_detail`
--
ALTER TABLE `order_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orderdetail_order` (`idOrder`);

--
-- Chỉ mục cho bảng `post`
--
ALTER TABLE `post`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `purchase_order`
--
ALTER TABLE `purchase_order`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_po_supplier` (`supplier_id`);

--
-- Chỉ mục cho bảng `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_poi_product` (`product_id`),
  ADD KEY `fk_poi_purchase_order` (`purchase_order_id`);

--
-- Chỉ mục cho bảng `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `is_visible` (`is_visible`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `rating_images`
--
ALTER TABLE `rating_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rating_id` (`rating_id`);

--
-- Chỉ mục cho bảng `sp`
--
ALTER TABLE `sp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sp_loaisp` (`idLoaiSP`),
  ADD KEY `fk_sp_nhacungcap` (`idNCC`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Chỉ mục cho bảng `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wishlist_user` (`user_id`);

--
-- Chỉ mục cho bảng `wishlist_items`
--
ALTER TABLE `wishlist_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_wishlist_product` (`wishlist_id`,`product_id`),
  ADD KEY `idx_wishlist_items_product` (`product_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `discount_categories`
--
ALTER TABLE `discount_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `discount_products`
--
ALTER TABLE `discount_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `discount_suppliers`
--
ALTER TABLE `discount_suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `discount_usage`
--
ALTER TABLE `discount_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `feedback_categories`
--
ALTER TABLE `feedback_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT cho bảng `home_modules`
--
ALTER TABLE `home_modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT cho bảng `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `inventory_logs`
--
ALTER TABLE `inventory_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `rating_images`
--
ALTER TABLE `rating_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `wishlist_items`
--
ALTER TABLE `wishlist_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_items_sp` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `discount_categories`
--
ALTER TABLE `discount_categories`
  ADD CONSTRAINT `fk_discount_categories_category` FOREIGN KEY (`category_id`) REFERENCES `loaisp` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_discount_categories_discount` FOREIGN KEY (`discount_id`) REFERENCES `discount` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `discount_products`
--
ALTER TABLE `discount_products`
  ADD CONSTRAINT `fk_discount_products_discount` FOREIGN KEY (`discount_id`) REFERENCES `discount` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_discount_products_sp` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `discount_suppliers`
--
ALTER TABLE `discount_suppliers`
  ADD CONSTRAINT `fk_discount_suppliers_discount` FOREIGN KEY (`discount_id`) REFERENCES `discount` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_discount_suppliers_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `nhacungcap` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `discount_usage`
--
ALTER TABLE `discount_usage`
  ADD CONSTRAINT `fk_discount_usage_discount` FOREIGN KEY (`discount_id`) REFERENCES `discount` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_discount_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `fk_feedback_category` FOREIGN KEY (`category_id`) REFERENCES `feedback_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`);

--
-- Các ràng buộc cho bảng `inventory_logs`
--
ALTER TABLE `inventory_logs`
  ADD CONSTRAINT `fk_invlog_product` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`);

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`idUser`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `order_detail`
--
ALTER TABLE `order_detail`
  ADD CONSTRAINT `fk_orderdetail_order` FOREIGN KEY (`idOrder`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `purchase_order`
--
ALTER TABLE `purchase_order`
  ADD CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `nhacungcap` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_poi_purchase_order` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_order` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `fk_ratings_sp` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `rating_images`
--
ALTER TABLE `rating_images`
  ADD CONSTRAINT `fk_ratingimages_rating` FOREIGN KEY (`rating_id`) REFERENCES `ratings` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `sp`
--
ALTER TABLE `sp`
  ADD CONSTRAINT `fk_sp_loaisp` FOREIGN KEY (`idLoaiSP`) REFERENCES `loaisp` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sp_nhacungcap` FOREIGN KEY (`idNCC`) REFERENCES `nhacungcap` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `wishlist_items`
--
ALTER TABLE `wishlist_items`
  ADD CONSTRAINT `fk_wishlist_items_product` FOREIGN KEY (`product_id`) REFERENCES `sp` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_wishlist_items_wishlist` FOREIGN KEY (`wishlist_id`) REFERENCES `wishlist` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3306
-- Thời gian đã tạo: Th12 08, 2026 lúc 12:31 PM
-- Phiên bản máy phục vụ: 9.1.0
-- Phiên bản PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `fast_food_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `image_url`) VALUES
(1, 'Burgers', 'img/category-burger.png'),
(2, 'Pizzas', 'img/category-pizza.png'),
(3, 'Nước Uống', 'img/category-drink.png'),
(4, 'Món Ăn Kèm', 'img/category-side.png');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orderdetails`
--

DROP TABLE IF EXISTS `orderdetails`;
CREATE TABLE IF NOT EXISTS `orderdetails` (
  `order_detail_id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `product_name` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`order_detail_id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `orderdetails`
--

INSERT INTO `orderdetails` (`order_detail_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `product_name`) VALUES
(1, 1, 1, 2, 45000.00, NULL),
(2, 1, 4, 1, 15000.00, NULL),
(3, 3, 13, 1, 68000.00, 'Cánh Gà Chiên Nước Mắm Tỏi (4 Cánh)'),
(4, 4, 24, 1, 35000.00, 'Trà Đào Cam Sả Lạnh');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `order_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `shipper_id` int DEFAULT NULL,
  `shipping_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`order_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_date`, `total_amount`, `shipping_fee`, `status`, `shipper_id`, `shipping_address`, `latitude`, `longitude`, `phone_number`, `note`) VALUES
(1, 2, '2026-11-04 09:35:36', 105000.00, 0.00, 'Delivered', NULL, '521 Đường Nguyễn Tri Phương, Dĩ An, Bình Dương', NULL, NULL, '0987654321', 'Ít đá, nhiều xốt'),
(2, 1, '2026-11-06 00:28:20', 30000.00, 0.00, 'Delivered', NULL, '123 Nguyễn Trãi, Q.1, TP.HCM', NULL, NULL, '0901234567', ''),
(3, 2, '2026-12-03 15:56:33', 68000.00, 0.00, 'Processing', NULL, '521 Đường Nguyễn Tri Phương, Dĩ An, Bình Dương', NULL, NULL, '0987654321', ''),
(4, 3, '2026-12-08 17:21:55', 37000.00, 0.00, 'Delivered', NULL, 'Green Square, Tây A, Phường Đông Hòa, Thành phố Hồ Chí Minh, 75308, Việt Nam', 10.8950612, 106.7721429, '0901234567', 'Ghi chú');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_reviews`
--

DROP TABLE IF EXISTS `order_reviews`;
CREATE TABLE IF NOT EXISTS `order_reviews` (
  `review_id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `user_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uniq_order_user` (`order_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int NOT NULL AUTO_INCREMENT,
  `category_id` int NOT NULL,
  `product_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `category_id` (`category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `price`, `image_url`, `is_available`, `created_at`) VALUES
(1, 1, 'Delicious Burger', 'Burger bò phô mai thơm ngon đặc biệt với lớp xốt đậm đà.', 45000.00, 'img/burger-1.png', 1, '2026-11-04 09:35:36'),
(2, 1, 'Chicken Burger', 'Burger gà giòn rụm kết hợp rau xà lách tươi mát.', 39000.00, 'img/burger-2.png', 1, '2026-11-04 09:35:36'),
(3, 2, 'Seafood Pizza', 'Pizza hải sản tươi sống phủ phô mai Mozzarella kéo sợi.', 129000.00, 'img/pizza-1.png', 1, '2026-11-04 09:35:36'),
(4, 3, 'Coca Cola', 'Nước giải khát có gas mát lạnh sảng khoái.', 15000.00, 'img/drink-1.png', 1, '2026-11-04 09:35:36'),
(5, 4, 'French Fries', 'Khoai tây chiên giòn rụm chấm kèm xốt mayonnaise.', 25000.00, 'img/prod_1796291419_2770.jpg', 1, '2026-11-04 09:35:36'),
(6, 1, 'Burger Bò Phô Mai Cổ Điển', 'Thịt bò nướng lửa hồng, phô mai cheddar béo ngậy, hành tây, dưa leo chua và sốt đặc biệt.', 55000.00, 'img/prod_1796291370_5016.jpg', 1, '2026-12-03 13:42:05'),
(7, 1, 'Burger Bò Gấp Đôi Phô Mai', 'Hai lớp thịt bò đậm đà kết hợp hai lát phô mai tan chảy và sốt tiêu đen thơm nồng.', 79000.00, 'img/prod_1796291324_5071.jpg', 1, '2026-12-03 13:42:05'),
(8, 1, 'Burger Gà Giòn Cay', 'Phi lê gà tẩm bột chiên giòn rụm, xà lách tươi, cà chua và sốt cay Hàn Quốc.', 52000.00, 'img/prod_1796291287_8389.jpg', 1, '2026-12-03 13:42:05'),
(9, 1, 'Burger Tôm Giòn Sốt Tartar', 'Thịt tôm xay giòn ngọt, bắp cải bào, sốt tartar thanh mát kẹp bánh mì mềm.', 59000.00, 'img/prod_1796291211_2549.jpg', 1, '2026-12-03 13:42:05'),
(10, 1, 'Burger Bò Trứng Ốp La', 'Bò nướng mọng nước kèm trứng ốp la lòng đào, thịt xông khói và sốt mayonnaise.', 69000.00, 'img/prod_1796291166_3813.jpg', 1, '2026-12-03 13:42:05'),
(11, 4, 'Gà Rán Giòn Truyền Thống (1 Miếng)', 'Miếng gà tẩm gia vị ủ lạnh, chiên vàng giòn bên ngoài, giữ độ mọng nước bên trong.', 38000.00, 'img/prod_1796291131_6793.jpg', 1, '2026-12-03 13:42:05'),
(12, 4, 'Gà Rán Sốt Cay Ngọt (2 Miếng)', 'Hai miếng gà giòn phủ đều lớp sốt cay ngọt đậm vị, rắc thêm mè rang thơm bùi.', 74000.00, 'img/prod_1796291104_9901.jpg', 1, '2026-12-03 13:42:05'),
(13, 4, 'Cánh Gà Chiên Nước Mắm Tỏi (4 Cánh)', 'Cánh gà chiên giòn áo sốt nước mắm tỏi phi thơm lừng, mặn ngọt hài hòa.', 68000.00, 'img/prod_1796291065_1977.jpg', 1, '2026-12-03 13:42:05'),
(14, 4, 'Gà Viên Giòn Không Xương (6 Viên)', 'Thịt ức gà viên chiên giòn rụm, dễ ăn, dùng kèm tương ớt hoặc tương cà.', 45000.00, 'img/prod_1796291033_2620.jpg', 1, '2026-12-03 13:42:05'),
(15, 4, 'Combo Gà Rán + Khoai + Nước', 'Một miếng gà giòn, khoai tây chiên cỡ vừa và một ly nước ngọt có ga mát lạnh.', 65000.00, 'img/prod_1796290968_3444.jpg', 1, '2026-12-03 13:42:05'),
(16, 2, 'Pizza Hải Sản Phô Mai', 'Tôm, mực, thanh cua trên nền sốt cà chua thảo mộc và lớp phô mai mozzarella kéo sợi.', 129000.00, 'img/prod_1796290895_1290.jpg', 1, '2026-12-03 13:42:05'),
(17, 2, 'Pizza Xúc Xích Pepperoni', 'Lát xúc xích pepperoni cay nhẹ, ớt chuông xanh, hành tím và phô mai đậm đà.', 119000.00, 'img/prod_1796290781_2909.jpg', 1, '2026-12-03 13:42:05'),
(18, 2, 'Pizza Gà Nướng BBQ', 'Thịt gà nướng sốt BBQ khói nhẹ, bắp ngọt, nấm và phô mai béo thơm.', 115000.00, 'img/prod_1796290737_4491.jpg', 1, '2026-12-03 13:42:05'),
(19, 2, 'Pizza 4 Loại Phô Mai', 'Sự hòa quyện của mozzarella, cheddar, parmesan và phô mai xanh dành cho tín đồ phô mai.', 125000.00, 'img/prod_1796290693_6531.jpg', 1, '2026-12-03 13:42:05'),
(20, 2, 'Pizza Rau Củ Thập Cẩm', 'Nấm tươi, ô liu đen, cà chua bi, hành tây và ớt chuông thanh nhẹ.', 105000.00, 'img/prod_1796290662_1930.jpg', 1, '2026-12-03 13:42:05'),
(21, 4, 'Khoai Tây Chiên Vàng Ruộm (Size Vừa)', 'Khoai tây cắt thanh chiên giòn đều, rắc nhẹ muối, dùng nóng ngon nhất.', 32000.00, 'img/prod_1796290621_7789.jpg', 1, '2026-12-03 13:42:05'),
(22, 4, 'Khoai Tây Lắc Phô Mai', 'Khoai tây chiên giòn lắc đều bột phô mai mặn ngọt hấp dẫn.', 39000.00, 'img/prod_1796290584_7555.jpg', 1, '2026-12-03 13:42:05'),
(23, 4, 'Phô Mai Que Giòn Tan (4 Que)', 'Phô mai bọc lớp vỏ chiên xù giòn rụm, kéo sợi dài khi ăn nóng.', 44000.00, 'img/prod_1796290551_3626.jpg', 1, '2026-12-03 13:42:05'),
(24, 3, 'Trà Đào Cam Sả Lạnh', 'Trà thanh mát kết hợp đào miếng, lát cam tươi và hương sả dịu nhẹ.', 35000.00, 'img/prod_1796290474_1007.jpg', 1, '2026-12-03 13:42:05'),
(25, 3, 'Coca-Cola Tươi Mát (Lon 330ml)', 'Nước giải khát có ga ướp lạnh sảng khoái, giải ngấy tuyệt vời cho bữa ăn nhanh.', 18000.00, 'img/coca-cola.png', 1, '2026-12-03 13:42:05');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` int NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(1, 'Admin'),
(2, 'Customer'),
(3, 'Shipper');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `phone`, `address`, `role_id`, `created_at`, `is_active`) VALUES
(1, 'Quản Trị Viên', 'admin@fastfood.com', '$2y$10$9B4Pz8DjR0HJEd.43482..7pQ9abAIKB5xcuwztZYfshKKxDucy8C', '0901234567', '123 Nguyễn Trãi, Q.1, TP.HCM', 1, '2026-11-04 09:35:36', 1),
(2, 'Nguyễn Hải Đăng', 'dang@gmail.com', '$2y$10$KAt3OG390cRIPKdvRxDDKuG64vJROBaq8Zlwgc1/rpLay3HoCoCeu', '0987654321', '521 Đường Nguyễn Tri Phương, Dĩ An, Bình Dương', 1, '2026-11-04 09:35:36', 1),
(3, 'Hải Đăng Nguyễn', 'hd7644908@gmail.com', '$2y$10$gSSgyqwjN4MK2DBAMJ0lyOS1g4mAFHZsJsOmqs3cCV6u8abG0N5iG', NULL, NULL, 3, '2026-11-05 19:11:02', 1);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

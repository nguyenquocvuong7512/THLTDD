-- ============================================================================
-- CƠ SỞ DỮ LIỆU: ỨNG DỤNG MUA BÁN & TRAO ĐỔI SÁCH (BOOK EXCHANGE APP)
-- Tương thích: MySQL 8.0+ / MariaDB 10.4+ (XAMPP / Laragon / phpMyAdmin)
-- Đối tượng: Admin, Người bán hàng (Seller), Người dùng (User)
-- Chức năng nâng cao:
--   1. Ghép đôi trao đổi thông minh (Smart Book Matching)
--   2. Chatbot AI tư vấn & tìm sách theo ngữ cảnh
--   3. Xử lý giao dịch an toàn (Transaction ACID, Chống đặt trùng & Deadlock)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `book_exchange_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `book_exchange_db`;

-- Tắt kiểm tra khóa ngoại tạm thời để import lại sạch sẽ nếu cần
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_smart_exchange_matches`;
DROP PROCEDURE IF EXISTS `sp_create_order_safe`;
DROP PROCEDURE IF EXISTS `sp_accept_exchange_safe`;

DROP TABLE IF EXISTS `transaction_audit_logs`;
DROP TABLE IF EXISTS `inventory_locks`;
DROP TABLE IF EXISTS `ai_chat_messages`;
DROP TABLE IF EXISTS `ai_chat_sessions`;
DROP TABLE IF EXISTS `smart_match_suggestions`;
DROP TABLE IF EXISTS `exchange_requests`;
DROP TABLE IF EXISTS `wishlists`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `chat_messages`;
DROP TABLE IF EXISTS `chat_conversations`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `vouchers`;
DROP TABLE IF EXISTS `book_images`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `shops`;
DROP TABLE IF EXISTS `user_addresses`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. QUẢN LÝ NGƯỜI DÙNG, PHÂN QUYỀN & GIAN HÀNG
-- ============================================================================

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar_url` VARCHAR(500) DEFAULT NULL,
  `role` ENUM('USER', 'SELLER', 'ADMIN') NOT NULL DEFAULT 'USER',
  `status` ENUM('ACTIVE', 'LOCKED', 'PENDING') NOT NULL DEFAULT 'ACTIVE',
  `trust_score` DECIMAL(4,2) NOT NULL DEFAULT 5.00 COMMENT 'Điểm uy tín giao dịch (0.00 - 5.00)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_addresses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `recipient_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `province` VARCHAR(100) NOT NULL,
  `district` VARCHAR(100) NOT NULL,
  `ward` VARCHAR(100) NOT NULL,
  `street_address` VARCHAR(255) NOT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_addresses_user` (`user_id`),
  CONSTRAINT `fk_user_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shops` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seller_id` BIGINT UNSIGNED NOT NULL,
  `shop_name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `pickup_address` VARCHAR(255) DEFAULT NULL,
  `approval_status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'SUSPENDED') NOT NULL DEFAULT 'PENDING',
  `approved_by` BIGINT UNSIGNED DEFAULT NULL,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_shops_seller` (`seller_id`),
  KEY `idx_shops_status` (`approval_status`),
  CONSTRAINT `fk_shops_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_shops_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. QUẢN LÝ DANH MỤC & KHO SÁCH (HỖ TRỢ OPTIMISTIC LOCKING & TỒN KHO GIỮ CHỖ)
-- ============================================================================

CREATE TABLE `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `books` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` BIGINT UNSIGNED NOT NULL COMMENT 'Chủ sở hữu (Seller hoặc User đăng trao đổi)',
  `shop_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'NULL nếu là cá nhân đăng đổi sách',
  `category_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `author` VARCHAR(150) NOT NULL,
  `isbn` VARCHAR(30) DEFAULT NULL,
  `publisher` VARCHAR(150) DEFAULT NULL,
  `publish_year` SMALLINT UNSIGNED DEFAULT NULL,
  `book_condition` ENUM('NEW', 'LIKE_NEW', 'GOOD', 'FAIR') NOT NULL DEFAULT 'GOOD',
  `condition_percent` TINYINT UNSIGNED NOT NULL DEFAULT 90 COMMENT 'Độ mới ước tính (%)',
  `listing_type` ENUM('SELL', 'EXCHANGE', 'BOTH') NOT NULL DEFAULT 'BOTH',
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Tổng tồn kho khả dụng',
  `reserved_quantity` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lượng đang bị giữ chỗ bởi giao dịch chưa hoàn tất',
  `version` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Phiên bản phục vụ Optimistic Locking chống ghi đè',
  `description` TEXT DEFAULT NULL,
  `approval_status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'HIDDEN') NOT NULL DEFAULT 'PENDING',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_books_owner` (`owner_id`),
  KEY `idx_books_shop` (`shop_id`),
  KEY `idx_books_category` (`category_id`),
  KEY `idx_books_isbn` (`isbn`),
  KEY `idx_books_filter` (`approval_status`, `listing_type`, `price`),
  FULLTEXT KEY `ft_books_search` (`title`, `author`, `description`),
  CONSTRAINT `fk_books_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_books_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_books_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `book_images` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `image_url` VARCHAR(500) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_book_images_book` (`book_id`),
  CONSTRAINT `fk_book_images_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. GIỎ HÀNG, MÃ GIẢM GIÁ & ĐƠN HÀNG MUA BÁN
-- ============================================================================

CREATE TABLE `vouchers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `discount_type` ENUM('PERCENT', 'FIXED') NOT NULL DEFAULT 'FIXED',
  `discount_value` DECIMAL(12,2) NOT NULL,
  `min_order_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 100,
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `start_at` DATETIME NOT NULL,
  `end_at` DATETIME NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` BIGINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vouchers_code` (`code`),
  CONSTRAINT `fk_vouchers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cart_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cart_user_book` (`user_id`, `book_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(40) NOT NULL,
  `buyer_id` BIGINT UNSIGNED NOT NULL,
  `seller_id` BIGINT UNSIGNED NOT NULL,
  `shipping_address_id` BIGINT UNSIGNED DEFAULT NULL,
  `voucher_id` BIGINT UNSIGNED DEFAULT NULL,
  `subtotal_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('COD', 'BANK_TRANSFER', 'EWALLET') NOT NULL DEFAULT 'COD',
  `payment_status` ENUM('UNPAID', 'PAID', 'REFUNDED') NOT NULL DEFAULT 'UNPAID',
  `order_status` ENUM('PENDING', 'CONFIRMED', 'SHIPPING', 'COMPLETED', 'CANCELLED', 'RETURNED') NOT NULL DEFAULT 'PENDING',
  `note` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_orders_code` (`order_code`),
  KEY `idx_orders_buyer` (`buyer_id`, `order_status`),
  KEY `idx_orders_seller` (`seller_id`, `order_status`),
  CONSTRAINT `fk_orders_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_orders_address` FOREIGN KEY (`shipping_address_id`) REFERENCES `user_addresses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL,
  `line_total` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TRAO ĐỔI SÁCH & GHÉP ĐÔI TRAO ĐỔI THÔNG MINH (SMART BOOK MATCHING)
-- ============================================================================

CREATE TABLE `wishlists` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED DEFAULT NULL COMMENT 'Liên kết sách cụ thể nếu người dùng bấm Yêu thích',
  `desired_title` VARCHAR(255) DEFAULT NULL COMMENT 'Tên sách mong muốn để thuật toán ghép đôi',
  `desired_author` VARCHAR(150) DEFAULT NULL,
  `desired_isbn` VARCHAR(30) DEFAULT NULL,
  `category_id` BIGINT UNSIGNED DEFAULT NULL,
  `min_condition_percent` TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_wishlists_user` (`user_id`),
  KEY `idx_wishlists_isbn` (`desired_isbn`),
  KEY `idx_wishlists_title` (`desired_title`),
  CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlists_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_wishlists_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exchange_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exchange_code` VARCHAR(40) NOT NULL,
  `requester_id` BIGINT UNSIGNED NOT NULL COMMENT 'Người gửi đề nghị đổi',
  `receiver_id` BIGINT UNSIGNED NOT NULL COMMENT 'Chủ cuốn sách được hỏi đổi',
  `offered_book_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sách người gửi mang ra đổi',
  `requested_book_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sách muốn nhận về',
  `cash_difference` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Số tiền bù chênh lệch (nếu có)',
  `status` ENUM('PENDING', 'ACCEPTED', 'REJECTED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
  `requester_confirmed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Xác nhận đã nhận sách từ phía người đề nghị',
  `receiver_confirmed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Xác nhận đã nhận sách từ phía người nhận',
  `match_score` DECIMAL(5,2) DEFAULT NULL COMMENT 'Điểm tương thích từ Smart Matching (0-100)',
  `note` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_exchange_code` (`exchange_code`),
  KEY `idx_exchange_requester` (`requester_id`, `status`),
  KEY `idx_exchange_receiver` (`receiver_id`, `status`),
  KEY `idx_exchange_books` (`offered_book_id`, `requested_book_id`),
  CONSTRAINT `fk_exchange_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_exchange_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_exchange_offered_book` FOREIGN KEY (`offered_book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_exchange_requested_book` FOREIGN KEY (`requested_book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `smart_match_suggestions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_a_id` BIGINT UNSIGNED NOT NULL,
  `book_a_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sách user A đang có',
  `user_b_id` BIGINT UNSIGNED NOT NULL,
  `book_b_id` BIGINT UNSIGNED NOT NULL COMMENT 'Sách user B đang có',
  `match_type` ENUM('DIRECT_1_1', 'CYCLE_3_WAY') NOT NULL DEFAULT 'DIRECT_1_1',
  `match_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Điểm khớp (0 - 100)',
  `match_reason` VARCHAR(255) DEFAULT NULL COMMENT 'VD: Khớp chính xác ISBN & chênh lệch giá < 15%',
  `status` ENUM('SUGGESTED', 'VIEWED', 'CONVERTED', 'DISMISSED') NOT NULL DEFAULT 'SUGGESTED',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_smart_match_users` (`user_a_id`, `user_b_id`, `status`),
  CONSTRAINT `fk_sm_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_book_a` FOREIGN KEY (`book_a_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_book_b` FOREIGN KEY (`book_b_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. CHATBOT AI TƯ VẤN & TÌM SÁCH THEO NGỮ CẢNH
-- ============================================================================

CREATE TABLE `ai_chat_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `session_title` VARCHAR(200) DEFAULT 'Cuộc trò chuyện mới',
  `context_json` TEXT DEFAULT NULL COMMENT 'Lưu JSON ngữ cảnh hội thoại (thể loại, ngân sách, tình trạng sách)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_sessions_user` (`user_id`),
  CONSTRAINT `fk_ai_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ai_chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `sender` ENUM('USER', 'ASSISTANT') NOT NULL,
  `message_text` TEXT NOT NULL,
  `detected_intent` VARCHAR(80) DEFAULT NULL COMMENT 'VD: SEARCH_BOOK, RECOMMEND_EXCHANGE, PRICE_CHECK',
  `extracted_filters_json` TEXT DEFAULT NULL COMMENT 'JSON bộ lọc AI trích xuất từ câu hỏi người dùng',
  `recommended_book_ids` VARCHAR(255) DEFAULT NULL COMMENT 'Danh sách book_id AI đã gợi ý (VD: 1,4,7)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ai_messages_session` (`session_id`, `created_at`),
  CONSTRAINT `fk_ai_messages_session` FOREIGN KEY (`session_id`) REFERENCES `ai_chat_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. XỬ LÝ GIAO DỊCH AN TOÀN (CHỐNG ĐẶT TRÙNG & NHẬT KÝ KIỂM TOÁN)
-- ============================================================================

CREATE TABLE `inventory_locks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `lock_type` ENUM('ORDER', 'EXCHANGE') NOT NULL,
  `locked_quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `idempotency_key` VARCHAR(100) NOT NULL COMMENT 'Mã chống gửi trùng request khi bấm đặt nhiều lần',
  `status` ENUM('ACTIVE', 'COMMITTED', 'RELEASED', 'EXPIRED') NOT NULL DEFAULT 'ACTIVE',
  `expires_at` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inventory_idempotency` (`idempotency_key`),
  KEY `idx_inventory_locks_book_status` (`book_id`, `status`, `expires_at`),
  CONSTRAINT `fk_inv_locks_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_locks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaction_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_id` BIGINT UNSIGNED DEFAULT NULL,
  `action_type` VARCHAR(80) NOT NULL COMMENT 'VD: CREATE_ORDER_SAFE, ACCEPT_EXCHANGE, LOCK_USER, APPROVE_BOOK',
  `entity_type` VARCHAR(50) NOT NULL COMMENT 'VD: ORDER, EXCHANGE, BOOK, USER',
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `old_value` TEXT DEFAULT NULL,
  `new_value` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  KEY `idx_audit_actor` (`actor_id`, `created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. ĐÁNH GIÁ, KHIẾU NẠI, NHẮN TIN NỘI BỘ & THÔNG BÁO
-- ============================================================================

CREATE TABLE `reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reviewer_id` BIGINT UNSIGNED NOT NULL,
  `target_user_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED DEFAULT NULL,
  `exchange_id` BIGINT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL COMMENT '1 đến 5 sao',
  `comment` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_book` (`book_id`),
  KEY `idx_reviews_target` (`target_user_id`),
  CONSTRAINT `fk_reviews_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_target` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reviews_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `exchange_requests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `complaints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` BIGINT UNSIGNED NOT NULL,
  `reported_user_id` BIGINT UNSIGNED NOT NULL,
  `order_id` BIGINT UNSIGNED DEFAULT NULL,
  `exchange_id` BIGINT UNSIGNED DEFAULT NULL,
  `reason` TEXT NOT NULL,
  `evidence_url` VARCHAR(500) DEFAULT NULL,
  `status` ENUM('OPEN', 'IN_REVIEW', 'RESOLVED', 'REJECTED') NOT NULL DEFAULT 'OPEN',
  `admin_note` TEXT DEFAULT NULL,
  `resolved_by` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaints_status` (`status`),
  CONSTRAINT `fk_complaints_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_complaints_reported` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_complaints_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_complaints_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `exchange_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_complaints_admin` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chat_conversations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_one_id` BIGINT UNSIGNED NOT NULL,
  `user_two_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_conv_users` (`user_one_id`, `user_two_id`),
  CONSTRAINT `fk_chat_conv_u1` FOREIGN KEY (`user_one_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chat_conv_u2` FOREIGN KEY (`user_two_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chat_conv_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `sender_id` BIGINT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_msg_conv` (`conversation_id`, `created_at`),
  CONSTRAINT `fk_chat_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_chat_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `type` ENUM('ORDER', 'EXCHANGE', 'SMART_MATCH', 'CHAT', 'SYSTEM') NOT NULL DEFAULT 'SYSTEM',
  `title` VARCHAR(200) NOT NULL,
  `content` VARCHAR(500) NOT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. VIEW GHÉP ĐÔI TRAO ĐỔI THÔNG MINH 1-1 (SMART MATCHING VIEW)
-- Tìm cặp người dùng A & B: A có sách B muốn tìm, và B có sách A muốn tìm
-- ============================================================================

CREATE VIEW `v_smart_exchange_matches` AS
SELECT
  b1.owner_id AS user_a_id,
  u1.full_name AS user_a_name,
  b1.id AS book_a_id,
  b1.title AS book_a_title,
  b1.price AS book_a_price,
  b2.owner_id AS user_b_id,
  u2.full_name AS user_b_name,
  b2.id AS book_b_id,
  b2.title AS book_b_title,
  b2.price AS book_b_price,
  ABS(b1.price - b2.price) AS price_diff
FROM `books` b1
JOIN `users` u1 ON u1.id = b1.owner_id
JOIN `wishlists` w1 ON w1.user_id = b1.owner_id
JOIN `books` b2 ON b2.owner_id <> b1.owner_id
JOIN `users` u2 ON u2.id = b2.owner_id
JOIN `wishlists` w2 ON w2.user_id = b2.owner_id
WHERE b1.approval_status = 'APPROVED'
  AND b2.approval_status = 'APPROVED'
  AND b1.listing_type IN ('EXCHANGE', 'BOTH')
  AND b2.listing_type IN ('EXCHANGE', 'BOTH')
  AND (b1.stock_quantity - b1.reserved_quantity) > 0
  AND (b2.stock_quantity - b2.reserved_quantity) > 0
  AND b1.owner_id < b2.owner_id
  -- Sách B khớp Wishlist của A (theo ISBN hoặc tên sách)
  AND (
    (w1.desired_isbn IS NOT NULL AND w1.desired_isbn = b2.isbn)
    OR (w1.desired_title IS NOT NULL AND b2.title LIKE CONCAT('%', w1.desired_title, '%'))
  )
  -- Sách A khớp Wishlist của B (theo ISBN hoặc tên sách)
  AND (
    (w2.desired_isbn IS NOT NULL AND w2.desired_isbn = b1.isbn)
    OR (w2.desired_title IS NOT NULL AND b1.title LIKE CONCAT('%', w2.desired_title, '%'))
  );

-- ============================================================================
-- 9. STORED PROCEDURES: GIAO DỊCH AN TOÀN (ACID TRANSACTION & CHỐNG ĐẶT TRÙNG)
-- ============================================================================

DELIMITER $$

-- 9.1. Đặt mua sách an toàn: khóa dòng (SELECT ... FOR UPDATE) + Idempotency Key
CREATE PROCEDURE `sp_create_order_safe`(
  IN p_buyer_id BIGINT UNSIGNED,
  IN p_book_id BIGINT UNSIGNED,
  IN p_quantity INT UNSIGNED,
  IN p_shipping_address_id BIGINT UNSIGNED,
  IN p_payment_method VARCHAR(20),
  IN p_idempotency_key VARCHAR(100),
  OUT p_order_id BIGINT UNSIGNED,
  OUT p_message VARCHAR(255)
)
proc_label: BEGIN
  DECLARE v_seller_id BIGINT UNSIGNED;
  DECLARE v_price DECIMAL(12,2);
  DECLARE v_stock INT UNSIGNED;
  DECLARE v_reserved INT UNSIGNED;
  DECLARE v_available INT;
  DECLARE v_existing_lock INT DEFAULT 0;
  DECLARE v_order_code VARCHAR(40);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_order_id = 0;
    SET p_message = 'Lỗi hệ thống trong quá trình giao dịch, đã tự động ROLLBACK.';
  END;

  START TRANSACTION;

  -- Kiểm tra chống gửi trùng request (Idempotency)
  SELECT COUNT(*) INTO v_existing_lock
  FROM `inventory_locks`
  WHERE `idempotency_key` = p_idempotency_key;

  IF v_existing_lock > 0 THEN
    ROLLBACK;
    SET p_order_id = 0;
    SET p_message = 'Yêu cầu đặt hàng đã được xử lý trước đó (Chống đặt trùng).';
    LEAVE proc_label;
  END IF;

  -- Khóa bi quan (Pessimistic Lock) dòng sách để chặn 2 người mua cùng lúc
  SELECT `owner_id`, `price`, `stock_quantity`, `reserved_quantity`
  INTO v_seller_id, v_price, v_stock, v_reserved
  FROM `books`
  WHERE `id` = p_book_id AND `approval_status` = 'APPROVED'
  FOR UPDATE;

  IF v_seller_id IS NULL THEN
    ROLLBACK;
    SET p_order_id = 0;
    SET p_message = 'Sách không tồn tại hoặc chưa được duyệt.';
    LEAVE proc_label;
  END IF;

  SET v_available = CAST(v_stock AS SIGNED) - CAST(v_reserved AS SIGNED);

  IF v_available < p_quantity THEN
    ROLLBACK;
    SET p_order_id = 0;
    SET p_message = 'Sách đã hết hàng hoặc đang được người khác giữ chỗ.';
    LEAVE proc_label;
  END IF;

  -- Cập nhật tồn kho & tăng version (Optimistic Locking)
  UPDATE `books`
  SET `stock_quantity` = `stock_quantity` - p_quantity,
      `version` = `version` + 1
  WHERE `id` = p_book_id;

  -- Tạo mã đơn hàng và lưu đơn
  SET v_order_code = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-', p_buyer_id);

  INSERT INTO `orders` (
    `order_code`, `buyer_id`, `seller_id`, `shipping_address_id`,
    `subtotal_amount`, `total_amount`, `payment_method`, `order_status`
  ) VALUES (
    v_order_code, p_buyer_id, v_seller_id, p_shipping_address_id,
    v_price * p_quantity, v_price * p_quantity, p_payment_method, 'PENDING'
  );

  SET p_order_id = LAST_INSERT_ID();

  INSERT INTO `order_items` (`order_id`, `book_id`, `quantity`, `unit_price`, `line_total`)
  VALUES (p_order_id, p_book_id, p_quantity, v_price, v_price * p_quantity);

  INSERT INTO `inventory_locks` (
    `book_id`, `user_id`, `lock_type`, `locked_quantity`,
    `idempotency_key`, `status`, `expires_at`
  ) VALUES (
    p_book_id, p_buyer_id, 'ORDER', p_quantity,
    p_idempotency_key, 'COMMITTED', DATE_ADD(NOW(), INTERVAL 15 MINUTE)
  );

  INSERT INTO `transaction_audit_logs` (`actor_id`, `action_type`, `entity_type`, `entity_id`, `new_value`)
  VALUES (p_buyer_id, 'CREATE_ORDER_SAFE', 'ORDER', p_order_id, CONCAT('book_id=', p_book_id, ', qty=', p_quantity));

  COMMIT;
  SET p_message = 'Đặt hàng thành công.';
END$$

-- 9.2. Chấp nhận trao đổi sách an toàn: khóa 2 cuốn sách theo thứ tự ID tăng dần để chống Deadlock
CREATE PROCEDURE `sp_accept_exchange_safe`(
  IN p_exchange_id BIGINT UNSIGNED,
  IN p_receiver_id BIGINT UNSIGNED,
  OUT p_success TINYINT(1),
  OUT p_message VARCHAR(255)
)
proc_ex: BEGIN
  DECLARE v_offered_id BIGINT UNSIGNED;
  DECLARE v_requested_id BIGINT UNSIGNED;
  DECLARE v_first_id BIGINT UNSIGNED;
  DECLARE v_second_id BIGINT UNSIGNED;
  DECLARE v_status VARCHAR(20);
  DECLARE v_avail_offered INT DEFAULT 0;
  DECLARE v_avail_requested INT DEFAULT 0;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_success = 0;
    SET p_message = 'Lỗi giao dịch trao đổi sách, đã tự động ROLLBACK.';
  END;

  START TRANSACTION;

  SELECT `offered_book_id`, `requested_book_id`, `status`
  INTO v_offered_id, v_requested_id, v_status
  FROM `exchange_requests`
  WHERE `id` = p_exchange_id AND `receiver_id` = p_receiver_id
  FOR UPDATE;

  IF v_offered_id IS NULL OR v_status <> 'PENDING' THEN
    ROLLBACK;
    SET p_success = 0;
    SET p_message = 'Yêu cầu trao đổi không hợp lệ hoặc đã được xử lý.';
    LEAVE proc_ex;
  END IF;

  -- Khóa 2 cuốn sách theo thứ tự ID tăng dần để tránh Deadlock khi 2 giao dịch chéo nhau
  SET v_first_id = LEAST(v_offered_id, v_requested_id);
  SET v_second_id = GREATEST(v_offered_id, v_requested_id);

  SELECT COUNT(*) INTO v_avail_offered
  FROM `books`
  WHERE `id` IN (v_first_id, v_second_id)
    AND (`stock_quantity` - `reserved_quantity`) >= 1
  ORDER BY `id` ASC
  FOR UPDATE;

  IF v_avail_offered < 2 THEN
    ROLLBACK;
    SET p_success = 0;
    SET p_message = 'Một trong hai cuốn sách đã hết hoặc đang thuộc kèo trao đổi khác.';
    LEAVE proc_ex;
  END IF;

  -- Giữ chỗ cả 2 cuốn sách
  UPDATE `books`
  SET `reserved_quantity` = `reserved_quantity` + 1,
      `version` = `version` + 1
  WHERE `id` IN (v_offered_id, v_requested_id);

  -- Cập nhật trạng thái yêu cầu trao đổi
  UPDATE `exchange_requests`
  SET `status` = 'ACCEPTED'
  WHERE `id` = p_exchange_id;

  -- Tự động từ chối các kèo PENDING khác tranh chấp cùng 2 cuốn sách nếu hết tồn khả dụng
  UPDATE `exchange_requests`
  SET `status` = 'REJECTED',
      `note` = 'Tự động hủy do sách đã được chốt ở giao dịch trao đổi khác.'
  WHERE `id` <> p_exchange_id
    AND `status` = 'PENDING'
    AND (
      `offered_book_id` IN (v_offered_id, v_requested_id)
      OR `requested_book_id` IN (v_offered_id, v_requested_id)
    );

  INSERT INTO `transaction_audit_logs` (`actor_id`, `action_type`, `entity_type`, `entity_id`, `new_value`)
  VALUES (p_receiver_id, 'ACCEPT_EXCHANGE_SAFE', 'EXCHANGE', p_exchange_id, 'status=ACCEPTED');

  COMMIT;
  SET p_success = 1;
  SET p_message = 'Chấp nhận trao đổi thành công và đã khóa tồn kho an toàn.';
END$$

DELIMITER ;

-- ============================================================================
-- 10. DỮ LIỆU MẪU (SEED DATA) ĐỂ KIỂM THỬ NGAY TRONG PHPMYADMIN
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `status`, `trust_score`) VALUES
(1, 'Quản trị hệ thống', 'admin@bookswap.vn', '$2y$10$examplehashadmin000000000000000000000000000000', '0901000001', 'ADMIN', 'ACTIVE', 5.00),
(2, 'Nhà Sách Cũ Sài Gòn', 'seller1@bookswap.vn', '$2y$10$examplehashseller10000000000000000000000000000', '0902000002', 'SELLER', 'ACTIVE', 4.90),
(3, 'Tiệm Sách Sinh Viên', 'seller2@bookswap.vn', '$2y$10$examplehashseller20000000000000000000000000000', '0902000003', 'SELLER', 'ACTIVE', 4.80),
(4, 'Nguyễn Minh Anh', 'minhanh@gmail.com', '$2y$10$examplehashuser1000000000000000000000000000000', '0903000004', 'USER', 'ACTIVE', 4.95),
(5, 'Trần Hoàng Nam', 'hoangnam@gmail.com', '$2y$10$examplehashuser2000000000000000000000000000000', '0903000005', 'USER', 'ACTIVE', 4.85);

INSERT INTO `user_addresses` (`id`, `user_id`, `recipient_name`, `phone`, `province`, `district`, `ward`, `street_address`, `is_default`) VALUES
(1, 4, 'Nguyễn Minh Anh', '0903000004', 'TP. Hồ Chí Minh', 'TP. Thủ Đức', 'Phường Phước Long B', '20 Tăng Nhơn Phú', 1),
(2, 5, 'Trần Hoàng Nam', '0903000005', 'TP. Hồ Chí Minh', 'Quận 9', 'Phường Hiệp Phú', '102 Lê Văn Việt', 1);

INSERT INTO `shops` (`id`, `seller_id`, `shop_name`, `description`, `pickup_address`, `approval_status`, `approved_by`, `rating_avg`) VALUES
(1, 2, 'Nhà Sách Cũ Sài Gòn', 'Chuyên sách công nghệ, kinh tế và văn học đã qua sử dụng chất lượng cao', '123 Nguyễn Văn Cừ, Quận 5, TP.HCM', 'APPROVED', 1, 4.90),
(2, 3, 'Tiệm Sách Sinh Viên', 'Mua bán & trao đổi giáo trình đại học giá sinh viên', '45 Võ Văn Ngân, TP. Thủ Đức', 'APPROVED', 1, 4.80);

INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Công nghệ thông tin', 'cong-nghe-thong-tin', 'Sách lập trình, cơ sở dữ liệu, AI, kỹ nghệ phần mềm'),
(2, 'Kinh tế - Quản trị', 'kinh-te-quan-tri', 'Sách kinh doanh, tài chính, khởi nghiệp'),
(3, 'Kỹ năng sống', 'ky-nang-song', 'Sách phát triển bản thân, tư duy'),
(4, 'Văn học', 'van-hoc', 'Tiểu thuyết, truyện ngắn trong và ngoài nước');

INSERT INTO `books` (`id`, `owner_id`, `shop_id`, `category_id`, `title`, `author`, `isbn`, `publisher`, `publish_year`, `book_condition`, `condition_percent`, `listing_type`, `price`, `stock_quantity`, `description`, `approval_status`) VALUES
(1, 2, 1, 1, 'Clean Code - Mã Sạch', 'Robert C. Martin', '9780132350884', 'NXB Dân Trí', 2022, 'LIKE_NEW', 95, 'SELL', 185000.00, 5, 'Sách còn rất mới, không gạch chú thích.', 'APPROVED'),
(2, 3, 2, 1, 'Lập Trình Java Spring Boot Thực Chiến', 'Nhiều Tác Giả', '9786043001122', 'NXB Bách Khoa', 2023, 'GOOD', 88, 'BOTH', 95000.00, 3, 'Giáo trình thực hành Spring Boot và MySQL.', 'APPROVED'),
(3, 4, NULL, 3, 'Đắc Nhân Tâm', 'Dale Carnegie', '9786041009988', 'NXB Tổng Hợp', 2021, 'LIKE_NEW', 92, 'EXCHANGE', 65000.00, 1, 'Muốn đổi lấy sách Nhà Giả Kim hoặc sách kỹ năng khác.', 'APPROVED'),
(4, 5, NULL, 4, 'Nhà Giả Kim', 'Paulo Coelho', '9786041007766', 'NXB Hội Nhà Văn', 2022, 'GOOD', 90, 'EXCHANGE', 60000.00, 1, 'Sách giữ kỹ, muốn đổi lấy Đắc Nhân Tâm.', 'APPROVED');

-- Wishlist mẫu giúp VIEW `v_smart_exchange_matches` trả về cặp ghép đôi 1-1 giữa User 4 và User 5
INSERT INTO `wishlists` (`user_id`, `desired_title`, `desired_isbn`, `category_id`, `min_condition_percent`) VALUES
(4, 'Nhà Giả Kim', '9786041007766', 4, 80),
(5, 'Đắc Nhân Tâm', '9786041009988', 3, 80);

INSERT INTO `vouchers` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_uses`, `start_at`, `end_at`, `is_active`, `created_by`) VALUES
('BOOKSWAP20K', 'FIXED', 20000.00, 100000.00, 200, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1, 1);

INSERT INTO `ai_chat_sessions` (`id`, `user_id`, `session_title`, `context_json`) VALUES
(1, 4, 'Tìm sách lập trình dưới 100k', '{"category":"Công nghệ thông tin","max_price":100000,"min_condition":85}');

INSERT INTO `ai_chat_messages` (`session_id`, `sender`, `message_text`, `detected_intent`, `extracted_filters_json`, `recommended_book_ids`) VALUES
(1, 'USER', 'Tìm giúp mình sách lập trình Java cũ dưới 100k còn mới trên 85%', 'SEARCH_BOOK', '{"keyword":"Java","max_price":100000,"min_condition":85}', NULL),
(1, 'ASSISTANT', 'Mình tìm thấy cuốn "Lập Trình Java Spring Boot Thực Chiến" (độ mới 88%, giá 95.000đ) phù hợp với yêu cầu của bạn.', 'SEARCH_BOOK', '{"keyword":"Java","max_price":100000,"min_condition":85}', '2');
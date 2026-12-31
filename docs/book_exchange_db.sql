-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 06:30 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `book_exchange_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_accept_exchange_safe` (IN `p_exchange_id` BIGINT UNSIGNED, IN `p_receiver_id` BIGINT UNSIGNED, OUT `p_success` TINYINT(1), OUT `p_message` VARCHAR(255))   proc_ex: BEGIN
  DECLARE v_offered_id BIGINT UNSIGNED;
  DECLARE v_requested_id BIGINT UNSIGNED;
  DECLARE v_first_id BIGINT UNSIGNED;
  DECLARE v_second_id BIGINT UNSIGNED;
  DECLARE v_status VARCHAR(20);
  DECLARE v_avail_offered INT DEFAULT 0;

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

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_order_safe` (IN `p_buyer_id` BIGINT UNSIGNED, IN `p_book_id` BIGINT UNSIGNED, IN `p_quantity` INT UNSIGNED, IN `p_shipping_address_id` BIGINT UNSIGNED, IN `p_payment_method` VARCHAR(20), IN `p_idempotency_key` VARCHAR(100), OUT `p_order_id` BIGINT UNSIGNED, OUT `p_message` VARCHAR(255))   proc_label: BEGIN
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

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ai_chat_messages`
--

CREATE TABLE `ai_chat_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `session_id` bigint UNSIGNED NOT NULL,
  `sender` enum('USER','ASSISTANT') COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `detected_intent` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'VD: SEARCH_BOOK, RECOMMEND_EXCHANGE, PRICE_CHECK',
  `extracted_filters_json` text COLLATE utf8mb4_unicode_ci COMMENT 'JSON bộ lọc AI trích xuất từ câu hỏi người dùng',
  `recommended_book_ids` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Danh sách book_id AI đã gợi ý (VD: 1,4,7)',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chat_messages`
--

INSERT INTO `ai_chat_messages` (`id`, `session_id`, `sender`, `message_text`, `detected_intent`, `extracted_filters_json`, `recommended_book_ids`, `created_at`) VALUES
(1, 1, 'USER', 'Tìm giúp mình sách lập trình Java cũ dưới 100k còn mới trên 85%', 'SEARCH_BOOK', '{\"keyword\":\"Java\",\"max_price\":100000,\"min_condition\":85}', NULL, '2026-11-26 13:29:02'),
(2, 1, 'ASSISTANT', 'Mình tìm thấy cuốn \"Lập Trình Java Spring Boot Thực Chiến\" (độ mới 88%, giá 95.000đ) từ Tiệm Sách Sinh Viên rất phù hợp với yêu cầu của bạn.', 'SEARCH_BOOK', '{\"keyword\":\"Java\",\"max_price\":100000,\"min_condition\":85}', '2', '2026-11-26 13:29:02'),
(3, 2, 'USER', 'Mình đang có cuốn Tuổi Trẻ Đáng Giá Bao Nhiêu, có ai đang muốn đổi sách tương tự không?', 'RECOMMEND_EXCHANGE', '{\"owned_book_id\":8,\"listing_type\":\"EXCHANGE\"}', NULL, '2026-11-26 13:29:02'),
(4, 2, 'ASSISTANT', 'Hệ thống Smart Matching tìm thấy bạn Phạm Đức Thắng đang có cuốn \"Cà Phê Cùng Tony\" (mới 89%) và đang tìm đúng cuốn sách của bạn. Điểm tương thích đạt 94%!', 'RECOMMEND_EXCHANGE', '{\"owned_book_id\":8,\"matched_book_id\":9}', '9', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `ai_chat_sessions`
--

CREATE TABLE `ai_chat_sessions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `session_title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT 'Cuộc trò chuyện mới',
  `context_json` text COLLATE utf8mb4_unicode_ci COMMENT 'Lưu JSON ngữ cảnh hội thoại (thể loại, ngân sách, tình trạng sách)',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_chat_sessions`
--

INSERT INTO `ai_chat_sessions` (`id`, `user_id`, `session_title`, `context_json`, `created_at`, `updated_at`) VALUES
(1, 4, 'Tìm sách lập trình dưới 100k', '{\"category\":\"Công nghệ thông tin\",\"max_price\":100000,\"min_condition\":85}', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(2, 6, 'Gợi ý đổi sách kỹ năng sống', '{\"listing_type\":\"EXCHANGE\",\"category\":\"Kỹ năng sống\"}', '2026-11-26 13:29:02', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` bigint UNSIGNED NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL COMMENT 'Chủ sở hữu (Seller hoặc User đăng trao đổi)',
  `shop_id` bigint UNSIGNED DEFAULT NULL COMMENT 'NULL nếu là cá nhân đăng đổi sách',
  `category_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isbn` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publisher` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publish_year` smallint UNSIGNED DEFAULT NULL,
  `book_condition` enum('NEW','LIKE_NEW','GOOD','FAIR') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GOOD',
  `condition_percent` tinyint UNSIGNED NOT NULL DEFAULT '90' COMMENT 'Độ mới ước tính (%)',
  `listing_type` enum('SELL','EXCHANGE','BOTH') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BOTH',
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock_quantity` int UNSIGNED NOT NULL DEFAULT '1' COMMENT 'Tổng tồn kho khả dụng',
  `reserved_quantity` int UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Số lượng đang bị giữ chỗ bởi giao dịch chưa hoàn tất',
  `version` int UNSIGNED NOT NULL DEFAULT '1' COMMENT 'Phiên bản phục vụ Optimistic Locking chống ghi đè',
  `description` text COLLATE utf8mb4_unicode_ci,
  `approval_status` enum('PENDING','APPROVED','REJECTED','HIDDEN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `owner_id`, `shop_id`, `category_id`, `title`, `author`, `isbn`, `publisher`, `publish_year`, `book_condition`, `condition_percent`, `listing_type`, `price`, `stock_quantity`, `reserved_quantity`, `version`, `description`, `approval_status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 1, 'Clean Code - Mã Sạch', 'Robert C. Martin', '9780132350884', 'NXB Dân Trí', 2022, 'LIKE_NEW', 95, 'SELL', 185000.00, 5, 0, 1, 'Sách bản dịch tiếng Việt chuẩn, giấy đẹp, không gạch chú thích.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(2, 3, 2, 1, 'Lập Trình Java Spring Boot Thực Chiến', 'Nhiều Tác Giả', '9786043001122', 'NXB Bách Khoa', 2023, 'GOOD', 88, 'BOTH', 95000.00, 4, 0, 1, 'Giáo trình thực hành Spring Boot, JPA và MySQL dành cho sinh viên CNTT.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(3, 4, NULL, 3, 'Đắc Nhân Tâm', 'Dale Carnegie', '9786041009988', 'NXB Tổng Hợp', 2021, 'LIKE_NEW', 92, 'EXCHANGE', 65000.00, 1, 0, 1, 'Sách bọc bìa cẩn thận, muốn đổi lấy sách Nhà Giả Kim hoặc sách văn học.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(4, 5, NULL, 4, 'Nhà Giả Kim', 'Paulo Coelho', '9786041007766', 'NXB Hội Nhà Văn', 2022, 'GOOD', 90, 'EXCHANGE', 60000.00, 1, 0, 1, 'Sách giữ kỹ, không quăn mép, muốn đổi lấy Đắc Nhân Tâm.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(5, 2, 1, 1, 'Designing Data-Intensive Applications', 'Martin Kleppmann', '9781449373320', 'O\'Reilly Media', 2021, 'LIKE_NEW', 96, 'SELL', 420000.00, 3, 0, 1, 'Sách tiếng Anh bản in giấy ngà chống lóa, kinh điển về hệ thống phân tán.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(6, 2, 1, 2, 'Tâm Lý Học Về Tiền', 'Morgan Housel', '9786043440123', 'NXB Dân Trí', 2023, 'NEW', 100, 'SELL', 115000.00, 10, 0, 1, 'Sách mới nguyên seal 100%, phù hợp người mới tìm hiểu tài chính cá nhân.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(7, 3, 2, 1, 'Cấu Trúc Dữ Liệu Và Giải Thuật', 'Đỗ Xuân Lôi', '9786046712345', 'NXB Đại Học Quốc Gia', 2020, 'FAIR', 78, 'BOTH', 45000.00, 6, 0, 1, 'Giáo trình có ghi chú bút chì nhẹ ở chương cây nhị phân, giá siêu rẻ cho sinh viên.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(8, 6, NULL, 5, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 'Rosie Nguyễn', '9786045381234', 'NXB Hội Nhà Văn', 2022, 'LIKE_NEW', 94, 'EXCHANGE', 70000.00, 1, 0, 1, 'Muốn đổi lấy sách Cà Phê Cùng Tony hoặc sách kỹ năng sống.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(9, 7, NULL, 3, 'Cà Phê Cùng Tony', 'Tony Buổi Sáng', '9786041089123', 'NXB Trẻ', 2021, 'GOOD', 89, 'EXCHANGE', 68000.00, 1, 0, 1, 'Sách còn mới, muốn giao lưu đổi lấy Tuổi Trẻ Đáng Giá Bao Nhiêu.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(10, 2, 1, 7, 'Sapiens: Lược Sử Loài Người', 'Yuval Noah Harari', '9786043445678', 'NXB Tri Thức', 2022, 'LIKE_NEW', 93, 'BOTH', 160000.00, 4, 0, 1, 'Bản bìa mềm tái bản 2022, không gấp gáy.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(11, 3, 2, 6, 'Cambridge IELTS 18 Academic', 'Cambridge University Press', '9781009273343', 'Cambridge', 2023, 'LIKE_NEW', 95, 'SELL', 130000.00, 8, 0, 1, 'Sách kèm file nghe đầy đủ, chưa làm bài tập vào sách.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(12, 9, NULL, 1, 'Nhập Môn Lập Trình Python & AI', 'Nguyễn Văn An', '9786048091122', 'NXB Khoa Học Kỹ Thuật', 2024, 'LIKE_NEW', 97, 'BOTH', 110000.00, 1, 1, 2, 'Đang giữ chỗ cho kèo trao đổi EXC-20261124-002 với Minh Anh.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(13, 4, NULL, 4, 'Cây Cam Ngọt Của Tôi', 'José Mauro de Vasconcelos', '9786043449911', 'NXB Hội Nhà Văn', 2023, 'LIKE_NEW', 95, 'EXCHANGE', 85000.00, 1, 1, 2, 'Đang giữ chỗ cho kèo trao đổi EXC-20261124-002 với Quốc Bảo.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(14, 6, NULL, 4, 'Hoàng Tử Bé', 'Antoine de Saint-Exupéry', '9786041145678', 'NXB Kim Đồng', 2022, 'GOOD', 87, 'BOTH', 55000.00, 2, 0, 1, 'Bản in màu minh họa đẹp, nhận bán hoặc đổi truyện ngắn.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(15, 7, NULL, 8, 'Thám Tử Lừng Danh Conan - Tập 100', 'Gosho Aoyama', '9786042241000', 'NXB Kim Đồng', 2023, 'NEW', 99, 'SELL', 25000.00, 2, 0, 1, 'Bản sưu tầm kèm bookmark kỷ niệm tập 100.', 'APPROVED', '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(16, 8, 3, 5, 'Đàn Ông Sao Hỏa Đàn Bà Sao Kim', 'John Gray', '9786041198765', 'NXB Tổng Hợp', 2022, 'LIKE_NEW', 95, 'SELL', 98000.00, 3, 0, 1, 'Chờ Admin duyệt gian hàng và đầu sách.', 'PENDING', '2026-11-26 13:29:02', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `book_images`
--

CREATE TABLE `book_images` (
  `id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED NOT NULL,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` tinyint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `book_images`
--

INSERT INTO `book_images` (`id`, `book_id`, `image_url`, `is_primary`, `sort_order`) VALUES
(1, 1, 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=600', 1, 1),
(2, 1, 'https://images.unsplash.com/photo-1589998059171-988d887df646?w=600', 0, 2),
(3, 2, 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600', 1, 1),
(4, 3, 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600', 1, 1),
(5, 4, 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=600', 1, 1),
(6, 5, 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600', 1, 1),
(7, 6, 'https://images.unsplash.com/photo-1553729459-efe14ef6055d?w=600', 1, 1),
(8, 7, 'https://images.unsplash.com/photo-1516979187457-637abb4f9353?w=600', 1, 1),
(9, 8, 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=600', 1, 1),
(10, 9, 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600', 1, 1),
(11, 10, 'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?w=600', 1, 1),
(12, 11, 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=600', 1, 1),
(13, 12, 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?w=600', 1, 1),
(14, 13, 'https://images.unsplash.com/photo-1519682337058-a94d519337bc?w=600', 1, 1),
(15, 14, 'https://images.unsplash.com/photo-1476275466078-4007374efbbe?w=600', 1, 1),
(16, 15, 'https://images.unsplash.com/photo-1614728263952-84ea256f9679?w=600', 1, 1),
(17, 16, 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=600', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `user_id`, `book_id`, `quantity`, `created_at`) VALUES
(1, 4, 1, 1, '2026-11-26 13:29:02'),
(2, 4, 6, 1, '2026-11-26 13:29:02'),
(3, 5, 2, 1, '2026-11-26 13:29:02'),
(4, 7, 5, 1, '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Công nghệ thông tin', 'cong-nghe-thong-tin', 'Sách lập trình, cơ sở dữ liệu, AI, kỹ nghệ phần mềm', '2026-11-26 13:29:02'),
(2, 'Kinh tế - Quản trị', 'kinh-te-quan-tri', 'Sách kinh doanh, tài chính, khởi nghiệp, marketing', '2026-11-26 13:29:02'),
(3, 'Kỹ năng sống', 'ky-nang-song', 'Sách phát triển bản thân, tư duy, quản lý thời gian', '2026-11-26 13:29:02'),
(4, 'Văn học', 'van-hoc', 'Tiểu thuyết, truyện ngắn, văn học kinh điển trong và ngoài nước', '2026-11-26 13:29:02'),
(5, 'Tâm lý học', 'tam-ly-hoc', 'Tâm lý học hành vi, chữa lành, thấu hiểu bản thân', '2026-11-26 13:29:02'),
(6, 'Ngoại ngữ', 'ngoai-ngu', 'Sách luyện thi IELTS, TOEIC, ngữ pháp và từ vựng', '2026-11-26 13:29:02'),
(7, 'Khoa học - Lịch sử', 'khoa-hoc-lich-su', 'Lịch sử văn minh nhân loại, khoa học thường thức', '2026-11-26 13:29:02'),
(8, 'Truyện tranh - Light Novel', 'truyen-tranh-light-novel', 'Manga, Light Novel sưu tầm bản đẹp', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id` bigint UNSIGNED NOT NULL,
  `user_one_id` bigint UNSIGNED NOT NULL,
  `user_two_id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_conversations`
--

INSERT INTO `chat_conversations` (`id`, `user_one_id`, `user_two_id`, `book_id`, `created_at`) VALUES
(1, 4, 5, 4, '2026-11-26 13:29:02'),
(2, 9, 4, 13, '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `conversation_id` bigint UNSIGNED NOT NULL,
  `sender_id` bigint UNSIGNED NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `conversation_id`, `sender_id`, `content`, `is_read`, `created_at`) VALUES
(1, 1, 4, 'Chào Nam, cuốn Nhà Giả Kim của bạn còn không? Mình muốn đổi bằng Đắc Nhân Tâm bản bìa cứng.', 1, '2026-11-20 09:55:00'),
(2, 1, 5, 'Chào Minh Anh, sách mình vẫn còn nhé! Mình cũng đang tìm Đắc Nhân Tâm, bạn gửi yêu cầu đổi giúp mình nha.', 1, '2026-11-20 09:58:00'),
(3, 2, 9, 'Mình đã xác nhận gửi sách Python & AI rồi nhé, mai mình ghé Thủ Đức giao trực tiếp cho bạn.', 0, '2026-11-25 19:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` bigint UNSIGNED NOT NULL,
  `reporter_id` bigint UNSIGNED NOT NULL,
  `reported_user_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `exchange_id` bigint UNSIGNED DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `evidence_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('OPEN','IN_REVIEW','RESOLVED','REJECTED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OPEN',
  `admin_note` text COLLATE utf8mb4_unicode_ci,
  `resolved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `reporter_id`, `reported_user_id`, `order_id`, `exchange_id`, `reason`, `evidence_url`, `status`, `admin_note`, `resolved_by`, `created_at`, `updated_at`) VALUES
(1, 5, 10, NULL, NULL, 'Tài khoản này nhắn tin spam quảng cáo link lạ trong phần trao đổi sách.', 'https://example.com/evidence/spam-chat-01.png', 'RESOLVED', 'Đã xác minh vi phạm và khóa vĩnh viễn tài khoản vi phạm.', 1, '2026-11-26 13:29:02', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `exchange_requests`
--

CREATE TABLE `exchange_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `exchange_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_id` bigint UNSIGNED NOT NULL COMMENT 'Người gửi đề nghị đổi',
  `receiver_id` bigint UNSIGNED NOT NULL COMMENT 'Chủ cuốn sách được hỏi đổi',
  `offered_book_id` bigint UNSIGNED NOT NULL COMMENT 'Sách người gửi mang ra đổi',
  `requested_book_id` bigint UNSIGNED NOT NULL COMMENT 'Sách muốn nhận về',
  `cash_difference` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Số tiền bù chênh lệch (nếu có)',
  `status` enum('PENDING','ACCEPTED','REJECTED','IN_PROGRESS','COMPLETED','CANCELLED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `requester_confirmed` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Xác nhận đã nhận sách từ phía người đề nghị',
  `receiver_confirmed` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Xác nhận đã nhận sách từ phía người nhận',
  `match_score` decimal(5,2) DEFAULT NULL COMMENT 'Điểm tương thích từ Smart Matching (0-100)',
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exchange_requests`
--

INSERT INTO `exchange_requests` (`id`, `exchange_code`, `requester_id`, `receiver_id`, `offered_book_id`, `requested_book_id`, `cash_difference`, `status`, `requester_confirmed`, `receiver_confirmed`, `match_score`, `note`, `created_at`, `updated_at`) VALUES
(1, 'EXC-20261120-001', 4, 5, 3, 4, 0.00, 'PENDING', 0, 0, 96.50, 'Chào Nam, mình có cuốn Đắc Nhân Tâm mới 92%, mình đổi ngang với Nhà Giả Kim của bạn nhé!', '2026-11-20 10:00:00', '2026-11-26 13:29:02'),
(2, 'EXC-20261124-002', 9, 4, 12, 13, 25000.00, 'ACCEPTED', 1, 0, 88.00, 'Mình đổi sách Python & AI lấy Cây Cam Ngọt Của Tôi, bạn bù 25k cà phê nhé.', '2026-11-24 15:30:00', '2026-11-26 13:29:02'),
(3, 'EXC-20261112-003', 6, 7, 14, 15, 30000.00, 'COMPLETED', 1, 1, 82.00, 'Đã gặp trực tiếp tại quán cà phê Quận 10 để trao đổi thành công.', '2026-11-12 17:00:00', '2026-11-26 13:29:02'),
(4, 'EXC-SM-20261202013114-912', 4, 5, 3, 4, 5000.00, 'PENDING', 0, 0, 95.00, 'Được tạo từ hệ thống Ghép đôi trao đổi thông minh (Smart Matching)', '2026-12-02 01:31:14', '2026-12-02 01:31:14'),
(5, 'EXC-SM-20261202013139-396', 6, 7, 8, 9, 2000.00, 'PENDING', 0, 0, 95.00, 'Được tạo từ hệ thống Ghép đôi trao đổi thông minh (Smart Matching)', '2026-12-02 01:31:39', '2026-12-02 01:31:39');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_locks`
--

CREATE TABLE `inventory_locks` (
  `id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `lock_type` enum('ORDER','EXCHANGE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `locked_quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Mã chống gửi trùng request khi bấm đặt nhiều lần',
  `status` enum('ACTIVE','COMMITTED','RELEASED','EXPIRED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_locks`
--

INSERT INTO `inventory_locks` (`id`, `book_id`, `user_id`, `lock_type`, `locked_quantity`, `idempotency_key`, `status`, `expires_at`, `created_at`) VALUES
(1, 1, 4, 'ORDER', 1, 'IDEMP-ORD-4-1-20261110', 'COMMITTED', '2026-11-10 09:45:00', '2026-11-26 13:29:02'),
(2, 6, 4, 'ORDER', 1, 'IDEMP-ORD-4-6-20261110', 'COMMITTED', '2026-11-10 09:45:00', '2026-11-26 13:29:02'),
(3, 2, 5, 'ORDER', 1, 'IDEMP-ORD-5-2-20261118', 'COMMITTED', '2026-11-18 14:30:00', '2026-11-26 13:29:02'),
(4, 12, 9, 'EXCHANGE', 1, 'IDEMP-EXC-9-12-20261124', 'ACTIVE', '2026-12-01 15:30:00', '2026-11-26 13:29:02'),
(5, 13, 4, 'EXCHANGE', 1, 'IDEMP-EXC-4-13-20261124', 'ACTIVE', '2026-12-01 15:30:00', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `type` enum('ORDER','EXCHANGE','SMART_MATCH','CHAT','SYSTEM') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SYSTEM',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `content`, `reference_id`, `is_read`, `created_at`) VALUES
(1, 5, 'EXCHANGE', 'Yêu cầu trao đổi sách mới', 'Nguyễn Minh Anh đã gửi đề nghị đổi \"Đắc Nhân Tâm\" lấy \"Nhà Giả Kim\" của bạn.', 1, 0, '2026-11-26 13:29:02'),
(2, 6, 'SMART_MATCH', 'Tìm thấy kèo đổi sách khớp 94%!', 'Phạm Đức Thắng đang có \"Cà Phê Cùng Tony\" và muốn tìm \"Tuổi Trẻ Đáng Giá Bao Nhiêu\" của bạn.', 2, 0, '2026-11-26 13:29:02'),
(3, 5, 'ORDER', 'Đơn hàng đang được giao', 'Đơn hàng ORD-20261118141500-5 từ Tiệm Sách Sinh Viên đã được bàn giao cho đơn vị vận chuyển.', 2, 1, '2026-11-26 13:29:02'),
(4, 9, 'EXCHANGE', 'Đề nghị trao đổi được chấp nhận', 'Nguyễn Minh Anh đã chấp nhận yêu cầu trao đổi mã EXC-20261124-002.', 2, 1, '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `order_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_id` bigint UNSIGNED NOT NULL,
  `seller_id` bigint UNSIGNED NOT NULL,
  `shipping_address_id` bigint UNSIGNED DEFAULT NULL,
  `voucher_id` bigint UNSIGNED DEFAULT NULL,
  `subtotal_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` enum('COD','BANK_TRANSFER','EWALLET') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COD',
  `payment_status` enum('UNPAID','PAID','REFUNDED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UNPAID',
  `order_status` enum('PENDING','CONFIRMED','SHIPPING','COMPLETED','CANCELLED','RETURNED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `buyer_id`, `seller_id`, `shipping_address_id`, `voucher_id`, `subtotal_amount`, `discount_amount`, `shipping_fee`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `note`, `created_at`, `updated_at`) VALUES
(1, 'ORD-20261110093000-4', 4, 2, 1, 1, 300000.00, 20000.00, 20000.00, 300000.00, 'BANK_TRANSFER', 'PAID', 'COMPLETED', 'Giao giờ hành chính giúp mình nhé.', '2026-11-10 09:30:00', '2026-11-26 13:29:02'),
(2, 'ORD-20261118141500-5', 5, 3, 3, 2, 95000.00, 14250.00, 15000.00, 95750.00, 'COD', 'UNPAID', 'SHIPPING', 'Gọi điện trước khi giao 15 phút.', '2026-11-18 14:15:00', '2026-11-26 13:29:02'),
(3, 'ORD-20261123102000-6', 6, 2, 4, NULL, 160000.00, 0.00, 20000.00, 180000.00, 'EWALLET', 'PAID', 'CONFIRMED', 'Đóng gói chống sốc kỹ giúp mình.', '2026-11-23 10:20:00', '2026-11-26 13:29:02'),
(4, 'ORD-20261125164500-9', 9, 3, 6, NULL, 130000.00, 0.00, 20000.00, 150000.00, 'COD', 'UNPAID', 'CANCELLED', 'Đặt nhầm phiên bản sách, xin hủy đơn.', '2026-11-25 16:45:00', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `book_id`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 1, 1, 185000.00, 185000.00),
(2, 1, 6, 1, 115000.00, 115000.00),
(3, 2, 2, 1, 95000.00, 95000.00),
(4, 3, 10, 1, 160000.00, 160000.00),
(5, 4, 11, 1, 130000.00, 130000.00);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` bigint UNSIGNED NOT NULL,
  `reviewer_id` bigint UNSIGNED NOT NULL,
  `target_user_id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `exchange_id` bigint UNSIGNED DEFAULT NULL,
  `rating` tinyint UNSIGNED NOT NULL COMMENT '1 đến 5 sao',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `reviewer_id`, `target_user_id`, `book_id`, `order_id`, `exchange_id`, `rating`, `comment`, `created_at`) VALUES
(1, 4, 2, 1, 1, NULL, 5, 'Sách Clean Code gói cực kỳ cẩn thận, giấy đẹp như mới, giao hàng nhanh.', '2026-11-26 13:29:02'),
(2, 4, 2, 6, 1, NULL, 5, 'Sách nguyên seal chuẩn nhà xuất bản, shop tư vấn nhiệt tình.', '2026-11-26 13:29:02'),
(3, 6, 7, 15, NULL, 3, 5, 'Bạn Thắng rất đúng hẹn, truyện Conan bản kỷ niệm giữ rất mới!', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `shops`
--

CREATE TABLE `shops` (
  `id` bigint UNSIGNED NOT NULL,
  `seller_id` bigint UNSIGNED NOT NULL,
  `shop_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `pickup_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` enum('PENDING','APPROVED','REJECTED','SUSPENDED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `rating_avg` decimal(3,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shops`
--

INSERT INTO `shops` (`id`, `seller_id`, `shop_name`, `description`, `pickup_address`, `approval_status`, `approved_by`, `rating_avg`, `created_at`, `updated_at`) VALUES
(1, 2, 'Nhà Sách Cũ Sài Gòn', 'Chuyên sách công nghệ, kinh tế và văn học đã qua sử dụng chất lượng cao, kiểm định kỹ trước khi giao.', '123 Nguyễn Văn Cừ, Quận 5, TP.HCM', 'APPROVED', 1, 4.92, '2026-11-26 13:29:02', '2026-11-26 13:29:02'),
(2, 3, 'Tiệm Sách Sinh Viên', 'Mua bán & trao đổi giáo trình đại học, sách kỹ năng giá sinh viên khu vực Làng Đại học.', '45 Võ Văn Ngân, TP. Thủ Đức, TP.HCM', 'APPROVED', 1, 4.85, '2026-11-26 13:29:02', '2026-12-02 03:43:58'),
(3, 8, 'Góc Sách Nhỏ Hà Nội', 'Sách ngoại văn, tiểu thuyết trinh thám và tâm lý học chọn lọc.', '88 Xuân Thủy, Quận Cầu Giấy, Hà Nội', 'PENDING', NULL, 0.00, '2026-11-26 13:29:02', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `smart_match_suggestions`
--

CREATE TABLE `smart_match_suggestions` (
  `id` bigint UNSIGNED NOT NULL,
  `user_a_id` bigint UNSIGNED NOT NULL,
  `book_a_id` bigint UNSIGNED NOT NULL COMMENT 'Sách user A đang có',
  `user_b_id` bigint UNSIGNED NOT NULL,
  `book_b_id` bigint UNSIGNED NOT NULL COMMENT 'Sách user B đang có',
  `match_type` enum('DIRECT_1_1','CYCLE_3_WAY') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DIRECT_1_1',
  `match_score` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT 'Điểm khớp (0 - 100)',
  `match_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'VD: Khớp chính xác ISBN & chênh lệch giá < 15%',
  `status` enum('SUGGESTED','VIEWED','CONVERTED','DISMISSED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SUGGESTED',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `smart_match_suggestions`
--

INSERT INTO `smart_match_suggestions` (`id`, `user_a_id`, `book_a_id`, `user_b_id`, `book_b_id`, `match_type`, `match_score`, `match_reason`, `status`, `created_at`) VALUES
(1, 4, 3, 5, 4, 'DIRECT_1_1', 96.50, 'Khớp chính xác 100% ISBN chéo 2 chiều, chênh lệch giá chỉ 5.000đ, cùng khu vực TP. Thủ Đức.', 'CONVERTED', '2026-11-26 13:29:02'),
(2, 6, 8, 7, 9, 'DIRECT_1_1', 94.00, 'Khớp chính xác tên sách & ISBN trong Wishlist, độ mới đều đạt trên 89%.', 'SUGGESTED', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_audit_logs`
--

CREATE TABLE `transaction_audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `action_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'VD: CREATE_ORDER_SAFE, ACCEPT_EXCHANGE, LOCK_USER, APPROVE_BOOK',
  `entity_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'VD: ORDER, EXCHANGE, BOOK, USER',
  `entity_id` bigint UNSIGNED NOT NULL,
  `old_value` text COLLATE utf8mb4_unicode_ci,
  `new_value` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaction_audit_logs`
--

INSERT INTO `transaction_audit_logs` (`id`, `actor_id`, `action_type`, `entity_type`, `entity_id`, `old_value`, `new_value`, `created_at`) VALUES
(1, 1, 'APPROVE_SHOP', 'SHOP', 1, 'approval_status=PENDING', 'approval_status=APPROVED', '2026-11-26 13:29:02'),
(2, 1, 'APPROVE_SHOP', 'SHOP', 2, 'approval_status=PENDING', 'approval_status=APPROVED', '2026-11-26 13:29:02'),
(3, 4, 'CREATE_ORDER_SAFE', 'ORDER', 1, NULL, 'order_code=ORD-20261110093000-4, total=300000', '2026-11-26 13:29:02'),
(4, 4, 'ACCEPT_EXCHANGE_SAFE', 'EXCHANGE', 2, 'status=PENDING', 'status=ACCEPTED', '2026-11-26 13:29:02'),
(5, 1, 'LOCK_USER', 'USER', 10, 'status=ACTIVE', 'status=LOCKED (Vi phạm đăng tin rác nhiều lần)', '2026-11-26 13:29:02'),
(6, 1, 'UPDATE_CATEGORY', 'CATEGORY', 8, 'Tên: Truyện tranh - Light Novel, Slug: truyen-tranh-light-novel', 'Tên: Truyện tranh - Light Novel, Slug: truyen-tranh-light-novel', '2026-11-26 06:46:00'),
(7, 1, 'UPDATE_VOUCHER', 'VOUCHER', 2, 'code=SINHVIEN15, val=15.00, active=1', 'code=SINHVIEN15, val=15.00, active=1', '2026-11-26 06:46:49'),
(8, 1, 'UPDATE_VOUCHER', 'VOUCHER', 2, 'code=SINHVIEN15, val=15.00, active=1', 'code=SINHVIEN15, val=15.00, active=1', '2026-11-26 06:57:21'),
(9, 1, 'CREATE_EXCHANGE_FROM_SMART_MATCH', 'EXCHANGE', 4, NULL, 'Mã đổi: EXC-SM-20261202013114-912, Khớp: Sách 3 <-> Sách 4', '2026-12-02 01:31:14'),
(10, 1, 'CREATE_EXCHANGE_FROM_SMART_MATCH', 'EXCHANGE', 5, NULL, 'Mã đổi: EXC-SM-20261202013139-396, Khớp: Sách 8 <-> Sách 9', '2026-12-02 01:31:39'),
(11, 1, 'LOCK_USER', 'USER', 9, 'status=ACTIVE', 'status=LOCKED', '2026-12-02 03:42:34'),
(12, 1, 'LOCK_USER', 'USER', 9, 'status=LOCKED', 'status=ACTIVE', '2026-12-02 03:42:38'),
(13, 1, 'APPROVE_SHOP', 'SHOP', 2, 'approval_status=APPROVED', 'approval_status=SUSPENDED', '2026-12-02 03:43:52'),
(14, 1, 'APPROVE_SHOP', 'SHOP', 2, 'approval_status=SUSPENDED', 'approval_status=APPROVED', '2026-12-02 03:43:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('USER','SELLER','ADMIN') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USER',
  `status` enum('ACTIVE','LOCKED','PENDING') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `trust_score` decimal(4,2) NOT NULL DEFAULT '5.00' COMMENT 'Điểm uy tín giao dịch (0.00 - 5.00)',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `avatar_url`, `role`, `status`, `trust_score`, `created_at`, `updated_at`) VALUES
(1, 'Quản trị hệ thống', 'admin@bookswap.vn', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwDgwT6SIeMWkbK', '0901000001', 'https://api.dicebear.com/7.x/avataaars/svg?seed=admin', 'ADMIN', 'ACTIVE', 5.00, '2026-08-01 08:00:00', '2026-12-03 13:23:11'),
(2, 'Nhà Sách Cũ Sài Gòn', 'seller1@bookswap.vn', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0902000002', 'https://api.dicebear.com/7.x/avataaars/svg?seed=seller1', 'SELLER', 'ACTIVE', 4.92, '2026-08-05 09:30:00', '2026-11-26 13:29:02'),
(3, 'Tiệm Sách Sinh Viên', 'seller2@bookswap.vn', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0902000003', 'https://api.dicebear.com/7.x/avataaars/svg?seed=seller2', 'SELLER', 'ACTIVE', 4.85, '2026-08-10 10:15:00', '2026-11-26 13:29:02'),
(4, 'Nguyễn Minh Anh', 'minhanh@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000004', 'https://api.dicebear.com/7.x/avataaars/svg?seed=minhanh', 'USER', 'ACTIVE', 4.95, '2026-08-15 14:20:00', '2026-11-26 13:29:02'),
(5, 'Trần Hoàng Nam', 'hoangnam@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000005', 'https://api.dicebear.com/7.x/avataaars/svg?seed=hoangnam', 'USER', 'ACTIVE', 4.88, '2026-08-18 16:45:00', '2026-11-26 13:29:02'),
(6, 'Lê Thu Hà', 'thuha.booklover@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000006', 'https://api.dicebear.com/7.x/avataaars/svg?seed=thuha', 'USER', 'ACTIVE', 4.90, '2026-09-01 09:00:00', '2026-11-26 13:29:02'),
(7, 'Phạm Đức Thắng', 'ducthang.it@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000007', 'https://api.dicebear.com/7.x/avataaars/svg?seed=ducthang', 'USER', 'ACTIVE', 4.75, '2026-09-05 11:10:00', '2026-11-26 13:29:02'),
(8, 'Góc Sách Nhỏ Hà Nội', 'seller3@bookswap.vn', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0902000008', 'https://api.dicebear.com/7.x/avataaars/svg?seed=seller3', 'SELLER', 'PENDING', 5.00, '2026-11-20 13:00:00', '2026-11-26 13:29:02'),
(9, 'Võ Quốc Bảo', 'quocbao.dev@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000009', 'https://api.dicebear.com/7.x/avataaars/svg?seed=quocbao', 'USER', 'ACTIVE', 4.80, '2026-09-12 18:30:00', '2026-12-02 03:42:38'),
(10, 'Đặng Gia Hân', 'giahan.spam@gmail.com', '$2y$10$jW9VogrzR/IycB8UaXK2EumFcKVrAIWnh3CcAUdwT6SIeMWkbK', '0903000010', 'https://api.dicebear.com/7.x/avataaars/svg?seed=giahan', 'USER', 'LOCKED', 2.10, '2026-09-20 20:00:00', '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recipient_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ward` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `street_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `recipient_name`, `phone`, `province`, `district`, `ward`, `street_address`, `is_default`, `created_at`) VALUES
(1, 4, 'Nguyễn Minh Anh', '0903000004', 'TP. Hồ Chí Minh', 'TP. Thủ Đức', 'Phường Phước Long B', '20 Tăng Nhơn Phú', 1, '2026-11-26 13:29:02'),
(2, 4, 'Nguyễn Minh Anh (Cơ quan)', '0903000004', 'TP. Hồ Chí Minh', 'Quận 1', 'Phường Bến Nghé', '68 Nguyễn Huệ', 0, '2026-11-26 13:29:02'),
(3, 5, 'Trần Hoàng Nam', '0903000005', 'TP. Hồ Chí Minh', 'TP. Thủ Đức', 'Phường Hiệp Phú', '102 Lê Văn Việt', 1, '2026-11-26 13:29:02'),
(4, 6, 'Lê Thu Hà', '0903000006', 'TP. Hồ Chí Minh', 'Quận Bình Thạnh', 'Phường 25', '150 Điện Biên Phủ', 1, '2026-11-26 13:29:02'),
(5, 7, 'Phạm Đức Thắng', '0903000007', 'TP. Hồ Chí Minh', 'Quận 10', 'Phường 12', '285 Cách Mạng Tháng 8', 1, '2026-11-26 13:29:02'),
(6, 9, 'Võ Quốc Bảo', '0903000009', 'TP. Hồ Chí Minh', 'Quận 7', 'Phường Tân Phong', '456 Nguyễn Hữu Thọ', 1, '2026-11-26 13:29:02');

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_type` enum('PERCENT','FIXED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'FIXED',
  `discount_value` decimal(12,2) NOT NULL,
  `min_order_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `max_uses` int UNSIGNED NOT NULL DEFAULT '100',
  `used_count` int UNSIGNED NOT NULL DEFAULT '0',
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`id`, `code`, `discount_type`, `discount_value`, `min_order_amount`, `max_uses`, `used_count`, `start_at`, `end_at`, `is_active`, `created_by`) VALUES
(1, 'BOOKSWAP20K', 'FIXED', 20000.00, 100000.00, 200, 2, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1, 1),
(2, 'SINHVIEN15', 'PERCENT', 15.00, 80000.00, 500, 1, '2026-09-01 00:00:00', '2026-12-31 23:59:00', 1, 1),
(3, 'FREESHIP30K', 'FIXED', 30000.00, 250000.00, 100, 0, '2026-11-01 00:00:00', '2026-12-31 23:59:59', 1, 1);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_smart_exchange_matches`
-- (See below for the actual view)
--
CREATE TABLE `v_smart_exchange_matches` (
`book_a_id` bigint unsigned
,`book_a_price` decimal(12,2)
,`book_a_title` varchar(255)
,`book_b_id` bigint unsigned
,`book_b_price` decimal(12,2)
,`book_b_title` varchar(255)
,`price_diff` decimal(13,2)
,`user_a_id` bigint unsigned
,`user_a_name` varchar(120)
,`user_b_id` bigint unsigned
,`user_b_name` varchar(120)
);

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `book_id` bigint UNSIGNED DEFAULT NULL COMMENT 'Liên kết sách cụ thể nếu người dùng bấm Yêu thích',
  `desired_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Tên sách mong muốn để thuật toán ghép đôi',
  `desired_author` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `desired_isbn` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` bigint UNSIGNED DEFAULT NULL,
  `min_condition_percent` tinyint UNSIGNED NOT NULL DEFAULT '70',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlists`
--

INSERT INTO `wishlists` (`id`, `user_id`, `book_id`, `desired_title`, `desired_author`, `desired_isbn`, `category_id`, `min_condition_percent`, `created_at`) VALUES
(1, 4, 4, 'Nhà Giả Kim', 'Paulo Coelho', '9786041007766', 4, 80, '2026-11-26 13:29:02'),
(2, 5, 3, 'Đắc Nhân Tâm', 'Dale Carnegie', '9786041009988', 3, 80, '2026-11-26 13:29:02'),
(3, 6, 9, 'Cà Phê Cùng Tony', 'Tony Buổi Sáng', '9786041089123', 3, 85, '2026-11-26 13:29:02'),
(4, 7, 8, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 'Rosie Nguyễn', '9786045381234', 5, 85, '2026-11-26 13:29:02'),
(5, 9, 1, 'Clean Code - Mã Sạch', 'Robert C. Martin', '9780132350884', 1, 90, '2026-11-26 13:29:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ai_messages_session` (`session_id`,`created_at`);

--
-- Indexes for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ai_sessions_user` (`user_id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_books_owner` (`owner_id`),
  ADD KEY `idx_books_shop` (`shop_id`),
  ADD KEY `idx_books_category` (`category_id`),
  ADD KEY `idx_books_isbn` (`isbn`),
  ADD KEY `idx_books_filter` (`approval_status`,`listing_type`,`price`);
ALTER TABLE `books` ADD FULLTEXT KEY `ft_books_search` (`title`,`author`,`description`);

--
-- Indexes for table `book_images`
--
ALTER TABLE `book_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_book_images_book` (`book_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_cart_user_book` (`user_id`,`book_id`),
  ADD KEY `fk_cart_book` (`book_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_categories_slug` (`slug`);

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat_conv_users` (`user_one_id`,`user_two_id`),
  ADD KEY `fk_chat_conv_u2` (`user_two_id`),
  ADD KEY `fk_chat_conv_book` (`book_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_chat_msg_conv` (`conversation_id`,`created_at`),
  ADD KEY `fk_chat_msg_sender` (`sender_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_complaints_status` (`status`),
  ADD KEY `fk_complaints_reporter` (`reporter_id`),
  ADD KEY `fk_complaints_reported` (`reported_user_id`),
  ADD KEY `fk_complaints_order` (`order_id`),
  ADD KEY `fk_complaints_exchange` (`exchange_id`),
  ADD KEY `fk_complaints_admin` (`resolved_by`);

--
-- Indexes for table `exchange_requests`
--
ALTER TABLE `exchange_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_exchange_code` (`exchange_code`),
  ADD KEY `idx_exchange_requester` (`requester_id`,`status`),
  ADD KEY `idx_exchange_receiver` (`receiver_id`,`status`),
  ADD KEY `idx_exchange_books` (`offered_book_id`,`requested_book_id`),
  ADD KEY `fk_exchange_requested_book` (`requested_book_id`);

--
-- Indexes for table `inventory_locks`
--
ALTER TABLE `inventory_locks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_inventory_idempotency` (`idempotency_key`),
  ADD KEY `idx_inventory_locks_book_status` (`book_id`,`status`,`expires_at`),
  ADD KEY `fk_inv_locks_user` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_orders_code` (`order_code`),
  ADD KEY `idx_orders_buyer` (`buyer_id`,`order_status`),
  ADD KEY `idx_orders_seller` (`seller_id`,`order_status`),
  ADD KEY `fk_orders_address` (`shipping_address_id`),
  ADD KEY `fk_orders_voucher` (`voucher_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_book` (`book_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_book` (`book_id`),
  ADD KEY `idx_reviews_target` (`target_user_id`),
  ADD KEY `fk_reviews_reviewer` (`reviewer_id`),
  ADD KEY `fk_reviews_order` (`order_id`),
  ADD KEY `fk_reviews_exchange` (`exchange_id`);

--
-- Indexes for table `shops`
--
ALTER TABLE `shops`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_shops_seller` (`seller_id`),
  ADD KEY `idx_shops_status` (`approval_status`),
  ADD KEY `fk_shops_approved_by` (`approved_by`);

--
-- Indexes for table `smart_match_suggestions`
--
ALTER TABLE `smart_match_suggestions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_smart_match_users` (`user_a_id`,`user_b_id`,`status`),
  ADD KEY `fk_sm_book_a` (`book_a_id`),
  ADD KEY `fk_sm_user_b` (`user_b_id`),
  ADD KEY `fk_sm_book_b` (`book_b_id`);

--
-- Indexes for table `transaction_audit_logs`
--
ALTER TABLE `transaction_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_audit_actor` (`actor_id`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_email` (`email`),
  ADD KEY `idx_users_role_status` (`role`,`status`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_addresses_user` (`user_id`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_vouchers_code` (`code`),
  ADD KEY `fk_vouchers_created_by` (`created_by`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wishlists_user` (`user_id`),
  ADD KEY `idx_wishlists_isbn` (`desired_isbn`),
  ADD KEY `idx_wishlists_title` (`desired_title`),
  ADD KEY `fk_wishlists_book` (`book_id`),
  ADD KEY `fk_wishlists_category` (`category_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `book_images`
--
ALTER TABLE `book_images`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exchange_requests`
--
ALTER TABLE `exchange_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventory_locks`
--
ALTER TABLE `inventory_locks`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shops`
--
ALTER TABLE `shops`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `smart_match_suggestions`
--
ALTER TABLE `smart_match_suggestions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transaction_audit_logs`
--
ALTER TABLE `transaction_audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

-- --------------------------------------------------------

--
-- Structure for view `v_smart_exchange_matches`
--
DROP TABLE IF EXISTS `v_smart_exchange_matches`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_smart_exchange_matches`  AS SELECT `b1`.`owner_id` AS `user_a_id`, `u1`.`full_name` AS `user_a_name`, `b1`.`id` AS `book_a_id`, `b1`.`title` AS `book_a_title`, `b1`.`price` AS `book_a_price`, `b2`.`owner_id` AS `user_b_id`, `u2`.`full_name` AS `user_b_name`, `b2`.`id` AS `book_b_id`, `b2`.`title` AS `book_b_title`, `b2`.`price` AS `book_b_price`, abs((`b1`.`price` - `b2`.`price`)) AS `price_diff` FROM (((((`books` `b1` join `users` `u1` on((`u1`.`id` = `b1`.`owner_id`))) join `wishlists` `w1` on((`w1`.`user_id` = `b1`.`owner_id`))) join `books` `b2` on((`b2`.`owner_id` <> `b1`.`owner_id`))) join `users` `u2` on((`u2`.`id` = `b2`.`owner_id`))) join `wishlists` `w2` on((`w2`.`user_id` = `b2`.`owner_id`))) WHERE ((`b1`.`approval_status` = 'APPROVED') AND (`b2`.`approval_status` = 'APPROVED') AND (`b1`.`listing_type` in ('EXCHANGE','BOTH')) AND (`b2`.`listing_type` in ('EXCHANGE','BOTH')) AND ((`b1`.`stock_quantity` - `b1`.`reserved_quantity`) > 0) AND ((`b2`.`stock_quantity` - `b2`.`reserved_quantity`) > 0) AND (`b1`.`owner_id` < `b2`.`owner_id`) AND (((`w1`.`desired_isbn` is not null) AND (`w1`.`desired_isbn` = `b2`.`isbn`)) OR ((`w1`.`desired_title` is not null) AND (`b2`.`title` like concat('%',`w1`.`desired_title`,'%')))) AND (((`w2`.`desired_isbn` is not null) AND (`w2`.`desired_isbn` = `b1`.`isbn`)) OR ((`w2`.`desired_title` is not null) AND (`b1`.`title` like concat('%',`w2`.`desired_title`,'%'))))) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  ADD CONSTRAINT `fk_ai_messages_session` FOREIGN KEY (`session_id`) REFERENCES `ai_chat_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_chat_sessions`
--
ALTER TABLE `ai_chat_sessions`
  ADD CONSTRAINT `fk_ai_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `books`
--
ALTER TABLE `books`
  ADD CONSTRAINT `fk_books_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_books_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_books_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `book_images`
--
ALTER TABLE `book_images`
  ADD CONSTRAINT `fk_book_images_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD CONSTRAINT `fk_chat_conv_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_chat_conv_u1` FOREIGN KEY (`user_one_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_chat_conv_u2` FOREIGN KEY (`user_two_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `fk_chat_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_chat_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `fk_complaints_admin` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_complaints_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `exchange_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_complaints_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_complaints_reported` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_complaints_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exchange_requests`
--
ALTER TABLE `exchange_requests`
  ADD CONSTRAINT `fk_exchange_offered_book` FOREIGN KEY (`offered_book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_exchange_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_exchange_requested_book` FOREIGN KEY (`requested_book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_exchange_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `inventory_locks`
--
ALTER TABLE `inventory_locks`
  ADD CONSTRAINT `fk_inv_locks_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inv_locks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_address` FOREIGN KEY (`shipping_address_id`) REFERENCES `user_addresses` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_orders_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_orders_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_exchange` FOREIGN KEY (`exchange_id`) REFERENCES `exchange_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_target` FOREIGN KEY (`target_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shops`
--
ALTER TABLE `shops`
  ADD CONSTRAINT `fk_shops_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_shops_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `smart_match_suggestions`
--
ALTER TABLE `smart_match_suggestions`
  ADD CONSTRAINT `fk_sm_book_a` FOREIGN KEY (`book_a_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sm_book_b` FOREIGN KEY (`book_b_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sm_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sm_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transaction_audit_logs`
--
ALTER TABLE `transaction_audit_logs`
  ADD CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `fk_user_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD CONSTRAINT `fk_vouchers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `fk_wishlists_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_wishlists_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------
--
-- Table structure for table `book_reviews` (Đánh giá & bình luận sách có duyệt Admin)
--
CREATE TABLE `book_reviews` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approval_status` enum('PENDING','APPROVED','REJECTED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_book_reviews_book_status` (`book_id`, `approval_status`),
  KEY `fk_book_reviews_user` (`user_id`),
  KEY `fk_book_reviews_approver` (`approved_by`),
  CONSTRAINT `fk_book_reviews_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_book_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_book_reviews_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `warehouses` (Kho hàng lưu trữ sách đang bán / trao đổi)
-- Khi giao dịch bán hoặc trao đổi thành công, trừ thẳng `available_quantity` và tăng `sold_quantity` / `exchanged_quantity`
--
CREATE TABLE `warehouses` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` bigint UNSIGNED NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL,
  `shop_id` bigint UNSIGNED DEFAULT NULL,
  `listing_type` enum('SELL','EXCHANGE','BOTH') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SELL',
  `available_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `reserved_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `sold_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `exchanged_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `status` enum('ACTIVE','OUT_OF_STOCK','ARCHIVED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_warehouses_book` (`book_id`),
  KEY `fk_warehouses_owner` (`owner_id`),
  KEY `fk_warehouses_shop` (`shop_id`),
  CONSTRAINT `fk_warehouses_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_warehouses_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_warehouses_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `warehouses` (`book_id`, `owner_id`, `shop_id`, `listing_type`, `available_quantity`, `reserved_quantity`, `sold_quantity`, `exchanged_quantity`, `status`)
SELECT
  `id`,
  `owner_id`,
  `shop_id`,
  `listing_type`,
  GREATEST(0, `stock_quantity` - `reserved_quantity`),
  `reserved_quantity`,
  0,
  0,
  IF(GREATEST(0, `stock_quantity` - `reserved_quantity`) > 0, 'ACTIVE', 'OUT_OF_STOCK')
FROM `books`
ON DUPLICATE KEY UPDATE
  `available_quantity` = VALUES(`available_quantity`),
  `reserved_quantity` = VALUES(`reserved_quantity`),
  `status` = VALUES(`status`);

-- --------------------------------------------------------
--
-- Table structure for table `book_appendices` (Phụ lục sách: mục lục, chương đọc thử, tài liệu đính kèm)
--
CREATE TABLE `book_appendices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` bigint UNSIGNED NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `appendix_type` enum('TABLE_OF_CONTENTS','SAMPLE_CHAPTER','BONUS_MATERIAL','ERRATA','OTHER') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OTHER',
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `file_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_book_appendices_book` (`book_id`, `sort_order`),
  CONSTRAINT `fk_book_appendices_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

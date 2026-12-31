# BookSwap – Hệ thống Mua bán & Trao đổi Sách Cũ

BookSwap là nền tảng kết nối người dùng có nhu cầu mua bán, trao đổi sách cũ và quản lý gian hàng sách, gồm 3 thành phần:
1. **Backend API** (Laravel 13 + Sanctum)
2. **Admin Web CMS** (Laravel Blade)
3. **Mobile App** (React Native / Expo)

---

## Tính năng chính

- **Người dùng (Mobile App):**
  - Đăng ký, đăng nhập, đăng xuất, cập nhật hồ sơ, đổi mật khẩu.
  - Khám phá sách công khai (chỉ hiển thị sách đã duyệt `APPROVED`), tìm kiếm, lọc nâng cao (danh mục, hình thức, tình trạng, khoảng giá) và sắp xếp.
  - Xem chi tiết sách, danh sách cửa hàng (`ShopsScreen`) và chi tiết gian hàng (`ShopDetailScreen`).
  - Đăng bán/trao đổi sách cá nhân, tải lên và xóa ảnh sách.
  - Đặt mua sách, áp dụng mã giảm giá (Voucher), theo dõi và hủy đơn hàng (khi đang `PENDING`), người bán xác nhận/giao/hoàn thành đơn hàng.
  - Gửi, chấp nhận, từ chối, hủy và hoàn thành yêu cầu trao đổi sách.
  - Danh sách yêu thích (Wishlist).
- **Quản trị viên (Admin Web):**
  - Dashboard thống kê tổng quan.
  - Quản lý & kiểm duyệt sách (`PENDING` / `APPROVED` / `REJECTED`).
  - Quản lý danh mục, người dùng, gian hàng, đơn hàng, trao đổi, mã giảm giá (Voucher), gợi ý ghép đôi thông minh (Smart Match) và nhật ký giao dịch (Audit Log).

---

## Công nghệ sử dụng

- **Backend & Admin Web:** PHP 8.3+, Laravel 13, Laravel Sanctum, Blade, MySQL.
- **Mobile App:** React Native, Expo, TypeScript, React Navigation, Axios.

---

## Yêu cầu môi trường

- PHP >= 8.2 (đã kiểm thử trên PHP 8.3.37)
- Composer >= 2.x
- MySQL / MariaDB (hoặc Laragon / XAMPP)
- Node.js >= 18 & npm / pnpm
- Expo Go (trên điện thoại) hoặc Android Emulator / Web Browser

---

## Hướng dẫn cài đặt Database

1. Tạo database mới trong MySQL (ví dụ: `book_exchange_db`, charset `utf8mb4_unicode_ci`).
2. Import file `docs/book_exchange_db.sql` vào database vừa tạo (qua phpMyAdmin, MySQL CLI hoặc Laragon).
3. **Lưu ý:** Không chạy `php artisan migrate:fresh` vì toàn bộ schema và dữ liệu mẫu nghiệp vụ được quản lý trong `docs/book_exchange_db.sql`.

---

## Hướng dẫn chạy Backend & Admin Web

```bash
cd backend
cp .env.example .env
# Cấu hình DB_DATABASE, DB_USERNAME, DB_PASSWORD trong .env
composer install
php artisan key:generate
php artisan storage:link
php artisan serve
```

- **API Base URL:** `http://127.0.0.1:8000/api`
- **Admin Web:** `http://127.0.0.1:8000/admin` (chỉ tài khoản có `role = ADMIN` và `status = ACTIVE` mới đăng nhập được).

---

## Hướng dẫn chạy Mobile App

```bash
cd mobile
npm install
npx expo start
```

- Cấu hình API URL trong `mobile/src/constants/config.ts` (hoặc biến môi trường `EXPO_PUBLIC_API_URL`):
  - **Expo Web:** `http://127.0.0.1:8000/api`
  - **Android Emulator:** `http://10.0.2.2:8000/api`
  - **Thiết bị thật:** `http://<IP-LAN-cua-may-tinh>:8000/api`

---

## Tài khoản Demo

- Dữ liệu mẫu nằm sẵn trong `docs/book_exchange_db.sql` (bảng `users`).
- Tài khoản quản trị có `role = ADMIN`; tài khoản người dùng thường có `role = USER` (có thể đăng ký mới trực tiếp trên Mobile App).

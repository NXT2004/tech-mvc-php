# Trang web bán đồ gỗ mỹ nghệ hiện đại mang thương hiệu WoodFlow - MVC (PHP thuần)

Tổng quan:
 Là một project web thương mại điện tử nhỏ được xây bằng PHP thuần (không dùng framework lớn). Mục tiêu của repo là làm ví dụ/ứng dụng demo cho quản lý sản phẩm, giỏ hàng, đơn hàng, người dùng và tích hợp thanh toán trực tuyến VNPAY của website để tạo cầu nối sản phẩm của doanh nghiệp đến tay người tiêu dùng.

Yêu cầu công nghệ chính:
- PHP (thuần) + Composer
- MySQL (SQL file: `db/db.sql`)
- PHPMailer (vendor)
- Parsedown (markdown)
- VNPAY integration (thư mục `vnpay_php`)

Cấu trúc chính của project:
- `app/` - cấu hình ứng dụng, lớp base và dịch vụ (DB, Mail, App bootstrap...)
- `controllers/` - controllers xử lý request (Admin, Product, Order, User...)
- `models/` - các model tương tác DB
- `public/` - tài nguyên tĩnh (css, js, img, uploads, contracts)
- `views/` - template/HTML views (front/back)
- `vnpay_php/` - code và ví dụ tích hợp VNPAY
- `db/` - chứa file `db.sql` để import database
- `logs/` - log file: mail, vnpay, purchase order...

Yêu cầu:
- PHP 7.2+ (hoặc phiên bản tương thích được cài ext mysqli, mbstring)
- Composer để cài dependency (nếu cần cập nhật vendor)
- MySQL server để import `db/db.sql`

Cài đặt nhanh (local):
1. Sao chép repo vào máy cục bộ.
2. Import database: dùng `db/db.sql` vào MySQL.
3. Cấu hình kết nối DB và các tham số trong `app/config.php` (host, user, pass, dbname).
4. Nếu dùng VNPAY, chỉnh `vnpay_php/config.php` với thông tin merchant/keys.
5. Khởi chạy server PHP cho môi trường development (ví dụ):
   php -S localhost:8000 -t .

6. Mở trình duyệt vào `http://localhost:8000` hoặc cấu hình VirtualHost/Apache.

Các file cấu hình quan trọng:
- `app/config.php` — cấu hình DB và cấu hình ứng dụng cơ bản.
- `vnpay_php/config.php` — cấu hình VNPAY (merchant, secret, return URL...)

Logs:
Các log nằm trong thư mục `logs/` (ví dụ: `mail.log`, `vnpay_return.log`, `purchase_order_create.log`).

Ghi chú cho người phát triển:
- Kiểm tra `composer.json` nếu cần cập nhật dependency.
- Các controller chính nằm trong `controllers/`, model tương ứng trong `models/`.

-----------------Tài khoản quản trị mặc định--------------
Tài khoản admin:
- Username: admin
- Password: 123456

------------Cách dùng và chạy code==================
1. Import sql/db.sql trong database vào MySQL để tạo cơ sở dữ liệu và các bảng.
2. Chỉnh sửa cấu hình DB trong app/DB.php nếu cần.
-> Chỉnh sửa dữ liệu config(vnpay-app), config(app) theo cá nhân khi mở file chạy code .
3. Truy cập vào các site sau để mở trang client hoặc admin:
- Trang quản trị: 
http://localhost//wood-mvc-php/Admin/show
https://jolanda-playful-scarlette.ngrok-free.dev/wood-mvc-php/Admin/show

- Trang người dùng: 
http://localhost//wood-mvc-php/Home/show
https://jolanda-playful-scarlette.ngrok-free.dev/wood-mvc-php/Home/show

------------Các công nghệ hỗ trợ dự án xây dựng website----------------
A. Web Xampp: http://localhost/phpmyadmin
B. web id store: https://myaccount.google.com/apppasswords
C. web ngrok: https://dashboard.ngrok.com/
D. web testvnpay: https://sandbox.vnpayment.vn/devreg/

=============================================================================
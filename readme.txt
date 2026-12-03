NotesApp — hướng dẫn chạy module Hùng
Xem HUNG_HANDOVER.md để biết hướng dẫn chi tiết, checklist 13 tiêu chí, giới hạn offline và quy trình bàn giao Git.
1. PHP >=8.4.1 + Composer, MySQL, Node.js, npm, Git.
2. Mở thư mục chứa artisan. composer install; npm ci; npm run build. Windows PowerShell: dùng npm.cmd nếu bị chặn npm.ps1.
3. Sao chép .env.example thành .env nếu chưa có; chỉnh DB và APP_URL. php artisan key:generate nếu APP_KEY trống. Nếu dùng DB cũ, giữ key và sao lưu DB. Nên dùng DB test mới.
4. php artisan config:clear; php artisan migrate; php artisan storage:link.
5. php artisan test; php artisan serve --host=127.0.0.1 --port=8000.
6. Truy cập http://127.0.0.1:8000; đăng ký tài khoản test hoặc dùng tài khoản đã có trong DB cũ. Chạy build frontend trước khi test PWA. Không gửi .env lên GitHub.

# Bàn giao phần Quý — trên source 78f1ae7

## Phạm vi
- Rubric 7: đổi mật khẩu tài khoản bằng mật khẩu hiện tại + mật khẩu mới + xác nhận; kiểm tra bằng Laravel, hash qua User model, đổi remember token và regenerate session. Không phải mật khẩu ghi chú. Không cam kết thu hồi tất cả phiên đăng nhập trên thiết bị khác.
- Rubric 8: tùy chỉnh cỡ chữ ghi chú (small/medium/large), màu ghi chú (default/yellow/blue/green/pink), theme light/dark. Migration lưu 3 cột trên users, có default cho tài khoản cũ. Áp dụng trên layout chung, Dashboard, Advanced Notes và offline shell (tùy chỉnh không nhạy cảm được lưu theo tài khoản trong sessionStorage; thay đổi trên máy khác có hiệu lực khi tải lại trang online). Các lựa chọn màu/cỡ là quyết định triển khai, không phải giá trị bắt buộc của rubric.
- Rubric 1–6: giữ nguyên luồng đăng ký, activation, login/logout, reset link, profile/avatar. Bổ sung test notification giả lập cho đăng ký và reset. Không bổ sung OTP vì đề cho phép link HOẶC OTP.
- Rubric 25–26: giữ thiết kế hiện tại, bổ sung CSS theme và form responsive. Cần test trực quan.
- Không chỉnh sửa controller/routes nghiệp vụ notes hoặc advanced notes, không thay đổi cơ chế queue sync. Advanced workspace vẫn có nút Save và chưa có realtime: ngoài phạm vi lần này.

## Chạy trên máy đã có project
Sao lưu DB, copy các file thay đổi vào bản Git đúng commit hoặc giải nén ZIP vào thư mục riêng. Giữ .env và APP_KEY hiện có; nếu project mới, copy .env.example, cấu hình DB rồi tạo key nếu trống. Không dùng migrate:fresh trên dữ liệu thật.

```powershell
composer install
npm.cmd ci
npm.cmd run build
php artisan config:clear
php artisan migrate
php artisan storage:link
php artisan test
php artisan serve
```
Nếu storage link đã tồn tại thì bỏ qua. PHP tối thiểu 8.4.1 theo lock hiện tại. phpunit.xml sử dụng SQLite in-memory; cần bật pdo_sqlite và các extension dự án yêu cầu.

## Email thật
Mặc định MAIL_MAILER=log để chạy local không cần thông tin bí mật. Để gửi thật, cấu hình .env (ví dụ Gmail với app password nếu tài khoản hỗ trợ; không dùng mật khẩu đăng nhập thông thường):

```dotenv
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="NotesApp"
```
Khi deploy thay APP_URL bằng URL HTTPS thật. Sau chỉnh sửa chạy php artisan config:clear. SMTP cần tài khoản hợp lệ, mạng cho phép gửi và cấu hình nhà cung cấp; không commit .env. Link localhost chỉ dùng được trên máy chạy app. Chế độ log chỉ mô phỏng gửi mail: xem storage/logs/laravel.log, không phải bằng chứng email đến inbox.

## Kiểm thử trước bàn giao
1. Đăng ký bằng email thật: tự đăng nhập, thấy banner chưa xác thực; vẫn tạo note được. Mở email activation, click link, kiểm tra banner biến mất.
2. Logout, dùng Forgot password, nhận link, đặt mật khẩu mới, đăng nhập thủ công; link dùng lại phải thất bại.
3. Profile > Change Password: thử mật khẩu hiện tại sai và xác nhận không khớp; sau đó đổi đúng. Logout, kiểm tra mật khẩu cũ thất bại, mật khẩu mới thành công.
4. Profile > User Preferences: chọn Large, Blue, Dark, Apply preferences. Kiểm tra cả Grid/List, Note Editor, Advanced Notes và Profile; tải lại và đăng nhập lại phải giữ cấu hình.
5. Đăng nhập tài khoản khác: không nhận tùy chỉnh của tài khoản trước. Kiểm tra Small/Medium, từng màu và Light.
6. Online tải Dashboard sau build; F12 > Application > Service Workers kiểm tra worker mới đã active. Offline reload Dashboard trong cùng tab, kiểm tra theme/cỡ/màu và CRUD văn bản offline như trước. Nếu worker cũ còn active, online reload/đóng tab cũ; không xóa IndexedDB khi còn pending sync.
7. Test desktop/mobile bằng DevTools responsive (ví dụ 375, 768, 1440px): sidebar, profile form, note editor, menu dropdown, contrast và không tràn ngang.
8. Chạy `php artisan test --filter=QuyAccountTest` và `php artisan test`; xác nhận cả test Hùng/Tài. 7 test Quý mới; chưa chạy runtime ở môi trường tạo ZIP do thiếu Composer, vendor và PHP extensions. Notification fake không chứng minh SMTP thật.

## Git
Xem QUY_CHANGED_FILES.txt để chỉ đưa file liên quan lên branch riêng. Không ghi đè source Tài mới hơn commit 78f1ae7. Review diff, build và test trước merge. Không commit .env, vendor, node_modules, public/build.

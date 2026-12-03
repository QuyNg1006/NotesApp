# Phần Thành Tài: bảo mật và chia sẻ ghi chú

Các tệp mới không thay đổi mã ban đầu. Migration tạo bảng mật khẩu băm và bảng phân quyền. Controller và route bổ sung cung cấp API khóa, đổi/bỏ mật khẩu, chia sẻ nhiều tài khoản, sửa/thu hồi quyền, danh sách ghi chú được chia sẻ, đọc/sửa/xóa có kiểm tra quyền. Mật khẩu ghi chú hiện được gửi trong header `X-Note-Password` cho mỗi yêu cầu; luôn dùng HTTPS khi triển khai. Khi tạo hoặc đổi mật khẩu, gửi thêm `password` và `password_confirmation`. Đổi/bỏ mật khẩu yêu cầu header chứa mật khẩu hiện tại.

## Tích hợp sau khi nhóm thống nhất

1. Cài dependency của dự án và cấu hình môi trường, sau đó chạy `php artisan migrate`.
2. Đăng ký tuyến bằng cách thêm `require __DIR__.'/advanced-notes.php';` vào cuối `routes/web.php`. Bước này cần thay đổi tệp cũ nên chưa được thực hiện theo yêu cầu giữ nguyên mã ban đầu.
3. Gắn giao diện vào API: `GET /advanced-notes/shared`; `GET`, `PATCH`, `DELETE /advanced-notes/{note}`; `PUT` hoặc `DELETE /advanced-notes/{note}/password`; `GET` hoặc `PUT /advanced-notes/{note}/shares`; `DELETE /advanced-notes/{note}/shares/{recipient}`. Gửi cookie phiên và CSRF token theo cơ chế web của Laravel. `PUT .../shares` nhận `emails` (mảng email đã đăng ký) và `permission` (`read` hoặc `edit`).
4. Tích hợp cùng module CRUD của Hùng: **mọi** đường đọc, sửa, xóa, tìm kiếm, hình đính kèm, offline và WebSocket phải kiểm tra cùng quyền và mật khẩu. API bổ sung không thể bảo vệ các đường truy cập khác nếu chúng bỏ qua kiểm tra này. Không hiển thị nội dung hoặc tiêu đề ghi chú khóa trước khi xác thực.
5. Bổ sung giao diện danh sách Shared With Me, biểu tượng trạng thái và hộp thoại; bổ sung dịch vụ WebSocket có xác thực kênh, kiểm tra quyền khi nhận từng thay đổi, xử lý xung đột, và thông báo cho người nhận. Các phần này chưa được triển khai.
6. Triển khai HTTPS, cơ sở dữ liệu và WebSocket trên hạ tầng của nhóm. Chưa có thông tin tài khoản/dịch vụ nên chưa triển khai online. PDF cho phép phương án Docker Compose theo mẫu của giảng viên, nhưng mẫu chưa có trong dự án.

Chạy kiểm thử khi đã cài dependency: `php artisan test --filter=AdvancedNotesTest`. Tệp kiểm thử tự đăng ký các tuyến trong quá trình chạy và không sửa route ban đầu.

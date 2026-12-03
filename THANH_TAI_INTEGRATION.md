# Phần Thành Tài: bảo mật và chia sẻ ghi chú

Migration tạo bảng mật khẩu băm và bảng phân quyền. Các route đã được đăng ký; vào **Advanced & shared notes** trên thanh bên để tạo ghi chú, khóa, chia sẻ và xem ghi chú được chia sẻ. Controller kiểm tra quyền đọc, sửa và mật khẩu cho mỗi yêu cầu. Mật khẩu ghi chú được gửi trong header `X-Note-Password` hoặc `X-Note-Password-Encoded` (URL-encoded UTF-8); luôn dùng HTTPS khi triển khai. Khi tạo hoặc đổi mật khẩu, gửi thêm `password` và `password_confirmation`. Đổi/bỏ mật khẩu yêu cầu header chứa mật khẩu hiện tại.

## Tích hợp sau khi nhóm thống nhất

1. Cài dependency của dự án và cấu hình môi trường, sau đó chạy `php artisan migrate`.
2. Giao diện thử nghiệm nằm tại `/advanced-notes/workspace`. Ghi chú ở đây được lưu trong cùng bảng notes nhưng trang All Notes ban đầu vẫn là giao diện tĩnh; lưu thay đổi ở khu vực này hiện dùng nút Save changes.
3. API gồm `GET`/`POST /advanced-notes`, `GET /advanced-notes/shared`; `GET`, `PATCH`, `DELETE /advanced-notes/{note}`; `PUT` hoặc `DELETE /advanced-notes/{note}/password`; `GET` hoặc `PUT /advanced-notes/{note}/shares`; `DELETE /advanced-notes/{note}/shares/{recipient}`. Gửi cookie phiên và CSRF token theo cơ chế web của Laravel. `PUT .../shares` nhận `emails` (mảng email đã đăng ký) và `permission` (`read` hoặc `edit`).
4. Tích hợp cùng module CRUD của Hùng: **mọi** đường đọc, sửa, xóa, tìm kiếm, hình đính kèm, offline và WebSocket phải kiểm tra cùng quyền và mật khẩu. API bổ sung không thể bảo vệ các đường truy cập khác nếu chúng bỏ qua kiểm tra này. Không hiển thị nội dung hoặc tiêu đề ghi chú khóa trước khi xác thực.
5. Bổ sung WebSocket có xác thực kênh, kiểm tra quyền khi nhận từng thay đổi, xử lý xung đột, và thông báo cho người nhận. Các phần này chưa được triển khai.
6. Triển khai HTTPS, cơ sở dữ liệu và WebSocket trên hạ tầng của nhóm. Chưa có thông tin tài khoản/dịch vụ nên chưa triển khai online. PDF cho phép phương án Docker Compose theo mẫu của giảng viên, nhưng mẫu chưa có trong dự án.

Chạy kiểm thử khi đã cài dependency: `php artisan test --filter=AdvancedNotesTest`.

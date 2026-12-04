# NotesApp — bàn giao Tài (local, chưa deployment)

## Phạm vi và kiến trúc
Dựa trên NotesApp-Quy-Completed.zip. Giữ Account Management, Notes/Tags/Images, PWA và Preferences. Dashboard là giao diện Create/Edit duy nhất; route cũ `/advanced-notes/workspace` chuyển về `/?view=shared`. Ghi chú của chủ sở hữu mở từ All Notes; ghi chú nhận từ Shared with me. Advanced actions (Security and sharing) nằm trong editor sau khi note đã được auto-save online. Hai file giao diện Advanced cũ được thay bằng placeholder/chỉ dẫn để tránh hai editor và nút Save changes.

- 21–22: đặt/đổi/bỏ mật khẩu riêng từng note, hộp nhập dạng password, kiểm tra quyền và mật khẩu trên server, hash, Unicode thông qua X-Note-Password-Encoded.
- 23: chia sẻ nhiều email đăng ký (phân tách dấu phẩy), read/edit, đổi quyền/thu hồi, Shared with me với chủ sở hữu và thời gian, badge thông báo chia sẻ chưa xem trên dashboard. Badge dùng localStorage theo tài khoản/thiết bị, không phải trạng thái đã đọc đồng bộ server; không gửi email thông báo riêng cho sharing.
- 24: Laravel Reverb + native WebSocket (Pusher protocol), không cần Echo/npm package mới. Private channel `notes.user.{userId}` chỉ cho đúng user subscribe. Event `note.changed` chỉ gửi id + kind, không gửi nội dung/mật khẩu/email; client gọi lại HTTP API kiểm tra quyền hiện tại. Broadcast sau DB commit; không cần queue worker. Khi người khác lưu, editor sạch cập nhật từ server; khi cả hai sửa cùng lúc, revision bảo vệ khỏi ghi đè và user phải xử lý conflict (copy draft nếu cần, Reload server version). Không phải OT/CRDT/Google Docs character merge. WebSocket chỉ truyền tín hiệu sau auto-save (500ms) chứ không gửi mỗi phím. Quyền revoked/read hoặc password changed được kiểm tra lại trên event, reconnect và focus.
- 27: ghi chú đã biết là khóa/shared không lưu offline; purge bản sao trước khi khóa/chia sẻ; phát tín hiệu tab cùng trình duyệt sau thành công. Thiết bị đã offline trước khi thay đổi quyền không thể nhận tín hiệu cho đến khi online; không cam kết thu hồi tức thời plaintext từng được lưu trên thiết bị mất kết nối. Không gửi nội dung đã khóa/shared qua cache/service worker. Cần kiểm thử đa tab, thiết bị, mất mạng, logout, conflict.
- 28: chưa deployment theo yêu cầu. SMTP email thật, responsive và test runtime vẫn cần xác nhận.

## Cài đặt local Windows
Cài PHP >=8.4.1 (cùng các extension mà Composer yêu cầu), Composer, MySQL, Node.js, npm. Mở đúng thư mục chứa artisan. Dùng .env từ project đang chạy, giữ APP_KEY và DB; sao lưu DB. Nếu chưa có .env: Copy-Item .env.example .env, cấu hình DB và chạy php artisan key:generate khi key còn trống. Không dùng migrate:fresh trên DB có dữ liệu.

```powershell
composer install
npm.cmd ci
npm.cmd run build
php artisan config:clear
php artisan migrate
php artisan storage:link
powershell -NoProfile -ExecutionPolicy Bypass -File .\setup-realtime.ps1
php artisan test
```

Storage link đã tồn tại thì bỏ qua. Script setup chỉ thực hiện sau khi .env đã có. Script chạy `composer require laravel/reverb`, publish config/reverb.php, sinh khóa ngẫu nhiên nếu thiếu và cấu hình Reverb local port 8081 trong .env. **composer.json/composer.lock trong ZIP vẫn là bản trước khi cài Reverb**, do môi trường tạo ZIP không có Composer và không truy cập được package registry. Script sẽ cập nhật lock thực sự trên máy có Internet. Khi push Git, commit composer.json, composer.lock và config/reverb.php sau khi đã cài thành công; không commit .env. Nếu chạy lại script trên máy có cấu hình Reverb khác, script chủ động đặt host/port về local. Không chạy script trên production.

Nếu script không chạy được, thực hiện thủ công:
1. `composer require laravel/reverb`
2. `php artisan vendor:publish --provider="Laravel\Reverb\ReverbServiceProvider" --tag=reverb-config`
3. Đặt BROADCAST_CONNECTION=reverb, REVERB_APP_ID/KEY/SECRET thành ba chuỗi ngẫu nhiên riêng biệt (không dùng chuỗi mẫu), REVERB_HOST=127.0.0.1, REVERB_PORT=8081, REVERB_SCHEME=http, REVERB_SERVER_HOST=127.0.0.1, REVERB_SERVER_PORT=8081. `php artisan config:clear`.

Hai terminal giữ mở:
```powershell
# Terminal 1
php artisan serve --host=127.0.0.1 --port=8000
# Terminal 2 (riêng)
php artisan reverb:start --host=127.0.0.1 --port=8081
```
Dùng URL http://127.0.0.1:8000 (không trộn localhost và 127.0.0.1). Nếu port 8081 đang bận, sửa cả REVERB_PORT, REVERB_SERVER_PORT và lệnh start cùng giá trị. Xem log Laravel nếu broadcast không hoạt động. App vẫn lưu note khi Reverb lỗi, nhưng realtime sẽ không hoạt động.

## Checklist kiểm thử
1. Hai tài khoản A/B trong Chrome thường và Incognito (không phải hai tab dùng chung session). A tạo note, chờ All changes saved. Không có nút Save nội dung. Kiểm tra Grid/List, pin, search, labels, images vẫn chạy.
2. Open note A > Security and sharing > Set note password. Nhập mật khẩu hai lần. Đóng/mở note, thử sai rồi đúng. Kiểm tra không thấy tiêu đề/nội dung trước khi nhập đúng. Thử đổi mật khẩu Unicode, bỏ mật khẩu, xóa/ghim note khóa yêu cầu mật khẩu.
3. A Share note > email B (hoặc nhiều email phân tách dấu phẩy), read. B thấy badge thông báo và Shared with me: tên người gửi, thời điểm, Read only. Không thể chỉnh nội dung/ảnh; kiểm tra API trả 403 khi thử ghi.
4. A Manage access > Change permission > edit. B mở lại nếu chưa tự cập nhật. Mở cùng ghi chú ở A/B; F12 > Network > WS thấy kết nối tới 8081 và sự kiện subscription succeeded, note.changed. Sửa nội dung bên A, đợi auto-save, bên B thấy nội dung đổi không reload. Sửa B, A thấy thay đổi. Thử sửa gần đồng thời; khi conflict có thông báo, không ghi đè tự động; copy draft nếu muốn rồi Reload server version.
5. A đổi quyền edit thành read trong lúc B mở editor; B phải không ghi được nữa. A revoke B; B phải bị đóng editor khi nhận event hoặc khi revalidate. A đổi password khi B mở note; B phải nhập mật khẩu mới khi mở lại. Tài khoản thứ ba không truy cập được note và không subscribe được private channel của người khác.
6. Tắt Reverb, thử sửa ghi chú; server vẫn lưu, giao diện báo mất kết nối realtime. Khởi động lại Reverb, kiểm tra tự reconnect và lấy bản server. Không tính test này là đạt nếu chỉ refresh trang thấy nội dung.
7. Offline: tạo/sửa ghi chú cá nhân không khóa/shared, reconnect và kiểm tra không trùng. Khóa/chia sẻ một note từ tab khác đang online, kiểm tra IndexedDB không còn note đó sau khi nhận thay đổi. Kiểm tra ghi chú khóa/shared không có nội dung trong cache. Kiểm tra logout và đổi tài khoản; không xem được cache tài khoản cũ. Thiết bị hoàn toàn offline có giới hạn thu hồi như nêu trên.
8. Test lại Change Password, Preferences, đăng ký/xác thực, quên mật khẩu, profile/avatar và responsive. SMTP thật xem QUY_HANDOVER.md. Chạy toàn bộ php artisan test và test trình duyệt trước khi merge.

## File và kiểm tra
Xem TAI_CHANGED_FILES.txt. Hai test mới trong TaiRealtimeTest.php (người nhận event/payload; revision và quyền). Hai test suite cũ điều chỉnh theo route chung và base_revision bắt buộc với shared notes. Kiểm tra PHP lint và node --check thành công; chưa chạy Composer, npm build, Pest, MySQL, Reverb hoặc browser runtime trong môi trường tạo ZIP. Không coi là đã đạt rubric 24 cho tới khi demo hai session chạy thật. Tài liệu HUNG/QUY/THANH_TAI cũ giữ làm lịch sử; nếu mâu thuẫn về Advanced workspace thì TAI_HANDOVER.md là hướng dẫn mới nhất. Khi push dùng branch riêng từ bản tích hợp mới nhất, kiểm tra diff và không ghi đè các commit phát sinh của nhóm.

# Bàn giao module Hùng — NotesApp

## Phạm vi
Tiêu chí 9–20, 27: Grid/List; CRUD; auto-save; pin; live search; labels; ảnh; PWA offline. Giữ màu, font, layout, Bootstrap và phong cách giao diện của Quý; bỏ các mục giả Favorites/Archive/Trash, storage giả. Không thêm chức năng ngoài đề. Bản nền là NotesApp-Hung-Backend (đã được người dùng xác nhận 12 test pass trước khi có thay đổi của bản này). Không push GitHub.

### Cách chạy (Windows PowerShell)
Giải nén vào thư mục mới. Mở đúng thư mục chứa artisan. Cài PHP >=8.4.1, Composer, MySQL, Node tương thích với package-lock. Sao lưu database nếu dùng lại; tốt nhất tạo DB riêng notes_app_hung_test bằng MySQL Workbench: CREATE DATABASE notes_app_hung_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

```powershell
composer install
npm.cmd ci
npm.cmd run build
```
Sao chép .env của project cũ vào bản mới hoặc Copy-Item .env.example .env (chỉ khi chưa có). Giữ APP_KEY cũ nếu dùng lại DB; nếu APP_KEY trống chạy php artisan key:generate. Đổi DB_DATABASE=notes_app_hung_test, DB_USERNAME và DB_PASSWORD theo máy. APP_URL=http://127.0.0.1:8000, MAIL_MAILER=log để thử email. Không gửi .env lên Git.

```powershell
php artisan config:clear
php artisan migrate
php artisan storage:link
php artisan test
php artisan route:list --path=api
php artisan serve --host=127.0.0.1 --port=8000
```
Nếu storage:link đã tồn tại thì kiểm tra link, không cần tạo lại. Nếu trước đó đã chạy Vite dev server, dừng nó và xóa public/hot nếu còn sót. Dùng npm run build thay vì npm run dev cho kiểm thử offline; service worker chỉ cache asset build cùng origin. Mở http://127.0.0.1:8000. Tài khoản cũ dùng được nếu dùng DB cũ. DB mới: đăng ký trên website; không cần xác thực email trước khi dùng notes. Email thật chỉ gửi khi cấu hình SMTP. Không dùng test account trên production.

## API/UI
Dashboard dùng public/hung-notes.js (Fetch + CSRF + session). Một dialog duy nhất tạo/sửa, title bắt buộc, debounce 500ms, lưu trước khi đóng; không có nút Save. Trạng thái lưu, lỗi, xác nhận xóa. Grid mặc định; list, pin mới nhất, search title/content tại client (300ms, không gửi nội dung khóa), labels thật từ API, lọc nhiều nhãn theo AND, ảnh tải/xóa qua API private storage (mỗi lần tối đa 10 ảnh, 5 MB/ảnh). Nhãn và ảnh chỉ chỉnh khi online, ghi chú phải có ID đã lưu. Mở note khóa dùng header mật khẩu không ghi xuống local storage. Shared with me hiển thị metadata của Tài, hỗ trợ mở và chỉnh nội dung nếu được phép; không phải triển khai hoàn chỉnh phần Tài (thiết lập mật khẩu, sharing UI, thông báo, WebSocket, deploy vẫn thuộc Tài).

API mới GET /api/session trả user_id và CSRF, không cache. Client gửi X-Notes-User để từ chối request từ tab tài khoản cũ; offline sync gửi X-Offline-Sync: 1 để từ chối note không còn riêng tư. Middleware mới được gắn cả routes notes và advanced-notes. routes/web.php bỏ verified middleware ở dashboard/profile; banner nhắc xác thực vẫn có, đúng yêu cầu đề. Không sửa logic đăng ký/đăng nhập/reset/profile của Quý.

## Offline (rubric 27)
- Truy cập dashboard khi online trước, chờ danh sách tải xong; DevTools > Application > Service Workers kiểm tra activated, Cache Storage có notes-shell-v1 và CSS build. IndexedDB > notesapp-hung > workspaces có bản ghi theo user ID. Không cache HTML đã xác thực hoặc API response trong service worker.
- Mất mạng: vẫn mở/reload trang chính trong cùng tab đã đăng nhập; đọc, tạo và sửa ghi chú riêng tư đã cache. Service worker dùng offline.html không chứa dữ liệu cá nhân; JS lấy snapshot và queue từ IndexedDB. Không cần cài đặt PWA để test. Không hỗ trợ lần đầu truy cập offline, đăng nhập offline hoặc mở offline sau logout.
- Khi kết nối lại: kiểm tra session, lấy CSRF mới, gửi hàng đợi; client_id tránh tạo trùng; base_revision chống ghi đè bản mới. Nếu server đã đổi nội dung thì giữ bản server, có Review pending changes để copy bản nháp trước khi bỏ queue. Nếu note đã xóa/khóa/chia sẻ, bỏ dữ liệu pending tương ứng vì bảo mật; không tái tạo ghi chú đã xóa. Mở editor khi reconnect có thể cần đóng editor để sync. Nếu lỗi mạng kéo dài, mở lại dashboard online để thử lại.
- Phạm vi offline chỉ văn bản ghi chú riêng tư; không tải/lưu ảnh offline, không chỉnh nhãn/ghim/xóa offline, không mở ghi chú khóa/chia sẻ offline. Đây là giới hạn có chủ đích theo yêu cầu tối thiểu đọc và đồng bộ dữ liệu; không giả định toàn bộ tính năng online hoạt động offline. Snapshot offline có thể chưa biết quyền thay đổi từ thiết bị khác cho tới khi reconnect; không dùng offline trên thiết bị không tin cậy. Nên kiểm thử/biên tập offline trong một tab; chưa có kiểm thử xung đột queue giữa nhiều tab đồng thời. Logout xóa cache theo tài khoản và báo trước sẽ bỏ thay đổi chưa sync. Không lưu password trong IndexedDB hoặc service worker.

## Checklist kiểm thử một lượt
Test trên DB riêng; ghi PASS/FAIL và chụp lỗi Console (F12), Network hoặc Terminal. Không gửi mật khẩu, APP_KEY, .env.

| ID rubric | Thao tác | Kết quả mong muốn |
|---|---|---|
| 9 | Bấm List | Ghi chú thành danh sách, icon trạng thái còn nguyên |
| 10 | Reload trang rồi bấm Grid | Grid mặc định, thẻ tự xuống dòng |
| 11 | Create note, nhập title/content, đợi ~500ms | Note xuất hiện; không nút Save |
| 12 | Open, sửa title/content, đóng và reload | Cùng editor, dữ liệu đã sửa còn nguyên |
| 13 | Delete, chọn Cancel, sau đó Confirm | Cancel giữ note; Confirm xóa |
| 14 | Gõ nhanh nhiều lần và đóng editor | Nội dung cuối lưu, trạng thái rõ ràng; không tạo trùng |
| 15 | Đính kèm 2 PNG/JPG, mở lại, xóa 1; thử file không phải ảnh | 2 ảnh lưu/hiển thị; xóa đúng ảnh; file sai bị từ chối |
| 16 | Tạo A/B; ghim A rồi B; bỏ ghim B | B trên A, bỏ ghim về nhóm thường |
| 17 | Tìm từ trong title rồi content; tìm từ không tồn tại | Kết quả tự cập nhật, không Search button |
| 18 | Tạo 2 label, rename 1, delete 1 | Label đổi tên ở mọi note, xóa label không xóa note |
| 19 | Open note, chọn 2 labels rồi bỏ 1 | Quan hệ cập nhật và tồn tại sau reload |
| 20 | Chọn label sidebar; chọn nhiều label trong Filter by multiple labels | Chỉ note chứa label đã chọn (AND khi nhiều label) |
| 27 | Online: tạo note. Offline qua DevTools Network, reload, đọc note, tạo note mới, sửa note cũ. Đóng editor, chuyển Online, đợi sync/reload | Dữ liệu offline đọc được; pending hiển thị; hai thay đổi xuất hiện trên server; reload nhiều lần không tạo trùng |

Kiểm tra bổ sung: responsive 360/768/1440px; account chưa verify vào dashboard và thấy banner; tạo label trùng báo lỗi; người khác không mở note/ảnh riêng; note khóa không lộ nội dung khi search/offline; read-only không sửa; test logout khi có cache rồi login tài khoản khác; xung đột revision: offline sửa A, dùng thiết bị khác sửa A online, reconnect phải giữ phiên bản server và báo conflict. Thử mất mạng giữa autosave; thử mở nhiều ảnh. Kiểm tra MySQL bằng Workbench nếu cần. Trường hợp kiểm tra note khóa/chia sẻ, dùng API Tài hoặc nhờ Tài tích hợp UI của họ; không tuyên bố đã có UI khóa/chia sẻ đầy đủ.

## Bàn giao Git
Sau khi test, dùng git clone repo chung, git fetch --all, tạo branch feature/notes từ branch Tài đã thống nhất (không tự merge main). Xem HUNG_CHANGED_FILES.txt để copy đúng file tạo/sửa vào clone, không copy .env, vendor, node_modules, storage/logs, public/build. Xem diff, chạy lại test sau merge, rồi commit/push branch của Hùng. Nếu main đã có commit mới, merge/rebase theo thỏa thuận nhóm, không ghi đè source mới của Quý/Tài. HUNG_CHANGED_FILES.txt được tạo so với bản NotesApp-ThanhTai gốc, bao gồm cả backend đã bàn giao trước.

```powershell
git status
git diff --check
git add app database/migrations routes resources public tests HUNG_BACKEND.md HUNG_HANDOVER.md HUNG_CHANGED_FILES.txt HUNG_PHP_LINT.txt HUNG_TEST_STATUS.txt readme.txt
git diff --cached --stat
git commit -m "Complete core notes and offline support"
git push -u origin feature/notes
```

## Trạng thái kiểm chứng
Bản backend cũ: người dùng báo toàn bộ 12 tests pass và login thành công. Bản mới có thêm 4 test => kỳ vọng 16 tests tổng (11 Hùng, 3 Tài, 2 mẫu), chưa chạy runtime trong môi trường này. PHP lint, JS syntax, đối chiếu ID và JSON manifest là kiểm tra tĩnh, không thay thế test Laravel/MySQL/Vite hoặc test trình duyệt. Môi trường tạo bản zip thiếu Composer, PHP extensions và npm cache; npm ci offline báo ENOTCACHED. Không có bằng chứng runtime mới, không khẳng định 13 rubric đã đạt điểm tuyệt đối. UI thiết lập password/share/realtime và deploy của Tài không nằm trong phạm vi bàn giao của Hùng; đổi mật khẩu/preferences của Quý cần nhóm kiểm tra riêng. Không có Rubrik.docx hoặc demo.mp4 hoàn chỉnh của cả nhóm trong bản này.

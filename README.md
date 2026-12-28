# Nexus Key Server

Hệ thống Web Key Server gọn nhẹ (PHP + SQLite WAL) gồm 3 khu vực:

- **GetKey Free 24h (Trang đầu tiên)**: `/` (`index.php`, alias `/getkey`) — vượt Link4m tự động tạo Key Free 24h kèm chống bypass và đồng hồ đếm ngược.
- **Admin Console (Riêng biệt)**: `/admin.php` (alias `/admin`) — đăng nhập riêng, tạo Key đơn/hàng loạt (Free/VIP/Vĩnh viễn/kích hoạt lần đầu), khoá/mở khoá, reset HWID, gia hạn, xoá, xoá key hết hạn, cấu hình & test API Link4m, xem nhật ký Verify API.
- **API Key Server (Công khai — ai cũng vào được)**: `/api-server.php` (alias `/api-server`, `/api-key`, `/api-docs`) — tài liệu endpoint (`api.php?action=verify`, `verify.php`, `api.php?action=check`, `api.php?action=health`), Live Tester và code mẫu (cURL, Python, JS, PHP, C#, C++/iOS, Lua).

## Kiểm thử
```bash
php tests/test_key_server_api.php
python3 tests/test_key_server_ui.py
```

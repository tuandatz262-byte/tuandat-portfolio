# NexusKeyAuth.dylib — iOS Transparent License Key Gate

Thư viện iOS (`arm64`, iOS 13+) kết nối trực tiếp tới **Nexus Key Server** (`https://nexusaivn.site`).

## Tính năng chính
- **Nền kính mờ trong suốt** (`UIBlurEffectStyleSystemUltraThinMaterialLight`) theo phong cách Fluent / iOS hiện đại.
- **Ô nhập Key + nút Dán + nút Lấy Key Free 24h** (mở thẳng `https://nexusaivn.site/`).
- **1 Key = 1 Thiết bị tự động** (lưu ngầm trong iOS Keychain, giữ nguyên kể cả khi gỡ app cài lại, không hiển thị HWID rườm rà).
- **Hiển thị đầy đủ ngày giờ & thời gian sử dụng** ngay sau khi kích hoạt:
  - Ngày giờ hiện tại (Server VN, UTC+7)
  - Ngày giờ hết hạn (hoặc `Vĩnh viễn`)
  - Đồng hồ đếm ngược trực tiếp chống chỉnh giờ máy (`CACurrentMediaTime()`)
- **Bong bóng nổi trong suốt** có thể kéo thả tự do sau khi bấm `Vào ứng dụng`; chạm lại để mở bảng ngày giờ hoặc đổi Key.
- **Tự động kiểm tra lại** mỗi khi mở app, quay lại từ nền, và định kỳ 5 phút/lần để khoá ngay nếu Admin khoá hoặc Key hết hạn.

## Cách tích hợp nhanh vào ứng dụng iOS cá nhân
1. Tải file `NexusKeyAuth.dylib` từ trang `https://nexusaivn.site/api-server.php#download-dylib`.
2. Thêm thư viện `NexusKeyAuth.dylib` vào khung nhúng (Frameworks / Libraries) bằng công cụ đóng gói ứng dụng iOS của bạn (Xcode, Sideloadly, ESign hoặc TrollStore) và ký lại chứng chỉ của bạn.
3. Mở ứng dụng — bảng kính mờ nhập Key sẽ xuất hiện sau ~1.2 giây.

## Tự biên dịch từ mã nguồn (macOS / Xcode)
```bash
xcrun --sdk iphoneos clang++ -arch arm64 -miphoneos-version-min=13.0 \
  -dynamiclib -fobjc-arc -O2 -install_name @rpath/NexusKeyAuth.dylib \
  -framework Foundation -framework UIKit -framework Security -framework QuartzCore -framework CoreGraphics \
  -o NexusKeyAuth.dylib NexusKeyAuth.mm
codesign --force --sign - NexusKeyAuth.dylib
```

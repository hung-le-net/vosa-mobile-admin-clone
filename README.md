# VOSA Mobile Admin — Monorepo (Flutter App + Laravel Backend + Docker)

Ứng dụng quản trị kho cảng **VOSA Admin** (Flutter) đi kèm sẵn **Backend Laravel API**, **MySQL 8.0** và **Redis 7.4** được đóng gói bằng Docker Compose để bất kỳ ai clone repository về đều có thể dựng môi trường và chạy thử ngay trên **Windows / macOS / Linux**, **Android**, và **iPhone (iOS)**.

---

## 1. Bảng phiên bản chuẩn (Pinned Versions Matrix)

Mọi phiên bản công cụ và thư viện dưới đây đã được chốt cứng trong `.fvmrc`, `pubspec.yaml`, `pubspec.lock`, `android/app/build.gradle.kts`, `backend/composer.json`, `backend/composer.lock`, `docker/backend/Dockerfile` và `docker-compose.yml`:

| Thành phần | Phiên bản chốt | Ghi chú |
| :--- | :--- | :--- |
| **Flutter SDK** | `3.47.8` (`stable`) | Chốt trong `.fvmrc` |
| **Dart SDK** | `3.13.7` | Đi kèm Flutter `3.47.8` |
| **Java / JDK (Android)** | `17` | OpenJDK / Temurin 17 |
| **Gradle / AGP / Kotlin** | `9.3.1` / `9.1.0` / `2.4.0` | Cấu hình trong `android/` |
| **Android SDK / NDK** | `compileSdk 36` · `targetSdk 36` · `minSdk 29` · `NDK 28.2.13676358` | `android/app/build.gradle.kts` |
| **iOS Target** | `15.0` | `ios/Runner.xcodeproj` |
| **Backend Laravel / PHP** | `laravel/framework 10.50.0` · `php:8.3.14-fpm-bookworm` · `composer:2.8.4` | Chạy bên trong Docker |
| **Database & Cache** | `mysql:8.0.40` (cổng `3307`) · `redis:7.4.1-alpine` (cổng `6380`) | Auto-migrate & auto-seed |
| **Web Proxy** | `nginx:1.27.3-alpine` (cổng `8000`) | Phục vụ `/api/*` |

### Các chế độ API (`--dart-define=API_MODE=...`)
- **`legacy` (mặc định):** Kết nối tới Backend Laravel (`/api/*`) chạy trong Docker hoặc server thật.
- **`mock`:** Chạy dữ liệu giả lập hoàn toàn offline trên app (dùng cho UI review hoặc chạy `flutter test`, không cần Docker).
- **`spec`:** Chế độ API chuẩn hóa `/mobile-admin/v1` (theo `SPEC-v1.md`).

---

## 2. Cài đặt môi trường ban đầu

### Bước 2.1. Cài Git & Docker
- **Git:** Cài tại [git-scm.com](https://git-scm.com/downloads).
- **Docker:**
  - **Windows / macOS:** Cài **Docker Desktop** ([docker.com](https://www.docker.com/products/docker-desktop/)) và mở cho Docker chạy ở trạng thái *Engine running*. (Trên Windows nhớ bật **WSL 2 backend**).
  - **Linux (Ubuntu/Fedora):** Cài **Docker Engine** và plugin **Docker Compose v2** (`docker compose version`).

### Bước 2.2. Cài đúng Flutter SDK `3.47.8` & packages
Khuyên dùng **FVM (Flutter Version Management)** để tự động khớp đúng bản `3.47.8` theo `.fvmrc`:
```bash
# Hoặc tải trực tiếp Flutter 3.47.8 từ https://docs.flutter.dev/release/archive
dart pub global activate fvm
fvm install 3.47.8
fvm use 3.47.8
```
Nếu không dùng FVM, cài trực tiếp Flutter SDK `3.47.8` (`stable`) vào `PATH`, sau đó kiểm tra và tải thư viện Dart:
```bash
git clone <GITHUB_REPO_URL> VOSA
cd VOSA
flutter --version        # Đảm bảo Flutter 3.47.8 / Dart 3.13.7
flutter pub get          # Tải toàn bộ package đúng phiên bản khóa cứng trong pubspec.lock
flutter doctor -v        # Kiểm tra thiếu thành phần nào của OS tương ứng
```

### Bước 2.3. Thư viện bổ trợ để chạy thử trực tiếp trên Desktop (tuỳ hệ điều hành)
- **Windows:** Cài **Visual Studio 2022** (hoặc Build Tools), chọn workload **Desktop development with C++**.
- **macOS:** Cài **Xcode** từ App Store, chạy:
  ```bash
  sudo xcode-select --switch /Applications/Xcode.app/Contents/Developer
  sudo xcodebuild -runFirstLaunch
  sudo gem install cocoapods   # hoặc: brew install cocoapods
  ```
- **Linux (Ubuntu/Debian):**
  ```bash
  sudo apt-get update && sudo apt-get install -y \
    clang cmake ninja-build pkg-config libgtk-3-dev liblzma-dev libsecret-1-dev libjsoncpp-dev
  ```
  *(Fedora/RHEL: `sudo dnf install clang cmake ninja-build pkgconf-pkg-config gtk3-devel xz-devel libsecret-devel jsoncpp-devel`)*

---

## 3. Khởi chạy Backend & Database bằng Docker (1 lệnh)

Bạn **không cần cài PHP, Composer hay MySQL trên máy**. Từ thư mục gốc `VOSA`:

```bash
docker compose up -d --build
```

Docker sẽ tự động:
1. Khởi tạo `mysql:8.0.40` (tên container `vosa-db`, host port `3307`) và `redis:7.4.1-alpine` (`vosa-redis`, host port `6380`).
2. Build `vosa-backend` (`php:8.3.14-fpm-bookworm` + `composer:2.8.4`), tự động tạo `backend/.env` từ `backend/.env.example`, chạy `composer install` nếu thiếu `vendor/`, đợi MySQL sẵn sàng.
3. Tự động chạy `php artisan migrate --force` và **tự động seed dữ liệu mẫu (`DevelopmentSeeder`)** nếu bảng `users` đang trống.
4. Khởi động `vosa-nginx` mở API tại **`http://localhost:8000/api`**.

Theo dõi quá trình khởi tạo lần đầu (mất khoảng 30–60 giây cho migration + seed):
```bash
docker compose logs -f backend
```
Khi thấy dòng `[vosa-backend] Starting PHP-FPM...` nghĩa là API đã sẵn sàng!

*(Nếu cổng `8000`, `3307` hoặc `6380` trên máy bạn đang bị dịch vụ khác chiếm, chạy kèm biến môi trường, ví dụ: `BACKEND_PORT=8080 MYSQL_PORT=3308 docker compose up -d`)*

### Tài khoản Admin mặc định để đăng nhập
> Lưu ý: Mobile App là **VOSA Admin**, chỉ cho phép tài khoản có vai trò **Admin** đăng nhập (tài khoản `operator_user`, `ceo_user`, `client_user` sẽ bị chặn quyền theo SPEC).

| Tên đăng nhập | Mật khẩu | Vai trò |
| :--- | :--- | :--- |
| `admin_user` | `password` | Admin |
| `admin` | `Admin@123` | Admin |

Dừng dịch vụ khi không dùng (giữ nguyên dữ liệu DB):
```bash
docker compose stop
```
Reset sạch toàn bộ DB về trạng thái ban đầu:
```bash
docker compose down -v && docker compose up -d
```

---

## 4. Chạy & Test trực tiếp trên Windows / macOS / Linux

### 4.1. Chạy kiểm tra tự động (Static Analysis + 47 Unit/Widget Tests)
Chạy được trên cả Windows, macOS và Linux mà không cần bật Docker:
```bash
flutter analyze
flutter test --dart-define=API_MODE=mock
```

### 4.2. Mở ứng dụng Desktop trực tiếp (không cần mở máy ảo)
Kết nối tới Docker Backend đang chạy ở `http://localhost:8000/api`:
```bash
# Trên Windows:
flutter run -d windows --dart-define=API_MODE=legacy --dart-define=BASE_URL=http://localhost:8000/api

# Trên macOS:
flutter run -d macos --dart-define=API_MODE=legacy --dart-define=BASE_URL=http://localhost:8000/api

# Trên Linux:
flutter run -d linux --dart-define=API_MODE=legacy --dart-define=BASE_URL=http://localhost:8000/api
```
> Mẹo: Nếu chưa muốn bật Docker, truyền `--dart-define=API_MODE=mock` để xem giao diện và dữ liệu mẫu ngay lập tức.

---

## 5. Hướng dẫn chi tiết cho Android (Emulator & Điện thoại thật)

### 5.1. Cài Android SDK chuẩn
1. Cài **Android Studio**, mở **Settings → Languages & Frameworks → Android SDK**:
   - **SDK Platforms:** Cài **Android 16 (API 36)** (hoặc kèm API 35/34 nếu tạo AVD cũ hơn).
   - **SDK Tools:** Cài **Android SDK Build-Tools 36.0.0**, **NDK (Side by side) `28.2.13676358`**, **Android SDK Command-line Tools (latest)**, **Android Emulator**.
2. Chấp nhận license:
   ```bash
   flutter doctor --android-licenses
   ```

### 5.2. Chạy trên Android Emulator
1. Mở Android Studio → **Device Manager** → tạo một máy ảo (ví dụ Pixel 8, API 35/36) và khởi động nó.
2. Kiểm tra `flutter devices` thấy `emulator-5554` rồi chạy:
   ```bash
   flutter run -d emulator-5554 \
     --dart-define=API_MODE=legacy \
     --dart-define=BASE_URL=http://10.0.2.2:8000/api
   ```
   *(Trên Android Emulator, `10.0.2.2` là địa chỉ trỏ về `localhost` của máy tính host đang chạy Docker.)*

### 5.3. Chạy hoặc cài APK lên Điện thoại Android thật
1. **Lấy địa chỉ IP LAN của máy tính đang chạy Docker** (điện thoại và máy tính phải cùng mạng Wi-Fi):
   - Windows: `ipconfig` (xem mục `IPv4 Address` của Wi-Fi, ví dụ `192.168.1.50`).
   - macOS: `ipconfig getifaddr en0`.
   - Linux: `hostname -I | awk '{print $1}'`.
2. **Mở cổng `8000` trên Firewall máy tính** nếu hệ điều hành chặn kết nối LAN vào:
   - Linux (UFW): `sudo ufw allow 8000/tcp` (hoặc Fedora: `sudo firewall-cmd --add-port=8000/tcp`).
   - Windows: Cho phép inbound TCP port `8000` trong Windows Defender Firewall (Private network).
3. **Cách A — Cắm cáp chạy trực tiếp:** Bật *Developer Options → USB Debugging* trên điện thoại, cắm cáp USB, xác nhận *Allow USB debugging*, kiểm tra `flutter devices` rồi chạy:
   ```bash
   flutter run --dart-define=API_MODE=legacy --dart-define=BASE_URL=http://<LAN-IP>:8000/api
   ```
4. **Cách B — Build file `.apk` gửi cài đặt:**
   ```bash
   flutter build apk --release \
     --dart-define=API_MODE=legacy \
     --dart-define=BASE_URL=http://<LAN-IP>:8000/api
   ```
   File xuất ra tại `build/app/outputs/flutter-apk/app-release.apk`. Ngay trên màn hình **Đăng nhập** của app cũng có nút **Cấu hình máy chủ** cho phép đổi nhanh URL sang `Localhost`, `Android Emulator`, hoặc nhập bất kỳ `http://<LAN-IP>:8000/api` nào mà không cần build lại APK.

---

## 6. Hướng dẫn chi tiết cho iPhone / iOS (Chỉ hỗ trợ trên macOS)

> Lưu ý: Apple bắt buộc dùng máy **macOS + Xcode** để biên dịch và cài app lên iOS Simulator hoặc iPhone thật. App đã cấu hình sẵn `NSAppTransportSecurity` (`NSAllowsLocalNetworking`) và `NSLocalNetworkUsageDescription` trong `ios/Runner/Info.plist` để gọi được HTTP tới Docker local.

### 6.1. Chạy trên iOS Simulator
```bash
cd ios && pod install && cd ..
open -a Simulator
flutter run -d ios \
  --dart-define=API_MODE=legacy \
  --dart-define=BASE_URL=http://localhost:8000/api
```

### 6.2. Chạy trên iPhone thật
1. Cắm iPhone vào máy Mac qua cáp USB và bấm **Trust This Computer** trên iPhone.
2. Trên iPhone, bật **Developer Mode**: vào *Settings (Cài đặt) → Privacy & Security (Quyền riêng tư & Bảo mật) → Developer Mode (Chế độ nhà phát triển)* → Bật và khởi động lại iPhone nếu được yêu cầu.
3. Mở project Xcode:
   ```bash
   open ios/Runner.xcworkspace
   ```
4. Chọn target **Runner** → tab **Signing & Capabilities**:
   - Tích chọn **Automatically manage signing**.
   - Ở mục **Team**, đăng nhập Apple ID cá nhân (*Personal Team* miễn phí dùng tốt để test 7 ngày/lần).
   - Đổi **Bundle Identifier** thành một tên duy nhất (ví dụ `com.<ten-cua-ban>.vosa-admin`) để Xcode cấp provisioning profile.
5. Chạy app từ terminal (thay `<MAC-LAN-IP>` bằng IP Wi-Fi của máy Mac từ lệnh `ipconfig getifaddr en0`):
   ```bash
   flutter run -d <iphone-device-id> \
     --dart-define=API_MODE=legacy \
     --dart-define=BASE_URL=http://<MAC-LAN-IP>:8000/api
   ```
6. **Lần đầu mở app trên iPhone:**
   - Nếu iPhone báo *Untrusted Developer*: vào *Settings → General → VPN & Device Management* → chọn Apple ID của bạn → bấm **Trust**.
   - Khi iOS hiện popup *"VOSA Admin would like to find and connect to devices on your local network"*, chọn **Allow** để app kết nối tới Docker backend trên máy Mac.

---

## 7. Đẩy Monorepo lên GitHub (Repo mới hoặc Branch mới)

Sau khi đã tạo một repository mới trên GitHub:

```bash
# Đẩy lên repo GitHub mới (nhánh main)
git remote add origin <GITHUB_REPO_URL>
git push -u origin main

# Hoặc nếu đẩy vào một branch mới tách riêng trên repo có sẵn
git checkout -b feat/vosa-mobile-docker
git push -u origin feat/vosa-mobile-docker
```

---

## 8. Xử lý sự cố thường gặp

- **Lỗi `SQLSTATE[HY000] [2002] Connection refused` khi đăng nhập:** Container MySQL chưa chạy hoặc đang khởi động. Chạy `docker compose ps` và `docker compose logs -f db` để kiểm tra.
- **Điện thoại thật không kết nối được `http://<LAN-IP>:8000/api`:** Kiểm tra máy tính và điện thoại có chung Wi-Fi (tắt cách ly AP Isolation trên router), tắt VPN, mở port `8000` trên Firewall, và đảm bảo Docker nginx đang listen `0.0.0.0:8000` (`docker compose ps`).
- **Sửa code Backend / Reset DB:** Chỉ cần sửa trực tiếp file trong `backend/` (volume đã mount live), còn nếu muốn xóa DB seed lại từ đầu chạy `docker compose down -v && docker compose up -d`.

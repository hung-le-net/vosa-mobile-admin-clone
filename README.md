# VOSA Mobile Admin — Monorepo (Flutter App + Laravel Dev Backend + Docker)

Ứng dụng quản trị kho cảng **VOSA Admin** (Flutter) kết nối mặc định tới **backend production** tại `https://backend.vosa.theappnow.net/api`. Repository đồng thời chứa một bản **Laravel backend dùng riêng cho phát triển/kiểm thử local**, cùng **MySQL 8.0** và **Redis 7.4** chạy bằng Docker Compose. Backend trong thư mục `backend/` không phải backend production; chạy Docker chỉ tạo môi trường dev độc lập, không cập nhật dữ liệu production.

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
| **Backend Laravel Dev / PHP** | `laravel/framework 10.50.0` · `php:8.3.14-fpm-bookworm` · `composer:2.8.4` | Môi trường local trong Docker |
| **Database & Cache Dev** | `mysql:8.0.40` (cổng `3307`) · `redis:7.4.1-alpine` (cổng `6380`) | Auto-migrate & auto-seed local |
| **Web Proxy Dev** | `nginx:1.27.3-alpine` (cổng `8000`) | Phục vụ API local `/api/*` |

### Cấu hình địa chỉ API (`--dart-define=BASE_URL=...`)
- **Mặc định:** App kết nối trực tiếp tới backend chính thức **`https://backend.vosa.theappnow.net/api`** (không cần truyền thêm tham số).
- **Chạy với Docker local:** Truyền `--dart-define=BASE_URL=...` (ví dụ `http://localhost:8000/api` cho Desktop/iOS Simulator, `http://10.0.2.2:8000/api` cho Android Emulator) hoặc đổi trực tiếp tại nút **Cấu hình máy chủ** trên màn hình Đăng nhập. Chỉ chọn URL local khi muốn thử bản backend dev trong repository.

### Tính năng ứng dụng
- Đăng nhập qua API Laravel, kiểm tra trạng thái và quyền quản trị viên; tự làm mới phiên đăng nhập.
- Dashboard vận hành và báo cáo tồn kho, phiếu cân với bộ lọc, phân trang và bố cục hỗ trợ xoay ngang.
- Tra cứu, tạo, sửa và quản lý tài khoản người dùng; cập nhật mật khẩu cá nhân.
- Trung tâm thông báo vận hành trong ứng dụng, tùy chọn thông báo và trạng thái cảnh báo tồn kho.
- Cấu hình máy chủ từ màn hình đăng nhập, khóa ứng dụng/đăng nhập sinh trắc học và giao diện tiếng Việt/tiếng Anh, sáng/tối.

Thông báo vận hành hiển thị trong ứng dụng, không phải thông báo đẩy (push notification).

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

## 3. Khởi chạy Backend Dev & Database bằng Docker (1 lệnh)

Phần này chỉ dựng **backend dev local** từ thư mục `backend/`; đây không phải backend production mà ứng dụng sử dụng mặc định. Bạn **không cần cài PHP, Composer hay MySQL trên máy**. Từ thư mục gốc `VOSA`:

```bash
docker compose up -d --build
```

Docker sẽ tự động:
1. Khởi tạo `mysql:8.0.40` (tên container `vosa-db`, host port `3307`) và `redis:7.4.1-alpine` (`vosa-redis`, host port `6380`).
2. Build `vosa-backend` (`php:8.3.14-fpm-bookworm` + `composer:2.8.4`), tự động tạo `backend/.env` từ `backend/.env.example`, chạy `composer install` nếu thiếu `vendor/`, đợi MySQL sẵn sàng.
3. Tự động chạy `php artisan migrate --force` và **tự động seed dữ liệu dev (`DevelopmentSeeder`)** nếu bảng `users` đang trống.
4. Khởi động `vosa-nginx` mở API tại **`http://localhost:8000/api`**.

Theo dõi quá trình khởi tạo lần đầu (mất khoảng 30–60 giây cho migration + seed):
```bash
docker compose logs -f backend
```
Khi thấy dòng `[vosa-backend] Starting PHP-FPM...` nghĩa là API đã sẵn sàng!

*(Nếu cổng `8000`, `3307` hoặc `6380` trên máy bạn đang bị dịch vụ khác chiếm, chạy kèm biến môi trường, ví dụ: `BACKEND_PORT=8080 MYSQL_PORT=3308 docker compose up -d`)*

### Tài khoản Admin mẫu của backend dev
> Lưu ý: Mobile App là **VOSA Admin**, chỉ cho phép tài khoản có vai trò **Admin** đăng nhập (tài khoản `operator_user`, `ceo_user`, `client_user` sẽ bị chặn quyền theo SPEC).
> Các tài khoản dưới đây chỉ được seed vào database Docker local; không dùng chúng để đăng nhập backend production.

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

### 4.1. Chạy kiểm tra tự động (Static Analysis & Unit Tests)
Chạy được trên cả Windows, macOS và Linux mà không cần bật Docker:
```bash
flutter analyze
flutter test
```

### 4.2. Mở ứng dụng Desktop trực tiếp (không cần mở máy ảo)
Kết nối tới backend chính thức (`https://backend.vosa.theappnow.net/api`):
```bash
# Trên Windows:
flutter run -d windows

# Trên macOS:
flutter run -d macos

# Trên Linux:
flutter run -d linux
```
Nếu muốn kết nối tới Docker Backend local (`http://localhost:8000/api`), thêm `--dart-define=BASE_URL=http://localhost:8000/api`.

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
   # Kết nối backend chính thức (https://backend.vosa.theappnow.net/api):
   flutter run -d emulator-5554

   # Hoặc kết nối Docker Backend local trên máy tính:
   flutter run -d emulator-5554 --dart-define=BASE_URL=http://10.0.2.2:8000/api
   ```
   *(Trên Android Emulator, `10.0.2.2` là địa chỉ trỏ về `localhost` của máy tính host đang chạy Docker.)*

### 5.3. Chạy hoặc cài APK lên Điện thoại Android thật

#### Cách A — Cắm cáp USB chạy trực tiếp (Kết nối Backend chính thức)
Khi dùng backend chính thức (`https://backend.vosa.theappnow.net/api`), điện thoại chỉ cần có kết nối Internet (Wi-Fi/4G/5G), **không cần** cấu hình IP LAN hay mở Firewall trên máy tính:

1. **Bật gỡ lỗi USB trên điện thoại Android:**
   - Vào *Settings (Cài đặt) → About phone (Giới thiệu điện thoại)* → chạm **7 lần** vào *Build number (Số hiệu bản tạo)* để mở **Developer options (Tùy chọn nhà phát triển)**.
   - Vào *Settings → System → Developer options* → bật **USB debugging (Gỡ lỗi USB)**.
2. **Kết nối cáp USB:** Cắm cáp dữ liệu vào máy tính, trên màn hình điện thoại bấm **Allow (Cho phép)** ở hộp thoại *"Allow USB debugging?"* (nên tích *Always allow from this computer*).
3. **Kiểm tra thiết bị nhận diện:**
   ```bash
   flutter devices
   ```
   Ghi nhận mã thiết bị Android (ví dụ `RFCW30XXXXX`).
4. **Chạy app trực tiếp lên điện thoại:**
   ```bash
   # Mặc định kết nối thẳng tới https://backend.vosa.theappnow.net/api
   flutter run -d <device-id>

   # (Hoặc nếu chỉ có 1 thiết bị đang cắm, có thể gõ ngắn gọn:)
   flutter run
   ```
   *(Nếu muốn trỏ sang Docker local trên máy tính thay vì backend chính thức, đảm bảo cùng Wi-Fi, mở cổng `8000` trên Firewall và chạy `flutter run -d <device-id> --dart-define=BASE_URL=http://<LAN-IP>:8000/api`.)*

#### Cách B — Build file `.apk` gửi cài đặt
```bash
# Mặc định trỏ về https://backend.vosa.theappnow.net/api:
flutter build apk --release
```
File xuất ra tại `build/app/outputs/flutter-apk/app-release.apk`.

---

## 6. Hướng dẫn chi tiết cho iPhone / iOS (Chỉ hỗ trợ trên macOS)

> Lưu ý: Apple bắt buộc dùng máy **macOS + Xcode** để biên dịch và cài app lên iOS Simulator hoặc iPhone thật. App đã cấu hình sẵn `NSAppTransportSecurity` (`NSAllowsLocalNetworking`) và `NSLocalNetworkUsageDescription` trong `ios/Runner/Info.plist` để gọi được HTTP tới Docker local.

### 6.1. Chạy trên iOS Simulator
```bash
cd ios && pod install && cd ..
open -a Simulator
flutter run -d ios
# Hoặc kết nối Docker local:
flutter run -d ios --dart-define=BASE_URL=http://localhost:8000/api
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
5. Chạy app từ terminal (thay `<MAC-LAN-IP>` bằng IP Wi-Fi của máy Mac từ lệnh `ipconfig getifaddr en0` nếu dùng Docker local):
   ```bash
   # Kết nối backend chính thức:
   flutter run -d <iphone-device-id>

   # Hoặc kết nối Docker local:
   flutter run -d <iphone-device-id> --dart-define=BASE_URL=http://<MAC-LAN-IP>:8000/api
   ```
6. **Lần đầu mở app trên iPhone:**
   - Nếu iPhone báo *Untrusted Developer*: vào *Settings → General → VPN & Device Management* → chọn Apple ID của bạn → bấm **Trust**.
   - Khi iOS hiện popup *"VOSA Admin would like to find and connect to devices on your local network"*, chọn **Allow** để app kết nối tới Docker backend trên máy Mac.

---

## 7. Xử lý sự cố thường gặp

- **Lỗi `SQLSTATE[HY000] [2002] Connection refused` khi dùng backend dev local:** Container MySQL chưa chạy hoặc đang khởi động. Chạy `docker compose ps` và `docker compose logs -f db` để kiểm tra. Lỗi này không liên quan tới database production.
- **Điện thoại thật không kết nối được `http://<LAN-IP>:8000/api`:** Kiểm tra máy tính và điện thoại có chung Wi-Fi (tắt cách ly AP Isolation trên router), tắt VPN, mở port `8000` trên Firewall, và đảm bảo Docker nginx đang listen `0.0.0.0:8000` (`docker compose ps`).
- **Sửa backend dev / Reset DB local:** Chỉ cần sửa trực tiếp file trong `backend/` (volume đã mount live). Muốn xóa database dev và seed lại từ đầu, chạy `docker compose down -v && docker compose up -d`. Thao tác này không tác động tới backend production.

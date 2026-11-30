# ĐẶC TẢ KỸ THUẬT (TECHNICAL SPECIFICATION)

## Ứng dụng VOSA Mobile Admin – Giai đoạn 1 (MVP)

| Thông tin tài liệu | Chi tiết |
| --- | --- |
| **Tên dự án** | VOSA Mobile Admin App (Quản trị & Giám sát Khai thác Kho Cảng) |
| **Đơn vị áp dụng** | Chi nhánh Công ty CP Đại lý Hàng hải Việt Nam – Đại lý Hàng hải Quảng Ninh |
| **Phiên bản** | 1.0.0 (MVP / Phase 1) |
| **Đối tượng sử dụng** | Quản trị viên Hệ thống (`system_admin` / Admin Khai thác) |
| **Trạng thái** | Draft – Sẵn sàng review kỹ thuật |

---

## 1. Tổng quan & Nguyên tắc Kiến trúc (Overview & Architectural Principles)

### 1.1. Mục tiêu Giai đoạn MVP

Xây dựng ứng dụng di động (iOS & Android) chuyên biệt cho nhóm người dùng **Admin** nhằm giải quyết hai bài toán cốt lõi trong vận hành kho bãi và cảng biển của VOSA:

1. **Quản trị định danh & phân quyền tức thời:** Cho phép Admin tạo, chỉnh sửa, khóa/xóa tài khoản và phân cấp vai trò (như `warehouse_manager`, `warehouse_staff`) trực tiếp trên điện thoại khi nhân sự biến động theo ca/kíp.
2. **Giám sát tiến độ vận hành theo thời gian thực:** Theo dõi tổng quan khai thác, tình trạng tồn kho và thống kê phiếu cân mà không cần truy cập giao diện Web trên máy tính.

### 1.2. Phạm vi MVP (Scope Definition)

* **Trong phạm vi (In-Scope – P0):**
  * Phân hệ **Tài khoản & Xác thực** (Đăng nhập, Sinh trắc học, Đổi mật khẩu, Cài đặt thông báo đẩy).
  * Phân hệ **Hệ thống** (Danh sách người dùng, CRUD tài khoản, Quản lý phân quyền).
  * Phân hệ **Quản lý khai thác – Tổng quan** (Dashboard KPIs, Cảnh báo vận hành).
  * Phân hệ **Báo cáo** (Tình trạng tồn kho, Thống kê & Tra cứu phiếu cân).
* **Ngoài phạm vi MVP (Out-of-Scope – Lùi sang Phase 2):**
  * Quản lý danh mục nền (Tàu, Sà lan, Cầu cân, Chất lượng hàng...).
  * Chi tiết Lịch trình tàu/sà lan, Phân bổ hàng hóa và Danh sách xe đăng ký dạng bảng lớn.
  * Mọi thao tác **Tạo / Sửa / Xóa / Import Excel** liên quan đến dữ liệu nghiệp vụ (Kế hoạch, Phiếu cân, Tồn kho).

### 1.3. Nguyên tắc Phân tách Quyền (Dual-Permission Architecture)

Hệ thống áp dụng cơ chế kiểm soát truy cập nghiêm ngặt ở cả tầng **API Gateway** và **Backend Service**:

* **Luồng Quản trị (Identity & RBAC Domain):** Cho phép **Full CRUD** (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`).
* **Luồng Nghiệp vụ (Operational & Reporting Domain):** Áp dụng **Strict Read-Only** (chỉ cho phép `GET`). Mọi request mang phương thức ghi (`POST`, `PUT`, `PATCH`, `DELETE`) từ Mobile Admin App tới các endpoint nghiệp vụ sẽ bị chặn ngay tại API Gateway với mã lỗi `403 Forbidden`.

---

## 2. Kiến trúc Hệ thống & Công nghệ Đề xuất (System Architecture & Tech Stack)

| Tầng hệ thống | Công nghệ đề xuất | Vai trò & Ràng buộc |
| --- | --- | --- |
| **Mobile Client** | Flutter | Cross-platform (iOS 14+, Android 10+). Giao diện tối ưu cho màn hình nhỏ, ẩn hoàn toàn các nút CUD ở màn hình nghiệp vụ. |
| **API Gateway** | Kong / NGINX / AWS API Gateway (đồng bộ với folder backend) | Định tuyến, Rate Limiting, xác thực JWT, thực thi chính sách chặn HTTP Methods ghi đối với Operational APIs. |
| **Backend Services** | Laravel (đồng bộ với folder backend) | Tách biệt rõ 4 module: `User & RBAC Service`, `Operations & Reporting Service (Read-Only)`, `Notification Service`, `Audit Log Service`. |
| **Cơ sở dữ liệu** | MySQL (đồng bộ với folder backend) | Kết nối **Read/Write** vào `Identity DB` (Users, Roles). Kết nối **Read Replica** (tài khoản DB chỉ có quyền `SELECT`) vào `Operational DB` (Kế hoạch, Phiếu cân, Tồn kho). |
| **Cache & Realtime** | Redis + WebSocket / SSE | Lưu cache KPI tổng quan (TTL 30–60s), quản lý token thu hồi (Blacklist) và đẩy cảnh báo thời gian thực. |
| **Thông báo đẩy** | Firebase Cloud Messaging (FCM) & APNs | Gửi cảnh báo sự cố vận hành (vượt tải, tồn âm) và cảnh báo bảo mật tài khoản. |
| **Lưu vết (Audit)** | Elasticsearch / OpenSearch hoặc bảng Append-Only | Lưu trữ bất biến mọi thao tác của Admin (tạo/sửa/xóa/phân quyền user, đăng nhập). |

Ghi chú: Luôn đối chiếu với folder backend của thư mục gốc (/home/hunglenet/Desktop/VOSA/backend)

---

## 3. Đặc tả Chức năng Chi tiết (Functional Specifications)

### 3.1. Phân hệ Tài khoản & Xác thực (Auth & Account Management)

#### F1.1 – Đăng nhập & Bảo mật phiên

* **Đầu vào:** `username`, `password`.
* **Luồng xử lý:**
  1. Xác thực thông tin tại `Identity Service`. Kiểm tra vai trò tài khoản bắt buộc phải là `system_admin` (từ chối đăng nhập trên app này nếu là `warehouse_staff` hoặc tài khoản bị khóa).
  2. Trả về cặp `access_token` (hết hạn sau 15 phút) và `refresh_token` (hết hạn sau 7 ngày, xoay vòng sau mỗi lần làm mới).
  3. Lưu token an toàn trong **iOS Keychain** / **Android Keystore** (tuyệt đối không lưu dạng plain-text trong LocalStorage/SharedPreferences).
* **Đăng nhập sinh trắc học (Biometric Auth):** Cho phép bật/tắt FaceID/Vân tay sau lần đăng nhập thành công đầu tiên để mở khóa nhanh phiên làm việc.

#### F1.2 – Thông tin tài khoản & Cài đặt

* **Xem thông tin cá nhân:** Hiển thị Họ tên, Tên tài khoản, Email, Số điện thoại, Vai trò hiện tại, Thời gian đăng nhập gần nhất.
* **Đổi mật khẩu:** Yêu cầu nhập `current_password`, `new_password`, `confirm_password`. Mật khẩu mới tối thiểu 8 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt. Sau khi đổi thành công, tự động thu hồi toàn bộ phiên đăng nhập trên các thiết bị khác.
* **Cài đặt thông báo đẩy (Push Notification Settings):** Cung cấp các nút gạt (Toggle) để Admin tự cấu hình loại cảnh báo muốn nhận:
  * Cảnh báo phiếu cân xuất vượt trọng lượng cho phép / vượt ngưỡng cảnh báo quá hạn.
  * Cảnh báo kế hoạch chuyển sang trạng thái `Mở` hoặc `Kết thúc`.
  * Cảnh báo phát hiện tồn kho âm bất thường.
* **Đăng xuất:** Gửi yêu cầu hủy `refresh_token`, xóa FCM Device Token gắn với thiết bị và dọn sạch cache cục bộ.

### 3.2. Phân hệ Hệ thống – Quản lý Người dùng & Phân quyền (Full CRUD)

#### F2.1 – Danh sách & Tìm kiếm Người dùng

* **Hiển thị:** Danh sách dạng thẻ (Card List) hỗ trợ phân trang vô hạn (Infinite Scroll, 20 bản ghi/trang), mỗi thẻ gồm: Họ và tên, Tài khoản (`username`), Vai trò (Badge màu phân biệt), Trạng thái (`Đang hoạt động` / `Đã khóa`), Email.
* **Bộ lọc & Tìm kiếm:** Tìm kiếm theo từ khóa (`Tên người dùng`, `Tên tài khoản`, `Email`, `Số điện thoại`) và lọc theo `Vai trò` (`warehouse_manager`, `warehouse_staff`, `system_admin`) hoặc `Trạng thái`.

#### F2.2 – Tạo mới Tài khoản (Create User)

* **Các trường nhập liệu (khớp chuẩn hệ thống VOSA):**
  * **Họ** (*Bắt buộc*, tối đa 50 ký tự)
  * **Tên** (*Bắt buộc*, tối đa 50 ký tự)
  * **Tài khoản (dùng để đăng nhập)** (*Bắt buộc*, duy nhất, không dấu/khoảng trắng, từ 4 đến 30 ký tự)
  * **Mật khẩu** (*Bắt buộc*, có nút hiển thị/ẩn)
  * **Vai trò** (*Bắt buộc*, Dropdown chọn: `warehouse_manager`, `warehouse_staff`, v.v.)
  * **Email**, **Email gửi** (tùy chọn, kiểm tra định dạng email hợp lệ)
  * **Số điện thoại**, **Địa chỉ** (tùy chọn)
* **Ràng buộc nghiệp vụ:**
  * Nếu `username` đã tồn tại, trả về lỗi `409 Conflict` kèm thông báo *"Tên tài khoản đã tồn tại trên hệ thống"*.
  * Mật khẩu phải được băm bằng thuật toán `bcrypt` hoặc `Argon2id` trước khi lưu vào cơ sở dữ liệu.

#### F2.3 – Chỉnh sửa, Phân cấp Quyền & Đặt lại Mật khẩu (Update User & RBAC)

* **Chỉnh sửa thông tin:** Cho phép sửa `Họ`, `Tên`, `Email`, `Email gửi`, `Số điện thoại`, `Địa chỉ`. Trường `Tài khoản (username)` bị khóa (Read-Only), không cho phép thay đổi sau khi tạo.
* **Phân cấp / Thay đổi Vai trò (Role Assignment):**
  * Admin có thể nâng/hạ quyền của tài khoản (ví dụ: từ `warehouse_staff` lên `warehouse_manager` hoặc ngược lại).
  * **Cơ chế áp dụng ngay lập tức:** Khi vai trò bị thay đổi hoặc tài khoản bị chuyển sang trạng thái `Khóa (Inactive)`, hệ thống lập tức đưa token hiện hành của người dùng đó vào Redis Blacklist để buộc đăng xuất và áp dụng quyền mới.
* **Đổi / Đặt lại mật khẩu cho người dùng:** Cho phép Admin cấp lại mật khẩu mới cho tài khoản kho khi nhân viên quên mật khẩu.
* **Xem ma trận phân quyền (Role Permissions View):** Màn hình tra cứu danh sách các Role hiện có và chi tiết các quyền (Permissions) đi kèm từng Role để Admin đối chiếu trước khi gán.

#### F2.4 – Xóa Tài khoản (Delete User)

* **Quy trình xác nhận:** Hiển thị hộp thoại cảnh báo *"Xác nhận xóa tài khoản `<username>`?"* (bắt buộc xác nhận 2 bước).
* **Ràng buộc an toàn:**
  * Không cho phép Admin tự xóa chính tài khoản đang đăng nhập.
  * Ưu tiên áp dụng **Soft Delete** (`deleted_at`, `is_active = false`) ở tầng cơ sở dữ liệu nhằm giữ nguyên tính toàn vẹn lịch sử đối với các Kế hoạch và Phiếu cân mà nhân sự đó từng thao tác trước đây.

### 3.3. Phân hệ Quản lý Khai thác – Tổng quan (Operations Overview – Read-Only)

#### F3.1 – Bảng điều khiển KPI Thời gian thực (Executive Summary)

Hiển thị bộ lọc thời gian nhanh (`Hôm nay`, `7 ngày qua`, `Tháng này`) và các thẻ chỉ số chính:

1. **Tổng sản lượng Nhập kho:** Khối lượng hàng thực tế (tấn / kg) qua cân nhập trong kỳ.
2. **Tổng sản lượng Xuất kho:** Khối lượng hàng thực tế (tấn / kg) qua cân xuất trong kỳ.
3. **Kế hoạch đang hoạt động:** Tổng số kế hoạch có trạng thái `Mở` (phân tách số lượng Nhập / Xuất).
4. **Tàu & Phương tiện:** Số chuyến tàu đang làm hàng và tổng lượt xe đã hoàn thành cân trong ngày.

#### F3.2 – Theo dõi Tiến độ Kế hoạch Trọng điểm (Active Plan Progress)

* Hiển thị danh sách các kế hoạch đang ở trạng thái `Mở`, sắp xếp theo thời gian cập nhật gần nhất.
* Mỗi thẻ hiển thị: `Mã lệnh giao nhận`, `Chuyến tàu`, `Chủ hàng`, `Kho`, Hướng hàng (`Nhập` / `Xuất`) và thanh tiến độ hoàn thành tính theo công thức:
  * **Tiến độ (%)** = (Tổng trọng lượng hàng đã cân / Tổng trọng lượng vận tải kế hoạch) * 100%
* Không có bất kỳ nút tạo, sửa, xóa hay chuyển trạng thái (`Mở` / `Đóng` / `Kết thúc`) nào trên giao diện này.

#### F3.3 – Trung tâm Cảnh báo Vận hành (Live Alerts Feed)

Hiển thị danh sách cảnh báo theo mức độ ưu tiên (`Cao` – Đỏ, `Trung bình` – Vàng):

* **Cảnh báo vượt tải phiếu cân xuất:** Kích hoạt khi xảy ra một trong 3 điều kiện kiểm soát nghiệp vụ:
  1. Trọng lượng hàng > Tổng trọng lượng vận tải
  2. Trọng lượng hàng > Tổng trọng lượng được phép vượt
  3. Trọng lượng hàng > Tổng trọng lượng vận tải + Trọng lượng cảnh báo quá hạn
* **Cảnh báo tồn kho âm:** Kích hoạt khi khối lượng tồn cuối kỳ của một mặt hàng tại bất kỳ kho nào < 0.

### 3.4. Phân hệ Báo cáo (Reporting – Read-Only)

#### F4.1 – Báo cáo Tình trạng Tồn kho (Inventory Report)

Dựa trên nghiệp vụ **Danh sách hàng tồn kho** và **Mẫu BC-VOSA-07D**:

* **Bộ lọc đa tiêu chí:** `Kho`, `Tàu`, `Số hiệu chuyến tàu`, `Chủ hàng`, `Hàng hóa`, `Khoảng thời gian` (mặc định 30 ngày gần nhất) và tùy chọn Checkbox `Chỉ tìm hàng tồn kho` (ẩn các dòng có tồn = 0).
* **Biểu đồ trực quan (Mobile-Optimized Chart):**
  * Chuyển đổi linh hoạt giữa 2 góc nhìn bằng Segmented Control: **Theo Kho** và **Theo Hàng hóa**.
  * Sử dụng biểu đồ **Thanh ngang xếp hạng (Horizontal Bar Chart)** hoặc **Treemap thu gọn** hiển thị Top 5 kho/mặt hàng chiếm tỷ trọng lớn nhất và nhóm "Khác", chạm vào từng phần để xem chính xác khối lượng (kg/tấn).
* **Danh sách chi tiết Xuất – Nhập – Tồn trong kỳ:** Hiển thị theo từng nhóm Kho / Chuyến tàu / Mặt hàng – Chất lượng với các chỉ số: `Đầu kỳ`, `Nhập`, `Xuất`, `Hiệu chỉnh`, `Chuyển kho` và `Cuối kỳ`:
  * **Tồn cuối kỳ** = Tồn đầu kỳ + Nhập - Xuất + Hiệu chỉnh +/- Chuyển kho
  * *(Ghi chú: Highlight màu đỏ nổi bật nếu Tồn cuối kỳ < 0 để Admin kịp thời chỉ đạo kiểm tra).*

#### F4.2 – Thống kê & Tra cứu Phiếu cân (Weighing Slips Statistics)

Dựa trên nghiệp vụ **Danh sách phiếu cân**, **Báo cáo chi tiết giao nhận** và **Tổng hợp xe nhập kho (BC-VOSA-08)**:

* **Bộ lọc:** `Số phiếu`, `Kế hoạch`, `Kho`, `Hàng hóa`, `Chủ hàng`, `Hướng hàng` (Nhập / Xuất), `Khoảng thời gian`, `Hình thức nhập` (Qua cân / Không qua cân).
* **Thẻ tóm tắt thống kê (Summary Strip):** Hiển thị ngay đầu màn hình tổng số lượt phiếu cân thỏa mãn bộ lọc, Tổng Trọng lượng hàng thực tế và Tổng Chênh lệch giao nhận.
* **Chi tiết từng Phiếu cân (Bottom Sheet / Detail Screen – Read-Only):** Khi bấm vào một phiếu cân, hiển thị đầy đủ thông tin đối soát:
  * **Thông tin hành trình:** `Số phiếu`, `Số RO`, `Số tờ khai`, `Chuyến tàu`, `Sà lan`, `Cầu cân`, `Số xe / Số mooc`, `Số chì`, `Ngày giờ vào`, `Ngày giờ ra` (tự động tính `Thời gian làm hàng` theo phút).
  * **Thông tin trọng lượng (kiểm chứng theo công thức chuẩn hệ thống VOSA):**
    * **Tổng trọng lượng** = (Cân bì + Hàng) - Cân bì
    * **Trọng lượng bì** = Số lượng kiện * Trọng lượng kiện
    * **Trọng lượng hàng** = Tổng trọng lượng - Trọng lượng bì
    * **Chênh lệch** = Trọng lượng hàng - Khối lượng đã giao

---

## 4. Đặc tả Giao diện Lập trình (RESTful API Contracts)

* **Base URL:** `https://api.vosa-qn.vn/mobile-admin/v1`
* **Header bắt buộc (ngoại trừ Auth):** `Authorization: Bearer <access_token>`

### 4.1. Danh sách Endpoints Chính

| Phân hệ | Method | Endpoint | Quyền | Mô tả |
| --- | --- | --- | --- | --- |
| **Auth** | `POST` | `/auth/login` | Public | Đăng nhập, kiểm tra role `system_admin`, cấp JWT |
| **Auth** | `POST` | `/auth/refresh` | Public | Làm mới `access_token` |
| **Auth** | `POST` | `/auth/logout` | Admin | Thu hồi token & xóa FCM device token |
| **Account** | `GET` | `/me` | Admin | Lấy hồ sơ cá nhân & cấu hình thông báo |
| **Account** | `PUT` | `/me/password` | Admin | Đổi mật khẩu cá nhân |
| **Account** | `PATCH` | `/me/notification-settings` | Admin | Bật/tắt các loại Push Notification |
| **Users** | `GET` | `/users` | Admin (R) | Lấy danh sách user (hỗ trợ phân trang & filter) |
| **Users** | `GET` | `/users/{id}` | Admin (R) | Xem chi tiết một tài khoản |
| **Users** | `POST` | `/users` | Admin (W) | Tạo mới tài khoản người dùng |
| **Users** | `PUT` | `/users/{id}` | Admin (W) | Cập nhật thông tin & vai trò tài khoản |
| **Users** | `PATCH` | `/users/{id}/password` | Admin (W) | Đặt lại mật khẩu cho người dùng |
| **Users** | `PATCH` | `/users/{id}/status` | Admin (W) | Khóa / Mở khóa trạng thái tài khoản |
| **Users** | `DELETE` | `/users/{id}` | Admin (W) | Soft-delete tài khoản người dùng |
| **RBAC** | `GET` | `/roles` | Admin (R) | Lấy danh sách vai trò & ma trận quyền |
| **Overview** | `GET` | `/dashboard/summary` | Admin (R) | Lấy KPI sản lượng, tàu, kế hoạch đang Mở |
| **Overview** | `GET` | `/dashboard/active-plans` | Admin (R) | Tiến độ các kế hoạch đang thực hiện |
| **Overview** | `GET` | `/dashboard/alerts` | Admin (R) | Danh sách cảnh báo vượt tải & tồn kho âm |
| **Reports** | `GET` | `/reports/inventory/chart` | Admin (R) | Dữ liệu biểu đồ tồn kho (`groupBy=warehouse` hoặc `product`) |
| **Reports** | `GET` | `/reports/inventory` | Admin (R) | Bảng chi tiết Xuất – Nhập – Tồn theo bộ lọc |
| **Reports** | `GET` | `/reports/weighing-slips` | Admin (R) | Danh sách & tổng hợp thống kê phiếu cân |
| **Reports** | `GET` | `/reports/weighing-slips/{id}` | Admin (R) | Chi tiết đầy đủ 1 phiếu cân |

> **Chính sách Gateway (Hard Policy):** Tất cả các đường dẫn bắt đầu bằng `/dashboard/*` và `/reports/*` chỉ được phép cấu hình route cho phương thức `GET`. Bất kỳ request `POST`, `PUT`, `PATCH`, `DELETE` nào gửi đến các prefix này phải bị Gateway từ chối ngay lập tức với HTTP Status `405 Method Not Allowed` hoặc `403 Forbidden`.

### 4.2. Chuẩn phản hồi JSON (Standard Response Envelope)

```json
{
  "success": true,
  "code": "OK",
  "message": "Thành công",
  "data": {},
  "meta": {
    "page": 1,
    "limit": 20,
    "totalItems": 152,
    "totalPages": 8
  },
  "timestamp": "2026-11-20T03:53:00Z"
}
```

---

## 5. Mô hình Dữ liệu Cốt lõi & Lưu vết (Data Model & Audit Trail)

### 5.1. Cấu trúc Bảng Quản trị (Identity DB – Read/Write)

* **`users`**: `id (PK)`, `username (UNIQUE)`, `password_hash`, `first_name`, `last_name`, `email`, `sender_email`, `phone`, `address`, `role_id (FK)`, `status (ACTIVE / LOCKED)`, `created_by`, `created_at`, `updated_at`, `deleted_at`.
* **`roles`**: `id (PK)`, `code (UNIQUE: system_admin, warehouse_manager, warehouse_staff)`, `name`, `description`.
* **`role_permissions`**: `role_id (FK)`, `permission_code` (ví dụ: `user:create`, `plan:read`, `report:read`).
* **`user_devices`**: `id (PK)`, `user_id (FK)`, `fcm_token`, `platform (IOS / ANDROID)`, `alert_preferences (JSONB)`, `last_active_at`.

### 5.2. Cơ chế Lưu vết Bất biến (`admin_audit_logs`)

Mọi thao tác của Admin trên Mobile App (đặc biệt là nhóm hành động CRUD tài khoản và đăng nhập) đều bắt buộc ghi nhận bất đồng bộ (qua Message Queue) vào bảng `admin_audit_logs` (chỉ cho phép `INSERT`, cấm `UPDATE` và `DELETE`):

* **Các trường lưu vết:** `id`, `actor_user_id`, `action` (`USER_CREATED`, `USER_UPDATED`, `ROLE_CHANGED`, `USER_DELETED`, `PASSWORD_RESET`, `ADMIN_LOGIN`), `target_entity`, `target_id`, `before_state (JSONB)`, `after_state (JSONB)`, `ip_address`, `device_info`, `created_at`.

---

## 6. Yêu cầu Phi chức năng (Non-Functional Requirements)

### 6.1. Bảo mật (Security)

* **Truyền tải:** Bắt buộc HTTPS với TLS 1.3 và áp dụng **SSL/Certificate Pinning** trên Mobile App để chống tấn công Man-in-the-Middle (MITM).
* **Phòng chống Brute-force:** Khóa tạm thời tài khoản 15 phút nếu đăng nhập sai quá 5 lần liên tiếp; áp dụng Rate Limit tại Gateway (tối đa 100 request/phút/IP).
* **Bảo vệ dữ liệu cục bộ:** Không lưu dữ liệu báo cáo nhạy cảm vào bộ nhớ ngoài; làm mờ màn hình ứng dụng (App Switcher Privacy Screen) khi đưa ứng dụng xuống chạy nền.
* **Tự động đăng xuất (Idle Timeout):** Yêu cầu xác thực lại bằng sinh trắc học hoặc mật khẩu nếu không có thao tác quá 15 phút.

### 6.2. Hiệu năng (Performance)

* **Thời gian phản hồi API:**
  * API CRUD tài khoản & Chi tiết phiếu cân: <= 300 ms (P95).
  * API Dashboard Tổng quan (đọc từ Redis Cache): <= 500 ms (P95).
  * API Báo cáo Tồn kho & Phiếu cân (truy vấn Read Replica có đánh Index theo `created_at`, `warehouse_id`, `voyage_id`): <= 1.5 giây (P95).
* **Tối ưu Mobile:** Hỗ trợ Pull-to-refresh trên mọi màn hình danh sách/báo cáo; sử dụng Skeleton Loading để tránh giật giao diện; giới hạn mặc định khoảng thời gian lọc báo cáo là 30 ngày (tối đa 180 ngày/lần truy vấn) để tránh quá tải cơ sở dữ liệu.

### 6.3. Trải nghiệm & Độ tin cậy (Usability & Reliability)

* **Xử lý mất kết nối (Network Resilience):** Hiển thị banner thông báo rõ ràng khi thiết bị mất mạng (Offline) và nút "Thử lại" (Retry), tuyệt đối không làm crash ứng dụng.
* **Tương thích thiết bị:** Hỗ trợ màn hình từ 5.5 inch đến 6.9 inch (iOS 14+ và Android 10+), tối ưu hiển thị bảng số liệu bằng dạng thẻ gập/mở (Expandable Cards) thay vì cuộn ngang phức tạp.

---

## 7. Tiêu chí Nghiệm thu MVP (Acceptance Criteria)

Giai đoạn 1 (MVP) được xem là hoàn tất và sẵn sàng bàn giao nghiệm thu (UAT) khi thỏa mãn đầy đủ các điều kiện sau:

1. **Kiểm thử phân quyền nghiêm ngặt (Security Testing):** Xác nhận 100% các API thuộc nhóm `/dashboard/*` và `/reports/*` trả về `403` hoặc `405` khi gửi request `POST`/`PUT`/`DELETE` bằng token của Mobile Admin (kể cả khi gọi trực tiếp qua Postman/cURL, không qua UI).
2. **Kiểm thử luồng CRUD & Thu hồi quyền:** Khi Admin tạo mới, đổi vai trò hoặc xóa/khóa tài khoản `warehouse_manager` trên Mobile App, tài khoản đó lập tức chịu hiệu lực tương ứng trên cổng Web Kho VOSA trong vòng <= 5 giây.
3. **Kiểm thử đối soát số liệu:** Số liệu Tổng sản lượng, Tồn cuối kỳ và Trọng lượng hàng của từng Phiếu cân hiển thị trên Mobile App khớp chính xác **100%** (sai số = 0) so với các báo cáo xuất Excel (`BC-VOSA-07D`, Báo cáo Chi tiết giao nhận) trên hệ thống Web hiện hành.
4. **Kiểm thử lưu vết:** 100% các hành động Tạo/Sửa/Đổi quyền/Xóa người dùng của Admin đều được ghi nhận đầy đủ dữ liệu `before_state` và `after_state` trong `admin_audit_logs`.
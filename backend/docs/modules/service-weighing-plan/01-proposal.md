# Kế hoạch cân dịch vụ (Service Weighing Plan)

## 1. Mục tiêu

Quản lý kế hoạch cân hàng dịch vụ thông qua import file Excel, cho phép:

- Import danh sách phiếu cân từ file Excel vào kế hoạch
- Preview dữ liệu trước khi import
- Tự động tạo phiếu cân và cập nhật tiến độ
- Theo dõi số lượng kế hoạch vs thực tế cân
- Lưu trữ lịch sử các phiếu cân

**Điểm khác biệt**: Module này hoàn toàn độc lập với hệ thống kho, chỉ tập trung vào việc cân dịch vụ.

## 2. Đối tượng sử dụng

- **Nhân viên văn phòng**: Import file Excel, theo dõi tiến độ
- **Nhân viên cân tại bãi**: Tạo phiếu cân, nhập số liệu thực tế
- **Quản lý**: Xem báo cáo, tổng hợp

## 3. Quy trình hoạt động

### Bước 1: Chọn kế hoạch và import

- Mở modal chọn kế hoạch đã có trong hệ thống
- Chọn file Excel chứa danh sách phiếu cân cần tạo
- Preview dữ liệu trước khi import
- Xác nhận import để tạo các phiếu cân và cập nhật số lượng cho kế hoạch

### Bước 2: Xem và chỉnh sửa (nếu cần)

- Hệ thống hiển thị kế hoạch với hàng hóa đã import
- Có thể chỉnh sửa thông tin chung (ghi chú, tham chiếu)
- Xóa/sửa chi tiết hàng hóa nếu cần

### Bước 3: Thực hiện cân

- Nhân viên bãi tạo phiếu cân cho từng lần cân
- Hệ thống tự động cập nhật số lượng đã cân
- Khi có số lượng cân, không được sửa số lượng kế hoạch nhỏ hơn số lượng đã cân

### Bước 4: Đóng kế hoạch

- Khi cần tạm dừng hoặc khóa kế hoạch
- Trạng thái: mở → đóng
- Không thể thêm/sửa chi tiết hàng hóa

### Bước 5: Kết thúc

- Kế hoạch tự động kết thúc khi cân đủ số lượng
- Hoặc kết thúc thủ công khi cần
- Trạng thái: đóng → kết thúc
- Có thể xem báo cáo tổng hợp

## 4. Cấu trúc file Excel import

File Excel có 1 sheet duy nhất:

### Sheet: Danh sách phiếu cân

| Cột          | Mô tả               | Ví dụ        |
| ------------ | ------------------- | ------------ |
| STT          | Số thứ tự           | 1, 2, 3...   |
| Mã hàng hóa  | Mã hàng hóa cần cân | HH001        |
| Tên hàng hóa | Tên hàng hóa        | Cát          |
| Đơn vị tính  | Đơn vị              | Tấn          |
| Chất lượng   | Chất lượng hàng     | Loại 1       |
| Số lượng     | Số lượng cần cân    | 100          |
| Biển số xe   | Biển số xe (nếu có) | 51A-12345    |
| Tài xế       | Tên tài xế (nếu có) | Nguyễn Văn A |
| Ghi chú      | Ghi chú phiếu cân   | -            |

_Lưu ý: Các cột xe, tài xế có thể để trống nếu chưa có thông tin_

## 4. Cấu trúc dữ liệu

Module sử dụng 3 bảng chính:

### 4.1. Kế hoạch cân (service_weighing_plans)

- Lưu thông tin chung của kế hoạch
- Liên kết với khách hàng (partners)
- Trạng thái: mở → đóng → kết thúc

### 4.2. Chi tiết kế hoạch (service_weighing_plan_details)

- Danh sách hàng hóa cần cân
- Số lượng kế hoạch và đã cân
- Tự động tính số lượng còn lại

### 4.3. Phiếu cân (service_weighing_slips)

- Lưu lại từng lần cân cụ thể
- Thông tin xe, tài xế, trọng lượng
- Liên kết với chi tiết kế hoạch

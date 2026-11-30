# Thiết kế CSDL - Kế hoạch cân dịch vụ (Service Weighing Plan)

## Mô tả

Module quản lý kế hoạch cân hàng dịch vụ, không liên quan đến xuất kho. Chỉ quản lý thông tin: hàng hóa, khách hàng, số lượng cần cân.

## Các bảng chính

### 1. service_weighing_plans

Lưu thông tin kế hoạch cân dịch vụ

| Column         | Type         | Description         | Notes                        |
| -------------- | ------------ | ------------------- | ---------------------------- |
| id             | BIGINT       | Primary key         | Auto increment               |
| plan_code      | VARCHAR(50)  | Mã kế hoạch         | Unique, required             |
| plan_date      | DATE         | Ngày kế hoạch       | Required                     |
| partner_id     | BIGINT       | ID khách hàng chính | FK to partners               |
| bill_of_lading | VARCHAR(100) | Mã vận đơn          | Optional                     |
| reference_code | VARCHAR(100) | Mã tham chiếu       | Optional                     |
| notes          | TEXT         | Ghi chú             | Optional                     |
| status         | ENUM         | Trạng thái          | 'open', 'closed', 'finished' |
| created_at     | TIMESTAMP    | Ngày tạo            | Default CURRENT_TIMESTAMP    |
| updated_at     | TIMESTAMP    | Ngày cập nhật       | Auto update                  |
| created_by     | BIGINT       | ID người tạo        | Optional                     |
| updated_by     | BIGINT       | ID người cập nhật   | Optional                     |

### 2. service_weighing_plan_details

Chi tiết hàng hóa trong kế hoạch

| Column             | Type          | Description        | Notes                        |
| ------------------ | ------------- | ------------------ | ---------------------------- |
| id                 | BIGINT        | Primary key        | Auto increment               |
| plan_id            | BIGINT        | ID kế hoạch        | FK to service_weighing_plans |
| good_id            | BIGINT        | ID hàng hóa        | FK to goods                  |
| unit_id            | BIGINT        | ID đơn vị tính     | FK to units                  |
| good_quality_id    | BIGINT        | ID chất lượng hàng | FK to good_qualities         |
| planned_quantity   | DECIMAL(15,3) | Số lượng kế hoạch  | Default 0                    |
| weighed_quantity   | DECIMAL(15,3) | Số lượng đã cân    | Default 0                    |
| remaining_quantity | DECIMAL(15,3) | Số lượng còn lại   | Generated: planned - weighed |
| notes              | VARCHAR(500)  | Ghi chú chi tiết   | Optional                     |
| created_at         | TIMESTAMP     | Ngày tạo           | Default CURRENT_TIMESTAMP    |
| updated_at         | TIMESTAMP     | Ngày cập nhật      | Auto update                  |

### 3. service_weighing_slips

Phiếu cân hàng dịch vụ

| Column             | Type          | Description          | Notes                               |
| ------------------ | ------------- | -------------------- | ----------------------------------- |
| id                 | BIGINT        | Primary key          | Auto increment                      |
| slip_code          | VARCHAR(50)   | Mã phiếu cân         | Unique, required                    |
| plan_detail_id     | BIGINT        | ID chi tiết kế hoạch | FK to service_weighing_plan_details |
| weighing_date      | DATETIME      | Thời gian cân        | Required                            |
| car_plate          | VARCHAR(20)   | Biển số xe           | Optional                            |
| mooc_no            | VARCHAR(20)   | Số mooc              | Optional                            |
| driver_name        | VARCHAR(100)  | Tên tài xế           | Optional                            |
| grossweight        | DECIMAL(15,3) | Trọng lượng cả       | Default 0                           |
| tareweight         | DECIMAL(15,3) | Trọng lượng bì       | Default 0                           |
| netweight          | DECIMAL(15,3) | Trọng lượng          | Generated: gross - tare             |
| packaging_num      | INT           | Số lượng bao         | Default 0                           |
| packaging_weight   | DECIMAL(15,3) | Trọng lượng bao bì   | Default 0                           |
| transport_order_id | VARCHAR(50)   | Mã lệnh giao nhận    | Optional                            |
| bol                | VARCHAR(50)   | Số B/L               | Optional                            |
| weighing_staff_id  | BIGINT        | ID nhân viên cân     | FK to users                         |
| notes              | TEXT          | Ghi chú              | Optional                            |
| created_at         | TIMESTAMP     | Ngày tạo             | Default CURRENT_TIMESTAMP           |
| updated_at         | TIMESTAMP     | Ngày cập nhật        | Auto update                         |
| created_by         | BIGINT        | ID người tạo         | Optional                            |

## Mối quan hệ

```
partners (1) -----> (N) service_weighing_plans (1) -----> (N) service_weighing_plan_details
                                        |
                                        | (1)
                                        |
                                        v
                                service_weighing_slips (N)
```

## Quy trình hoạt động

1. **Tạo kế hoạch**
    - Nhập thông tin chung: mã kế hoạch, ngày, khách hàng, v.v.
    - Trạng thái: `open`

2. **Thêm chi tiết hàng hóa**
    - Chọn hàng hóa, đơn vị, chất lượng
    - Nhập số lượng kế hoạch

3. **Thực hiện cân**
    - Tạo phiếu cân cho từng lần cân
    - Cập nhật số lượng đã cân vào chi tiết kế hoạch
    - Khi có số lượng cân, không được sửa số lượng kế hoạch nhỏ hơn số lượng đã cân

4. **Đóng kế hoạch**
    - Khi cần tạm dừng hoặc khóa kế hoạch
    - Trạng thái: `open` -> `closed`
    - Không thể thêm/sửa chi tiết hàng hóa

5. **Kết thúc**
    - Khi cân hết số lượng kế hoạch hoặc kết thúc thủ công
    - Trạng thái: `closed` -> `finished`
    - Kế hoạch hoàn tất

## Các API chính

### Service Weighing Plan

- `GET /api/service-weighing-plans` - Danh sách kế hoạch
- `POST /api/service-weighing-plans` - Tạo kế hoạch mới
- `GET /api/service-weighing-plans/{id}` - Chi tiết kế hoạch
- `PUT /api/service-weighing-plans/{id}` - Cập nhật kế hoạch
- `POST /api/service-weighing-plans/{id}/import` - Import hàng hóa vào kế hoạch
- `GET /api/service-weighing-plans/import/template` - Tải file mẫu
- `POST /api/service-weighing-plans/import/preview` - Preview dữ liệu trước import
- `POST /api/service-weighing-plans/{id}/close` - Đóng kế hoạch
- `POST /api/service-weighing-plans/{id}/finish` - Kết thúc kế hoạch

### Service Weighing Plan Details

- `GET /api/service-weighing-plan-details` - Danh sách chi tiết
- `POST /api/service-weighing-plan-details` - Thêm chi tiết
- `PUT /api/service-weighing-plan-details/{id}` - Cập nhật chi tiết
- `DELETE /api/service-weighing-plan-details/{id}` - Xóa chi tiết

### Service Weighing Slips

- `GET /api/service-weighing-slips` - Danh sách phiếu cân
- `POST /api/service-weighing-slips` - Tạo phiếu cân
- `GET /api/service-weighing-slips/{id}` - Chi tiết phiếu cân
- `PUT /api/service-weighing-slips/{id}` - Cập nhật phiếu cân
- `DELETE /api/service-weighing-slips/{id}` - Xóa phiếu cân

## Lưu ý

1. **Không liên quan đến kho**: Module này độc lập, không ảnh hưởng đến tồn kho
2. **Flexible**: Có thể tạo kế hoạch thủ công hoặc import hàng hóa vào kế hoạch có sẵn
3. **Modal import**: 1 dòng "Import" mở modal chọn kế hoạch và file Excel
4. **Preview**: Có preview dữ liệu trước khi xác nhận import
5. **Template**: Cung cấp file mẫu Excel chỉ cần nhập hàng hóa
6. **Tracking**: Theo dõi được số lượng kế hoạch vs đã cân

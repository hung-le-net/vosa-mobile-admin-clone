# Tài liệu API: Phiếu Cân Kho

## API Tạo Phiếu Cân

### Endpoint

**POST** `/api/warehouse-weighing-slip`

### Mô tả

Tạo mới phiếu cân kho dựa trên lệnh vận chuyển và thông tin được cung cấp.

### Tham số yêu cầu

#### Tham số Body

| Tham số                | Kiểu dữ liệu | Bắt buộc | Quy tắc kiểm tra                                                             | Mô tả                                        |
| ---------------------- | ------------ | -------- | ---------------------------------------------------------------------------- | -------------------------------------------- |
| `w_transport_order_id` | `integer`    | Có       | Bắt buộc, tồn tại trong bảng `w_transport_orders`                            | ID của lệnh vận chuyển liên quan             |
| `slip_number`          | `string`     | Có       | Bắt buộc, tối đa 255 ký tự, không trùng lặp trong bảng `w_weighing_slips`    | Mã phiếu cân                                 |
| `weighing_date`        | `string`     | Không    | Không bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`                             | Ngày giờ cân                                 |
| `date_in`              | `string`     | Có       | Bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`                                   | Thời gian xe vào                             |
| `date_out`             | `string`     | Có       | Bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`, phải bằng hoặc sau `date_in`     | Thời gian xe ra                              |
| `good_id`              | `integer`    | Có       | Bắt buộc, tồn tại trong bảng `goods`, phải khớp với chi tiết nhập/xuất       | ID của hàng hóa được cân                     |
| `packaging_num`        | `numeric`    | Có       | Bắt buộc                                                                     | Số lượng bao bì                              |
| `packaging_weight`     | `numeric`    | Có       | Bắt buộc                                                                     | Khối lượng bao bì                            |
| `in_weight`            | `numeric`    | Có       | Bắt buộc                                                                     | Khối lượng xe vào                            |
| `out_weight`           | `numeric`    | Có       | Bắt buộc                                                                     | Khối lượng xe ra                             |
| `delivered`            | `numeric`    | Không    | Không bắt buộc                                                               | Số lượng hàng đã giao                        |
| `partner_id`           | `integer`    | Không    | Không bắt buộc, bắt buộc nếu `good_direction` là 2, tồn tại trong `partners` | ID của đối tác liên quan đến lệnh vận chuyển |
| `car_plate`            | `string`     | Có       | Bắt buộc, tối đa 255 ký tự                                                   | Biển số xe                                   |

## API Cập nhật Phiếu Cân

### Endpoint

**PUT** `/api/warehouse-weighing-slip/{id}`

### Mô tả

Cập nhật phiếu cân kho hiện có dựa trên thông tin được cung cấp.

### Tham số yêu cầu

#### Tham số đường dẫn

| Tham số | Kiểu dữ liệu | Bắt buộc | Mô tả            |
| ------- | ------------ | -------- | ---------------- |
| `id`    | `integer`    | Có       | ID của phiếu cân |

#### Tham số Body

| Tham số                | Kiểu dữ liệu | Bắt buộc | Quy tắc kiểm tra                                                                            | Mô tả                                        |
| ---------------------- | ------------ | -------- | ------------------------------------------------------------------------------------------- | -------------------------------------------- |
| `w_transport_order_id` | `integer`    | Có       | Bắt buộc, tồn tại trong bảng `w_transport_orders`                                           | ID của lệnh vận chuyển liên quan             |
| `slip_number`          | `string`     | Có       | Bắt buộc, tối đa 255 ký tự, không trùng lặp trong bảng `w_weighing_slips` (trừ ID hiện tại) | Mã phiếu cân                                 |
| `weighing_date`        | `string`     | Không    | Không bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`                                            | Ngày giờ cân                                 |
| `date_in`              | `string`     | Có       | Bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`                                                  | Thời gian xe vào                             |
| `date_out`             | `string`     | Có       | Bắt buộc, định dạng ngày giờ `Y-m-d H:i:s`, phải bằng hoặc sau `date_in`                    | Thời gian xe ra                              |
| `good_id`              | `integer`    | Có       | Bắt buộc, tồn tại trong bảng `goods`, phải khớp với chi tiết nhập/xuất                      | ID của hàng hóa được cân                     |
| `packaging_num`        | `numeric`    | Có       | Bắt buộc                                                                                    | Số lượng bao bì                              |
| `packaging_weight`     | `numeric`    | Có       | Bắt buộc                                                                                    | Khối lượng bao bì                            |
| `in_weight`            | `numeric`    | Có       | Bắt buộc                                                                                    | Khối lượng xe vào                            |
| `out_weight`           | `numeric`    | Có       | Bắt buộc                                                                                    | Khối lượng xe ra                             |
| `delivered`            | `numeric`    | Không    | Không bắt buộc                                                                              | Số lượng hàng đã giao                        |
| `partner_id`           | `integer`    | Không    | Không bắt buộc, bắt buộc nếu `good_direction` là 2, tồn tại trong `partners`                | ID của đối tác liên quan đến lệnh vận chuyển |
| `car_plate`            | `string`     | Có       | Bắt buộc, tối đa 255 ký tự                                                                  | Biển số xe                                   |

## API Xóa Phiếu Cân

### Endpoint

**DELETE** `/api/warehouse-weighing-slip/{id}`

### Mô tả

Xóa phiếu cân kho theo ID được cung cấp.

### Tham số yêu cầu

#### Tham số đường dẫn

| Tham số | Kiểu dữ liệu | Bắt buộc | Mô tả            |
| ------- | ------------ | -------- | ---------------- |
| `id`    | `integer`    | Có       | ID của phiếu cân |

### Example Payload

```json
{
    "w_transport_order_id": 3,
    "slip_number": "slip_number",
    "date_in": "2024-10-12 12:30:00",
    "date_out": "2024-10-12 12:36:00",
    "good_id": 3,
    "packaging_num": 0,
    "packaging_weight": 0,
    "in_weight": 31370,
    "out_weight": 17680,
    "delivered": 13720,
    "car_plate": "TEST22"
}
```

# Documentation

## Cấu trúc thư mục

```
docs/
├── README.md                           # File này
└── modules/                           # Tài liệu các module
    └── service-weighing-plan/         # Module Kế hoạch cân dịch vụ
        ├── 01-proposal.md             # Đề xuất phát triển module
        ├── 02-database-design.md      # Thiết kế CSDL
        ├── 03-api-specification.md    # Chi tiết API (sẽ tạo sau)
        └── 04-user-guide.md           # Hướng dẫn sử dụng (sẽ tạo sau)
```

## Mô tả

Thư mục này chứa toàn bộ tài liệu kỹ thuật và business requirement của hệ thống VOSA.

### Các module hiện tại:
- **service-weighing-plan**: Module quản lý kế hoạch cân dịch vụ

### Quy trình tài liệu:
1. **Proposal**: Đề xuất và phê duyệt
2. **Database Design**: Thiết kế cơ sở dữ liệu
3. **API Specification**: Chi tiết API endpoints
4. **User Guide**: Hướng dẫn sử dụng

## Lưu ý
- Tên file được đánh số thứ tự để dễ theo dõi
- Mỗi module có thư mục riêng
- Cập nhật tài liệu đồng bộ với code

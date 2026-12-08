# Team 13 - No2: Quản lý giảng đường

Đồ án cuối kỳ môn Lập trình Web.

## Thành viên

| Thành viên | Vai trò | Phân hệ |
|---|---|---|
| Vũ Thị Hà | Team Leader - C | Giảng đường và thời khóa biểu |
| Nguyễn Văn Thắng | Developer A | Tài khoản và phân quyền |
| Trần Văn Duy | Developer B | Phòng học và môn học |

## Công nghệ

- Backend: PHP 8.6.x
- Frontend: Vue.js 3.5.x
- Database: MySQL
- Node.js: 26.x LTS

## API danh mục dùng chung

Sau khi tích hợp phân quyền từ Issue #3, gọi `GET /app/controller/catalog.php?type=<danh-muc>` cùng cookie phiên. Khi chạy PHP từ thư mục `final-api`, đường dẫn này nằm ngay dưới địa chỉ máy chủ PHP. Route hiện trả HTTP 503 cho GET trong khi chờ tích hợp auth.

| `type` | Trường trong mỗi mục | Thứ tự |
|---|---|---|
| `buildings` | `id`, `name` | Tên, sau đó ID |
| `school_years` | `code`, `name` | `sort_order`, sau đó `code` |
| `semesters` | `code`, `name` | `sort_order`, sau đó `code` |
| `devices` | `code`, `name` | `sort_order`, sau đó `code` |

Ví dụ dự kiến cho `GET /app/controller/catalog.php?type=buildings` với dữ liệu mẫu:

```json
{
  "success": true,
  "code": 200,
  "message": "Catalog loaded.",
  "data": [{"id": 1, "name": "Giảng đường A"}, {"id": 2, "name": "Giảng đường B"}],
  "errors": {}
}
```

Form phòng học hiển thị `name` và gửi `id` vào `classrooms.building_id`. Với thiết bị, năm học và kỳ học, hiển thị `name` và dùng `code` làm giá trị. Hợp đồng này đang chờ Duy xác nhận. Admin dùng API đọc cho form phòng và môn. Giáo vụ chỉ dùng các danh mục đọc cần cho thời khóa biểu, theo quyền được kiểm tra phía server sau khi tích hợp.

Hàm `format_subject_label()` trong `final-api/app/common/subject_label.php` nhận tên môn, tên kỳ và tên năm học đã tra từ DB, ví dụ `Lập trình Web (Kỳ 1, 2026-2027)`. Các màn hình liên kết dùng nhãn ghép. Màn hình quản lý môn hiển thị riêng các trường.

## Checkpoints

| Checkpoint | Ngày dự kiến |
|---|---|
| T2 | 20/12/2026 |
| T4 | 03/01/2027 |
| T5 | 10/01/2027 |
| Vấn đáp | 14/01/2027 |

## Tài liệu

- [Yêu cầu giảng viên](docs/assigne_list.md)
- [Đặc tả chức năng](docs/No2_quan_ly_giang_duong.md)
- [Kế hoạch](docs/timeline.md)
- [Phân công](docs/assignment.md)
- [Checklist](docs/checklist.md)

# final-api

PHP API của đồ án No2. Chạy từ thư mục này: `php -S 127.0.0.1:8000`. Cấu hình DB trong `app/common/db.php`; tạo DB và import dữ liệu theo `database/README.md`.

## Xác thực và phân quyền (`auth.php`)

File: `final-api/app/common/auth.php`. Dùng chung cho mọi API PHP. Phân quyền kiểm tra **phía server**, không dựa vào việc ẩn menu ở Vue.

### Cách dùng

```php
require_once __DIR__ . '/../common/auth.php';   // đã nạp api.php và db.php

api_init();                 // luôn gọi trước
$admin = require_admin();   // API chỉ dành cho admin
// hoặc
$user  = require_user();    // API chỉ dành cho giáo vụ (user)
```

Đặt ngay đầu controller, trước khi đọc dữ liệu gửi lên.

### Hàm

| Hàm | Trả về / hành vi |
|---|---|
| `require_admin()` | `['id', 'login_id', 'role' => 'admin']`; lỗi 401 hoặc 403 |
| `require_user()` | `['id', 'email', 'name', 'avatar', 'role' => 'user']`; lỗi 401 hoặc 403 |
| `current_admin()` | Như `require_admin()` nhưng trả `null` thay vì lỗi |
| `current_user()` | Như `require_user()` nhưng trả `null`; **đọc lại `users.status` từ DB**, khác 1 thì hủy session |
| `current_account()` | Admin hoặc user hiện tại (xem `role`), `null` nếu chưa đăng nhập |
| `auth_sign_in_admin($row)` / `auth_sign_in_user($row)` | Tạo session sau khi đăng nhập đúng (dùng cho #6); tự `session_regenerate_id(true)` và xóa session vai trò kia |
| `auth_sign_out_admin()` / `auth_sign_out_user()` | Đăng xuất từng vai trò |
| `auth_destroy_session()` | Hủy toàn bộ session và cookie |

### Mã lỗi (JSON theo `api.php`)

| Tình huống | HTTP | Vue nên |
|---|---|---|
| Chưa đăng nhập, hoặc user bị khóa / chưa kích hoạt / bị xóa | **401** | Chuyển về Login |
| Đã đăng nhập nhưng sai vai trò (admin gọi API user hoặc ngược lại) | **403** | Báo không đủ quyền / về Login |

Lỗi trả dạng `{"success": false, "code": 401, "message": "...", "data": null, "errors": {}}`.

### Session

- Hai khóa tách biệt: `$_SESSION['admin']` và `$_SESSION['user']`; đăng nhập vai trò này sẽ xóa vai trò kia.
- Cookie `NO2SESSID`, `HttpOnly`, `SameSite=Lax`. Vue gọi API với `credentials: 'include'`.
- Mỗi request của user đọc lại `status` trong DB; tài khoản bị khóa thì bị chặn ngay, không cần chờ đăng xuất.

### Ví dụ

```php
api_init();
$method = require_method(['GET']);
$admin = require_admin();          // 401/403 được api_init() đổi thành JSON
json_response(true, 'Loaded.', $model->list());
```

## API danh mục dùng chung

Gọi `GET /app/controller/catalog.php?type=<danh-muc>` với cookie phiên `NO2SESSID`. Khi Vue gọi qua Fetch, dùng `credentials: 'include'`. Admin và giáo vụ đang hoạt động đều được đọc cả bốn danh mục.

| `type` | Trường trong mỗi mục | Thứ tự |
|---|---|---|
| `buildings` | `id`, `name` | Tên, sau đó ID |
| `school_years` | `code`, `name` | `sort_order`, sau đó `code` |
| `semesters` | `code`, `name` | `sort_order`, sau đó `code` |
| `devices` | `code`, `name` | `sort_order`, sau đó `code` |

Ví dụ phản hồi cho `GET /app/controller/catalog.php?type=buildings` với dữ liệu mẫu:

```json
{
  "success": true,
  "code": 200,
  "message": "Catalog loaded.",
  "data": [{"id": 1, "name": "Giảng đường A"}, {"id": 2, "name": "Giảng đường B"}],
  "errors": {}
}
```

Form phòng học hiển thị `name` và gửi `id` vào `classrooms.building_id`. Với thiết bị, năm học và kỳ học, hiển thị `name` và dùng `code` làm giá trị. Duy đã xác nhận hợp đồng này cho form phòng học và môn học.

Hàm `format_subject_label()` trong `final-api/app/common/subject_label.php` nhận tên môn, tên kỳ và tên năm học đã tra từ DB, ví dụ `Lập trình Web (Kỳ 1, 2026-2027)`. Các màn hình liên kết dùng nhãn ghép. Màn hình quản lý môn hiển thị riêng các trường.

API trả HTTP 401 nếu thiếu phiên hợp lệ hoặc giáo vụ đã bị khóa, 422 nếu phiên hợp lệ nhưng thiếu hoặc sai `type`, và 405 cho POST. API đăng nhập thuộc Issue #6. API danh sách môn và việc dùng nhãn ghép trong No15–No17 thuộc T4.

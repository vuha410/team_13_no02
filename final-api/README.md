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

## Quản lý phòng học (`classroom.php`)

Endpoint: `/app/controller/classroom.php` (chỉ dành cho `admin`, yêu cầu session hợp lệ).

- **Tìm kiếm & phân trang (`GET /app/controller/classroom.php`)**
  - Query params tùy chọn:
    - `building_id`: số nguyên dương (`buildings.id`).
    - `min_capacity`: số nguyên dương `>= 1` (`classrooms.seats >= min_capacity`).
    - `statuses[]` (hoặc `statuses=0,1`): danh sách trạng thái `available_flag` (`1`: Sẵn sàng, `0`: Bảo trì / không khả dụng). Bỏ trống để lấy tất cả.
    - `keyword` (hoặc `q`): tìm gần đúng theo `room_no`.
    - `page`: số trang (`>= 1`, mặc định `1`).
    - `per_page`: `10` hoặc `20` (mặc định `10`).
  - Trả về `data`: `{ items: [...], pagination: { page, per_page, total, total_pages } }`, mỗi phần tử kèm mảng `devices` (`[{ code, name }]`).
- **Xóa phòng học (`DELETE /app/controller/classroom.php?id={id}` hoặc JSON body `{ "id": ... }`)**
  - Trả về `404` nếu phòng không tồn tại.
  - Trả về `422` nếu phòng đã có bản ghi trong `timetables`.
  - Ngược lại xóa dữ liệu liên quan trong `classroom_devices` và xóa phòng trong `classrooms` bên trong transaction.

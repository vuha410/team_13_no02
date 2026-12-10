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
    - `page`: số trang (`>= 1`, tối đa `100000`, mặc định `1`).
    - `per_page`: `10` hoặc `20` (mặc định `10`).
  - Trả về `data`: `{ items: [...], pagination: { page, per_page, total, total_pages } }`, mỗi phần tử kèm mảng `devices` (`[{ code, name }]`).
- **Xóa phòng học (`DELETE /app/controller/classroom.php?id={id}` hoặc JSON body `{ "id": ... }`)**
  - Trả về `404` nếu phòng không tồn tại.
  - Trả về `422` nếu phòng đã có bản ghi trong `timetables`.
  - Ngược lại xóa dữ liệu liên quan trong `classroom_devices` và xóa phòng trong `classrooms` bên trong transaction.

## API đăng nhập (`controller/session.php`)

Endpoint: `/app/controller/session.php`. Gửi JSON (`Content-Type: application/json`) và `credentials: 'include'` để mang cookie `NO2SESSID`.

| Method | Việc | Thành công | Lỗi |
|---|---|---|---|
| `POST` | Đăng nhập. Body: `{"login_id": "...", "password": "..."}` (user nhập email, admin nhập login_id) | 200, `data` = tài khoản + `login_at` | 422, 401, 403 |
| `GET` | Lấy thông tin phiên hiện tại | 200, `data` giống kết quả đăng nhập | 401 nếu chưa đăng nhập |
| `DELETE` | Đăng xuất (hủy cả phiên và cookie), gọi lúc chưa đăng nhập vẫn 200 | 200 | |

`data` của user: `id, email, name, avatar, role: "user", login_at`. `data` của admin: `id, login_id, role: "admin", login_at`. `login_at` có dạng `Y-m-d H:i` để hiển thị ở header; `role` dùng để chuyển sang trang chủ admin hoặc user.

Lỗi đăng nhập (theo đặc tả No1):

| HTTP | Khi nào | Thông báo |
|---|---|---|
| 422 | Thiếu hoặc sai độ dài. `errors` có khóa `login_id` / `password` | "Hãy nhập login id", "Hãy nhập login id tối thiểu 4 ký tự", "Hãy nhập password", "Hãy nhập mật khẩu tối thiểu 6 ký tự" (tối đa 100 ký tự mỗi ô) |
| 401 | Sai tài khoản hoặc mật khẩu (không tiết lộ tài khoản thuộc bảng nào) | "Tài khoản hoặc mật khẩu không đúng." |
| 403 | Mật khẩu đúng nhưng user `status = 0` | "Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email." |
| 403 | Mật khẩu đúng nhưng user `status = 2` | "Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên." |

Thứ tự kiểm tra: tìm `users` theo email trước (`password_verify`, rồi `status`); user có tồn tại mà sai mật khẩu thì dừng, không thử bảng `admins`. Chỉ khi không có user mới tìm `admins` với `actived_flag = 1` và so `md5()` bằng `hash_equals`. Đăng nhập thành công sẽ `session_regenerate_id(true)` và user được cập nhật `last_login`.

Lưu ý cho Vue: 401 và 403 do `api.js` coi là lỗi xác thực và có thể kích hoạt handler chuyển về Login. Với chính form đăng nhập, gọi `POST` kèm `skipUnauthorizedHandler: true` để hiển thị thông báo tại chỗ.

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

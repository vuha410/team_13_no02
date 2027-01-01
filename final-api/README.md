# final-api

PHP API của đồ án No2. Dùng PHP CLI 8.6.x. Kiểm tra bằng `php -v` và `php -m`. Cần `PDO`, `pdo_mysql`, `mbstring`, `ctype` và `session`. Bật `fileinfo` để kiểm tra ảnh tải lên và `openssl` cho SMTP bảo mật.

Sau khi [nạp SQL](../database/README.md), đối chiếu mảng `$config` trong [app/common/db.php](app/common/db.php) với MySQL cục bộ. Mặc định `host` là `127.0.0.1`, `port` là `3306`, `name` là `final_course`, `username` là `root` và `password` để trống. Chỉnh các giá trị cần thiết trên bản chạy cục bộ. File này được Git theo dõi, không commit thông tin kết nối riêng.

Tài khoản MySQL của API cần quyền `SELECT`, `INSERT`, `UPDATE` và `DELETE` trên database ứng dụng để chạy các chức năng đọc và ghi. Chỉ cấp `SELECT` sẽ khiến đăng nhập Giáo vụ thất bại vì [API cập nhật lần đăng nhập cuối](app/model/account.php) ở `users.last_login`.

Từ thư mục gốc repository, chạy và giữ terminal mở trong lúc [khởi động Vue](../final-frontend/README.md).

```bash
cd final-api
php -S localhost:8000
```

Mở [API phiên](http://localhost:8000/app/controller/session.php) trong trình duyệt chưa đăng nhập. Phản hồi JSON với HTTP 401 là bình thường. Địa chỉ MySQL độc lập với tên máy chủ web. Dùng `localhost` cho cả PHP và Vue. Đăng nhập demo không cần SMTP.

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

## Gửi email dùng chung (`mail.php`)

File: `final-api/app/common/mail.php`. Gửi thư văn bản thuần UTF-8 qua SMTP, không cần cài thêm thư viện. PHP cần có extension `openssl` và `mbstring`.

### Cấu hình trên máy của bạn

1. Chép `app/common/mail.local.example.php` thành `app/common/mail.local.php`. File này đã nằm trong `.gitignore`, **không commit và không gửi mật khẩu vào PR hay nhóm chat**.
2. Điền tài khoản SMTP. Với Gmail: bật xác minh 2 bước, tạo App Password tại <https://myaccount.google.com/apppasswords> rồi điền vào `password` (bỏ khoảng trắng). Không dùng mật khẩu đăng nhập Gmail.
3. Gửi thử cả hai mẫu thư, chạy trong `final-api/`:

   ```bash
   php tools/send_test_mail.php dia-chi-cua-ban@gmail.com
   ```

| Khóa | Ý nghĩa |
|---|---|
| `host`, `port` | Máy chủ SMTP, ví dụ `smtp.gmail.com` và `587` |
| `encryption` | `tls` (STARTTLS, cổng 587), `ssl` (cổng 465) hoặc `none` (chỉ cho máy chủ thử cục bộ, không được kèm `username`) |
| `username`, `password` | Tài khoản SMTP. Để trống `username` nếu máy chủ không cần đăng nhập. `password` được dùng nguyên văn, không bỏ khoảng trắng hai đầu |
| `from_address`, `from_name` | Địa chỉ và tên người gửi. Với Gmail, `from_address` nên trùng `username`. Để `from_name` trống thì thư chỉ ghi địa chỉ |

Có thể đặt `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` và `MAIL_FROM_NAME` trong môi trường của tiến trình PHP. Mỗi biến được ưu tiên hơn khóa tương ứng trong file. Không để mật khẩu trong `final-api/.env` vì `php -S` có thể trả nội dung file cho trình duyệt.

`APP_URL` là địa chỉ gốc của **Vue** dùng để tạo liên kết kích hoạt, mặc định `http://localhost:5173`. Nếu đổi địa chỉ, đặt biến này trong terminal trước khi khởi động PHP và kiểm tra origin được phép trong [app/common/api.php](app/common/api.php).

### Cách dùng

```php
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../common/mail_templates.php';

[$subject, $body] = new_password_mail($user['name'], $newPassword);
if (!send_mail($user['email'], $subject, $body)) {
    $connection->rollBack();
    throw new ApiException(500, 'Không gửi được email, vui lòng thử lại.');
}
$connection->commit();
```

| Hàm | Kết quả |
|---|---|
| `send_mail($to, $subject, $body)` | `true` khi máy chủ SMTP đã nhận thư, `false` khi lỗi. Không ném lỗi gửi ra ngoài; bên gọi tự hoàn tác và chọn thông báo |
| `new_password_mail($name, $password)` | `[tiêu đề, nội dung]` theo mẫu No11 |
| `activation_mail($name, $link)` | `[tiêu đề, nội dung]` theo mẫu No12 |

`true` chỉ có nghĩa là máy chủ đã nhận thư, thư vẫn có thể vào mục spam hoặc bị trả lại sau. Nếu máy chủ không trả lời, mỗi bước chờ tối đa 15 giây.

### Khi gửi lỗi

Lý do nằm trong log của PHP, bắt đầu bằng `[mail]`, gồm bước lỗi và mã SMTP. Log không chứa người nhận, nội dung thư hay mật khẩu.

| Log | Thường do |
|---|---|
| `Configuration: ...` | Thiếu hoặc sai `mail.local.php` |
| `Connect: ...` | Sai `host`/`port`, hoặc mạng chặn cổng SMTP |
| `STARTTLS: ...` | PHP không kiểm tra được chứng chỉ. Trên Windows, đặt `openssl.cafile` trong `php.ini` trỏ tới file CA |
| `AUTH password: ... 535` | Sai tài khoản hoặc App Password |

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
- **Xem chi tiết phòng học (`GET /app/controller/classroom.php?id={id}`)**
  - `id`: số nguyên dương bắt buộc (`422` nếu sai định dạng hoặc thiếu giá trị).
  - Trả về `200` kèm bản ghi phòng (`id`, `room_no`, `building_id`, `building_code`, `building_name`, `seats`, `available_flag`, `devices`, `device_codes`, `created`, `updated`), hoặc `404` (`"Không tìm thấy phòng học."`) nếu không tồn tại.
- **Đăng ký phòng học (`POST /app/controller/classroom.php?action=confirm|register`)**
  - Gửi cookie phiên admin và `Content-Type: application/json`. `action=confirm` kiểm tra hợp lệ & trùng lặp không ghi DB (trả `200`); `action=register` (hoặc không truyền tham số `action`, mặc định là `register`) kiểm tra lại và ghi `classrooms` + `classroom_devices` trong một transaction (trả `201` kèm bản ghi vừa tạo). Truyền tham số rỗng `?action=` sẽ trả `400`.
  - Body JSON:
    - `room_no` (bắt buộc): chuỗi tối đa 20 ký tự, chỉ gồm chữ ASCII, số và dấu `-`, duy nhất toàn hệ thống.
    - `building_id` (bắt buộc): số nguyên dương tồn tại trong `buildings`.
    - `seats` (bắt buộc): số nguyên từ `1` đến `500`.
    - `available_flag` (tùy chọn, mặc định `1`): boolean hoặc `0`/`1`.
    - `device_codes` (tùy chọn, có thể gửi `[]` hoặc bỏ qua): mảng mã thiết bị hợp lệ tồn tại trong `devices`.
- **Cập nhật phòng học (`PUT /app/controller/classroom.php?id={id}&action=confirm|update`)**
  - Gửi cookie phiên admin và `Content-Type: application/json`. Kiểm tra `id` (`422` nếu sai định dạng) và bản ghi tồn tại (`404` `"Không tìm thấy phòng học."`). Thiếu hoặc sai `action` trả `400`.
  - Body JSON giống đăng ký; kiểm tra trùng `room_no` loại trừ chính phòng đang sửa (`id != :id`).
  - `action=confirm`: kiểm tra hợp lệ không ghi DB (trả `200` `"Dữ liệu hợp lệ."`).
  - `action=update`: kiểm tra lại, `UPDATE classrooms` và thay thế liên kết `classroom_devices` trong một transaction (giữ nguyên `timetables` khi `available_flag = 0`), trả `200` (`"Bạn đã cập nhật thành công phòng học."`) kèm dữ liệu phòng sau cập nhật.
- **Xóa phòng học (`DELETE /app/controller/classroom.php?id={id}` hoặc JSON body `{ "id": ... }`)**
  - Trả về `404` nếu phòng không tồn tại.
  - Trả về `422` nếu phòng đã có bản ghi trong `timetables`.
  - Ngược lại xóa dữ liệu liên quan trong `classroom_devices` và xóa phòng trong `classrooms` bên trong transaction.

## Quản lý môn học (`subject.php`)

Endpoint: `/app/controller/subject.php` (chỉ dành cho `admin`, yêu cầu session hợp lệ; chưa đăng nhập trả `401`, vai trò `user` trả `403`, method không hỗ trợ trả `405`).

- **Tìm kiếm & phân trang (`GET /app/controller/subject.php`)**
  - Query params tùy chọn:
    - `school_year_code`: mã năm học (`school_years.code`), lọc chính xác (tối đa 10 ký tự).
    - `semester_code`: mã kỳ học (`semesters.code`), lọc chính xác (tối đa 10 ký tự).
    - `keyword` (hoặc `q`): tìm gần đúng (`LIKE %...%`) trên `name`, `teacher_name` và `description` (tối đa 100 ký tự).
    - `page`: số trang (`>= 1`, tối đa `100000`, mặc định `1`; vượt giới hạn hoặc sai định dạng trả `422`).
    - `per_page`: `10` hoặc `20` (mặc định `10`; giá trị khác trả `422`).
  - Trả về `data`: `{ items: [...], pagination: { page, per_page, total, total_pages } }`, sắp xếp giảm dần theo `id`. Mỗi phần tử gồm `id`, `name`, `teacher_name`, `credits`, `student_count`, `exam_type`, `exam_type_label`, `description`, `school_year_code`, `school_year_name`, `semester_code`, `semester_name`, `devices` (`[{ code, name }]`), `device_codes`, `device_names`, `created`, `updated`.
- **Xem chi tiết môn học (`GET /app/controller/subject.php?id={id}`)**
  - `id`: số nguyên dương bắt buộc (`422` nếu sai định dạng hoặc thiếu giá trị).
  - Trả về `200` (`"Đã tải thông tin môn học."`) kèm bản ghi môn học (`id`, `name`, `teacher_name`, `credits`, `student_count`, `exam_type`, `exam_type_label`, `description`, `school_year_code`, `school_year_name`, `semester_code`, `semester_name`, `devices`, `device_codes`, `device_names`, `created`, `updated`), hoặc `404` (`"Không tìm thấy môn học."`) nếu không tồn tại.
- **Đăng ký môn học (`POST /app/controller/subject.php?action=confirm|register`)**
  - Gửi cookie phiên admin và `Content-Type: application/json`. `action=confirm` kiểm tra dữ liệu không ghi DB (trả `200` `"Dữ liệu hợp lệ."`); `action=register` (mặc định khi bỏ qua `action`) kiểm tra lại và ghi `subjects` + `subject_devices` trong một transaction (trả `201` `"Bạn đã đăng ký thành công môn học."` kèm bản ghi vừa tạo).
  - Body JSON:
    - `school_year_code` (bắt buộc): mã năm học tồn tại trong `school_years`.
    - `semester_code` (bắt buộc): mã kỳ học tồn tại trong `semesters`.
    - `name` (bắt buộc): chuỗi tối đa 100 ký tự.
    - `teacher_name` (bắt buộc): chuỗi tối đa 100 ký tự.
    - `credits` (bắt buộc): số nguyên trong `{1, 2, 3, 4, 5, 6}`.
    - `student_count` (bắt buộc): số nguyên từ `1` đến `1000`.
    - `exam_type` (bắt buộc): số nguyên từ `1` đến `5`.
    - `description` (bắt buộc): chuỗi tối đa 500 ký tự.
    - `device_codes` (tùy chọn, có thể gửi `[]` hoặc bỏ qua): mảng mã thiết bị hợp lệ tồn tại trong `devices`.
- **Cập nhật môn học (`PUT /app/controller/subject.php?id={id}&action=confirm|update`)**
  - Gửi cookie phiên admin và `Content-Type: application/json`. Kiểm tra `id` (`422` nếu thiếu/sai định dạng) và bản ghi tồn tại (`404` `"Không tìm thấy môn học."`). Thiếu hoặc sai `action` trả `400` (`"Thao tác không hợp lệ."`).
  - Body JSON dùng chung quy tắc kiểm tra với đăng ký môn học; hỗ trợ gửi `device_codes: []` để bỏ toàn bộ thiết bị yêu cầu.
  - `action=confirm`: kiểm tra dữ liệu không ghi DB (trả `200` `"Dữ liệu hợp lệ."`).
  - `action=update`: khóa bản ghi bằng `SELECT ... FOR UPDATE`, `UPDATE subjects` và xóa/thêm lại `subject_devices` trong một transaction, trả `200` (`"Bạn đã cập nhật thành công môn học."`) kèm dữ liệu môn học sau cập nhật.
- **Xóa môn học (`DELETE /app/controller/subject.php?id={id}` hoặc JSON body `{ "id": ... }`)**
  - Trả về `200` (`"Đã xóa môn học thành công."`) khi xóa `subject_devices` và `subjects` thành công trong một transaction.
  - Trả về `404` (`"Không tìm thấy môn học."`) nếu môn học không tồn tại.
  - Trả về `415` nếu không truyền `?id=` và thiếu `Content-Type: application/json` (khi không có body); trả về `422` nếu gửi `{}` thiếu `id`, sai `id`, hoặc môn học đã có bản ghi trong `timetables` (`"Môn học đã có lớp trong thời khóa biểu, không thể xóa."`).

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

## API quên mật khẩu (`controller/password_reset.php`)

`POST /app/controller/password_reset.php`, body `{"email": "..."}`. Không cần đăng nhập, nhưng vẫn gửi `credentials: 'include'` vì giới hạn số lần gửi tính theo phiên. API chỉ ghi nhận yêu cầu, **không gửi email**; admin cấp mật khẩu mới ở màn hình quản lý người dùng (No11).

| HTTP | Khi nào | Thông báo |
|---|---|---|
| 200 | Email đúng định dạng, kể cả khi không có tài khoản, chưa kích hoạt hoặc bị khóa | "Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận." |
| 422 | Thiếu hoặc sai email, lỗi ở `errors.email` | "Hãy nhập email." hoặc "Email không đúng định dạng." |
| 429 | Cùng phiên đã gửi 5 yêu cầu trong 10 phút gần nhất | "Vui lòng thử lại sau." |

- Chỉ user `status = 1` được đặt `reset_requested = 1` và `reset_requested_at = NOW()`. Gửi lại chỉ đổi thời điểm.
- Giới hạn tính mọi email đúng định dạng, không phân biệt có tài khoản hay không. Lần bị lỗi 422 hoặc 429 không được tính.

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

## API quản lý user (`controller/user_management.php`)

Chỉ admin gọi được (`require_admin()`): chưa đăng nhập nhận 401, giáo vụ nhận 403. Không cần body, tham số nằm trên URL.

| Gọi | Kết quả |
|---|---|
| `GET ?status=&keyword=&reset_requested=1&page=1&per_page=10` | Tìm user. `status` là `0` / `1` / `2`, bỏ trống để lấy tất cả. `keyword` tìm gần đúng trên email hoặc tên, tối đa 100 ký tự. `reset_requested=1` chỉ lấy user đang yêu cầu reset. `per_page` là 10 hoặc 20. Sắp theo `created` mới nhất. `data.items` gồm `id`, `email`, `name`, `avatar` (tên tệp hoặc rỗng), `status`, `reset_requested`, `created` (`Y-m-d H:i`). `data.pagination` giống các API danh sách khác |
| `POST ?action=lock&id=` | Đổi `status` 1 → 2. Trả “Đã khóa tài khoản {email}.” |
| `POST ?action=unlock&id=` | Đổi `status` 2 → 1. Trả “Đã mở khóa tài khoản {email}.” |
| `POST ?action=reset&id=` | Cấp mật khẩu mới qua email. Trả “Đã gửi mật khẩu mới tới {email}.” |
| `DELETE ?id=` | Xóa user và tệp `web/avatar/{avatar}`. Trả “Đã xóa tài khoản {email}.” |

| HTTP | Khi nào |
|---|---|
| 404 | Không có user với `id` đó |
| 409 | Khóa / mở khóa khi trạng thái đã khác (ví dụ admin khác vừa xử lý, hoặc user chưa kích hoạt). Reset khi `reset_requested` đã về 0 |
| 422 | Sai tham số, sai `action`, hoặc xóa user đã xếp lớp: “Tài khoản đã xếp lớp trong thời khóa biểu nên không thể xóa. Hãy khóa tài khoản.” |
| 500 | Reset gửi email thất bại: “Không gửi được email, vui lòng thử lại.” |

- Khóa và mở khóa dùng `UPDATE … WHERE id = ? AND status = <trạng thái cũ>`, nên hai admin bấm cùng lúc thì chỉ một người đổi được. User bị khóa mất quyền ngay ở request kế tiếp, vì `current_user()` đọc lại `users.status` mỗi lần.
- Xóa dựa vào khóa ngoại `timetables.user_id` (`ON DELETE RESTRICT`), nên user đã xếp lịch không bị xóa, kể cả khi có lịch mới được thêm cùng lúc.
- Reset: sinh mật khẩu 10 ký tự gồm chữ hoa, chữ thường và số bằng `random_int()`, có ít nhất một ký tự mỗi loại. Trong một transaction: `UPDATE users SET password = password_hash(...), reset_requested = 0 WHERE id = ? AND reset_requested = 1`, rồi gửi mẫu `new_password_mail()`. Gửi được thì commit. Gửi lỗi thì rollback (giữ mật khẩu cũ và cờ yêu cầu) và ghi log `[user_management]` không kèm email hay mật khẩu. Hai admin reset cùng lúc: yêu cầu sau chờ khóa dòng rồi nhận 409. Mật khẩu gốc không lưu DB, không ghi log, không trả về cho admin.

## API kích hoạt tài khoản (`controller/activation.php`)

`POST /app/controller/activation.php`, body `{"token": "..."}`. Không cần đăng nhập. Chỉ nhận `POST`, để bộ quét thư tự mở liên kết bằng `GET` không làm mất token.

| HTTP | Khi nào | Thông báo |
|---|---|---|
| 200 | Token đúng, user `status = 0` và `token_expired >= NOW()` | "Kích hoạt tài khoản thành công. Bạn có thể đăng nhập." |
| 404 | Thiếu token, sai token hoặc token đã dùng | "Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng." |
| 410 | Token đúng nhưng `token_expired < NOW()`. DB giữ nguyên | "Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại." |

Kích hoạt thành công sẽ đặt `status = 1`, `activation_token = ''` và `token_expired = NULL`.

Quy ước cho luồng đăng ký (No12):

- Token là `bin2hex(random_bytes(32))`, tức 64 ký tự hex chữ thường.
- Ghi hạn bằng giờ của MySQL: `token_expired = NOW() + INTERVAL 24 HOUR`. Không dùng `date()` của PHP, vì múi giờ của PHP và MySQL có thể khác nhau.
- Liên kết trong email trỏ tới trang Vue: `http://localhost:5173/activate?token={token}`.
- Đặt tên route đăng ký là `register`; trang kích hoạt sẽ tự hiện link "Đăng ký" khi liên kết hết hạn.

## API đăng ký tài khoản giáo vụ (`controller/register.php`)

`POST /app/controller/register.php?action=confirm|register`, gửi `multipart/form-data` (để kèm ảnh). Không cần đăng nhập. Vue giữ dữ liệu giữa các bước và gửi lại đủ các trường, kể cả ảnh, ở bước `register`.

| Trường | Kiểm tra | Lỗi trong `errors` |
|---|---|---|
| `email` | Bắt buộc, tối đa 100 ký tự, `FILTER_VALIDATE_EMAIL`, chưa có tài khoản | "Hãy nhập email." / "Không nhập quá 100 ký tự." / "Email không đúng định dạng." / "Email đã được đăng ký." |
| `password` | Bắt buộc, 8–32 ký tự, có ít nhất 1 chữ và 1 số. Không bỏ khoảng trắng | "Hãy nhập mật khẩu." / "Mật khẩu từ 8 đến 32 ký tự." / "Mật khẩu phải có cả chữ và số." |
| `password_confirmation` | Bắt buộc, giống `password`. Không lưu DB | "Hãy nhập lại mật khẩu." / "Mật khẩu nhập lại không khớp." |
| `name` | Bắt buộc, tối đa 50 ký tự sau khi bỏ khoảng trắng hai đầu | "Hãy nhập tên hiển thị." / "Không nhập quá 50 ký tự." |
| `avatar` | Không bắt buộc. Đuôi jpg/jpeg/png/gif và kiểu MIME thật (`finfo`) là `image/jpeg`, `image/png` hoặc `image/gif`, tối đa 2 MB | "Avatar phải là ảnh jpg, jpeg, png hoặc gif." / "Avatar không vượt quá 2MB." |

| HTTP | Khi nào |
|---|---|
| 200 | `confirm` hợp lệ, không ghi DB. `data`: `email`, `name`, `avatar` (tên tệp gốc) |
| 201 | `register` thành công. Thông báo “Đăng ký thành công. Email kích hoạt đã được gửi tới {email}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ.” |
| 415 | Không gửi `multipart/form-data` |
| 422 | Sai dữ liệu (đọc `errors` theo tên trường) hoặc sai `action` |
| 500 | Gửi email thất bại: “Không gửi được email kích hoạt, vui lòng thử lại sau.” |

Bước `register` chạy trong một transaction:

1. Lưu ảnh vào `final-api/web/avatar/` với tên mới từ `uniqid()`, đuôi lấy theo kiểu MIME thật. DB chỉ lưu tên tệp, hoặc chuỗi rỗng khi không chọn ảnh. Header hiển thị ảnh qua `{VITE_API_BASE_URL}/web/avatar/{tên tệp}`.
2. Khóa tài khoản trùng email (`SELECT … FOR UPDATE`). Tài khoản `status = 0` có `created` quá 1 ngày bị xóa cùng tệp avatar cũ rồi cho đăng ký lại. Tài khoản khác báo “Email đã được đăng ký.”. Hai yêu cầu song song cùng email: chỉ một yêu cầu thành công, yêu cầu còn lại nhận lỗi trùng. Transaction này dùng `READ COMMITTED` để hai email mới khác nhau không khóa lẫn nhau. Nếu MySQL vẫn báo deadlock (`1213`) thì chạy lại, tối đa 3 lần và luôn trước khi gửi email, không coi là trùng email.
3. INSERT với `password_hash()`, `status = 0`, `activation_token = bin2hex(random_bytes(32))` và `token_expired = NOW() + INTERVAL 24 HOUR`.
4. Gửi email bằng `send_mail()` với mẫu `activation_mail()`, liên kết `{APP_URL}/activate?token={token}`. `APP_URL` lấy từ biến môi trường, mặc định `http://localhost:5173`. Gửi lỗi thì rollback (bản ghi mới bị xóa, tài khoản quá hạn vẫn còn), xóa ảnh vừa lưu và ghi log `[register]` không kèm email hay token.

Tệp ảnh đã tải lên không được đưa vào git, chỉ giữ thư mục `web/avatar/.gitkeep`.

## API hồ sơ giáo vụ (`controller/profile.php`)

Chỉ giáo vụ đang hoạt động gọi được (`require_user()`): khách hoặc tài khoản bị khóa nhận 401, admin nhận 403. `id` luôn lấy từ session, mọi `id` hay `email` gửi kèm đều bị bỏ qua.

| Gọi | Kết quả |
|---|---|
| `GET` | `data` gồm `email`, `name`, `avatar` (tên tệp hoặc `null`), đọc lại từ DB |
| `POST ?action=update` | `multipart/form-data` với `name` và `avatar` (không bắt buộc, bỏ trống thì giữ ảnh cũ). Trả “Đã cập nhật hồ sơ.” cùng `data` mới |
| `POST ?action=password` | JSON với `current_password`, `new_password`, `new_password_confirmation`. Trả “Đã đổi mật khẩu.” |

| Trường | Lỗi trong `errors` (HTTP 422) |
|---|---|
| `name`, `avatar` | Như API đăng ký |
| `current_password` | "Hãy nhập mật khẩu hiện tại." / "Mật khẩu hiện tại không đúng." |
| `new_password` | "Hãy nhập mật khẩu mới." / "Mật khẩu từ 8 đến 32 ký tự." / "Mật khẩu phải có cả chữ và số." / "Mật khẩu mới phải khác mật khẩu hiện tại." (chỉ báo khi mật khẩu hiện tại đã đúng) |
| `new_password_confirmation` | "Hãy nhập lại mật khẩu mới." / "Mật khẩu nhập lại không khớp." |

`update` không gửi `multipart/form-data` hoặc `password` không gửi JSON thì nhận 415. Sai `action` nhận 422.

- Mỗi thay đổi chạy trong một transaction và khóa dòng user (`SELECT … FOR UPDATE`), nên hai thiết bị sửa cùng lúc hoặc admin reset mật khẩu cùng lúc sẽ lần lượt chờ nhau.
- Ảnh mới được lưu trước khi ghi DB. Commit xong mới xóa ảnh cũ. Ghi DB lỗi thì xóa ảnh mới và giữ ảnh cũ. Sau đó `$_SESSION['user']` được cập nhật.
- Đổi mật khẩu xong gọi `session_regenerate_id(true)`. Phiên hiện tại vẫn đăng nhập với cookie mới. Phiên ở thiết bị khác không bị đăng xuất.
- Quy tắc tên, mật khẩu, ảnh và việc lưu, xóa tệp nằm trong `app/common/account_form.php`, dùng chung với đăng ký (No12) và quản lý user (No11).

## Batch xóa tài khoản chưa kích hoạt (`batch/delete_inactive_users.php`)

Xóa tài khoản `status = 0` đăng ký quá 1 ngày (`created < NOW() - INTERVAL 1 DAY`) cùng tệp avatar. Chỉ chạy bằng PHP CLI, gọi qua trình duyệt nhận 404. Chạy tay từ thư mục `final-api`:

```bash
php batch/delete_inactive_users.php
```

| Kết quả | Mã thoát | Dòng trong `batch/log/delete_inactive_users.log` |
|---|---|---|
| Xong, kể cả khi không có tài khoản nào quá hạn | 0 | `2027-01-01 10:00:00  deleted 2 users` |
| Lỗi DB, không xóa gì | 1 | `2027-01-01 10:00:00  ERROR database error 2002, see the PHP error log` |

- Batch đọc danh sách quá hạn, rồi xóa từng dòng theo `id` với cùng điều kiện, trong một transaction. Tài khoản được kích hoạt giữa chừng không bị xóa và vẫn còn ảnh.
- Ảnh chỉ bị xóa sau khi commit, và chỉ của những dòng thực sự đã xóa.
- Gặp deadlock (`1213`) thì chạy lại, tối đa 3 lần.
- Nhật ký chỉ ghi số lượng hoặc mã lỗi, không ghi email. Chi tiết lỗi nằm trong log lỗi của PHP (`error_log()`). Tệp nhật ký không đưa vào git.

### Lập lịch chạy mỗi giờ, phút 0

Linux, thêm vào `crontab -e`. Dùng đường dẫn đầy đủ tới PHP (xem bằng `which php`) và sửa đường dẫn dự án theo máy:

```cron
0 * * * * /usr/bin/php /var/www/final-api/batch/delete_inactive_users.php
```

Windows, chạy một lần trong Command Prompt và sửa hai đường dẫn theo máy:

```bat
schtasks /Create /TN "delete_inactive_users" /SC HOURLY /ST 00:00 /TR "C:\xampp\php\php.exe C:\xampp\htdocs\final-api\batch\delete_inactive_users.php"
```

Chạy thử ngay bằng `schtasks /Run /TN "delete_inactive_users"`, gỡ lịch bằng `schtasks /Delete /TN "delete_inactive_users"`. Nếu đường dẫn có dấu cách, tạo tác vụ trong giao diện Task Scheduler.

Tài khoản chạy lịch cần quyền ghi vào `batch/log` và quyền xóa tệp trong `web/avatar`.

## API tìm kiếm giảng đường (No2)

Chỉ admin được gọi `/app/controller/building.php`; dùng cookie phiên như ở mục Xác thực và phân quyền. Chưa đăng nhập nhận 401, giáo vụ nhận 403.

- `GET ?keyword=A&page=1&per_page=10` tìm gần đúng trên mã, tên hoặc ghi chú. Bỏ `keyword` để lấy tất cả. `per_page` mặc định 10, hỗ trợ 10 hoặc 20. Nếu trang yêu cầu vượt trang cuối, API trả trang cuối hợp lệ.
- `data.items` gồm `id`, `code`, `name`, `floors`, `note` và `room_count`. Thứ tự ID giảm dần. `data.pagination` gồm `page`, `per_page`, `total` và `total_pages`.
- `DELETE ?id=42` xóa giảng đường trống. ID sai trả 422, ID không tồn tại trả 404. Nếu còn phòng, khóa ngoại chặn xóa và API trả 422 với thông báo “Giảng đường đang có phòng học, không thể xóa.”

## API đăng ký giảng đường (No3)

Gửi cookie phiên admin và `Content-Type: application/json` cho cả hai thao tác.

| Yêu cầu | Kết quả |
|---|---|
| `POST /app/controller/building.php?action=confirm` | Kiểm tra dữ liệu và trùng lặp, không INSERT. Trả 200 với thông báo “Dữ liệu hợp lệ.” |
| `POST /app/controller/building.php?action=register` | Kiểm tra lại toàn bộ dữ liệu rồi INSERT một dòng. Trả 201 với thông báo “Bạn đã đăng ký thành công giảng đường.” |

Gửi lại đầy đủ dữ liệu khi đăng ký. Ví dụ body dùng cho cả hai bước

```json
{"code":"Q1","name":"Tòa Q1","floors":3,"note":"Khu giảng đường phía Đông"}
```

- `code` bắt buộc, tối đa 10 ký tự, chỉ gồm A–Z và 0–9, không trùng.
- `name` bắt buộc, tối đa 100 ký tự, không trùng. Không cho phép ký tự điều khiển hoặc xuống dòng, kể cả ở hai đầu.
- `floors` bắt buộc, số nguyên từ 1 đến 30 hoặc chuỗi chữ số biểu diễn số nguyên trong khoảng này.
- `note` tùy chọn, tối đa 500 ký tự. Giữ xuống dòng CR/LF bên trong, từ chối các ký tự điều khiển khác. Bỏ qua trường này, gửi `null` hoặc chuỗi trống sau khi bỏ khoảng trắng đều lưu SQL `NULL`. Chuỗi `"0"` được giữ nguyên.

Cả hai bước bỏ khoảng trắng hai đầu tên và ghi chú trước khi kiểm tra độ dài. API kiểm tra trùng theo mã và tên đã chuẩn hóa bằng collation của DB. Nếu một giao dịch khác ghi trước, khóa duy nhất chặn INSERT trùng và API trả 422 theo trường.

Ví dụ phản hồi thành công và lỗi trùng tên

```json
{"success":true,"code":200,"message":"Dữ liệu hợp lệ.","data":null,"errors":{}}
```

```json
{"success":true,"code":201,"message":"Bạn đã đăng ký thành công giảng đường.","data":null,"errors":{}}
```

```json
{"success":false,"code":422,"message":"Dữ liệu không hợp lệ.","data":null,"errors":{"name":"Tên giảng đường đã tồn tại."}}
```

Các lỗi khác gồm 400 khi thiếu hoặc sai `action`, JSON hỏng hoặc không phải object, 401 khi chưa đăng nhập, 403 khi không có quyền hoặc Origin không được phép, 413 khi body vượt 1 MiB và 415 khi thiếu hoặc sai Content-Type.

## No15 · Tìm kiếm và xóa lớp

Đặt hai biến môi trường cho tiến trình PHP trước khi khởi động máy chủ. Ví dụ trong PowerShell, chạy các lệnh sau trong cùng cửa sổ dùng để khởi động PHP.

```powershell
$env:CURRENT_SCHOOL_YEAR_CODE = '2026'
$env:CURRENT_SEMESTER_CODE = 'HK1'
```

Khi chưa đặt biến, PHP dùng mã năm học `2026` và mã kỳ học `HK1` tương ứng. Mỗi mã phải có trong danh mục `school_years` hoặc `semesters` tương ứng. Nếu mã rỗng hoặc không tồn tại, yêu cầu lấy danh mục trả 500. Giáo vụ vẫn có thể chọn năm và kỳ khác khi tìm kiếm.

Các yêu cầu dưới đây dùng phiên giáo vụ đang hoạt động. Khách hoặc tài khoản không đủ quyền nhận 403.

| Phương thức | Đường dẫn | Kết quả |
|---|---|---|
| GET | `/app/controller/timetable.php?action=catalog` | Trả về `current` (gồm `school_year_code`, `semester_code`), `school_years`, `semesters`, `buildings`, `classrooms` và `subjects`. |
| GET | `/app/controller/timetable.php?school_year_code=2026&semester_code=HK1` | Tìm lớp theo năm và kỳ bắt buộc. Có thể lọc thêm bằng `building_id`, `classroom_id`, `subject_id`. Thiếu hoặc sai mã năm/kỳ trả 422. |
| DELETE | `/app/controller/timetable.php?id=123` | Xóa một lớp theo ID trong `timetables`. Nếu lớp không tồn tại, API trả 404. |

## No16 · Đăng ký thời khóa biểu

Dùng `/app/controller/timetable_registration.php` với phiên giáo vụ đang hoạt động. Truyền `action` trên URL. GET nhận tham số truy vấn, POST nhận dữ liệu JSON.

| Phương thức | action | Đầu vào và kết quả |
|---|---|---|
| GET | `options` (mặc định) | Trả danh sách môn (`id`, `label`), giảng đường và thiết bị. |
| GET | `subject` | `id` là ID môn. Trả thông tin môn, số lớp đã xếp và `device_codes`. |
| GET | `rooms` | Nhận tiêu chí tìm phòng bên dưới. Trả các phòng phù hợp theo số chỗ rồi số phòng, hoặc mảng rỗng. |
| POST | `confirm` | Nhận tiêu chí cùng `class_name` và `classroom_id`. Kiểm tra và trả thông tin phòng, chưa ghi lịch. |
| POST | `register` | Cùng dữ liệu như confirm. Khóa môn rồi phòng, kiểm tra lại trước khi ghi. Trả 201 và `data.id` khi thành công. |

Tiêu chí gồm `subject_id`, `student_count` (1–500), `week_day` (2–7), `start_lesson` và `end_lesson` (1–10, tiết cuối không trước tiết đầu). Có thể thêm `building_id`. Ví dụ tìm phòng cho môn có ID 1:

```http
GET /app/controller/timetable_registration.php?action=rooms&subject_id=1&student_count=30&week_day=2&start_lesson=1&end_lesson=3
```

Tên lớp tối đa 30 ký tự sau khi bỏ khoảng trắng hai đầu, không chứa ký tự điều khiển và không trùng trong cùng môn. API trả 403 khi thiếu quyền, 405 khi sai phương thức và 422 khi action hoặc dữ liệu không hợp lệ. Đọc `errors` theo tên trường. Nếu phòng đã bị chiếm, tìm lại phòng trước khi gửi lại.

## No17 · Sửa thời khóa biểu

No17 dùng cùng endpoint và cấu trúc dữ liệu với No16. Truyền `timetable_id` trên URL bằng ID lịch cần sửa. PHP trả 422 nếu ID sai định dạng, 404 nếu lịch không tồn tại và 403 nếu phiên giáo vụ không hợp lệ.

| Phương thức | action | Kết quả |
|---|---|---|
| GET | `edit` | Trả dữ liệu lịch và `building_id` của phòng hiện tại. |
| GET | `edit-rooms` | Nhận tiêu chí như `rooms` và bỏ qua lịch đang sửa khi kiểm tra giao tiết. |
| POST | `edit-confirm` | Nhận dữ liệu như `confirm`, kiểm tra và trả thông tin phòng. |
| POST | `update` | Kiểm tra lại trong transaction và cập nhật lịch theo ID. Trả 200 với `data.id` giữ nguyên. |

No17 loại trừ lịch đang sửa khi kiểm tra giao tiết, tên lớp và tổng sĩ số. `user_id` lấy từ phiên giáo vụ. No16 tiếp tục áp dụng đủ các kiểm tra khi đăng ký mới.

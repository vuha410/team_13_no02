# Cài đặt & Chạy Frontend

## Yêu cầu môi trường

- **Node.js:** `26.x LTS` (phiên bản mục tiêu: `26.14.0`)
- **Vue.js:** `3.5.x` (lockfile hiện tại dùng `3.5.47`)
- **npm:** dùng bản đi kèm Node.js. Trên PowerShell 5.1 có thể gọi `npm.cmd` nếu `npm.ps1` bị chặn.

## Các bước cài đặt & chạy

Sau khi [khởi động PHP](../final-api/README.md), mở terminal mới ở thư mục gốc repository.

```bash
cd final-frontend
npm ci
npm ls vue
```

Đặt địa chỉ API theo [hướng dẫn bên dưới](#cấu-hình-biến-môi-trường), sau đó chạy trong `final-frontend/`:

```bash
npm run build
npm run dev
```

Lệnh đầu kiểm tra bản production trong `dist/`. Giữ lệnh thứ hai chạy và mở [trang đăng nhập](http://localhost:5173/login). Nếu cổng 5173 đang bận, kiểm tra địa chỉ Vite in ra. PHP mặc định chỉ cho phép các origin cục bộ ở cổng 5173.

## Cấu hình biến môi trường

Trong `final-frontend/`, nếu chưa có `.env`, chạy `Copy-Item .env.example .env` trên PowerShell hoặc `cp .env.example .env` trên Bash. Mẫu dùng `http://localhost/final-api` cho Apache. Khi chạy PHP bằng máy chủ tích hợp, **thay dòng đang hoạt động** trong `.env` bằng:

```dotenv
VITE_API_BASE_URL=http://localhost:8000
```

Dùng `localhost` cho cả Vue và PHP. Cookie phiên `NO2SESSID` có `SameSite=Lax`, nên trộn `localhost` với `127.0.0.1` có thể làm mất phiên. File `.env` đã được Git bỏ qua. Không đặt bí mật trong biến `VITE_*` vì giá trị được đưa vào mã phía trình duyệt.

Nếu thiếu biến này, [API client](src/services/api.js) dùng đường dẫn tương đối `/final-api`. Nếu đăng nhập lỗi, kiểm tra URL của `session.php` trong Network. Khi đổi cổng PHP, sửa URL trong `.env` cho khớp, không thêm dấu `/` cuối. Kiểm tra cả biến cùng tên trong terminal vì nó có thể ghi đè `.env`. Khởi động lại Vite sau khi đổi và build lại nếu dùng `dist/`.

## Đăng nhập, router và layout

Đăng nhập gọi [API phiên](../final-api/app/controller/session.php). Xem [tài khoản demo](../database/README.md).

| Route | Quyền | Màn hình |
|---|---|---|
| `/login` | Chưa đăng nhập | `views/auth/LoginView.vue` (một màn hình đăng nhập chung cho admin và giáo vụ) |
| `/forgot-password` | Chưa đăng nhập | `views/auth/ForgotPasswordView.vue` (gửi yêu cầu cấp lại mật khẩu) |
| `/register` | Chưa đăng nhập | `views/auth/RegisterView.vue` (No12: đăng ký giáo vụ 3 bước, gửi email kích hoạt) |
| `/admin` | `admin` | `views/admin/AdminHomeView.vue` |
| `/admin/buildings` | `admin` | Tìm kiếm giảng đường |
| `/admin/buildings/register`, `/admin/buildings/edit/:id?` | `admin` | Đăng ký và sửa giảng đường |
| `/admin/classrooms` | `admin` | `views/admin/ClassroomListView.vue` (tìm kiếm, lọc, phân trang và xóa phòng học) |
| `/admin/classrooms/register` | `admin` | `views/admin/ClassroomRegisterView.vue` (đăng ký phòng học mới) |
| `/admin/classrooms/edit/:id?` | `admin` | `views/admin/ClassroomRegisterView.vue` (sửa thông tin phòng học theo `id`; thiếu `id` chuyển về `/admin/classrooms`) |
| `/admin/subjects` | `admin` | `views/admin/SubjectListView.vue` (tìm kiếm, lọc, phân trang và xóa môn học) |
| `/admin/subjects/register` | `admin` | `views/admin/SubjectRegisterView.vue` (đăng ký môn học mới) |
| `/admin/subjects/edit/:id?` | `admin` | `views/admin/SubjectRegisterView.vue` (sửa thông tin môn học theo `id`; thiếu `id` chuyển về `/admin/subjects`) |
| `/admin/users` | `admin` | `views/admin/UserListView.vue` (No11: tìm user, khóa / mở khóa, xóa, reset mật khẩu, bấm avatar xem ảnh lớn) |
| `/user` | `user` (giáo vụ) | `views/user/UserHomeView.vue` |
| `/user/profile` | `user` | `views/user/ProfileView.vue` (No14: sửa tên hiển thị, avatar và đổi mật khẩu của chính mình) |
| `/user/timetable` | `user` | Thời khóa biểu dạng lưới hoặc danh sách lớp |
| `/user/timetable/register`, `/user/timetable/edit/:id` | `user` | Đăng ký và sửa lịch |
| `/activate?token=...` | Mọi người | `views/auth/ActivateView.vue` (mở từ email kích hoạt, gọi API một lần khi mở trang) |
| `/` | | Chuyển tới trang chủ theo vai trò, hoặc `/login` nếu chưa đăng nhập |
| `/:pathMatch(.*)*` | Mọi người | Chuyển URL không khớp về `/` |

- **Trạng thái đăng nhập:** `src/services/auth.js` (`auth.account`, `loadSession()`, `login()`, `logout()`, `updateAccount()` để header đổi theo hồ sơ vừa lưu). Server là nguồn đúng: phiên được hỏi lại bằng `GET session.php` khi mở trang. `account.role` là `admin` hoặc `user`; `account.login_at` có dạng `Y-m-d H:i`.
- **Guard** (`src/router/routes.js`): chưa đăng nhập hoặc sai vai trò thì về `/login`; đã đăng nhập mà vào `/login`, `/forgot-password` hoặc `/register` thì về trang chủ của mình, riêng giáo vụ vào `/register` thì chuyển sang Hồ sơ (`/user/profile`). Guard chỉ cải thiện điều hướng, quyền thật vẫn do PHP kiểm tra ở từng API.
- **401/403 từ API khác** được xử lý ở `src/main.js` bằng `setUnauthorizedHandler`: 401 thì xóa phiên và về `/login`; 403 thì về trang chủ của vai trò hiện tại. Form đăng nhập và kiểm tra phiên dùng `skipUnauthorizedHandler: true` để hiện lỗi tại chỗ.
- **Layout dùng chung:** `src/layouts/MainLayout.vue` gồm `src/components/AppHeader.vue` (avatar, tên, giờ đăng nhập, menu con `My Profile` / `Logout`, menu chính theo vai trò). Admin không có avatar nên luôn dùng icon mặc định; giáo vụ dùng `{VITE_API_BASE_URL}/web/avatar/{users.avatar}`, rỗng hoặc lỗi ảnh thì dùng icon mặc định.

### Thêm một màn hình mới

1. Tạo view trong `src/views/admin/` hoặc `src/views/user/`.
2. Thêm một route con vào `children` của route `/admin` hoặc `/user` trong `src/router/routes.js`, ví dụ:
   ```js
   { path: 'classrooms', name: 'admin-classrooms', component: () => import('@/views/admin/ClassroomListView.vue') }
   ```
3. Mục menu đã khai báo sẵn trong `src/config/menu.js` (`/admin/buildings`, `/admin/classrooms`, `/admin/subjects`, `/admin/users`, `/user/timetable`, `/user/profile`). Mục nào chưa có route sẽ hiện mờ "chưa triển khai"; khi route được đăng ký, menu tự chuyển thành liên kết. Màn hình mới chưa có trong danh sách thì thêm một dòng vào `menu.js`.
4. Gọi API qua `src/services/api.js`, không viết lớp gọi API riêng.
5. Trình bày bằng các class giao diện dùng chung bên dưới để màn mới đồng bộ với các màn đã có.

### Class giao diện dùng chung (`src/assets/main.css`)

Mọi màn quản trị dùng chung một bộ class với theme xanh–tím (biến `--gradient-brand`, `--gradient-button` và các biến khác trong `:root`). Style riêng của từng view chỉ dùng cho bố cục đặc thù và đặt trong `<style scoped>`.

| Nhóm | Class | Dùng cho |
|---|---|---|
| Tiêu đề trang | `page-header` > `page-heading` > `page-icon` + (`h1`, `page-subtitle`) | Banner gradient đầu trang, nút bên phải tự đổi sang màu trắng |
| Khung | `panel`, `panel-title` | Khung nền trắng có bóng cho form tìm kiếm, bảng và form nhập |
| Nút | `btn` kết hợp với `btn-primary`, `btn-secondary`, `btn-danger` hoặc `btn-danger-soft` (nút xóa trong bảng); thêm `btn-sm` cho nút nhỏ | `<button>` và `RouterLink` có dạng nút |
| Form | `form-stack`, `form-grid`, `form-field`, `form-label`, `form-control`, `field-error`, `field-hint`, `checkbox-group`, `checkbox-item`, `form-actions` | Ô nhập, chọn và textarea. Đặt `aria-invalid="true"` để viền đỏ khi có lỗi |
| Thông báo | `alert` kết hợp với `alert-success`, `alert-error` hoặc `alert-info` | Kết quả thao tác và lỗi chung |
| Bảng | `table-toolbar`, `total-pill`, `inline-control`, `table-wrapper`, `data-table`, `col-number`, `col-actions`, `empty-cell`, `pagination` | Danh sách kết quả, cuộn ngang trên màn hẹp |
| Nhãn | `code-pill` (mã), `count-pill` (số đếm), `badge` kết hợp với `badge-active` hoặc `badge-inactive` | Mã giảng đường/phòng, số phòng, trạng thái Khả dụng/Không khả dụng |
| Luồng đăng ký | `steps` (dùng `aria-current="step"` và `is-done`), `confirm-list` | Thanh bước Nhập thông tin → Xác nhận → Hoàn tất và bảng xác nhận |
| Khác | `text-muted`, `text-strong` | Chữ phụ, chữ đậm |

Icon dùng component `src/components/AppIcon.vue`, ví dụ `<AppIcon name="building" :size="20" />`. Các icon có sẵn: `building`, `classroom`, `subject`, `users`, `user`, `calendar`, `home`, `plus`, `list`, `search`. Muốn thêm icon thì thêm đường vẽ SVG (khung 24×24) vào `PATHS`. Icon của các mục menu khai báo bằng khóa `icon` trong `src/config/menu.js`.

Không đặt tên class riêng trùng các tên trên. Nếu bắt buộc phải trùng, style `scoped` của view sẽ ghi đè style chung.

## Sử dụng Shared API Client (`src/services/api.js`)

Module `src/services/api.js` chuẩn hóa toàn bộ HTTP request tới `final-api/` trên nền `fetch`, tự động gửi cookie phiên (`credentials: 'include'`) để tương thích CORS (`http://localhost:5173` + `Access-Control-Allow-Credentials: true`) và parse JSON theo contract `{ success, code, message, data, errors }`.

### Các phương thức cơ bản

```js
import api, { ApiError, setUnauthorizedHandler } from '@/services/api'

// GET với query params (?page=1&limit=10)
const res = await api.get('/app/controller/announcement.php', { page: 1, limit: 10 })

// POST JSON body
await api.post('/app/controller/announcement.php', {
  title: 'Thông báo mới',
  content: 'Nội dung thông báo',
})

// PUT JSON body
await api.put('/app/controller/announcement.php', {
  id: 1,
  title: 'Tiêu đề cập nhật',
  content: 'Nội dung cập nhật',
})

// DELETE (plain object mặc định được serialize thành query params: ?id=1)
await api.delete('/app/controller/announcement.php', { id: 1 })
```

### Upload file với `FormData`

Khi truyền `FormData` làm body, `api.js` tự động bỏ qua `JSON.stringify` và không ghi đè header `Content-Type` để trình duyệt tự đặt `multipart/form-data; boundary=...`:

```js
const formData = new FormData()
formData.append('title', 'Tài liệu đính kèm')
formData.append('file', fileInput.files[0])

await api.post('/app/controller/upload.php', formData)
```

### Xử lý lỗi xác thực toàn cục (`setUnauthorizedHandler`)

Đăng ký callback một lần (ví dụ trong `src/main.js` hoặc `src/router/index.js`) để tự động điều hướng về trang đăng nhập khi gặp HTTP `401`/`403` hoặc mã lỗi xác thực (`UNAUTHORIZED`, `UNAUTHENTICATED`, `FORBIDDEN`), tránh phụ thuộc vòng giữa `api.js` và router:

```js
import router from './router'
import { setUnauthorizedHandler } from './services/api'

setUnauthorizedHandler(() => {
  router.push('/login')
})
```

Để bỏ qua handler toàn cục cho một request cụ thể (ví dụ khi kiểm tra phiên lúc khởi động), truyền `{ skipUnauthorizedHandler: true }` trong `options`.

### Chuẩn lỗi `ApiError`

Mọi lỗi mạng, timeout, JSON không hợp lệ, HTTP lỗi hoặc response có `success: false` đều ném ra `ApiError` với các thuộc tính:

| Thuộc tính | Kiểu | Ý nghĩa |
|---|---|---|
| `status` | `number` | HTTP status code (`0` nếu lỗi mạng, timeout hoặc hủy request). |
| `code` | `number \| string` | Mã lỗi từ backend (`envelope.code`), HTTP status, hoặc `'NETWORK_ERROR'` / `'TIMEOUT_ERROR'` / `'ABORTED'` / `'INVALID_JSON'`. |
| `message` | `string` | Thông báo lỗi dễ đọc cho người dùng. |
| `errors` | `object \| array` | Chi tiết lỗi validation theo từng trường từ backend. |
| `data` | `any` | Payload đi kèm lỗi (nếu có). |
| `isNetworkError` | `boolean` | `true` nếu lỗi kết nối mạng, hết thời gian chờ (`15000ms`), hoặc response `2xx` nhưng JSON không hợp lệ. |
| `isAuthError` | `boolean` | `true` nếu `status` là `401`/`403` hoặc `code` thuộc nhóm lỗi xác thực/phân quyền. |

```js
try {
  await api.post('/app/controller/announcement.php', payload)
} catch (err) {
  if (err instanceof ApiError) {
    if (err.isNetworkError) {
      // Không kết nối được tới server hoặc timeout
    } else if (err.isAuthError) {
      // Lỗi 401 / 403
    } else {
      console.error(err.code, err.message, err.errors)
    }
  }
}
```

## Thiết lập MySQL cục bộ để kiểm thử với `announcement.php`

Đây là ví dụ riêng của bộ khung API. **Bỏ qua khi cài đặt và demo No2.** Nếu muốn thử `announcement.php`, dùng database thử riêng và trỏ bản API thử tới database đó.

```sql
CREATE DATABASE announcement_demo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE announcement_demo;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

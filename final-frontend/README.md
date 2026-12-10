# Cài đặt & Chạy Frontend

## Yêu cầu môi trường

- **Node.js:** `26.x LTS` (phiên bản mục tiêu: `26.14.0`)
- **Vue.js:** `3.5.47`

## Các bước cài đặt & chạy

1. Từ thư mục gốc của repository, chuyển vào `final-frontend/`. Chạy các lệnh npm bên dưới trong thư mục này:
   ```bash
   cd final-frontend
   ```
2. Cài đặt các thư viện phụ thuộc từ `package-lock.json`:
   ```bash
   npm ci
   ```
3. Cấu hình biến môi trường (xem mục [Cấu hình biến môi trường](#cấu-hình-biến-môi-trường)).
4. Khởi chạy server phát triển cục bộ (mặc định tại `http://localhost:5173/`):
   ```bash
   npm run dev
   ```
5. Kiểm tra build bản production:
   ```bash
   npm run build
   ```

## Các màn hình đã triển khai

- `/admin/classrooms` -> `src/views/admin/ClassroomListView.vue`: Tìm kiếm, lọc, phân trang và xóa phòng học (dành cho admin).

## Cấu hình biến môi trường

Sao chép file mẫu `.env.example` thành `.env` trong thư mục `final-frontend/`:

```bash
cp .env.example .env
```

Trong `final-frontend/.env`, cấu hình `VITE_API_BASE_URL` trỏ tới backend PHP `final-api/` (không có dấu `/` ở cuối):

```env
# Apache / XAMPP / Nginx virtual host:
VITE_API_BASE_URL=http://localhost/final-api

# Hoặc PHP built-in server (chạy `php -S 127.0.0.1:8000` bên trong `final-api/`):
# VITE_API_BASE_URL=http://127.0.0.1:8000
```

> **Lưu ý:** Nếu không khai báo `VITE_API_BASE_URL`, client mặc định dùng `/final-api`. File `.env` đã được ignore bởi Git; không commit thông tin cấu hình cục bộ lên repository.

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

Do `database/schema.sql` trên nhánh `main` chưa bao gồm bảng mẫu `announcements`, hãy tạo database `final_course` (theo cấu hình mặc định trong `final-api/app/common/db.php`) và bảng `announcements` trước khi test endpoint `final-api/app/controller/announcement.php`:

```sql
CREATE DATABASE IF NOT EXISTS final_course
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE final_course;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

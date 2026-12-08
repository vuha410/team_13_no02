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

## Cài đặt & Chạy Frontend (`final-frontend`)

### Yêu cầu môi trường

- **Node.js:** `26.x LTS` (phiên bản mục tiêu: `26.14.0`)
- **Vue.js:** `3.5.47`

### Các bước cài đặt & chạy

1. Di chuyển vào thư mục frontend:
   ```bash
   cd final-frontend
   ```
2. Cài đặt các thư viện phụ thuộc từ `package-lock.json`:
   ```bash
   npm ci
   ```
3. Tạo file biến môi trường `.env` từ `.env.example` và cấu hình `VITE_API_BASE_URL` trỏ tới backend PHP:
   ```bash
   cp .env.example .env
   ```
   Ví dụ trong `.env`:
   ```env
   VITE_API_BASE_URL=http://localhost/final-api
   ```
   *(Nếu chạy PHP built-in server `php -S 127.0.0.1:8000` trong `final-api/`, đặt `VITE_API_BASE_URL=http://127.0.0.1:8000`.)*
4. Khởi chạy server phát triển cục bộ (mặc định tại `http://localhost:5173/`):
   ```bash
   npm run dev
   ```
5. Kiểm tra build bản production:
   ```bash
   npm run build
   ```

### API Client (`src/services/api.js`)

Tất cả các module giao tiếp với backend PHP sử dụng client thống nhất tại `final-frontend/src/services/api.js` (dùng native `fetch` với `credentials: 'include'` để giữ PHP session cookie `PHPSESSID`).

- **Phương thức hỗ trợ:**
  - `api.get(path, params, options)` — tự động serialize `params` thành query string (bỏ qua `null`/`undefined`, hỗ trợ mảng `key[]`).
  - `api.post(path, body, options)` — tự động gửi JSON (`Content-Type: application/json`), hoặc giữ nguyên `FormData` khi upload file.
  - `api.put(path, body, options)` — tương tự `post`.
  - `api.delete(path, paramsOrBody, options)` — mặc định serialize object thành query params (khớp endpoint PHP kiểu `?id=1`), hoặc truyền `{ body }` / `FormData` nếu cần body.
  - `api.request(method, path, options)` — helper tổng quát hỗ trợ `timeout`, `signal`, `skipUnauthorizedHandler`.
  - `setUnauthorizedHandler(fn)` — đăng ký callback xử lý tập trung lỗi `401`/`403` (ví dụ điều hướng về trang Login trong Vue Router).
- **Cấu trúc phản hồi thành công:**
  ```json
  { "success": true, "code": 200, "message": "...", "data": {}, "errors": {} }
  ```
- **Cấu trúc lỗi chuẩn hóa (`ApiError`):**
  ```js
  {
    success: false,
    status: 422, // 0 nếu lỗi mạng / timeout
    code: 422,   // hoặc 'NETWORK_ERROR' | 'TIMEOUT_ERROR' | 'INVALID_JSON'
    message: '...',
    errors: { field: 'Lỗi từng trường...' },
    isNetworkError: false,
    isAuthError: false
  }
  ```

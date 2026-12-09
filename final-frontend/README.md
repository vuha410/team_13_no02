# Cài đặt & Chạy Frontend

### Yêu cầu môi trường

- **Node.js:** `26.x LTS` (phiên bản mục tiêu: `26.14.0`)
- **Vue.js:** `3.5.47`

### Các bước cài đặt & chạy

1. Từ thư mục gốc của repository, chuyển vào `final-frontend/`. Chạy các lệnh npm bên dưới trong thư mục này:
   ```bash
   cd final-frontend
   ```
2. Cài đặt các thư viện phụ thuộc từ `package-lock.json`:
   ```bash
   npm ci
   ```
3. Khởi chạy server phát triển cục bộ (mặc định tại `http://localhost:5173/`):
   ```bash
   npm run dev
   ```
4. Kiểm tra build bản production:
   ```bash
   npm run build
   ```

### Các màn hình đã triển khai

- `/admin/classrooms` -> `src/views/admin/ClassroomListView.vue`: Tìm kiếm, lọc, phân trang và xóa phòng học (dành cho admin).

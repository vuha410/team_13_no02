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
3. Khởi chạy server phát triển cục bộ (mặc định tại `http://localhost:5173/`):
   ```bash
   npm run dev
   ```
4. Kiểm tra build bản production:
   ```bash
   npm run build
   ```

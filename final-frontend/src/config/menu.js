// Navigation shown in the header and on the home pages, per role.
// A route that is not registered yet (screen not delivered) is rendered as a
// disabled entry; it becomes a link automatically once the route exists in
// src/router/routes.js.
export const MENU = {
  admin: [
    { label: 'Giảng đường', to: '/admin/buildings', hint: 'Tìm kiếm · Thêm mới', icon: 'building' },
    { label: 'Phòng học', to: '/admin/classrooms', hint: 'Tìm kiếm · Thêm mới', icon: 'classroom' },
    { label: 'Môn học', to: '/admin/subjects', hint: 'Tìm kiếm · Thêm mới', icon: 'subject' },
    { label: 'Quản lý user', to: '/admin/users', hint: 'Khóa · Mở khóa · Reset mật khẩu', icon: 'users' },
  ],
  user: [
    { label: 'Thời khóa biểu', to: '/user/timetable', hint: 'Tìm kiếm · Đăng ký · Sửa', icon: 'calendar' },
    { label: 'Hồ sơ', to: '/user/profile', hint: 'Tên hiển thị · Avatar · Mật khẩu', icon: 'user' },
  ],
}

// Items of the account dropdown that are not Logout.
export const PROFILE_ITEM = { label: 'My Profile', to: '/user/profile' }

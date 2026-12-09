-- Demo data for a freshly imported No2 schema.
SET NAMES utf8mb4;
START TRANSACTION;

-- Admin demo uses the legacy MD5 format required by No2.
INSERT INTO admins (login_id, password, actived_flag) VALUES
    ('admin_demo', MD5('Demo-Admin-No2-2026!'), 1);

INSERT INTO users (id, email, password, name, status, activation_token) VALUES
    (1, 'giaovu.demo@example.test',
     '$2b$12$PiFc7LSD9jztle8O0JBxGuHVxMPLvBiaDtG2EoZ70MXloNcgFvr/q',
     'Giáo vụ Demo', 1, '');

INSERT INTO buildings (id, code, name, floors, note) VALUES
    (1, 'A', 'Giảng đường A', 3, 'Giảng đường mẫu'),
    (2, 'B', 'Giảng đường B', 2, NULL);

INSERT INTO school_years (code, name, sort_order) VALUES
    ('2026', '2026-2027', 10),
    ('2027', '2027-2028', 20);

INSERT INTO semesters (code, name, sort_order) VALUES
    ('HK1', 'Kỳ 1', 10),
    ('HK2', 'Kỳ 2', 20),
    ('HKH', 'Kỳ hè', 30);

INSERT INTO devices (code, name, sort_order) VALUES
    ('PRJ', 'Máy chiếu', 10),
    ('AIR', 'Điều hòa', 20),
    ('MIC', 'Micro', 30),
    ('SPK', 'Loa', 40),
    ('IWB', 'Bảng tương tác', 50),
    ('PC', 'Máy tính giảng viên', 60);

INSERT INTO classrooms (id, room_no, building_id, seats, available_flag) VALUES
    (1, 'A101', 1, 60, 1),
    (2, 'A102', 1, 40, 0),
    (3, 'B201', 2, 45, 1);

INSERT INTO classroom_devices (classroom_id, device_code) VALUES
    (1, 'PRJ'),
    (1, 'AIR'),
    (2, 'PRJ'),
    (3, 'PC');

INSERT INTO subjects
    (id, name, teacher_name, credits, student_count, exam_type, description,
     school_year_code, semester_code)
VALUES
    (1, 'Lập trình Web', 'Giảng viên mẫu A', 3, 60, 5, 'Môn học mẫu kỳ 1',
     '2026', 'HK1'),
    (2, 'Lập trình Web', 'Giảng viên mẫu B', 3, 45, 4, 'Môn học mẫu kỳ 2',
     '2026', 'HK2');

INSERT INTO subject_devices (subject_id, device_code) VALUES
    (1, 'PRJ'),
    (2, 'PC');

INSERT INTO timetables
    (subject_id, class_name, student_count, classroom_id, week_day,
     start_lesson, end_lesson, user_id)
VALUES
    (1, 'WEB-01', 30, 1, 2, 1, 3, 1),
    (2, 'WEB-01', 35, 3, 3, 4, 6, 1);

COMMIT;

-- Demo data for a freshly imported No2 schema.
SET NAMES utf8mb4;
START TRANSACTION;

-- Admin demo uses the legacy MD5 format required by No2.
INSERT INTO admins (login_id, password, actived_flag, updated, created) VALUES
    ('admin_demo', MD5('Demo-Admin-No2-2026!'), 1, NOW(), NOW());

INSERT INTO users (id, email, password, name, status, activation_token, updated, created) VALUES
    (1, 'giaovu.demo@example.test',
     '$2b$12$PiFc7LSD9jztle8O0JBxGuHVxMPLvBiaDtG2EoZ70MXloNcgFvr/q',
     'Giáo vụ Demo', 1, '', NOW(), NOW());

INSERT INTO buildings (id, code, name, floors, note, updated, created) VALUES
    (1, 'A', 'Giảng đường A', 3, 'Giảng đường mẫu', NOW(), NOW()),
    (2, 'B', 'Giảng đường B', 2, NULL, NOW(), NOW());

INSERT INTO school_years (code, name, sort_order, updated, created) VALUES
    ('2026', '2026-2027', 10, NOW(), NOW()),
    ('2027', '2027-2028', 20, NOW(), NOW());

INSERT INTO semesters (code, name, sort_order, updated, created) VALUES
    ('HK1', 'Kỳ 1', 10, NOW(), NOW()),
    ('HK2', 'Kỳ 2', 20, NOW(), NOW()),
    ('HKH', 'Kỳ hè', 30, NOW(), NOW());

INSERT INTO devices (code, name, sort_order, updated, created) VALUES
    ('PRJ', 'Máy chiếu', 10, NOW(), NOW()),
    ('AIR', 'Điều hòa', 20, NOW(), NOW()),
    ('MIC', 'Micro', 30, NOW(), NOW()),
    ('SPK', 'Loa', 40, NOW(), NOW()),
    ('IWB', 'Bảng tương tác', 50, NOW(), NOW()),
    ('PC', 'Máy tính giảng viên', 60, NOW(), NOW());

INSERT INTO classrooms (id, room_no, building_id, seats, available_flag, updated, created) VALUES
    (1, 'A101', 1, 60, 1, NOW(), NOW()),
    (2, 'A102', 1, 40, 0, NOW(), NOW()),
    (3, 'B201', 2, 45, 1, NOW(), NOW());

INSERT INTO classroom_devices (classroom_id, device_code, created) VALUES
    (1, 'PRJ', NOW()),
    (1, 'AIR', NOW()),
    (2, 'PRJ', NOW()),
    (3, 'PC', NOW());

INSERT INTO subjects
    (id, name, teacher_name, credits, student_count, exam_type, description,
     school_year_code, semester_code, updated, created)
VALUES
    (1, 'Lập trình Web', 'Giảng viên mẫu A', 3, 60, 5, 'Môn học mẫu kỳ 1',
     '2026', 'HK1', NOW(), NOW()),
    (2, 'Lập trình Web', 'Giảng viên mẫu B', 3, 45, 4, 'Môn học mẫu kỳ 2',
     '2026', 'HK2', NOW(), NOW());

INSERT INTO subject_devices (subject_id, device_code, created) VALUES
    (1, 'PRJ', NOW()),
    (2, 'PC', NOW());

INSERT INTO timetables
    (subject_id, class_name, student_count, classroom_id, week_day,
     start_lesson, end_lesson, user_id, updated, created)
VALUES
    (1, 'WEB-01', 30, 1, 2, 1, 3, 1, NOW(), NOW()),
    (2, 'WEB-01', 35, 3, 3, 4, 6, 1, NOW(), NOW());

COMMIT;

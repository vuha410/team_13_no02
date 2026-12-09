-- No2 uses MySQL InnoDB for foreign keys. Import into an empty database.
-- MySQL integer display widths (for example INT(10)) do not constrain values.
CREATE TABLE admins (
    id INT NOT NULL AUTO_INCREMENT,
    login_id VARCHAR(20) NOT NULL,
    password VARCHAR(64) NOT NULL,
    actived_flag INT NOT NULL DEFAULT 1,
    reset_password_token VARCHAR(100) NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_login_id (login_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(50) NOT NULL,
    avatar VARCHAR(250) NULL,
    status INT NOT NULL DEFAULT 0,
    activation_token VARCHAR(64) NULL,
    token_expired DATETIME NULL,
    last_login DATETIME NULL,
    reset_requested INT NOT NULL DEFAULT 0,
    reset_requested_at DATETIME NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE buildings (
    id INT NOT NULL AUTO_INCREMENT,
    code CHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    floors INT NOT NULL DEFAULT 1,
    note VARCHAR(500) NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_buildings_code (code),
    UNIQUE KEY uq_buildings_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE school_years (
    id INT NOT NULL AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(20) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_school_years_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE semesters (
    id INT NOT NULL AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(20) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_semesters_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE devices (
    id INT NOT NULL AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL,
    name VARCHAR(100) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_devices_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE classrooms (
    id INT NOT NULL AUTO_INCREMENT,
    room_no VARCHAR(20) NOT NULL,
    building_id INT NOT NULL,
    seats INT NOT NULL,
    available_flag INT NOT NULL DEFAULT 1,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_classrooms_room_no (room_no),
    CONSTRAINT fk_classrooms_building FOREIGN KEY (building_id)
        REFERENCES buildings (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE classroom_devices (
    id INT NOT NULL AUTO_INCREMENT,
    classroom_id INT NOT NULL,
    device_code VARCHAR(10) NOT NULL,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_classroom_devices_pair (classroom_id, device_code),
    CONSTRAINT fk_classroom_devices_classroom FOREIGN KEY (classroom_id)
        REFERENCES classrooms (id) ON DELETE CASCADE,
    CONSTRAINT fk_classroom_devices_device FOREIGN KEY (device_code)
        REFERENCES devices (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE subjects (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(250) NOT NULL,
    teacher_name VARCHAR(100) NOT NULL,
    credits INT NOT NULL,
    student_count INT NOT NULL,
    exam_type INT NOT NULL,
    description VARCHAR(500) NOT NULL,
    school_year_code VARCHAR(10) NOT NULL,
    semester_code VARCHAR(10) NOT NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_subjects_school_year FOREIGN KEY (school_year_code)
        REFERENCES school_years (code) ON DELETE RESTRICT,
    CONSTRAINT fk_subjects_semester FOREIGN KEY (semester_code)
        REFERENCES semesters (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE subject_devices (
    id INT NOT NULL AUTO_INCREMENT,
    subject_id INT NOT NULL,
    device_code VARCHAR(10) NOT NULL,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subject_devices_pair (subject_id, device_code),
    CONSTRAINT fk_subject_devices_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (id) ON DELETE CASCADE,
    CONSTRAINT fk_subject_devices_device FOREIGN KEY (device_code)
        REFERENCES devices (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

CREATE TABLE timetables (
    id INT NOT NULL AUTO_INCREMENT,
    subject_id INT NOT NULL,
    class_name VARCHAR(30) NOT NULL,
    student_count INT NOT NULL,
    classroom_id INT NOT NULL,
    week_day INT NOT NULL,
    start_lesson INT NOT NULL,
    end_lesson INT NOT NULL,
    user_id INT NOT NULL,
    updated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_timetables_subject_class (subject_id, class_name),
    CONSTRAINT fk_timetables_subject FOREIGN KEY (subject_id)
        REFERENCES subjects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_timetables_classroom FOREIGN KEY (classroom_id)
        REFERENCES classrooms (id) ON DELETE RESTRICT,
    -- No11 allows locking a user who scheduled a class, but not deleting that user.
    CONSTRAINT fk_timetables_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_as_ci;

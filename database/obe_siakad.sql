CREATE DATABASE IF NOT EXISTS obe_siakad
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE obe_siakad;

-- ==========================================
-- A & B. TABEL INDUK (PRODI, MK, & CPL)
-- ==========================================
CREATE TABLE IF NOT EXISTS study_programs (
    study_program_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    program_code VARCHAR(20) NOT NULL UNIQUE,
    program_name VARCHAR(120) NOT NULL,
    degree_level ENUM('D3','D4','S1','S2','S3') NOT NULL DEFAULT 'S1',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS curriculum_courses (
    curriculum_course_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    study_program_id BIGINT UNSIGNED NOT NULL,
    course_code VARCHAR(25) NOT NULL,
    course_name VARCHAR(150) NOT NULL,
    credits TINYINT UNSIGNED NOT NULL DEFAULT 3,
    semester TINYINT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_program_course (study_program_id, course_code),
    CONSTRAINT fk_cc_program FOREIGN KEY (study_program_id)
        REFERENCES study_programs(study_program_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_cpl_mappings (
    course_cpl_mapping_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curriculum_course_id BIGINT UNSIGNED NOT NULL,
    cpl_code VARCHAR(25) NOT NULL,
    cpl_description TEXT NULL,
    UNIQUE KEY uq_course_cpl (curriculum_course_id, cpl_code),
    CONSTRAINT fk_ccm_course FOREIGN KEY (curriculum_course_id)
        REFERENCES curriculum_courses(curriculum_course_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- C. CPMK, SUB-CPMK, INDIKATOR, & MAPPING
-- ==========================================
CREATE TABLE IF NOT EXISTS cpmk (
    cpmk_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curriculum_course_id BIGINT UNSIGNED NOT NULL,
    cpmk_code VARCHAR(25) NOT NULL,
    description TEXT NOT NULL,
    sequence_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_cpmk_course_code (curriculum_course_id, cpmk_code),
    CONSTRAINT fk_cpmk_curriculum_course FOREIGN KEY (curriculum_course_id)
        REFERENCES curriculum_courses(curriculum_course_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sub_cpmk (
    sub_cpmk_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cpmk_id BIGINT UNSIGNED NOT NULL,
    sub_cpmk_code VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    week_start TINYINT UNSIGNED NULL,
    week_end TINYINT UNSIGNED NULL,
    weight_percent DECIMAL(5,2) NOT NULL,
    sequence_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_sub_cpmk_code (cpmk_id, sub_cpmk_code),
    CONSTRAINT chk_sub_cpmk_weight CHECK (weight_percent BETWEEN 0 AND 100),
    CONSTRAINT chk_sub_cpmk_weeks CHECK (
        week_start IS NULL OR week_end IS NULL OR week_end >= week_start
    ),
    CONSTRAINT fk_sub_cpmk_cpmk FOREIGN KEY (cpmk_id)
        REFERENCES cpmk(cpmk_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sub_cpmk_indicators (
    indicator_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sub_cpmk_id BIGINT UNSIGNED NOT NULL,
    indicator_code VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    measurement_unit VARCHAR(50) NULL,
    target_description TEXT NULL,
    sequence_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_indicator_code (sub_cpmk_id, indicator_code),
    CONSTRAINT fk_indicator_sub_cpmk FOREIGN KEY (sub_cpmk_id)
        REFERENCES sub_cpmk(sub_cpmk_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sub_cpmk_cpl_mappings (
    sub_cpmk_cpl_mapping_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sub_cpmk_id BIGINT UNSIGNED NOT NULL,
    course_cpl_mapping_id BIGINT UNSIGNED NOT NULL,
    mapping_percent DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    UNIQUE KEY uq_sub_cpmk_cpl (sub_cpmk_id, course_cpl_mapping_id),
    CONSTRAINT chk_sub_cpmk_cpl_percent CHECK (mapping_percent BETWEEN 0 AND 100),
    CONSTRAINT fk_sub_cpmk_cpl_sub FOREIGN KEY (sub_cpmk_id)
        REFERENCES sub_cpmk(sub_cpmk_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sub_cpmk_cpl_course_mapping FOREIGN KEY (course_cpl_mapping_id)
        REFERENCES course_cpl_mappings(course_cpl_mapping_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- D. DOSEN, MAHASISWA, PENGGUNA, DAN HAK AKSES
-- ==========================================
CREATE TABLE IF NOT EXISTS lecturers (
    lecturer_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_no VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(120) NULL UNIQUE,
    phone VARCHAR(30) NULL,
    academic_rank VARCHAR(80) NULL,
    employment_status ENUM('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
    student_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    study_program_id BIGINT UNSIGNED NOT NULL,
    student_no VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(120) NULL UNIQUE,
    gender ENUM('L','P','NA') NOT NULL DEFAULT 'NA',
    entry_year SMALLINT UNSIGNED NOT NULL,
    student_status ENUM('ACTIVE','LEAVE','GRADUATED','WITHDRAWN')
        NOT NULL DEFAULT 'ACTIVE',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_students_program (study_program_id),
    CONSTRAINT fk_students_program FOREIGN KEY (study_program_id)
        REFERENCES study_programs(study_program_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
    role_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_code VARCHAR(30) NOT NULL UNIQUE,
    role_name VARCHAR(80) NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_users (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    lecturer_id BIGINT UNSIGNED NULL UNIQUE,
    student_id BIGINT UNSIGNED NULL UNIQUE,
    account_status ENUM('ACTIVE','INACTIVE','LOCKED') NOT NULL DEFAULT 'ACTIVE',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_user_person_link CHECK (
        lecturer_id IS NULL OR student_id IS NULL
    ),
    CONSTRAINT fk_app_user_lecturer FOREIGN KEY (lecturer_id)
        REFERENCES lecturers(lecturer_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_app_user_student FOREIGN KEY (student_id)
        REFERENCES students(student_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_by_user_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id)
        REFERENCES app_users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by_user_id)
        REFERENCES app_users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- E. RPS DAN RENCANA PEMBELAJARAN
-- ==========================================
CREATE TABLE IF NOT EXISTS rps_documents (
    rps_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curriculum_course_id BIGINT UNSIGNED NOT NULL,
    rps_version VARCHAR(20) NOT NULL,
    prepared_by_lecturer_id BIGINT UNSIGNED NULL,
    approved_by_lecturer_id BIGINT UNSIGNED NULL,
    status ENUM('DRAFT','REVIEW','APPROVED','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    prepared_date DATE NULL,
    approved_at DATETIME NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rps_course_version (curriculum_course_id, rps_version),
    CONSTRAINT fk_rps_curriculum_course FOREIGN KEY (curriculum_course_id)
        REFERENCES curriculum_courses(curriculum_course_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_rps_prepared_by FOREIGN KEY (prepared_by_lecturer_id)
        REFERENCES lecturers(lecturer_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_rps_approved_by FOREIGN KEY (approved_by_lecturer_id)
        REFERENCES lecturers(lecturer_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- F. DATA DUMMY AWAL (SEEDER)
-- ==========================================
INSERT INTO study_programs (program_code, program_name, degree_level) VALUES
('IF', 'Teknik Informatika', 'S1'),
('SI', 'Sistem Informasi', 'S1');

INSERT INTO curriculum_courses (study_program_id, course_code, course_name, credits, semester) VALUES
(1, 'IF301', 'Basis Data', 3, 3),
(1, 'IF302', 'Pemrograman Web', 3, 3);

INSERT INTO course_cpl_mappings (curriculum_course_id, cpl_code, cpl_description) VALUES
(1, 'CPL-01', 'Mampu merancang basis data relasional sesuai kebutuhan sistem'),
(2, 'CPL-02', 'Mampu membangun aplikasi web berbasis database');

INSERT INTO roles (role_code, role_name, description) VALUES
('ADMIN', 'Administrator', 'Akses penuh sistem'),
('DOSEN', 'Dosen', 'Pengelola CPMK dan RPS'),
('MAHASISWA', 'Mahasiswa', 'Akses lihat RPS dan informasi kuliah');

-- Akun Admin default (username: admin | password: password)
INSERT INTO app_users (username, email, password_hash, account_status) VALUES
('admin', 'admin@obe-siakad.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVE');

INSERT INTO user_roles (user_id, role_id) VALUES (1, 1);
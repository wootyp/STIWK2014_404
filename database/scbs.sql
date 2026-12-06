-- =====================================================================
-- SCBS - Student Consultation Booking System (Group 404)
-- Import in phpMyAdmin: Import > choose this file > Go
-- WARNING: this DROPS and recreates the tables (your local data is reset).
-- Whoever changes a table must update this file and tell the group to re-import.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS scbs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE scbs_db;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS consultation_slots;
DROP TABLE IF EXISTS users;

-- One table for both roles (matches the User superclass in the class diagram)
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       VARCHAR(20)  NOT NULL UNIQUE,      -- matric no. (student) or staff ID (lecturer)
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','lecturer') NOT NULL,
  office        VARCHAR(100) NULL                  -- lecturers only
);

-- Consultation slots created by lecturers
CREATE TABLE consultation_slots (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  lecturer_id  INT  NOT NULL,
  slot_date    DATE NOT NULL,
  start_time   TIME NOT NULL,
  end_time     TIME NOT NULL,
  consult_type ENUM('Face-to-face','Online') NOT NULL,
  location     VARCHAR(100) NULL,                  -- used when Face-to-face
  meeting_link VARCHAR(255) NULL,                  -- used when Online
  FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Booking requests made by students
-- status: Pending, Approved, Rejected, Waitlisted, Completed, Cancelled
-- waitlist_position: 1 or 2 when status = Waitlisted, otherwise NULL
CREATE TABLE bookings (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  slot_id           INT NOT NULL,
  student_id        INT NOT NULL,
  topic             VARCHAR(255) NOT NULL,
  status            VARCHAR(20)  NOT NULL DEFAULT 'Pending',
  waitlist_position INT NULL,
  requested_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id)    REFERENCES consultation_slots(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================================
-- SAMPLE DATA
-- Passwords: all students = student123, all lecturers = lecturer123
-- =====================================================================
INSERT INTO users (id, user_id, name, email, password_hash, role, office) VALUES
(1, 'LEC001', 'Test Lecturer',  'lecturer@gmail.com',  '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 2.15'),
(2, 'LEC002', 'Dr. Lecturer B', 'lecturer2@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 3.02'),
(3, 'STU001', 'Test Student',   'student@gmail.com',   '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student',  NULL),
(4, 'STU002', 'Student B',      'student2@gmail.com',  '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student',  NULL),
(5, 'STU003', 'Student C',      'student3@gmail.com',  '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student',  NULL);

-- Dates are relative to the day you import, so the slots are always in the future
-- (except slot 6, which is in the past on purpose).
INSERT INTO consultation_slots (id, lecturer_id, slot_date, start_time, end_time, consult_type, location, meeting_link) VALUES
(1, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '10:00', '11:00', 'Face-to-face', 'SOC, Room 2.15', NULL),                              -- open (has a Rejected + Cancelled booking)
(2, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '14:00', '15:00', 'Online',       NULL, 'https://meet.google.com/abc-defg-hij'),        -- Pending booking
(3, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '09:00', '10:00', 'Online',       NULL, 'https://meet.google.com/klm-nopq-rst'),        -- Pending + 1 waitlisted
(4, 2, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '11:00', '12:00', 'Face-to-face', 'SOC, Room 3.02', NULL),                              -- Approved
(5, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '09:00', '10:00', 'Face-to-face', 'SOC, Room 2.15', NULL),                              -- tomorrow, Approved (test cancel deadline)
(6, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  '10:00', '11:00', 'Face-to-face', 'SOC, Room 2.15', NULL),                              -- past, Completed
(7, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '15:00', '16:00', 'Online',       NULL, 'https://meet.google.com/uvw-xyza-bcd');        -- tomorrow, still Pending (test auto-cancel)

INSERT INTO bookings (slot_id, student_id, topic, status, waitlist_position) VALUES
(1, 4, 'Course advice',      'Rejected',   NULL),
(1, 5, 'Internship query',   'Cancelled',  NULL),
(2, 3, 'Project proposal',   'Pending',    NULL),
(3, 4, 'Report feedback',    'Pending',    NULL),
(3, 5, 'Exam query',         'Waitlisted', 1),
(4, 3, 'Topic selection',    'Approved',   NULL),
(5, 5, 'Final year project', 'Approved',   NULL),
(6, 3, 'Assignment query',   'Completed',  NULL),
(7, 4, 'Report feedback',    'Pending',    NULL);
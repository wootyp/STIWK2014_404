-- SCBS database (Version 1). Import this in phpMyAdmin > Import.
CREATE DATABASE IF NOT EXISTS scbs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE scbs_db;

DROP TABLE IF EXISTS consultations;
DROP TABLE IF EXISTS slots;
DROP TABLE IF EXISTS users;

-- Students and lecturers share one table; "role" tells them apart
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       VARCHAR(20)  NOT NULL UNIQUE,   -- matric no. or staff ID
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','lecturer') NOT NULL
);

-- Consultation slots created by lecturers
CREATE TABLE slots (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  lecturer_id INT  NOT NULL,
  slot_date   DATE NOT NULL,
  start_time  TIME NOT NULL,
  end_time    TIME NOT NULL,
  location    VARCHAR(100) NOT NULL,
  FOREIGN KEY (lecturer_id) REFERENCES users(id)
);

-- Booking requests made by students
CREATE TABLE consultations (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  slot_id    INT NOT NULL,
  student_id INT NOT NULL,
  topic      VARCHAR(255) NOT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'Pending',  -- Pending, Approved, Rejected, Cancelled
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id)    REFERENCES slots(id),
  FOREIGN KEY (student_id) REFERENCES users(id)
);

-- Demo accounts. Password for both: password123
INSERT INTO users (user_id, name, email, password_hash, role) VALUES
('STU001', 'Demo Student',  'student@demo.com',  '$2y$10$fh96PSPXEKpOJJG4o2ZCGe68PKPu/.x4YnrXDUHEzNTQoK/q3ZF6C', 'student'),
('LEC001', 'Demo Lecturer', 'lecturer@demo.com', '$2y$10$fh96PSPXEKpOJJG4o2ZCGe68PKPu/.x4YnrXDUHEzNTQoK/q3ZF6C', 'lecturer');

-- Create database
CREATE DATABASE IF NOT EXISTS student_portal;
USE student_portal;

-- Users table (extends previous auth system)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    student_id VARCHAR(50) UNIQUE,
    course VARCHAR(100),
    semester INT DEFAULT 1,
    profile_pic VARCHAR(255) DEFAULT 'default-avatar.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Student courses/enrollment table
CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_code VARCHAR(20) NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100),
    credits INT DEFAULT 3,
    grade VARCHAR(2),
    semester INT,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Student grades table
CREATE TABLE IF NOT EXISTS grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_code VARCHAR(20) NOT NULL,
    assignment_name VARCHAR(100),
    score DECIMAL(5,2),
    max_score DECIMAL(5,2),
    weight DECIMAL(5,2),
    date_recorded DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Announcements table
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    posted_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data (for testing)
INSERT INTO announcements (title, content, posted_by) VALUES
('Welcome to the Student Portal', 'Welcome to our new student portal! Here you can view your courses, grades, and announcements.', 'Admin'),
('Midterm Exams Schedule', 'Midterm exams will start from December 15th. Check your exam schedule in the portal.', 'Registrar'),
('Library Hours Extended', 'Library hours are now extended to 10 PM during exam week.', 'Librarian');

-- Insert sample student (password: student123)
-- Note: Password will be hashed via PHP, so run this after system is ready
-- Or use: INSERT INTO users (name, email, password, student_id, course, semester) 
-- VALUES ('John Doe', 'john@student.com', '$2y$10$YourHashedPasswordHere', 'STU2024001', 'Computer Science', 3);
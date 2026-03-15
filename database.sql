-- MindSpark Courses Platform Database Schema
-- Database: mindspark_db

CREATE DATABASE IF NOT EXISTS mindspark_db;
USE mindspark_db;

-- Table: courses
CREATE TABLE IF NOT EXISTS courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    short_description VARCHAR(500) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    duration VARCHAR(100) NOT NULL,
    level ENUM('Beginner', 'Intermediate', 'Advanced', 'All Levels') NOT NULL,
    image_url TEXT NOT NULL,
    video_preview_url TEXT,
    instructor_name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    students_enrolled INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('student', 'admin') DEFAULT 'student',
    profile_image TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: enrollments
CREATE TABLE IF NOT EXISTS enrollments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    progress INT DEFAULT 0,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (user_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: admin_users
CREATE TABLE IF NOT EXISTS admin_users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: certificates
CREATE TABLE IF NOT EXISTS certificates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    enrollment_id INT NOT NULL,
    course_id INT NOT NULL,
    certificate_number VARCHAR(255) UNIQUE NOT NULL,
    pdf_url TEXT,
    qr_code TEXT,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    is_verified TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_course (course_id),
    INDEX idx_number (certificate_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: events
CREATE TABLE IF NOT EXISTS events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    location VARCHAR(255),
    capacity INT,
    registration_link TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_event_date (event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample courses
INSERT INTO courses (title, description, short_description, price, duration, level, image_url, video_preview_url, instructor_name, category, students_enrolled, rating) VALUES
('Complete Graphic Design Masterclass', 
 'Master the fundamentals of graphic design with this comprehensive course. Learn typography, color theory, layout design, branding, and industry-standard tools. Perfect for beginners and those looking to enhance their design skills. Includes hands-on projects and real-world case studies.',
 'Master graphic design fundamentals including typography, color theory, and branding with hands-on projects.',
 299.00,
 '8 weeks',
 'Beginner',
 'https://images.unsplash.com/photo-1626785774573-4b799315345d?w=800',
 NULL,
 'Sarah Johnson',
 'Graphic Design',
 1247,
 4.8),

('AI Tools for Professionals', 
 'Discover how to leverage cutting-edge AI tools to boost your productivity and creativity. This course covers ChatGPT, Midjourney, DALL-E, and other AI platforms. Learn prompt engineering, automation workflows, and practical applications across various industries. Stay ahead in the AI revolution.',
 'Learn to use ChatGPT, Midjourney, and other AI tools to enhance productivity and creativity in your work.',
 249.00,
 '6 weeks',
 'All Levels',
 'https://images.unsplash.com/photo-1677442136019-21780ecad995?w=800',
 NULL,
 'Dr. Ahmed Al-Rashid',
 'AI Tools',
 2134,
 4.9),

('Advanced Photoshop Techniques', 
 'Take your Photoshop skills to the next level with advanced techniques used by professional designers. Master layer masking, advanced retouching, compositing, color grading, and special effects. Learn workflow optimization and industry best practices for photo manipulation and digital art creation.',
 'Advanced photo editing, retouching, compositing, and special effects techniques for professional designers.',
 199.00,
 '5 weeks',
 'Intermediate',
 'https://images.unsplash.com/photo-1572044162444-ad60f128bdea?w=800',
 NULL,
 'Michael Chen',
 'Photoshop',
 856,
 4.7),

('Career Development Bootcamp', 
 'Transform your career with proven strategies for professional growth. This bootcamp covers resume optimization, LinkedIn branding, interview mastery, salary negotiation, networking strategies, and personal branding. Includes one-on-one coaching sessions and career roadmap planning for long-term success.',
 'Accelerate your career with resume building, interview skills, networking, and personal branding strategies.',
 179.00,
 '4 weeks',
 'All Levels',
 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800',
 NULL,
 'Emily Roberts',
 'Career Development',
 1523,
 4.6);

-- Insert default admin user (password: admin123)
INSERT INTO admin_users (username, password, email) VALUES
('admin', '$2y$10$tGLHWDXjJFEOk3A/GpbxRefRcNzeJCnW5omrNWegGjXbj2BPtuy2i', 'admin@mindsparkcourses.com');

-- Insert some sample enrollments for demonstration
INSERT INTO users (name, email, password, phone, role) VALUES
('Demo Student', 'demo@example.com', '$2y$10$qk8uDZt5bVrSHEG/dUJv3ecGpiME6tll9lNGJ9kyAi5sPGBae0O3S', '+971501234567', 'student');

INSERT INTO enrollments (user_id, course_id, progress, status) VALUES
(1, 1, 35, 'active'),
(1, 2, 100, 'completed');

-- Update students_enrolled count based on actual enrollments
UPDATE courses SET students_enrolled = (SELECT COUNT(*) FROM enrollments WHERE course_id = courses.id);

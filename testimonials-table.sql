-- Table: testimonials
CREATE TABLE IF NOT EXISTS testimonials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_name VARCHAR(255) NOT NULL,
    student_role VARCHAR(255) DEFAULT 'Student',
    testimonial_text TEXT NOT NULL,
    rating INT DEFAULT 5,
    avatar_initials VARCHAR(5),
    is_active TINYINT(1) DEFAULT 1,
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Testimonials
INSERT INTO testimonials (student_name, student_role, testimonial_text, rating, avatar_initials, featured) VALUES
('Ahmed Al-Mansouri', 'Marketing Manager, Dubai', 'The AI Tools course completely transformed how I work. Increased productivity by 300% and landed my dream job!', 5, 'A', 1),
('Sarah Johnson', 'Freelance Designer', 'MindSpark\'s Graphic Design course gave me the skills to start my own design agency. Best investment ever!', 5, 'S', 1),
('Michael Chen', 'Software Developer', 'World-class instructors, always up-to-date content. I\'ve taken 3 courses and recommend MindSpark to everyone!', 5, 'M', 1);

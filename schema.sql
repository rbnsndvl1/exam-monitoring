-- 1. USERS
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('teacher', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- 2. EXAMINATIONS
CREATE TABLE examinations (
    exam_id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    exam_title VARCHAR(150) NOT NULL,
    google_form_url TEXT NOT NULL,
    duration_minutes INT NOT NULL,
    start_time DATETIME,
    end_time DATETIME,
    status ENUM('upcoming', 'active', 'completed') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (teacher_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- 3. EXAM SESSIONS
CREATE TABLE exam_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    started_at DATETIME,
    ended_at DATETIME,
    status ENUM('not_started', 'ongoing', 'submitted', 'disconnected')
        DEFAULT 'not_started',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (exam_id)
        REFERENCES examinations(exam_id)
        ON DELETE CASCADE,

    FOREIGN KEY (student_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    UNIQUE KEY unique_student_exam (exam_id, student_id)
) ENGINE=InnoDB;


-- 4. ACTIVITY LOGS
CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    event_type ENUM(
        'FOCUS_LOST',
        'FOCUS_REGAINED',
        'TAB_SWITCH',
        'NEW_TAB',
        'WINDOW_BLUR',
        'WINDOW_FOCUS'
    ) NOT NULL,
    event_details TEXT,
    event_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (session_id)
        REFERENCES exam_sessions(session_id)
        ON DELETE CASCADE,

    INDEX idx_session_timestamp (session_id, event_timestamp)
) ENGINE=InnoDB;
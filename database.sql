CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'JUDGE', 'USER') DEFAULT 'USER',
    bio TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE exhibitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    max_photos_per_user INT DEFAULT 3,
    blind_judging TINYINT(1) DEFAULT 1,
    results_published TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exhibition_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (exhibition_id) REFERENCES exhibitions(id) ON DELETE CASCADE
);

CREATE TABLE judge_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judge_id INT NOT NULL,
    category_id INT NOT NULL,
    FOREIGN KEY (judge_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    UNIQUE(judge_id, category_id)
);

CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    exhibition_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    caption TEXT,
    image_url VARCHAR(500) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    exif_camera VARCHAR(150) NULL,
    exif_settings VARCHAR(150) NULL,
    status ENUM('PENDING', 'SHORTLISTED', 'REJECTED') DEFAULT 'PENDING',
    avg_score DECIMAL(4,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (exhibition_id) REFERENCES exhibitions(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL,
    judge_id INT NOT NULL,
    composition TINYINT NOT NULL,
    storytelling TINYINT NOT NULL,
    technical TINYINT NOT NULL,
    total_avg DECIMAL(4,2) NOT NULL,
    private_note TEXT,
    locked TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (judge_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(submission_id, judge_id)
);

-- ডিফল্ট অ্যাডমিন অ্যাকাউন্ট (Email: admin@exhibition.com | Password: password)
INSERT INTO users (name, email, password, role, bio) VALUES
('Chief Curator', 'admin@exhibition.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN', 'Lead Exhibition Curator');

-- ডেমো এক্সিবিশন ও ক্যাটাগরি
INSERT INTO exhibitions (title, description, start_date, end_date, max_photos_per_user, blind_judging, results_published)
VALUES ('Future Vision 2026', 'A futuristic digital photography exhibition inside a 3D virtual hall.', '2026-01-01', '2026-12-31', 5, 1, 1);

INSERT INTO categories (exhibition_id, name) VALUES (1, 'Street'), (1, 'Portrait'), (1, 'Nature');
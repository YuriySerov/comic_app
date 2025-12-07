CREATE DATABASE IF NOT EXISTS comics_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE comics_app;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE comics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    author_id INT NOT NULL,
    cover_image VARCHAR(255) NOT NULL,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_author_status (author_id, status),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

CREATE TABLE chapters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    comic_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    chapter_number INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
    UNIQUE KEY unique_chapter (comic_id, chapter_number),
    INDEX idx_comic (comic_id),
    INDEX idx_comic_chapter (comic_id, chapter_number)
);

CREATE TABLE comic_pages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    chapter_id INT NOT NULL,
    page_number INT NOT NULL,
    image_url VARCHAR(500),
    content TEXT,
    elements JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,
    UNIQUE KEY unique_page (chapter_id, page_number),
    INDEX idx_chapter (chapter_id),
    INDEX idx_chapter_page (chapter_id, page_number)
);

CREATE TABLE tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
);

CREATE TABLE comic_tags (
    comic_id INT,
    tag_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comic_id, tag_id),
    FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE,
    INDEX idx_comic (comic_id),
    INDEX idx_tag (tag_id)
);

CREATE TABLE likes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    comic_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, comic_id),
    INDEX idx_user (user_id),
    INDEX idx_comic (comic_id)
);

CREATE TABLE comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    comic_id INT NOT NULL,
    parent_id INT DEFAULT NULL,
    depth INT DEFAULT 0,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
    INDEX idx_comic (comic_id),
    INDEX idx_user (user_id),
    INDEX idx_parent (parent_id),
    INDEX idx_created (created_at)
);

CREATE TABLE bookmarks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    comic_id INT NOT NULL,
    chapter_id INT DEFAULT NULL,
    page_number INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (comic_id) REFERENCES comics(id) ON DELETE CASCADE,
    FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_comic (user_id, comic_id),
    INDEX idx_user (user_id),
    INDEX idx_comic (comic_id),
    INDEX idx_chapter (chapter_id)
);

CREATE TABLE subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subscriber_id INT NOT NULL,
    author_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subscriber_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subscription (subscriber_id, author_id),
    INDEX idx_subscriber (subscriber_id),
    INDEX idx_author (author_id)
);

INSERT INTO tags (name, slug) VALUES 
('Фэнтези', 'fantasy'),
('Романтика', 'romance'),
('Комедия', 'comedy'),
('Драма', 'drama'),
('Приключения', 'adventure'),
('Школа', 'school'),
('Повседневность', 'slice-of-life'),
('Фантастика', 'sci-fi'),
('Ужасы', 'horror'),
('Мистика', 'mystery'),
('Боевик', 'action'),
('Детектив', 'detective'),
('Исторический', 'historical'),
('Сверхъестественное', 'supernatural'),
('Меха', 'mecha'),
('Сёдзё', 'shoujo'),
('Сёнэн', 'shounen'),
('Сэйнэн', 'seinen'),
('Дзёсэй', 'josei');
CREATE DATABASE talkflix_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE talkflix_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(200) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    type ENUM('movie','series','anime') NOT NULL,
    genre VARCHAR(200) NOT NULL,
    year_release YEAR NOT NULL,
    duration VARCHAR(50) DEFAULT NULL,
    rating_imdb DECIMAL(3,1) NOT NULL,
    description TEXT NOT NULL,
    image_url VARCHAR(700) NOT NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    media_id INT NOT NULL,
    reviewer_name VARCHAR(100) NOT NULL,
    stars TINYINT NOT NULL,
    review_text TEXT DEFAULT NULL,
    review_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
);

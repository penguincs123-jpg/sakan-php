-- شغّل الملف ده في phpMyAdmin عشان تنشئ قاعدة البيانات والجداول
-- الخطوات: افتح phpMyAdmin -> Import -> اختار الملف ده -> Go

-- مهم جدًا: السطر ده بيمنع مشكلة تشفير الحروف العربية (خصوصًا في عمود النوع ENUM)
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS ejar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ejar;

-- جدول المستخدمين (طالب / صاحب سكن / أدمن)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30),
    role ENUM('student', 'owner', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- جدول الجامعات
CREATE TABLE IF NOT EXISTS universities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL UNIQUE,
    governorate VARCHAR(100) NOT NULL,
    city VARCHAR(150) NOT NULL,
    type ENUM('حكومية', 'خاصة', 'أهلية') NOT NULL DEFAULT 'حكومية',
    lat DECIMAL(10, 7) NULL,
    lng DECIMAL(10, 7) NULL,
    address VARCHAR(300) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- جدول إعلانات السكن
CREATE TABLE IF NOT EXISTS housing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    type ENUM('ولاد', 'بنات', 'مشترك') NOT NULL,
    distance_from_university VARCHAR(150),
    university_id INT NOT NULL,
    owner_id INT NOT NULL,
    whatsapp VARCHAR(30),
    features TEXT, -- مفصولة بفاصلة: "واي فاي,أمن,مطبخ"
    images TEXT,   -- مسارات الصور مفصولة بفاصلة: "uploads/a.jpg,uploads/b.jpg"
    lat DECIMAL(10, 7) NULL,
    lng DECIMAL(10, 7) NULL,
    address VARCHAR(300) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_housing_university ON housing(university_id);
CREATE INDEX idx_housing_type ON housing(type);
CREATE INDEX idx_universities_governorate ON universities(governorate);

-- Создаём базу данных если её нет
CREATE DATABASE IF NOT EXISTS exam_db
    CHARACTER SET utf8
    COLLATE utf8_general_ci;

-- Используем эту базу
USE exam_db;

-- Таблица пользователей
CREATE TABLE users (
    id        INT AUTO_INCREMENT PRIMARY KEY, -- уникальный номер, растёт сам
    login     VARCHAR(50) UNIQUE NOT NULL,    -- логин уникальный
    password  VARCHAR(32) NOT NULL,           -- md5 хеш = 32 символа
    full_name VARCHAR(100) NOT NULL,
    phone     VARCHAR(20) NOT NULL,
    email     VARCHAR(100) NOT NULL,
    role      ENUM('user','admin') DEFAULT 'user' -- только два варианта
);

-- Таблица курсов
CREATE TABLE courses (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL
);

-- Таблица заявок
CREATE TABLE applications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    course_id  INT NOT NULL,
    start_date DATE NOT NULL,                 -- формат ГГГГ-ММ-ДД в MySQL
    payment    DECIMAL(10,2) NOT NULL,        -- число с двумя знаками после запятой
    status     ENUM('Новая','Идет обучение','Обучение завершено') DEFAULT 'Новая',
    review     TEXT,                          -- TEXT = длинная строка, может быть NULL

    -- Внешние ключи — связывают таблицы
    FOREIGN KEY (user_id)   REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- Заполняем курсы фиксированными данными
INSERT INTO courses (name) VALUES
    ('Основы алгоритмизации и программирования'),
    ('Основы веб-дизайна'),
    ('Основы проектирования баз данных');

-- Создаём администратора
-- MD5('KorokNET') = считается автоматически
INSERT INTO users (login, password, full_name, phone, email, role) VALUES
    ('Admin', MD5('KorokNET'), 'Администратор', '8(000)000-00-00', 'admin@admin.ru', 'admin');

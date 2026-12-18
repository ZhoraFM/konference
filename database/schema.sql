PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS review;
DROP TABLE IF EXISTS "check";
DROP TABLE IF EXISTS check_status;
DROP TABLE IF EXISTS payment_type;
DROP TABLE IF EXISTS room_type;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS role;

-- 1. Таблица ролей (добавлена по замечанию преподавателя к ЛБ1)
CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_name VARCHAR(45) NOT NULL UNIQUE
);

-- 2. Таблица пользователей
CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login VARCHAR(64) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(45) NOT NULL,
    last_name VARCHAR(45) NOT NULL,
    otchestvo VARCHAR(45),
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(100) NOT NULL,
    id_role INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (id_role) REFERENCES role(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 3. Справочник помещений
CREATE TABLE room_type (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_type VARCHAR(45) NOT NULL UNIQUE,
    picture VARCHAR(255),
    description TEXT NOT NULL,
    price_per_event INTEGER NOT NULL DEFAULT 0
);

-- 4. Справочник способов оплаты
CREATE TABLE payment_type (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    payment_type VARCHAR(60) NOT NULL UNIQUE
);

-- 5. Справочник статусов заявок
CREATE TABLE check_status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    status_name VARCHAR(45) NOT NULL UNIQUE
);

-- 6. Таблица заявок ("check" из ЛБ1 с добавлением названия мероприятия)
CREATE TABLE "check" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(150) NOT NULL,
    id_user INTEGER NOT NULL,
    id_room INTEGER NOT NULL,
    date TEXT NOT NULL,
    time TEXT NOT NULL,
    price INTEGER NOT NULL DEFAULT 0,
    id_payment INTEGER NOT NULL,
    id_status INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (id_user) REFERENCES user(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (id_room) REFERENCES room_type(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_payment) REFERENCES payment_type(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (id_status) REFERENCES check_status(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 7. Таблица отзывов (не более одного отзыва на заявку)
CREATE TABLE review (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    review_text TEXT NOT NULL,
    check_id INTEGER NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (check_id) REFERENCES "check"(id) ON UPDATE CASCADE ON DELETE CASCADE
);

-- Заполнение ролей
INSERT INTO role (id, role_name) VALUES
    (1, 'user'),
    (2, 'admin');

-- Заполнение статусов (строго 3 статуса по ТЗ ЛБ3)
INSERT INTO check_status (id, status_name) VALUES
    (1, 'Новая'),
    (2, 'Мероприятие назначено'),
    (3, 'Мероприятие завершено');

-- Заполнение помещений
INSERT INTO room_type (id, room_type, picture, description, price_per_event) VALUES
    (1, 'Аудитория', 'images/slide1.jpg', 'Просторная лекционная аудитория с проектором и акустической системой на 80 мест.', 15000),
    (2, 'Коворкинг', 'images/slide2.jpg', 'Гибкое пространство для семинаров, митапов и командных сессий на 40 мест.', 10000),
    (3, 'Кинозал', 'images/slide3.jpg', 'Зал с большим экраном 4K и объёмным звуком для презентаций и кинопоказов на 120 мест.', 25000);

-- Заполнение способов оплаты
INSERT INTO payment_type (id, payment_type) VALUES
    (1, 'Предоплата по QR-коду'),
    (2, 'Оплата картой МИР'),
    (3, 'Постоплата в офисе организации');

-- Заполнение пользователей (при первом запуске PHP db.php автоматически обновляет хеши через password_hash для Admin26/Demo20 и тестовых пользователей/User1234)
INSERT INTO user (id, login, password, first_name, last_name, otchestvo, phone, email, id_role) VALUES
    (1, 'Admin26', 'INIT_PASSWORD:Demo20', 'Администратор', 'Системы', NULL, '+7 (495) 123-45-67', 'admin@konferencii.ru', 2),
    (2, 'sergeev01', 'INIT_PASSWORD:User1234', 'Евгений', 'Сергеев', 'Константинович', '+7 (916) 234-56-78', 'sergeev@example.ru', 1),
    (3, 'petrov02', 'INIT_PASSWORD:User1234', 'Алексей', 'Петров', 'Геннадьевич', '+7 (926) 345-67-89', 'petrov@example.ru', 1),
    (4, 'stepanov03', 'INIT_PASSWORD:User1234', 'Владимир', 'Степанов', 'Павлович', '+7 (903) 456-78-90', 'stepanov@example.ru', 1);

-- Заполнение заявок
INSERT INTO "check" (id, title, id_user, id_room, date, time, price, id_payment, id_status) VALUES
    (1, 'Конференция по IT', 2, 1, '2027-01-20', '10:00', 15000, 1, 1),
    (2, 'Семинар по маркетингу', 3, 2, '2026-12-12', '14:00', 10000, 2, 2),
    (3, 'Презентация продукта', 4, 3, '2026-11-22', '16:30', 25000, 1, 3),
    (4, 'Просмотр корпоративного фильма', 2, 3, '2026-10-26', '18:00', 25000, 3, 2),
    (5, 'Корпоративный турнир по программированию', 2, 2, '2027-03-10', '11:00', 10000, 2, 1),
    (6, 'Конференция по бизнес-менеджменту', 2, 1, '2026-11-02', '09:30', 15000, 1, 3);

-- Заполнение отзывов (допускается только для завершённых мероприятий)
INSERT INTO review (id, review_text, check_id, created_at) VALUES
    (1, 'Отличный кинозал, звук и проектор на высшем уровне! Организация прошла без задержек.', 3, '2026-11-23 12:15:00');

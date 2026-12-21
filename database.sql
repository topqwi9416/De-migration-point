-- Миграционный пункт № 770 — схема и демо-данные (MySQL 5.7+ / MariaDB 10.3+)
-- ВНИМАНИЕ: файл пересоздаёт таблицы, все существующие данные будут удалены.
-- Импорт вручную:  mysql -u root -p migration_point < database.sql   (или phpMyAdmin → Импорт)
-- Мастер запуска (scripts/start.php) импортирует его сам, только если таблиц ещё нет.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS application_history;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS gallery_photos;
DROP TABLE IF EXISTS service_types;
DROP TABLE IF EXISTS admin_users;
SET FOREIGN_KEY_CHECKS = 1;

-- Время хранится в UTC (соединение выставляет time_zone = '+00:00')

CREATE TABLE service_types (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug            VARCHAR(64)  NOT NULL UNIQUE,
  title           VARCHAR(255) NOT NULL,
  short_title     VARCHAR(120) NOT NULL,
  description     TEXT         NOT NULL,
  processing_days INT          NOT NULL DEFAULT 5,
  state_fee       VARCHAR(120) NOT NULL,
  required_docs   TEXT         NOT NULL COMMENT 'JSON-массив строк',
  sort_order      INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tracking_number      VARCHAR(32)  NOT NULL UNIQUE,
  service_type         VARCHAR(64)  NOT NULL,
  status               VARCHAR(32)  NOT NULL DEFAULT 'new',
  applicant_full_name  VARCHAR(255) NOT NULL,
  applicant_birth_date VARCHAR(20)  NOT NULL,
  applicant_phone      VARCHAR(32)  NOT NULL,
  applicant_email      VARCHAR(255) NULL,
  current_passport     VARCHAR(64)  NULL,
  address              TEXT         NULL,
  details              TEXT         NOT NULL COMMENT 'JSON-объект с полями выбранной услуги',
  admin_comment        TEXT         NULL,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_status (status),
  KEY idx_service (service_type),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_history (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  old_status     VARCHAR(32)  NULL,
  new_status     VARCHAR(32)  NOT NULL,
  comment        TEXT         NULL,
  changed_by     VARCHAR(120) NOT NULL DEFAULT 'Система',
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_app (application_id),
  CONSTRAINT fk_history_app FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gallery_photos (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(255) NOT NULL,
  caption    TEXT         NOT NULL,
  image_url  VARCHAR(512) NOT NULL COMMENT 'путь от корня проекта (media/x.jpg) или полный URL',
  stamp_code VARCHAR(64)  NOT NULL,
  sort_order INT          NOT NULL DEFAULT 0,
  is_active  TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(64)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(255) NOT NULL,
  role          VARCHAR(64)  NOT NULL DEFAULT 'inspector',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Услуги ----------
INSERT INTO service_types (slug, title, short_title, description, processing_days, state_fee, required_docs, sort_order) VALUES
('passport_change_loss', 'Замена или восстановление паспорта при утере', 'Смена / утеря паспорта', 'Оформление паспорта гражданина РФ в связи с достижением 20 или 45 лет, изменением персональных данных, порчей или утерей документа.', 5, '300 ₽ (замена) / 1 500 ₽ (утеря, порча)', '["Заявление установленного образца (форма № 1П)", "Две личные фотографии 35×45 мм", "Прежний паспорт (при наличии) или талон-уведомление об утере", "Свидетельства о браке / рождении (при смене данных)", "Квитанция об уплате государственной пошлины"]', 1),
('child_registration', 'Регистрация ребенка по месту жительства / пребывания', 'Регистрация ребенка', 'Постановка несовершеннолетнего гражданина до 14 лет на регистрационный учет по адресу регистрации одного из родителей или законных представителей.', 3, 'Бесплатно (госпошлина не взимается)', '["Свидетельство о рождении ребенка", "Паспорта обоих родителей (или единственного родителя)", "Документ, подтверждающий права законного представителя (при опеке)", "Письменное согласие второго родителя (при раздельном проживании)"]', 2),
('temporary_registration', 'Регистрация по месту пребывания (временная)', 'По месту пребывания', 'Оформление свидетельства о регистрации по месту пребывания на срок от 1 месяца до 5 лет без снятия с постоянного учета по месту жительства.', 3, 'Бесплатно (для граждан РФ)', '["Паспорт заявителя", "Заявление о регистрации по месту пребывания (форма № 1)", "Договор найма / заявление собственника жилого помещения", "Выписка из ЕГРН на жилое помещение (при отсутствии в базе)"]', 3),
('permanent_registration', 'Регистрация по месту жительства (постоянная)', 'По месту жительства', 'Постановка на постоянный регистрационный учет с проставлением отметки в паспорте гражданина РФ и автоматическим снятием с прежнего адреса.', 6, 'Бесплатно (для граждан РФ)', '["Паспорт гражданина РФ", "Заявление о регистрации по месту жительства (форма № 6)", "Документ, являющийся основанием для вселения (ЕГРН, ордер, договор)", "Паспорт и согласие собственника (если заявитель не собственник)"]', 4);

-- ---------- Сотрудники (демо-пароли: admin / admin123, inspector / migration2026) ----------
-- Сменить пароль: php scripts/set_password.php admin НовыйПароль
INSERT INTO admin_users (username, password_hash, full_name, role) VALUES
('admin', '$2y$10$sEtRM/ZZi9a3fs.zM96VyehTc0vuOQEO7EF30/C1IsW2RRqcTl.iO', 'Соколов Алексей Викторович', 'Начальник миграционного пункта'),
('inspector', '$2y$10$Z6WYL26K.AEhqLIXZU0NI.yLSCvKN6y0n1ygTM/f6gm4IolfAcWUK', 'Кузнецова Марина Сергеевна', 'Старший инспектор по вопросам миграции');

-- ---------- Фотоальбом «корочка» ----------
INSERT INTO gallery_photos (title, caption, image_url, stamp_code, sort_order, is_active) VALUES
('Зал приема и электронной очереди', 'Центральный зал обслуживания граждан: 12 окон приема, табло электронной очереди и зона заполнения бланков.', 'media/gallery-hall.jpg', 'МП-770-01', 1, 1),
('Кабина биометрической регистрации', 'Автоматизированный комплекс снятия биометрических параметров и цифрового фотографирования на паспорт.', 'media/gallery-biometric.jpg', 'МП-770-02', 2, 1),
('Оформление паспортных досье', 'Проверка подлинности сведений, сверка учетных карточек и формирование пакета документов на выдачу.', 'media/gallery-documents.jpg', 'МП-770-03', 3, 1),
('Окно выдачи готовых документов', 'Индивидуальная консультация инспектора и выдача готовых паспортов, вкладышей и свидетельств о регистрации.', 'media/gallery-window.jpg', 'МП-770-04', 4, 1);

-- ---------- Демо-заявления ----------
INSERT INTO applications (tracking_number, service_type, status, applicant_full_name, applicant_birth_date, applicant_phone, applicant_email, current_passport, address, details, admin_comment, created_at, updated_at) VALUES
('MP-2026-0001', 'passport_change_loss', 'ready_for_pickup', 'Иванов Дмитрий Николаевич', '1981-04-12', '+7 (916) 442-18-90', 'd.ivanov@example.ru', '4512 883920', 'г. Москва, ул. Тверская, д. 18, кв. 44', '{"reason": "Достижение возраста 45 лет", "previousPassportSeries": "4512", "previousPassportNumber": "883920", "lossCircumstances": "Плановая замена по возрасту"}', 'Паспорт изготовлен. Выдача в окне № 3 с 09:00 до 18:00.', UTC_TIMESTAMP() - INTERVAL 9 DAY, UTC_TIMESTAMP() - INTERVAL 7 DAY),
('MP-2026-0002', 'child_registration', 'in_review', 'Смирнова Елена Андреевна', '1994-09-23', '+7 (926) 715-03-41', 'smirnova.ea@example.ru', '4518 334102', 'г. Москва, пр-т Мира, д. 102, кв. 19', '{"childFullName": "Смирнов Артем Игоревич", "childBirthDate": "2026-01-15", "birthCertificateNumber": "IV-МЮ № 648219", "parentPassport": "4518 334102", "registrationAddress": "г. Москва, пр-т Мира, д. 102, кв. 19"}', 'Сверка сведений свидетельства о рождении с базой ЗАГС.', UTC_TIMESTAMP() - INTERVAL 7 DAY, UTC_TIMESTAMP() - INTERVAL 5 DAY),
('MP-2026-0003', 'temporary_registration', 'approved', 'Волков Павел Олегович', '1997-11-05', '+7 (903) 519-77-24', 'pavel.volkov@example.ru', '4017 912054', 'г. Санкт-Петербург, ул. Садовая, д. 24, кв. 8', '{"stayAddress": "г. Москва, ул. Профсоюзная, д. 56, кв. 112", "stayDuration": "12 месяцев", "ownerFullName": "Орлова Наталья Петровна", "purpose": "Служебная командировка / работа"}', 'Согласие собственника подтверждено. Свидетельство формируется.', UTC_TIMESTAMP() - INTERVAL 6 DAY, UTC_TIMESTAMP() - INTERVAL 4 DAY),
('MP-2026-0004', 'permanent_registration', 'new', 'Никитина Анна Владимировна', '1989-06-30', '+7 (985) 308-64-15', 'a.nikitina@example.ru', '4514 550918', 'г. Москва, Ленинский пр-т, д. 73, кв. 62', '{"newAddress": "г. Москва, ул. Академика Пилюгина, д. 14, корп. 2, кв. 88", "previousAddress": "г. Москва, Ленинский пр-т, д. 73, кв. 62", "ownershipBasis": "Собственность (договор купли-продажи)", "cadastralOrDocNumber": "77:06:0004012:4195"}', NULL, UTC_TIMESTAMP() - INTERVAL 3 DAY, UTC_TIMESTAMP() - INTERVAL 1 DAY),
('MP-2026-0005', 'passport_change_loss', 'in_review', 'Громов Сергей Анатольевич', '1990-02-17', '+7 (915) 890-12-33', 'gromov.sa@example.ru', '4510 742009', 'г. Москва, ул. Вавилова, д. 48, кв. 5', '{"reason": "Утеря паспорта", "previousPassportSeries": "4510", "previousPassportNumber": "742009", "lossCircumstances": "Утерян в общественном транспорте 14.03.2026, талон КУСП № 412"}', 'Запрошено подтверждение по базе утраченных документов.', UTC_TIMESTAMP() - INTERVAL 5 DAY, UTC_TIMESTAMP() - INTERVAL 3 DAY),
('MP-2026-0006', 'temporary_registration', 'rejected', 'Захаров Игорь Михайлович', '2001-08-19', '+7 (965) 211-49-07', 'i.zakharov@example.ru', '4521 109482', 'г. Тверь, ул. Советская, д. 11, кв. 3', '{"stayAddress": "г. Москва, ш. Энтузиастов, д. 31, кв. 14", "stayDuration": "6 месяцев", "ownerFullName": "Белов Константин Юрьевич", "purpose": "Обучение"}', 'Не указан корректный номер записи ЕГРН собственника помещения. Подайте заявление повторно с уточненными реквизитами.', UTC_TIMESTAMP() - INTERVAL 4 DAY, UTC_TIMESTAMP() - INTERVAL 2 DAY);

-- ---------- История статусов ----------
INSERT INTO application_history (application_id, old_status, new_status, comment, changed_by, created_at) VALUES
(1, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 9 DAY + INTERVAL 0 HOUR),
(1, 'new', 'in_review', 'Принято в работу инспектором', 'Кузнецова Марина Сергеевна', UTC_TIMESTAMP() - INTERVAL 9 DAY + INTERVAL 20 HOUR),
(1, 'in_review', 'ready_for_pickup', 'Паспорт изготовлен. Выдача в окне № 3 с 09:00 до 18:00.', 'Соколов Алексей Викторович', UTC_TIMESTAMP() - INTERVAL 9 DAY + INTERVAL 60 HOUR),
(2, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 7 DAY + INTERVAL 0 HOUR),
(2, 'new', 'in_review', 'Сверка сведений свидетельства о рождении с базой ЗАГС.', 'Кузнецова Марина Сергеевна', UTC_TIMESTAMP() - INTERVAL 7 DAY + INTERVAL 18 HOUR),
(3, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 6 DAY + INTERVAL 0 HOUR),
(3, 'new', 'approved', 'Согласие собственника подтверждено. Свидетельство формируется.', 'Соколов Алексей Викторович', UTC_TIMESTAMP() - INTERVAL 6 DAY + INTERVAL 30 HOUR),
(4, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 3 DAY + INTERVAL 0 HOUR),
(5, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 5 DAY + INTERVAL 0 HOUR),
(5, 'new', 'in_review', 'Запрошено подтверждение по базе утраченных документов.', 'Кузнецова Марина Сергеевна', UTC_TIMESTAMP() - INTERVAL 5 DAY + INTERVAL 10 HOUR),
(6, NULL, 'new', 'Заявление подано через электронный портал', 'Система', UTC_TIMESTAMP() - INTERVAL 4 DAY + INTERVAL 0 HOUR),
(6, 'new', 'rejected', 'Не указан корректный номер записи ЕГРН собственника помещения. Подайте заявление повторно с уточненными реквизитами.', 'Кузнецова Марина Сергеевна', UTC_TIMESTAMP() - INTERVAL 4 DAY + INTERVAL 12 HOUR);

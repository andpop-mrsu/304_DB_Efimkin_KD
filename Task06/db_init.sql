PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

DROP VIEW IF EXISTS v_master_salary;
DROP VIEW IF EXISTS v_visit_summary;
DROP VIEW IF EXISTS v_dismissed_masters;
DROP TABLE IF EXISTS payout_items;
DROP TABLE IF EXISTS payouts;
DROP TABLE IF EXISTS visit_services;
DROP TABLE IF EXISTS visits;
DROP TABLE IF EXISTS appointment_services;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS master_salary_rates;
DROP TABLE IF EXISTS master_schedules;
DROP TABLE IF EXISTS master_services;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS masters;
DROP TABLE IF EXISTS clients;

CREATE TABLE service_categories (
    id   INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0)
);

CREATE TABLE services (
    id            INTEGER PRIMARY KEY,
    name          TEXT    NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    category_id   INTEGER NOT NULL
                  REFERENCES service_categories (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    target_gender TEXT    NOT NULL DEFAULT 'all'
                  CHECK (target_gender IN ('male', 'female', 'all')),
    duration_min  INTEGER NOT NULL CHECK (duration_min BETWEEN 5 AND 600),
    price         NUMERIC NOT NULL DEFAULT 0 CHECK (price >= 0),
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))
);

CREATE TABLE clients (
    id         INTEGER PRIMARY KEY,
    last_name  TEXT NOT NULL CHECK (length(trim(last_name)) > 0),
    first_name TEXT NOT NULL CHECK (length(trim(first_name)) > 0),
    phone      TEXT NOT NULL UNIQUE CHECK (phone GLOB '+[0-9]*' AND length(phone) BETWEEN 6 AND 20),
    email      TEXT UNIQUE CHECK (email IS NULL OR email LIKE '%_@_%._%'),
    gender     TEXT NOT NULL CHECK (gender IN ('male', 'female')),
    birth_date TEXT CHECK (birth_date IS NULL OR
                           birth_date GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    notes      TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE masters (
    id             INTEGER PRIMARY KEY,
    last_name      TEXT NOT NULL CHECK (length(trim(last_name)) > 0),
    first_name     TEXT NOT NULL CHECK (length(trim(first_name)) > 0),
    middle_name    TEXT,
    phone          TEXT UNIQUE CHECK (phone IS NULL OR phone GLOB '+[0-9]*'),
    gender_scope   TEXT NOT NULL DEFAULT 'all'
                   CHECK (gender_scope IN ('male', 'female', 'all')),
    hire_date      TEXT NOT NULL DEFAULT (date('now'))
                   CHECK (hire_date GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    dismissal_date TEXT CHECK (dismissal_date GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    CHECK (dismissal_date IS NULL OR dismissal_date >= hire_date)
);

CREATE VIEW v_dismissed_masters AS
    SELECT * FROM masters WHERE dismissal_date IS NOT NULL;

CREATE TABLE master_schedules (
    id          INTEGER PRIMARY KEY,
    master_id   INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE CASCADE,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    start_time  TEXT    NOT NULL DEFAULT '09:00'
                CHECK (start_time GLOB '[0-2][0-9]:[0-5][0-9]'),
    end_time    TEXT    NOT NULL DEFAULT '18:00'
                CHECK (end_time GLOB '[0-2][0-9]:[0-5][0-9]'),
    is_working  INTEGER NOT NULL DEFAULT 1 CHECK (is_working IN (0, 1)),
    UNIQUE (master_id, day_of_week),
    CHECK (end_time > start_time)
);

CREATE TABLE master_services (
    master_id  INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE CASCADE,
    service_id INTEGER NOT NULL REFERENCES services (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    PRIMARY KEY (master_id, service_id)
);

CREATE TABLE master_salary_rates (
    master_id     INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE CASCADE,
    effective_from TEXT NOT NULL
                   CHECK (effective_from GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    salary_percent NUMERIC NOT NULL DEFAULT 30 CHECK (salary_percent BETWEEN 0 AND 100),
    PRIMARY KEY (master_id, effective_from)
);

CREATE TABLE appointments (
    id           INTEGER PRIMARY KEY,
    client_id    INTEGER NOT NULL REFERENCES clients (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    master_id    INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    start_at     TEXT NOT NULL
                 CHECK (start_at GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9] [0-9][0-9]:[0-9][0-9]'),
    duration_min INTEGER NOT NULL DEFAULT 0 CHECK (duration_min >= 0),
    status       TEXT NOT NULL DEFAULT 'planned'
                 CHECK (status IN ('planned', 'confirmed', 'done', 'cancelled', 'no_show')),
    comment      TEXT,
    created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL
                   REFERENCES appointments (id) ON UPDATE CASCADE ON DELETE CASCADE,
    service_id     INTEGER NOT NULL
                   REFERENCES services (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    PRIMARY KEY (appointment_id, service_id)
);

CREATE TABLE visits (
    id             INTEGER PRIMARY KEY,
    client_id      INTEGER NOT NULL REFERENCES clients (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    master_id      INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    appointment_id INTEGER REFERENCES appointments (id) ON UPDATE CASCADE ON DELETE SET NULL,
    visited_at     TEXT NOT NULL
                   CHECK (visited_at GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9] [0-9][0-9]:[0-9][0-9]'),
    total_amount   NUMERIC NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    comment        TEXT
);

CREATE TABLE visit_services (
    visit_id     INTEGER NOT NULL REFERENCES visits (id) ON UPDATE CASCADE ON DELETE CASCADE,
    service_id   INTEGER NOT NULL REFERENCES services (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    qty          INTEGER NOT NULL DEFAULT 1 CHECK (qty > 0),
    price        NUMERIC NOT NULL CHECK (price >= 0),
    duration_min INTEGER NOT NULL CHECK (duration_min > 0),
    PRIMARY KEY (visit_id, service_id)
);

CREATE TABLE payouts (
    id             INTEGER PRIMARY KEY,
    master_id      INTEGER NOT NULL REFERENCES masters (id) ON UPDATE CASCADE ON DELETE CASCADE,
    period_from    TEXT NOT NULL CHECK (period_from GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    period_to      TEXT NOT NULL CHECK (period_to GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    revenue        NUMERIC NOT NULL DEFAULT 0 CHECK (revenue >= 0),
    salary_percent NUMERIC NOT NULL CHECK (salary_percent BETWEEN 0 AND 100),
    salary_amount  NUMERIC NOT NULL CHECK (salary_amount >= 0),
    paid_at        TEXT NOT NULL DEFAULT (datetime('now')),
    CHECK (period_to >= period_from)
);

CREATE TABLE payout_items (
    payout_id INTEGER NOT NULL REFERENCES payouts (id) ON UPDATE CASCADE ON DELETE CASCADE,
    visit_id  INTEGER NOT NULL REFERENCES visits (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    amount    NUMERIC NOT NULL CHECK (amount >= 0),
    PRIMARY KEY (payout_id, visit_id)
);

CREATE INDEX idx_clients_last_name   ON clients (last_name);
CREATE INDEX idx_masters_last_name   ON masters (last_name);
CREATE INDEX idx_masters_dismissal   ON masters (dismissal_date);
CREATE INDEX idx_appointments_master ON appointments (master_id, start_at);
CREATE INDEX idx_appointments_client ON appointments (client_id, start_at);
CREATE INDEX idx_visits_master_date  ON visits (master_id, visited_at);
CREATE INDEX idx_visits_client_date  ON visits (client_id, visited_at);
CREATE INDEX idx_visits_date         ON visits (visited_at);
CREATE INDEX idx_visit_services_serv ON visit_services (service_id);

CREATE TRIGGER trg_appointments_master_active
BEFORE INSERT ON appointments
FOR EACH ROW
WHEN (SELECT dismissal_date FROM masters WHERE id = NEW.master_id) IS NOT NULL
BEGIN
    SELECT RAISE(ABORT, 'master dismissed');
END;

CREATE TRIGGER trg_appointments_master_active_upd
BEFORE UPDATE OF master_id ON appointments
FOR EACH ROW
WHEN (SELECT dismissal_date FROM masters WHERE id = NEW.master_id) IS NOT NULL
BEGIN
    SELECT RAISE(ABORT, 'master dismissed');
END;

CREATE TRIGGER trg_appointments_gender_scope
BEFORE INSERT ON appointments
FOR EACH ROW
WHEN NEW.status IN ('planned', 'confirmed', 'done')
 AND (SELECT gender_scope FROM masters WHERE id = NEW.master_id)
     NOT IN ('all', (SELECT gender FROM clients WHERE id = NEW.client_id))
BEGIN
    SELECT RAISE(ABORT, 'gender does not match master specialization');
END;

CREATE TRIGGER trg_visits_gender_scope
BEFORE INSERT ON visits
FOR EACH ROW
WHEN (SELECT gender_scope FROM masters WHERE id = NEW.master_id)
     NOT IN ('all', (SELECT gender FROM clients WHERE id = NEW.client_id))
BEGIN
    SELECT RAISE(ABORT, 'gender does not match master specialization');
END;

CREATE TRIGGER trg_visits_master_service
BEFORE INSERT ON visit_services
FOR EACH ROW
WHEN NOT EXISTS (SELECT 1
                   FROM visits v
                   JOIN master_services ms ON ms.master_id = v.master_id
                  WHERE v.id = NEW.visit_id AND ms.service_id = NEW.service_id)
BEGIN
    SELECT RAISE(ABORT, 'master does not provide this service');
END;

CREATE VIEW v_master_salary AS
    SELECT v.master_id,
           date(v.visited_at) AS work_date,
           v.id               AS visit_id,
           v.total_amount,
           (SELECT r.salary_percent
              FROM master_salary_rates r
             WHERE r.master_id = v.master_id
               AND r.effective_from <= date(v.visited_at)
             ORDER BY r.effective_from DESC
             LIMIT 1) AS salary_percent,
           ROUND(v.total_amount *
                 (SELECT r.salary_percent
                    FROM master_salary_rates r
                   WHERE r.master_id = v.master_id
                     AND r.effective_from <= date(v.visited_at)
                   ORDER BY r.effective_from DESC
                   LIMIT 1) / 100.0, 2) AS salary_amount
      FROM visits v;

CREATE VIEW v_visit_summary AS
    SELECT v.id                            AS visit_id,
           v.visited_at,
           m.id                            AS master_id,
           m.last_name || ' ' || m.first_name AS master_name,
           m.dismissal_date,
           c.id                            AS client_id,
           c.last_name || ' ' || c.first_name AS client_name,
           c.gender                        AS client_gender,
           COUNT(vs.service_id)            AS services_count,
           SUM(vs.qty * vs.price)          AS calc_amount
      FROM visits v
      JOIN masters m ON m.id = v.master_id
      JOIN clients c ON c.id = v.client_id
      LEFT JOIN visit_services vs ON vs.visit_id = v.id
     GROUP BY v.id;

INSERT INTO service_categories (id, name) VALUES
    (1, 'Стрижка'),
    (2, 'Окрашивание'),
    (3, 'Борода и бритьё'),
    (4, 'Уход за волосами');

INSERT INTO services (id, name, category_id, target_gender, duration_min, price) VALUES
    (1,  'Мужская стрижка',                  1, 'male',   40,  800),
    (2,  'Мужская стрижка машинкой',         1, 'male',   20,  500),
    (3,  'Стрижка ножницами и машинкой',     1, 'male',   45, 1000),
    (4,  'Женская стрижка',                  1, 'female', 60, 1200),
    (5,  'Женская модельная стрижка',        1, 'female', 90, 1800),
    (6,  'Детская стрижка',                  1, 'all',    30,  600),
    (7,  'Окрашивание корней',               2, 'female', 60, 1500),
    (8,  'Окрашивание в один тон',           2, 'female', 120, 2800),
    (9,  'Мелирование',                      2, 'female', 150, 3500),
    (10, 'Окрашивание бороды',               3, 'male',   45,  700),
    (11, 'Моделирование бороды',             3, 'male',   30,  600),
    (12, 'Бритьё опасной бритвой',           3, 'male',   25,  500),
    (13, 'Укладка волос',                    4, 'female', 40,  900),
    (14, 'Ламинирование волос',              4, 'all',    90, 2500),
    (15, 'SPA-уход за волосами',             4, 'all',    60, 1400);

INSERT INTO clients (id, last_name, first_name, phone, email, gender, birth_date, notes) VALUES
    (1, 'Иванов',    'Алексей',   '+79101110001', 'ivanov@mail.ru',  'male',   '1988-04-12', NULL),
    (2, 'Петров',    'Сергей',    '+79101110002', NULL,              'male',   '1992-11-03', 'Не любит машинку'),
    (3, 'Сидорова',  'Анна',      '+79101110003', 'sidorova@ya.ru',  'female', '1995-02-27', NULL),
    (4, 'Кузнецова', 'Мария',     '+79101110004', NULL,              'female', '1983-07-19', 'Аллергия на аммиак'),
    (5, 'Смирнов',   'Дмитрий',   '+79101110005', NULL,              'male',   '1979-01-30', NULL),
    (6, 'Волкова',   'Екатерина', '+79101110006', 'volkova@mail.ru', 'female', '1998-09-15', NULL),
    (7, 'Козлов',    'Николай',   '+79101110007', NULL,              'male',   '2000-05-08', 'Постоянный клиент'),
    (8, 'Морозова',  'Ольга',     '+79101110008', NULL,              'female', '1990-12-24', NULL);

INSERT INTO masters (id, last_name, first_name, middle_name, phone, gender_scope, hire_date, dismissal_date) VALUES
    (1, 'Орлова',  'Наталья', 'Петровна',   '+79202220001', 'female', '2018-03-01', NULL),
    (2, 'Ганиев',  'Рустам',  'Ильдарович', '+79202220002', 'male',   '2019-06-17', NULL),
    (3, 'Белова',  'Ирина',   'Сергеевна',  '+79202220003', 'all',    '2016-09-05', NULL),
    (4, 'Крылов',  'Михаил',  'Андреевич',  '+79202220004', 'male',   '2017-01-10', '2024-06-30'),
    (5, 'Зайцева', 'Тамара',  'Васильевна', '+79202220005', 'female', '2015-04-20', '2023-12-31');

INSERT INTO master_schedules (master_id, day_of_week, start_time, end_time, is_working) VALUES
    (1, 1, '10:00', '19:00', 1), (1, 2, '10:00', '19:00', 1), (1, 3, '10:00', '19:00', 1),
    (1, 4, '10:00', '19:00', 1), (1, 5, '10:00', '19:00', 1), (1, 6, '09:00', '14:00', 1),
    (1, 7, '09:00', '14:00', 0),
    (2, 2, '09:00', '18:00', 1), (2, 3, '09:00', '18:00', 1), (2, 4, '09:00', '18:00', 1),
    (2, 5, '09:00', '18:00', 1), (2, 6, '09:00', '18:00', 1),
    (3, 1, '12:00', '21:00', 1), (3, 3, '12:00', '21:00', 1), (3, 5, '12:00', '21:00', 1),
    (3, 6, '10:00', '18:00', 1),
    (4, 1, '09:00', '17:00', 1), (4, 2, '09:00', '17:00', 1), (4, 4, '09:00', '17:00', 1),
    (5, 3, '10:00', '18:00', 1), (5, 5, '10:00', '18:00', 1);

INSERT INTO master_services (master_id, service_id) VALUES
    (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 13), (1, 14), (1, 15),
    (2, 1), (2, 2), (2, 3), (2, 6), (2, 10), (2, 11), (2, 12),
    (3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 13), (3, 14), (3, 15),
    (4, 1), (4, 2), (4, 10), (4, 11), (4, 12),
    (5, 4), (5, 5), (5, 7), (5, 8), (5, 13);

INSERT INTO master_salary_rates (master_id, effective_from, salary_percent) VALUES
    (1, '2018-03-01', 30), (1, '2024-01-01', 35),
    (2, '2019-06-17', 25), (2, '2024-01-01', 28),
    (3, '2016-09-05', 35), (3, '2023-01-01', 40),
    (4, '2017-01-10', 25),
    (5, '2015-04-20', 30);

INSERT INTO appointments (id, client_id, master_id, start_at, duration_min, status, comment) VALUES
    (1, 1, 2, '2025-02-10 09:00',  45, 'done',      NULL),
    (2, 3, 1, '2025-02-10 10:00', 120, 'done',      'Окрашивание в один тон'),
    (3, 5, 2, '2025-02-11 11:00',  30, 'done',      NULL),
    (4, 4, 1, '2025-02-11 12:00',  60, 'done',      NULL),
    (5, 6, 3, '2025-02-12 12:00',  60, 'done',      NULL),
    (6, 7, 2, '2025-02-12 10:00',  20, 'done',      NULL),
    (7, 2, 3, '2025-02-13 12:00',  90, 'done',      NULL),
    (8, 8, 1, '2025-02-14 13:00',  40, 'planned',   'Укладка на праздник'),
    (9, 6, 3, '2025-02-17 12:00',  60, 'confirmed', 'Повторный визит'),
    (10, 1, 2, '2025-02-18 09:00', 40, 'planned',   NULL);

INSERT INTO appointment_services (appointment_id, service_id) VALUES
    (1, 3), (2, 8), (3, 11), (4, 4), (5, 4), (6, 2), (7, 5), (8, 13), (9, 4), (10, 1);

INSERT INTO visits (id, client_id, master_id, appointment_id, visited_at, total_amount, comment) VALUES
    (1,  1, 2, 1,    '2025-02-10 09:00', 1000, NULL),
    (2,  3, 1, 2,    '2025-02-10 10:00', 2800, NULL),
    (3,  5, 2, 3,    '2025-02-11 11:00',  600, NULL),
    (4,  4, 1, 4,    '2025-02-11 12:00', 1200, NULL),
    (5,  6, 3, 5,    '2025-02-12 12:00', 1200, NULL),
    (6,  7, 2, 6,    '2025-02-12 10:00',  500, NULL),
    (7,  2, 3, 7,    '2025-02-13 12:00', 1800, 'Модельная стрижка'),
    (8,  3, 3, NULL, '2025-02-14 15:00', 2400, 'Без предварительной записи'),
    (9,  1, 4, NULL, '2024-05-15 10:00',  800, NULL),
    (10, 5, 4, NULL, '2024-06-20 11:00', 1100, NULL),
    (11, 4, 5, NULL, '2023-11-10 14:00', 2800, NULL);

INSERT INTO visit_services (visit_id, service_id, qty, price, duration_min) VALUES
    (1, 3, 1, 1000, 45),
    (2, 8, 1, 2800, 120),
    (3, 11, 1, 600, 30),
    (4, 4, 1, 1200, 60),
    (5, 4, 1, 1200, 60),
    (6, 2, 1, 500, 20),
    (7, 5, 1, 1800, 90),
    (8, 4, 1, 1200, 60),
    (8, 7, 1, 1200, 60),
    (9, 1, 1, 800, 40),
    (10, 1, 1, 800, 40),
    (10, 11, 1, 300, 30),
    (11, 8, 1, 2800, 120);

INSERT INTO payouts (id, master_id, period_from, period_to, revenue, salary_percent, salary_amount) VALUES
    (1, 2, '2025-02-01', '2025-02-28', 2100, 28, 588);

INSERT INTO payout_items (payout_id, visit_id, amount) VALUES
    (1, 1, 280),
    (1, 3, 168),
    (1, 6, 140);

COMMIT;

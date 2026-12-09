PRAGMA foreign_keys = ON;
BEGIN;

DROP TABLE IF EXISTS completed_works;
DROP TABLE IF EXISTS appointment_services;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS work_schedule;
DROP TABLE IF EXISTS master_services;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS masters;

CREATE TABLE masters (
    id INTEGER PRIMARY KEY,
    last_name TEXT NOT NULL CHECK (trim(last_name) <> ''),
    first_name TEXT NOT NULL CHECK (trim(first_name) <> ''),
    middle_name TEXT NOT NULL DEFAULT '',
    commission_percent INTEGER NOT NULL CHECK (commission_percent BETWEEN 0 AND 100),
    hired_on TEXT NOT NULL DEFAULT (date('now', 'localtime'))
        CHECK (date(hired_on, '+0 days') IS hired_on),
    dismissed_on TEXT
        CHECK (date(dismissed_on, '+0 days') IS dismissed_on AND dismissed_on >= hired_on)
) STRICT;

CREATE TABLE services (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (trim(name) <> ''),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 1 AND 1440),
    price_kopecks INTEGER NOT NULL CHECK (price_kopecks >= 0)
) STRICT;

CREATE TABLE master_services (
    master_id INTEGER NOT NULL REFERENCES masters(id),
    service_id INTEGER NOT NULL REFERENCES services(id),
    PRIMARY KEY (master_id, service_id)
) WITHOUT ROWID, STRICT;

-- День ISO: понедельник = 1. Время хранится в минутах от начала суток.
CREATE TABLE work_schedule (
    id INTEGER PRIMARY KEY,
    master_id INTEGER NOT NULL REFERENCES masters(id),
    weekday INTEGER NOT NULL CHECK (weekday BETWEEN 1 AND 7),
    starts_minute INTEGER NOT NULL CHECK (starts_minute BETWEEN 0 AND 1439),
    ends_minute INTEGER NOT NULL CHECK (ends_minute > starts_minute AND ends_minute <= 1440),
    UNIQUE (master_id, weekday, starts_minute)
) STRICT;

CREATE TABLE appointments (
    id INTEGER PRIMARY KEY,
    master_id INTEGER NOT NULL REFERENCES masters(id),
    customer_name TEXT NOT NULL CHECK (trim(customer_name) <> ''),
    customer_phone TEXT NOT NULL CHECK (trim(customer_phone) <> ''),
    starts_at TEXT NOT NULL CHECK (strftime('%Y-%m-%d %H:%M', starts_at, '+0 seconds') IS starts_at),
    ends_at TEXT NOT NULL CHECK (strftime('%Y-%m-%d %H:%M', ends_at, '+0 seconds') IS ends_at
        AND ends_at > starts_at),
    status TEXT NOT NULL DEFAULT 'booked' CHECK (status IN ('booked', 'completed', 'cancelled')),
    UNIQUE (id, master_id)
) STRICT;

-- Продолжительность и цена фиксируются при записи.
CREATE TABLE appointment_services (
    appointment_id INTEGER NOT NULL REFERENCES appointments(id) ON DELETE CASCADE,
    service_id INTEGER NOT NULL REFERENCES services(id),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 1 AND 1440),
    price_kopecks INTEGER NOT NULL CHECK (price_kopecks >= 0),
    PRIMARY KEY (appointment_id, service_id)
) WITHOUT ROWID, STRICT;

-- Для расчёта зарплаты сохраняются фактическая цена и процент на момент работы.
CREATE TABLE completed_works (
    id INTEGER PRIMARY KEY,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    appointment_id INTEGER,
    performed_at TEXT NOT NULL
        CHECK (strftime('%Y-%m-%d %H:%M', performed_at, '+0 seconds') IS performed_at),
    price_kopecks INTEGER NOT NULL CHECK (price_kopecks >= 0),
    commission_percent INTEGER NOT NULL CHECK (commission_percent BETWEEN 0 AND 100),
    FOREIGN KEY (master_id, service_id) REFERENCES master_services(master_id, service_id),
    FOREIGN KEY (appointment_id, master_id) REFERENCES appointments(id, master_id),
    FOREIGN KEY (appointment_id, service_id) REFERENCES appointment_services(appointment_id, service_id)
) STRICT;

CREATE INDEX master_services_by_service ON master_services(service_id, master_id);
CREATE INDEX appointments_by_master_time ON appointments(master_id, starts_at, ends_at);
CREATE INDEX completed_works_by_master_time ON completed_works(master_id, performed_at);
CREATE INDEX completed_works_by_time ON completed_works(performed_at);

INSERT INTO masters (id, last_name, first_name, middle_name, commission_percent, hired_on, dismissed_on)
VALUES (1, 'Антонов', 'Илья', 'Сергеевич', 35, '2025-02-10', NULL),
       (2, 'Волкова', 'Мария', 'Андреевна', 40, '2025-04-15', NULL),
       (3, 'Романов', 'Павел', 'Олегович', 30, '2025-01-20', '2025-11-28');

INSERT INTO services (id, name, duration_minutes, price_kopecks)
VALUES (1, 'Диагностика автомобиля', 45, 180000),
       (2, 'Замена моторного масла', 30, 140000),
       (3, 'Замена тормозных колодок', 60, 320000),
       (4, 'Шиномонтаж', 60, 290000);

INSERT INTO master_services (master_id, service_id)
VALUES (1, 1), (1, 2), (1, 3), (2, 1), (2, 2), (2, 4), (3, 2), (3, 4);

INSERT INTO work_schedule (master_id, weekday, starts_minute, ends_minute)
VALUES (1, 1, 540, 780), (1, 1, 840, 1080), (1, 2, 540, 1080),
       (1, 3, 540, 1080), (1, 5, 600, 1080), (1, 6, 600, 900),
       (2, 1, 600, 1140), (2, 2, 600, 1140), (2, 4, 600, 1140),
       (2, 5, 600, 1140), (2, 6, 540, 900);

INSERT INTO appointments (id, master_id, customer_name, customer_phone, starts_at, ends_at, status)
VALUES (1, 1, 'Алексей Белов', '+79000000001', '2025-10-13 09:00', '2025-10-13 10:15', 'completed'),
       (2, 2, 'Ирина Морозова', '+79000000002', '2025-10-16 11:00', '2025-10-16 12:00', 'completed'),
       (3, 1, 'Олег Тихонов', '+79000000003', date('now', 'localtime', 'weekday 1', '+7 days') || ' 10:00',
        date('now', 'localtime', 'weekday 1', '+7 days') || ' 11:00', 'booked');

INSERT INTO appointment_services (appointment_id, service_id, duration_minutes, price_kopecks)
VALUES (1, 1, 45, 180000), (1, 2, 30, 140000), (2, 4, 60, 290000), (3, 3, 60, 320000);

INSERT INTO completed_works (master_id, service_id, appointment_id, performed_at, price_kopecks, commission_percent)
VALUES (1, 1, 1, '2025-10-13 09:45', 180000, 35),
       (1, 2, 1, '2025-10-13 10:15', 140000, 35),
       (1, 3, NULL, '2025-10-15 13:15', 320000, 35),
       (2, 4, 2, '2025-10-16 12:00', 290000, 40),
       (2, 1, NULL, '2025-10-17 10:45', 180000, 40),
       (3, 2, NULL, '2025-11-24 15:30', 140000, 30),
       (3, 4, NULL, '2025-11-26 16:00', 290000, 30);

COMMIT;

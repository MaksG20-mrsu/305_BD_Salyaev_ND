PRAGMA foreign_keys = ON;
BEGIN;

INSERT INTO users (first_name, last_name, email, gender)
VALUES
    ('Виталий', 'Осипов', 'v.osipov@example.test', 'male'),
    ('Дмитрий', 'Пасагин', 'd.pasagin@example.test', 'male'),
    ('Никита', 'Саляев', 'n.salyaev@example.test', 'male'),
    ('Максим', 'Сандин', 'm.sandin@example.test', 'male'),
    ('Данил', 'Снегирев', 'd.snegirev@example.test', 'male');

-- movie_genres хранится без ROWID, поэтому привязка жанра сохраняет ROWID фильма.
INSERT INTO movies (title, year) VALUES ('Дюна: Часть вторая', 2024);
INSERT INTO movie_genres (movie_id, genre_id)
SELECT last_insert_rowid(), id FROM genres WHERE name = 'Sci-Fi';
INSERT INTO ratings (movie_id, user_id, rating)
SELECT last_insert_rowid(), id, 4.5 FROM users WHERE email = 'n.salyaev@example.test';

INSERT INTO movies (title, year) VALUES ('Кот в сапогах: Последнее желание', 2022);
INSERT INTO movie_genres (movie_id, genre_id)
SELECT last_insert_rowid(), id FROM genres WHERE name = 'Animation';
INSERT INTO ratings (movie_id, user_id, rating)
SELECT last_insert_rowid(), id, 4.0 FROM users WHERE email = 'n.salyaev@example.test';

INSERT INTO movies (title, year) VALUES ('Оппенгеймер', 2023);
INSERT INTO movie_genres (movie_id, genre_id)
SELECT last_insert_rowid(), id FROM genres WHERE name = 'Drama';
INSERT INTO ratings (movie_id, user_id, rating)
SELECT last_insert_rowid(), id, 5.0 FROM users WHERE email = 'n.salyaev@example.test';

COMMIT;

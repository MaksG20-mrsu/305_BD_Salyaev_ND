#!/bin/bash
# Git for Windows can check out this file with CRLF line endings.
if [[ -z ${BASH_EXECUTION_STRING:-} ]] && grep -q $'\r' "$0"; then exec bash -c "$(tr -d '\r' < "$0")" "$0"; fi #

set -e
cd -- "$(dirname -- "$0")"

if command -v chcp.com >/dev/null 2>&1; then
    chcp.com 65001 >/dev/null
fi

database=movies_rating.db
sqlite3 -batch -bail "$database" < db_init.sql

query() {
    echo "$1"
    echo "--------------------------------------------------"
    sqlite3 -batch -bail -box -echo "$database" <<< "$2"
    echo ""
}

query "1. Первые 100 пар пользователей, оценивших один и тот же фильм." '
WITH reviewers AS (
    SELECT DISTINCT movie_id, user_id FROM ratings
)
SELECT first_user.name AS user1, second_user.name AS user2, movies.title
FROM reviewers AS first_rating
JOIN reviewers AS second_rating ON second_rating.movie_id = first_rating.movie_id
                               AND first_rating.user_id < second_rating.user_id
JOIN users AS first_user ON first_user.id = first_rating.user_id
JOIN users AS second_user ON second_user.id = second_rating.user_id
JOIN movies ON movies.id = first_rating.movie_id
ORDER BY movies.title, movies.id, first_rating.user_id, second_rating.user_id
LIMIT 100;'

query "2. Десять самых свежих оценок от разных пользователей." "
WITH recent AS (
    SELECT movie_id, user_id, rating, timestamp, id,
           ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY timestamp DESC, id DESC) AS position
    FROM ratings
)
SELECT movies.title, users.name, recent.rating,
       date(recent.timestamp, 'unixepoch') AS rating_date
FROM recent
JOIN movies ON movies.id = recent.movie_id
JOIN users ON users.id = recent.user_id
WHERE recent.position = 1
ORDER BY recent.timestamp DESC, recent.id DESC
LIMIT 10;"

query "3. Фильмы с максимальным и минимальным средним рейтингом." "
WITH averages AS (
    SELECT movie_id, AVG(rating) AS average_rating FROM ratings GROUP BY movie_id
), extremes AS (
    SELECT MIN(average_rating) AS lowest, MAX(average_rating) AS highest FROM averages
)
SELECT movies.title, movies.year, averages.average_rating,
       CASE WHEN averages.average_rating = extremes.highest THEN 'Да' ELSE 'Нет' END AS [Рекомендуем]
FROM averages
JOIN movies ON movies.id = averages.movie_id
CROSS JOIN extremes
WHERE averages.average_rating IN (extremes.lowest, extremes.highest)
ORDER BY movies.year, movies.title, movies.id;"

query "4. Количество оценок и средняя оценка от женщин за 2010–2012 годы." "
SELECT COUNT(*) AS rating_count, AVG(ratings.rating) AS average_rating
FROM ratings
JOIN users ON users.id = ratings.user_id
WHERE users.gender = 'female'
  AND ratings.timestamp >= unixepoch('2010-01-01')
  AND ratings.timestamp < unixepoch('2013-01-01');"

query "5. Первые 20 фильмов по году и названию с местом в рейтинге." '
WITH averages AS (
    SELECT movie_id, AVG(rating) AS average_rating FROM ratings GROUP BY movie_id
), ranked AS (
    SELECT movie_id, average_rating, RANK() OVER (ORDER BY average_rating DESC) AS place
    FROM averages
)
SELECT movies.title, movies.year, ranked.average_rating, ranked.place
FROM movies
LEFT JOIN ranked ON ranked.movie_id = movies.id
ORDER BY movies.year, movies.title, movies.id
LIMIT 20;'

query "6. Десять последних зарегистрированных пользователей." "
SELECT CASE WHEN instr(name, ' ') = 0 THEN name
            ELSE substr(name, instr(name, ' ') + 1) || ' ' || substr(name, 1, instr(name, ' ') - 1)
       END || '|' || register_date AS [Фамилия Имя|Дата регистрации]
FROM users
ORDER BY register_date DESC, id DESC
LIMIT 10;"

query "7. Таблица умножения для чисел от 1 до 10." "
WITH RECURSIVE numbers(n) AS (
    VALUES (1)
    UNION ALL
    SELECT n + 1 FROM numbers WHERE n < 10
)
SELECT a.n || 'x' || b.n || '=' || (a.n * b.n) AS multiplication
FROM numbers AS a
CROSS JOIN numbers AS b
ORDER BY a.n, b.n;"

query "8. Уникальные жанры фильмов." "
WITH RECURSIVE parts(genre, rest) AS (
    SELECT '', genres || '|' FROM movies WHERE genres IS NOT NULL
    UNION ALL
    SELECT trim(substr(rest, 1, instr(rest, '|') - 1)), substr(rest, instr(rest, '|') + 1)
    FROM parts
    WHERE rest <> ''
)
SELECT DISTINCT genre
FROM parts
WHERE genre NOT IN ('', '(no genres listed)')
ORDER BY genre;"

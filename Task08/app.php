<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Moscow');

const WEEKDAYS = [
    1 => 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье',
];

function connect(): PDO
{
    $db = new PDO('sqlite:' . __DIR__ . '/data/service_station.db');
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
    return $db;
}

function statement(PDO $db, string $sql, array $parameters = []): PDOStatement
{
    $query = $db->prepare($sql);
    $query->execute($parameters);
    return $query;
}

function save(PDO $db, callable $action): void
{
    $db->exec('BEGIN IMMEDIATE');
    try {
        $action();
        $db->exec('COMMIT');
    } catch (Throwable $exception) {
        $db->exec('ROLLBACK');
        throw $exception;
    }
}

function h(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function integer(mixed $value, int $min = 1, int $max = PHP_INT_MAX): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $number === false ? null : $number;
}

function textFits(string $value, int $min, int $max): bool
{
    return preg_match('/^[^\p{C}]{' . $min . ',' . $max . '}$/uD', $value) === 1;
}

function dayFrom(string $value): ?DateTimeImmutable
{
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return null;
    }
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $day && $day->format('Y-m-d') === $value ? $day : null;
}

function minutesFrom(string $time): ?int
{
    if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/D', $time, $parts)) {
        return null;
    }
    return (int) $parts[1] * 60 + (int) $parts[2];
}

function redirectSaved(string $page): never
{
    header('Location: ' . $page . '?saved=1', true, 303);
    exit;
}

function catalog(PDO $db): array
{
    return $db->query(
        'SELECT id, name, duration_minutes, price_kopecks FROM services ORDER BY name, id'
    )->fetchAll(PDO::FETCH_UNIQUE);
}

function availableMasters(PDO $db, DateTimeImmutable $day, ?int $serviceId = null): array
{
    $serviceFilter = $serviceId === null ? '' :
        'AND EXISTS (SELECT 1 FROM master_services AS ms WHERE ms.master_id = m.id AND ms.service_id = :service)';
    $parameters = ['day' => $day->format('Y-m-d')];
    if ($serviceId !== null) {
        $parameters['service'] = $serviceId;
    }

    return statement($db,
        "SELECT m.id, trim(m.last_name || ' ' || m.first_name || ' ' || m.middle_name) AS full_name
         FROM masters AS m
         WHERE m.hired_on <= :day AND (m.dismissed_on IS NULL OR :day < m.dismissed_on)
         $serviceFilter
         ORDER BY m.last_name, m.first_name, m.id", $parameters)->fetchAll(PDO::FETCH_KEY_PAIR);
}

function availableSlots(PDO $db, int $masterId, DateTimeImmutable $day, int $duration): array
{
    $shifts = statement($db,
        'SELECT starts_minute, ends_minute FROM work_schedule
         WHERE master_id = :master AND weekday = :weekday ORDER BY starts_minute',
        ['master' => $masterId, 'weekday' => $day->format('N')])->fetchAll();
    $bookings = statement($db,
        "SELECT starts_at, ends_at FROM appointments
         WHERE master_id = :master AND status <> 'cancelled'
           AND starts_at < :next_day AND ends_at > :day ORDER BY starts_at",
        ['master' => $masterId, 'day' => $day->format('Y-m-d H:i'),
         'next_day' => $day->modify('+1 day')->format('Y-m-d H:i')])->fetchAll();

    $slots = [];
    $now = new DateTimeImmutable();
    foreach ($shifts as $shift) {
        for ($minute = $shift['starts_minute']; $minute + $duration <= $shift['ends_minute']; $minute += 15) {
            $start = $day->modify("+$minute minutes");
            if ($start <= $now) {
                continue;
            }
            $startStamp = $start->format('Y-m-d H:i');
            $endStamp = $start->modify("+$duration minutes")->format('Y-m-d H:i');
            foreach ($bookings as $booking) {
                if ($booking['starts_at'] < $endStamp && $booking['ends_at'] > $startStamp) {
                    continue 2;
                }
            }
            $slots[$start->format('H:i')] = $endStamp;
        }
    }
    return $slots;
}

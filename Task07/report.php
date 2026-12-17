<?php
declare(strict_types=1);

function connect(): PDO
{
    $db = new PDO('sqlite:' . __DIR__ . '/data/service_station.db');
    $db->exec('PRAGMA query_only = ON');
    return $db;
}

function masters(PDO $db): array
{
    return $db->query(
        'SELECT id, trim(last_name || \' \' || first_name || \' \' || middle_name) AS full_name
         FROM masters
         ORDER BY last_name COLLATE NOCASE, first_name COLLATE NOCASE, id'
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}

function readMasterId(mixed $value, array $masters): ?int
{
    if (is_string($value)) {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false && array_key_exists($id, $masters)) {
            return $id;
        }
    }

    throw new InvalidArgumentException('Выберите номер мастера из списка.');
}

function completedServices(PDO $db, ?int $masterId): array
{
    $query = $db->prepare(
        "SELECT m.id AS master_id,
                trim(m.last_name || ' ' || m.first_name || ' ' || m.middle_name) AS full_name,
                date(w.performed_at) AS work_date, s.name AS service, w.price_kopecks
         FROM completed_works AS w
         JOIN masters AS m ON m.id = w.master_id
         JOIN services AS s ON s.id = w.service_id
         WHERE (:master_id IS NULL OR w.master_id = :master_id)
         ORDER BY m.last_name COLLATE NOCASE, w.performed_at, m.first_name COLLATE NOCASE, w.id"
    );
    $query->bindValue(':master_id', $masterId, $masterId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function servicePrice(int $kopecks): string
{
    return number_format($kopecks / 100, 2, ',', ' ');
}

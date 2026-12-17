<?php
declare(strict_types=1);

require dirname(__DIR__) . '/report.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$db = connect();
$masters = masters($db);
$masterId = null;
$error = null;
try {
    $masterId = readMasterId($_GET['master_id'] ?? '', $masters);
} catch (InvalidArgumentException $exception) {
    $error = $exception->getMessage();
    http_response_code(400);
}
$works = $error === null ? completedServices($db, $masterId) : [];
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Выполненные работы СТО</title>
    <style>
        body { font: 16px system-ui, sans-serif; color: #16263a; margin: 2rem auto; padding: 0 1rem; max-width: 62rem; }
        form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-bottom: 1.5rem; }
        select, button { font: inherit; padding: .45rem .65rem; }
        .table { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: .65rem .8rem; border-bottom: 1px solid #d6e0ea; text-align: left; }
        thead { background: #eaf1f8; }
        .price { text-align: right; white-space: nowrap; }
        .error { color: #983b26; }
    </style>
</head>
<body>
<main>
    <h1>Выполненные работы СТО</h1>
    <form method="get">
        <label for="master">Мастер</label>
        <select id="master" name="master_id">
            <option value="">Все мастера</option>
            <?php foreach ($masters as $id => $name): ?>
                <option value="<?= h((string) $id) ?>" <?= $id === $masterId ? 'selected' : '' ?>><?= h($name) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
    <?php elseif ($works === []): ?>
        <p>Выполненных работ нет.</p>
    <?php else: ?>
        <div class="table">
            <table>
                <thead>
                <tr>
                    <th scope="col">№ мастера</th>
                    <th scope="col">ФИО</th>
                    <th scope="col">Дата работы</th>
                    <th scope="col">Услуга</th>
                    <th scope="col" class="price">Стоимость, ₽</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($works as $work): ?>
                    <tr>
                        <td><?= h((string) $work['master_id']) ?></td>
                        <td><?= h($work['full_name']) ?></td>
                        <td><?= h($work['work_date']) ?></td>
                        <td><?= h($work['service']) ?></td>
                        <td class="price"><?= h(servicePrice($work['price_kopecks'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>

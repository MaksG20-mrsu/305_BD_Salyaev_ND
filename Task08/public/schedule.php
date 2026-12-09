<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';

$db = connect();
$masters = availableMasters($db, new DateTimeImmutable('today'));
$master = integer($_POST['master_id'] ?? null);
$weekday = integer($_POST['weekday'] ?? null, 1, 7);
$from = field($_POST, 'starts_at');
$to = field($_POST, 'ends_at');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($master === null || !isset($masters[$master]) || $weekday === null) {
            throw new DomainException('Выберите работающего мастера и день недели.');
        }
        $start = minutesFrom($from);
        $end = minutesFrom($to);
        if ($start === null || $end === null || $end <= $start) {
            throw new DomainException('Укажите начало и конец смены. Смена должна закончиться после начала.');
        }
        save($db, function () use ($db, $master, $weekday, $start, $end): void {
            $overlap = statement($db,
                'SELECT 1 FROM work_schedule WHERE master_id = ? AND weekday = ?
                 AND starts_minute < ? AND ends_minute > ?',
                [$master, $weekday, $end, $start])->fetchColumn();
            if ($overlap) {
                throw new DomainException('Эта смена пересекается с существующей.');
            }
            statement($db,
                'INSERT INTO work_schedule (master_id, weekday, starts_minute, ends_minute) VALUES (?, ?, ?, ?)',
                [$master, $weekday, $start, $end]);
        });
        redirectSaved('schedule.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        http_response_code(422);
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Добавить смену в график</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <a href="index.php">Главная</a>
    <h1>Добавить смену в график</h1>
    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
    <?php elseif (($_GET['saved'] ?? null) === '1'): ?>
        <p class="success" role="status">Смена сохранена.</p>
    <?php endif; ?>
    <form method="post">
        <label>Мастер
            <select name="master_id" required>
                <option value="">Выберите мастера</option>
                <?php foreach ($masters as $id => $name): ?>
                    <option value="<?= h($id) ?>" <?= $id === $master ? 'selected' : '' ?>><?= h($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>День недели
            <select name="weekday" required>
                <option value="">Выберите день</option>
                <?php foreach (WEEKDAYS as $number => $name): ?>
                    <option value="<?= h($number) ?>" <?= $number === $weekday ? 'selected' : '' ?>><?= h($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="pair">
            <label>Начало <input type="time" name="starts_at" value="<?= h($from) ?>" required></label>
            <label>Конец <input type="time" name="ends_at" value="<?= h($to) ?>" required></label>
        </div>
        <button type="submit">Сохранить смену</button>
    </form>
</main>
</body>
</html>

<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';

$db = connect();
$services = catalog($db);
$last = field($_POST, 'last_name');
$first = field($_POST, 'first_name');
$middle = field($_POST, 'middle_name');
$percent = field($_POST, 'commission_percent');
$requested = $_POST['services'] ?? [];
$selected = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_array($requested) || $requested === []) {
            throw new DomainException('Выберите хотя бы одну услугу.');
        }
        foreach ($requested as $value) {
            $id = integer($value);
            if ($id === null || !isset($services[$id])) {
                throw new DomainException('Выберите услуги из списка.');
            }
            $selected[$id] = $id;
        }
        if (!textFits($last, 1, 60) || !textFits($first, 1, 60) || !textFits($middle, 0, 60)) {
            throw new DomainException('Укажите фамилию и имя. В каждом поле должно быть до 60 символов.');
        }
        $commission = integer($percent, 0, 100);
        if ($commission === null) {
            throw new DomainException('Укажите целый процент от 0 до 100.');
        }
        save($db, function () use ($db, $last, $first, $middle, $commission, $selected): void {
            statement($db,
                'INSERT INTO masters (last_name, first_name, middle_name, commission_percent, hired_on)
                 VALUES (?, ?, ?, ?, ?)',
                [$last, $first, $middle, $commission, (new DateTimeImmutable('today'))->format('Y-m-d')]);
            $master = $db->lastInsertId();
            $assign = $db->prepare('INSERT INTO master_services (master_id, service_id) VALUES (?, ?)');
            foreach ($selected as $service) {
                $assign->execute([$master, $service]);
            }
        });
        redirectSaved('master.php');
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
    <title>Добавить мастера</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <a href="index.php">Главная</a>
    <h1>Добавить мастера</h1>
    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
    <?php elseif (($_GET['saved'] ?? null) === '1'): ?>
        <p class="success" role="status">Мастер добавлен. <a href="schedule.php">Задать график</a></p>
    <?php endif; ?>
    <form method="post">
        <label>Фамилия <input name="last_name" value="<?= h($last) ?>" maxlength="60" required></label>
        <label>Имя <input name="first_name" value="<?= h($first) ?>" maxlength="60" required></label>
        <label>Отчество <input name="middle_name" value="<?= h($middle) ?>" maxlength="60"></label>
        <label>Доля от выручки, % <input name="commission_percent" type="number" min="0" max="100"
                                       step="1" value="<?= h($percent) ?>" required></label>
        <fieldset>
            <legend>Услуги мастера</legend>
            <?php foreach ($services as $id => $service): ?>
                <label class="choice">
                    <input type="checkbox" name="services[]" value="<?= h($id) ?>" <?= isset($selected[$id]) ? 'checked' : '' ?>>
                    <?= h($service['name']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit">Сохранить мастера</button>
    </form>
</main>
</body>
</html>

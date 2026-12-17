<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';

$db = connect();
$services = catalog($db);
$today = new DateTimeImmutable('today');
$posting = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $posting ? $_POST : $_GET;
$requestedDay = field($input, 'day');
$day = $requestedDay === '' && !$posting ? $today->modify('+1 day') : dayFrom($requestedDay);
$serviceId = integer($input['service_id'] ?? null);
$masterId = integer($input['master_id'] ?? null);
$service = $services[$serviceId] ?? null;
$name = field($_POST, 'customer_name');
$phone = field($_POST, 'customer_phone');
$time = field($_POST, 'time');
$error = null;

if ($day === null || $day < $today) {
    $error = 'Выберите сегодняшнюю или более позднюю дату.';
}
if ($posting) {
    try {
        if ($error !== null) {
            throw new DomainException($error);
        }
        if ($service === null || $masterId === null || minutesFrom($time) === null) {
            throw new DomainException('Выберите услугу, мастера и время из списка.');
        }
        if (!textFits($name, 2, 100) || !preg_match('/^\+?[0-9][0-9 ()-]{4,23}[0-9]$/D', $phone)) {
            throw new DomainException('Укажите имя клиента и номер телефона.');
        }
        save($db, function () use ($db, $day, $serviceId, $service, $masterId, $time, $name, $phone): void {
            if (!isset(availableMasters($db, $day, $serviceId)[$masterId])) {
                throw new DomainException('Этот мастер не оказывает выбранную услугу в указанную дату.');
            }
            $slots = availableSlots($db, $masterId, $day, $service['duration_minutes']);
            if (!isset($slots[$time])) {
                throw new DomainException('Это время недоступно. Выберите другое.');
            }
            statement($db,
                'INSERT INTO appointments (master_id, customer_name, customer_phone, starts_at, ends_at)
                 VALUES (?, ?, ?, ?, ?)',
                [$masterId, $name, $phone, $day->format('Y-m-d') . ' ' . $time, $slots[$time]]);
            statement($db,
                'INSERT INTO appointment_services (appointment_id, service_id, duration_minutes, price_kopecks)
                 VALUES (?, ?, ?, ?)',
                [$db->lastInsertId(), $serviceId, $service['duration_minutes'], $service['price_kopecks']]);
        });
        redirectSaved('appointment.php');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        http_response_code(422);
    }
}

$validDay = $day !== null && $day >= $today;
$masters = $service !== null && $validDay ? availableMasters($db, $day, $serviceId) : [];
$slots = isset($masters[$masterId]) ? availableSlots($db, $masterId, $day, $service['duration_minutes']) : [];
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Предварительная запись</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <a href="index.php">Главная</a>
    <h1>Предварительная запись</h1>
    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= h($error) ?></p>
    <?php elseif (($_GET['saved'] ?? null) === '1'): ?>
        <p class="success" role="status">Клиент записан.</p>
    <?php endif; ?>

    <form method="get" id="availability">
        <label>Услуга
            <select name="service_id" required>
                <option value="">Выберите услугу</option>
                <?php foreach ($services as $id => $option): ?>
                    <option value="<?= h($id) ?>" <?= $id === $serviceId ? 'selected' : '' ?>>
                        <?= h($option['name']) ?> · <?= h($option['duration_minutes']) ?> мин
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($service !== null): ?>
            <label>Дата
                <input type="date" name="day" min="<?= h($today->format('Y-m-d')) ?>"
                       value="<?= h($day?->format('Y-m-d') ?? $requestedDay) ?>" required>
            </label>
            <?php if ($masters !== []): ?>
                <label>Мастер
                    <select name="master_id">
                        <option value="">Выберите мастера</option>
                        <?php foreach ($masters as $id => $label): ?>
                            <option value="<?= h($id) ?>" <?= $id === $masterId ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php elseif ($validDay): ?>
                <p>На эту дату нет мастеров, оказывающих выбранную услугу.</p>
            <?php endif; ?>
        <?php endif; ?>
        <button type="submit">Показать доступность</button>
    </form>

    <?php if ($slots !== []): ?>
        <form method="post">
            <input type="hidden" name="service_id" value="<?= h($serviceId) ?>">
            <input type="hidden" name="master_id" value="<?= h($masterId) ?>">
            <input type="hidden" name="day" value="<?= h($day->format('Y-m-d')) ?>">
            <label>Свободное время
                <select name="time" required>
                    <option value="">Выберите время</option>
                    <?php foreach ($slots as $start => $end): ?>
                        <option value="<?= h($start) ?>" <?= $start === $time ? 'selected' : '' ?>>
                            <?= h($start) ?>–<?= h(substr($end, -5)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Имя клиента <input name="customer_name" value="<?= h($name) ?>" maxlength="100" required></label>
            <label>Телефон <input type="tel" name="customer_phone" value="<?= h($phone) ?>" maxlength="25" required></label>
            <button type="submit">Сохранить запись</button>
        </form>
    <?php elseif (isset($masters[$masterId])): ?>
        <p>Свободного времени на эту дату нет.</p>
    <?php endif; ?>
</main>
<script>
    const form = document.getElementById('availability');
    form.addEventListener('change', (event) => {
        if (event.target.name === 'service_id' && form.elements.master_id) {
            form.elements.master_id.value = '';
        }
        form.requestSubmit();
    });
</script>
</body>
</html>

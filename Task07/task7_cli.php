<?php
declare(strict_types=1);

require __DIR__ . '/report.php';

function printTable(array $rows): void
{
    $widths = array_map(fn (string $cell): int => mb_strwidth($cell, 'UTF-8'), $rows[0]);
    foreach ($rows as $row) {
        foreach ($row as $column => $cell) {
            $widths[$column] = max($widths[$column], mb_strwidth($cell, 'UTF-8'));
        }
    }
    $rules = array_map(fn (int $width): string => str_repeat('─', $width + 2), $widths);

    echo '┌', implode('┬', $rules), '┐', PHP_EOL;
    foreach ($rows as $index => $row) {
        foreach ($row as $column => $cell) {
            $row[$column] = ' ' . $cell . str_repeat(' ', $widths[$column] - mb_strwidth($cell, 'UTF-8') + 1);
        }
        echo '│', implode('│', $row), '│', PHP_EOL;
        if ($index === 0) {
            echo '├', implode('┼', $rules), '┤', PHP_EOL;
        }
    }
    echo '└', implode('┴', $rules), '┘', PHP_EOL;
}

$db = connect();
$masters = masters($db);
echo 'Мастера СТО', PHP_EOL;
foreach ($masters as $id => $name) {
    echo $id, '. ', $name, PHP_EOL;
}
echo 'Введите номер мастера или нажмите Enter, чтобы показать всех: ';
try {
    $input = fgets(STDIN);
    $masterId = readMasterId($input === false ? '' : $input, $masters);
} catch (InvalidArgumentException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

$rows = [['№ мастера', 'ФИО', 'Дата работы', 'Услуга', 'Стоимость, ₽']];
foreach (completedServices($db, $masterId) as $work) {
    $rows[] = [(string) $work['master_id'], $work['full_name'], $work['work_date'],
               $work['service'], servicePrice($work['price_kopecks'])];
}
if (count($rows) === 1) {
    echo 'Выполненных работ нет.', PHP_EOL;
    exit(0);
}
printTable($rows);

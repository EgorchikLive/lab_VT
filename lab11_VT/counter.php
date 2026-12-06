<?php
$counterFile = __DIR__ . '/data/visits.txt';

// 1. Если папка data отсутствует - создать
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}

// 2. Если файла нет - создать с нулём
if (!file_exists($counterFile)) {
    file_put_contents($counterFile, '0');
}

// 3. Прочитать текущее значение
$visits = (int) file_get_contents($counterFile);

// 4. Увеличить на 1
$visits++;

// 5. Записать обратно
file_put_contents($counterFile, (string) $visits);

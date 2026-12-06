<?php

// Переименуйте этот файл в smtp.config.php или задайте переменные окружения.
return [
    'host' => 'smtp.yandex.ru',
    'port' => 465,
    'security' => 'ssl', // ssl или tls
    'user' => 'ВАША_ПОЧТА@yandex.ru',
    'pass' => 'ПАРОЛЬ_ПРИЛОЖЕНИЯ',
    'from' => 'ВАША_ПОЧТА@yandex.ru',
];

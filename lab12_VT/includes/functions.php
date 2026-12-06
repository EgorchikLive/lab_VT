<?php

function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function validateBooking($data)
{
    $errors = [];

    $name = trim($data['name'] ?? '');
    if ($name === '') {
        $errors['name'] = 'Введите имя';
    } elseif (!preg_match('/^[А-Яа-яЁёA-Za-z\s\-]{2,50}$/u', $name)) {
        $errors['name'] = 'Имя: только буквы, пробелы и дефисы, 2–50 символов';
    }

    $email = trim($data['email'] ?? '');
    if ($email === '') {
        $errors['email'] = 'Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email';
    }

    $phone = trim($data['phone'] ?? '');
    if ($phone === '') {
        $errors['phone'] = 'Введите телефон';
    } elseif (!preg_match('/^[\d\+\-\s]{10,15}$/', $phone)) {
        $errors['phone'] = 'Телефон: цифры, +, -, пробелы, 10–15 символов';
    }

    $checkin = $data['checkin'] ?? '';
    if ($checkin === '') {
        $errors['checkin'] = 'Выберите дату заезда';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin)
        || !checkdate((int) substr($checkin, 5, 2), (int) substr($checkin, 8, 2), (int) substr($checkin, 0, 4))
        || $checkin < date('Y-m-d')) {
        $errors['checkin'] = 'Дата заезда некорректна или находится в прошлом';
    }

    $checkout = $data['checkout'] ?? '';
    if ($checkout === '') {
        $errors['checkout'] = 'Выберите дату выезда';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkout)
        || !checkdate((int) substr($checkout, 5, 2), (int) substr($checkout, 8, 2), (int) substr($checkout, 0, 4))) {
        $errors['checkout'] = 'Некорректная дата выезда';
    } elseif ($checkin !== '' && $checkout <= $checkin) {
        $errors['checkout'] = 'Дата выезда должна быть позже заезда';
    }

    $room = $data['room'] ?? '';
    if (!in_array($room, ['standard', 'lux', 'suite'], true)) {
        $errors['room'] = 'Выберите тип номера';
    }

    $guests = filter_var($data['guests'] ?? null, FILTER_VALIDATE_INT);
    if ($guests === false || $guests < 1 || $guests > 4) {
        $errors['guests'] = 'Количество гостей: от 1 до 4';
    }

    return $errors;
}

function roomName($key)
{
    $names = ['standard' => 'Стандарт', 'lux' => 'Люкс', 'suite' => 'Президентский'];
    return $names[$key] ?? $key;
}

function smtpConfig()
{
    $configFile = dirname(__DIR__) . '/smtp.config.php';
    $config = file_exists($configFile) ? (require $configFile) : [];
    if (!is_array($config)) {
        $config = [];
    }

    return [
        'host' => getenv('SMTP_HOST') ?: ($config['host'] ?? 'smtp.yandex.ru'),
        'port' => (int) (getenv('SMTP_PORT') ?: ($config['port'] ?? 465)),
        'security' => getenv('SMTP_SECURITY') ?: ($config['security'] ?? 'ssl'),
        'user' => getenv('SMTP_USER') ?: ($config['user'] ?? ''),
        'pass' => getenv('SMTP_PASS') ?: ($config['pass'] ?? ''),
        'from' => getenv('SMTP_FROM') ?: ($config['from'] ?? ''),
    ];
}

function smtpReadReply($socket)
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && ($line[3] === ' ' || ctype_digit(substr($line, 0, 3)) === false)) {
            break;
        }
    }
    if ($response === '') {
        throw new RuntimeException('SMTP-сервер не ответил');
    }
    $code = (int) substr(ltrim($response), 0, 3);
    if ($code < 200 || $code >= 400) {
        throw new RuntimeException('SMTP: ' . trim($response));
    }
    return $response;
}

function smtpCommand($socket, $command)
{
    fwrite($socket, $command . "\r\n");
    return smtpReadReply($socket);
}

function sendBookingEmail($booking)
{
    $config = smtpConfig();
    if ($config['host'] === '' || $config['user'] === '' || $config['pass'] === '' || $config['from'] === '') {
        return [false, 'SMTP не настроен'];
    }

    $socket = null;
    try {
        $target = ($config['security'] === 'ssl' ? 'ssl://' : '') . $config['host'];
        $socket = @fsockopen($target, $config['port'], $errorNumber, $errorMessage, 15);
        if (!$socket) {
            throw new RuntimeException("Не удалось подключиться к SMTP: {$errorMessage}");
        }
        stream_set_timeout($socket, 15);
        smtpReadReply($socket);

        smtpCommand($socket, 'EHLO localhost');
        if ($config['security'] === 'tls') {
            smtpCommand($socket, 'STARTTLS');
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Не удалось установить TLS');
            }
            smtpCommand($socket, 'EHLO localhost');
        }

        smtpCommand($socket, 'AUTH LOGIN');
        smtpCommand($socket, base64_encode($config['user']));
        smtpCommand($socket, base64_encode($config['pass']));
        smtpCommand($socket, 'MAIL FROM:<' . $config['from'] . '>');
        smtpCommand($socket, 'RCPT TO:<super.malien@ya.ru>');
        smtpCommand($socket, 'DATA');

        $subject = 'Новое бронирование номера';
        $bodyLines = [
            'Новое бронирование',
            '',
            'Имя: ' . $booking['name'],
            'Email: ' . $booking['email'],
            'Телефон: ' . $booking['phone'],
            'Дата заезда: ' . $booking['checkin'],
            'Дата выезда: ' . $booking['checkout'],
            'Тип номера: ' . roomName($booking['room']),
            'Гостей: ' . $booking['guests'],
        ];
        $body = implode("\r\n", $bodyLines);
        $body = preg_replace('/^\./m', '..', $body);

        $headers = [
            'From: ' . $config['from'],
            'To: super.malien@ya.ru',
            'Reply-To: ' . $booking['email'],
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
        smtpReadReply($socket);
        smtpCommand($socket, 'QUIT');
        fclose($socket);
        return [true, 'Письмо отправлено'];
    } catch (Throwable $exception) {
        if (is_resource($socket)) {
            fclose($socket);
        }
        return [false, $exception->getMessage()];
    }
}

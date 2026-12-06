<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['booking'])) {
    header('Location: index.php');
    exit;
}

$booking = $_SESSION['booking'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $line = implode(' | ', [
        $booking['name'],
        $booking['email'],
        $booking['phone'],
        $booking['checkin'],
        $booking['checkout'],
        roomName($booking['room']),
        $booking['guests'],
        date('Y-m-d H:i:s'),
    ]) . PHP_EOL;

    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }
    file_put_contents($dataDir . '/bookings.txt', $line, FILE_APPEND | LOCK_EX);

    [$sent, $mailMessage] = sendBookingEmail($booking);
    $_SESSION['mail_sent'] = $sent;
    $_SESSION['mail_message'] = $mailMessage;
    unset($_SESSION['booking']);

    header('Location: success.php');
    exit;
}
require_once __DIR__ . '/includes/header.php';
?>

<h1>Проверка бронирования</h1>
<h2>Шаг 2. Подтверждение</h2>

<div class="booking-summary">
    <p><strong>Имя:</strong> <?php echo e($booking['name']); ?></p>
    <p><strong>Email:</strong> <?php echo e($booking['email']); ?></p>
    <p><strong>Телефон:</strong> <?php echo e($booking['phone']); ?></p>
    <p><strong>Дата заезда:</strong> <?php echo e($booking['checkin']); ?></p>
    <p><strong>Дата выезда:</strong> <?php echo e($booking['checkout']); ?></p>
    <p><strong>Тип номера:</strong> <?php echo e(roomName($booking['room'])); ?></p>
    <p><strong>Гостей:</strong> <?php echo e($booking['guests']); ?></p>
</div>

<form method="post" action="confirm.php">
    <button type="submit">Подтвердить бронирование</button>
    <a class="back-link" href="index.php">← Назад к форме</a>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

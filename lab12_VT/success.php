<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

$mailSent = $_SESSION['mail_sent'] ?? null;
$mailMessage = $_SESSION['mail_message'] ?? null;
unset($_SESSION['mail_sent'], $_SESSION['mail_message']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="success-card">
    <h1>Бронирование подтверждено</h1>
    <p>Данные сохранены в журнале бронирований.</p>
    <?php if ($mailSent === true): ?>
        <p class="success-note">Письмо успешно отправлено на super.malien@ya.ru.</p>
    <?php elseif ($mailSent === false): ?>
        <p class="warning">SMTP-сообщение не отправлено: <?php echo e($mailMessage); ?></p>
    <?php endif; ?>
    <a class="back-link" href="index.php">Забронировать ещё</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = validateBooking($_POST);

    if (empty($errors)) {
        $_SESSION['booking'] = [
            'name' => trim($_POST['name']),
            'email' => trim($_POST['email']),
            'phone' => trim($_POST['phone']),
            'checkin' => $_POST['checkin'],
            'checkout' => $_POST['checkout'],
            'room' => $_POST['room'],
            'guests' => (int) $_POST['guests'],
        ];
        header('Location: confirm.php');
        exit;
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<h1>Бронирование номера</h1>
<h2>Шаг 1. Данные гостя</h2>

<?php if (!empty($errors)): ?>
    <div class="errors" role="alert">
        <strong>Исправьте ошибки:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="index.php">
    <label>Имя:
        <input type="text" name="name" value="<?php echo e($_POST['name'] ?? ''); ?>" required>
    </label>
    <label>Email:
        <input type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
    </label>
    <label>Телефон:
        <input type="tel" name="phone" value="<?php echo e($_POST['phone'] ?? ''); ?>" required>
    </label>
    <label>Дата заезда:
        <input type="date" name="checkin" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($_POST['checkin'] ?? ''); ?>" required>
    </label>
    <label>Дата выезда:
        <input type="date" name="checkout" value="<?php echo e($_POST['checkout'] ?? ''); ?>" required>
    </label>
    <label>Тип номера:
        <select name="room" required>
            <option value="">— Выберите —</option>
            <option value="standard" <?php echo (($_POST['room'] ?? '') === 'standard') ? 'selected' : ''; ?>>Стандарт</option>
            <option value="lux" <?php echo (($_POST['room'] ?? '') === 'lux') ? 'selected' : ''; ?>>Люкс</option>
            <option value="suite" <?php echo (($_POST['room'] ?? '') === 'suite') ? 'selected' : ''; ?>>Президентский</option>
        </select>
    </label>
    <label>Количество гостей:
        <input type="number" name="guests" min="1" max="4" value="<?php echo e($_POST['guests'] ?? '1'); ?>" required>
    </label>
    <button type="submit">Продолжить</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

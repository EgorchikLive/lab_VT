<?php
require_once __DIR__ . '/../counter.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Мой первый PHP-сайт</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header>
    <h1>Мой первый PHP-сайт</h1>
    <nav>
      <a href="index.php">Главная</a>
      <a href="about.php">О нас</a>
    </nav>
  </header>
  <main>
    <div class="counter">Страница открыта <strong><?php echo $visits; ?></strong> раз</div>

# Бронирование номера

## Запуск

Из каталога проекта:

```bash
php -S localhost:8000
```

Откройте `http://localhost:8000/index.php`.

## Настройка SMTP

Для отправки письма на `super.malien@ya.ru` скопируйте `smtp.config.example.php` в `smtp.config.php` и заполните учетные данные Яндекс SMTP. Можно использовать переменные окружения:

```bash
SMTP_HOST=smtp.yandex.ru SMTP_PORT=465 SMTP_SECURITY=ssl \
SMTP_USER=ваша_почта@yandex.ru SMTP_PASS=пароль_приложения \
SMTP_FROM=ваша_почта@yandex.ru php -S localhost:8000
```

Бронирования записываются в `data/bookings.txt` независимо от результата SMTP.

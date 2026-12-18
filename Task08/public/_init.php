<?php

declare(strict_types=1);

session_start();

require dirname(__DIR__) . '/src/bootstrap.php';

set_exception_handler(static function (Throwable $exception): void {
    http_response_code(500);
    error_log((string) $exception);
    if (PHP_SAPI !== 'cli') {
        header('Content-Type: text/html; charset=utf-8');
    }
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head><meta charset="utf-8"><title>Ошибка</title><link rel="stylesheet" href="assets/style.css"></head>
    <body><main class="page">
        <h1>Произошла ошибка</h1>
        <div class="alert alert-error"><?= h(friendlyDbError($exception)) ?></div>
        <p><a href="index.php">Вернуться к списку мастеров</a></p>
    </main></body>
    </html>
    <?php
    exit;
});

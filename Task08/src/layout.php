<?php

declare(strict_types=1);

/**
 * Выводит начало HTML-страницы и меню.
 */
function renderHeader(string $title, string $active = ''): void
{
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> — Парикмахерская</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Парикмахерская</a>
    <nav class="menu">
        <a href="index.php"<?= $active === 'masters' ? ' class="active"' : '' ?>>Мастера</a>
        <a href="appointments.php"<?= $active === 'appointments' ? ' class="active"' : '' ?>>Записи</a>
        <a href="booking.php"<?= $active === 'booking' ? ' class="active"' : '' ?>>Записать клиента</a>
    </nav>
</header>
<main class="page">
<?php
renderFlashes();
}

function renderFlashes(): void
{
    foreach (takeFlashes() as $flash) {
        $type = $flash['type'] === 'error' ? 'error' : 'success';
        ?>
        <div class="alert alert-<?= h($type) ?>"><?= h($flash['message']) ?></div>
        <?php
    }
}

function renderFooter(): void
{
?>
</main>
</body>
</html>
<?php
}

/**
 * Выводит список ошибок формы.
 */
function renderErrors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div class="alert alert-error">
        <strong>Проверьте поля формы:</strong>
        <ul>
            <?php foreach ($errors as $message): ?>
                <li><?= h($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

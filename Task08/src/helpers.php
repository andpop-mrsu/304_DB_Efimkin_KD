<?php

declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Возвращает положительный целочисленный параметр или null.
 */
function positiveInt(mixed $value): ?int
{
    if (is_int($value)) {
        return $value > 0 ? $value : null;
    }
    if (!is_string($value) || !preg_match('/^\d+$/', $value)) {
        return null;
    }
    $int = (int) $value;

    return $int > 0 ? $int : null;
}


function formatDate(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $timestamp = strtotime($date);

    return $timestamp === false ? $date : date('d.m.Y', $timestamp);
}

function formatTime(?string $time): string
{
    return $time === null || $time === '' ? '—' : substr($time, 0, 5);
}

function formatMoney(mixed $value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' ₽';
}

function formatDateTime(string $value): string
{
    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('d.m.Y H:i', $timestamp);
}


function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function takeFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

function old(string $key, mixed $default = ''): string
{
    $value = $_SESSION['old'][$key] ?? $default;

    return is_scalar($value) ? (string) $value : '';
}

function rememberOld(array $data): void
{
    $_SESSION['old'] = $data;
}

function clearOld(): void
{
    unset($_SESSION['old']);
}

function keepErrors(array $errors): void
{
    $_SESSION['errors'] = $errors;
}

function takeErrors(): array
{
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['errors']);

    return $errors;
}

/**
 * Переводит сообщение ограничения SQLite в понятный текст для пользователя.
 */
function friendlyDbError(Throwable $exception): string
{
    $message = $exception->getMessage();

    if (str_contains($message, 'UNIQUE constraint failed: masters.phone')) {
        return 'Мастер с таким телефоном уже есть.';
    }
    if (str_contains($message, 'UNIQUE constraint failed: master_schedules')) {
        return 'У мастера уже есть график на этот день недели.';
    }
    if (str_contains($message, 'CHECK constraint failed: end_time > start_time') || str_contains($message, 'CHECK constraint failed: master_schedules')) {
        return 'Время окончания должно быть больше времени начала.';
    }
    if (str_contains($message, 'CHECK constraint failed: masters')) {
        return 'Проверьте даты: дата увольнения не может быть раньше даты приёма.';
    }
    if (str_contains($message, 'CHECK constraint failed')) {
        return 'Некорректные данные: проверьте заполнение полей.';
    }
    if (str_contains($message, 'FOREIGN KEY constraint failed')) {
        return 'Запись связана с другими данными и не может быть сохранена или удалена.';
    }
    if (str_contains($message, 'master dismissed')) {
        return 'Нельзя записать клиента к уволенному мастеру.';
    }
    if (str_contains($message, 'gender does not match')) {
        return 'Мастер не обслуживает клиентов такого пола.';
    }
    if (str_contains($message, 'master does not provide this service')) {
        return 'Мастер не оказывает выбранную услугу.';
    }

    return 'Ошибка базы данных: ' . $message;
}

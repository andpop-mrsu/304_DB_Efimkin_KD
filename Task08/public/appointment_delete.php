<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$appointment = $id !== null ? findAppointment($id) : false;

if ($appointment === false) {
    http_response_code(404);
    renderHeader('Запись не найдена', 'appointments');
    echo '<h1>Запись не найдена</h1><p><a class="btn" href="appointments.php">К списку записей</a></p>';
    renderFooter();
    exit;
}

if (isPost()) {
    if (($_POST['confirm'] ?? '') === '1') {
        try {
            deleteAppointment($id);
            flash('Запись удалена.');
        } catch (PDOException $exception) {
            flash(friendlyDbError($exception), 'error');
        }
    } else {
        flash('Удаление отменено.', 'error');
    }
    redirect('appointments.php');
}

renderHeader('Удалить запись', 'appointments');
?>
<p class="breadcrumbs"><a href="appointments.php">Записи</a> &rarr; Удалить</p>
<h1>Удалить запись к мастеру?</h1>

<dl class="details">
    <dt>Дата и время</dt><dd><?= h(formatDateTime($appointment['start_at'])) ?></dd>
    <dt>Клиент</dt><dd><?= h($appointment['client_name']) ?></dd>
    <dt>Мастер</dt><dd><?= h($appointment['master_name']) ?></dd>
    <dt>Услуги</dt><dd><?= h($appointment['services'] ?? '—') ?></dd>
    <dt>Статус</dt><dd><span class="badge badge-<?= h($appointment['status']) ?>"><?= h(appointmentStatusLabel($appointment['status'])) ?></span></dd>
</dl>

<p>Удалённая запись освобождает время мастера. Подтвердите действие.</p>

<form method="post" action="appointment_delete.php?id=<?= (int) $id ?>">
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <button class="btn btn-danger" type="submit" name="confirm" value="1">Да, удалить</button>
    <button class="btn" type="submit" name="confirm" value="0">Отмена</button>
    <a class="btn" href="appointments.php">Назад к списку</a>
</form>
<?php
renderFooter();

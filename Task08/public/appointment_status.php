<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

if (!isPost()) {
    redirect('appointments.php');
}

$id = positiveInt($_POST['id'] ?? null);
$status = (string) ($_POST['status'] ?? '');
$appointment = $id !== null ? findAppointment($id) : false;

if ($appointment === false || !array_key_exists($status, APPOINTMENT_STATUS_LABELS)) {
    flash('Запись не найдена или недопустимый статус.', 'error');
    redirect('appointments.php');
}

try {
    updateAppointmentStatus($id, $status);
    flash('Статус записи изменён: ' . appointmentStatusLabel($status) . '.');
} catch (PDOException $exception) {
    flash(friendlyDbError($exception), 'error');
}

redirect('appointments.php');

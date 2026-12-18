<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
if ($id === null) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$master = findMaster($id);
if ($master === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p>Запись с таким номером отсутствует в базе.</p>'
        . '<p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$blockReason = masterDeleteBlockReason($id);

if (isPost()) {
    $confirmed = ($_POST['confirm'] ?? '') === '1';
    if ($confirmed) {
        if ($blockReason !== null) {
            flash($blockReason, 'error');
        } else {
            try {
                deleteMaster($id);
                flash('Мастер удалён.');
            } catch (PDOException $exception) {
                flash(friendlyDbError($exception), 'error');
            }
        }
    } else {
        flash('Удаление отменено.', 'error');
    }
    redirect('index.php');
}

renderHeader('Удалить мастера', 'masters');
?>
<p class="breadcrumbs"><a href="index.php">Мастера</a> &rarr; Удалить: <?= h($master['full_name']) ?></p>
<h1>Удалить запись о мастере?</h1>

<dl class="details">
    <dt>ФИО</dt><dd><?= h($master['full_name']) ?></dd>
    <dt>Специализация</dt><dd><?= h(specializationLabel($master['gender_scope'])) ?></dd>
    <dt>Телефон</dt><dd><?= h($master['phone'] ?? '—') ?></dd>
    <dt>Дата приёма</dt><dd><?= h(formatDate($master['hire_date'])) ?></dd>
    <dt>Дата увольнения</dt><dd><?= h(formatDate($master['dismissal_date'])) ?></dd>
</dl>

<?php if ($blockReason !== null): ?>
    <div class="alert alert-error"><?= h($blockReason) ?></div>
    <p>
        <a class="btn" href="master_edit.php?id=<?= (int) $id ?>">Открыть карточку мастера</a>
        <a class="btn" href="index.php">Назад к списку</a>
    </p>
<?php else: ?>
    <p>Запись будет удалена из базы безвозвратно. Подтвердите действие.</p>
    <form method="post" action="master_delete.php?id=<?= (int) $id ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button class="btn btn-danger" type="submit" name="confirm" value="1">Да, удалить</button>
        <button class="btn" type="submit" name="confirm" value="0">Отмена</button>
    </form>
<?php endif; ?>
<?php
renderFooter();

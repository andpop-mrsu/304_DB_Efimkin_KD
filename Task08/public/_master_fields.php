<?php

declare(strict_types=1);

/**
 * Общие поля формы мастера.
 *
 * Ожидает переменные: $form, $errors, $mode.
 */
$fieldErrors = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<div class="field-error">' . h($errors[$field]) . '</div>' : '';
};
$hasError = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' has-error' : '';
};
?>

<div class="field<?= $hasError('last_name') ?>">
    <label for="last_name">Фамилия <span class="req">*</span></label>
    <input type="text" id="last_name" name="last_name" maxlength="80" required value="<?= h($form['last_name']) ?>">
    <?= $fieldErrors('last_name') ?>
</div>

<div class="field<?= $hasError('first_name') ?>">
    <label for="first_name">Имя <span class="req">*</span></label>
    <input type="text" id="first_name" name="first_name" maxlength="80" required value="<?= h($form['first_name']) ?>">
    <?= $fieldErrors('first_name') ?>
</div>

<div class="field<?= $hasError('middle_name') ?>">
    <label for="middle_name">Отчество</label>
    <input type="text" id="middle_name" name="middle_name" maxlength="80" value="<?= h($form['middle_name']) ?>">
    <?= $fieldErrors('middle_name') ?>
</div>

<div class="field<?= $hasError('phone') ?>">
    <label for="phone">Телефон</label>
    <input type="text" id="phone" name="phone" maxlength="20" placeholder="+79202220001" value="<?= h($form['phone']) ?>">
    <div class="hint">Необязательное поле. У мастера может быть только один контактный номер.</div>
    <?= $fieldErrors('phone') ?>
</div>

<div class="field<?= $hasError('gender_scope') ?>">
    <label for="gender_scope">Специализация <span class="req">*</span></label>
    <select id="gender_scope" name="gender_scope" required>
        <?php foreach (SPECIALIZATION_LABELS as $value => $label): ?>
            <option value="<?= h($value) ?>"<?= $form['gender_scope'] === $value ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $fieldErrors('gender_scope') ?>
</div>

<div class="field<?= $hasError('hire_date') ?>">
    <label for="hire_date">Дата приёма на работу <span class="req">*</span></label>
    <input type="date" id="hire_date" name="hire_date" required value="<?= h($form['hire_date']) ?>">
    <?= $fieldErrors('hire_date') ?>
</div>

<div class="field<?= $hasError('dismissal_date') ?>">
    <label for="dismissal_date">Дата увольнения</label>
    <input type="date" id="dismissal_date" name="dismissal_date" value="<?= h($form['dismissal_date']) ?>">
    <div class="hint">Оставьте поле пустым, если мастер работает. Уволенный мастер сохраняется в базе вместе со своими работами.</div>
    <?= $fieldErrors('dismissal_date') ?>
</div>

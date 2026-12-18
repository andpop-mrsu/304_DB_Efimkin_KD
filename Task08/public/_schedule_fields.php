<?php

declare(strict_types=1);

/**
 * Общие поля формы графика.
 *
 * Ожидает переменные: $form, $errors.
 */
$fieldErrors = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<div class="field-error">' . h($errors[$field]) . '</div>' : '';
};
$hasError = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' has-error' : '';
};
?>

<div class="field<?= $hasError('day_of_week') ?>">
    <label for="day_of_week">День недели <span class="req">*</span></label>
    <select id="day_of_week" name="day_of_week" required>
        <?php foreach (WEEKDAYS as $value => $label): ?>
            <option value="<?= $value ?>"<?= (string) $form['day_of_week'] === (string) $value ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <div class="hint">На один день недели у мастера может быть только одна строка графика.</div>
    <?= $fieldErrors('day_of_week') ?>
</div>

<div class="field<?= $hasError('start_time') ?>">
    <label for="start_time">Время начала работы <span class="req">*</span></label>
    <input type="time" id="start_time" name="start_time" required value="<?= h($form['start_time']) ?>">
    <?= $fieldErrors('start_time') ?>
</div>

<div class="field<?= $hasError('end_time') ?>">
    <label for="end_time">Время окончания работы <span class="req">*</span></label>
    <input type="time" id="end_time" name="end_time" required value="<?= h($form['end_time']) ?>">
    <div class="hint">Время окончания должно быть больше времени начала.</div>
    <?= $fieldErrors('end_time') ?>
</div>

<div class="field<?= $hasError('is_working') ?>">
    <label for="is_working">Рабочий день <span class="req">*</span></label>
    <select id="is_working" name="is_working" required>
        <option value="1"<?= $form['is_working'] === '1' ? ' selected' : '' ?>>Рабочий</option>
        <option value="0"<?= $form['is_working'] === '0' ? ' selected' : '' ?>>Выходной</option>
    </select>
    <?= $fieldErrors('is_working') ?>
</div>

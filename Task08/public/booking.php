<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$services = findAllServices();
$groupedServices = groupServicesForSelect($services);
$clients = findAllClients();

$errors = takeErrors();
$posted = old('posted') === '1';

$getOrOld = static fn(string $key): string => isset($_GET[$key]) && is_string($_GET[$key])
    ? trim($_GET[$key])
    : old($key);

$serviceId = positiveInt($getOrOld('service_id'));
$masterId = positiveInt($getOrOld('master_id'));
$clientId = positiveInt(old('client_id'));
$date = $getOrOld('visit_date') !== '' ? $getOrOld('visit_date') : date('Y-m-d');
$time = old('visit_time');
$comment = old('comment');
clearOld();

if (isPost()) {
    [$data, $validationErrors] = validateAppointment($_POST);

    if ($validationErrors === []) {
        try {
            createAppointment($data);
            flash('Запись создана: ' . formatDateTime($data['start_at']) . '.');
            redirect('appointments.php');
        } catch (PDOException $exception) {
            $validationErrors['form'] = friendlyDbError($exception);
        }
    }

    keepErrors($validationErrors);
    $old = $_POST;
    $old['posted'] = '1';
    rememberOld($old);
    redirect('booking.php?service_id=' . (int) ($serviceId ?? 0) . '&master_id=' . (int) ($masterId ?? 0));
}

$service = $serviceId !== null ? findService($serviceId) : false;
$mastersForService = $service !== false ? findMastersForService($serviceId) : [];
$masterOptions = $mastersForService;
if ($masterId !== null) {
    $alreadyInList = false;
    foreach ($mastersForService as $row) {
        if ((int) $row['id'] === $masterId) {
            $alreadyInList = true;
            break;
        }
    }
    if (!$alreadyInList) {
        $foreign = findMaster($masterId);
        if ($foreign !== false) {
            $masterOptions[] = $foreign;
        }
    }
}

$dateValid = isBookableDate($date);
$slots = [];
if ($service !== false && $masterId !== null && $dateValid) {
    $slots = calculateAvailableSlots($masterId, $date, (int) $service['duration_min']);
}
$selectedTime = ($time !== '' && in_array($time, $slots, true)) ? $time : '';
$activeMaster = $masterId !== null ? findMaster($masterId) : false;

$noSlotsMessage = 'В выбранный день запись невозможна: мастер не работает или всё время уже занято. Выберите другую дату.';

$fieldErrors = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<div class="field-error">' . h($errors[$field]) . '</div>' : '';
};
$hasError = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' has-error' : '';
};

renderHeader('Предварительная запись к мастеру', 'booking');
?>
<h1>Предварительная запись к мастеру</h1>
<p class="lead">
    Выберите услугу, затем подходящего мастера и свободное время из его графика.
    Список мастеров фильтруется по специализации и рабочим дням.
</p>

<?php renderErrors($errors); ?>

<form class="form" method="get" action="booking.php" id="filterForm">
    <div class="field<?= $hasError('service_id') ?>">
        <label for="service_id">1. Услуга <span class="req">*</span></label>
        <select id="service_id" name="service_id">
            <option value="">— выберите услугу —</option>
            <?php foreach ($groupedServices as $category => $categoryServices): ?>
                <optgroup label="<?= h($category) ?>">
                    <?php foreach ($categoryServices as $item): ?>
                        <option value="<?= (int) $item['id'] ?>"<?= $serviceId === (int) $item['id'] ? ' selected' : '' ?>>
                            <?= h($item['name']) ?> — <?= h(formatMoney($item['price'])) ?>, <?= (int) $item['duration_min'] ?> мин
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <?= $fieldErrors('service_id') ?>
    </div>

    <div class="field<?= $hasError('master_id') ?>">
        <label for="master_id">2. Мастер <span class="req">*</span></label>
        <select id="master_id" name="master_id">
            <option value="">— выберите мастера —</option>
            <?php foreach ($masterOptions as $row): ?>
                <option value="<?= (int) $row['id'] ?>"<?= $masterId === (int) $row['id'] ? ' selected' : '' ?>>
                    <?= h($row['full_name']) ?> — <?= h(specializationLabel($row['gender_scope'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="hint">
            <?php if ($service === false): ?>
                Сначала выберите услугу — список мастеров заполнится автоматически.
            <?php elseif ($masterOptions === []): ?>
                Нет работающих мастеров, оказывающих эту услугу.
            <?php else: ?>
                Показаны только работающие мастера, которые оказывают выбранную услугу.
            <?php endif; ?>
        </div>
        <?= $fieldErrors('master_id') ?>
    </div>

    <div class="field<?= $hasError('visit_date') ?>">
        <label for="visit_date">3. Дата <span class="req">*</span></label>
        <input type="date" id="visit_date" name="visit_date"
               min="<?= h(date('Y-m-d')) ?>"
               max="<?= h((new DateTimeImmutable('today'))->modify('+5 months')->format('Y-m-d')) ?>"
               value="<?= h($date) ?>">
        <div class="hint">Дата — с сегодняшней по ближайшие пять месяцев.</div>
        <?= $fieldErrors('visit_date') ?>
    </div>

    <div class="form-actions">
        <button class="btn" type="submit">Показать свободное время</button>
    </div>
</form>

<?php if ($service !== false && $masterId !== null && $activeMaster !== false): ?>
    <form class="form" method="post" action="booking.php?service_id=<?= (int) $serviceId ?>&master_id=<?= (int) $masterId ?>" id="bookingPost" style="margin-top:16px">
        <input type="hidden" name="service_id" value="<?= (int) $serviceId ?>">
        <input type="hidden" name="master_id" value="<?= (int) $masterId ?>">
        <input type="hidden" name="visit_date" value="<?= h($date) ?>">

        <div class="field<?= $hasError('visit_time') ?>">
            <label>4. Доступное время на <?= h(formatDate($date)) ?> <span class="req">*</span></label>
            <?php if ($slots === []): ?>
                <div class="slots-empty"><?= h($noSlotsMessage) ?></div>
            <?php else: ?>
                <div class="slot-grid">
                    <?php foreach ($slots as $slot): ?>
                        <label class="slot-option">
                            <input type="radio" name="visit_time" value="<?= h($slot) ?>"<?= $selectedTime === $slot ? ' checked' : '' ?> required>
                            <span><?= h($slot) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="hint">
                    <?= h(WEEKDAYS[(int) date('N', strtotime($date))]) ?>.
                    Длительность услуги — <?= (int) $service['duration_min'] ?> мин.
                    Занятые интервалы мастера исключены автоматически.
                </div>
            <?php endif; ?>
            <?= $fieldErrors('visit_time') ?>
        </div>

        <div class="field<?= $hasError('client_id') ?>">
            <label for="client_id">5. Клиент <span class="req">*</span></label>
            <select id="client_id" name="client_id" required>
                <option value="">— выберите клиента —</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= (int) $client['id'] ?>"<?= $clientId === (int) $client['id'] ? ' selected' : '' ?>>
                        <?= h($client['full_name']) ?> (<?= $client['gender'] === 'male' ? 'муж.' : 'жен.' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldErrors('client_id') ?>
        </div>

        <div class="field<?= $hasError('comment') ?>">
            <label for="comment">Комментарий</label>
            <textarea id="comment" name="comment" maxlength="300"><?= h($comment) ?></textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"<?= $slots === [] ? ' disabled' : '' ?>>Записать клиента</button>
            <a class="btn" href="appointments.php">К списку записей</a>
        </div>
    </form>
<?php endif; ?>

<script>
(function () {
    var form = document.getElementById('filterForm');
    if (!form) { return; }
    ['service_id', 'master_id', 'visit_date'].forEach(function (id) {
        var element = document.getElementById(id);
        if (element) {
            element.addEventListener('change', function () { form.submit(); });
        }
    });
})();
</script>
<?php
renderFooter();

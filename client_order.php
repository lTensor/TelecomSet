<?php
require 'auth.php';
require 'db.php';

if (($_SESSION['role'] ?? '') !== 'client') {
    header('Location: ' . BASE_URL . '/engineer/requests');
    exit;
}

$id_user = $_SESSION['id_employee'];
$fio_user = $_SESSION['fio'];
$selected_tariff = (int)($_GET['tariff'] ?? $_POST['id_tariff'] ?? 0);
$error = '';

$stmt = $pdo->prepare("SELECT * FROM clients WHERE id_user = ?");
$stmt->execute([$id_user]);
$client_info = $stmt->fetch(PDO::FETCH_ASSOC);

$tariffs = $pdo->query("SELECT * FROM tariffs ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tariff = (int)($_POST['id_tariff'] ?? 0);
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $desired_date = trim($_POST['desired_date'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if ($id_tariff === 0 || $address === '' || $phone === '' || $email === '' || $desired_date === '') {
        $error = 'Пожалуйста, заполните все обязательные поля.';

    } else {
        if ($client_info) {
            $id_client = $client_info['id_client'];
            $upd = $pdo->prepare("UPDATE clients SET address = ?, phone = ?, email = ? WHERE id_client = ?");
            $upd->execute([$address, $phone, $email, $id_client]);
        } else {
            $ins = $pdo->prepare("INSERT INTO clients (id_user, fio, address, phone, email) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$id_user, $fio_user, $address, $phone, $email]);
            $id_client = $pdo->lastInsertId();
        }

        $req = $pdo->prepare("INSERT INTO requests (id_client, id_tariff, desired_date, comment, status) VALUES (?, ?, ?, ?, 'Новая')");
        $req->execute([$id_client, $id_tariff, $desired_date, $comment]);

        header('Location: ' . BASE_URL . '/client/requests?created=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заявки — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light">
<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Оформление заявки на подключение</span>
                    <a href="<?= BASE_URL ?>/client" class="btn btn-sm btn-outline-secondary">← К выбору тарифа</a>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($client_info) && (!empty($client_info['address']) || !empty($client_info['phone']) || !empty($client_info['email']))): ?>
                        <div class="d-flex justify-content-between align-items-center bg-light border rounded-3 px-3 py-2 mb-3">
                            <span class="small text-muted">Есть сохранённые данные из прошлой заявки</span>
                            <button type="button" id="fillProfileBtn" class="btn btn-outline-primary btn-sm rounded-3"
                                    data-address="<?= htmlspecialchars($client_info['address'] ?? '') ?>"
                                    data-phone="<?= htmlspecialchars($client_info['phone'] ?? '') ?>"
                                    data-email="<?= htmlspecialchars($client_info['email'] ?? '') ?>">
                                Подставить из профиля
                            </button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="orderForm" autocomplete="off">
                        <div class="mb-3">
                            <label class="form-label">Выбранный тариф *</label>
                            <?php
                                $current_label = '-- Выберите тариф --';
                                $has_selected = false;
                                foreach ($tariffs as $st) {
                                    if ($selected_tariff == $st['id_tariff']) {
                                        $current_label = htmlspecialchars($st['title']) . ' (' . $st['speed'] . ' Мбит/с — ' . number_format($st['price'], 0, '', ' ') . ' ₽/мес)';
                                        $has_selected = true;
                                        break;
                                    }
                                }
                            ?>
                            <input type="hidden" name="id_tariff" id="hiddenTariffInput" value="<?= $has_selected ? (int)$selected_tariff : '' ?>">
                            <div class="custom-picker-wrapper" id="customTariffSelect">
                                <div class="custom-picker-trigger form-control d-flex justify-content-between align-items-center" id="tariffTrigger">
                                    <span class="selected-text <?= $has_selected ? '' : 'text-muted' ?>"><?= $current_label ?></span>
                                    <span class="picker-arrow">▾</span>
                                </div>
                                <div class="custom-picker-dropdown">
                                    <?php foreach ($tariffs as $st): ?>
                                        <?php $label = htmlspecialchars($st['title']) . ' (' . $st['speed'] . ' Мбит/с — ' . number_format($st['price'], 0, '', ' ') . ' ₽/мес)'; ?>
                                        <div class="custom-select-option <?= $selected_tariff == $st['id_tariff'] ? 'selected' : '' ?>"
                                             data-value="<?= (int)$st['id_tariff'] ?>"
                                             data-label="<?= $label ?>">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($st['title']) ?></span>
                                                <span class="small text-muted">• <?= $st['speed'] ?> Мбит/с</span>
                                            </div>
                                            <span class="badge bg-primary rounded-pill"><?= number_format($st['price'], 0, '', ' ') ?> ₽/мес</span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div id="tariffErrorText" class="text-danger small mt-1 d-none">Пожалуйста, выберите тарифный план.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Адрес подключения *</label>
                            <input type="text" name="address" class="form-control" 
                                   placeholder="ул. Примерная, д. 10, кв. 5"
                                   value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Контактный телефон *</label>
                            <input type="text" name="phone" class="form-control" 
                                   placeholder="+7 (999) 000-00-00"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label">E-mail *</label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="name@example.ru"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>

                        <?php $init_date = $_POST['desired_date'] ?? date('Y-m-d', strtotime('+1 day')); ?>
                        <div class="mb-3">
                            <label class="form-label">Желаемая дата приезда монтажника *</label>
                            <input type="hidden" name="desired_date" id="hiddenDateInput" value="<?= htmlspecialchars($init_date) ?>" required>
                            <div class="custom-picker-wrapper" id="customDatePicker">
                                <div class="custom-picker-trigger form-control d-flex justify-content-between align-items-center">
                                    <span id="dateDisplayText" class="fw-medium text-dark"><?= date('d.m.Y', strtotime($init_date)) ?></span>
                                    <span class="d-inline-flex align-items-center" style="color: #407dd8;">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://w3.org">
                                            <rect x="2.5" y="3.5" width="19" height="17" rx="3" stroke="currentColor" stroke-width="2"/>
                                            <line x1="2.5" y1="8" x2="21.5" y2="8" stroke="currentColor" stroke-width="2"/>
                                            <rect x="6" y="10.2" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="10.8" y="10.2" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="15.6" y="10.2" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="6" y="13.4" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="10.8" y="13.4" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="15.6" y="13.4" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="6" y="16.6" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                            <rect x="10.8" y="16.6" width="2.4" height="2.2" rx="0.5" fill="currentColor"/>
                                        </svg>
                                    </span>
                                </div>
                                <div class="custom-picker-dropdown custom-calendar-dropdown" id="calendarDropdown"></div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Комментарий (код домофона, удобное время)</label>
                            <textarea name="comment" class="form-control" rows="2"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">Отправить заявку</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
<script>
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.getElementById('orderForm').reset();
        }
    });

    const fillBtn = document.getElementById('fillProfileBtn');
    if (fillBtn) {
        fillBtn.addEventListener('click', function () {
            const form = document.getElementById('orderForm');
            form.querySelector('[name="address"]').value = this.dataset.address;
            form.querySelector('[name="phone"]').value = this.dataset.phone;
            form.querySelector('[name="email"]').value = this.dataset.email;
        });
    }

    const tariffWrapper = document.getElementById('customTariffSelect');
    const dateWrapper = document.getElementById('customDatePicker');

    if (tariffWrapper) {
        const trigger = document.getElementById('tariffTrigger');
        const options = tariffWrapper.querySelectorAll('.custom-select-option');
        const hiddenInput = document.getElementById('hiddenTariffInput');
        const triggerText = trigger.querySelector('.selected-text');
        const errText = document.getElementById('tariffErrorText');

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (dateWrapper) dateWrapper.classList.remove('open');
            tariffWrapper.classList.toggle('open');
        });

        options.forEach(opt => {
            opt.addEventListener('click', () => {
                hiddenInput.value = opt.dataset.value;
                triggerText.textContent = opt.dataset.label;
                triggerText.classList.remove('text-muted');
                trigger.classList.remove('is-invalid-picker');
                errText.classList.add('d-none');
                options.forEach(o => o.classList.remove('selected'));
                opt.classList.add('selected');
                tariffWrapper.classList.remove('open');
            });
        });

        document.getElementById('orderForm').addEventListener('submit', (e) => {
            if (!hiddenInput.value) {
                e.preventDefault();
                trigger.classList.add('is-invalid-picker');
                errText.classList.remove('d-none');
            }
        });
    }

    if (dateWrapper) {
        const dateTrigger = dateWrapper.querySelector('.custom-picker-trigger');
        const calDropdown = document.getElementById('calendarDropdown');
        const hiddenDate = document.getElementById('hiddenDateInput');
        const dateText = document.getElementById('dateDisplayText');

        const monthsRu = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
        const daysRu = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        let selectedDate = new Date(hiddenDate.value + 'T00:00:00');
        if (isNaN(selectedDate)) selectedDate = new Date(today.getTime() + 86400000);
        let viewYear = selectedDate.getFullYear();
        let viewMonth = selectedDate.getMonth();

        function formatRu(d) {
            return String(d.getDate()).padStart(2, '0') + '.' + String(d.getMonth() + 1).padStart(2, '0') + '.' + d.getFullYear();
        }
        function formatIso(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function renderCalendar() {
            const firstDay = new Date(viewYear, viewMonth, 1);
            let startOffset = firstDay.getDay() - 1;
            if (startOffset < 0) startOffset = 6;
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

            let html = `
                <div class="cal-header">
                    <button type="button" class="cal-nav-btn" id="calPrevBtn">‹</button>
                    <span class="fw-bold small text-dark">${monthsRu[viewMonth]} ${viewYear}</span>
                    <button type="button" class="cal-nav-btn" id="calNextBtn">›</button>
                </div>
                <div class="cal-grid">
                    ${daysRu.map(d => `<div class="cal-weekday">${d}</div>`).join('')}
            `;

            for (let i = 0; i < startOffset; i++) {
                html += `<div class="cal-day empty"></div>`;
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const cellDate = new Date(viewYear, viewMonth, day);
                const isPast = cellDate < today;
                const isSelected = cellDate.getTime() === selectedDate.getTime();
                html += `<div class="cal-day ${isPast ? 'disabled' : ''} ${isSelected ? 'selected' : ''}" data-day="${day}">${day}</div>`;
            }

            html += `</div>`;
            calDropdown.innerHTML = html;

            document.getElementById('calPrevBtn').addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth--;
                if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                renderCalendar();
            });

            document.getElementById('calNextBtn').addEventListener('click', (e) => {
                e.stopPropagation();
                viewMonth++;
                if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                renderCalendar();
            });

            calDropdown.querySelectorAll('.cal-day:not(.disabled):not(.empty)').forEach(el => {
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectedDate = new Date(viewYear, viewMonth, parseInt(el.dataset.day, 10));
                    hiddenDate.value = formatIso(selectedDate);
                    dateText.textContent = formatRu(selectedDate);
                    dateWrapper.classList.remove('open');
                    renderCalendar();
                });
            });
        }

        dateTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (tariffWrapper) tariffWrapper.classList.remove('open');
            dateWrapper.classList.toggle('open');
            renderCalendar();
        });
    }

    document.addEventListener('click', () => {
        if (tariffWrapper) tariffWrapper.classList.remove('open');
        if (dateWrapper) dateWrapper.classList.remove('open');
    });
</script>
</body>
</html>

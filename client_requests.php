<?php
require 'db.php';

if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') !== 'client') {
    header('Location: ' . BASE_URL . '/login');
    exit;
}

$user_id = (int)$_SESSION['id_employee'];
$profile_msg = '';

$stmt = $pdo->prepare("SELECT id_employee, fio, login, phone, email FROM employees WHERE id_employee = ? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM clients WHERE id_user = ? LIMIT 1");
$stmt->execute([$user_id]);
$client_record = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_request_id']) && $client_record) {
    $cancel_id = (int)$_POST['cancel_request_id'];
    $client_id = (int)$client_record['id_client'];

    $stmt_cancel = $pdo->prepare("UPDATE requests SET status = 'Отменена', canceled_by = 'client' WHERE id_request = ? AND id_client = ? AND status = 'Новая'");
    $stmt_cancel->execute([$cancel_id, $client_id]);

    if ($stmt_cancel->rowCount() > 0) {
        $actor_name = $_SESSION['fio'] ?? ($client_record['fio'] ?? 'Клиент');
        $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, 'client', ?)");
        $stmt_log->execute([$cancel_id, $actor_name, 'Статус изменён: «Новая» → «Отменена» (отменено клиентом)']);

        $_SESSION['flash_canceled'] = true;
        header('Location: ' . BASE_URL . '/client/requests');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_contacts') {
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = $pdo->prepare("UPDATE employees SET phone = ?, email = ? WHERE id_employee = ?");
    $stmt->execute([$phone !== '' ? $phone : null, $email !== '' ? $email : null, $user_id]);

    if ($client_record) {
        $stmt_c = $pdo->prepare("UPDATE clients SET phone = ?, email = ? WHERE id_client = ?");
        $stmt_c->execute([$phone !== '' ? $phone : '', $email !== '' ? $email : '', $client_record['id_client']]);
    }

    $profile_msg = 'Контактные данные успешно сохранены!';
}

$requests = [];
if ($client_record) {
    $stmt = $pdo->prepare("
        SELECT r.*, t.title AS tariff_title, t.speed, t.price 
        FROM requests r
        LEFT JOIN tariffs t ON r.id_tariff = t.id_tariff
        WHERE r.id_client = ?
        ORDER BY r.id_request DESC
    ");
    $stmt->execute([$client_record['id_client']]);
       $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$display_phone = $user['phone'] ?? ($client_record['phone'] ?? '');
$display_email = $user['email'] ?? ($client_record['email'] ?? '');
$display_address = $client_record['address'] ?? 'Указывается при оформлении заявки';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5 flex-grow-1 d-flex flex-column">
    <!-- Заголовок кабинета -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h6 class="fw-semibold mb-1" style="color: #407dd8;">Личный кабинет абонента</h6>
            <h3 class="fw-bold mb-0" style="color: #0f172a;">Управление профилем и заявками</h3>
        </div>
        <a href="<?= BASE_URL ?>/client" class="btn btn-outline-secondary btn-sm bg-white px-3">← Вернуться на главную</a>
    </div>

    <!-- Основная сетка во всю оставшуюся высоту экрана -->
    <div class="row g-4 flex-grow-1">
                <!-- Левая колонка: Профиль абонента с кнопками телефона и E-mail -->
        <div class="col-lg-4 d-flex">
            <div class="card w-100 d-flex flex-column">
                <div class="card-header">
                    <h5 class="mb-0" style="color: #407dd8;">Профиль абонента</h5>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between flex-grow-1">
                    <div>
                        <?php if ($profile_msg): ?>
                            <div class="alert alert-success py-2 small mb-3"><?= htmlspecialchars($profile_msg) ?></div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <div class="small text-muted mb-1">Имя:</div>
                            <div class="fw-bold fs-5" style="color: #0f172a;"><?= htmlspecialchars($_SESSION['fio']) ?></div>
                        </div>

                        <div class="mb-4">
                            <div class="small text-muted mb-1">Адрес подключения:</div>
                            <div class="fw-medium" style="color: #334155;"><?= htmlspecialchars($display_address) ?></div>
                        </div>

                        <hr class="my-4">

                            <form method="POST" id="contacts-form">
                            <input type="hidden" name="action" value="update_contacts">

                            <!-- Единый контейнер для телефона -->
                            <div class="mb-3">
                                <div class="small text-muted mb-2">Телефон:</div>
                                <div id="phone-box" class="contact-box">
                                    <button type="button" onclick="toggleContactEdit('phone-box')" class="contact-box-btn">
                                        <span><?= $display_phone ? htmlspecialchars($display_phone) : '+ Указать телефон' ?></span>
                                        <span class="small"><?= $display_phone ? 'Изменить ✎' : '✎' ?></span>
                                    </button>
                                    <div class="contact-edit-collapse">
                                        <div class="d-flex gap-2">
                                            <input type="text" name="phone" class="form-control bg-white" 
                                                   placeholder="+7 (999) 123-45-67" 
                                                   value="<?= htmlspecialchars($display_phone) ?>">
                                            <button type="submit" class="btn btn-primary px-3 flex-shrink-0">ОК</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Единый контейнер для E-mail -->
                            <div class="mb-3">
                                <div class="small text-muted mb-2">E-mail:</div>
                                <div id="email-box" class="contact-box">
                                    <button type="button" onclick="toggleContactEdit('email-box')" class="contact-box-btn">
                                        <span><?= $display_email ? htmlspecialchars($display_email) : '+ Указать E-mail' ?></span>
                                        <span class="small"><?= $display_email ? 'Изменить ✎' : '✎' ?></span>
                                    </button>
                                    <div class="contact-edit-collapse">
                                        <div class="d-flex gap-2">
                                            <input type="email" name="email" class="form-control bg-white" 
                                                   placeholder="ivan@example.ru" 
                                                   value="<?= htmlspecialchars($display_email) ?>">
                                            <button type="submit" class="btn btn-primary px-3 flex-shrink-0">ОК</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="pt-4">
                        <a href="<?= BASE_URL ?>/client/order" class="btn btn-primary w-100 py-2">
                            + Новая заявка
                        </a>
                    </div>
                </div>
            </div>
        </div>


        <!-- Правая колонка: Три блока, равномерно заполняющие всю высоту -->
        <div class="col-lg-8 d-flex flex-column gap-4">
            <!-- Блок 1: Заявки (растягивается пропорционально) -->
            <div class="card flex-grow-1 d-flex flex-column">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0" style="color: #407dd8;">Мои заявки на подключение</h5>
                    <span class="badge bg-primary">Всего заявок: <?= count($requests) ?></span>
                </div>
                                <div class="card-body p-4 d-flex flex-column justify-content-center flex-grow-1">
                    <?php if (!empty($_SESSION['flash_canceled'])): ?>
                    <?php unset($_SESSION['flash_canceled']); ?>
                    <div id="cancel-alert" class="alert alert-success rounded-3 mb-3 py-2 small" style="transition: opacity 0.4s ease;">
                        Заявка успешно отменена.
                    </div>
                    <script>
                        setTimeout(() => {
                            const alertBox = document.getElementById('cancel-alert');
                            if (alertBox) {
                                alertBox.style.opacity = '0';
                                setTimeout(() => alertBox.remove(), 400);
                            }
                        }, 3000);
                    </script>
                <?php endif; ?>

                    <?php if (empty($requests)): ?>
                        <div class="text-center py-4">
                            <h5 class="fw-bold mb-2" style="color: #0f172a;">У вас пока нет активных заявок</h5>
                            <p class="text-muted mb-4 mx-auto" style="max-width: 480px;">
                                Выберите подходящий тариф на главной странице или оформите заявку онлайн за 1 минуту — специалист свяжется с вами через 15 минут.
                            </p>
                            <a href="<?= BASE_URL ?>/client/order" class="btn btn-primary px-4 py-2">Оформить первую заявку</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive w-100 mb-auto">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>№</th>
                                        <th>Тариф</th>
                                        <th>Желаемая дата</th>
                                        <th>Статус</th>
                                        <th>Комментарий</th>
                                        <th class="text-end">Действие</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $req): ?>
                                        <?php
                                            $badge = 'bg-primary';
                                            if ($req['status'] === 'В работе') $badge = 'bg-warning';
                                            if ($req['status'] === 'В работе' || $req['status'] === 'Не принята') $badge = 'bg-warning text-dark';
                                            if ($req['status'] === 'Подключено' || $req['status'] === 'Принята') $badge = 'bg-success';
                                            if ($req['status'] === 'Отменена') $badge = 'bg-secondary';
                                        ?>
                                        <tr>
                                            <td class="fw-bold">#<?= $req['id_request'] ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($req['tariff_title'] ?? 'Не указан') ?></div>
                                                <div class="small text-muted"><?= $req['speed'] ?> Мбит/с • <?= number_format($req['price'], 0, '', ' ') ?> ₽/мес</div>
                                            </td>
                                            <td><?= date('d.m.Y', strtotime($req['desired_date'])) ?></td>
                                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($req['status']) ?></span></td>
                                            <td class="small text-muted"><?= htmlspecialchars($req['comment'] ?: '—') ?></td>
                                            <td class="text-end">
                                                <?php if ($req['status'] === 'Новая'): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Вы действительно хотите отменить заявку №<?= (int)$req['id_request'] ?>?');">
                                                        <input type="hidden" name="cancel_request_id" value="<?= (int)$req['id_request'] ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">
                                                            Отменить
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted small">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                       <!-- Блок 2: Стилизованная памятка по статусам подключения -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0" style="color: #407dd8;">Как отслеживать статус подключения</h5>
                    <span class="small fw-semibold text-muted">3 этапа обработки</span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4 d-flex">
                            <div class="p-3 rounded-3 w-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge rounded-pill px-3 py-1" style="background-color: #ffffff; border: 1.5px solid #407dd8; color: #407dd8;">Новая</span>
                                    <span class="fw-bold small" style="color: #407dd8;">01</span>
                                </div>
                                <div class="small text-muted" style="line-height: 1.55;">
                                    Заявка принята в систему, оператор проверяет адрес и подбирает время визита.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex">
                            <div class="p-3 rounded-3 w-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge badge-accent rounded-pill px-3 py-1">В работе</span>
                                    <span class="fw-bold small rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 24px; height: 24px; background-color: #407dd8; color: #ffffff;">02</span>
                                </div>
                                <div class="small text-muted" style="line-height: 1.55;">
                                    Назначен выездной инженер, согласовано время монтажа кабеля и настройки роутера.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex">
                            <div class="p-3 rounded-3 w-100" style="background-color: #f8fafc; border: 1.5px solid #cbd5e1;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge rounded-pill px-3 py-1" style="background-color: #ffffff; border: 1.5px solid #407dd8; color: #407dd8;">Подключено</span>
                                    <span class="fw-bold small" style="color: #407dd8;">03</span>
                                </div>
                                                                <div class="small text-muted" style="line-height: 1.55;">
                                    Интернет успешно запущен в вашей квартире, скорость проверена специалистом.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleContactEdit(boxId) {
    const box = document.getElementById(boxId);
    box.classList.toggle('open');
    if (box.classList.contains('open')) {
        const input = box.querySelector('input');
        if (input) setTimeout(() => input.focus(), 150);
    }
}
</script>
</body>
</html>

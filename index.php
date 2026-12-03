<?php
require 'db.php';

if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: ' . BASE_URL . '/client');
    exit;
}

$role = $_SESSION['role'] ?? 'engineer';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_client_cancel_id'])) {
    $confirm_id = (int)$_POST['confirm_client_cancel_id'];
    if ($confirm_id > 0) {
        $upd = $pdo->prepare("UPDATE requests SET is_processed = 1, confirmed_at = NOW() WHERE id_request = ? AND status = 'Отменена' AND canceled_by = 'client' AND is_processed = 0");
        $upd->execute([$confirm_id]);

        if ($upd->rowCount() > 0) {
            $actor_name = $_SESSION['fio'] ?? 'Сотрудник';
            $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
            $stmt_log->execute([$confirm_id, $actor_name, $role, "Отмена заявки клиентом подтверждена специалистом"]);

            $_SESSION['flash_status'] = "Отмена заявки №{$confirm_id} подтверждена и перенесена в «Подтверждённые».";
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    $requests_route = ($role === 'admin') ? '/admin/requests' : '/engineer/requests';
    header('Location: ' . BASE_URL . $requests_route . $redirect_query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_connected_id'], $_POST['review_action']) && $role === 'admin') {
    $review_id = (int)$_POST['review_connected_id'];
    $review_action = $_POST['review_action'];

    if ($review_id > 0 && in_array($review_action, ['accept', 'reject'], true)) {
        $actor_name = $_SESSION['fio'] ?? 'Администратор';
        if ($review_action === 'accept') {
            $upd = $pdo->prepare("UPDATE requests SET status = 'Принята', confirmed_at = NOW() WHERE id_request = ? AND status = 'Подключено'");
            $upd->execute([$review_id]);
            if ($upd->rowCount() > 0) {
                $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                $stmt_log->execute([$review_id, $actor_name, $role, "Подключение принято администратором: «Подключено» -> «Принята»"]);
                $_SESSION['flash_status'] = "Заявка №{$review_id} принята («Принята») и перенесена в «Подтверждённые».";
            }
        } else {
            $upd = $pdo->prepare("UPDATE requests SET status = 'Не принята' WHERE id_request = ? AND status = 'Подключено'");
            $upd->execute([$review_id]);
            if ($upd->rowCount() > 0) {
                $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                $stmt_log->execute([$review_id, $actor_name, $role, "Подключение отклонено администратором: «Подключено» -> «Не принята» (возврат инженеру)"]);
                $_SESSION['flash_status'] = "Заявка №{$review_id} отклонена («Не принята») и возвращена инженеру на доработку.";
            }
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    header('Location: ' . BASE_URL . '/admin/requests' . $redirect_query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_id'], $_POST['new_status'])) {
    $quick_id = (int)$_POST['quick_id'];
    $new_status = trim($_POST['new_status']);
    $allowed_statuses = ['Новая', 'В работе', 'Подключено', 'Отменена'];

    if ($quick_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $curr_stmt = $pdo->prepare("SELECT status FROM requests WHERE id_request = ? LIMIT 1");
        $curr_stmt->execute([$quick_id]);
        $old_status = $curr_stmt->fetchColumn();

        if ($old_status !== false && $old_status !== $new_status) {
            $canceled_by = ($new_status === 'Отменена') ? 'staff' : null;
            $upd = $pdo->prepare("UPDATE requests SET status = ?, is_processed = 1, canceled_by = ? WHERE id_request = ?");
            $upd->execute([$new_status, $canceled_by, $quick_id]);

            $actor_name = $_SESSION['fio'] ?? 'Сотрудник';
            $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
            $stmt_log->execute([$quick_id, $actor_name, $role, "Статус изменён: «{$old_status}» -> «{$new_status}»"]);

            $_SESSION['flash_status'] = "Статус заявки №{$quick_id} обновлён на «{$new_status}».";
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    $requests_route = ($role === 'admin') ? '/admin/requests' : '/engineer/requests';
    header('Location: ' . BASE_URL . $requests_route . $redirect_query);
    exit;
}

$search = trim($_GET['search'] ?? '');
$allowed_tabs = ['unprocessed', 'processed', 'confirmed', 'history'];
$status_filter = trim($_GET['status'] ?? 'processed');
if (!in_array($status_filter, $allowed_tabs, true)) {
    $status_filter = 'processed';
}

$counts_stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN status = 'Новая' OR (status = 'Отменена' AND is_processed = 0) THEN 1 ELSE 0 END) AS unprocessed_cnt,
        SUM(CASE WHEN status IN ('В работе', 'Подключено', 'Не принята') OR (status = 'Отменена' AND is_processed = 1 AND (canceled_by IS NULL OR canceled_by = 'staff')) THEN 1 ELSE 0 END) AS processed_cnt,
        SUM(CASE WHEN (status = 'Принята' OR (status = 'Отменена' AND canceled_by = 'client' AND is_processed = 1)) AND (confirmed_at IS NULL OR confirmed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) THEN 1 ELSE 0 END) AS confirmed_cnt
    FROM requests
");
$counts_row = $counts_stmt->fetch(PDO::FETCH_ASSOC);
$unprocessed_total = (int)($counts_row['unprocessed_cnt'] ?? 0);
$processed_total   = (int)($counts_row['processed_cnt'] ?? 0);
$confirmed_total   = (int)($counts_row['confirmed_cnt'] ?? 0);

$sql = "SELECT r.id_request, r.date_create, r.desired_date, r.comment, r.status, r.is_processed, r.canceled_by, r.confirmed_at,
               c.id_client, c.fio AS client_fio, c.address, c.phone, c.email,
               t.title AS tariff_title, t.speed, t.price
        FROM requests r
        JOIN clients c ON r.id_client = c.id_client
        JOIN tariffs t ON r.id_tariff = t.id_tariff
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (c.fio LIKE ? OR c.address LIKE ? OR c.phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY CASE
            WHEN r.status = 'Новая' THEN 1
            WHEN r.status = 'Отменена' AND r.canceled_by = 'client' AND r.is_processed = 0 THEN 2
            WHEN r.status = 'В работе' THEN 3
            WHEN r.status = 'Подключено' THEN 4
            WHEN r.status = 'Отменена' AND r.canceled_by = 'client' THEN 6
            ELSE 5
          END ASC, r.desired_date ASC, r.id_request DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заявки на подключение — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="mb-4">
        <h6 class="fw-semibold mb-1" style="color: #407dd8;">
            <?= $role === 'admin' ? 'Панель управления администратора' : 'Рабочее место специалиста' ?>
        </h6>
        <h3 class="fw-bold mb-0" style="color: #0f172a;">Заявки на подключение интернета</h3>
    </div>

    <?php if (!empty($_SESSION['flash_status'])): ?>
        <div id="status-alert" class="alert alert-success py-2 small rounded-3 mb-3" style="transition: opacity 0.4s ease;">
            <?= htmlspecialchars($_SESSION['flash_status']) ?>
        </div>
        <?php unset($_SESSION['flash_status']); ?>
    <?php endif; ?>

    <div class="card no-card-hover mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3" id="statusFilterTabs">
                <?php
                    $tabs = [
                        'unprocessed' => ['label' => 'Необработанные', 'count' => $unprocessed_total],
                        'processed'   => ['label' => 'Обработанные',   'count' => null],
                        'confirmed'   => ['label' => 'Подтверждённые', 'count' => null],
                    ];
                ?>
                <?php foreach ($tabs as $val => $info): ?>
                    <?php $is_active = ($status_filter === $val); ?>
                    <button type="button"
                            data-tab="<?= $val ?>"
                            class="filter-tab-pill <?= $is_active ? 'active' : '' ?> d-inline-flex align-items-center gap-2 px-3 py-1">
                        <span><?= $info['label'] ?></span>
                        <?php if ($info['count'] !== null && $info['count'] > 0): ?>
                            <span class="badge bg-secondary rounded-pill" style="padding: 2px 8px !important;">
                                <?= $info['count'] ?>
                            </span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
                <button type="button"
                        data-tab="history"
                        class="filter-tab-pill <?= $status_filter === 'history' ? 'active' : '' ?> d-inline-flex align-items-center gap-2 px-3 py-1 ms-md-auto">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span>История заявок</span>
                </button>
            </div>

            <div class="position-relative">
                <input type="text" id="liveSearchInput" class="form-control pe-5"
                       placeholder="Поиск по ФИО клиента, телефону или адресу подключения..."
                       value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                <button type="button" id="clearSearchBtn"
                        class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none border-0 shadow-none p-0 me-3 <?= $search === '' ? 'd-none' : '' ?>"
                        title="Очистить поиск" style="font-size: 1.25rem; line-height: 1;">
                    ×
                </button>
            </div>
        </div>
    </div>
    <div class="card no-card-hover">
        <div class="card-body p-0">
            <?php if (empty($requests)): ?>
                <p class="p-4 text-center text-muted mb-0">Заявки по заданным условиям не найдены.</p>
            <?php else: ?>
                <div class="table-responsive" style="overflow: visible;">
                    <table class="table align-middle mb-0" style="font-size: 0.92rem;">
                        <thead>
                            <tr>
                                <th class="px-2 ps-3" style="width: 48px;">№</th>
                                <th class="px-2">Клиент и комментарий</th>
                                <th class="px-2">Адрес и контакты</th>
                                <th class="px-2">Тариф</th>
                                <th class="px-2">Дата</th>
                                <th class="px-2 pe-3 <?= $role === 'admin' ? '' : 'text-end' ?>">Статус</th>
                                <?php if ($role === 'admin'): ?>
                                    <th class="px-2 pe-3 text-end">Действия</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <?php
                                    $is_client_cancel_unconfirmed = ($r['status'] === 'Отменена' && $r['canceled_by'] === 'client' && (int)$r['is_processed'] === 0);
                                    $is_client_cancel_confirmed   = ($r['status'] === 'Отменена' && $r['canceled_by'] === 'client' && (int)$r['is_processed'] === 1);
                                    $is_admin_review_connected    = ($role === 'admin' && $r['status'] === 'Подключено');
                                    $is_engineer_rejected         = ($role === 'engineer' && $r['status'] === 'Не принята');
                                    $is_final_confirmed           = ($r['status'] === 'Принята' || $is_client_cancel_confirmed);
                                    $is_unprocessed               = ($r['status'] === 'Новая' || $is_client_cancel_unconfirmed);
                                    $is_expired_confirmed         = (!empty($r['confirmed_at']) && strtotime($r['confirmed_at']) < strtotime('-7 days'));

                                    $available_transitions = [];
                                    if ($r['status'] === 'Новая') {
                                        $available_transitions = ['В работе'];
                                    } elseif ($r['status'] === 'В работе') {
                                        $available_transitions = ['Подключено', 'Отменена'];
                                    } elseif ($r['status'] === 'Не принята' && $role !== 'admin') {
                                        $available_transitions = ['В работе'];
                                    } elseif (($r['status'] === 'Подключено' && $role !== 'admin') || ($r['status'] === 'Отменена' && !$is_client_cancel_confirmed)) {
                                        $available_transitions = ['В работе'];
                                    }
                                ?>
                                <tr data-status="<?= htmlspecialchars($r['status']) ?>"
                                    data-processed="<?= (int)$r['is_processed'] ?>"
                                    data-canceled-by="<?= htmlspecialchars($r['canceled_by'] ?? '') ?>"
                                    data-expired="<?= $is_expired_confirmed ? '1' : '0' ?>"
                                    class="<?= ($is_unprocessed || $is_admin_review_connected || $is_engineer_rejected) ? 'row-new-request' : '' ?>">
                                    <td class="fw-bold px-2 ps-3">#<?= (int)$r['id_request'] ?></td>
                                    <td class="px-2" style="white-space: normal;">
                                        <div>
                                            <span class="fw-bold text-dark row-hover-item"><?= htmlspecialchars($r['client_fio']) ?></span>
                                        </div>
                                      <?php if (!empty($r['comment'])): ?>
                                          <div class="mt-1">
                                              <span class="small text-dark row-hover-item font-comfortaa">Комментарий: <?= htmlspecialchars($r['comment']) ?></span>
                                          </div>
                                      <?php endif; ?>
                                    </td>
                                    <td class="px-2" style="white-space: normal;">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span><?= htmlspecialchars($r['address']) ?></span>
                                            <button type="button"
                                                    class="copy-address-btn"
                                                    data-copy="<?= htmlspecialchars($r['address']) ?>"
                                                    title="Скопировать адрес">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                </svg>
                                                <span class="copy-label d-none">Скопировано</span>
                                            </button>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                            <span class="small text-muted"><?= htmlspecialchars($r['phone']) ?></span>
                                            <button type="button"
                                                    class="copy-address-btn"
                                                    data-copy="<?= htmlspecialchars($r['phone']) ?>"
                                                    title="Скопировать телефон">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                </svg>
                                                <span class="copy-label d-none">Скопировано</span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-2 text-nowrap">
                                        <div class="row-hover-item">
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($r['tariff_title']) ?></div>
                                            <div class="small text-muted"><?= (int)$r['speed'] ?> Мбит/с • <?= number_format($r['price'], 0, '', ' ') ?> ₽</div>
                                        </div>
                                    </td>
                                    <td class="px-2 text-nowrap">
                                        <span class="row-hover-item"><?= date('d.m.Y', strtotime($r['desired_date'])) ?></span>
                                    </td>
                                    <td class="px-2 pe-3 text-nowrap <?= $role === 'admin' ? '' : 'text-end' ?>">
                                        <?php if ($is_client_cancel_unconfirmed): ?>
                                            <form method="POST" class="m-0 d-inline status-change-form">
                                                <input type="hidden" name="confirm_client_cancel_id" value="<?= (int)$r['id_request'] ?>">
                                                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">
                                                <button type="submit" class="btn status-badge-btn confirm-cancel-btn" title="Подтвердить отмену заявки клиентом">
                                                    <span class="default-text">Отменена</span>
                                                    <span class="hover-text">Подтвердить</span>
                                                </button>
                                            </form>
                                        <?php elseif ($is_admin_review_connected): ?>
                                            <div class="position-relative d-inline-block status-picker">
                                                <button type="button"
                                                        class="btn status-badge-btn dropdown-toggle status-picker-btn"
                                                        title="Проверить и подтвердить или отклонить подключение">
                                                    Подключено
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end status-dropdown-menu">
                                                    <li>
                                                        <form method="POST" class="m-0 status-change-form">
                                                            <input type="hidden" name="review_connected_id" value="<?= (int)$r['id_request'] ?>">
                                                            <input type="hidden" name="review_action" value="accept">
                                                            <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">
                                                            <button type="submit" class="dropdown-item status-dropdown-item">
                                                                <span>Принять</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" class="m-0 status-change-form">
                                                            <input type="hidden" name="review_connected_id" value="<?= (int)$r['id_request'] ?>">
                                                            <input type="hidden" name="review_action" value="reject">
                                                            <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">
                                                            <button type="submit" class="dropdown-item status-dropdown-item text-danger">
                                                                <span>Отклонить</span>
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        <?php elseif ($is_final_confirmed): ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($r['status']) ?></span>
                                        <?php elseif (!empty($available_transitions)): ?>
                                            <div class="position-relative d-inline-block status-picker">
                                                <button type="button"
                                                        class="btn status-badge-btn dropdown-toggle status-picker-btn"
                                                        title="Нажмите, чтобы изменить статус">
                                                    <?= htmlspecialchars($r['status']) ?>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end status-dropdown-menu">
                                                    <?php foreach ($available_transitions as $st_name): ?>
                                                        <li>
                                                            <form method="POST" class="m-0 status-change-form">
                                                                <input type="hidden" name="quick_id" value="<?= (int)$r['id_request'] ?>">
                                                                <input type="hidden" name="new_status" value="<?= $st_name ?>">
                                                                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">
                                                                <button type="submit" class="dropdown-item status-dropdown-item">
                                                                    <span><?= $st_name ?></span>
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($r['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($role === 'admin'): ?>
                                        <td class="px-2 pe-3 text-end">
                                            <?php if (!$is_final_confirmed): ?>
                                                <a href="<?= BASE_URL ?>/delete.php?id=<?= (int)$r['id_request'] ?>" 
                                                   class="btn-delete-icon"
                                                   title="Удалить заявку №<?= (int)$r['id_request'] ?>"
                                                   aria-label="Удалить заявку №<?= (int)$r['id_request'] ?>"
                                                   onclick="return confirm('Удалить заявку №<?= (int)$r['id_request'] ?>?');">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                                    </svg>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('.status-picker-btn');
        if (toggleBtn) {
            e.preventDefault();
            e.stopPropagation();
            const picker = toggleBtn.closest('.status-picker');
            const menu = picker ? picker.querySelector('.status-dropdown-menu') : null;
            const isOpen = menu && menu.style.display === 'block';

            document.querySelectorAll('.status-dropdown-menu').forEach(m => {
                m.style.display = 'none';
            });

            if (menu && !isOpen) {
                menu.style.display = 'block';
                menu.style.position = 'absolute';
                menu.style.right = '0';
                menu.style.top = 'calc(100% + 6px)';
                menu.style.zIndex = '1060';
            }
            return;
        }

        if (!e.target.closest('.status-dropdown-menu')) {
            document.querySelectorAll('.status-dropdown-menu').forEach(m => {
                m.style.display = 'none';
            });
        }
    });

    setTimeout(() => {
        const alertBox = document.getElementById('status-alert');
        if (alertBox) {
            alertBox.style.opacity = '0';
            setTimeout(() => alertBox.remove(), 400);
        }
    }, 3000);

    const searchInput = document.getElementById('liveSearchInput');
    const clearBtn = document.getElementById('clearSearchBtn');
    const tabsContainer = document.getElementById('statusFilterTabs');
    const tableBody = document.querySelector('.table tbody');

    if (tableBody) {
        const table = tableBody.closest('table');
        const tfoot = document.createElement('tfoot');
        tfoot.className = 'd-none';
        tfoot.innerHTML = '<tr><td colspan="7" class="p-4 text-center text-muted border-0">Заявки по заданным условиям не найдены.</td></tr>';
        table.appendChild(tfoot);

        const allowedTabs = ['unprocessed', 'processed', 'confirmed', 'history'];
        const urlTab = new URLSearchParams(window.location.search).get('status');
        let activeTab = allowedTabs.includes(urlTab) ? urlTab : 'processed';

        const matchTab = (rowStatus, isProcessed, canceledBy, isExpired) => {
            const isConfirmedItem = rowStatus === 'Принята' || (rowStatus === 'Отменена' && isProcessed === '1' && canceledBy === 'client');
            if (activeTab === 'unprocessed') return rowStatus === 'Новая' || (rowStatus === 'Отменена' && isProcessed === '0');
            if (activeTab === 'processed') return rowStatus === 'В работе' || rowStatus === 'Подключено' || rowStatus === 'Не принята' || (rowStatus === 'Отменена' && isProcessed === '1' && canceledBy !== 'client');
            if (activeTab === 'confirmed') return isConfirmedItem && isExpired !== '1';
            if (activeTab === 'history') return isConfirmedItem && isExpired === '1';
            return true;
        };
        const applyAllFilters = () => {
            const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            if (clearBtn) clearBtn.classList.toggle('d-none', query === '');

            const rows = Array.from(tableBody.querySelectorAll('tr'));
            let visibleCount = 0;
            let lastVisibleRow = null;

            rows.forEach(row => {
                row.classList.remove('is-last-visible');
                const textMatch = row.textContent.toLowerCase().includes(query);
                const tabMatch = matchTab(
                    row.dataset.status || '',
                    row.dataset.processed || '0',
                    row.dataset.canceledBy || '',
                    row.dataset.expired || '0'
                );
                const isVisible = textMatch && tabMatch;
                row.classList.toggle('d-none', !isVisible);
                if (isVisible) {
                    visibleCount++;
                    lastVisibleRow = row;
                }
            });

            if (lastVisibleRow) lastVisibleRow.classList.add('is-last-visible');
            tfoot.classList.toggle('d-none', visibleCount > 0);
        };

        if (tabsContainer) {
            tabsContainer.addEventListener('click', (e) => {
                const tabBtn = e.target.closest('[data-tab]');
                if (!tabBtn) return;

                const clickedTab = tabBtn.dataset.tab;
                if (activeTab === clickedTab) return;
                activeTab = clickedTab;

                tabsContainer.querySelectorAll('[data-tab]').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.tab === activeTab);
                });

                const baseRequestsUrl = '<?= BASE_URL . ($role === 'admin' ? '/admin/requests' : '/engineer/requests') ?>';
                const newUrl = activeTab === 'processed' ? baseRequestsUrl : `${baseRequestsUrl}?status=${encodeURIComponent(activeTab)}`;
                window.history.replaceState({}, '', newUrl);
                document.querySelectorAll('.status-change-form input[name="return_tab"]').forEach(inp => {
                    inp.value = activeTab;
                });

                applyAllFilters();
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyAllFilters);
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                applyAllFilters();
                searchInput.focus();
            });
        }

        applyAllFilters();
    }

    document.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('.copy-address-btn');
        if (!copyBtn) return;

        const addressText = copyBtn.dataset.copy || '';
        const label = copyBtn.querySelector('.copy-label');

        navigator.clipboard.writeText(addressText).then(() => {
            copyBtn.classList.add('copied');
            if (label) label.classList.remove('d-none');

            setTimeout(() => {
                copyBtn.classList.remove('copied');
                if (label) label.classList.add('d-none');
            }, 1500);
        });
    });
</script>
</body>
</html>

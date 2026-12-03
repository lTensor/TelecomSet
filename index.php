<?php
require 'db.php';

if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: ' . BASE_URL . '/client');
    exit;
}

$role = $_SESSION['role'] ?? 'engineer';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_request_id'], $_POST['review_action']) && $role === 'admin') {
    $review_id = (int)$_POST['review_request_id'];
    $review_action = $_POST['review_action'];

    if ($review_id > 0 && in_array($review_action, ['accept', 'reject'], true)) {
        $curr_stmt = $pdo->prepare("SELECT status, is_processed FROM requests WHERE id_request = ? AND is_archived = 0 LIMIT 1");
        $curr_stmt->execute([$review_id]);
        $curr_row = $curr_stmt->fetch(PDO::FETCH_ASSOC);

        if ($curr_row) {
            $actor_name = $_SESSION['fio'] ?? 'Администратор';
            $curr_status = $curr_row['status'];

            if ($curr_status === 'Подключено') {
                if ($review_action === 'accept') {
                    $upd = $pdo->prepare("UPDATE requests SET status = 'Принята', is_processed = 1, confirmed_at = NOW() WHERE id_request = ?");
                    $upd->execute([$review_id]);
                    $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                    $stmt_log->execute([$review_id, $actor_name, $role, "Подключение принято администратором: «Подключено» -> «Принята»"]);
                    $_SESSION['flash_status'] = "Заявка №{$review_id} принята («Принята») и перенесена в «Подтверждённые».";
                } else {
                    $upd = $pdo->prepare("UPDATE requests SET status = 'Не принята', is_processed = 0 WHERE id_request = ?");
                    $upd->execute([$review_id]);
                    $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                    $stmt_log->execute([$review_id, $actor_name, $role, "Подключение отклонено администратором: «Подключено» -> «Не принята» (возврат инженеру)"]);
                    $_SESSION['flash_status'] = "Заявка №{$review_id} отклонена («Не принята») и возвращена инженеру.";
                }
            } elseif ($curr_status === 'Отменена' && (int)$curr_row['is_processed'] === 0) {
                if ($review_action === 'accept') {
                    $upd = $pdo->prepare("UPDATE requests SET is_processed = 1, confirmed_at = NOW() WHERE id_request = ?");
                    $upd->execute([$review_id]);
                    $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                    $stmt_log->execute([$review_id, $actor_name, $role, "Отмена заявки подтверждена администратором"]);
                    $_SESSION['flash_status'] = "Отмена заявки №{$review_id} подтверждена и перенесена в «Подтверждённые».";
                } else {
                    $upd = $pdo->prepare("UPDATE requests SET status = 'В работе', is_processed = 1 WHERE id_request = ?");
                    $upd->execute([$review_id]);
                    $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
                    $stmt_log->execute([$review_id, $actor_name, $role, "Отмена заявки отклонена администратором: «Отменена» -> «В работе»"]);
                    $_SESSION['flash_status'] = "Отмена заявки №{$review_id} отклонена — заявка возвращена в работу.";
                }
            }
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    header('Location: ' . BASE_URL . '/admin/requests' . $redirect_query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_request_id']) && $role === 'admin') {
    $archive_id = (int)$_POST['archive_request_id'];

    if ($archive_id > 0) {
        $upd = $pdo->prepare("
            UPDATE requests
            SET is_archived = 1
            WHERE id_request = ?
              AND is_archived = 0
              AND (status = 'Принята' OR (status = 'Отменена' AND is_processed = 1))
        ");
        $upd->execute([$archive_id]);

        if ($upd->rowCount() > 0) {
            $actor_name = $_SESSION['fio'] ?? 'Администратор';
            $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, 'admin', ?)");
            $stmt_log->execute([$archive_id, $actor_name, "Заявка перенесена в архив (историю заявок)"]);

            $_SESSION['flash_status'] = "Заявка №{$archive_id} перенесена в «Историю заявок».";
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    header('Location: ' . BASE_URL . '/admin/requests' . $redirect_query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_id'], $_POST['new_status']) && $role === 'engineer') {
    $quick_id = (int)$_POST['quick_id'];
    $new_status = trim($_POST['new_status']);
    $allowed_statuses = ['В работе', 'Подключено', 'Отменена'];

    if ($quick_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $curr_stmt = $pdo->prepare("SELECT status FROM requests WHERE id_request = ? AND is_archived = 0 LIMIT 1");
        $curr_stmt->execute([$quick_id]);
        $old_status = $curr_stmt->fetchColumn();

        if ($old_status !== false && $old_status !== $new_status) {
            $is_proc = ($new_status === 'Отменена') ? 0 : 1;
            $upd = $pdo->prepare("UPDATE requests SET status = ?, is_processed = ? WHERE id_request = ?");
            $upd->execute([$new_status, $is_proc, $quick_id]);

            $actor_name = $_SESSION['fio'] ?? 'Инженер';
            $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, ?, ?)");
            $stmt_log->execute([$quick_id, $actor_name, $role, "Статус изменён: «{$old_status}» -> «{$new_status}»"]);

            $_SESSION['flash_status'] = "Статус заявки №{$quick_id} обновлён на «{$new_status}».";
        }
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    header('Location: ' . BASE_URL . '/engineer/requests' . $redirect_query);
    exit;
}

$search = trim($_GET['search'] ?? '');
$allowed_tabs = ($role === 'admin')
    ? ['unprocessed', 'processed', 'pending', 'confirmed', 'history']
    : ['unprocessed', 'processed', 'confirmed', 'history'];
$status_filter = trim($_GET['status'] ?? 'processed');
if (!in_array($status_filter, $allowed_tabs, true)) {
    $status_filter = 'processed';
}

$counts_stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN is_archived = 0 AND status IN ('Новая', 'Не принята') THEN 1 ELSE 0 END) AS unprocessed_cnt,
        SUM(CASE WHEN is_archived = 0 AND (status = 'Подключено' OR (status = 'Отменена' AND is_processed = 0)) THEN 1 ELSE 0 END) AS pending_cnt
    FROM requests
");
$counts_row = $counts_stmt->fetch(PDO::FETCH_ASSOC);
$unprocessed_total = (int)($counts_row['unprocessed_cnt'] ?? 0);
$pending_total     = (int)($counts_row['pending_cnt'] ?? 0);

$sql = "SELECT r.id_request, r.date_create, r.desired_date, r.comment, r.status, r.is_processed, r.confirmed_at, r.is_archived,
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
            WHEN r.status = 'Не принята' THEN 2
            WHEN r.status = 'В работе' THEN 3
            WHEN r.status = 'Подключено' THEN 4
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
                    ];
                    if ($role === 'admin') {
                        $tabs['pending'] = ['label' => 'Ждут подтверждения', 'count' => $pending_total];
                    }
                    $tabs['confirmed'] = ['label' => 'Подтверждённые', 'count' => null];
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
                    <table class="table align-middle mb-0 requests-fixed-table" style="font-size: 0.92rem;">
                        <colgroup>
                            <col style="width: 54px;">
                            <col style="width: 27%;">
                            <col style="width: 24%;">
                            <col style="width: 17%;">
                            <col style="width: 105px;">
                            <col style="width: 235px;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="px-2 ps-3 text-center">№</th>
                                <th class="px-2 text-center">Клиент и комментарий</th>
                                <th class="px-2 text-center">Адрес и контакты</th>
                                <th class="px-2 text-center">Тариф</th>
                                <th class="px-2 text-center">Дата</th>
                                <th class="px-2 pe-3 text-center">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <?php
                                    $is_archived          = ((int)$r['is_archived'] === 1);
                                    $is_pending_review    = (!$is_archived && ($r['status'] === 'Подключено' || ($r['status'] === 'Отменена' && (int)$r['is_processed'] === 0)));
                                    $is_admin_review_item = ($role === 'admin' && $is_pending_review);
                                    $is_final_confirmed   = ($r['status'] === 'Принята' || ($r['status'] === 'Отменена' && (int)$r['is_processed'] === 1));
                                    $is_take_to_work      = (!$is_archived && $role === 'engineer' && in_array($r['status'], ['Новая', 'Не принята'], true));
                                    $is_unprocessed       = (!$is_archived && in_array($r['status'], ['Новая', 'Не принята'], true));
                                    $is_expired_confirmed = (!empty($r['confirmed_at']) && strtotime($r['confirmed_at']) < strtotime('-7 days'));

                                    $available_transitions = [];
                                    if (!$is_archived && !$is_take_to_work && $role === 'engineer' && $r['status'] === 'В работе') {
                                        $available_transitions = ['Подключено', 'Отменена'];
                                    }
                                ?>
                                <tr data-status="<?= htmlspecialchars($r['status']) ?>"
                                    data-processed="<?= (int)$r['is_processed'] ?>"
                                    data-expired="<?= $is_expired_confirmed ? '1' : '0' ?>"
                                    data-archived="<?= $is_archived ? '1' : '0' ?>"
                                    class="<?= ($is_unprocessed || $is_admin_review_item) ? 'row-new-request' : '' ?>">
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
                                    <td class="px-2 pe-3 text-nowrap text-center">
                                        <?php if ($is_take_to_work): ?>
                                            <form method="POST" class="m-0 d-inline status-change-form">
                                                <input type="hidden" name="quick_id" value="<?= (int)$r['id_request'] ?>">
                                                <input type="hidden" name="new_status" value="В работе">
                                                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">
                                                <button type="submit" class="btn status-badge-btn confirm-cancel-btn take-work-btn" title="Взять заявку в работу">
                                                    <span class="default-text"><?= htmlspecialchars($r['status']) ?></span>
                                                    <span class="hover-text">Взять в работу</span>
                                                </button>
                                            </form>
                                        <?php elseif ($is_admin_review_item): ?>
                                            <form method="POST" class="m-0 d-inline-flex align-items-center justify-content-center gap-2 status-change-form dual-review-form">
                                                <input type="hidden" name="review_request_id" value="<?= (int)$r['id_request'] ?>">
                                                <input type="hidden" name="review_action" value="" class="js-review-action-input">
                                                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">

                                                <button type="button"
                                                        class="btn action-pill-btn action-pill-accept js-dual-action-btn"
                                                        data-action="accept"
                                                        title="Подтвердить заявку">
                                                    <span class="default-text">Подтвердить</span>
                                                    <span class="hover-text">Подтвердить?</span>
                                                    <span class="armed-icon">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                    </span>
                                                </button>

                                                <button type="button"
                                                        class="btn action-pill-btn action-pill-reject js-dual-action-btn"
                                                        data-action="reject"
                                                        title="Отклонить заявку">
                                                    <span class="default-text">Отклонить</span>
                                                    <span class="hover-text">Отклонить?</span>
                                                    <span class="armed-icon">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                    </span>
                                                </button>
                                            </form>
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
                                        <?php elseif ($role === 'admin' && $is_final_confirmed && !$is_archived): ?>
                                            <form method="POST" class="m-0 d-inline-flex align-items-center justify-content-center status-change-form dual-review-form">
                                                <input type="hidden" name="archive_request_id" value="<?= (int)$r['id_request'] ?>">
                                                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($status_filter) ?>">

                                                <button type="button"
                                                        class="btn action-pill-btn action-pill-archive js-dual-action-btn"
                                                        title="Перенести заявку в историю заявок">
                                                    <span class="default-text">Архивировать</span>
                                                    <span class="hover-text">Архивировать?</span>
                                                    <span class="armed-icon">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                    </span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($r['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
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

    document.addEventListener('click', (e) => {
        const actionBtn = e.target.closest('.js-dual-action-btn');
        if (actionBtn) {
            e.preventDefault();
            e.stopPropagation();

            const form = actionBtn.closest('.dual-review-form');
            if (actionBtn.classList.contains('is-armed')) {
                const actionInput = form.querySelector('.js-review-action-input');
                if (actionInput) {
                    actionInput.value = actionBtn.dataset.action || '';
                }
                form.submit();
                return;
            }

            document.querySelectorAll('.js-dual-action-btn.is-armed').forEach(btn => {
                btn.classList.remove('is-armed');
            });
            actionBtn.classList.add('is-armed');
            return;
        }

        document.querySelectorAll('.js-dual-action-btn.is-armed').forEach(btn => {
            btn.classList.remove('is-armed');
        });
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
        tfoot.innerHTML = '<tr><td colspan="6" class="p-4 text-center text-muted border-0">Заявки по заданным условиям не найдены.</td></tr>';
        table.appendChild(tfoot);

        const isAdminRole = <?= $role === 'admin' ? 'true' : 'false' ?>;
        const allowedTabs = isAdminRole
            ? ['unprocessed', 'processed', 'pending', 'confirmed', 'history']
            : ['unprocessed', 'processed', 'confirmed', 'history'];
        const urlTab = new URLSearchParams(window.location.search).get('status');
        let activeTab = allowedTabs.includes(urlTab) ? urlTab : 'processed';

        const matchTab = (rowStatus, isProcessed, isExpired, isArchived) => {
            if (isArchived === '1') {
                return activeTab === 'history';
            }
            const isPendingItem = rowStatus === 'Подключено' || (rowStatus === 'Отменена' && isProcessed === '0');
            const isConfirmedItem = rowStatus === 'Принята' || (rowStatus === 'Отменена' && isProcessed === '1');

            if (activeTab === 'unprocessed') return rowStatus === 'Новая' || rowStatus === 'Не принята';
            if (activeTab === 'processed') {
                if (isAdminRole) return rowStatus === 'В работе';
                return rowStatus === 'В работе' || isPendingItem;
            }
            if (activeTab === 'pending') return isPendingItem;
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
                    row.dataset.expired || '0',
                    row.dataset.archived || '0'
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
                document.querySelectorAll('.archive-request-link').forEach(link => {
                    const baseHref = link.getAttribute('href').split('?')[0];
                    const idParam = new URLSearchParams(link.search).get('id');
                    link.setAttribute('href', `${baseHref}?id=${encodeURIComponent(idParam)}&status=${encodeURIComponent(activeTab)}`);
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

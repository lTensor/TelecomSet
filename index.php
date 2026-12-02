<?php
session_start();
require 'db.php';

// Гостей и клиентов отправляем на публичную главную страницу с тарифами
if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: client_portal.php');
    exit;
}

$role = $_SESSION['role'] ?? 'engineer';

// Быстрая смена статуса заявки в 1 клик
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_id'], $_POST['new_status'])) {
    $quick_id = (int)$_POST['quick_id'];
    $new_status = trim($_POST['new_status']);
    $allowed_statuses = ['Новая', 'В работе', 'Подключено', 'Отменена'];

    if ($quick_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $upd = $pdo->prepare("UPDATE requests SET status = ? WHERE id_request = ?");
        $upd->execute([$new_status, $quick_id]);
        $_SESSION['flash_status'] = "Статус заявки №{$quick_id} обновлён на «{$new_status}».";
    }

    $return_tab = trim($_POST['return_tab'] ?? '');
    $redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
    header('Location: index.php' . $redirect_query);
    exit;
}

// Получаем параметры поиска и фильтрации из адресной строки (GET)
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

// Подсчитываем количество заявок по каждому статусу для плашек-фильтров
$counts_stmt = $pdo->query("SELECT status, COUNT(*) AS cnt FROM requests GROUP BY status");
$status_counts = [
    'Новая'      => 0,
    'В работе'   => 0,
    'Подключено' => 0,
    'Отменена'   => 0
];
$total_count = 0;
foreach ($counts_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $st = $row['status'];
    $cnt = (int)$row['cnt'];
    if (isset($status_counts[$st])) {
        $status_counts[$st] = $cnt;
    }
    $total_count += $cnt;
}

// Базовый SQL-запрос: подтягиваем также E-mail клиента и количество его заявок для модальной карточки
$sql = "SELECT r.id_request, r.date_create, r.desired_date, r.comment, r.status,
               c.id_client, c.fio AS client_fio, c.address, c.phone, c.email,
               (SELECT COUNT(*) FROM requests r2 WHERE r2.id_client = c.id_client) AS client_orders_count,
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

// Умная сортировка: сначала Новые, затем В работе, ниже Подключено и Отменена
$sql .= " ORDER BY CASE r.status
            WHEN 'Новая' THEN 1
            WHEN 'В работе' THEN 2
            WHEN 'Подключено' THEN 3
            ELSE 4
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
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h6 class="fw-semibold mb-1" style="color: #407dd8;">Рабочее место специалиста</h6>
            <h3 class="fw-bold mb-0" style="color: #0f172a;">Заявки на подключение интернета</h3>
        </div>
        <?php if ($role === 'admin'): ?>
            <a href="add.php" class="btn btn-primary px-3">+ Новая заявка</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['flash_status'])): ?>
        <div id="status-alert" class="alert alert-success py-2 small rounded-3 mb-3" style="transition: opacity 0.4s ease;">
            <?= htmlspecialchars($_SESSION['flash_status']) ?>
        </div>
        <?php unset($_SESSION['flash_status']); ?>
    <?php endif; ?>
    <!-- Панель фильтров-счётчиков и мгновенного поиска -->
    <div class="card no-card-hover mb-4">
        <div class="card-body p-3">
                       <!-- Кликабельные плашки-счётчики разделов + История заявок справа -->
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3" id="statusFilterTabs">
                <?php
                    $processed_total = $status_counts['В работе'] + $status_counts['Подключено'] + $status_counts['Отменена'];
                    $tabs = [
                        'unprocessed' => ['label' => 'Необработанные', 'count' => $status_counts['Новая']],
                        'processed'   => ['label' => 'Обработанные',   'count' => $processed_total],
                        'confirmed'   => ['label' => 'Подтверждённые', 'count' => 0],
                    ];
                ?>
                <?php foreach ($tabs as $val => $info): ?>
                    <?php $is_active = ($status_filter === $val); ?>
                    <button type="button"
                            data-tab="<?= $val ?>"
                            class="filter-tab-pill <?= $is_active ? 'active' : '' ?> d-inline-flex align-items-center gap-2 px-3 py-1">
                        <span><?= $info['label'] ?></span>
                        <span class="badge bg-secondary rounded-pill" style="padding: 2px 8px !important;">
                            <?= $info['count'] ?>
                        </span>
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

            <!-- Строка мгновенного поиска (без кнопок «Найти» и «Сброс») -->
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

     <!-- Таблица заявок -->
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
                                <th class="px-2">Клиент и контакты</th>
                                <th class="px-2">Адрес подключения</th>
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
                                    $is_finished = in_array($r['status'], ['Подключено', 'Отменена'], true);
                                    $status_classes = [
                                        'Новая'      => 'status-new',
                                        'В работе'   => 'status-work',
                                        'Подключено' => 'status-done',
                                        'Отменена'   => 'status-cancel'
                                    ];
                                    $btn_status_class = $status_classes[$r['status']] ?? 'status-new';
                                ?>
                                <tr data-status="<?= htmlspecialchars($r['status']) ?>" class="<?= $r['status'] === 'Новая' ? 'row-new-request' : '' ?>">
                                    <td class="fw-bold px-2 ps-3">#<?= (int)$r['id_request'] ?></td>
                                    <td class="px-2" style="white-space: normal;">
                                        <a href="edit.php?id=<?= (int)$r['id_request'] ?>"
                                           class="client-cell-link"
                                           title="Открыть и изменить заявку №<?= (int)$r['id_request'] ?>">
                                            <div class="fw-bold text-dark client-name"><?= htmlspecialchars($r['client_fio']) ?></div>
                                            <div class="small text-muted client-phone"><?= htmlspecialchars($r['phone']) ?></div>
                                        </a>
                                    </td>
                                    <td class="px-2" style="white-space: normal;">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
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
                                        <?php if (!empty($r['comment'])): ?>
                                            <div class="small mt-1" style="color: #407dd8;">Комментарий: <?= htmlspecialchars($r['comment']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-2 text-nowrap">
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($r['tariff_title']) ?></div>
                                        <div class="small text-muted"><?= (int)$r['speed'] ?> Мбит/с • <?= number_format($r['price'], 0, '', ' ') ?> ₽</div>
                                    </td>
                                    <td class="px-2 text-nowrap"><?= date('d.m.Y', strtotime($r['desired_date'])) ?></td>
                                                                        <td class="px-2 pe-3 text-nowrap <?= $role === 'admin' ? '' : 'text-end' ?>">
                                        <?php
                                            $available_transitions = [];
                                            if ($r['status'] === 'Новая') {
                                                $available_transitions = ['В работе'];
                                            } elseif ($r['status'] === 'В работе') {
                                                $available_transitions = ['Подключено', 'Отменена'];
                                            } elseif ($r['status'] === 'Подключено' || $r['status'] === 'Отменена') {
                                                $available_transitions = ['В работе'];
                                            }
                                        ?>
                                        <?php if (!empty($available_transitions)): ?>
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
                                            <a href="delete.php?id=<?= (int)$r['id_request'] ?>" 
                                               class="btn btn-sm btn-outline-danger text-nowrap px-2"
                                               onclick="return confirm('Удалить заявку №<?= (int)$r['id_request'] ?>?');">
                                                Удалить
                                            </a>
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
    // Открытие и закрытие всплывающего меню статуса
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

    // Плавное скрытие уведомления об изменении статуса
    setTimeout(() => {
        const alertBox = document.getElementById('status-alert');
        if (alertBox) {
            alertBox.style.opacity = '0';
            setTimeout(() => alertBox.remove(), 400);
        }
    }, 3000);

    // Мгновенная фильтрация по вкладкам и строке поиска без перезагрузки страницы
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

        let activeTab = new URLSearchParams(window.location.search).get('status') || '';

        const matchTab = (rowStatus) => {
            if (activeTab === 'unprocessed') return rowStatus === 'Новая';
            if (activeTab === 'processed') return rowStatus === 'В работе' || rowStatus === 'Подключено' || rowStatus === 'Отменена';
            if (activeTab === 'confirmed') return false;
            if (activeTab === 'history') return false;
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
                const tabMatch = matchTab(row.dataset.status || '');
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
                activeTab = (activeTab === clickedTab) ? '' : clickedTab;

                tabsContainer.querySelectorAll('[data-tab]').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.tab === activeTab);
                });

                const newUrl = activeTab ? `index.php?status=${encodeURIComponent(activeTab)}` : 'index.php';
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
        // Копирование адреса подключения в буфер обмена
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

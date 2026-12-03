<?php
require 'db.php';

if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: client_portal.php');
    exit;
}

$role = $_SESSION['role'] ?? 'engineer';

$role_badges = [
    'admin'    => 'Администратор',
    'engineer' => 'Инженер',
    'client'   => 'Клиент'
];

$stmt = $pdo->query("
    SELECT l.id_log, l.id_request, l.actor_name, l.actor_role, l.action_text, l.created_at,
           c.fio AS client_fio
    FROM request_logs l
    LEFT JOIN requests r ON l.id_request = r.id_request
    LEFT JOIN clients c ON r.id_client = c.id_client
    ORDER BY l.created_at DESC, l.id_log DESC
");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Журнал изменений — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="mb-4">
        <h6 class="fw-semibold mb-1" style="color: #407dd8;">Аудит и отслеживание</h6>
        <h3 class="fw-bold mb-0" style="color: #0f172a;">Журнал изменений заявок</h3>
    </div>

    <div class="card no-card-hover mb-4">
        <div class="card-body p-3">
            <div class="position-relative">
                <input type="text" id="liveLogSearchInput" class="form-control pe-5"
                       placeholder="Поиск по номеру заявки, клиенту, сотруднику или событию..."
                       autocomplete="off">
                <button type="button" id="clearLogSearchBtn"
                        class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none border-0 shadow-none p-0 me-3 d-none"
                        title="Очистить поиск" style="font-size: 1.25rem; line-height: 1;">
                    ×
                </button>
            </div>
        </div>
    </div>

    <div class="card no-card-hover">
        <div class="card-body p-0">
            <?php if (empty($logs)): ?>
                <p class="p-4 text-center text-muted mb-0">Записей в журнале изменений пока нет.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 0.92rem;">
                        <thead>
                            <tr>
                                <th class="px-2 ps-3" style="width: 155px;">Дата и время</th>
                                <th class="px-2" style="width: 95px;">Заявка</th>
                                <th class="px-2">Клиент</th>
                                <th class="px-2">Кто изменил</th>
                                <th class="px-2 pe-3">Событие</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody">
                            <?php foreach ($logs as $index => $log): ?>
                                <?php
                                    $is_last = ($index === count($logs) - 1);
                                    $actor_role_label = $role_badges[$log['actor_role']] ?? 'Пользователь';
                                ?>
                                <tr class="<?= $is_last ? 'is-last-visible' : '' ?>">
                                    <td class="px-2 ps-3 text-nowrap text-muted">
                                        <?= date('d.m.Y H:i', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td class="px-2 fw-bold">
                                        <a href="edit.php?id=<?= (int)$log['id_request'] ?>" class="text-decoration-none">
                                            #<?= (int)$log['id_request'] ?>
                                        </a>
                                    </td>
                                    <td class="px-2">
                                        <?= htmlspecialchars($log['client_fio'] ?? 'Клиент удалён') ?>
                                    </td>
                                    <td class="px-2">
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($log['actor_name']) ?></span>
                                        <span class="badge bg-secondary ms-1"><?= $actor_role_label ?></span>
                                    </td>
                                    <td class="px-2 pe-3">
                                        <?= htmlspecialchars($log['action_text']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot id="emptyLogsFoot" class="d-none">
                            <tr>
                                <td colspan="5" class="p-4 text-center text-muted border-0">Записи по вашему запросу не найдены.</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const logSearch = document.getElementById('liveLogSearchInput');
    const clearLogBtn = document.getElementById('clearLogSearchBtn');
    const logsBody = document.getElementById('logsTableBody');
    const emptyLogsFoot = document.getElementById('emptyLogsFoot');

    if (logSearch && logsBody) {
        const filterLogs = () => {
            const query = logSearch.value.trim().toLowerCase();
            if (clearLogBtn) clearLogBtn.classList.toggle('d-none', query === '');

            const rows = Array.from(logsBody.querySelectorAll('tr'));
            let visibleCount = 0;
            let lastRow = null;

            rows.forEach(row => {
                row.classList.remove('is-last-visible');
                const isMatch = row.textContent.toLowerCase().includes(query);
                row.classList.toggle('d-none', !isMatch);
                if (isMatch) {
                    visibleCount++;
                    lastRow = row;
                }
            });

            if (lastRow) lastRow.classList.add('is-last-visible');
            if (emptyLogsFoot) emptyLogsFoot.classList.toggle('d-none', visibleCount > 0);
        };

        logSearch.addEventListener('input', filterLogs);
        if (clearLogBtn) {
            clearLogBtn.addEventListener('click', () => {
                logSearch.value = '';
                filterLogs();
                logSearch.focus();
            });
        }
    }
</script>
</body>
</html>

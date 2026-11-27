<?php
session_start();
require 'db.php';

// Гостей и клиентов отправляем на публичную главную страницу с тарифами
if (!isset($_SESSION['id_employee']) || ($_SESSION['role'] ?? '') === 'client') {
    header('Location: client_portal.php');
    exit;
}

$role = $_SESSION['role'] ?? 'engineer';

// Получаем параметры поиска и фильтрации из адресной строки (GET)
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

// Базовый SQL-запрос с объединением таблиц заявок, клиентов и тарифов
$sql = "SELECT r.id_request, r.date_create, r.desired_date, r.comment, r.status,
               c.fio AS client_fio, c.address, c.phone,
               t.title AS tariff_title, t.speed, t.price
        FROM requests r
        JOIN clients c ON r.id_client = c.id_client
        JOIN tariffs t ON r.id_tariff = t.id_tariff
        WHERE 1=1";

$params = [];

// Если выбран статус, добавляем условие фильтрации
if ($status_filter !== '') {
    $sql .= " AND r.status = ?";
    $params[] = $status_filter;
}

// Если введён поисковый запрос, ищем по имени клиента или адресу подключения
if ($search !== '') {
    $sql .= " AND (c.fio LIKE ? OR c.address LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Сортируем: свежие заявки сверху
$sql .= " ORDER BY r.date_create DESC";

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
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Заявки на подключение интернета</h3>
        <?php if ($role === 'admin'): ?>
            <a href="add.php" class="btn btn-primary">+ Новая заявка</a>
        <?php endif; ?>
    </div>

    <!-- Панель поиска и фильтрации -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Поиск по имени клиента или адресу..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">Все статусы</option>
                        <option value="Новая" <?= $status_filter === 'Новая' ? 'selected' : '' ?>>Новая</option>
                        <option value="В работе" <?= $status_filter === 'В работе' ? 'selected' : '' ?>>В работе</option>
                        <option value="Подключено" <?= $status_filter === 'Подключено' ? 'selected' : '' ?>>Подключено</option>
                        <option value="Отменена" <?= $status_filter === 'Отменена' ? 'selected' : '' ?>>Отменена</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100">Найти</button>
                    <?php if ($search !== '' || $status_filter !== ''): ?>
                        <a href="index.php" class="btn btn-outline-secondary">Сброс</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Таблица заявок -->
    <div class="card">
        <div class="card-body p-0">
            <?php if (empty($requests)): ?>
                <p class="p-4 text-center text-muted mb-0">Заявки по заданным условиям не найдены.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>№</th>
                                <th>Клиент и контакты</th>
                                <th>Адрес подключения</th>
                                <th>Тариф</th>
                                <th>Желаемая дата</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                                <tr>
                                    <td><?= $r['id_request'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['client_fio']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($r['phone']) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['address']) ?>
                                        <?php if (!empty($r['comment'])): ?>
                                            <br><small class="text-primary">Комментарий: <?= htmlspecialchars($r['comment']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['tariff_title']) ?><br>
                                        <small class="text-muted"><?= $r['speed'] ?> Мбит/с (<?= number_format($r['price'], 0, '', ' ') ?> ₽)</small>
                                    </td>
                                    <td><?= date('d.m.Y', strtotime($r['desired_date'])) ?></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'Новая'      => 'bg-primary',
                                            'В работе'   => 'bg-warning',
                                            'Подключено' => 'bg-success',
                                            'Отменена'   => 'bg-secondary'
                                        ];
                                        $badge_class = $badges[$r['status']] ?? 'bg-info';
                                        ?>
                                        <span class="badge <?= $badge_class ?>"><?= htmlspecialchars($r['status']) ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="edit.php?id=<?= $r['id_request'] ?>" class="btn btn-sm btn-outline-primary">
                                                Изменить
                                            </a>
                                            <?php if ($role === 'admin'): ?>
                                                <a href="delete.php?id=<?= $r['id_request'] ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Удалить заявку №<?= $r['id_request'] ?>?');">
                                                    Удалить
                                                </a>
                                            <?php endif; ?>
                                        </div>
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

</body>
</html>

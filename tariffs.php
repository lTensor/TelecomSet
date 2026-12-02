<?php
require 'auth.php';
require 'db.php';

$role = $_SESSION['role'] ?? 'client';

if ($role === 'client') {
    header('Location: client_portal.php');
    exit;
}

$error = '';
$success = '';

// Добавление нового тарифа (только администратор)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $title = trim($_POST['title'] ?? '');
    $speed = (int)($_POST['speed'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $speed <= 0 || $price <= 0) {
        $error = 'Укажите корректное название тарифа, скорость и абонентскую плату.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO tariffs (title, speed, price, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $speed, $price, $description]);
        $success = 'Новый тариф успешно добавлен.';
    }
}

// Удаление тарифа (только администратор)
if (isset($_GET['delete']) && $role === 'admin') {
    $id_del = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM tariffs WHERE id_tariff = ?");
        $stmt->execute([$id_del]);
        $success = 'Тариф удалён.';
    } catch (PDOException $e) {
        $error = 'Невозможно удалить тариф, так как он используется в существующих заявках.';
    }
}

$tariffs = $pdo->query("SELECT * FROM tariffs ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Тарифы — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">

</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <h3 class="mb-3">Тарифные планы</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="row">
        <?php if ($role === 'admin'): ?>
            <!-- Форма добавления тарифа -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-bold">Добавить тариф</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label">Название тарифа *</label>
                                <input type="text" name="title" class="form-control" placeholder="Например: Ультра 600" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Скорость (Мбит/с) *</label>
                                <input type="number" name="speed" class="form-control" min="10" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Цена (руб./мес) *</label>
                                <input type="number" name="price" class="form-control" step="0.01" min="50" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Описание</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Сохранить тариф</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Таблица тарифов -->
        <div class="<?= $role === 'admin' ? 'col-md-8' : 'col-12' ?>">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>№</th>
                                    <th>Название</th>
                                    <th>Скорость</th>
                                    <th>Абонентская плата</th>
                                    <th>Описание</th>
                                    <?php if ($role === 'admin'): ?>
                                        <th>Действия</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tariffs as $t): ?>
                                    <tr>
                                        <td><?= $t['id_tariff'] ?></td>
                                        <td><strong><?= htmlspecialchars($t['title']) ?></strong></td>
                                        <td><?= $t['speed'] ?> Мбит/с</td>
                                        <td><?= number_format($t['price'], 2, '.', ' ') ?> ₽/мес</td>
                                        <td class="small text-muted"><?= htmlspecialchars($t['description'] ?: '—') ?></td>
                                        <?php if ($role === 'admin'): ?>
                                            <td>
                                                <a href="tariffs.php?delete=<?= $t['id_tariff'] ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Удалить этот тариф?');">
                                                    Удалить
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

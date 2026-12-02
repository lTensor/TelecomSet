<?php
require 'auth.php';
require 'db.php';

$role = $_SESSION['role'] ?? 'client';

// Клиентам доступ к редактированию закрыт
if ($role === 'client') {
    header('Location: client_portal.php');
    exit;
}

// Получаем ID заявки из адресной строки и приводим к целому числу
$id_request = (int)($_GET['id'] ?? 0);
if ($id_request === 0) {
    header('Location: index.php');
    exit;
}

// Загружаем текущие данные заявки
$stmt = $pdo->prepare("SELECT r.*, c.fio AS client_fio, c.address 
                       FROM requests r 
                       JOIN clients c ON r.id_client = c.id_client 
                       WHERE r.id_request = ?");
$stmt->execute([$id_request]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$request) {
    header('Location: index.php');
    exit;
}

$error = '';
$clients = $pdo->query("SELECT id_client, fio, address FROM clients ORDER BY fio ASC")->fetchAll(PDO::FETCH_ASSOC);
$tariffs = $pdo->query("SELECT id_tariff, title, speed, price FROM tariffs ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);

// Обработка сохранения изменений
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = trim($_POST['status'] ?? $request['status']);
    $comment = trim($_POST['comment'] ?? '');

    if ($role === 'admin') {
        // Администратор может менять все поля
        $id_client = (int)($_POST['id_client'] ?? 0);
        $id_tariff = (int)($_POST['id_tariff'] ?? 0);
        $desired_date = trim($_POST['desired_date'] ?? '');

        if ($id_client === 0 || $id_tariff === 0 || $desired_date === '') {
            $error = 'Заполните все обязательные поля: клиент, тариф и желаемая дата.';
        } else {
            $sql = "UPDATE requests 
                    SET id_client = ?, id_tariff = ?, desired_date = ?, status = ?, comment = ? 
                    WHERE id_request = ?";
            $upd = $pdo->prepare($sql);
            $upd->execute([$id_client, $id_tariff, $desired_date, $status, $comment, $id_request]);
            header('Location: index.php');
            exit;
        }
    } else {
        // Монтажник обновляет только статус и комментарий
        $sql = "UPDATE requests SET status = ?, comment = ? WHERE id_request = ?";
        $upd = $pdo->prepare($sql);
        $upd->execute([$status, $comment, $id_request]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование заявки №<?= $id_request ?> — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">

</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">
                    Изменение заявки №<?= $id_request ?>
                </div>
                <div class="card-body">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if ($role === 'admin'): ?>
                            <!-- Поля, доступные для изменения только администратору -->
                            <div class="mb-3">
                                <label class="form-label">Клиент *</label>
                                <select name="id_client" class="form-select" required>
                                    <?php foreach ($clients as $c): ?>
                                        <option value="<?= $c['id_client'] ?>" <?= $request['id_client'] == $c['id_client'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['fio']) ?> (<?= htmlspecialchars($c['address']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Тарифный план *</label>
                                <select name="id_tariff" class="form-select" required>
                                    <?php foreach ($tariffs as $t): ?>
                                        <option value="<?= $t['id_tariff'] ?>" <?= $request['id_tariff'] == $t['id_tariff'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($t['title']) ?> — <?= $t['speed'] ?> Мбит/с (<?= number_format($t['price'], 0, '', ' ') ?> ₽)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Желаемая дата подключения *</label>
                                <input type="date" name="desired_date" class="form-control" 
                                       value="<?= htmlspecialchars($request['desired_date']) ?>" required>
                            </div>
                        <?php else: ?>
                            <!-- Информационный блок для монтажника (только чтение) -->
                            <div class="alert alert-secondary">
                                <strong>Клиент:</strong> <?= htmlspecialchars($request['client_fio']) ?><br>
                                <strong>Адрес:</strong> <?= htmlspecialchars($request['address']) ?><br>
                                <strong>Дата выезда:</strong> <?= date('d.m.Y', strtotime($request['desired_date'])) ?>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Статус заявки</label>
                            <select name="status" class="form-select">
                                <?php
                                $statuses = ['Новая', 'В работе', 'Подключено', 'Отменена'];
                                foreach ($statuses as $st):
                                ?>
                                    <option value="<?= $st ?>" <?= $request['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Комментарий к заявке</label>
                            <textarea name="comment" class="form-control" rows="3"><?= htmlspecialchars($request['comment']) ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                            <a href="index.php" class="btn btn-outline-secondary">Отмена</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

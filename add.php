<?php
require 'auth.php';
require 'db.php';

// Создавать заявки от имени оператора может только администратор
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$error = '';

// Загружаем списки клиентов и тарифов для выпадающих списков формы
$clients = $pdo->query("SELECT id_client, fio, address FROM clients ORDER BY fio ASC")->fetchAll(PDO::FETCH_ASSOC);
$tariffs = $pdo->query("SELECT id_tariff, title, speed, price FROM tariffs ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_client = (int)($_POST['id_client'] ?? 0);
    $id_tariff = (int)($_POST['id_tariff'] ?? 0);
    $desired_date = trim($_POST['desired_date'] ?? '');
    $status = trim($_POST['status'] ?? 'Новая');
    $comment = trim($_POST['comment'] ?? '');

    // Проверка заполнения обязательных полей
    if ($id_client === 0 || $id_tariff === 0 || $desired_date === '') {
        $error = 'Заполните все обязательные поля: выберите клиента, тариф и желаемую дату подключения.';
    } else {
        $sql = "INSERT INTO requests (id_client, id_tariff, desired_date, comment, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_client, $id_tariff, $desired_date, $comment, $status]);

        // Возвращаемся на главную страницу после сохранения
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Новая заявка — ТелекомСеть</title>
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
                    Регистрация новой заявки на подключение
                </div>
                <div class="card-body">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Клиент *</label>
                            <select name="id_client" class="form-select" required>
                                <option value="">-- Выберите клиента --</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= $c['id_client'] ?>" <?= (($_POST['id_client'] ?? '') == $c['id_client']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['fio']) ?> (<?= htmlspecialchars($c['address']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">
                                Если клиента нет в списке, сначала добавьте его в разделе <a href="clients.php">Клиенты</a>.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Тарифный план *</label>
                            <select name="id_tariff" class="form-select" required>
                                <option value="">-- Выберите тариф --</option>
                                <?php foreach ($tariffs as $t): ?>
                                    <option value="<?= $t['id_tariff'] ?>" <?= (($_POST['id_tariff'] ?? '') == $t['id_tariff']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['title']) ?> — <?= $t['speed'] ?> Мбит/с (<?= number_format($t['price'], 0, '', ' ') ?> ₽/мес)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Желаемая дата подключения *</label>
                            <input type="date" name="desired_date" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['desired_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Статус заявки</label>
                            <select name="status" class="form-select">
                                <?php
                                $statuses = ['Новая', 'В работе', 'Подключено', 'Отменена'];
                                $selected_status = $_POST['status'] ?? 'Новая';
                                foreach ($statuses as $st):
                                ?>
                                    <option value="<?= $st ?>" <?= $selected_status === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Комментарий к заявке</label>
                            <textarea name="comment" class="form-control" rows="3"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Сохранить заявку</button>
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

<?php
require 'auth.php';
require 'db.php';

if (($_SESSION['role'] ?? '') !== 'client') {
    header('Location: index.php');
    exit;
}

$id_user = $_SESSION['id_employee'];
$fio_user = $_SESSION['fio'];
$selected_tariff = (int)($_GET['tariff'] ?? $_POST['id_tariff'] ?? 0);
$error = '';

// Загружаем сохранённые контактные данные клиента, если они есть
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

    if ($id_tariff === 0 || $address === '' || $phone === '' || $desired_date === '') {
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

        // Перенаправляем в раздел «Мои заявки» с пометкой об успехе
        header('Location: client_requests.php?created=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заявки — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Оформление заявки на подключение</span>
                    <a href="client_portal.php" class="btn btn-sm btn-outline-secondary">← К выбору тарифа</a>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Выбранный тариф *</label>
                            <select name="id_tariff" class="form-select" required>
                                <option value="">-- Выберите тариф --</option>
                                <?php foreach ($tariffs as $t): ?>
                                    <option value="<?= $t['id_tariff'] ?>" <?= $selected_tariff == $t['id_tariff'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['title']) ?> (<?= $t['speed'] ?> Мбит/с — <?= number_format($t['price'], 0, '', ' ') ?> ₽/мес)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Адрес подключения *</label>
                            <input type="text" name="address" class="form-control" 
                                   placeholder="ул. Примерная, д. 10, кв. 5"
                                   value="<?= htmlspecialchars($_POST['address'] ?? $client_info['address'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Контактный телефон *</label>
                            <input type="text" name="phone" class="form-control" 
                                   placeholder="+7 (999) 000-00-00"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? $client_info['phone'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">E-mail (необязательно)</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['email'] ?? $client_info['email'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Желаемая дата приезда монтажника *</label>
                            <input type="date" name="desired_date" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['desired_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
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

</body>
</html>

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

// Добавление нового клиента (только администратор)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $fio = trim($_POST['fio'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($fio === '' || $address === '' || $phone === '') {
        $error = 'Заполните обязательные поля: Имя, адрес и телефон.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO clients (fio, address, phone, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fio, $address, $phone, $email]);
        $success = 'Клиент успешно добавлен в базу.';
    }
}

// Удаление клиента (только администратор)
if (isset($_GET['delete']) && $role === 'admin') {
    $id_del = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id_client = ?");
        $stmt->execute([$id_del]);
        $success = 'Карточка клиента удалена.';
    } catch (PDOException $e) {
        // Перехват ошибки внешнего ключа, если у клиента есть заявки
        $error = 'Невозможно удалить клиента, так как на него оформлены заявки.';
    }
}

$clients = $pdo->query("SELECT * FROM clients ORDER BY id_client DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Клиенты — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">

</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <h3 class="mb-3">База клиентов</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="row">
        <?php if ($role === 'admin'): ?>
            <!-- Форма добавления клиента для администратора -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-bold">Добавить клиента</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label">Имя клиента *</label>
                                <input type="text" name="fio" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Адрес подключения *</label>
                                <input type="text" name="address" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Телефон *</label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">E-mail</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Добавить</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Таблица клиентов -->
        <div class="<?= $role === 'admin' ? 'col-md-8' : 'col-12' ?>">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>№</th>
                                    <th>Имя</th>
                                    <th>Адрес</th>
                                    <th>Телефон</th>
                                    <th>E-mail</th>
                                    <?php if ($role === 'admin'): ?>
                                        <th>Действия</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $c): ?>
                                    <tr>
                                        <td><?= $c['id_client'] ?></td>
                                        <td><strong><?= htmlspecialchars($c['fio']) ?></strong></td>
                                        <td><?= htmlspecialchars($c['address']) ?></td>
                                        <td><?= htmlspecialchars($c['phone']) ?></td>
                                        <td><?= htmlspecialchars($c['email'] ?: '—') ?></td>
                                        <?php if ($role === 'admin'): ?>
                                            <td>
                                                <a href="clients.php?delete=<?= $c['id_client'] ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Удалить клиента?');">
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

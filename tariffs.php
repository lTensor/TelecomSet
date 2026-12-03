<?php
require 'auth.php';
require 'db.php';

$role = $_SESSION['role'] ?? 'client';

if ($role === 'client') {
    header('Location: ' . BASE_URL . '/client');
    exit;
}

$error = '';
$success = '';
$edit_tariff = null;

if (isset($_GET['edit']) && $role === 'admin') {
    $id_edit = (int)$_GET['edit'];
    if ($id_edit > 0) {
        $stmt = $pdo->prepare("SELECT * FROM tariffs WHERE id_tariff = ? LIMIT 1");
        $stmt->execute([$id_edit]);
        $edit_tariff = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    $id_tariff = (int)($_POST['id_tariff'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $speed = (int)($_POST['speed'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $speed <= 0 || $price <= 0) {
        $error = 'Укажите корректное название тарифа, скорость и абонентскую плату.';
        if ($id_tariff > 0) {
            $edit_tariff = [
                'id_tariff'   => $id_tariff,
                'title'       => $title,
                'speed'       => $speed,
                'price'       => $price,
                'description' => $description,
            ];
        }
    } elseif ($id_tariff > 0) {
        $stmt = $pdo->prepare("UPDATE tariffs SET title = ?, speed = ?, price = ?, description = ? WHERE id_tariff = ?");
        $stmt->execute([$title, $speed, $price, $description, $id_tariff]);
        $_SESSION['flash_tariff'] = "Тариф «{$title}» успешно обновлён.";
        header('Location: ' . BASE_URL . '/admin/tariffs');
        exit;
    } else {
        $stmt = $pdo->prepare("INSERT INTO tariffs (title, speed, price, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $speed, $price, $description]);
        $_SESSION['flash_tariff'] = 'Новый тариф успешно добавлен.';
        header('Location: ' . BASE_URL . '/admin/tariffs');
        exit;
    }
}

if (isset($_GET['delete']) && $role === 'admin') {
    $id_del = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM tariffs WHERE id_tariff = ?");
        $stmt->execute([$id_del]);
        $_SESSION['flash_tariff'] = 'Тариф удалён.';
        header('Location: ' . BASE_URL . '/admin/tariffs');
        exit;
    } catch (PDOException $e) {
        $error = 'Невозможно удалить тариф, так как он используется в существующих заявках.';
    }
}

if (!empty($_SESSION['flash_tariff'])) {
    $success = $_SESSION['flash_tariff'];
    unset($_SESSION['flash_tariff']);
}

$tariffs = $pdo->query("SELECT * FROM tariffs ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Тарифы — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light">

<?php require 'menu.php'; ?>

<div class="container mt-4 mb-5">
    <div class="mb-4">
        <h6 class="fw-semibold mb-1" style="color: #407dd8;">Управление линейкой услуг</h6>
        <h3 class="fw-bold mb-0" style="color: #0f172a;">Тарифные планы</h3>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small rounded-3 mb-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div id="tariff-alert" class="alert alert-success py-2 small rounded-3 mb-3" style="transition: opacity 0.4s ease;">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($role === 'admin'): ?>
            <div class="col-lg-4">
                <div class="card no-card-hover">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span style="color: #407dd8;">
                            <?= $edit_tariff ? 'Редактировать тариф #' . (int)$edit_tariff['id_tariff'] : 'Добавить тариф' ?>
                        </span>
                        <?php if ($edit_tariff): ?>
                            <a href="<?= BASE_URL ?>/admin/tariffs" class="btn btn-sm btn-outline-secondary py-0 px-2">Отмена</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <?php if ($edit_tariff): ?>
                                <input type="hidden" name="id_tariff" value="<?= (int)$edit_tariff['id_tariff'] ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label">Название тарифа *</label>
                                <input type="text" name="title" class="form-control"
                                       placeholder="Например: Ультра 600"
                                       value="<?= htmlspecialchars($edit_tariff['title'] ?? '') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Скорость (Мбит/с) *</label>
                                <input type="number" name="speed" class="form-control" min="10"
                                       value="<?= htmlspecialchars((string)($edit_tariff['speed'] ?? '')) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Цена (руб./мес) *</label>
                                <input type="number" name="price" class="form-control" step="1" min="50"
                                       value="<?= htmlspecialchars((string)($edit_tariff ? (float)$edit_tariff['price'] : '')) ?>" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Описание</label>
                                <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($edit_tariff['description'] ?? '') ?></textarea>
                            </div>
                            <?php if ($edit_tariff): ?>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-grow-1 py-2">Сохранить</button>
                                    <a href="<?= BASE_URL ?>/admin/tariffs?delete=<?= (int)$edit_tariff['id_tariff'] ?>"
                                       class="btn btn-outline-danger px-3 py-2"
                                       onclick="return confirm('Удалить тариф «<?= htmlspecialchars($edit_tariff['title']) ?>»?');">
                                        Удалить
                                    </a>
                                </div>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary w-100 py-2">Добавить тариф</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="<?= $role === 'admin' ? 'col-lg-8' : 'col-12' ?>">
            <div class="card no-card-hover">
                <div class="card-body p-0">
                    <?php if (empty($tariffs)): ?>
                        <p class="p-4 text-center text-muted mb-0">Тарифные планы пока не добавлены.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="font-size: 0.92rem;">
                                <thead>
                                    <tr>
                                        <th class="px-2 ps-3 text-center" style="width: 48px;">№</th>
                                        <th class="px-2 text-center">Название</th>
                                        <th class="px-2 text-center text-nowrap">Скорость</th>
                                        <th class="px-2 text-center text-nowrap">Стоимость</th>
                                        <th class="px-2 text-center">Описание</th>
                                        <?php if ($role === 'admin'): ?>
                                            <th class="px-2 pe-3 text-center">Действия</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tariffs as $idx => $t): ?>
                                        <?php
                                            $is_last = ($idx === count($tariffs) - 1);
                                            $is_editing_row = ($edit_tariff && (int)$edit_tariff['id_tariff'] === (int)$t['id_tariff']);
                                        ?>
                                        <tr class="<?= $is_last ? 'is-last-visible' : '' ?> <?= $is_editing_row ? 'row-new-request' : '' ?>">
                                            <td class="fw-bold px-2 ps-3 text-center"><?= (int)$t['id_tariff'] ?></td>
                                            <td class="px-2 text-nowrap">
                                                <strong class="text-dark"><?= htmlspecialchars($t['title']) ?></strong>
                                            </td>
                                            <td class="px-2 text-nowrap text-center"><?= (int)$t['speed'] ?> Мбит/с</td>
                                            <td class="px-2 text-nowrap text-center fw-semibold" style="color: #407dd8;">
                                                <?= number_format($t['price'], 0, '', ' ') ?> ₽/мес
                                            </td>
                                            <td class="px-2 small text-muted font-comfortaa" style="white-space: normal;">
                                                <?= htmlspecialchars($t['description'] ?: '—') ?>
                                            </td>
                                            <?php if ($role === 'admin'): ?>
                                                <td class="px-2 pe-3 text-center text-nowrap">
                                                    <a href="<?= BASE_URL ?>/admin/tariffs?edit=<?= (int)$t['id_tariff'] ?>"
                                                       class="btn-edit-icon"
                                                       title="Изменить или удалить тариф"
                                                       aria-label="Изменить или удалить тариф">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                        </svg>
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
    </div>
</div>

<script>
    setTimeout(() => {
        const alertBox = document.getElementById('tariff-alert');
        if (alertBox) {
            alertBox.style.opacity = '0';
            setTimeout(() => alertBox.remove(), 400);
        }
    }, 3000);
</script>
</body>
</html>

<?php
session_start();
require 'db.php';

// Если пользователь уже вошёл, перенаправляем его в нужный раздел
if (isset($_SESSION['id_employee'])) {
    header('Location: ' . ($_SESSION['role'] === 'client' ? 'client_portal.php' : 'index.php'));
    exit;
}

$error = '';
$success = '';
$active_tab = 'login'; // Какая вкладка открыта: login или register

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        // Обработка входа в систему
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($login === '' || $password === '') {
            $error = 'Введите логин и пароль.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE login = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Записываем данные пользователя в сессию
                $_SESSION['id_employee'] = $user['id_employee'];
                $_SESSION['fio'] = $user['fio'];
                $_SESSION['role'] = $user['role'];

                // Клиента отправляем в его кабинет, сотрудников — в общую панель
                header('Location: ' . ($user['role'] === 'client' ? 'client_portal.php' : 'index.php'));
                exit;
            } else {
                $error = 'Неверный логин или пароль.';
            }
        }
    } elseif ($action === 'register') {
        // Обработка регистрации нового клиента
        $active_tab = 'register';
        $fio = trim($_POST['fio'] ?? '');
        $login = trim($_POST['reg_login'] ?? '');
        $password = $_POST['reg_password'] ?? '';

        if ($fio === '' || $login === '' || $password === '') {
            $error = 'Заполните все поля для регистрации.';
        } else {
            // Проверяем, не занят ли логин
            $stmt = $pdo->prepare("SELECT id_employee FROM employees WHERE login = ?");
            $stmt->execute([$login]);
            if ($stmt->fetch()) {
                $error = 'Такой логин уже занят. Придумайте другой.';
            } else {
                // Хешируем пароль и сохраняем клиента в БД
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO employees (fio, login, password, role) VALUES (?, ?, ?, 'client')");
                $stmt->execute([$fio, $login, $hash]);
                $success = 'Регистрация прошла успешно! Теперь войдите, используя свой логин и пароль.';
                $active_tab = 'login';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход в систему — ТелекомСеть</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center py-3">
                    <h4 class="mb-0">ТелекомСеть</h4>
                    <small>Онлайн-сервис заявок на подключение интернета</small>
                </div>
                <div class="card-body p-4">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <!-- Форма входа -->
                    <div id="login-block" style="<?= $active_tab === 'register' ? 'display:none;' : '' ?>">
                        <h5 class="mb-3 text-center">Вход в личный кабинет</h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="login">
                            <div class="mb-3">
                                <label class="form-label">Логин</label>
                                <input type="text" name="login" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Пароль</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Войти</button>
                        </form>
                        <hr>
                        <div class="text-center">
                            <span class="text-muted small">Нет аккаунта?</span>
                            <button type="button" class="btn btn-link btn-sm p-0" onclick="toggleForms('register')">
                                Зарегистрироваться
                            </button>
                        </div>
                    </div>

                    <!-- Форма регистрации клиента -->
                    <div id="register-block" style="<?= $active_tab === 'login' ? 'display:none;' : '' ?>">
                        <h5 class="mb-3 text-center">Регистрация</h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                                <div class="mb-3">
                                    <label class="form-label">Ваше имя</label>
                                    <input type="text" name="fio" class="form-control" placeholder="Иван" required>
                                </div>
                            <div class="mb-3">
                                <label class="form-label">Придумайте логин</label>
                                <input type="text" name="reg_login" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Придумайте пароль</label>
                                <input type="password" name="reg_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Зарегистрироваться</button>
                        </form>
                        <hr>
                        <div class="text-center">
                            <button type="button" class="btn btn-link btn-sm p-0" onclick="toggleForms('login')">
                                Вернуться ко входу
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Простое переключение между формой входа и формой регистрации без перезагрузки
function toggleForms(mode) {
    document.getElementById('login-block').style.display = (mode === 'login') ? 'block' : 'none';
    document.getElementById('register-block').style.display = (mode === 'register') ? 'block' : 'none';
}
</script>
<script src="js/validation.js"></script>
</body>
</html>

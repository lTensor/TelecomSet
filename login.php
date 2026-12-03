<?php
require 'db.php';

if (isset($_SESSION['id_employee'])) {
    $target = '/engineer/requests';
    if ($_SESSION['role'] === 'client') $target = '/client';
    elseif ($_SESSION['role'] === 'admin') $target = '/admin/requests';
    header('Location: ' . BASE_URL . $target);
    exit;
}

$error = '';
$success = '';
$active_tab = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($login === '' || $password === '') {
            $error = 'Введите логин и пароль.';
        } else {
            $stmt = $pdo->prepare("SELECT id_employee, fio, password, role FROM employees WHERE login = ? LIMIT 1");
            $stmt->execute([$login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['id_employee'] = (int)$user['id_employee'];
                $_SESSION['fio'] = $user['fio'];
                $_SESSION['role'] = $user['role'];

                $target = '/engineer/requests';
                if ($user['role'] === 'client') $target = '/client';
                elseif ($user['role'] === 'admin') $target = '/admin/requests';
                header('Location: ' . BASE_URL . $target);
                exit;
            }

            $error = 'Неверный логин или пароль.';
        }
    } elseif ($action === 'register') {
        $active_tab = 'register';
        $fio = trim($_POST['fio'] ?? '');
        $login = trim($_POST['reg_login'] ?? '');
        $password = $_POST['reg_password'] ?? '';

        if ($fio === '' || $login === '' || $password === '') {
            $error = 'Заполните все поля для регистрации.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $login)) {
            $error = 'Логин должен содержать только латинские буквы, цифры, точку, дефис или подчёркивание (от 3 до 30 символов).';
        } else {
            $stmt = $pdo->prepare("SELECT id_employee FROM employees WHERE login = ? LIMIT 1");
            $stmt->execute([$login]);

            if ($stmt->fetch()) {
                $error = 'Такой логин уже занят. Придумайте другой.';
            } else {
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему — ТелекомСеть</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="bg-light">

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-12" style="max-width: 420px;">
            <div class="card auth-card">
                <div class="card-header bg-primary py-3 d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">ТелекомСеть</h4>
                    <a href="<?= BASE_URL ?>/client" class="btn btn-primary btn-sm px-3">На главную</a>
                </div>
                <div class="card-body p-4">

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success py-2 small"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <div id="login-block" class="<?= $active_tab === 'register' ? 'd-none' : '' ?>">
                        <h5 class="mb-3 text-center fw-bold">Вход в личный кабинет</h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="login">
                            <div class="mb-3">
                                <label class="form-label" for="loginInput">Логин</label>
                                <input type="text" id="loginInput" name="login" class="form-control" placeholder="Введите ваш логин" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="loginPassword">Пароль</label>
                                <div class="position-relative">
                                    <input type="password" name="password" id="loginPassword" class="form-control pe-5" placeholder="Введите пароль" required>
                                    <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted p-0 me-3 border-0 shadow-none"
                                            onclick="togglePassword('loginPassword', this)" aria-label="Показать или скрыть пароль">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-1">Войти</button>
                        </form>
                        <div class="text-center mt-3">
                            <span class="text-muted small">Нет аккаунта?</span>
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1 auth-link" onclick="toggleForms('register')">
                                Зарегистрироваться
                            </button>
                        </div>
                    </div>

                    <div id="register-block" class="<?= $active_tab === 'login' ? 'd-none' : '' ?>">
                        <h5 class="mb-3 text-center fw-bold">Регистрация</h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                            <div class="mb-3">
                                <label class="form-label" for="regFio">Ваше имя</label>
                                <input type="text" id="regFio" name="fio" class="form-control" placeholder="Например: Иван" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="regLogin">Придумайте логин</label>
                                <input type="text" id="regLogin" name="reg_login" class="form-control"
                                       placeholder="Только латиница и цифры"
                                       pattern="[a-zA-Z0-9_.-]{3,30}"
                                       title="Только латинские буквы, цифры, точка, дефис или _ (от 3 до 30 символов)"
                                       required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="regPassword">Придумайте пароль</label>
                                <div class="position-relative">
                                    <input type="password" name="reg_password" id="regPassword" class="form-control pe-5" placeholder="Минимум 6 символов" required>
                                    <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted p-0 me-3 border-0 shadow-none"
                                            onclick="togglePassword('regPassword', this)" aria-label="Показать или скрыть пароль">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-1">Зарегистрироваться</button>
                        </form>
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-link btn-sm p-0 auth-link" onclick="toggleForms('login')">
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
function toggleForms(mode) {
    document.getElementById('login-block').classList.toggle('d-none', mode !== 'login');
    document.getElementById('register-block').classList.toggle('d-none', mode !== 'register');
}

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.style.color = isHidden ? '#407dd8' : '';
}
</script>
<script src="<?= BASE_URL ?>/js/validation.js"></script>
</body>
</html>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['id_employee']);
$role = $_SESSION['role'] ?? 'guest';

$role_names = [
    'admin'    => 'Администратор',
    'engineer' => 'Монтажник'
];
$role_label = $role_names[$role] ?? 'Сотрудник';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= ($is_logged_in && $role !== 'client') ? 'index.php' : 'client_portal.php' ?>">
            ТелекомСеть | Онлайн-сервис
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-lg-3">
                <?php if ($is_logged_in && $role !== 'client'): ?>
                    <!-- Меню для сотрудников -->
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="index.php">Заявки</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'clients.php' ? 'active' : '' ?>" href="clients.php">Клиенты</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'tariffs.php' ? 'active' : '' ?>" href="tariffs.php">Тарифы</a>
                    </li>
                <?php else: ?>
                    <!-- Якорные ссылки для гостей и клиентов на разделы главной страницы -->
                    <li class="nav-item">
                        <a class="nav-link" href="client_portal.php#tariffs">Тарифы</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="client_portal.php#how-it-works">Как проходит подключение</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="client_portal.php#contacts">Контакты</a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center">
                <?php if (!$is_logged_in): ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm px-3">Войти / Регистрация</a>
                <?php elseif ($role === 'client'): ?>
                    <a href="client_requests.php" class="me-3 text-decoration-none" title="Перейти в профиль и мои заявки" 
                       style="color: #407dd8; font-size: 22px; font-weight: 600;">
                        <?= htmlspecialchars($_SESSION['fio'] ?? 'Пользователь') ?>
                    </a>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Выход</a>
                <?php else: ?>
                    <span class="me-3" style="color: #407dd8; font-size: 22px; font-weight: 600;">
                        <?= htmlspecialchars($_SESSION['fio'] ?? 'Пользователь') ?> (<?= $role_label ?>)
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Выход</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<script src="js/validation.js"></script>

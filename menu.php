<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['id_employee']);
$role = $_SESSION['role'] ?? 'guest';

$role_names = [
    'admin'    => 'Администратор',
    'engineer' => 'Инженер'
];
$role_label = $role_names[$role] ?? 'Сотрудник';
?>
<?php
$brand_url = '/client';
if ($is_logged_in && $role === 'admin') {
    $brand_url = '/admin/requests';
} elseif ($is_logged_in && $role === 'engineer') {
    $brand_url = '/engineer/requests';
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL . $brand_url ?>">
            ТелекомСеть | Онлайн-сервис
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto ms-lg-3">
                <?php if ($is_logged_in && $role === 'engineer'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'guide.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/engineer/guide">Инструкция</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/engineer/requests">Заявки</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'logs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/engineer/logs">Журнал изменений</a>
                    </li>
                <?php elseif ($is_logged_in && $role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'tariffs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/tariffs">Тарифы</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/requests">Заявки</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'logs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/logs">Журнал изменений</a>
                    </li>
                <?php elseif (!$is_logged_in || $role === 'client'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/client#how-it-works">Как проходит подключение</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/client#contacts">Контакты</a>
                    </li>
                <?php endif; ?>
            </ul>            
            <div class="d-flex align-items-center">
                <?php if (!$is_logged_in): ?>
                    <a href="<?= BASE_URL ?>/login" class="btn btn-outline-light btn-sm px-3">Войти / Регистрация</a>
                <?php elseif ($role === 'client'): ?>
                    <a href="<?= BASE_URL ?>/client/requests" class="me-3 text-decoration-none" title="Перейти в профиль и мои заявки" 
                       style="color: #407dd8; font-size: 22px; font-weight: 600;">
                        <?= htmlspecialchars($_SESSION['fio'] ?? 'Пользователь') ?>
                    </a>
                    <a href="<?= BASE_URL ?>/logout" class="btn btn-logout-blue btn-sm px-3" 
                       onclick="return confirm('Вы действительно хотите выйти из аккаунта?');">Выход</a>
                <?php else: ?>
                    <span class="me-3" style="color: #407dd8; font-size: 22px; font-weight: 600;">
                        <?= htmlspecialchars($_SESSION['fio'] ?? 'Пользователь') ?> (<?= $role_label ?>)
                    </span>
                    <a href="<?= BASE_URL ?>/logout" class="btn btn-logout-blue btn-sm px-3" 
                       onclick="return confirm('Вы действительно хотите выйти из аккаунта?');">Выход</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<script src="<?= BASE_URL ?>/js/validation.js"></script>

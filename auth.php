<?php
// Запускаем сессию, если она ещё не запущена
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверяем, записан ли ID сотрудника/пользователя в сессию
if (!isset($_SESSION['id_employee'])) {
    // Если пользователь не авторизован, отправляем его на страницу входа
    header('Location: login.php');
    exit;
}
?>

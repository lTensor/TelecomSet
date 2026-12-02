<?php
session_start();
// Очищаем все данные сессии и уничтожаем её
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
?>

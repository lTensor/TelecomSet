<?php
// Параметры подключения к базе данных на локальном сервере OpenServer
$host = 'MySQL-8.4';
$dbname = 'internet_service';
$user = 'root';
$password = ''; // В OpenServer по умолчанию пароль пустой

try {
    // Создаем объект PDO с кодировкой utf8mb4
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $password
    );
    // Включаем вывод ошибок в виде исключений
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Если база недоступна, останавливаем работу и выводим текст ошибки
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}
?>

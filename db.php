<?php
$dbname = 'internet_service';
$user = 'root';

if (PHP_OS_FAMILY === 'Darwin') {
    $host = 'localhost:8889';
    $password = 'root';
} else {
    $host = 'MySQL-8.4';
    $password = '';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>

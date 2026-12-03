<?php
if (session_status() === PHP_SESSION_NONE) {
    // 1. Храним сессии в отдельной папке внутри проекта, чтобы MAMP не удалял их при простое
    $session_dir = __DIR__ . '/sessions';
    if (!is_dir($session_dir)) {
        @mkdir($session_dir, 0777, true);
    }
    ini_set('session.save_path', $session_dir);

    // 2. Продлеваем жизнь сессии и cookie до 7 дней (604800 секунд)
    $lifetime = 60 * 60 * 24 * 7;
    ini_set('session.gc_maxlifetime', $lifetime);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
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

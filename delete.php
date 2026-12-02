<?php
require 'auth.php';
require 'db.php';

// Удалять заявки может только администратор
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$id_request = (int)($_GET['id'] ?? 0);

if ($id_request > 0) {
    $stmt = $pdo->prepare("DELETE FROM requests WHERE id_request = ?");
    $stmt->execute([$id_request]);
}

header('Location: index.php');
exit;
?>

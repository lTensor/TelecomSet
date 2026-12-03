<?php
require 'auth.php';
require 'db.php';

// Удалять заявки может только администратор
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/engineer/requests');
    exit;
}

$id_request = (int)($_GET['id'] ?? 0);

if ($id_request > 0) {
    $stmt = $pdo->prepare("DELETE FROM requests WHERE id_request = ? AND status <> 'Принята' AND NOT (status = 'Отменена' AND canceled_by = 'client' AND is_processed = 1)");
    $stmt->execute([$id_request]);
}

header('Location: ' . BASE_URL . '/admin/requests');
exit;
?>

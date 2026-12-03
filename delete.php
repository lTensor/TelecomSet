<?php
require 'auth.php';
require 'db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/engineer/requests');
    exit;
}

$id_request = (int)($_GET['id'] ?? 0);

if ($id_request > 0) {
    $stmt = $pdo->prepare("
        UPDATE requests
        SET is_archived = 1
        WHERE id_request = ?
          AND is_archived = 0
    ");
    $stmt->execute([$id_request]);

    if ($stmt->rowCount() > 0) {
        $actor_name = $_SESSION['fio'] ?? 'Администратор';
        $stmt_log = $pdo->prepare("INSERT INTO request_logs (id_request, actor_name, actor_role, action_text) VALUES (?, ?, 'admin', ?)");
        $stmt_log->execute([$id_request, $actor_name, "Заявка отправлена в архив (историю заявок)"]);

        $_SESSION['flash_status'] = "Заявка №{$id_request} перенесена в «Историю заявок».";
    }
}

$return_tab = trim($_GET['status'] ?? '');
$redirect_query = $return_tab !== '' ? '?status=' . urlencode($return_tab) : '';
header('Location: ' . BASE_URL . '/admin/requests' . $redirect_query);
exit;

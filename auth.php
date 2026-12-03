<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['id_employee'])) {
    header('Location: login.php');
    exit;
}
?>

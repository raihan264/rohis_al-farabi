<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = $db->prepare("DELETE FROM podcasts WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: admin.php?section=podcast");
exit;
?>

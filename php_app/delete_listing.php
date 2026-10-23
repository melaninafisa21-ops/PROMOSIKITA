<?php
require_once __DIR__ . '/functions.php';
require_login();

$user = current_user();
$conn = db_connect();
$store = get_user_store((int) $user['id']);

if (!$store) {
    redirect('dashboard.php');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $conn->prepare('DELETE FROM listings WHERE id = ? AND store_id = ?');
    $stmt->bind_param('ii', $id, $store['id']);
    $stmt->execute();
}

redirect('dashboard.php');

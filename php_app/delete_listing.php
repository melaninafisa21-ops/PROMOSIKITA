<?php
require_once __DIR__ . '/functions.php';
require_role(['admin', 'seller']);

$user = current_user();
$conn = db_connect();

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    if ($user['role'] === 'admin') {
        $stmt = $conn->prepare('DELETE FROM listings WHERE id = ?');
        $stmt->bind_param('i', $id);
    } else {
        $store = get_user_store((int) $user['id']);
        if (!$store) {
            redirect('dashboard.php');
        }

        $stmt = $conn->prepare('DELETE FROM listings WHERE id = ? AND store_id = ?');
        $stmt->bind_param('ii', $id, $store['id']);
    }
    $stmt->execute();
}

redirect('dashboard.php');

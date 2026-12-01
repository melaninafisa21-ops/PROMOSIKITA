<?php
require_once __DIR__ . '/functions.php';
require_role(['admin', 'seller']);

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$conn = db_connect();
$id = (int) ($_POST['listing_id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Listing tidak valid.');
    redirect('dashboard.php');
}

if ($user['role'] === 'admin') {
    $stmt = $conn->prepare('DELETE FROM listings WHERE id = ?');
    $stmt->bind_param('i', $id);
} else {
    $store = get_user_store((int) $user['id']);
    if (!$store) {
        set_flash('error', 'Anda tidak memiliki izin untuk menghapus listing ini.');
        redirect('dashboard.php');
    }

    $stmt = $conn->prepare('DELETE FROM listings WHERE id = ? AND store_id = ?');
    $stmt->bind_param('ii', $id, $store['id']);
}
$deleted = $stmt->execute() && $stmt->affected_rows > 0;
set_flash($deleted ? 'success' : 'error', $deleted
    ? 'Listing berhasil dihapus.'
    : 'Listing tidak ditemukan atau Anda tidak memiliki izin untuk menghapusnya.');
redirect('dashboard.php');

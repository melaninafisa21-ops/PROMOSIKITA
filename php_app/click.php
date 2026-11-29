<?php
require_once __DIR__ . '/functions.php';

$conn = db_connect();
$id = (int) ($_GET['id'] ?? 0);
$redirect = $_GET['redirect'] ?? '';

if ($id > 0) {
    $listingStmt = $conn->prepare("SELECT id FROM listings WHERE id = ? AND status = 'approved' LIMIT 1");
    $listingStmt->bind_param('i', $id);
    $listingStmt->execute();
    $approvedListing = $listingStmt->get_result()->fetch_assoc();

    if (!$approvedListing) {
        header('Location: index.php');
        exit;
    }

    $update = $conn->prepare('UPDATE listings SET click_count = click_count + 1 WHERE id = ?');
    $update->bind_param('i', $id);
    $update->execute();

    $userId = null;
    if (!empty($_SESSION['user']['id'])) {
        $userId = (int) $_SESSION['user']['id'];
    } elseif (!empty($_SESSION['user_id'])) {
        $userId = (int) $_SESSION['user_id'];
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $source = 'listing';

    if ($userId !== null) {
        $clickStmt = $conn->prepare('INSERT INTO listing_clicks (listing_id, user_id, ip_address, source) VALUES (?, ?, ?, ?)');
        $clickStmt->bind_param('iiss', $id, $userId, $ipAddress, $source);
    } else {
        $clickStmt = $conn->prepare('INSERT INTO listing_clicks (listing_id, user_id, ip_address, source) VALUES (?, NULL, ?, ?)');
        $clickStmt->bind_param('iss', $id, $ipAddress, $source);
    }

    $clickStmt->execute();
}

$target = filter_var($redirect, FILTER_VALIDATE_URL) ? $redirect : 'index.php';
header('Location: ' . $target);
exit;

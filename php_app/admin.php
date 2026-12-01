<?php
require_once __DIR__ . '/functions.php';
require_admin();

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $listingId = (int) ($_POST['listing_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note = trim($_POST['note'] ?? '');

    if ($listingId > 0 && in_array($action, ['approved','rejected'], true)) {
        $status = $action === 'approved' ? 'approved' : 'rejected';
        $stmt = $conn->prepare('UPDATE listings SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $listingId);
        $stmt->execute();

        $user = current_user();
        $logStmt = $conn->prepare('INSERT INTO moderation_logs (listing_id, admin_id, action, note, created_at) VALUES (?, ?, ?, ?, NOW())');
        $logStmt->bind_param('iiss', $listingId, $user['id'], $action, $note);
        $logStmt->execute();
        set_flash('success', 'Moderasi listing berhasil disimpan.');
    }
}

$flash = take_flash();

$query = $conn->query('SELECT l.*, c.name AS category_name, s.name AS store_name
    FROM listings l
    JOIN categories c ON c.id = l.category_id
    JOIN stores s ON s.id = l.store_id
    ORDER BY l.created_at DESC');
$items = $query->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Moderasi - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fff7fa; }
        .container { width: 1100px; max-width: 95%; margin: 40px auto; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 14px; overflow: hidden; }
        th, td { padding: 12px; border-bottom: 1px solid #ead5dd; text-align: left; }
        .badge { padding: 6px 10px; border-radius: 999px; display: inline-block; font-size: 12px; }
        .approved { background: #e4f1e6; color: #385a43; }
        .pending { background: #f6d4e0; color: #87304e; }
        .rejected { background: #fee2e2; color: #991b1b; }
        form { display: inline-block; }
        select, textarea, button { padding: 10px; margin: 6px 0; border-radius: 8px; border: 1px solid #ead5dd; }
        button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .nav { margin-bottom: 20px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="container">
        <nav class="nav-links admin-navigation" aria-label="Navigasi utama">
            <a href="index.php">Beranda</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </nav>
        <h2>Moderasi Produk</h2>
        <?php if ($flash): ?>
            <p role="status" aria-live="polite"><?php echo e($flash['message']); ?></p>
        <?php endif; ?>
        <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Toko</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="6" role="status" aria-live="polite">Belum ada produk.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo e($item['title']); ?></td>
                        <td><?php echo e($item['store_name']); ?></td>
                        <td><?php echo e($item['category_name']); ?></td>
                        <td><?php echo format_rupiah($item['price']); ?></td>
                        <td><span class="badge <?php echo e($item['status']); ?>"><?php echo e(strtoupper($item['status'])); ?></span></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="listing_id" value="<?php echo (int) $item['id']; ?>">
                                <label class="sr-only" for="action-<?php echo (int) $item['id']; ?>">Aksi moderasi untuk <?php echo e($item['title']); ?></label>
                                <select id="action-<?php echo (int) $item['id']; ?>" name="action">
                                    <option value="approved">Approve</option>
                                    <option value="rejected">Reject</option>
                                </select>
                                <label class="sr-only" for="note-<?php echo (int) $item['id']; ?>">Catatan moderasi untuk <?php echo e($item['title']); ?></label>
                                <textarea id="note-<?php echo (int) $item['id']; ?>" name="note" rows="2" placeholder="Catatan"></textarea>
                                <button type="submit">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</body>
</html>

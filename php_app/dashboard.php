<?php
require_once __DIR__ . '/functions.php';
require_role(['admin', 'seller']);

$user = current_user();
$conn = db_connect();
$isAdmin = $user['role'] === 'admin';
$store = $isAdmin ? null : get_user_store((int) $user['id']);
$flash = take_flash();

if ($isAdmin) {
    $sql = "SELECT l.*, c.name AS category_name, s.name AS store_name
        FROM listings l
        JOIN categories c ON c.id = l.category_id
        JOIN stores s ON s.id = l.store_id
        ORDER BY l.created_at DESC";
    $result = $conn->query($sql);
    if (!$result) {
        die('Gagal memuat seluruh listing: ' . e($conn->error));
    }
    $listings = $result->fetch_all(MYSQLI_ASSOC);
} else {
    if (!$store) {
        redirect('index.php');
    }

    $sql = "SELECT l.*, c.name AS category_name, s.name AS store_name
        FROM listings l
        JOIN categories c ON c.id = l.category_id
        JOIN stores s ON s.id = l.store_id
        WHERE l.store_id = ?
        ORDER BY l.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $store['id']);
    $stmt->execute();
    $listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fff7fa; }
        .container { width: 1100px; max-width: 95%; margin: 0 auto; }
        .topbar { background: #87304e; color: white; padding: 16px 0; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .nav a { color: white; text-decoration: none; margin-left: 14px; }
        .panel { background: white; margin: 24px 0; padding: 24px; border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #ead5dd; padding: 12px 10px; text-align: left; }
        .btn { display: inline-block; background: #bd416d; color: white; padding: 10px 14px; border-radius: 8px; text-decoration: none; }
        .btn.danger { background: #b42318; }
        .btn.warning { background: #d97706; }
        .success { padding: 12px; margin-bottom: 16px; border-radius: 8px; background: #ecfdf3; color: #027a48; }
        .error { padding: 12px; margin-bottom: 16px; border-radius: 8px; background: #fee4e2; color: #b42318; }
        .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .actions form { margin: 0; }
        button.btn { border: 0; cursor: pointer; font: inherit; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="topbar">
        <div class="container nav">
            <div><strong>PromosiKita</strong> / Dashboard</div>
            <nav aria-label="Navigasi utama">
                <a href="index.php">Beranda</a>
                <?php if ($isAdmin): ?>
                    <a href="admin.php">Panel Admin</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="panel">
            <?php if ($flash): ?>
                <div class="<?php echo e($flash['type'] === 'success' ? 'success' : 'error'); ?>" role="status" aria-live="polite"><?php echo e($flash['message']); ?></div>
            <?php endif; ?>
            <h2>Selamat datang, <?php echo e($user['name']); ?></h2>
            <p><?php echo $isAdmin ? 'Akses:' : 'Nama Toko:'; ?>
                <strong><?php echo $isAdmin ? 'Seluruh listing' : e($store['name']); ?></strong>
            </p>
            <a href="create_listing.php" class="btn">+ Tambah Produk</a>
        </div>

        <div class="panel">
            <h3><?php echo $isAdmin ? 'Seluruh Listing' : 'Daftar Produk Saya'; ?></h3>
            <?php if (empty($listings)): ?>
                <p role="status" aria-live="polite"><?php echo $isAdmin ? 'Belum ada listing.' : 'Belum ada produk yang Anda tulis. Silakan tambah produk baru.'; ?></p>
            <?php else: ?>
                <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <?php if ($isAdmin): ?><th>Toko</th><?php endif; ?>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listings as $item): ?>
                            <tr>
                                <td><?php echo e($item['title']); ?></td>
                                <?php if ($isAdmin): ?><td><?php echo e($item['store_name']); ?></td><?php endif; ?>
                                <td><?php echo e($item['category_name']); ?></td>
                                <td><?php echo format_rupiah($item['price']); ?></td>
                                <td><?php echo e($item['status']); ?></td>
                                <td class="actions">
                                    <a class="btn warning" href="edit_listing.php?id=<?php echo (int) $item['id']; ?>">Edit</a>
                                    <form method="post" action="delete_listing.php" onsubmit="return confirm('Hapus listing ini?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="listing_id" value="<?php echo (int) $item['id']; ?>">
                                        <button class="btn danger" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

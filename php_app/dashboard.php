<?php
require_once __DIR__ . '/functions.php';
require_login();

$user = current_user();
$conn = db_connect();
$store = get_user_store((int) $user['id']);

if ($user['role'] === 'admin') {
    redirect('admin.php');
}

$sql = "SELECT l.*, c.name AS category_name FROM listings l JOIN categories c ON c.id = l.category_id WHERE l.store_id = ? ORDER BY l.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $store['id']);
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Seller - PromosiKita</title>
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
    </style>
</head>
<body>
    <div class="topbar">
        <div class="container nav">
            <div><strong>PromosiKita</strong> / Dashboard</div>
            <div>
                <a href="index.php">Beranda</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="panel">
            <h2>Selamat datang, <?php echo e($user['name']); ?></h2>
            <p>Nama Toko: <strong><?php echo e($store['name'] ?? '-'); ?></strong></p>
            <a href="create_listing.php" class="btn">+ Tambah Produk</a>
        </div>

        <div class="panel">
            <h3>Daftar Produk Saya</h3>
            <?php if (empty($listings)): ?>
                <p>Belum ada produk yang Anda tulis. Silakan tambah produk baru.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Judul</th>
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
                                <td><?php echo e($item['category_name']); ?></td>
                                <td><?php echo format_rupiah($item['price']); ?></td>
                                <td><?php echo e($item['status']); ?></td>
                                <td>
                                    <a class="btn warning" href="edit_listing.php?id=<?php echo (int) $item['id']; ?>">Edit</a>
                                    <a class="btn danger" href="delete_listing.php?id=<?php echo (int) $item['id']; ?>" onclick="return confirm('Hapus listing ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

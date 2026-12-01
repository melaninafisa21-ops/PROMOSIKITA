<?php
require_once __DIR__ . '/functions.php';

$conn = db_connect();

$search = trim($_GET['search'] ?? '');
$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;

$sql = "
    SELECT l.*, c.name AS category_name, s.name AS store_name
    FROM listings l
    JOIN categories c ON c.id = l.category_id
    JOIN stores s ON s.id = l.store_id
    WHERE l.status = 'approved'
      AND (? = '' OR l.title LIKE ? OR c.name LIKE ?)
      AND (? = 0 OR l.category_id = ?)
    ORDER BY l.created_at DESC
";
$searchLike = '%' . $search . '%';
$stmt = $conn->prepare($sql);
$stmt->bind_param('sssii', $search, $searchLike, $searchLike, $categoryId, $categoryId);
$stmt->execute();
$result = $stmt->get_result();
$products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$categories = get_category_options();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PromosiKita | Katalog Produk UMKM</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fff7fa; color: #342a2e; }
        a { text-decoration: none; color: inherit; }
        .container { width: 1100px; max-width: 95%; margin: 0 auto; }
        .topbar { background: #87304e; color: white; padding: 14px 0; }
        .nav { display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 18px; align-items: center; }
        .hero { background: linear-gradient(125deg, #f4c9d8, #f8e3ea 66%, #e4f1e6); color: #342a2e; padding: 40px 0; }
        .search-box { display: flex; gap: 10px; flex-wrap: wrap; }
        .search-box input, .search-box select, .search-box button { padding: 12px; border-radius: 8px; border: 1px solid #ead5dd; }
        .search-box button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin: 30px 0; }
        .card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 6px 18px rgba(0,0,0,0.06); }
        .card img { width: 100%; height: 180px; object-fit: cover; background: #ddd; }
        .card-body { padding: 16px; }
        .tag { font-size: 12px; color: #87304e; background: #f6d4e0; padding: 4px 8px; border-radius: 999px; display: inline-block; }
        .price { font-size: 20px; font-weight: bold; color: #342a2e; margin: 12px 0; }
        .btn { display: inline-block; background: #bd416d; color: white; padding: 10px 14px; border-radius: 8px; }
        .btn.secondary { background: #e4f1e6; color: #385a43; }
        .empty { text-align: center; padding: 48px 16px; background: white; border-radius: 12px; }
        .small { font-size: 14px; color: #58657a; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="topbar">
        <div class="container nav">
            <div><strong>PromosiKita</strong></div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <?php if (current_user()): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hero">
        <div class="container">
            <h1>Temukan produk UMKM pilihan terbaik</h1>
            <p>Etalase promosi produk pelaku UMKM dengan redirect ke kanal jualan asli.</p>
            <form method="GET" class="search-box">
                <label class="sr-only" for="search">Cari berdasarkan judul atau kategori</label>
                <input id="search" type="search" name="search" value="<?php echo e($search); ?>" placeholder="Cari berdasarkan judul atau kategori..." style="width: 320px;">
                <label class="sr-only" for="category">Filter kategori</label>
                <select id="category" name="category">
                    <option value="0">Semua kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($categoryId === (int) $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo e($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Cari</button>
            </form>
            <p class="small">Ini backend utama PHP/MySQL. <a href="https://promosikita-948t.vercel.app/" target="_blank" rel="noopener noreferrer">Coba demo statis di Vercel</a>; data demo tersimpan di browser.</p>
        </div>
    </div>

    <div class="container">
        <div class="grid">
            <?php if (empty($products)): ?>
                <div class="empty" role="status" aria-live="polite" style="grid-column: 1 / -1;">
                    <h3>Belum ada produk</h3>
                    <p><?php echo $search !== '' || $categoryId > 0 ? 'Coba ubah pencarian atau filter kategori.' : 'Produk yang disetujui admin akan muncul di sini.'; ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="card">
                        <img src="https://placehold.co/600x400/edf4ff/123d8c?text=<?php echo urlencode($product['title']); ?>" alt="Foto produk <?php echo e($product['title']); ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                        <div class="image-fallback" role="img" aria-label="Gambar produk <?php echo e($product['title']); ?> tidak tersedia" hidden>Gambar produk tidak tersedia</div>
                        <div class="card-body">
                            <span class="tag"><?php echo e($product['category_name']); ?></span>
                            <h3><?php echo e($product['title']); ?></h3>
                            <div class="small">by <?php echo e($product['store_name']); ?></div>
                            <div class="price"><?php echo format_rupiah($product['price']); ?></div>
                            <a class="btn" href="listing_detail.php?id=<?php echo (int) $product['id']; ?>">Lihat Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

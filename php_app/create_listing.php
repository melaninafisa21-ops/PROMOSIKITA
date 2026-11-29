<?php
require_once __DIR__ . '/functions.php';
require_role(['admin', 'seller']);

$user = current_user();
$conn = db_connect();
$isAdmin = $user['role'] === 'admin';
$store = $isAdmin ? null : get_user_store((int) $user['id']);
$stores = [];
if ($isAdmin) {
    $storeResult = $conn->query('SELECT id, name FROM stores WHERE is_active = 1 ORDER BY name');
    if (!$storeResult) {
        die('Gagal memuat daftar toko admin: ' . e($conn->error));
    }
    $stores = $storeResult->fetch_all(MYSQLI_ASSOC);
}
$categories = get_category_options();

if (!$isAdmin && !$store) {
    redirect('dashboard.php');
}

$message = '';
$selectedStoreId = $isAdmin ? (int) ($_POST['store_id'] ?? 0) : (int) $store['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $imageUrl = trim($_POST['image_url'] ?? '');
    $externalUrl = trim($_POST['external_url'] ?? '');
    $platform = trim($_POST['platform'] ?? 'whatsapp');
    $allowedPlatforms = ['whatsapp', 'shopee', 'tokopedia', 'tiktok', 'other'];

    if (!in_array($platform, $allowedPlatforms, true)) {
        $platform = 'other';
    }
    if ($externalUrl !== '' && !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
        $message = 'URL jualan tidak valid.';
    }
    if ($imageUrl !== '' && !filter_var($imageUrl, FILTER_VALIDATE_URL)) {
        $message = 'URL gambar tidak valid.';
    }

    if ($isAdmin) {
        $validStoreIds = array_map('intval', array_column($stores, 'id'));
        if (!in_array($selectedStoreId, $validStoreIds, true)) {
            $selectedStoreId = 0;
        }
    }

    if ($title === '' || $description === '' || $categoryId <= 0 || $price <= 0 || $selectedStoreId <= 0 || $externalUrl === '') {
        $message = 'Pilih toko yang valid dan lengkapi judul, deskripsi, kategori, serta harga.';
    } elseif ($message === '') {
        $slugBase = generate_slug($title);
        $slug = $slugBase;
        $count = 1;
        while (true) {
            $check = $conn->prepare('SELECT id FROM listings WHERE slug = ? LIMIT 1');
            $check->bind_param('s', $slug);
            $check->execute();
            $res = $check->get_result();
            if ($res->num_rows === 0) {
                break;
            }
            $slug = $slugBase . '-' . $count;
            $count++;
        }

        $stmt = $conn->prepare('INSERT INTO listings (store_id, category_id, title, slug, description, price, status, created_at) VALUES (?, ?, ?, ?, ?, ?, "pending", NOW())');
        $stmt->bind_param('iisssd', $selectedStoreId, $categoryId, $title, $slug, $description, $price);

        if ($stmt->execute()) {
            $listingId = $conn->insert_id;

            if ($imageUrl !== '') {
                $imgStmt = $conn->prepare('INSERT INTO listing_images (listing_id, image_url, is_primary) VALUES (?, ?, 1)');
                $imgStmt->bind_param('is', $listingId, $imageUrl);
                $imgStmt->execute();
            }

            if ($externalUrl !== '') {
                $linkStmt = $conn->prepare('INSERT INTO listing_links (listing_id, platform, label, url, is_primary) VALUES (?, ?, ?, ?, 1)');
                $label = strtoupper($platform);
                $linkStmt->bind_param('isss', $listingId, $platform, $label, $externalUrl);
                $linkStmt->execute();
            }

            redirect('dashboard.php');
        } else {
            $message = 'Gagal menyimpan produk. Coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Produk - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff7fa; margin: 0; }
        .container { width: 900px; max-width: 95%; margin: 40px auto; background: white; padding: 28px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        input, textarea, select, button { width: 100%; padding: 12px; box-sizing: border-box; border-radius: 10px; border: 1px solid #ead5dd; margin-top: 8px; }
        button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #fee4e2; color: #b42318; }
        .top-links { margin-bottom: 18px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-links">
            <a href="dashboard.php">&larr; Kembali ke Dashboard</a>
        </div>
        <h2>Tambah Produk Baru</h2>

        <?php if ($message): ?>
            <div class="message error"><?php echo e($message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php if ($isAdmin): ?>
                <label>Seller / Toko</label>
                <select name="store_id" required>
                    <option value="">Pilih toko</option>
                    <?php foreach ($stores as $sellerStore): ?>
                        <option value="<?php echo (int) $sellerStore['id']; ?>" <?php echo $selectedStoreId === (int) $sellerStore['id'] ? 'selected' : ''; ?>>
                            <?php echo e($sellerStore['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label>Judul Produk</label>
            <input type="text" name="title" required>

            <label>Deskripsi</label>
            <textarea name="description" rows="5" required></textarea>

            <label>Harga</label>
            <input type="number" name="price" step="100" min="1000" required>

            <label>Kategori</label>
            <select name="category_id" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int) $cat['id']; ?>"><?php echo e($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label>URL Gambar</label>
            <input type="text" name="image_url" placeholder="https://example.com/product.jpg">

            <label>Platform Tujuan</label>
            <select name="platform">
                <option value="whatsapp">WhatsApp</option>
                <option value="shopee">Shopee</option>
                <option value="tokopedia">Tokopedia</option>
                <option value="tiktok">TikTok</option>
                <option value="other">Lainnya</option>
            </select>

            <label>URL Toko / Link Jualan</label>
            <input type="url" name="external_url" placeholder="https://wa.me/628... atau https://shopee.co.id/..." required>

            <button type="submit" style="margin-top: 18px;">Simpan Produk</button>
        </form>
    </div>
</body>
</html>

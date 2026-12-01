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

$errors = [];
$success = '';
$allowedPlatforms = ['whatsapp', 'shopee', 'tokopedia', 'tiktok', 'other'];
$selectedStoreId = $isAdmin ? (int) ($_POST['store_id'] ?? 0) : (int) $store['id'];
$linkUrls = [];
$linkPlatforms = [];
$categoryId = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priceValue = trim((string) ($_POST['price'] ?? ''));
    $price = (int) $priceValue;
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $imageUrl = trim($_POST['image_url'] ?? '');
    $linkUrls = $_POST['link_url'] ?? [];
    $linkPlatforms = $_POST['link_platform'] ?? [];
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    }
    if ($title === '') {
        $errors['title'] = 'Judul produk wajib diisi.';
    }
    if ($description === '') {
        $errors['description'] = 'Deskripsi wajib diisi.';
    }
    if (!is_valid_price($priceValue)) {
        $errors['price'] = 'Harga harus berupa angka bulat minimal Rp1.000.';
    }
    if ($categoryId <= 0) {
        $errors['category_id'] = 'Pilih kategori produk.';
    }
    if ($imageUrl !== '' && (!preg_match('/^https?:\/\//i', $imageUrl) || !normalize_sales_url($imageUrl))) {
        $errors['image_url'] = 'URL gambar harus menggunakan http:// atau https://.';
    } elseif ($imageUrl !== '') {
        $imageUrl = normalize_sales_url($imageUrl);
    }

    $validLinks = [];
    if (!is_array($linkUrls) || !is_array($linkPlatforms) || count($linkUrls) > 5 || count($linkPlatforms) > 5) {
        $errors['links'] = 'Maksimal 5 link penjualan.';
        $linkUrls = [];
        $linkPlatforms = [];
    }
    foreach ($linkUrls as $index => $rawUrl) {
        $rawUrl = trim((string) $rawUrl);
        if ($rawUrl === '') {
            continue;
        }
        $url = normalize_sales_url($rawUrl);
        if (!$url) {
            $errors['link_' . $index] = 'URL harus menggunakan http://, https://, atau wa.me yang valid.';
            continue;
        }
        $platform = $linkPlatforms[$index] ?? 'other';
        if (!in_array($platform, $allowedPlatforms, true)) {
            $platform = 'other';
        }
        $validLinks[] = ['url' => $url, 'platform' => $platform];
    }
    if (!$validLinks) {
        $errors['links'] = 'Tambahkan minimal satu link penjualan yang valid.';
    }

    if ($isAdmin) {
        $validStoreIds = array_map('intval', array_column($stores, 'id'));
        if (!in_array($selectedStoreId, $validStoreIds, true)) {
            $selectedStoreId = 0;
        }
    }

    if ($selectedStoreId <= 0) {
        $errors['store_id'] = 'Pilih toko yang valid.';
    }

    if (!$errors) {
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

        $conn->begin_transaction();
        try {
            if (!$stmt->execute()) {
                throw new RuntimeException('Listing insert failed.');
            }

            $listingId = $conn->insert_id;

            if ($imageUrl !== '') {
                $imgStmt = $conn->prepare('INSERT INTO listing_images (listing_id, image_url, is_primary) VALUES (?, ?, 1)');
                $imgStmt->bind_param('is', $listingId, $imageUrl);
                if (!$imgStmt->execute()) {
                    throw new RuntimeException('Image insert failed.');
                }
            }

            foreach ($validLinks as $index => $link) {
                $primary = $index === 0 ? 1 : 0;
                $linkStmt = $conn->prepare('INSERT INTO listing_links (listing_id, platform, label, url, is_primary) VALUES (?, ?, ?, ?, ?)');
                $label = strtoupper($link['platform']);
                $linkStmt->bind_param('isssi', $listingId, $link['platform'], $label, $link['url'], $primary);
                if (!$linkStmt->execute()) {
                    throw new RuntimeException('Link insert failed.');
                }
            }

            $conn->commit();
            set_flash('success', 'Listing berhasil ditambahkan dan menunggu moderasi.');
            redirect('dashboard.php');
        } catch (Throwable $error) {
            $conn->rollback();
            $errors['form'] = 'Gagal menyimpan produk. Coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Produk - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff7fa; margin: 0; }
        .container { width: 900px; max-width: 95%; margin: 40px auto; background: white; padding: 28px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        input, textarea, select, button { width: 100%; padding: 12px; box-sizing: border-box; border-radius: 10px; border: 1px solid #ead5dd; margin-top: 8px; }
        button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #fee4e2; color: #b42318; }
        .field-error { display: block; color: #b42318; min-height: 1.2em; font-size: 14px; }
        .top-links { margin-bottom: 18px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="container">
        <div class="top-links">
            <a href="dashboard.php">&larr; Kembali ke Dashboard</a>
        </div>
        <h2>Tambah Produk Baru</h2>

        <?php if (!empty($errors['form'])): ?>
            <div class="message error" role="alert"><?php echo e($errors['form']); ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <?php if ($isAdmin): ?>
                <label for="store_id">Seller / Toko</label>
                <select id="store_id" name="store_id" required aria-describedby="store-id-error">
                    <option value="">Pilih toko</option>
                    <?php foreach ($stores as $sellerStore): ?>
                        <option value="<?php echo (int) $sellerStore['id']; ?>" <?php echo $selectedStoreId === (int) $sellerStore['id'] ? 'selected' : ''; ?>>
                            <?php echo e($sellerStore['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span id="store-id-error" class="field-error" aria-live="polite"><?php echo e($errors['store_id'] ?? ''); ?></span>
            <?php endif; ?>

            <label for="title">Judul Produk</label>
            <input id="title" type="text" name="title" value="<?php echo e($_POST['title'] ?? ''); ?>" required aria-describedby="title-error">
            <span id="title-error" class="field-error" aria-live="polite"><?php echo e($errors['title'] ?? ''); ?></span>

            <label for="description">Deskripsi</label>
            <textarea id="description" name="description" rows="5" required aria-describedby="description-error"><?php echo e($_POST['description'] ?? ''); ?></textarea>
            <span id="description-error" class="field-error" aria-live="polite"><?php echo e($errors['description'] ?? ''); ?></span>

            <label for="price">Harga</label>
            <input id="price" type="number" name="price" step="1" min="1000" value="<?php echo e($_POST['price'] ?? ''); ?>" required aria-describedby="price-error">
            <span id="price-error" class="field-error" aria-live="polite"><?php echo e($errors['price'] ?? ''); ?></span>

            <label for="category_id">Kategori</label>
            <select id="category_id" name="category_id" required aria-describedby="category-error">
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo $categoryId === (int) $cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <span id="category-error" class="field-error" aria-live="polite"><?php echo e($errors['category_id'] ?? ''); ?></span>

            <label for="image_url">URL Gambar</label>
            <input id="image_url" type="url" name="image_url" value="<?php echo e($_POST['image_url'] ?? ''); ?>" placeholder="https://example.com/product.jpg" aria-describedby="image-url-error">
            <span id="image-url-error" class="field-error" aria-live="polite"><?php echo e($errors['image_url'] ?? ''); ?></span>

            <fieldset class="link-group">
                <legend>Link penjualan (1–5)</legend>
            <?php for ($index = 0; $index < 5; $index++): ?>
                <?php
                    $platformValue = $linkPlatforms[$index] ?? ($index === 0 ? 'whatsapp' : 'other');
                    $urlValue = is_array($linkUrls) ? ($linkUrls[$index] ?? '') : '';
                ?>
                <label for="link-platform-<?php echo $index; ?>">Platform penjualan <?php echo $index + 1; ?></label>
                <select id="link-platform-<?php echo $index; ?>" name="link_platform[]">
                    <?php foreach ($allowedPlatforms as $platformOption): ?>
                        <option value="<?php echo e($platformOption); ?>" <?php echo $platformValue === $platformOption ? 'selected' : ''; ?>><?php echo e(ucfirst($platformOption)); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="link-url-<?php echo $index; ?>">URL penjualan <?php echo $index + 1; ?></label>
                <input id="link-url-<?php echo $index; ?>" type="text" name="link_url[]" value="<?php echo e($urlValue); ?>" placeholder="https://..., atau wa.me/... " <?php echo $index === 0 ? 'required' : ''; ?> aria-describedby="link-error-<?php echo $index; ?>">
                <span id="link-error-<?php echo $index; ?>" class="field-error" aria-live="polite"><?php echo e($errors['link_' . $index] ?? ($index === 0 ? ($errors['links'] ?? '') : '')); ?></span>
            <?php endfor; ?>
            </fieldset>

            <button type="submit" style="margin-top: 18px;">Simpan Produk</button>
        </form>
    </div>
</body>
</html>

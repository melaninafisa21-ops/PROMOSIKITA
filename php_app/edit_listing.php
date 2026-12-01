<?php
require_once __DIR__ . '/functions.php';
require_role(['admin', 'seller']);

$user = current_user();
$isAdmin = $user['role'] === 'admin';
$conn = db_connect();
$store = $isAdmin ? null : get_user_store((int) $user['id']);

$id = (int) ($_GET['id'] ?? 0);
if ($isAdmin) {
    $stmt = $conn->prepare('SELECT * FROM listings WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
} else {
    if (!$store) {
            set_flash('error', 'Anda tidak memiliki izin untuk mengubah listing ini.');
        redirect('dashboard.php');
    }

    $stmt = $conn->prepare('SELECT * FROM listings WHERE id = ? AND store_id = ? LIMIT 1');
    $stmt->bind_param('ii', $id, $store['id']);
}
$stmt->execute();
$listing = $stmt->get_result()->fetch_assoc();

if (!$listing) {
    set_flash('error', 'Listing tidak ditemukan atau Anda tidak memiliki izin untuk mengubahnya.');
    redirect('dashboard.php');
}

$categories = get_category_options();
$allowedStatuses = ['draft', 'pending', 'approved', 'rejected', 'inactive', 'archived'];
$imageStmt = $conn->prepare('SELECT image_url FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC LIMIT 1');
$imageStmt->bind_param('i', $id);
$imageStmt->execute();
$existingImage = $imageStmt->get_result()->fetch_assoc();
$existingImageUrl = $existingImage['image_url'] ?? '';
$linkStmt = $conn->prepare('SELECT platform, url FROM listing_links WHERE listing_id = ? ORDER BY is_primary DESC, id ASC');
$linkStmt->bind_param('i', $id);
$linkStmt->execute();
$existingLinks = $linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priceValue = trim((string) ($_POST['price'] ?? ''));
    $price = (int) $priceValue;
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $imageUrl = trim($_POST['image_url'] ?? '');
    $linkUrls = $_POST['link_url'] ?? [];
    $linkPlatforms = $_POST['link_platform'] ?? [];
    $status = $isAdmin ? ($_POST['status'] ?? $listing['status']) : 'pending';

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    }
    if ($title === '') $errors['title'] = 'Judul produk wajib diisi.';
    if ($description === '') $errors['description'] = 'Deskripsi wajib diisi.';
    if (!is_valid_price($priceValue)) $errors['price'] = 'Harga harus berupa angka bulat minimal Rp1.000.';
    if ($categoryId <= 0 || !in_array($categoryId, array_map('intval', array_column($categories, 'id')), true)) {
        $errors['category_id'] = 'Pilih kategori yang valid.';
    }
    if (!in_array($status, $allowedStatuses, true)) {
        $errors['status'] = 'Status listing tidak valid.';
    }
    if ($imageUrl !== '' && (!preg_match('/^https?:\/\//i', $imageUrl) || !normalize_sales_url($imageUrl))) {
        $errors['image_url'] = 'URL gambar harus menggunakan http:// atau https://.';
    } elseif ($imageUrl !== '') {
        $imageUrl = normalize_sales_url($imageUrl);
    }

    $validLinks = [];
    $allowedPlatforms = ['whatsapp', 'shopee', 'tokopedia', 'tiktok', 'other'];
    if (!is_array($linkUrls) || !is_array($linkPlatforms) || count($linkUrls) > 5 || count($linkPlatforms) > 5) {
        $errors['links'] = 'Maksimal 5 link penjualan.';
        $linkUrls = [];
        $linkPlatforms = [];
    }
    foreach ($linkUrls as $index => $rawUrl) {
        $rawUrl = trim((string) $rawUrl);
        if ($rawUrl === '') continue;
        $url = normalize_sales_url($rawUrl);
        if (!$url) {
            $errors['link_' . $index] = 'URL harus menggunakan http://, https://, atau wa.me yang valid.';
            continue;
        }
        $platform = $linkPlatforms[$index] ?? 'other';
        if (!in_array($platform, $allowedPlatforms, true)) $platform = 'other';
        $validLinks[] = ['platform' => $platform, 'url' => $url];
    }
    if (!$validLinks) $errors['links'] = 'Tambahkan minimal satu link penjualan yang valid.';

    if (!$errors) {
        $slug = generate_slug($title);
        $newSlug = $slug;
        $counter = 1;
        do {
            $check = $conn->prepare('SELECT id FROM listings WHERE slug = ? AND id != ? LIMIT 1');
            $check->bind_param('si', $newSlug, $id);
            $check->execute();
            $result = $check->get_result();
            if ($result->num_rows === 0) {
                break;
            }
            $newSlug = $slug . '-' . $counter;
            $counter++;
        } while (true);

        $conn->begin_transaction();
        try {
            if ($isAdmin) {
                $update = $conn->prepare('UPDATE listings SET title = ?, slug = ?, description = ?, price = ?, category_id = ?, status = ? WHERE id = ?');
                $update->bind_param('sssdisi', $title, $newSlug, $description, $price, $categoryId, $status, $id);
            } else {
                $update = $conn->prepare('UPDATE listings SET title = ?, slug = ?, description = ?, price = ?, category_id = ?, status = ? WHERE id = ? AND store_id = ?');
                $update->bind_param('sssdisii', $title, $newSlug, $description, $price, $categoryId, $status, $id, $store['id']);
            }
            if (!$update->execute()) throw new RuntimeException('Listing update failed.');

            $deleteLinks = $conn->prepare('DELETE FROM listing_links WHERE listing_id = ?');
            $deleteLinks->bind_param('i', $id);
            if (!$deleteLinks->execute()) throw new RuntimeException('Link update failed.');
            $deleteImages = $conn->prepare('DELETE FROM listing_images WHERE listing_id = ?');
            $deleteImages->bind_param('i', $id);
            if (!$deleteImages->execute()) throw new RuntimeException('Image update failed.');

            if ($imageUrl !== '') {
                $imageUpdate = $conn->prepare('INSERT INTO listing_images (listing_id, image_url, is_primary) VALUES (?, ?, 1)');
                $imageUpdate->bind_param('is', $id, $imageUrl);
                if (!$imageUpdate->execute()) throw new RuntimeException('Image save failed.');
            }
            foreach ($validLinks as $index => $link) {
                $label = strtoupper($link['platform']);
                $primary = $index === 0 ? 1 : 0;
                $linkUpdate = $conn->prepare('INSERT INTO listing_links (listing_id, platform, label, url, is_primary) VALUES (?, ?, ?, ?, ?)');
                $linkUpdate->bind_param('isssi', $id, $link['platform'], $label, $link['url'], $primary);
                if (!$linkUpdate->execute()) throw new RuntimeException('Link save failed.');
            }

            $conn->commit();
            set_flash('success', 'Listing berhasil diperbarui.');
            redirect('dashboard.php');
        } catch (Throwable $error) {
            $conn->rollback();
            $errors['form'] = 'Gagal memperbarui listing. Coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Listing - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff7fa; margin: 0; }
        .container { width: 900px; max-width: 95%; margin: 40px auto; background: white; padding: 28px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        input, textarea, select, button { width: 100%; padding: 12px; box-sizing: border-box; border-radius: 10px; border: 1px solid #ead5dd; margin-top: 8px; }
        button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #fee4e2; color: #b42318; }
        .field-error { display: block; color: #b42318; min-height: 1.2em; font-size: 14px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="container">
        <div style="margin-bottom: 18px;"><a href="dashboard.php">&larr; Kembali ke Dashboard</a></div>
        <h2>Edit Produk</h2>

        <?php if (!empty($errors['form'])): ?>
            <div class="message error" role="alert"><?php echo e($errors['form']); ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <label for="title">Judul Produk</label>
            <input id="title" type="text" name="title" value="<?php echo e($_POST['title'] ?? $listing['title']); ?>" required aria-describedby="title-error">
            <span id="title-error" class="field-error" aria-live="polite"><?php echo e($errors['title'] ?? ''); ?></span>

            <label for="description">Deskripsi</label>
            <textarea id="description" name="description" rows="5" required aria-describedby="description-error"><?php echo e($_POST['description'] ?? $listing['description']); ?></textarea>
            <span id="description-error" class="field-error" aria-live="polite"><?php echo e($errors['description'] ?? ''); ?></span>

            <label for="price">Harga</label>
            <input id="price" type="number" name="price" step="1" min="1000" value="<?php echo e($_POST['price'] ?? (string) (int) $listing['price']); ?>" required aria-describedby="price-error">
            <span id="price-error" class="field-error" aria-live="polite"><?php echo e($errors['price'] ?? ''); ?></span>

            <label for="category_id">Kategori</label>
            <select id="category_id" name="category_id" required aria-describedby="category-error">
                <?php foreach ($categories as $cat): ?>
                    <?php $selectedCategoryId = (int) ($_POST['category_id'] ?? $listing['category_id']); ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($selectedCategoryId === (int) $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo e($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span id="category-error" class="field-error" aria-live="polite"><?php echo e($errors['category_id'] ?? ''); ?></span>

            <label for="image_url">URL Gambar</label>
            <input id="image_url" type="url" name="image_url" value="<?php echo e($_POST['image_url'] ?? $existingImageUrl); ?>" placeholder="https://example.com/product.jpg" aria-describedby="image-url-error">
            <span id="image-url-error" class="field-error" aria-live="polite"><?php echo e($errors['image_url'] ?? ''); ?></span>

            <fieldset class="link-group">
                <legend>Link penjualan (1–5)</legend>
            <?php for ($index = 0; $index < 5; $index++): ?>
                <?php
                    $savedLink = $existingLinks[$index] ?? [];
                    $platformValue = is_array($_POST['link_platform'] ?? null)
                        ? ($_POST['link_platform'][$index] ?? ($savedLink['platform'] ?? 'other'))
                        : ($savedLink['platform'] ?? 'other');
                    $urlValues = is_array($_POST['link_url'] ?? null) ? $_POST['link_url'] : [];
                    $urlValue = $urlValues[$index] ?? ($savedLink['url'] ?? '');
                ?>
                <label for="link-platform-<?php echo $index; ?>">Platform penjualan <?php echo $index + 1; ?></label>
                <select id="link-platform-<?php echo $index; ?>" name="link_platform[]">
                    <?php foreach (['whatsapp', 'shopee', 'tokopedia', 'tiktok', 'other'] as $platformOption): ?>
                        <option value="<?php echo e($platformOption); ?>" <?php echo $platformValue === $platformOption ? 'selected' : ''; ?>><?php echo e(ucfirst($platformOption)); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="link-url-<?php echo $index; ?>">URL penjualan <?php echo $index + 1; ?></label>
                <input id="link-url-<?php echo $index; ?>" type="text" name="link_url[]" value="<?php echo e($urlValue); ?>" placeholder="https://..., atau wa.me/..." <?php echo $index === 0 ? 'required' : ''; ?> aria-describedby="link-error-<?php echo $index; ?>">
                <span id="link-error-<?php echo $index; ?>" class="field-error" aria-live="polite"><?php echo e($errors['link_' . $index] ?? ($index === 0 ? ($errors['links'] ?? '') : '')); ?></span>
            <?php endfor; ?>
            </fieldset>

            <?php if ($isAdmin): ?>
                <label for="status">Status</label>
                <select id="status" name="status" aria-describedby="status-error">
                    <?php foreach ($allowedStatuses as $allowedStatus): ?>
                        <option value="<?php echo e($allowedStatus); ?>" <?php echo $listing['status'] === $allowedStatus ? 'selected' : ''; ?>>
                            <?php echo e(ucfirst($allowedStatus)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span id="status-error" class="field-error" aria-live="polite"><?php echo e($errors['status'] ?? ''); ?></span>
            <?php endif; ?>

            <button type="submit" style="margin-top: 18px;">Update Produk</button>
        </form>
    </div>
</body>
</html>

<?php
require_once __DIR__ . '/functions.php';
require_login();

$user = current_user();
$conn = db_connect();
$store = get_user_store((int) $user['id']);

if (!$store) {
    redirect('dashboard.php');
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM listings WHERE id = ? AND store_id = ? LIMIT 1');
$stmt->bind_param('ii', $id, $store['id']);
$stmt->execute();
$listing = $stmt->get_result()->fetch_assoc();

if (!$listing) {
    redirect('dashboard.php');
}

$categories = get_category_options();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';

    if ($title === '' || $description === '' || $categoryId <= 0 || $price <= 0) {
        $message = 'Semua field wajib diisi.';
    } else {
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

        $update = $conn->prepare('UPDATE listings SET title = ?, slug = ?, description = ?, price = ?, category_id = ?, status = ? WHERE id = ? AND store_id = ?');
        $update->bind_param('sssdssii', $title, $newSlug, $description, $price, $categoryId, $status, $id, $store['id']);
        $update->execute();

        redirect('dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Listing - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff7fa; margin: 0; }
        .container { width: 900px; max-width: 95%; margin: 40px auto; background: white; padding: 28px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        input, textarea, select, button { width: 100%; padding: 12px; box-sizing: border-box; border-radius: 10px; border: 1px solid #ead5dd; margin-top: 8px; }
        button { background: #bd416d; color: white; border: none; cursor: pointer; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #fee4e2; color: #b42318; }
        a { color: #bd416d; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div style="margin-bottom: 18px;"><a href="dashboard.php">&larr; Kembali ke Dashboard</a></div>
        <h2>Edit Produk</h2>

        <?php if (!empty($message)): ?>
            <div class="message error"><?php echo e($message); ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Judul Produk</label>
            <input type="text" name="title" value="<?php echo e($listing['title']); ?>" required>

            <label>Deskripsi</label>
            <textarea name="description" rows="5" required><?php echo e($listing['description']); ?></textarea>

            <label>Harga</label>
            <input type="number" name="price" step="100" min="1000" value="<?php echo (float) $listing['price']; ?>" required>

            <label>Kategori</label>
            <select name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((int) $listing['category_id'] === (int) $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo e($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Status</label>
            <select name="status">
                <option value="draft" <?php echo ($listing['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                <option value="pending" <?php echo ($listing['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                <option value="approved" <?php echo ($listing['status'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                <option value="inactive" <?php echo ($listing['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            </select>

            <button type="submit" style="margin-top: 18px;">Update Produk</button>
        </form>
    </div>
</body>
</html>

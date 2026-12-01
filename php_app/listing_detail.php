<?php
require_once __DIR__ . '/functions.php';

$conn = db_connect();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('SELECT l.*, c.name AS category_name, s.name AS store_name, s.whatsapp_number
    FROM listings l
    JOIN categories c ON c.id = l.category_id
    JOIN stores s ON s.id = l.store_id
    WHERE l.id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product || $product['status'] !== 'approved') {
    header('Location: index.php');
    exit;
}

$linkStmt = $conn->prepare('SELECT * FROM listing_links WHERE listing_id = ? ORDER BY is_primary DESC, id ASC');
$linkStmt->bind_param('i', $id);
$linkStmt->execute();
$links = $linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$imageStmt = $conn->prepare('SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, id ASC');
$imageStmt->bind_param('i', $id);
$imageStmt->execute();
$images = $imageStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$primaryUrl = $links[0]['url'] ?? 'https://wa.me/6280000000000';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($product['title']); ?> - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #fff7fa; }
        .container { width: 1100px; max-width: 95%; margin: 0 auto; padding: 24px 0 60px; }
        .detail { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 28px; }
        .box { background: white; padding: 20px; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.04); }
        .image { width: 100%; height: 420px; object-fit: cover; border-radius: 12px; background: #ddd; }
        .btn { display: inline-block; padding: 12px 18px; border-radius: 10px; background: #bd416d; color: white; text-decoration: none; }
        .small { color: #55657f; font-size: 14px; }
        .price { font-size: 30px; font-weight: bold; }
        .link-btn { display: block; padding: 12px 14px; border-radius: 10px; background: #e4f1e6; color: #385a43; margin-top: 10px; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="container">
        <div style="margin-bottom: 20px;"><a href="index.php">&larr; Kembali ke beranda</a></div>

        <div class="detail">
            <div class="box">
                <?php if ($images): ?>
                    <img class="image" src="<?php echo e($images[0]['image_url']); ?>" alt="Foto produk <?php echo e($product['title']); ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                <?php else: ?>
                    <img class="image" src="https://placehold.co/800x500/edf4ff/123d8c?text=<?php echo urlencode($product['title']); ?>" alt="Foto produk <?php echo e($product['title']); ?>" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                <?php endif; ?>
                <div class="image-fallback detail-image-fallback" role="img" aria-label="Gambar produk <?php echo e($product['title']); ?> tidak tersedia" hidden>Gambar produk tidak tersedia</div>
            </div>

            <div class="box">
                <div class="small"><?php echo e($product['category_name']); ?></div>
                <h1><?php echo e($product['title']); ?></h1>
                <div class="small">Toko: <?php echo e($product['store_name']); ?></div>
                <div class="price"><?php echo format_rupiah($product['price']); ?></div>
                <p><?php echo nl2br(e($product['description'])); ?></p>

                <a class="btn" href="click.php?id=<?php echo (int) $product['id']; ?>&redirect=<?php echo urlencode($primaryUrl); ?>" target="_blank" rel="noopener noreferrer">Lihat & Beli</a>

                <?php foreach ($links as $link): ?>
                    <a class="link-btn" href="click.php?id=<?php echo (int) $product['id']; ?>&redirect=<?php echo urlencode($link['url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo e(strtoupper($link['platform'])); ?>: <?php echo e($link['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>

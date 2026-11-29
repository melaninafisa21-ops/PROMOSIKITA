<?php
require_once __DIR__ . '/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $error = 'Email sudah terdaftar.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (name, email, phone, password_hash, role, is_verified) VALUES (?, ?, ?, ?, "seller", 1)');
            $stmt->bind_param('ssss', $name, $email, $phone, $passwordHash);

            if ($stmt->execute()) {
                $userId = $conn->insert_id;
                $baseSlug = generate_slug($name . ' store');
                $slug = $baseSlug;
                $counter = 1;

                while (true) {
                    $check = $conn->prepare('SELECT id FROM stores WHERE slug = ? LIMIT 1');
                    $check->bind_param('s', $slug);
                    $check->execute();
                    $checkRes = $check->get_result();

                    if ($checkRes->num_rows === 0) {
                        break;
                    }

                    $slug = $baseSlug . '-' . $counter;
                    $counter++;
                }

                $storeName = $name . ' Store';
                $description = 'Toko resmi ' . $name;
                $storeStmt = $conn->prepare('INSERT INTO stores (user_id, name, slug, description, whatsapp_number, is_active) VALUES (?, ?, ?, ?, ?, 1)');
                $storeStmt->bind_param('issss', $userId, $storeName, $slug, $description, $phone);
                if ($storeStmt->execute()) {
                    $success = 'Pendaftaran berhasil. Silakan login.';
                    header('refresh:2;url=login.php');
                } else {
                    $error = 'Pendaftaran berhasil dibuat, tetapi toko gagal disiapkan. Hubungi administrator.';
                }
            } else {
                $error = 'Gagal menyimpan data. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: linear-gradient(125deg, #f4c9d8, #f8e3ea 66%, #e4f1e6); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .box { width: 460px; background: white; padding: 28px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        input { width: 100%; padding: 12px; margin: 10px 0; border-radius: 10px; border: 1px solid #ead5dd; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #bd416d; color: white; border: none; border-radius: 10px; cursor: pointer; }
        .error { color: #b42318; background: #fee4e2; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        .success { color: #027a48; background: #ecfdf3; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Daftar Seller</h2>

        <?php if ($error): ?>
            <div class="error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Nama lengkap" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Nomor WhatsApp">
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Konfirmasi Password" required>
            <button type="submit">Daftar</button>
        </form>

        <p>Sudah punya akun? <a href="login.php">Login</a></p>
        <p><a href="index.php">Kembali ke beranda</a></p>
    </div>
</body>
</html>

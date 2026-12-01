<?php
require_once __DIR__ . '/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors['name'] = 'Nama wajib diisi.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'Password minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Konfirmasi password tidak cocok.';
    }

    if (!$errors) {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $errors['email'] = 'Email sudah terdaftar.';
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
                    $errors['form'] = 'Pendaftaran berhasil dibuat, tetapi toko gagal disiapkan. Hubungi administrator.';
                }
            } else {
                $errors['form'] = 'Gagal menyimpan data. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: linear-gradient(125deg, #f4c9d8, #f8e3ea 66%, #e4f1e6); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .box { width: 460px; background: white; padding: 28px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        input { width: 100%; padding: 12px; margin: 10px 0; border-radius: 10px; border: 1px solid #ead5dd; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #bd416d; color: white; border: none; border-radius: 10px; cursor: pointer; }
        .error { color: #b42318; background: #fee4e2; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        .success { color: #027a48; background: #ecfdf3; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        .field-error { display: block; color: #b42318; min-height: 1.2em; font-size: 14px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
    <link rel="stylesheet" href="accessibility.css">
</head>
<body>
    <div class="box">
        <h2>Daftar Seller</h2>

        <?php if (!empty($errors['form'])): ?>
            <div class="error" role="alert"><?php echo e($errors['form']); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success" role="status" aria-live="polite"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <label for="name">Nama lengkap</label>
            <input id="name" type="text" name="name" placeholder="Nama lengkap" value="<?php echo e($_POST['name'] ?? ''); ?>" required aria-describedby="name-error">
            <span id="name-error" class="field-error" aria-live="polite"><?php echo e($errors['name'] ?? ''); ?></span>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="Email" value="<?php echo e($_POST['email'] ?? ''); ?>" required aria-describedby="email-error">
            <span id="email-error" class="field-error" aria-live="polite"><?php echo e($errors['email'] ?? ''); ?></span>
            <label for="phone">Nomor WhatsApp</label>
            <input id="phone" type="text" name="phone" placeholder="Nomor WhatsApp">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Password" minlength="6" required aria-describedby="password-error">
            <span id="password-error" class="field-error" aria-live="polite"><?php echo e($errors['password'] ?? ''); ?></span>
            <label for="confirm_password">Konfirmasi Password</label>
            <input id="confirm_password" type="password" name="confirm_password" placeholder="Konfirmasi Password" minlength="6" required aria-describedby="confirm-password-error">
            <span id="confirm-password-error" class="field-error" aria-live="polite"><?php echo e($errors['confirm_password'] ?? ''); ?></span>
            <button type="submit">Daftar</button>
        </form>

        <p>Sudah punya akun? <a href="login.php">Login</a></p>
        <p><a href="index.php">Kembali ke beranda</a></p>
    </div>
</body>
</html>

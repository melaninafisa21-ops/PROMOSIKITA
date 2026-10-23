<?php
require_once __DIR__ . '/functions.php';

if (current_user()) {
    $loggedUser = current_user();
    redirect(($loggedUser['role'] ?? 'seller') === 'admin' ? 'admin.php' : 'dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {
            $userId = (int) $user['id'];
            $_SESSION['user'] = [
                'id' => $userId,
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            $_SESSION['user_id'] = $userId;

            redirect(($user['role'] ?? 'seller') === 'admin' ? 'admin.php' : 'dashboard.php');
        }

        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - PromosiKita</title>
    <style>
        body { font-family: Arial, sans-serif; background: linear-gradient(125deg, #f4c9d8, #f8e3ea 66%, #e4f1e6); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .box { width: 420px; background: white; padding: 28px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        input { width: 100%; padding: 12px; margin: 10px 0; border-radius: 10px; border: 1px solid #ead5dd; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #bd416d; color: white; border: none; border-radius: 10px; cursor: pointer; }
        .error { color: #b42318; background: #fee4e2; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        a { color: #bd416d; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Login PromosiKita</h2>

        <?php if ($error): ?>
            <div class="error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Masuk</button>
        </form>

        <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
        <p><a href="index.php">Kembali ke beranda</a></p>
    </div>
</body>
</html>

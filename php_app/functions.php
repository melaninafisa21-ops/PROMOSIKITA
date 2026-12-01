<?php
session_start();
require_once __DIR__ . '/db.php';

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function require_login()
{
    if (!current_user()) {
        redirect('login.php');
    }
}

function require_role($roles)
{
    require_login();
    $role = current_user()['role'] ?? '';

    if (!in_array($role, (array) $roles, true)) {
        redirect($role === 'admin' ? 'admin.php' : 'index.php');
    }
}

function require_admin()
{
    require_role('admin');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash($type, $message)
{
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

function take_flash()
{
    $message = $_SESSION['flash_message'] ?? null;
    unset($_SESSION['flash_message']);
    return $message;
}

function normalize_sales_url($value)
{
    $value = trim((string) $value);
    if (preg_match('/^wa\.me\//i', $value)) {
        $value = 'https://' . $value;
    }

    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }

    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $value : null;
}

function is_valid_price($value)
{
    return is_scalar($value)
        && preg_match('/^\d+$/', (string) $value)
        && (int) $value >= 1000;
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_rupiah($value)
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function get_category_options()
{
    $conn = db_connect();
    $result = $conn->query('SELECT * FROM categories ORDER BY sort_order, name');
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

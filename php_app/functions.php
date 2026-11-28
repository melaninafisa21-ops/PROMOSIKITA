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

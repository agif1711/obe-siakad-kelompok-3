<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/obe-siakad-kelompok-3');
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/modules/auth/login.php');
    exit;
}

function has_role(string $roleCode): bool
{
    $roles = $_SESSION['role_codes'] ?? [];
    return in_array(strtoupper($roleCode), $roles, true);
}

function require_role(array $allowRoles): void
{
    foreach ($allowRoles as $role) {
        if (has_role($role)) {
            return;
        }
    }       

    http_response_code(403);
    die('akses ditolak: Anda tidak memiliki hak akses untuk halaman ini.');
}

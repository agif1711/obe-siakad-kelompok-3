<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/obe-siakad-kelompok-3');
}

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, username, email, password_hash, account_status
             FROM app_users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );
        $stmt->bind_param('ss', $login, $login);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Username/email atau password salah.';
        } elseif ($user['account_status'] !== 'ACTIVE') {
            $error = 'Akun Anda sedang ' . $user['account_status'] . '. Hubungi admin.';
        } else {
            // Ambil daftar role user
            $rStmt = $conn->prepare(
                "SELECT r.role_code, r.role_name
                 FROM user_roles ur
                 JOIN roles r ON r.role_id = ur.role_id
                 WHERE ur.user_id = ?"
            );
            $rStmt->bind_param('i', $user['user_id']);
            $rStmt->execute();
            $rRes = $rStmt->get_result();
            $roleCodes = [];
            $roleNames = [];
            while ($row = $rRes->fetch_assoc()) {
                $roleCodes[] = strtoupper($row['role_code']);
                $roleNames[] = $row['role_name'];
            }
            $rStmt->close();

            // Update last_login_at
            $uStmt = $conn->prepare("UPDATE app_users SET last_login_at = NOW() WHERE user_id = ?");
            $uStmt->bind_param('i', $user['user_id']);
            $uStmt->execute();
            $uStmt->close();

            session_regenerate_id(true);
            $_SESSION['user_id']    = (int)$user['user_id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['email']      = $user['email'];
            $_SESSION['role_codes'] = $roleCodes;
            $_SESSION['role_names'] = $roleNames;

            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | OBE SIAKAD</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="card card-outline card-primary">
    <div class="card-header text-center">
      <a href="<?= BASE_URL ?>/index.php" class="h1"><b>OBE</b> SIAKAD</a>
    </div>
    <div class="card-body">
      <p class="login-box-msg">Silakan masuk untuk memulai sesi</p>

      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="input-group mb-3">
          <input type="text" name="username" class="form-control" placeholder="Username atau Email" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-user"></span></div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Password" required>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock"></span></div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
      </form>
      <p class="mt-3 mb-0 text-muted text-sm text-center">
        Default admin: <code>admin</code> / <code>password</code>
      </p>
    </div>
  </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>
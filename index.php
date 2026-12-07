<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'db.php';

// Jika sudah login, langsung arahkan ke folder sesuai role
if (current_user()) {
    redirect_to(is_owner() ? 'owner/index.php' : 'pekerja/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');

    if ($username === '' || $pass === '') {
        set_flash('error', 'Username dan password wajib diisi.');
        redirect_to('index.php');
    }

    $userRow = one(
        "SELECT staffid, tokoid, nama, jabatan, username, password FROM staff WHERE username = $1",
        [$username]
    );

    if (!$userRow || empty($userRow['password']) || !password_verify($pass, $userRow['password'])) {
        set_flash('error', 'Username atau password salah.');
        redirect_to('index.php');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'staffid' => $userRow['staffid'],
        'tokoid' => $userRow['tokoid'],
        'nama' => $userRow['nama'],
        'jabatan' => $userRow['jabatan'],
        'username' => $userRow['username'],
    ];

    set_flash('success', 'Selamat datang, ' . $userRow['nama'] . ' (' . $userRow['jabatan'] . ')!');
    redirect_to(is_owner() ? 'owner/index.php' : 'pekerja/index.php');
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Hanif Official Store</title>
<link rel="stylesheet" href="assets/bootstrap.min.css">
<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>Hanif Official Store</h1>
    <p class="subtitle">Masuk ke sistem manajemen toko fisik &amp; Shopee</p>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
        <?= e($flash['msg']) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="index.php">
      <div class="form-field">
        <label for="username">Username</label>
        <input id="username" type="text" name="username" placeholder="Masukkan username" required autofocus>
      </div>
      <div class="form-field">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn btn-primary">Masuk</button>
    </form>

    <div class="demo-box">
      <h4>Akun Demo (Klik untuk isi otomatis)</h4>
      <div class="demo-item" style="cursor:pointer;" onclick="fillLogin('owner','123')">
        <span><strong>Owner</strong> (Hanif Pratama)</span>
        <span><code>owner</code> / <code>123</code></span>
      </div>
      <div class="demo-item" style="cursor:pointer;" onclick="fillLogin('kasir','123')">
        <span><strong>Pekerja — Kasir</strong> (Rehan)</span>
        <span><code>kasir</code> / <code>123</code></span>
      </div>
      <div class="demo-item" style="cursor:pointer;" onclick="fillLogin('shopee','123')">
        <span><strong>Pekerja — Admin Shopee</strong> (Rusdi)</span>
        <span><code>shopee</code> / <code>123</code></span>
      </div>
    </div>
  </div>
  <script>
  function fillLogin(u, p) {
    document.getElementById('username').value = u;
    document.getElementById('password').value = p;
  }
  </script>
  <script src="assets/bootstrap.bundle.min.js"></script>
</body>
</html>

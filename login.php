<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_karyawan'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($nama && $pass) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM karyawan WHERE nama_karyawan = ? LIMIT 1");
        $stmt->execute([$nama]);
        $karyawan = $stmt->fetch();

        if ($karyawan && password_verify($pass, $karyawan['password'])) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['karyawan'] = [
                'id_karyawan'  => $karyawan['id_karyawan'],
                'nama_karyawan' => $karyawan['nama_karyawan'],
                'jabatan'      => $karyawan['jabatan'],
            ];
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        } else {
            $error = 'Nama atau password salah.';
        }
    } else {
        $error = 'Nama karyawan dan password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo"><i class="bi bi-shop"></i></div>
    <h4 class="text-center fw-700 mb-1" style="font-size:1.25rem;font-weight:700">Selamat Datang</h4>
    <p class="text-center text-secondary mb-4" style="font-size:.8125rem"><?= APP_NAME ?> — Silakan masuk untuk melanjutkan</p>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 mb-3" role="alert">
      <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="mb-3">
        <label class="form-label">Nama Karyawan</label>
        <div class="input-group">
          <span class="input-group-text" style="border-radius:7px 0 0 7px;border-color:#e2e8f0;background:#f8fafc">
            <i class="bi bi-person text-secondary"></i>
          </span>
          <input type="text" name="nama_karyawan" class="form-control" placeholder="Masukkan nama..." 
                 value="<?= htmlspecialchars($_POST['nama_karyawan'] ?? '') ?>" 
                 style="border-radius:0 7px 7px 0" required autofocus>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-group">
          <span class="input-group-text" style="border-radius:7px 0 0 7px;border-color:#e2e8f0;background:#f8fafc">
            <i class="bi bi-lock text-secondary"></i>
          </span>
          <input type="password" name="password" class="form-control" placeholder="Masukkan password..." 
                 style="border-radius:0 7px 7px 0" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100 fw-600" style="padding:.625rem">
        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
      </button>
    </form>

    <div class="mt-4 p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.75rem;color:#64748b">
      <div class="fw-600 mb-1 text-primary">Akun Demo:</div>
      <div>Manager: <code>Admin Manager</code></div>
      <div>Kasir: <code>Budi Kasir</code></div>
      <div>Password semua: <code>password</code></div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

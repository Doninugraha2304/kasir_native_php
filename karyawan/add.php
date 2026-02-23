<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);

$pageTitle = 'Tambah Karyawan';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama_karyawan'] ?? '');
    $jabatan = $_POST['jabatan'] ?? '';
    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $pass2   = $_POST['password2'] ?? '';

    if (!$nama) $errors[] = 'Nama karyawan wajib diisi.';
    if (!in_array($jabatan, ['manager','kasir','pramusaji'])) $errors[] = 'Jabatan tidak valid.';
    if (!$pass) $errors[] = 'Password wajib diisi.';
    if ($pass !== $pass2) $errors[] = 'Konfirmasi password tidak cocok.';
    if (strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';

    if (empty($errors)) {
        $hashed = password_hash($pass, PASSWORD_BCRYPT);
        $db->prepare("INSERT INTO karyawan (nama_karyawan, password, jabatan, no_hp, alamat) VALUES (?,?,?,?,?)")
           ->execute([$nama, $hashed, $jabatan, $no_hp, $alamat]);
        setFlash('success', 'Karyawan berhasil ditambahkan.');
        header('Location: ' . BASE_URL . '/karyawan/index.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Tambah Karyawan</h1></div>
  <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="card">
    <div class="card-header">Form Tambah Karyawan</div>
    <div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Nama Karyawan <span class="text-danger">*</span></label>
          <input type="text" name="nama_karyawan" class="form-control" value="<?= htmlspecialchars($_POST['nama_karyawan'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Jabatan <span class="text-danger">*</span></label>
          <select name="jabatan" class="form-select" required>
            <option value="">-- Pilih Jabatan --</option>
            <option value="manager"   <?= ($_POST['jabatan']??'')==='manager'   ?'selected':'' ?>>Manager</option>
            <option value="kasir"     <?= ($_POST['jabatan']??'')==='kasir'     ?'selected':'' ?>>Kasir</option>
            <option value="pramusaji" <?= ($_POST['jabatan']??'')==='pramusaji' ?'selected':'' ?>>Pramusaji</option>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-sm-6">
            <label class="form-label">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
          </div>
          <div class="col-sm-6">
            <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
            <input type="password" name="password2" class="form-control" required>
          </div>
        </div>
        <div class="mb-3 mt-3">
          <label class="form-label">No. HP</label>
          <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" placeholder="cth: 0812xxxx">
        </div>
        <div class="mb-4">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
          <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

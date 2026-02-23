<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM karyawan WHERE id_karyawan = ?");
$stmt->execute([$id]);
$kar = $stmt->fetch();

if (!$kar) {
    setFlash('error', 'Karyawan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/karyawan/index.php');
    exit;
}

$pageTitle = 'Edit Karyawan';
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
    if ($pass && $pass !== $pass2) $errors[] = 'Konfirmasi password tidak cocok.';
    if ($pass && strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';

    if (empty($errors)) {
        if ($pass) {
            $hashed = password_hash($pass, PASSWORD_BCRYPT);
            $db->prepare("UPDATE karyawan SET nama_karyawan=?,jabatan=?,no_hp=?,alamat=?,password=? WHERE id_karyawan=?")
               ->execute([$nama, $jabatan, $no_hp, $alamat, $hashed, $id]);
        } else {
            $db->prepare("UPDATE karyawan SET nama_karyawan=?,jabatan=?,no_hp=?,alamat=? WHERE id_karyawan=?")
               ->execute([$nama, $jabatan, $no_hp, $alamat, $id]);
        }
        setFlash('success', 'Data karyawan berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/karyawan/index.php');
        exit;
    }
    $kar = array_merge($kar, ['nama_karyawan'=>$nama,'jabatan'=>$jabatan,'no_hp'=>$no_hp,'alamat'=>$alamat]);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Edit Karyawan</h1></div>
  <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="card">
    <div class="card-header">Form Edit Karyawan</div>
    <div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Nama Karyawan <span class="text-danger">*</span></label>
          <input type="text" name="nama_karyawan" class="form-control" value="<?= htmlspecialchars($kar['nama_karyawan']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Jabatan <span class="text-danger">*</span></label>
          <select name="jabatan" class="form-select" required>
            <option value="manager"   <?= $kar['jabatan']==='manager'   ?'selected':'' ?>>Manager</option>
            <option value="kasir"     <?= $kar['jabatan']==='kasir'     ?'selected':'' ?>>Kasir</option>
            <option value="pramusaji" <?= $kar['jabatan']==='pramusaji' ?'selected':'' ?>>Pramusaji</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label text-secondary" style="font-size:.75rem">Password Baru (kosongkan jika tidak diubah)</label>
          <div class="row g-3">
            <div class="col-sm-6"><input type="password" name="password" class="form-control" placeholder="Password baru..."></div>
            <div class="col-sm-6"><input type="password" name="password2" class="form-control" placeholder="Konfirmasi password..."></div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">No. HP</label>
          <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($kar['no_hp'] ?? '') ?>">
        </div>
        <div class="mb-4">
          <label class="form-label">Alamat</label>
          <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($kar['alamat'] ?? '') ?></textarea>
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

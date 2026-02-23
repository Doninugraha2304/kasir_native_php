<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager','kasir']);

$pageTitle = 'Tambah Meja';
$errors = [];
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no = trim($_POST['no_meja'] ?? '');
    $status = $_POST['status'] ?? 'kosong';
    if (!$no) $errors[] = 'Nomor meja wajib diisi.';
    if (empty($errors)) {
        $db->prepare("INSERT INTO meja (no_meja, status) VALUES (?,?)")->execute([$no, $status]);
        setFlash('success', 'Meja berhasil ditambahkan.');
        header('Location: ' . BASE_URL . '/meja/index.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Tambah Meja</h1></div>
  <a href="<?= BASE_URL ?>/meja/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center"><div class="col-lg-5">
  <div class="card">
    <div class="card-header">Form Tambah Meja</div>
    <div class="card-body">
      <?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Nomor Meja <span class="text-danger">*</span></label>
          <input type="text" name="no_meja" class="form-control" placeholder="cth: Meja 11" value="<?= htmlspecialchars($_POST['no_meja'] ?? '') ?>" required>
        </div>
        <div class="mb-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="kosong">Kosong</option>
            <option value="terisi">Terisi</option>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
          <a href="<?= BASE_URL ?>/meja/index.php" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

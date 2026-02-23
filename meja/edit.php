<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager','kasir']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM meja WHERE id_meja = ?");
$stmt->execute([$id]);
$meja = $stmt->fetch();

if (!$meja) {
    setFlash('error', 'Meja tidak ditemukan.');
    header('Location: ' . BASE_URL . '/meja/index.php');
    exit;
}

$pageTitle = 'Edit Meja';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no = trim($_POST['no_meja'] ?? '');
    $status = $_POST['status'] ?? 'kosong';
    if (!$no) $errors[] = 'Nomor meja wajib diisi.';
    if (empty($errors)) {
        $db->prepare("UPDATE meja SET no_meja=?, status=? WHERE id_meja=?")->execute([$no, $status, $id]);
        setFlash('success', 'Meja berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/meja/index.php');
        exit;
    }
    $meja['no_meja'] = $no;
    $meja['status'] = $status;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Edit Meja</h1></div>
  <a href="<?= BASE_URL ?>/meja/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center"><div class="col-lg-5">
  <div class="card">
    <div class="card-header">Form Edit Meja</div>
    <div class="card-body">
      <?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Nomor Meja <span class="text-danger">*</span></label>
          <input type="text" name="no_meja" class="form-control" value="<?= htmlspecialchars($meja['no_meja']) ?>" required>
        </div>
        <div class="mb-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="kosong" <?= $meja['status']==='kosong'?'selected':'' ?>>Kosong</option>
            <option value="terisi" <?= $meja['status']==='terisi'?'selected':'' ?>>Terisi</option>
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

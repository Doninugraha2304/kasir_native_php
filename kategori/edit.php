<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager','kasir']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM kategori WHERE id_kategori = ?");
$stmt->execute([$id]);
$kat = $stmt->fetch();

if (!$kat) {
    setFlash('error', 'Kategori tidak ditemukan.');
    header('Location: ' . BASE_URL . '/kategori/index.php');
    exit;
}

$pageTitle = 'Edit Kategori';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_kategori'] ?? '');
    if (!$nama) { $errors[] = 'Nama kategori wajib diisi.'; }
    if (empty($errors)) {
        $db->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?")->execute([$nama, $id]);
        setFlash('success', 'Kategori berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/kategori/index.php');
        exit;
    }
    $kat['nama_kategori'] = $nama;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Edit Kategori</h1></div>
  <a href="<?= BASE_URL ?>/kategori/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Form Edit Kategori</div>
      <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-4">
            <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="nama_kategori" class="form-control" value="<?= htmlspecialchars($kat['nama_kategori']) ?>" required>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
            <a href="<?= BASE_URL ?>/kategori/index.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

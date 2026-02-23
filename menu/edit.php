<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager', 'kasir']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$menu = $db->prepare("SELECT * FROM menu WHERE id_menu = ?");
$menu->execute([$id]);
$menu = $menu->fetch();

if (!$menu) {
    setFlash('error', 'Menu tidak ditemukan.');
    header('Location: ' . BASE_URL . '/menu/index.php');
    exit;
}

$pageTitle = 'Edit Menu';
$kategoris = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_menu'] ?? '');
    $harga  = trim($_POST['harga'] ?? '');
    $status = $_POST['status'] ?? 'ready';
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (!$nama) $errors[] = 'Nama menu wajib diisi.';
    if (!$harga || !is_numeric($harga)) $errors[] = 'Harga harus berupa angka.';
    if (!$id_kategori) $errors[] = 'Kategori wajib dipilih.';

    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE menu SET nama_menu=?, harga=?, status=?, id_kategori=?, deskripsi=? WHERE id_menu=?");
        $stmt->execute([$nama, $harga, $status, $id_kategori, $deskripsi, $id]);
        setFlash('success', 'Menu berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/menu/index.php');
        exit;
    }
    // Reflect POST data on error
    $menu = array_merge($menu, $_POST);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h1 class="page-header-title">Edit Menu</h1></div>
  <a href="<?= BASE_URL ?>/menu/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Form Edit Menu</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nama Menu <span class="text-danger">*</span></label>
            <input type="text" name="nama_menu" class="form-control" value="<?= htmlspecialchars($menu['nama_menu']) ?>" required>
          </div>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
              <input type="number" name="harga" class="form-control" value="<?= htmlspecialchars($menu['harga']) ?>" min="0" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Kategori <span class="text-danger">*</span></label>
              <select name="id_kategori" class="form-select" required>
                <option value="">-- Pilih --</option>
                <?php foreach ($kategoris as $k): ?>
                  <option value="<?= $k['id_kategori'] ?>" <?= $menu['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-3 mt-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="ready"  <?= $menu['status'] === 'ready'  ? 'selected' : '' ?>>Ready</option>
              <option value="habis"  <?= $menu['status'] === 'habis'  ? 'selected' : '' ?>>Habis</option>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($menu['deskripsi'] ?? '') ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
            <a href="<?= BASE_URL ?>/menu/index.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

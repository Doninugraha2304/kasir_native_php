<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$db = getDB();
$id_menu = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id_kategori=m.id_kategori WHERE m.id_menu=?");
$stmt->execute([$id_menu]);
$menu = $stmt->fetch();

if (!$menu) {
    setFlash('error', 'Menu tidak ditemukan.');
    header('Location: ' . BASE_URL . '/stok/index.php');
    exit;
}

$pageTitle = 'Update Stok';
$errors = [];

// Current stock
$stokData = $db->prepare("SELECT * FROM stok_menu WHERE id_menu = ? ORDER BY id_stok DESC LIMIT 1");
$stokData->execute([$id_menu]);
$stokData = $stokData->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah = trim($_POST['jumlah_stok'] ?? '');
    if (!is_numeric($jumlah) || $jumlah < 0) {
        $errors[] = 'Jumlah stok harus berupa angka positif.';
    }
    $status_menu = $_POST['status_menu'] ?? $menu['status'];

    if (empty($errors)) {
        $loggedUser = getLoggedUser();
        // Upsert stok
        if ($stokData) {
            $db->prepare("UPDATE stok_menu SET jumlah_stok=?, id_karyawan=?, tgl_update=? WHERE id_stok=?")
               ->execute([$jumlah, $loggedUser['id_karyawan'], date('Y-m-d'), $stokData['id_stok']]);
        } else {
            $db->prepare("INSERT INTO stok_menu (id_menu, id_karyawan, jumlah_stok, tgl_update) VALUES (?,?,?,?)")
               ->execute([$id_menu, $loggedUser['id_karyawan'], $jumlah, date('Y-m-d')]);
        }
        // Update menu status
        $db->prepare("UPDATE menu SET status=? WHERE id_menu=?")->execute([$status_menu, $id_menu]);
        setFlash('success', 'Stok berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/stok/index.php');
        exit;
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
  <div><h1 class="page-header-title">Update Stok</h1></div>
  <a href="<?= BASE_URL ?>/stok/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex align-items-center gap-3">
        <div class="stat-icon blue"><i class="bi bi-archive"></i></div>
        <div>
          <div class="fw-600"><?= htmlspecialchars($menu['nama_menu']) ?></div>
          <div class="text-secondary" style="font-size:.8125rem">
            <?= htmlspecialchars($menu['nama_kategori']) ?> · <?= formatRupiah($menu['harga']) ?>
          </div>
          <div class="mt-1">Stok saat ini: <span class="fw-600"><?= $stokData ? $stokData['jumlah_stok'] : 0 ?></span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header">Form Update Stok</div>
    <div class="card-body">
      <?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Jumlah Stok Baru <span class="text-danger">*</span></label>
          <input type="number" name="jumlah_stok" class="form-control" min="0"
                 value="<?= htmlspecialchars($_POST['jumlah_stok'] ?? ($stokData['jumlah_stok'] ?? 0)) ?>" required>
        </div>
        <div class="mb-4">
          <label class="form-label">Status Menu</label>
          <select name="status_menu" class="form-select">
            <option value="ready" <?= $menu['status']==='ready'?'selected':'' ?>>Ready</option>
            <option value="habis" <?= $menu['status']==='habis'?'selected':'' ?>>Habis</option>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
          <a href="<?= BASE_URL ?>/stok/index.php" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Kategori Menu';
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkRole(['manager','kasir']);
    $nama = trim($_POST['nama_kategori'] ?? '');
    if (!$nama) {
        $errors[] = 'Nama kategori wajib diisi.';
    } else {
        $db->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)")->execute([$nama]);
        setFlash('success', 'Kategori berhasil ditambahkan.');
        header('Location: ' . BASE_URL . '/kategori/index.php');
        exit;
    }
}

$kategoris = $db->query("SELECT k.*, (SELECT COUNT(*) FROM menu m WHERE m.id_kategori=k.id_kategori) as jml_menu FROM kategori k ORDER BY k.nama_kategori")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Kategori Menu</h1>
    <p class="page-header-sub"><?= count($kategoris) ?> kategori terdaftar</p>
  </div>
</div>

<div class="row g-3">
  <!-- Form tambah -->
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Tambah Kategori</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($errors[0]) ?></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="nama_kategori" class="form-control" placeholder="cth: Makanan" value="<?= htmlspecialchars($_POST['nama_kategori'] ?? '') ?>" required>
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Daftar -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Daftar Kategori</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Kategori</th>
              <th>Jumlah Menu</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kategoris)): ?>
            <tr><td colspan="4" class="text-center py-4 text-secondary">Belum ada kategori</td></tr>
            <?php else: ?>
            <?php foreach ($kategoris as $i => $k): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="fw-600"><?= htmlspecialchars($k['nama_kategori']) ?></td>
              <td><span class="badge bg-light text-secondary border"><?= $k['jml_menu'] ?> menu</span></td>
              <td>
                <a href="<?= BASE_URL ?>/kategori/edit.php?id=<?= $k['id_kategori'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                <a href="<?= BASE_URL ?>/kategori/delete.php?id=<?= $k['id_kategori'] ?>"
                   class="btn btn-sm btn-outline-danger btn-icon ms-1"
                   onclick="return confirm('Hapus kategori ini?')" title="Hapus"><i class="bi bi-trash"></i></a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

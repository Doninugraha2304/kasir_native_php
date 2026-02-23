<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Status Meja';
$db = getDB();
$mejas = $db->query("SELECT * FROM meja ORDER BY no_meja")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Status Meja</h1>
    <p class="page-header-sub">
      <span class="badge badge-kosong me-1"><?= count(array_filter($mejas, fn($m)=>$m['status']==='kosong')) ?> Kosong</span>
      <span class="badge badge-terisi"><?= count(array_filter($mejas, fn($m)=>$m['status']==='terisi')) ?> Terisi</span>
    </p>
  </div>
  <?php if (in_array(getLoggedUser()['jabatan'], ['manager','kasir'])): ?>
  <a href="<?= BASE_URL ?>/meja/add.php" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i>Tambah Meja
  </a>
  <?php endif; ?>
</div>

<!-- Visual Grid -->
<div class="meja-grid mb-4">
  <?php foreach ($mejas as $meja): ?>
  <div class="meja-card <?= $meja['status'] ?>">
    <div class="mb-2" style="font-size:1.75rem;color:<?= $meja['status']==='kosong' ? '#16a34a' : '#d97706' ?>">
      <i class="bi bi-<?= $meja['status']==='kosong' ? 'check-circle' : 'person-fill' ?>"></i>
    </div>
    <div class="meja-no"><?= htmlspecialchars($meja['no_meja']) ?></div>
    <div class="meja-status"><?= ucfirst($meja['status']) ?></div>
    <?php if (in_array(getLoggedUser()['jabatan'], ['manager','kasir'])): ?>
    <div class="mt-2 d-flex gap-1 justify-content-center">
      <a href="<?= BASE_URL ?>/meja/edit.php?id=<?= $meja['id_meja'] ?>" class="btn btn-sm btn-outline-secondary" style="padding:.2rem .5rem;font-size:.6875rem" title="Edit">
        <i class="bi bi-pencil"></i>
      </a>
      <a href="<?= BASE_URL ?>/meja/delete.php?id=<?= $meja['id_meja'] ?>"
         class="btn btn-sm btn-outline-danger" style="padding:.2rem .5rem;font-size:.6875rem"
         onclick="return confirm('Hapus meja ini?')" title="Hapus">
        <i class="bi bi-trash"></i>
      </a>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php if (empty($mejas)): ?>
  <div class="text-secondary py-4 text-center col-span-all">Belum ada meja terdaftar</div>
  <?php endif; ?>
</div>

<!-- Table View -->
<div class="card">
  <div class="card-header"><i class="bi bi-table me-2 text-primary"></i>Daftar Meja</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th>No</th><th>Nomor Meja</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($mejas)): ?>
        <tr><td colspan="4" class="text-center py-4 text-secondary">Belum ada meja</td></tr>
        <?php else: foreach ($mejas as $i => $meja): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td class="fw-600"><?= htmlspecialchars($meja['no_meja']) ?></td>
          <td><span class="badge badge-<?= $meja['status'] ?>"><?= ucfirst($meja['status']) ?></span></td>
          <td>
            <a href="<?= BASE_URL ?>/meja/edit.php?id=<?= $meja['id_meja'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
            <a href="<?= BASE_URL ?>/meja/delete.php?id=<?= $meja['id_meja'] ?>"
               class="btn btn-sm btn-outline-danger btn-icon ms-1"
               onclick="return confirm('Hapus meja ini?')" title="Hapus"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

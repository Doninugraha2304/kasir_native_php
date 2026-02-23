<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);

$pageTitle = 'Manajemen Karyawan';
$db = getDB();
$karyawans = $db->query("SELECT * FROM karyawan ORDER BY jabatan, nama_karyawan")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Manajemen Karyawan</h1>
    <p class="page-header-sub"><?= count($karyawans) ?> karyawan terdaftar</p>
  </div>
  <a href="<?= BASE_URL ?>/karyawan/add.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Karyawan</a>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Jabatan</th>
            <th>No. HP</th>
            <th>Alamat</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($karyawans)): ?>
          <tr><td colspan="6" class="text-center py-4 text-secondary">Belum ada karyawan</td></tr>
          <?php else: ?>
          <?php foreach ($karyawans as $i => $k): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td>
              <div class="fw-600"><?= htmlspecialchars($k['nama_karyawan']) ?></div>
            </td>
            <td><span class="badge badge-<?= $k['jabatan'] ?> text-capitalize"><?= htmlspecialchars($k['jabatan']) ?></span></td>
            <td><?= htmlspecialchars($k['no_hp'] ?: '—') ?></td>
            <td class="text-secondary"><?= htmlspecialchars($k['alamat'] ?: '—') ?></td>
            <td>
              <a href="<?= BASE_URL ?>/karyawan/edit.php?id=<?= $k['id_karyawan'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
              <?php $loggedId = getLoggedUser()['id_karyawan']; ?>
              <?php if ($k['id_karyawan'] != $loggedId): ?>
              <a href="<?= BASE_URL ?>/karyawan/delete.php?id=<?= $k['id_karyawan'] ?>"
                 class="btn btn-sm btn-outline-danger btn-icon ms-1"
                 onclick="return confirm('Hapus karyawan ini?')" title="Hapus"><i class="bi bi-trash"></i></a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

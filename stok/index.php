<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Manajemen Stok';
$db = getDB();

$stoks = $db->query("
    SELECT m.id_menu, m.nama_menu, m.status, k.nama_kategori,
           s.id_stok, s.jumlah_stok, s.tgl_update, kar.nama_karyawan
    FROM menu m
    LEFT JOIN kategori k ON k.id_kategori = m.id_kategori
    LEFT JOIN stok_menu s ON s.id_menu = m.id_menu
    LEFT JOIN karyawan kar ON kar.id_karyawan = s.id_karyawan
    ORDER BY k.nama_kategori, m.nama_menu
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Manajemen Stok Menu</h1>
    <p class="page-header-sub">Pantau dan update stok setiap menu</p>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Menu</th>
            <th>Kategori</th>
            <th>Status</th>
            <th>Stok</th>
            <th>Update Terakhir</th>
            <th>Diupdate Oleh</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stoks as $i => $s): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-600"><?= htmlspecialchars($s['nama_menu']) ?></td>
            <td><span class="badge bg-light text-secondary border"><?= htmlspecialchars($s['nama_kategori']) ?></span></td>
            <td><span class="badge badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
            <td>
              <?php $stok = (int)($s['jumlah_stok'] ?? 0); ?>
              <span class="fw-600 <?= $stok <= 5 ? 'text-danger' : ($stok <= 15 ? 'text-warning' : '') ?>">
                <?= $stok ?>
              </span>
              <?php if ($stok <= 5): ?><span class="badge badge-habis ms-1">Kritis</span><?php endif; ?>
            </td>
            <td class="text-secondary"><?= $s['tgl_update'] ? date('d M Y', strtotime($s['tgl_update'])) : '—' ?></td>
            <td class="text-secondary"><?= htmlspecialchars($s['nama_karyawan'] ?? '—') ?></td>
            <td>
              <a href="<?= BASE_URL ?>/stok/update.php?id=<?= $s['id_menu'] ?>" class="btn btn-sm btn-outline-primary" title="Update Stok">
                <i class="bi bi-pencil-square me-1"></i>Update
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

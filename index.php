<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
checkLogin();

$pageTitle = 'Dashboard';
$db = getDB();
$today = date('Y-m-d');

// Stats hari ini
$totalPesananHariIni = $db->prepare("SELECT COUNT(*) FROM pesanan WHERE tgl_transaksi = ?");
$totalPesananHariIni->execute([$today]);
$jumlahPesanan = $totalPesananHariIni->fetchColumn();

$stmt = $db->prepare("SELECT COALESCE(SUM(CAST(p.total AS UNSIGNED)), 0) FROM pesanan p JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan WHERE p.tgl_transaksi = ? AND pb.status_pembayaran='lunas'");
$stmt->execute([$today]);
$pendapatanHariIni = $stmt->fetchColumn();

$mejaAktif = $db->query("SELECT COUNT(*) FROM meja WHERE status='terisi'")->fetchColumn();
$totalMeja  = $db->query("SELECT COUNT(*) FROM meja")->fetchColumn();
$menuHabis  = $db->query("SELECT COUNT(*) FROM menu WHERE status='habis'")->fetchColumn();
$pesananProses = $db->query("SELECT COUNT(*) FROM pesanan WHERE status='proses'")->fetchColumn();

// Pesanan terbaru
$recentPesanan = $db->query("
    SELECT p.id_pesanan, p.nama_pemesan, m.no_meja, p.status, p.total, p.tgl_transaksi, k.nama_karyawan,
           pb.status_pembayaran, pb.metode_pembayaran
    FROM pesanan p
    LEFT JOIN meja m ON m.id_meja = p.id_meja
    LEFT JOIN karyawan k ON k.id_karyawan = p.id_karyawan
    LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
    ORDER BY p.id_pesanan DESC
    LIMIT 8
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
      <div>
        <div class="stat-label">Pesanan Hari Ini</div>
        <div class="stat-value"><?= $jumlahPesanan ?></div>
        <div class="stat-sub"><?= date('d M Y') ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-label">Pendapatan Hari Ini</div>
        <div class="stat-value" style="font-size:1.1rem"><?= formatRupiah($pendapatanHariIni) ?></div>
        <div class="stat-sub">Transaksi lunas</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon amber"><i class="bi bi-grid-3x3-gap"></i></div>
      <div>
        <div class="stat-label">Meja Terisi</div>
        <div class="stat-value"><?= $mejaAktif ?> / <?= $totalMeja ?></div>
        <div class="stat-sub">Meja aktif</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon red"><i class="bi bi-clock-history"></i></div>
      <div>
        <div class="stat-label">Pesanan Diproses</div>
        <div class="stat-value"><?= $pesananProses ?></div>
        <div class="stat-sub">Menunggu pembayaran</div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= BASE_URL ?>/pesanan/create.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-2"></i>Pesanan Baru
      </a>
      <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-receipt me-2"></i>Daftar Pesanan
      </a>
      <a href="<?= BASE_URL ?>/meja/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-grid-3x3-gap me-2"></i>Status Meja
      </a>
      <?php if (in_array(getLoggedUser()['jabatan'], ['manager','kasir'])): ?>
      <a href="<?= BASE_URL ?>/laporan/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-bar-chart me-2"></i>Laporan
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent Orders -->
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-receipt me-2 text-primary"></i>Pesanan Terbaru</span>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
  </div>
  <div class="card-body p-0">
    <?php if (empty($recentPesanan)): ?>
      <div class="text-center py-5 text-secondary">
        <i class="bi bi-receipt fs-1 d-block mb-2 text-muted"></i>
        Belum ada pesanan hari ini
      </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>#ID</th>
            <th>Pemesan</th>
            <th>Meja</th>
            <th>Total</th>
            <th>Status</th>
            <th>Pembayaran</th>
            <th>Kasir</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentPesanan as $p): ?>
          <tr>
            <td><span class="fw-600">#<?= str_pad($p['id_pesanan'],4,'0',STR_PAD_LEFT) ?></span></td>
            <td><?= htmlspecialchars($p['nama_pemesan'] ?: '—') ?></td>
            <td><?= htmlspecialchars($p['no_meja'] ?: 'Take Away') ?></td>
            <td class="fw-600"><?= formatRupiah($p['total']) ?></td>
            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
            <td>
              <?php if ($p['status_pembayaran']): ?>
                <span class="badge badge-<?= $p['status_pembayaran'] ?>"><?= ucfirst($p['status_pembayaran']) ?></span>
                <?php if ($p['metode_pembayaran']): ?>
                  <span class="badge bg-light text-secondary border ms-1"><?= strtoupper($p['metode_pembayaran']) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge badge-belum">Belum Bayar</span>
              <?php endif; ?>
            </td>
            <td class="text-secondary"><?= htmlspecialchars($p['nama_karyawan']) ?></td>
            <td>
              <a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= $p['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Detail">
                <i class="bi bi-eye"></i>
              </a>
              <?php if ($p['status'] === 'proses' && (!$p['status_pembayaran'] || $p['status_pembayaran'] === 'belum')): ?>
              <a href="<?= BASE_URL ?>/pembayaran/process.php?id=<?= $p['id_pesanan'] ?>" class="btn btn-sm btn-success btn-icon ms-1" title="Bayar">
                <i class="bi bi-cash"></i>
              </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

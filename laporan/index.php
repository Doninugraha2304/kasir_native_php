<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager','kasir']);

$pageTitle = 'Laporan Penjualan';
$db = getDB();

$tgl_dari = $_GET['tgl_dari'] ?? date('Y-m-01');
$tgl_sampai = $_GET['tgl_sampai'] ?? date('Y-m-d');
$filter_metode = $_GET['metode'] ?? '';

$where = ["p.tgl_transaksi BETWEEN ? AND ?", "pb.status_pembayaran = 'lunas'"];
$params = [$tgl_dari, $tgl_sampai];
if ($filter_metode) { $where[] = 'pb.metode_pembayaran = ?'; $params[] = $filter_metode; }

$sql = "SELECT p.*, m.no_meja, k.nama_karyawan, pb.metode_pembayaran, pb.status_pembayaran
        FROM pesanan p
        LEFT JOIN meja m ON m.id_meja=p.id_meja
        LEFT JOIN karyawan k ON k.id_karyawan=p.id_karyawan
        INNER JOIN pembayaran pb ON pb.id_pesanan=p.id_pesanan
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.tgl_transaksi DESC, p.id_pesanan DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$pesanans = $stmt->fetchAll();

// Summary stats
$totalPendapatan = array_sum(array_column($pesanans, 'total'));
$totalTransaksi = count($pesanans);
$totalTunai = array_sum(array_map(fn($p) => $p['metode_pembayaran'] === 'tunai' ? (float)$p['total'] : 0, $pesanans));
$totalQris  = array_sum(array_map(fn($p) => $p['metode_pembayaran'] === 'qris'  ? (float)$p['total'] : 0, $pesanans));

// Daily breakdown
$dailyData = [];
foreach ($pesanans as $p) {
    $tgl = $p['tgl_transaksi'];
    if (!isset($dailyData[$tgl])) $dailyData[$tgl] = ['total' => 0, 'count' => 0];
    $dailyData[$tgl]['total'] += (float)$p['total'];
    $dailyData[$tgl]['count']++;
}

// Best selling menu in period
$bestMenuStmt = $db->prepare("
    SELECT m.nama_menu, SUM(d.jumlah) as total_terjual, SUM(d.sub_total) as total_revenue
    FROM detail_pesanan d
    JOIN pesanan p ON p.id_pesanan=d.id_pesanan
    JOIN menu m ON m.id_menu=d.id_menu
    JOIN pembayaran pb ON pb.id_pesanan=p.id_pesanan
    WHERE p.tgl_transaksi BETWEEN ? AND ? AND pb.status_pembayaran='lunas'
    GROUP BY m.id_menu ORDER BY total_terjual DESC LIMIT 5
");
$bestMenuStmt->execute([$tgl_dari, $tgl_sampai]);
$bestMenus = $bestMenuStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Laporan Penjualan</h1>
    <p class="page-header-sub"><?= date('d M Y', strtotime($tgl_dari)) ?> – <?= date('d M Y', strtotime($tgl_sampai)) ?></p>
  </div>
  <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<!-- Filter -->
<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-sm-3">
        <label class="form-label mb-1">Dari Tanggal</label>
        <input type="date" name="tgl_dari" class="form-control" value="<?= $tgl_dari ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label mb-1">Sampai Tanggal</label>
        <input type="date" name="tgl_sampai" class="form-control" value="<?= $tgl_sampai ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label mb-1">Metode Pembayaran</label>
        <select name="metode" class="form-select">
          <option value="">Semua</option>
          <option value="tunai" <?= $filter_metode==='tunai'?'selected':'' ?>>Tunai</option>
          <option value="qris"  <?= $filter_metode==='qris' ?'selected':'' ?>>QRIS</option>
        </select>
      </div>
      <div class="col-sm-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Tampilkan</button>
        <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Summary Stats -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-label">Total Pendapatan</div>
        <div class="stat-value" style="font-size:1.05rem"><?= formatRupiah($totalPendapatan) ?></div>
        <div class="stat-sub">Periode laporan</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
      <div>
        <div class="stat-label">Total Transaksi</div>
        <div class="stat-value"><?= $totalTransaksi ?></div>
        <div class="stat-sub">Rata-rata <?= $totalTransaksi ? formatRupiah($totalPendapatan / $totalTransaksi) : 'Rp 0' ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-cash"></i></div>
      <div>
        <div class="stat-label">Tunai</div>
        <div class="stat-value" style="font-size:1.05rem"><?= formatRupiah($totalTunai) ?></div>
        <div class="stat-sub">Pembayaran tunai</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon cyan"><i class="bi bi-qr-code"></i></div>
      <div>
        <div class="stat-label">QRIS</div>
        <div class="stat-value" style="font-size:1.05rem"><?= formatRupiah($totalQris) ?></div>
        <div class="stat-sub">Pembayaran QRIS</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- Daily breakdown -->
  <?php if (!empty($dailyData)): ?>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Rekap Harian</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th>Tanggal</th><th class="text-center">Transaksi</th><th class="text-end">Total</th></tr></thead>
          <tbody>
            <?php foreach ($dailyData as $tgl => $data): ?>
            <tr>
              <td><?= date('D, d M Y', strtotime($tgl)) ?></td>
              <td class="text-center"><?= $data['count'] ?></td>
              <td class="text-end fw-600"><?= formatRupiah($data['total']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td class="fw-700">Total</td>
              <td class="fw-700 text-center"><?= $totalTransaksi ?></td>
              <td class="fw-700 text-end" style="color:#2563eb"><?= formatRupiah($totalPendapatan) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Best selling -->
  <?php if (!empty($bestMenus)): ?>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Menu Terlaris</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th>Menu</th><th class="text-center">Terjual</th><th class="text-end">Revenue</th></tr></thead>
          <tbody>
            <?php foreach ($bestMenus as $i => $bm): ?>
            <tr>
              <td>
                <?php if ($i === 0): ?><span class="me-1">🥇</span><?php elseif ($i === 1): ?><span class="me-1">🥈</span><?php elseif ($i === 2): ?><span class="me-1">🥉</span><?php endif; ?>
                <?= htmlspecialchars($bm['nama_menu']) ?>
              </td>
              <td class="text-center fw-600"><?= $bm['total_terjual'] ?></td>
              <td class="text-end"><?= formatRupiah($bm['total_revenue']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Detail Transaksi -->
<div class="card">
  <div class="card-header d-flex align-items-center justify-content-between">
    <span><i class="bi bi-receipt me-2 text-primary"></i>Detail Transaksi</span>
    <span class="badge bg-light text-secondary border"><?= $totalTransaksi ?> transaksi</span>
  </div>
  <div class="card-body p-0">
    <?php if (empty($pesanans)): ?>
      <div class="text-center py-5 text-secondary"><i class="bi bi-inbox fs-1 d-block mb-2 text-muted"></i>Tidak ada data untuk periode ini</div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr><th>#ID</th><th>Pemesan</th><th>Meja</th><th>Kasir</th><th>Metode</th><th>Tanggal</th><th class="text-end">Total</th></tr>
        </thead>
        <tbody>
          <?php foreach ($pesanans as $p): ?>
          <tr>
            <td><a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= $p['id_pesanan'] ?>" class="text-primary fw-600 no-print">#<?= str_pad($p['id_pesanan'],4,'0',STR_PAD_LEFT) ?><span class="d-none d-print-inline">#<?= str_pad($p['id_pesanan'],4,'0',STR_PAD_LEFT) ?></span></a></td>
            <td><?= htmlspecialchars($p['nama_pemesan'] ?: '—') ?></td>
            <td><?= htmlspecialchars($p['no_meja'] ?: 'Take Away') ?></td>
            <td class="text-secondary"><?= htmlspecialchars($p['nama_karyawan']) ?></td>
            <td><span class="badge bg-light text-secondary border"><?= strtoupper($p['metode_pembayaran']) ?></span></td>
            <td class="text-secondary"><?= date('d M Y', strtotime($p['tgl_transaksi'])) ?></td>
            <td class="text-end fw-600"><?= formatRupiah($p['total']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="6" class="text-end fw-700" style="border-top:2px solid #e2e8f0">TOTAL PENDAPATAN</td>
            <td class="text-end fw-700" style="border-top:2px solid #e2e8f0;color:#2563eb;font-size:1rem"><?= formatRupiah($totalPendapatan) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Daftar Pesanan';
$db = getDB();

$filter_status = $_GET['status'] ?? '';
$filter_date   = $_GET['date'] ?? '';
$search = trim($_GET['search'] ?? '');

$where = ['1=1'];
$params = [];
if ($filter_status) { $where[] = 'p.status = ?'; $params[] = $filter_status; }
if ($filter_date)   { $where[] = 'p.tgl_transaksi = ?'; $params[] = $filter_date; }
if ($search)        { $where[] = '(p.nama_pemesan LIKE ? OR m.no_meja LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "SELECT p.*, m.no_meja, k.nama_karyawan, pb.status_pembayaran, pb.metode_pembayaran
        FROM pesanan p
        LEFT JOIN meja m ON m.id_meja = p.id_meja
        LEFT JOIN karyawan k ON k.id_karyawan = p.id_karyawan
        LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.id_pesanan DESC
        LIMIT 100";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$pesanans = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Daftar Pesanan</h1>
    <p class="page-header-sub"><?= count($pesanans) ?> pesanan ditemukan</p>
  </div>
  <a href="<?= BASE_URL ?>/pesanan/create.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Pesanan Baru</a>
</div>

<!-- Filter -->
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-sm-4">
        <label class="form-label mb-1">Cari Pemesan / Meja</label>
        <input type="text" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Nama pemesan atau meja...">
      </div>
      <div class="col-sm-2">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua</option>
          <option value="proses"  <?= $filter_status==='proses'  ?'selected':'' ?>>Proses</option>
          <option value="selesai" <?= $filter_status==='selesai' ?'selected':'' ?>>Selesai</option>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label mb-1">Tanggal</label>
        <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filter_date) ?>">
      </div>
      <div class="col-sm-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Filter</button>
        <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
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
            <th>Tanggal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pesanans)): ?>
          <tr><td colspan="9" class="text-center py-4 text-secondary">Belum ada pesanan</td></tr>
          <?php else: ?>
          <?php foreach ($pesanans as $p): ?>
          <tr>
            <td><span class="fw-600 text-primary">#<?= str_pad($p['id_pesanan'],4,'0',STR_PAD_LEFT) ?></span></td>
            <td><?= htmlspecialchars($p['nama_pemesan'] ?: '—') ?></td>
            <td><?= htmlspecialchars($p['no_meja'] ?: '<span class="text-secondary">Take Away</span>') ?></td>
            <td class="fw-600"><?= formatRupiah($p['total']) ?></td>
            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
            <td>
              <?php if ($p['status_pembayaran']): ?>
                <span class="badge badge-<?= $p['status_pembayaran'] ?>"><?= ucfirst($p['status_pembayaran']) ?></span>
                <?php if ($p['metode_pembayaran']): ?>
                  <span class="ms-1 text-secondary" style="font-size:.6875rem"><?= strtoupper($p['metode_pembayaran']) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge badge-belum">Belum</span>
              <?php endif; ?>
            </td>
            <td class="text-secondary"><?= htmlspecialchars($p['nama_karyawan']) ?></td>
            <td class="text-secondary"><?= date('d M Y', strtotime($p['tgl_transaksi'])) ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= $p['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Detail"><i class="bi bi-eye"></i></a>
                <?php if ($p['status'] === 'proses' && (!$p['status_pembayaran'] || $p['status_pembayaran']==='belum')): ?>
                <a href="<?= BASE_URL ?>/pembayaran/process.php?id=<?= $p['id_pesanan'] ?>" class="btn btn-sm btn-success btn-icon" title="Bayar"><i class="bi bi-cash"></i></a>
                <?php endif; ?>
                <?php if ($p['status_pembayaran'] === 'lunas'): ?>
                <a href="<?= BASE_URL ?>/pembayaran/receipt.php?id=<?= $p['id_pesanan'] ?>" class="btn btn-sm btn-outline-secondary btn-icon" title="Struk" target="_blank"><i class="bi bi-printer"></i></a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

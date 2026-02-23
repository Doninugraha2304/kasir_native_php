<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$pesanan = $db->prepare("SELECT p.*, m.no_meja, k.nama_karyawan, pb.status_pembayaran, pb.metode_pembayaran, pb.id_pembayaran
    FROM pesanan p LEFT JOIN meja m ON m.id_meja=p.id_meja LEFT JOIN karyawan k ON k.id_karyawan=p.id_karyawan
    LEFT JOIN pembayaran pb ON pb.id_pesanan=p.id_pesanan WHERE p.id_pesanan=?");
$pesanan->execute([$id]);
$pesanan = $pesanan->fetch();

if (!$pesanan) {
    setFlash('error', 'Pesanan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/pesanan/index.php');
    exit;
}

$details = $db->prepare("SELECT d.*, m.nama_menu, m.harga FROM detail_pesanan d JOIN menu m ON m.id_menu=d.id_menu WHERE d.id_pesanan=?");
$details->execute([$id]);
$details = $details->fetchAll();

$pageTitle = 'Detail Pesanan #' . str_pad($id, 4, '0', STR_PAD_LEFT);
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Detail Pesanan <span class="text-primary">#<?= str_pad($id,4,'0',STR_PAD_LEFT) ?></span></h1>
  </div>
  <div class="d-flex gap-2">
    <?php if ($pesanan['status']==='proses' && (!$pesanan['status_pembayaran'] || $pesanan['status_pembayaran']==='belum')): ?>
    <a href="<?= BASE_URL ?>/pembayaran/process.php?id=<?= $id ?>" class="btn btn-success"><i class="bi bi-cash me-1"></i>Bayar</a>
    <?php endif; ?>
    <?php if ($pesanan['status_pembayaran']==='lunas'): ?>
    <a href="<?= BASE_URL ?>/pembayaran/receipt.php?id=<?= $id ?>" class="btn btn-outline-secondary" target="_blank"><i class="bi bi-printer me-1"></i>Struk</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
  </div>
</div>

<div class="row g-3">
  <!-- Info Pesanan -->
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header">Informasi Pesanan</div>
      <div class="card-body">
        <table class="table table-borderless mb-0" style="font-size:.8125rem">
          <tr><td class="text-secondary fw-500 ps-0" style="width:40%">No. Pesanan</td><td class="fw-600">#<?= str_pad($id,4,'0',STR_PAD_LEFT) ?></td></tr>
          <tr><td class="text-secondary fw-500 ps-0">Pemesan</td><td><?= htmlspecialchars($pesanan['nama_pemesan'] ?: '—') ?></td></tr>
          <tr><td class="text-secondary fw-500 ps-0">Meja</td><td><?= htmlspecialchars($pesanan['no_meja'] ?: 'Take Away') ?></td></tr>
          <tr><td class="text-secondary fw-500 ps-0">Tanggal</td><td><?= date('d M Y', strtotime($pesanan['tgl_transaksi'])) ?></td></tr>
          <tr><td class="text-secondary fw-500 ps-0">Kasir</td><td><?= htmlspecialchars($pesanan['nama_karyawan']) ?></td></tr>
          <tr>
            <td class="text-secondary fw-500 ps-0">Status</td>
            <td><span class="badge badge-<?= $pesanan['status'] ?>"><?= ucfirst($pesanan['status']) ?></span></td>
          </tr>
          <tr>
            <td class="text-secondary fw-500 ps-0">Pembayaran</td>
            <td>
              <?php if ($pesanan['status_pembayaran']): ?>
                <span class="badge badge-<?= $pesanan['status_pembayaran'] ?>"><?= ucfirst($pesanan['status_pembayaran']) ?></span>
                <?php if ($pesanan['metode_pembayaran']): ?>
                  <span class="ms-1" style="font-size:.6875rem;color:#64748b"><?= strtoupper($pesanan['metode_pembayaran']) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="badge badge-belum">Belum Dibayar</span>
              <?php endif; ?>
            </td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Update Status -->
    <?php if ($pesanan['status'] === 'proses'): ?>
    <div class="card">
      <div class="card-header">Update Status</div>
      <div class="card-body">
        <form action="<?= BASE_URL ?>/pesanan/update_status.php" method="post">
          <input type="hidden" name="id_pesanan" value="<?= $id ?>">
          <div class="mb-3">
            <select name="status" class="form-select">
              <option value="proses"  <?= $pesanan['status']==='proses'  ?'selected':'' ?>>Proses</option>
              <option value="selesai" <?= $pesanan['status']==='selesai' ?'selected':'' ?>>Selesai</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Update Status</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Detail Item -->
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Item Pesanan</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead>
            <tr><th>Menu</th><th>Tipe</th><th class="text-center">Qty</th><th>Harga</th><th class="text-end">Subtotal</th></tr>
          </thead>
          <tbody>
            <?php foreach ($details as $d): ?>
            <tr>
              <td>
                <div class="fw-600"><?= htmlspecialchars($d['nama_menu']) ?></div>
                <?php if ($d['catatan']): ?><div class="text-secondary" style="font-size:.75rem"><i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($d['catatan']) ?></div><?php endif; ?>
              </td>
              <td><span class="badge bg-light text-secondary border"><?= ucfirst($d['status']) ?></span></td>
              <td class="text-center fw-600"><?= $d['jumlah'] ?></td>
              <td><?= formatRupiah($d['harga']) ?></td>
              <td class="text-end fw-600"><?= formatRupiah($d['sub_total']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4" class="text-end fw-600 border-top">Total</td>
              <td class="text-end fw-700 border-top" style="font-size:1rem;color:#2563eb"><?= formatRupiah($pesanan['total']) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$pesanan = $db->prepare("SELECT p.*, m.no_meja, k.nama_karyawan, pb.metode_pembayaran, pb.status_pembayaran
    FROM pesanan p LEFT JOIN meja m ON m.id_meja=p.id_meja LEFT JOIN karyawan k ON k.id_karyawan=p.id_karyawan
    LEFT JOIN pembayaran pb ON pb.id_pesanan=p.id_pesanan WHERE p.id_pesanan=?");
$pesanan->execute([$id]);
$pesanan = $pesanan->fetch();

if (!$pesanan) {
    header('Location: ' . BASE_URL . '/pesanan/index.php');
    exit;
}

$details = $db->prepare("SELECT d.*, m.nama_menu, m.harga FROM detail_pesanan d JOIN menu m ON m.id_menu=d.id_menu WHERE d.id_pesanan=?");
$details->execute([$id]);
$details = $details->fetchAll();

$kembalian = $_SESSION['kembalian_' . $id] ?? 0;
$bayar     = $_SESSION['bayar_' . $id] ?? $pesanan['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk Pembayaran - <?= APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
  <style>
    body { background: #f1f5f9; }
    .receipt-wrapper { max-width: 480px; margin: 2rem auto; }
  </style>
</head>
<body>

<div class="receipt-wrapper">
  <!-- Actions (no-print) -->
  <div class="d-flex gap-2 mb-3 no-print">
    <button onclick="window.print()" class="btn btn-primary flex-fill"><i class="bi bi-printer me-2"></i>Cetak Struk</button>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-outline-secondary">Daftar Pesanan</a>
    <a href="<?= BASE_URL ?>/pesanan/create.php" class="btn btn-success">Pesanan Baru</a>
  </div>

  <!-- Receipt Card -->
  <div class="card">
    <div class="card-body p-4">
      <div class="receipt">
        <!-- Header -->
        <div class="receipt-header">
          <h4 class="fw-700 mb-1" style="font-size:1.125rem"><?= APP_NAME ?></h4>
          <div style="font-size:.75rem">Sistem Kasir Restoran</div>
          <div style="font-size:.75rem">================================</div>
        </div>

        <!-- Meta -->
        <div class="mb-2" style="font-size:.8125rem">
          <div class="d-flex justify-content-between"><span>No. Pesanan</span><span class="fw-600">#<?= str_pad($id,4,'0',STR_PAD_LEFT) ?></span></div>
          <div class="d-flex justify-content-between"><span>Tanggal</span><span><?= date('d/m/Y H:i') ?></span></div>
          <div class="d-flex justify-content-between"><span>Kasir</span><span><?= htmlspecialchars($pesanan['nama_karyawan']) ?></span></div>
          <div class="d-flex justify-content-between"><span>Meja</span><span><?= htmlspecialchars($pesanan['no_meja'] ?: 'Take Away') ?></span></div>
          <?php if($pesanan['nama_pemesan']): ?><div class="d-flex justify-content-between"><span>Pemesan</span><span><?= htmlspecialchars($pesanan['nama_pemesan']) ?></span></div><?php endif; ?>
        </div>

        <div class="receipt-divider"></div>

        <!-- Items -->
        <div class="mb-2">
          <?php foreach ($details as $d): ?>
          <div class="d-flex justify-content-between" style="font-size:.8125rem;margin-bottom:.25rem">
            <div>
              <div><?= htmlspecialchars($d['nama_menu']) ?></div>
              <div style="color:#64748b;font-size:.6875rem"><?= $d['jumlah'] ?> x <?= formatRupiah($d['harga']) ?><?= $d['catatan'] ? ' · '.$d['catatan'] : '' ?></div>
            </div>
            <div class="fw-600"><?= formatRupiah($d['sub_total']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="receipt-divider" style="border-width:2px"></div>

        <!-- Totals -->
        <div style="font-size:.875rem">
          <div class="d-flex justify-content-between receipt-total mb-1">
            <span>TOTAL</span>
            <span><?= formatRupiah($pesanan['total']) ?></span>
          </div>
          <div class="d-flex justify-content-between mb-1">
            <span>Metode</span>
            <span class="fw-600"><?= strtoupper($pesanan['metode_pembayaran'] ?: 'TUNAI') ?></span>
          </div>
          <?php if ($pesanan['metode_pembayaran'] !== 'qris'): ?>
          <div class="d-flex justify-content-between mb-1">
            <span>Bayar</span>
            <span><?= formatRupiah($bayar) ?></span>
          </div>
          <div class="d-flex justify-content-between fw-700" style="color:#16a34a">
            <span>KEMBALIAN</span>
            <span><?= formatRupiah($kembalian) ?></span>
          </div>
          <?php endif; ?>
        </div>

        <div class="receipt-divider mt-2"></div>

        <!-- Footer -->
        <div class="text-center mt-2" style="font-size:.75rem;color:#64748b">
          <div class="fw-600 mb-1" style="color:#0f172a">Terima kasih atas kunjungan Anda!</div>
          <div>Selamat menikmati hidangan</div>
          <div>— <?= APP_NAME ?> —</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

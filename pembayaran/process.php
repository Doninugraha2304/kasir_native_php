<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$pesanan = $db->prepare("SELECT p.*, m.no_meja FROM pesanan p LEFT JOIN meja m ON m.id_meja=p.id_meja WHERE p.id_pesanan=?");
$pesanan->execute([$id]);
$pesanan = $pesanan->fetch();

if (!$pesanan) {
    setFlash('error', 'Pesanan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/pesanan/index.php');
    exit;
}

// Already paid?
$existing = $db->prepare("SELECT * FROM pembayaran WHERE id_pesanan=?");
$existing->execute([$id]);
$existing = $existing->fetch();
if ($existing && $existing['status_pembayaran'] === 'lunas') {
    setFlash('error', 'Pesanan ini sudah dibayar.');
    header('Location: ' . BASE_URL . '/pesanan/detail.php?id=' . $id);
    exit;
}

$errors = [];
$kembalian = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode    = $_POST['metode_pembayaran'] ?? 'tunai';
    $bayar     = (float)str_replace(['.', ','], ['', '.'], $_POST['nominal_bayar'] ?? 0);
    $total     = (float)$pesanan['total'];

    if (!in_array($metode, ['tunai','qris'])) $errors[] = 'Metode pembayaran tidak valid.';
    if ($metode === 'tunai' && $bayar < $total) $errors[] = 'Nominal bayar kurang dari total pesanan.';

    if (empty($errors)) {
        $kembalian = $metode === 'tunai' ? $bayar - $total : 0;

        // Insert or update pembayaran
        if ($existing) {
            $db->prepare("UPDATE pembayaran SET metode_pembayaran=?, status_pembayaran='lunas' WHERE id_pembayaran=?")
               ->execute([$metode, $existing['id_pembayaran']]);
        } else {
            $db->prepare("INSERT INTO pembayaran (id_pesanan, metode_pembayaran, status_pembayaran) VALUES (?,?,'lunas')")
               ->execute([$id, $metode]);
        }

        // Update pesanan to selesai
        $db->prepare("UPDATE pesanan SET status='selesai' WHERE id_pesanan=?")->execute([$id]);

        // Free meja
        if ($pesanan['id_meja']) {
            $db->prepare("UPDATE meja SET status='kosong' WHERE id_meja=?")->execute([$pesanan['id_meja']]);
        }

        // Store kembalian in session for receipt
        $_SESSION['kembalian_' . $id] = $kembalian;
        $_SESSION['bayar_' . $id] = $bayar;

        setFlash('success', 'Pembayaran berhasil! Kembalian: ' . formatRupiah($kembalian));
        header('Location: ' . BASE_URL . '/pembayaran/receipt.php?id=' . $id);
        exit;
    }
}

$details = $db->prepare("SELECT d.*, m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id_menu=d.id_menu WHERE d.id_pesanan=?");
$details->execute([$id]);
$details = $details->fetchAll();

$pageTitle = 'Proses Pembayaran';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h1 class="page-header-title">Proses Pembayaran</h1></div>
  <a href="<?= BASE_URL ?>/pesanan/detail.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-3">
  <!-- Order Summary -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Ringkasan Pesanan <span class="fw-600 text-primary">#<?= str_pad($id,4,'0',STR_PAD_LEFT) ?></span></div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($details as $d): ?>
            <tr>
              <td>
                <div class="fw-500"><?= htmlspecialchars($d['nama_menu']) ?></div>
                <?php if ($d['catatan']): ?><div class="text-muted" style="font-size:.75rem"><?= htmlspecialchars($d['catatan']) ?></div><?php endif; ?>
              </td>
              <td class="text-center"><?= $d['jumlah'] ?></td>
              <td class="text-end fw-600"><?= formatRupiah($d['sub_total']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2" class="text-end fw-700" style="border-top:2px solid #e2e8f0">TOTAL</td>
              <td class="text-end fw-700" style="border-top:2px solid #e2e8f0;font-size:1.125rem;color:#2563eb"><?= formatRupiah($pesanan['total']) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="card-footer text-secondary" style="font-size:.8125rem">
        <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($pesanan['no_meja'] ?: 'Take Away') ?>
        <?php if ($pesanan['nama_pemesan']): ?> · <i class="bi bi-person me-1"></i><?= htmlspecialchars($pesanan['nama_pemesan']) ?><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Payment Form -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Form Pembayaran</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger mb-3"><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form method="post">
          <!-- Metode -->
          <div class="mb-4">
            <label class="form-label fw-600">Metode Pembayaran</label>
            <div class="row g-3">
              <div class="col-6">
                <label class="d-block border rounded p-3 text-center cursor-pointer" id="label-tunai" style="cursor:pointer;border-color:#e2e8f0 !important">
                  <input type="radio" name="metode_pembayaran" value="tunai" class="d-none" checked id="r-tunai">
                  <i class="bi bi-cash-stack d-block fs-2 mb-1 text-success"></i>
                  <span class="fw-600">Tunai</span>
                </label>
              </div>
              <div class="col-6">
                <label class="d-block border rounded p-3 text-center cursor-pointer" id="label-qris" style="cursor:pointer;border-color:#e2e8f0 !important">
                  <input type="radio" name="metode_pembayaran" value="qris" class="d-none" id="r-qris">
                  <i class="bi bi-qr-code d-block fs-2 mb-1 text-primary"></i>
                  <span class="fw-600">QRIS</span>
                </label>
              </div>
            </div>
          </div>

          <!-- Nominal (tunai saja) -->
          <div class="mb-3" id="nominalWrapper">
            <label class="form-label">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="nominal_bayar" class="form-control form-control-lg" id="nominalBayar"
                   placeholder="0" min="<?= $pesanan['total'] ?>" step="1000"
                   value="<?= $_POST['nominal_bayar'] ?? $pesanan['total'] ?>">
            <div class="form-text">Total: <?= formatRupiah($pesanan['total']) ?></div>
          </div>

          <!-- Kembalian preview -->
          <div class="p-3 rounded mb-4" style="background:#f8fafc;border:1px solid #e2e8f0" id="kembalianBox">
            <div class="d-flex justify-content-between">
              <span class="text-secondary">Total</span>
              <span class="fw-600"><?= formatRupiah($pesanan['total']) ?></span>
            </div>
            <div class="d-flex justify-content-between mt-1">
              <span class="text-secondary">Bayar</span>
              <span class="fw-600" id="previewBayar"><?= formatRupiah($pesanan['total']) ?></span>
            </div>
            <div class="d-flex justify-content-between mt-1 pt-1" style="border-top:1px solid #e2e8f0">
              <span class="fw-600">Kembalian</span>
              <span class="fw-700" style="color:#16a34a;font-size:1rem" id="previewKembalian">Rp 0</span>
            </div>
          </div>

          <!-- Quick nominal buttons -->
          <div class="mb-4" id="quickBtns">
            <div class="form-label text-secondary">Nominal Cepat:</div>
            <div class="d-flex flex-wrap gap-2">
              <?php $total = (float)$pesanan['total'];
              $nominals = [1000,2000,5000,10000,20000,50000,100000];
              foreach ($nominals as $n):
                if ($n >= $total) { ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary quick-btn" data-val="<?= $n ?>">
                    <?= 'Rp '.number_format($n,0,',','.') ?>
                  </button>
                <?php } else { ?>
                  <?php $mult = ceil($total / $n) * $n; ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary quick-btn" data-val="<?= $mult ?>">
                    <?= 'Rp '.number_format($mult,0,',','.') ?>
                  </button>
                <?php } endforeach; ?>
            </div>
          </div>

          <button type="submit" class="btn btn-success btn-lg w-100" style="font-size:.9375rem">
            <i class="bi bi-check-circle me-2"></i>Konfirmasi Pembayaran
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
$total = (float)$pesanan['total'];
$extraJs = <<<JS
<script>
const total = $total;

const rTunai = document.getElementById('r-tunai');
const rQris  = document.getElementById('r-qris');
const labelTunai = document.getElementById('label-tunai');
const labelQris  = document.getElementById('label-qris');
const nominalWrapper = document.getElementById('nominalWrapper');
const nominalBayar = document.getElementById('nominalBayar');
const quickBtns = document.getElementById('quickBtns');
const previewBayar = document.getElementById('previewBayar');
const previewKembalian = document.getElementById('previewKembalian');

function activeStyle(el) {
  el.style.borderColor = '#2563eb';
  el.style.background = '#eff6ff';
}
function resetStyle(el) {
  el.style.borderColor = '#e2e8f0';
  el.style.background = '#fff';
}

function selectMethod(method) {
  if (method === 'tunai') {
    rTunai.checked = true;
    activeStyle(labelTunai); resetStyle(labelQris);
    nominalWrapper.style.display = '';
    quickBtns.style.display = '';
    updateKembalian();
  } else {
    rQris.checked = true;
    activeStyle(labelQris); resetStyle(labelTunai);
    nominalWrapper.style.display = 'none';
    quickBtns.style.display = 'none';
    previewBayar.textContent = 'Rp ' + total.toLocaleString('id-ID');
    previewKembalian.textContent = 'Rp 0';
  }
}

function updateKembalian() {
  const bayar = parseFloat(nominalBayar.value) || 0;
  previewBayar.textContent = 'Rp ' + bayar.toLocaleString('id-ID');
  const kembalian = Math.max(0, bayar - total);
  previewKembalian.textContent = 'Rp ' + kembalian.toLocaleString('id-ID');
}

labelTunai.addEventListener('click', () => selectMethod('tunai'));
labelQris.addEventListener('click', () => selectMethod('qris'));
nominalBayar.addEventListener('input', updateKembalian);

document.querySelectorAll('.quick-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    nominalBayar.value = this.dataset.val;
    updateKembalian();
  });
});

selectMethod('tunai');
</script>
JS;
?>
<?php include __DIR__ . '/../includes/footer.php'; ?>

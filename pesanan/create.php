<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Pesanan Baru';
$db = getDB();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_meja     = ($_POST['id_meja'] && $_POST['id_meja'] !== '0') ? (int)$_POST['id_meja'] : null;
    $nama_pemesan = trim($_POST['nama_pemesan'] ?? '');
    $cart        = json_decode($_POST['cart_data'] ?? '[]', true);
    $loggedUser  = getLoggedUser();

    if (empty($cart)) {
        setFlash('error', 'Keranjang kosong, tambahkan menu terlebih dahulu.');
        header('Location: ' . BASE_URL . '/pesanan/create.php');
        exit;
    }

    $total = 0;
    foreach ($cart as $item) {
        $total += (float)$item['harga'] * (int)$item['jumlah'];
    }

    try {
        $db->beginTransaction();

        // Insert pesanan
        $stmtP = $db->prepare("INSERT INTO pesanan (id_meja, status, nama_pemesan, total, tgl_transaksi, id_karyawan) VALUES (?,?,?,?,?,?)");
        $stmtP->execute([$id_meja, 'proses', $nama_pemesan ?: null, $total, date('Y-m-d'), $loggedUser['id_karyawan']]);
        $id_pesanan = $db->lastInsertId();

        // Insert detail_pesanan
        $stmtD = $db->prepare("INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, sub_total, status, catatan) VALUES (?,?,?,?,?,?)");
        foreach ($cart as $item) {
            $sub = (float)$item['harga'] * (int)$item['jumlah'];
            $stmtD->execute([$id_pesanan, $item['id_menu'], $item['jumlah'], $sub, $item['tipe'], $item['catatan']]);
        }

        // Update status meja jika ada
        if ($id_meja) {
            $db->prepare("UPDATE meja SET status='terisi' WHERE id_meja=?")->execute([$id_meja]);
        }

        $db->commit();
        setFlash('success', 'Pesanan #' . str_pad($id_pesanan,4,'0',STR_PAD_LEFT) . ' berhasil dibuat.');
        header('Location: ' . BASE_URL . '/pembayaran/process.php?id=' . $id_pesanan);
        exit;
    } catch (PDOException $e) {
        $db->rollBack();
        setFlash('error', 'Gagal membuat pesanan: ' . $e->getMessage());
        header('Location: ' . BASE_URL . '/pesanan/create.php');
        exit;
    }
}

// Load data
$kategoris = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$menus     = $db->query("SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id_kategori=m.id_kategori ORDER BY k.nama_kategori, m.nama_menu")->fetchAll();
$mejas     = $db->query("SELECT * FROM meja WHERE status='kosong' ORDER BY no_meja")->fetchAll();

// Encode menus as JSON for JS
$menusJson = json_encode($menus);

$extraJs = <<<JS
<script>
const allMenus = $menusJson;
let cart = {};

function renderMenus(kategoriId) {
  const grid = document.getElementById('menuGrid');
  grid.innerHTML = '';
  const filtered = kategoriId ? allMenus.filter(m => m.id_kategori == kategoriId) : allMenus;
  if (!filtered.length) {
    grid.innerHTML = '<div class="text-secondary text-center py-4 w-100">Tidak ada menu</div>';
    return;
  }
  filtered.forEach(m => {
    const isHabis = m.status === 'habis';
    const div = document.createElement('div');
    div.className = 'menu-item-card' + (isHabis ? ' habis' : '');
    div.innerHTML = `
      <div class="menu-item-name">\${m.nama_menu}</div>
      <div class="menu-item-price">Rp \${parseInt(m.harga).toLocaleString('id-ID')}</div>
      <div class="menu-item-stock">\${m.nama_kategori}\${isHabis ? ' · <span style="color:#dc2626">Habis</span>' : ''}</div>
    `;
    if (!isHabis) {
      div.addEventListener('click', () => addToCart(m));
    }
    grid.appendChild(div);
  });
}

function addToCart(menu) {
  if (cart[menu.id_menu]) {
    cart[menu.id_menu].jumlah++;
  } else {
    cart[menu.id_menu] = { id_menu: menu.id_menu, nama: menu.nama_menu, harga: menu.harga, jumlah: 1, tipe: 'dine in', catatan: '' };
  }
  renderCart();
}

function removeFromCart(id_menu) {
  delete cart[id_menu];
  renderCart();
}

function changeQty(id_menu, delta) {
  if (!cart[id_menu]) return;
  cart[id_menu].jumlah += delta;
  if (cart[id_menu].jumlah <= 0) {
    delete cart[id_menu];
  }
  renderCart();
}

function renderCart() {
  const list = document.getElementById('cartList');
  const emptyMsg = document.getElementById('cartEmpty');
  const totalEl = document.getElementById('cartTotal');
  const submitBtn = document.getElementById('submitBtn');
  const cartDataEl = document.getElementById('cartData');

  const items = Object.values(cart);
  if (!items.length) {
    list.innerHTML = '';
    emptyMsg.style.display = '';
    totalEl.textContent = 'Rp 0';
    submitBtn.disabled = true;
    cartDataEl.value = '[]';
    return;
  }

  emptyMsg.style.display = 'none';
  submitBtn.disabled = false;

  let total = 0;
  list.innerHTML = items.map(item => {
    total += item.harga * item.jumlah;
    return `
      <div class="cart-item">
        <div class="flex-grow-1">
          <div class="cart-item-name">\${item.nama}</div>
          <div class="cart-item-price">Rp \${parseInt(item.harga).toLocaleString('id-ID')}</div>
          <div class="d-flex gap-2 mt-1 align-items-center">
            <select class="form-select form-select-sm" style="width:100px;font-size:.6875rem" onchange="cart[\${item.id_menu}].tipe=this.value;syncCart()">
              <option value="dine in" \${item.tipe==='dine in'?'selected':''}>Dine In</option>
              <option value="take away" \${item.tipe==='take away'?'selected':''}>Take Away</option>
            </select>
          </div>
          <input type="text" class="form-control form-control-sm mt-1" placeholder="Catatan..." style="font-size:.6875rem"
                 value="\${item.catatan}" oninput="cart[\${item.id_menu}].catatan=this.value;syncCart()">
        </div>
        <div class="d-flex flex-column align-items-end gap-1">
          <div class="cart-qty">
            <button type="button" class="cart-qty-btn" onclick="changeQty(\${item.id_menu},-1)"><i class="bi bi-dash"></i></button>
            <span class="cart-qty-num">\${item.jumlah}</span>
            <button type="button" class="cart-qty-btn" onclick="changeQty(\${item.id_menu},1)"><i class="bi bi-plus"></i></button>
          </div>
          <div class="fw-600" style="font-size:.8125rem">Rp \${(item.harga*item.jumlah).toLocaleString('id-ID')}</div>
          <button type="button" class="btn btn-icon" onclick="removeFromCart(\${item.id_menu})" style="color:#dc2626;width:24px;height:24px">
            <i class="bi bi-trash" style="font-size:.75rem"></i>
          </button>
        </div>
      </div>
    `;
  }).join('');

  totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
  cartDataEl.value = JSON.stringify(items);
}

function syncCart() {
  document.getElementById('cartData').value = JSON.stringify(Object.values(cart));
}

// Category tabs
document.querySelectorAll('.category-tab').forEach(tab => {
  tab.addEventListener('click', function() {
    document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
    this.classList.add('active');
    renderMenus(this.dataset.id);
  });
});

// Initial render
renderMenus(null);
renderCart();
</script>
JS;

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div><h1 class="page-header-title">Pesanan Baru</h1></div>
  <a href="<?= BASE_URL ?>/pesanan/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Daftar Pesanan</a>
</div>

<form method="post" id="orderForm">
  <input type="hidden" name="cart_data" id="cartData" value="[]">

  <div class="pos-wrapper">
    <!-- Left: Menu -->
    <div class="pos-menu-area">
      <!-- Order Info -->
      <div class="card mb-3">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label">Pilih Meja</label>
              <select name="id_meja" class="form-select">
                <option value="0">— Take Away (Tanpa Meja) —</option>
                <?php foreach ($mejas as $m): ?>
                  <option value="<?= $m['id_meja'] ?>"><?= htmlspecialchars($m['no_meja']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Nama Pemesan</label>
              <input type="text" name="nama_pemesan" class="form-control" placeholder="Nama pelanggan (opsional)">
            </div>
          </div>
        </div>
      </div>

      <!-- Category Tabs -->
      <div class="category-tabs">
        <button type="button" class="category-tab active" data-id="">Semua</button>
        <?php foreach ($kategoris as $k): ?>
          <button type="button" class="category-tab" data-id="<?= $k['id_kategori'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></button>
        <?php endforeach; ?>
      </div>

      <!-- Menu Grid -->
      <div class="menu-grid" id="menuGrid"></div>
    </div>

    <!-- Right: Cart -->
    <div class="pos-cart-area">
      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <span><i class="bi bi-cart3 me-2 text-primary"></i>Keranjang</span>
          <button type="button" class="btn btn-sm btn-outline-danger" onclick="cart={};renderCart()" style="font-size:.6875rem;padding:.25rem .6rem">Kosongkan</button>
        </div>
        <div class="card-body py-2 px-0" style="max-height:420px;overflow-y:auto;padding: 0 1.25rem !important">
          <div id="cartList"></div>
          <div id="cartEmpty" class="cart-empty"><i class="bi bi-cart3 d-block fs-3 mb-2"></i>Pilih menu untuk ditambahkan</div>
        </div>
        <div class="card-footer">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-600">Total</span>
            <span class="fw-700" style="font-size:1.125rem;color:#2563eb" id="cartTotal">Rp 0</span>
          </div>
          <button type="submit" class="btn btn-primary w-100" id="submitBtn" disabled style="padding:.625rem">
            <i class="bi bi-check-circle me-2"></i>Buat Pesanan
          </button>
        </div>
      </div>
    </div>
  </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>

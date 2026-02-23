<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

$pageTitle = 'Daftar Menu';
$db = getDB();

// Search & filter
$search = trim($_GET['search'] ?? '');
$filter_kategori = (int)($_GET['kategori'] ?? 0);
$filter_status = $_GET['status'] ?? '';

$where = ['1=1'];
$params = [];
if ($search) { $where[] = 'm.nama_menu LIKE ?'; $params[] = "%$search%"; }
if ($filter_kategori) { $where[] = 'm.id_kategori = ?'; $params[] = $filter_kategori; }
if ($filter_status) { $where[] = 'm.status = ?'; $params[] = $filter_status; }

$sql = "SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id_kategori = m.id_kategori WHERE " . implode(' AND ', $where) . " ORDER BY k.nama_kategori, m.nama_menu";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$menus = $stmt->fetchAll();

$kategoris = $db->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-header-title">Daftar Menu</h1>
    <p class="page-header-sub"><?= count($menus) ?> item ditemukan</p>
  </div>
  <a href="<?= BASE_URL ?>/menu/add.php" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i>Tambah Menu
  </a>
</div>

<!-- Filter -->
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-sm-5">
        <label class="form-label mb-1">Cari Menu</label>
        <input type="text" name="search" class="form-control" placeholder="Nama menu..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label mb-1">Kategori</label>
        <select name="kategori" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategoris as $k): ?>
            <option value="<?= $k['id_kategori'] ?>" <?= $filter_kategori == $k['id_kategori'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua</option>
          <option value="ready" <?= $filter_status === 'ready' ? 'selected' : '' ?>>Ready</option>
          <option value="habis" <?= $filter_status === 'habis' ? 'selected' : '' ?>>Habis</option>
        </select>
      </div>
      <div class="col-sm-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Filter</button>
        <a href="?" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Menu</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Status</th>
            <th>Deskripsi</th>
            <th style="width:120px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($menus)): ?>
          <tr><td colspan="7" class="text-center py-4 text-secondary">Tidak ada data menu</td></tr>
          <?php else: ?>
          <?php foreach ($menus as $i => $menu): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-600"><?= htmlspecialchars($menu['nama_menu']) ?></td>
            <td><span class="badge bg-light text-secondary border"><?= htmlspecialchars($menu['nama_kategori']) ?></span></td>
            <td class="fw-600 text-primary"><?= formatRupiah($menu['harga']) ?></td>
            <td><span class="badge badge-<?= $menu['status'] ?>"><?= ucfirst($menu['status']) ?></span></td>
            <td class="text-secondary" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?= htmlspecialchars($menu['deskripsi'] ?: '—') ?>
            </td>
            <td>
              <a href="<?= BASE_URL ?>/menu/edit.php?id=<?= $menu['id_menu'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Edit">
                <i class="bi bi-pencil"></i>
              </a>
              <a href="<?= BASE_URL ?>/menu/delete.php?id=<?= $menu['id_menu'] ?>" 
                 class="btn btn-sm btn-outline-danger btn-icon ms-1"
                 title="Hapus"
                 onclick="return confirm('Hapus menu &quot;<?= htmlspecialchars(addslashes($menu['nama_menu'])) ?>&quot;?')">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
$user = getLoggedUser();
$jabatan = $user['jabatan'] ?? '';
$current = $_SERVER['PHP_SELF'] ?? '';

function isActive(string $path): string {
    global $current;
    return str_contains($current, $path) ? 'active' : '';
}
?>
<nav class="sidebar" id="sidebar">
  <!-- Brand -->
  <a href="<?= BASE_URL ?>/index.php" class="sidebar-brand text-decoration-none">
    <div class="sidebar-brand-icon"><i class="bi bi-shop"></i></div>
    <div>
      <div class="sidebar-brand-text"><?= APP_NAME ?></div>
      <div class="sidebar-brand-sub">Sistem Kasir</div>
    </div>
  </a>

  <!-- Navigation -->
  <nav class="sidebar-nav">

    <!-- Main -->
    <div class="sidebar-section-label">Menu Utama</div>
    <a href="<?= BASE_URL ?>/index.php" class="sidebar-link <?= str_contains($current, '/index.php') ? 'active' : '' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <!-- Pesanan -->
    <div class="sidebar-section-label">Transaksi</div>
    <a href="<?= BASE_URL ?>/pesanan/create.php" class="sidebar-link <?= isActive('/pesanan/create') ?>">
      <i class="bi bi-plus-circle"></i> Pesanan Baru
    </a>
    <a href="<?= BASE_URL ?>/pesanan/index.php" class="sidebar-link <?= str_contains($current, '/pesanan/') && !str_contains($current, 'create') ? 'active' : '' ?>">
      <i class="bi bi-receipt"></i> Daftar Pesanan
    </a>

    <!-- Master Data -->
    <div class="sidebar-section-label">Master Data</div>
    <a href="<?= BASE_URL ?>/menu/index.php" class="sidebar-link <?= isActive('/menu/') ?>">
      <i class="bi bi-journal-text"></i> Menu
    </a>
    <a href="<?= BASE_URL ?>/kategori/index.php" class="sidebar-link <?= isActive('/kategori/') ?>">
      <i class="bi bi-tags"></i> Kategori
    </a>
    <a href="<?= BASE_URL ?>/meja/index.php" class="sidebar-link <?= isActive('/meja/') ?>">
      <i class="bi bi-grid-3x3-gap"></i> Meja
    </a>
    <a href="<?= BASE_URL ?>/stok/index.php" class="sidebar-link <?= isActive('/stok/') ?>">
      <i class="bi bi-archive"></i> Stok Menu
    </a>

    <!-- Manager Only -->
    <?php if (in_array($jabatan, ['manager'])): ?>
    <div class="sidebar-section-label">Manajemen</div>
    <a href="<?= BASE_URL ?>/karyawan/index.php" class="sidebar-link <?= isActive('/karyawan/') ?>">
      <i class="bi bi-people"></i> Karyawan
    </a>
    <?php endif; ?>

    <!-- Laporan -->
    <?php if (in_array($jabatan, ['manager', 'kasir'])): ?>
    <div class="sidebar-section-label">Laporan</div>
    <a href="<?= BASE_URL ?>/laporan/index.php" class="sidebar-link <?= isActive('/laporan/') ?>">
      <i class="bi bi-bar-chart"></i> Laporan Penjualan
    </a>
    <?php endif; ?>

  </nav>

  <!-- Sidebar Footer -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><i class="bi bi-person"></i></div>
      <div>
        <div class="sidebar-user-name"><?= htmlspecialchars($user['nama_karyawan'] ?? '') ?></div>
        <div class="sidebar-user-role text-capitalize"><?= htmlspecialchars($jabatan) ?></div>
      </div>
    </div>
  </div>
</nav>

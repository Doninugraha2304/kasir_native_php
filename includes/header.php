<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' . APP_NAME : APP_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
  <!-- Sidebar -->
  <?php include __DIR__ . '/sidebar.php'; ?>
  <!-- Main -->
  <div class="main-wrapper flex-grow-1">
    <!-- Top Navbar -->
    <div class="top-navbar">
      <button class="btn btn-sm btn-outline-secondary d-lg-none me-1" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <span class="top-navbar-title"><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : APP_NAME ?></span>
      <div class="top-navbar-actions">
        <?php
        $user = getLoggedUser();
        $jabatanBadge = ['manager'=>'badge-manager','kasir'=>'badge-kasir','pramusaji'=>'badge-pramusaji'];
        $jabatanClass = $jabatanBadge[$user['jabatan'] ?? ''] ?? 'badge-kasir';
        ?>
        <span class="badge <?= $jabatanClass ?> text-capitalize"><?= htmlspecialchars($user['jabatan'] ?? '') ?></span>
        <span class="d-none d-sm-inline text-secondary fw-500 ms-1" style="font-size:.8125rem"><?= htmlspecialchars($user['nama_karyawan'] ?? '') ?></span>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline-danger ms-2">
          <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Logout</span>
        </a>
      </div>
    </div>
    <!-- Page Content -->
    <div class="page-content">
      <?php
      $flash = getFlash();
      if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show mb-3" role="alert">
          <?= htmlspecialchars($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Redirect to login if not authenticated.
 */
function checkLogin(): void {
    if (!isset($_SESSION['karyawan'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/**
 * Check if logged-in user has one of the given roles.
 * Redirects to dashboard if role not allowed.
 *
 * @param array $roles e.g. ['manager', 'kasir']
 */
function checkRole(array $roles): void {
    checkLogin();
    $jabatan = $_SESSION['karyawan']['jabatan'] ?? '';
    if (!in_array($jabatan, $roles)) {
        header('Location: ' . BASE_URL . '/index.php?error=akses_ditolak');
        exit;
    }
}

/**
 * Get the currently logged-in user data.
 */
function getLoggedUser(): array {
    return $_SESSION['karyawan'] ?? [];
}

/**
 * Check if user is logged in (boolean).
 */
function isLoggedIn(): bool {
    return isset($_SESSION['karyawan']);
}

/**
 * Format rupiah
 */
function formatRupiah(int|float|string $amount): string {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Flash message helper: set
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Flash message helper: get and clear
 */
function getFlash(): array {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

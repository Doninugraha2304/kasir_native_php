<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$loggedId = getLoggedUser()['id_karyawan'];
if ($id === $loggedId) {
    setFlash('error', 'Tidak dapat menghapus akun sendiri.');
    header('Location: ' . BASE_URL . '/karyawan/index.php');
    exit;
}
try {
    $db->prepare("DELETE FROM karyawan WHERE id_karyawan = ?")->execute([$id]);
    setFlash('success', 'Karyawan berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('error', 'Gagal menghapus: karyawan masih memiliki data pesanan.');
}
header('Location: ' . BASE_URL . '/karyawan/index.php');
exit;

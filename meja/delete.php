<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
try {
    $db->prepare("DELETE FROM meja WHERE id_meja = ?")->execute([$id]);
    setFlash('success', 'Meja berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('error', 'Gagal menghapus: meja masih digunakan di pesanan.');
}
header('Location: ' . BASE_URL . '/meja/index.php');
exit;

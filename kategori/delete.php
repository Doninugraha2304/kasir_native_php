<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
try {
    $stmt = $db->prepare("DELETE FROM kategori WHERE id_kategori = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Kategori berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('error', 'Gagal menghapus: kategori masih digunakan oleh menu.');
}
header('Location: ' . BASE_URL . '/kategori/index.php');
exit;

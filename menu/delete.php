<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();
checkRole(['manager']);

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

try {
    $stmt = $db->prepare("DELETE FROM menu WHERE id_menu = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount()) {
        setFlash('success', 'Menu berhasil dihapus.');
    } else {
        setFlash('error', 'Menu tidak ditemukan.');
    }
} catch (PDOException $e) {
    setFlash('error', 'Gagal menghapus: menu mungkin masih digunakan di pesanan.');
}

header('Location: ' . BASE_URL . '/menu/index.php');
exit;

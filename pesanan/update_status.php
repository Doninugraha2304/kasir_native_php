<?php
define('BASE_URL', '/sistem_kasir_restoran');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/pesanan/index.php');
    exit;
}

$db = getDB();
$id = (int)($_POST['id_pesanan'] ?? 0);
$status = in_array($_POST['status'], ['proses','selesai']) ? $_POST['status'] : 'proses';

$db->prepare("UPDATE pesanan SET status=? WHERE id_pesanan=?")->execute([$status, $id]);

// If selesai, update meja to kosong
if ($status === 'selesai') {
    $meja = $db->prepare("SELECT id_meja FROM pesanan WHERE id_pesanan=?");
    $meja->execute([$id]);
    $row = $meja->fetch();
    if ($row && $row['id_meja']) {
        $db->prepare("UPDATE meja SET status='kosong' WHERE id_meja=?")->execute([$row['id_meja']]);
    }
}

setFlash('success', 'Status pesanan berhasil diperbarui.');
header('Location: ' . BASE_URL . '/pesanan/detail.php?id=' . $id);
exit;

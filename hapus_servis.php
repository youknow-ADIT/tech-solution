<?php
require_once 'config.php';
require_once 'auth.php';

// Pastikan user sudah login
checkAuth();

// Hanya izinkan penghapusan via POST dengan CSRF token valid
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header("Location: laporan.php?status_msg=invalid_method");
    exit();
}

verifyCsrfToken('laporan.php?status_msg=csrf');

$id = intval($_POST['id'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM `laporan_servis` WHERE `id` = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: laporan.php?status_msg=deleted");
    exit();
}

header("Location: laporan.php");
exit();
?>
